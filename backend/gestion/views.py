from django.conf import settings
from django.contrib.auth.tokens import default_token_generator
from django.core.mail import send_mail
from django.db.models import Case, IntegerField, ProtectedError, When
from django.utils.dateparse import parse_date
from django.utils.encoding import force_bytes, force_str
from django.utils.http import urlsafe_base64_decode, urlsafe_base64_encode
from rest_framework import generics, mixins, status, viewsets
from rest_framework.decorators import action
from rest_framework.exceptions import ValidationError
from rest_framework.pagination import PageNumberPagination
from rest_framework.permissions import AllowAny
from rest_framework.response import Response
from rest_framework.views import APIView

from .authentification import fermer_sessions, ouvrir_session
from .models import Reunion, Salle, Utilisateur
from .permissions import EstAdmin, LectureOuAdmin, OrganisateurOuAdmin
from .serializers import (
    ChangementMotDePasseSerializer,
    ConnexionSerializer,
    InscriptionSerializer,
    MonCompteSerializer,
    MotDePasseOublieSerializer,
    ParticipantSerializer,
    ReinitialisationSerializer,
    ReunionSerializer,
    SalleSerializer,
    UtilisateurSerializer,
)


class Pagination(PageNumberPagination):
    page_size = 5
    page_size_query_param = "taille"
    max_page_size = 100


class PaginationSalles(Pagination):
    page_size = 6


# --- Authentification et compte personnel ---------------------------------


class VuePublique:
    authentication_classes = []
    permission_classes = [AllowAny]


class ConnexionView(VuePublique, APIView):
    def post(self, request):
        formulaire = ConnexionSerializer(data=request.data)
        formulaire.is_valid(raise_exception=True)
        utilisateur = Utilisateur.objects.filter(
            login__iexact=formulaire.validated_data["login"]
        ).first()
        mot_de_passe = formulaire.validated_data["mot_de_passe"]
        if utilisateur is None:
            # Même coût de calcul que pour un compte existant.
            Utilisateur().set_password(mot_de_passe)
        if utilisateur is None or not utilisateur.check_password(mot_de_passe):
            raise ValidationError("Identifiants incorrects.")
        if not utilisateur.etat:
            raise ValidationError(
                "Votre compte est désactivé. Veuillez contacter l'administrateur."
            )
        return Response(
            {
                "jeton": ouvrir_session(utilisateur),
                "utilisateur": MonCompteSerializer(utilisateur).data,
            }
        )


class DeconnexionView(APIView):
    def post(self, request):
        fermer_sessions(request.user)
        return Response(status=status.HTTP_204_NO_CONTENT)


class InscriptionView(VuePublique, generics.CreateAPIView):
    serializer_class = InscriptionSerializer


class MonCompteView(generics.RetrieveUpdateAPIView):
    serializer_class = MonCompteSerializer

    def get_object(self):
        return self.request.user


class ChangerMotDePasseView(APIView):
    def post(self, request):
        formulaire = ChangementMotDePasseSerializer(
            data=request.data, context={"request": request}
        )
        formulaire.is_valid(raise_exception=True)
        request.user.set_password(formulaire.validated_data["nouveau"])
        request.user.save(update_fields=["password"])
        fermer_sessions(request.user)
        return Response({"jeton": ouvrir_session(request.user)})


class MotDePasseOublieView(VuePublique, APIView):
    def post(self, request):
        formulaire = MotDePasseOublieSerializer(data=request.data)
        formulaire.is_valid(raise_exception=True)
        utilisateur = Utilisateur.objects.filter(
            email__iexact=formulaire.validated_data["email"], etat=True
        ).first()
        if utilisateur:
            uid = urlsafe_base64_encode(force_bytes(utilisateur.pk))
            jeton = default_token_generator.make_token(utilisateur)
            send_mail(
                "Réinitialisation de votre mot de passe",
                f"Bonjour {utilisateur.login},\n\n"
                "Pour choisir un nouveau mot de passe, ouvrez ce lien :\n"
                f"{settings.FRONTEND_URL}/reinitialiser/{uid}/{jeton}\n\n"
                "Si vous n'êtes pas à l'origine de cette demande, ignorez ce message.\n",
                None,
                [utilisateur.email],
            )
        # Réponse identique dans tous les cas, pour ne pas révéler les emails inscrits.
        return Response(
            {"detail": "Si cette adresse correspond à un compte, un lien vient d'y être envoyé."}
        )


