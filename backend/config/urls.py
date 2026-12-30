from django.conf import settings
from django.conf.urls.static import static
from django.urls import include, path

urlpatterns = [
    path("api/", include("gestion.urls")),
    # Photos des salles (servies par Django en développement uniquement).
    *static(settings.MEDIA_URL, document_root=settings.MEDIA_ROOT),
]
