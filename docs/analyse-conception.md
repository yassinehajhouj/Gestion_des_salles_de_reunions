# Analyse et conception

Application web Full Stack de gestion des salles de réunion.

## 1. Analyse des besoins

### Acteurs

| Acteur | Rôle |
| --- | --- |
| Visiteur | Personne non connectée : crée un compte, se connecte ou réinitialise son mot de passe. |
| Utilisateur (`USER`) | Consulte les salles, réserve, gère ses propres réunions et son compte. |
| Administrateur (`ADMIN`) | Dispose des droits d'un utilisateur et gère les salles, les comptes et toutes les réunions à venir. |

### Besoins fonctionnels

- **Comptes** : inscription, connexion, déconnexion, modification du login et de l'email, changement de mot de passe, réinitialisation par email.
- **Salles** : liste paginée, recherche par nom ; ajout, modification et suppression avec photo (administrateur).
- **Réunions** : réservation d'une salle, liste paginée filtrée par date et par salle, modification et suppression.
- **Utilisateurs** : liste paginée, recherche par login ; modification du rôle, activation et désactivation (administrateur).

### Règles de gestion

1. Une salle n'accueille qu'une réunion à la fois. Les bornes sont incluses : après une réunion finissant à 11:00, la suivante commence au plus tôt à 11:01.
2. L'heure de début précède l'heure de fin, et une réunion n'est jamais placée à une date passée.
3. Une réunion compte au moins un participant, choisi parmi les comptes activés.
4. Seul l'organisateur ou un administrateur modifie ou supprime une réunion.
5. Une réunion passée n'est plus modifiable ni supprimable.
6. Une salle liée à au moins une réunion ne peut pas être supprimée.
7. Le login et l'email sont uniques, sans distinction entre majuscules et minuscules.
8. Un compte désactivé ne peut plus se connecter ; ses sessions ouvertes sont fermées.
9. Une photo est au format JPG, PNG ou GIF et pèse 2 Mo au maximum.

### Besoins non fonctionnels

- **Sécurité** : mots de passe hachés (PBKDF2), jeton valable 12 heures, droits contrôlés par l'API et pas seulement par l'interface.
- **Intégrité** : contraintes en base de données et verrouillage de la salle pendant une réservation, pour éviter les doubles réservations simultanées.
- **Ergonomie** : interface en français, utilisable sur ordinateur et sur mobile.

## 2. Modélisation UML

Les sources PlantUML (`.puml`) se trouvent à côté des images dans [`uml/`](uml/).

### Cas d'utilisation

![Diagramme de cas d'utilisation](uml/1-cas-utilisation.svg)

### Classes

![Diagramme de classes](uml/2-classes.svg)

### Séquence : connexion

![Diagramme de séquence de la connexion](uml/3-sequence-connexion.svg)

### Séquence : réservation

![Diagramme de séquence de la réservation](uml/4-sequence-reservation.svg)

### Activité : réservation

![Diagramme d'activité de la réservation](uml/5-activite-reservation.svg)

### Déploiement

![Diagramme de déploiement](uml/6-deploiement.svg)

## 3. Architecture

| Couche | Technologie | Responsabilité |
| --- | --- | --- |
| Présentation | React, React Router, Vite | Écrans, navigation, appels à l'API |
| Services | Django, Django REST Framework | Règles de gestion, droits, validation |
| Données | PostgreSQL | Stockage, contraintes d'intégrité |

## 4. API REST

Toutes les routes commencent par `/api/`. Sauf mention « public », elles exigent l'en-tête `Authorization: Token <jeton>`.

| Méthode | Route | Accès | Action |
| --- | --- | --- | --- |
| POST | `auth/connexion/` | public | Ouvrir une session |
| POST | `auth/inscription/` | public | Créer un compte |
| POST | `auth/mot-de-passe-oublie/` | public | Envoyer le lien de réinitialisation |
| POST | `auth/reinitialiser/` | public | Choisir un nouveau mot de passe |
| POST | `auth/deconnexion/` | connecté | Fermer la session |
| GET, PUT, PATCH | `auth/moi/` | connecté | Consulter, modifier son compte |
| POST | `auth/changer-mot-de-passe/` | connecté | Changer son mot de passe |
| GET | `salles/?nom=&page=` | connecté | Rechercher les salles |
| POST | `salles/` | administrateur | Ajouter une salle |
| GET | `salles/{id}/` | connecté | Consulter une salle |
| PUT, PATCH, DELETE | `salles/{id}/` | administrateur | Modifier, supprimer une salle |
| GET | `reunions/?date=&salle=&page=` | connecté | Filtrer les réunions |
| POST | `reunions/` | connecté | Réserver une salle |
| GET | `reunions/{id}/` | connecté | Consulter une réunion |
| PUT, PATCH, DELETE | `reunions/{id}/` | organisateur ou administrateur | Modifier, supprimer une réunion |
| GET | `utilisateurs/?login=&page=` | connecté | Rechercher les utilisateurs |
| GET | `utilisateurs/actifs/` | connecté | Lister les participants possibles |
| GET | `utilisateurs/{id}/` | connecté | Consulter un utilisateur |
| PUT, PATCH | `utilisateurs/{id}/` | administrateur | Modifier un utilisateur |
| POST | `utilisateurs/{id}/etat/` | administrateur | Activer ou désactiver un compte |

Codes de réponse : `200`, `201` et `204` en cas de succès, `400` données refusées, `401` session absente ou expirée, `403` droits insuffisants, `404` ressource introuvable, `409` salle encore utilisée.
