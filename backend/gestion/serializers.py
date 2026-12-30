from django.db import transaction
from django.utils import timezone
from rest_framework import serializers
from rest_framework.validators import UniqueValidator

from .models import Reunion, Salle, Utilisateur

TAILLE_MAX_PHOTO = 2 * 1024 * 1024

UNICITE = {
    "login": {
        "validators": [
            UniqueValidator(Utilisateur.objects.all(), "Ce login est déjà utilisé.", "iexact")
        ]
    },
    "email": {
        "validators": [
            UniqueValidator(Utilisateur.objects.all(), "Cet email est déjà utilisé.", "iexact")
        ]
    },
}


class UtilisateurSerializer(serializers.ModelSerializer):
    class Meta:
        model = Utilisateur
        fields = ["id", "login", "email", "role", "etat"]
        read_only_fields = ["etat"]
        extra_kwargs = UNICITE


class MonCompteSerializer(UtilisateurSerializer):
    class Meta(UtilisateurSerializer.Meta):
        read_only_fields = ["role", "etat"]


class InscriptionSerializer(serializers.ModelSerializer):
    mot_de_passe = serializers.CharField(write_only=True, min_length=3, trim_whitespace=False)
    confirmation = serializers.CharField(write_only=True, trim_whitespace=False)

    class Meta:
        model = Utilisateur
        fields = ["login", "email", "mot_de_passe", "confirmation"]
        extra_kwargs = {**UNICITE, "login": {**UNICITE["login"], "min_length": 4}}

    def validate(self, donnees):
        if donnees["mot_de_passe"] != donnees["confirmation"]:
            raise serializers.ValidationError("Les deux mots de passe ne sont pas identiques.")
        return donnees

    def create(self, donnees):
        return Utilisateur.objects.create_user(
            donnees["login"], donnees["email"], donnees["mot_de_passe"]
        )


class ConnexionSerializer(serializers.Serializer):
    login = serializers.CharField()
    mot_de_passe = serializers.CharField(trim_whitespace=False)


class ChangementMotDePasseSerializer(serializers.Serializer):
    ancien = serializers.CharField(trim_whitespace=False)
    nouveau = serializers.CharField(min_length=4, trim_whitespace=False)
    confirmation = serializers.CharField(trim_whitespace=False)

    def validate_ancien(self, valeur):
        if not self.context["request"].user.check_password(valeur):
            raise serializers.ValidationError("Ancien mot de passe incorrect.")
        return valeur

    def validate(self, donnees):
        if donnees["nouveau"] != donnees["confirmation"]:
            raise serializers.ValidationError("Les mots de passe ne correspondent pas.")
        return donnees


class MotDePasseOublieSerializer(serializers.Serializer):
    email = serializers.EmailField()


class ReinitialisationSerializer(serializers.Serializer):
    uid = serializers.CharField()
    jeton = serializers.CharField()
    mot_de_passe = serializers.CharField(min_length=4, trim_whitespace=False)


class SalleSerializer(serializers.ModelSerializer):
    class Meta:
        model = Salle
        fields = ["id", "nom", "capacite", "position", "photo"]

    def validate_photo(self, photo):
        if photo and photo.size > TAILLE_MAX_PHOTO:
            raise serializers.ValidationError("La photo ne doit pas dépasser 2 Mo.")
        return photo

    def update(self, salle, donnees):
        ancienne = salle.photo.name
        salle = super().update(salle, donnees)
        if ancienne and ancienne != salle.photo.name:
            salle.photo.storage.delete(ancienne)
        return salle


class ParticipantSerializer(serializers.ModelSerializer):
    class Meta:
        model = Utilisateur
        fields = ["id", "login"]


class ReunionSerializer(serializers.ModelSerializer):
    organisateur = ParticipantSerializer(read_only=True)
    salle_nom = serializers.CharField(source="salle.nom", read_only=True)
    participants = serializers.PrimaryKeyRelatedField(
        many=True, allow_empty=False, queryset=Utilisateur.objects.all()
    )
    participants_details = ParticipantSerializer(source="participants", many=True, read_only=True)
    heure_debut = serializers.TimeField(format="%H:%M")
    heure_fin = serializers.TimeField(format="%H:%M")
    modifiable = serializers.SerializerMethodField()

    class Meta:
        model = Reunion
        fields = [
            "id", "objectif", "date", "heure_debut", "heure_fin", "salle", "salle_nom",
            "organisateur", "participants", "participants_details", "est_passee", "modifiable",
        ]  # fmt: skip

    def get_modifiable(self, reunion):
        utilisateur = self.context["request"].user
        autorise = utilisateur.est_admin or reunion.organisateur_id == utilisateur.id
        return autorise and not reunion.est_passee

    def validate_date(self, date):
        if date < timezone.localdate():
            raise serializers.ValidationError(
                "Vous ne pouvez pas réserver une salle pour une date passée."
            )
        return date

    def validate_participants(self, participants):
        # Un compte désactivé ne peut être conservé que s'il participait déjà.
        deja_inscrits = set(self.instance.participants.all()) if self.instance else set()
        refuses = [p.login for p in participants if not p.etat and p not in deja_inscrits]
        if refuses:
            raise serializers.ValidationError(f"Compte désactivé : {', '.join(refuses)}.")
        return participants

    def validate(self, donnees):
        debut = donnees.get("heure_debut", getattr(self.instance, "heure_debut", None))
        fin = donnees.get("heure_fin", getattr(self.instance, "heure_fin", None))
        if debut >= fin:
            raise serializers.ValidationError(
                "L'heure de début doit être antérieure à l'heure de fin."
            )
        return donnees

    @transaction.atomic
    def _enregistrer(self, reunion, donnees):
        participants = donnees.pop("participants", None)
        for champ, valeur in donnees.items():
            setattr(reunion, champ, valeur)
        # Le verrou sur la salle empêche deux réservations simultanées du même créneau.
        Salle.objects.select_for_update().get(pk=reunion.salle_id)
        if reunion.en_conflit():
            raise serializers.ValidationError(
                "La salle est déjà réservée pour cette plage horaire."
            )
        reunion.save()
        if participants is not None:
            reunion.participants.set(participants)
        return reunion

    def create(self, donnees):
        return self._enregistrer(Reunion(), donnees)

    def update(self, reunion, donnees):
        return self._enregistrer(reunion, donnees)
