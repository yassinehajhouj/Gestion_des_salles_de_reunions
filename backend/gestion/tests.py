import re
import shutil
import tempfile
from datetime import timedelta
from io import BytesIO

from django.core import mail
from django.core.files.uploadedfile import SimpleUploadedFile
from django.test import override_settings
from django.utils import timezone
from PIL import Image
from rest_framework.authtoken.models import Token
from rest_framework.test import APITestCase

from .models import Reunion, Salle, Utilisateur

MEDIA_TEST = tempfile.mkdtemp()


def image(nom="photo.png"):
    contenu = BytesIO()
    Image.new("RGB", (4, 4)).save(contenu, "PNG")
    return SimpleUploadedFile(nom, contenu.getvalue(), "image/png")


# Hachage rapide : les tests créent de nombreux comptes.
@override_settings(PASSWORD_HASHERS=["django.contrib.auth.hashers.MD5PasswordHasher"])
class Base(APITestCase):
    def setUp(self):
        creer = Utilisateur.objects.create_user
        self.admin = creer("admin", "admin@ex.ma", "secret", role="ADMIN")
        self.user = creer("ahmed", "ahmed@ex.ma", "secret")
        self.autre = creer("nabil", "nabil@ex.ma", "secret")
        self.inactif = creer("zouhair", "zouhair@ex.ma", "secret", etat=False)
        self.salle = Salle.objects.create(nom="Atlas", capacite=10, position="Étage 1")
        self.demain = timezone.localdate() + timedelta(days=1)

    def en_tant_que(self, utilisateur):
        self.client.force_authenticate(utilisateur)

    def reunion(self, **champs):
        donnees = {
            "salle": self.salle.id,
            "date": str(self.demain),
            "heure_debut": "10:00",
            "heure_fin": "11:00",
            "objectif": "Point projet",
            "participants": [self.user.id],
        }
        return {**donnees, **champs}

    def creer_reunion(self, organisateur, date=None):
        reunion = Reunion.objects.create(
            organisateur=organisateur, salle=self.salle, date=date or self.demain,
            heure_debut="10:00", heure_fin="11:00", objectif="Point",
        )  # fmt: skip
        reunion.participants.add(organisateur)
        return reunion


class AuthentificationTests(Base):
    def connexion(self, login, mot_de_passe="secret"):
        return self.client.post(
            "/api/auth/connexion/", {"login": login, "mot_de_passe": mot_de_passe}
        )

    def test_connexion_puis_deconnexion(self):
        reponse = self.connexion("AHMED")
        self.assertEqual(reponse.status_code, 200)
        self.client.credentials(HTTP_AUTHORIZATION=f"Token {reponse.data['jeton']}")
        self.assertEqual(self.client.get("/api/auth/moi/").data["login"], "ahmed")
        self.assertEqual(self.client.post("/api/auth/deconnexion/").status_code, 204)
        self.assertEqual(self.client.get("/api/auth/moi/").status_code, 401)

    def test_connexion_refusee(self):
        self.assertContains(self.connexion("ahmed", "faux"), "incorrects", status_code=400)
        self.assertContains(self.connexion("inconnu"), "incorrects", status_code=400)
        self.assertContains(self.connexion("zouhair"), "désactivé", status_code=400)

    def test_jeton_expire(self):
        cle = self.connexion("ahmed").data["jeton"]
        Token.objects.update(created=timezone.now() - timedelta(hours=13))
        self.client.credentials(HTTP_AUTHORIZATION=f"Token {cle}")
        self.assertEqual(self.client.get("/api/auth/moi/").status_code, 401)

    def test_acces_anonyme_refuse(self):
        for ressource in ("salles", "reunions", "utilisateurs", "utilisateurs/actifs"):
            self.assertEqual(self.client.get(f"/api/{ressource}/").status_code, 401)

    def test_inscription(self):
        donnees = {
            "login": "karim", "email": "karim@ex.ma", "mot_de_passe": "abc",
            "confirmation": "abc", "role": "ADMIN",
        }  # fmt: skip
        url = "/api/auth/inscription/"
        for erreur in (
            {"login": "abc"}, {"login": "Ahmed"}, {"email": "AHMED@ex.ma"},
            {"email": "x"}, {"confirmation": "abd"},
        ):  # fmt: skip
            self.assertEqual(self.client.post(url, {**donnees, **erreur}).status_code, 400, erreur)
        self.assertEqual(self.client.post(url, donnees).status_code, 201)
        self.assertEqual(Utilisateur.objects.get(login="karim").role, "USER")
        self.assertEqual(self.connexion("karim", "abc").status_code, 200)

    def test_mon_compte(self):
        self.en_tant_que(self.user)
        reponse = self.client.patch("/api/auth/moi/", {"login": "ahmed2", "role": "ADMIN"})
        self.assertEqual((reponse.data["login"], reponse.data["role"]), ("ahmed2", "USER"))
        reponse = self.client.patch("/api/auth/moi/", {"login": "Admin"})
        self.assertEqual(reponse.status_code, 400)

    def test_changer_mot_de_passe(self):
        cle = self.connexion("ahmed").data["jeton"]
        self.client.credentials(HTTP_AUTHORIZATION=f"Token {cle}")
        url = "/api/auth/changer-mot-de-passe/"
        donnees = {"ancien": "secret", "nouveau": "nouveau", "confirmation": "nouveau"}
        for erreur in ({"ancien": "faux"}, {"confirmation": "autre"}):
            self.assertEqual(self.client.post(url, {**donnees, **erreur}).status_code, 400)
        nouvelle_cle = self.client.post(url, donnees).data["jeton"]
        self.assertNotEqual(cle, nouvelle_cle)
        self.assertEqual(self.client.get("/api/auth/moi/").status_code, 401)
        self.client.credentials()
        self.assertEqual(self.connexion("ahmed", "nouveau").status_code, 200)

    def test_mot_de_passe_oublie(self):
        url = "/api/auth/mot-de-passe-oublie/"
        self.assertEqual(self.client.post(url, {"email": "inconnu@ex.ma"}).status_code, 200)
        self.assertEqual(len(mail.outbox), 0)
        self.client.post(url, {"email": "ahmed@ex.ma"})
        uid, jeton = re.search(r"/reinitialiser/([^/]+)/(\S+)", mail.outbox[0].body).groups()
        url = "/api/auth/reinitialiser/"
        donnees = {"uid": uid, "jeton": jeton, "mot_de_passe": "change"}
        for erreur in ({"jeton": "x"}, {"uid": "é"}, {"uid": "AAAA"}):
            self.assertEqual(self.client.post(url, {**donnees, **erreur}).status_code, 400)
        self.assertEqual(self.client.post(url, donnees).status_code, 204)
        self.assertEqual(self.connexion("ahmed", "change").status_code, 200)
        # Le lien ne sert qu'une fois.
        self.assertEqual(self.client.post(url, donnees).status_code, 400)


