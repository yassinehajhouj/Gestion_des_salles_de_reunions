from pathlib import Path

from django.core.files import File
from django.core.management.base import BaseCommand, CommandError
from django.db import transaction

from gestion.models import Reunion, Salle, Utilisateur

IMAGES = Path(__file__).resolve().parents[2] / "donnees_initiales" / "images"

SALLES = [
    ("S.R de Direction Système", 20, "Pôle LGV", "salle2.jpg"),
    ("S.R de Direction Gestion Projet", 15, "Pôle LGV", "salle6.jpg"),
    ("S.R de Direction Équipement Ferroviaire", 20, "Pôle LGV", "salle3.jpg"),
    ("S.R de Direction Technique", 15, "Pôle LGV", "salle4.jpg"),
    ("S.R d'établissement de production des trains", 15, "Pôle Fret et Logistique", "salle5.jpg"),
    ("S.R de Direction Support", 15, "Pôle LGV", "salle1.jpg"),
]

UTILISATEURS = [
    ("yassine", True, "ADMIN"),
    ("youssef", True, "ADMIN"),
    ("ayman", True, "ADMIN"),
    ("zouhair", False, "USER"),
    ("ahmed", True, "USER"),
    ("nabil", False, "USER"),
]

# organisateur, n° de salle, date, début, fin, objectif, participants
REUNIONS = [
    ("yassine", 2, "2025-08-14", "10:30", "11:30", "Répartir les tâches d'un projet",
     "yassine,youssef,nabil,zouhair,ayman"),
    ("youssef", 1, "2025-08-20", "14:00", "15:30", "Présentation d'un projet",
     "yassine,youssef,nabil,zouhair"),
    ("ayman", 4, "2025-08-25", "16:30", "18:00", "Faire le point sur l'avancement",
     "yassine,youssef,ayman,zouhair"),
    ("zouhair", 3, "2025-08-28", "11:00", "12:30", "Préparer un événement",
     "yassine,ayman,nabil,zouhair"),
]  # fmt: skip


class Command(BaseCommand):
    help = "Charge les données de démonstration (mot de passe de tous les comptes : 123456)."

    @transaction.atomic
    def handle(self, *args, **options):
        if Utilisateur.objects.exists() or Salle.objects.exists():
            raise CommandError("La base contient déjà des données : rien n'a été modifié.")

        utilisateurs = {
            login: Utilisateur.objects.create_user(
                login, f"{login}@gmail.com", "123456", etat=etat, role=role
            )
            for login, etat, role in UTILISATEURS
        }
        salles = []
        for nom, capacite, position, photo in SALLES:
            salle = Salle(nom=nom, capacite=capacite, position=position)
            with (IMAGES / photo).open("rb") as fichier:
                salle.photo.save(photo, File(fichier))
            salles.append(salle)
        for organisateur, salle, date, debut, fin, objectif, participants in REUNIONS:
            reunion = Reunion.objects.create(
                organisateur=utilisateurs[organisateur],
                salle=salles[salle - 1],
                date=date,
                heure_debut=debut,
                heure_fin=fin,
                objectif=objectif,
            )
            reunion.participants.set(utilisateurs[p] for p in participants.split(","))
        self.stdout.write(self.style.SUCCESS("Données de démonstration chargées."))
