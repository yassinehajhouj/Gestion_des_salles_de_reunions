from django.contrib.auth.models import AbstractBaseUser, BaseUserManager
from django.core.validators import FileExtensionValidator, MinValueValidator
from django.db import models
from django.db.models.functions import Lower
from django.utils import timezone


class UtilisateurManager(BaseUserManager):
    def get_by_natural_key(self, login):
        # Le login n'est pas sensible à la casse.
        return self.get(login__iexact=login)

    def create_user(self, login, email, password=None, **champs):
        utilisateur = self.model(login=login, email=self.normalize_email(email), **champs)
        utilisateur.set_password(password)
        utilisateur.save(using=self._db)
        return utilisateur

    def create_superuser(self, login, email, password=None, **champs):
        champs["role"] = Utilisateur.Role.ADMIN
        return self.create_user(login, email, password, **champs)


class Utilisateur(AbstractBaseUser):
    class Role(models.TextChoices):
        USER = "USER", "Utilisateur"
        ADMIN = "ADMIN", "Administrateur"

    login = models.CharField(max_length=50, unique=True)
    email = models.EmailField(max_length=255, unique=True)
    role = models.CharField(max_length=5, choices=Role.choices, default=Role.USER)
    etat = models.BooleanField("compte activé", default=True)

    USERNAME_FIELD = "login"
    EMAIL_FIELD = "email"
    REQUIRED_FIELDS = ["email"]

    objects = UtilisateurManager()

    class Meta:
        constraints = [
            models.UniqueConstraint(Lower("login"), name="login_unique_sans_casse"),
            models.UniqueConstraint(Lower("email"), name="email_unique_sans_casse"),
        ]

    def __str__(self):
        return self.login

    @property
    def is_active(self):
        return self.etat

    @property
    def est_admin(self):
        return self.role == self.Role.ADMIN


class Salle(models.Model):
    nom = models.CharField(max_length=100)
    capacite = models.PositiveIntegerField(validators=[MinValueValidator(1)])
    position = models.CharField("localisation", max_length=200)
    photo = models.ImageField(
        upload_to="salles/",
        blank=True,
        validators=[FileExtensionValidator(["jpg", "jpeg", "png", "gif"])],
    )

    class Meta:
        ordering = ["id"]

    def __str__(self):
        return self.nom


class Reunion(models.Model):
    organisateur = models.ForeignKey(
        Utilisateur, on_delete=models.PROTECT, related_name="reunions_organisees"
    )
    salle = models.ForeignKey(Salle, on_delete=models.PROTECT, related_name="reunions")
    date = models.DateField()
    heure_debut = models.TimeField()
    heure_fin = models.TimeField()
    objectif = models.CharField(max_length=255)
    participants = models.ManyToManyField(Utilisateur, related_name="reunions")

    class Meta:
        ordering = ["-date", "-heure_debut", "-id"]
        constraints = [
            models.CheckConstraint(
                condition=models.Q(heure_debut__lt=models.F("heure_fin")),
                name="heure_debut_avant_heure_fin",
            )
        ]

    def __str__(self):
        return f"{self.objectif} ({self.date})"

    @property
    def est_passee(self):
        return self.date < timezone.localdate()

    def en_conflit(self):
        """Indique si une autre réunion occupe la salle sur ce créneau.

        Les bornes sont incluses : une réunion ne peut pas commencer à la
        minute exacte où la précédente se termine.
        """
        return (
            Reunion.objects.filter(
                salle=self.salle,
                date=self.date,
                heure_debut__lte=self.heure_fin,
                heure_fin__gte=self.heure_debut,
            )
            .exclude(pk=self.pk)
            .exists()
        )