class ReinitialiserView(VuePublique, APIView):
    def post(self, request):
        formulaire = ReinitialisationSerializer(data=request.data)
        formulaire.is_valid(raise_exception=True)
        donnees = formulaire.validated_data
        try:
            pk = int(force_str(urlsafe_base64_decode(donnees["uid"])))
        except ValueError:
            pk = None
        utilisateur = Utilisateur.objects.filter(pk=pk).first()
        if not utilisateur or not default_token_generator.check_token(
            utilisateur, donnees["jeton"]
        ):
            raise ValidationError("Lien invalide ou expiré.")
        utilisateur.set_password(donnees["mot_de_passe"])
        utilisateur.save(update_fields=["password"])
        fermer_sessions(utilisateur)
        return Response(status=status.HTTP_204_NO_CONTENT)


# --- Ressources -----------------------------------------------------------


class UtilisateurViewSet(
    mixins.ListModelMixin,
    mixins.RetrieveModelMixin,
    mixins.UpdateModelMixin,
    viewsets.GenericViewSet,
):
    serializer_class = UtilisateurSerializer
    permission_classes = [LectureOuAdmin]
    pagination_class = Pagination

    def get_queryset(self):
        # Les administrateurs d'abord, puis les comptes les plus récents.
        return Utilisateur.objects.filter(
            login__icontains=self.request.query_params.get("login", "")
        ).order_by(
            Case(
                When(role=Utilisateur.Role.ADMIN, then=0),
                default=1,
                output_field=IntegerField(),
            ),
            "-id",
        )

    @action(detail=False)
    def actifs(self, request):
        """Liste non paginée, pour le choix des participants."""
        utilisateurs = Utilisateur.objects.filter(etat=True).order_by("login")
        return Response(ParticipantSerializer(utilisateurs, many=True).data)

    @action(detail=True, methods=["post"], permission_classes=[EstAdmin])
    def etat(self, request, pk=None):
        """Active ou désactive un compte : {"etat": true|false}."""
        utilisateur = self.get_object()
        etat = request.data.get("etat")
        if not isinstance(etat, bool):
            raise ValidationError({"etat": "Valeur booléenne attendue."})
        utilisateur.etat = etat
        utilisateur.save(update_fields=["etat"])
        if not etat:
            fermer_sessions(utilisateur)
        return Response(self.get_serializer(utilisateur).data)


class SalleViewSet(viewsets.ModelViewSet):
    serializer_class = SalleSerializer
    permission_classes = [LectureOuAdmin]
    pagination_class = PaginationSalles

    def get_queryset(self):
        return Salle.objects.filter(nom__icontains=self.request.query_params.get("nom", ""))

    def destroy(self, request, *args, **kwargs):
        salle = self.get_object()
        photo = salle.photo
        try:
            salle.delete()
        except ProtectedError:
            return Response(
                {
                    "detail": "Impossible de supprimer : cette salle est liée à "
                    "une ou plusieurs réunions."
                },
                status=status.HTTP_409_CONFLICT,
            )
        if photo:
            photo.storage.delete(photo.name)
        return Response(status=status.HTTP_204_NO_CONTENT)


class ReunionViewSet(viewsets.ModelViewSet):
    serializer_class = ReunionSerializer
    permission_classes = [OrganisateurOuAdmin]
    pagination_class = Pagination

    def get_queryset(self):
        reunions = Reunion.objects.select_related("salle", "organisateur").prefetch_related(
            "participants"
        )
        if self.action != "list":
            return reunions
        if date := self.request.query_params.get("date"):
            try:
                jour = parse_date(date)
            except ValueError:
                jour = None
            if jour is None:
                raise ValidationError({"date": "Date invalide (format AAAA-MM-JJ)."})
            reunions = reunions.filter(date=jour)
        if salle := self.request.query_params.get("salle"):
            if not salle.isdecimal():
                raise ValidationError({"salle": "Identifiant de salle invalide."})
            reunions = reunions.filter(salle_id=salle)
        return reunions

    def perform_create(self, serializer):
        serializer.save(organisateur=self.request.user)