class UtilisateurTests(Base):
    def test_liste(self):
        self.en_tant_que(self.user)
        logins = [u["login"] for u in self.client.get("/api/utilisateurs/").data["results"]]
        self.assertEqual(logins, ["admin", "zouhair", "nabil", "ahmed"])
        self.assertEqual(self.client.get("/api/utilisateurs/?login=AHM").data["count"], 1)
        actifs = [u["login"] for u in self.client.get("/api/utilisateurs/actifs/").data]
        self.assertEqual(actifs, ["admin", "ahmed", "nabil"])

    def test_gestion_reservee_aux_admins(self):
        url = f"/api/utilisateurs/{self.autre.id}/"
        self.en_tant_que(self.user)
        self.assertEqual(self.client.patch(url, {"role": "ADMIN"}).status_code, 403)
        self.assertEqual(self.client.post(url + "etat/", {"etat": False}, "json").status_code, 403)
        self.en_tant_que(self.admin)
        self.assertEqual(self.client.patch(url, {"role": "ADMIN"}).data["role"], "ADMIN")
        self.assertIs(self.client.post(url + "etat/", {"etat": False}, "json").data["etat"], False)
        self.assertIs(self.client.post(url + "etat/", {"etat": True}, "json").data["etat"], True)


@override_settings(MEDIA_ROOT=MEDIA_TEST)
class SalleTests(Base):
    @classmethod
    def tearDownClass(cls):
        super().tearDownClass()
        shutil.rmtree(MEDIA_TEST, ignore_errors=True)

    def test_recherche_et_pagination(self):
        for i in range(7):
            Salle.objects.create(nom=f"Rif {i}", capacite=5, position="RDC")
        self.en_tant_que(self.user)
        reponse = self.client.get("/api/salles/?nom=rif")
        self.assertEqual((reponse.data["count"], len(reponse.data["results"])), (7, 6))

    def test_gestion(self):
        donnees = {"nom": "Rif", "capacite": 5, "position": "RDC"}
        self.en_tant_que(self.user)
        self.assertEqual(self.client.post("/api/salles/", donnees).status_code, 403)
        self.en_tant_que(self.admin)
        self.assertEqual(
            self.client.post("/api/salles/", {**donnees, "capacite": 0}).status_code, 400
        )
        reponse = self.client.post("/api/salles/", {**donnees, "photo": image()})
        self.assertEqual(reponse.status_code, 201)
        salle = Salle.objects.get(pk=reponse.data["id"])
        stockage, ancienne = salle.photo.storage, salle.photo.name
        url = f"/api/salles/{salle.id}/"
        self.client.patch(url, {"photo": image("autre.png")})
        salle.refresh_from_db()
        self.assertFalse(stockage.exists(ancienne))
        self.assertTrue(stockage.exists(salle.photo.name))
        self.assertEqual(self.client.delete(url).status_code, 204)
        self.assertFalse(stockage.exists(salle.photo.name))

    def test_photo_invalide(self):
        self.en_tant_que(self.admin)
        url = f"/api/salles/{self.salle.id}/"
        trop_lourde = image()
        trop_lourde.write(b"0" * (2 * 1024 * 1024 + 1))
        trop_lourde.size = 2 * 1024 * 1024 + 1
        trop_lourde.seek(0)
        for photo in (SimpleUploadedFile("x.png", b"texte"), image("x.php"), trop_lourde):
            self.assertEqual(self.client.patch(url, {"photo": photo}).status_code, 400)

    def test_suppression_salle_occupee(self):
        self.creer_reunion(self.user)
        self.en_tant_que(self.admin)
        self.assertEqual(self.client.delete(f"/api/salles/{self.salle.id}/").status_code, 409)


