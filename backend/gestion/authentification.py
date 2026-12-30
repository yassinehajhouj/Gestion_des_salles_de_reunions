from django.conf import settings
from django.utils import timezone
from rest_framework.authentication import TokenAuthentication
from rest_framework.authtoken.models import Token
from rest_framework.exceptions import AuthenticationFailed


class JetonAvecExpiration(TokenAuthentication):
    """En-tête attendu : « Authorization: Token <clé> »."""

    def authenticate_credentials(self, key):
        utilisateur, jeton = super().authenticate_credentials(key)
        if timezone.now() - jeton.created > settings.DUREE_JETON:
            jeton.delete()
            raise AuthenticationFailed("Votre session a expiré.")
        return utilisateur, jeton


def ouvrir_session(utilisateur):
    """Retourne la clé du jeton de l'utilisateur, en prolongeant sa validité."""
    jeton, _ = Token.objects.get_or_create(user=utilisateur)
    if timezone.now() - jeton.created > settings.DUREE_JETON:
        jeton.delete()
        jeton = Token.objects.create(user=utilisateur)
    else:
        jeton.created = timezone.now()
        jeton.save(update_fields=["created"])
    return jeton.key


def fermer_sessions(utilisateur):
    Token.objects.filter(user=utilisateur).delete()
