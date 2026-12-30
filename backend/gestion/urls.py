from django.urls import include, path
from rest_framework.routers import DefaultRouter

from . import views

routeur = DefaultRouter()
routeur.register("salles", views.SalleViewSet, "salle")
routeur.register("reunions", views.ReunionViewSet, "reunion")
routeur.register("utilisateurs", views.UtilisateurViewSet, "utilisateur")

urlpatterns = [
    path("auth/connexion/", views.ConnexionView.as_view()),
    path("auth/deconnexion/", views.DeconnexionView.as_view()),
    path("auth/inscription/", views.InscriptionView.as_view()),
    path("auth/moi/", views.MonCompteView.as_view()),
    path("auth/changer-mot-de-passe/", views.ChangerMotDePasseView.as_view()),
    path("auth/mot-de-passe-oublie/", views.MotDePasseOublieView.as_view()),
    path("auth/reinitialiser/", views.ReinitialiserView.as_view()),
    path("", include(routeur.urls)),
]