class ReunionTests(Base):
    def creer(self, **champs):
        return self.client.post("/api/reunions/", self.reunion(**champs), "json")

    def test_creation(self):
        self.en_tant_que(self.user)
        reponse = self.creer(organisateur=self.admin.id)
        self.assertEqual(reponse.status_code, 201)
        self.assertEqual(reponse.data["organisateur"]["login"], "ahmed")
        self.assertEqual(reponse.data["heure_debut"], "10:00")

    def test_creation_invalide(self):
        self.en_tant_que(self.user)
        hier = str(timezone.localdate() - timedelta(days=1))
        for erreur in (
            {"date": hier}, {"heure_fin": "10:00"}, {"heure_fin": "09:00"},
            {"participants": []}, {"participants": [self.inactif.id]}, {"objectif": ""},
        ):  # fmt: skip
            self.assertEqual(self.creer(**erreur).status_code, 400, erreur)

    def test_conflits(self):
        self.en_tant_que(self.user)
        self.creer()
        for debut, fin in (
            ("10:15", "10:45"), ("09:00", "12:00"), ("09:30", "10:30"), ("11:00", "12:00"),
        ):  # fmt: skip
            reponse = self.creer(heure_debut=debut, heure_fin=fin)
            self.assertContains(reponse, "déjà réservée", status_code=400)
        self.assertEqual(self.creer(heure_debut="11:01", heure_fin="12:00").status_code, 201)
        autre_salle = Salle.objects.create(nom="Rif", capacite=5, position="RDC")
        self.assertEqual(self.creer(salle=autre_salle.id).status_code, 201)

    def test_modification(self):
        reunion = self.creer_reunion(self.user)
        url = f"/api/reunions/{reunion.id}/"
        self.en_tant_que(self.autre)
        self.assertEqual(self.client.patch(url, {"objectif": "X"}).status_code, 403)
        self.assertEqual(self.client.delete(url).status_code, 403)
        for utilisateur in (self.user, self.admin):
            self.en_tant_que(utilisateur)
            # La réunion n'entre pas en conflit avec elle-même.
            reponse = self.client.put(url, self.reunion(heure_fin="11:30"), "json")
            self.assertEqual(reponse.status_code, 200)
            self.assertEqual(reponse.data["organisateur"]["login"], "ahmed")
        self.assertEqual(self.client.delete(url).status_code, 204)

    def test_participant_desactive_conserve(self):
        reunion = self.creer_reunion(self.user)
        reunion.participants.add(self.inactif)
        self.en_tant_que(self.user)
        donnees = self.reunion(participants=[self.user.id, self.inactif.id])
        reponse = self.client.put(f"/api/reunions/{reunion.id}/", donnees, "json")
        self.assertEqual(reponse.status_code, 200)

    def test_reunion_passee_verrouillee(self):
        reunion = self.creer_reunion(self.user, timezone.localdate() - timedelta(days=1))
        url = f"/api/reunions/{reunion.id}/"
        self.en_tant_que(self.admin)
        self.assertEqual(self.client.patch(url, {"objectif": "X"}).status_code, 403)
        self.assertEqual(self.client.delete(url).status_code, 403)
        self.assertIs(self.client.get(url).data["modifiable"], False)

    def test_filtres(self):
        self.creer_reunion(self.user)
        self.en_tant_que(self.user)
        for filtre, total in (
            ("", 1), (f"?date={self.demain}", 1), ("?date=2020-01-01", 0),
            (f"?salle={self.salle.id}", 1), ("?salle=999", 0),
        ):  # fmt: skip
            self.assertEqual(self.client.get(f"/api/reunions/{filtre}").data["count"], total)
        for filtre in ("?date=2020-99-99", "?date=x", "?salle=x"):
            self.assertEqual(self.client.get(f"/api/reunions/{filtre}").status_code, 400)
