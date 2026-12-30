from rest_framework.permissions import SAFE_METHODS, BasePermission


class EstAdmin(BasePermission):
    message = "Action réservée aux administrateurs."

    def has_permission(self, request, view):
        return request.user.is_authenticated and request.user.est_admin


class LectureOuAdmin(EstAdmin):
    def has_permission(self, request, view):
        if request.method in SAFE_METHODS:
            return request.user.is_authenticated
        return super().has_permission(request, view)


class OrganisateurOuAdmin(BasePermission):
    """Une réunion à venir n'est modifiable que par son organisateur ou un administrateur."""

    def has_permission(self, request, view):
        return request.user.is_authenticated

    def has_object_permission(self, request, view, reunion):
        if request.method in SAFE_METHODS:
            return True
        if not request.user.est_admin and reunion.organisateur_id != request.user.id:
            self.message = "Vous n'avez pas les droits sur cette réunion."
            return False
        if reunion.est_passee:
            self.message = "Réunion passée : modification impossible."
            return False
        return True
