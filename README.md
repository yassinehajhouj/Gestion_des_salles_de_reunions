# Gestion des salles de réunion

Application web Full Stack de réservation de salles de réunion, réalisée dans le contexte de l'ONCF. Elle est modélisée en **UML** et développée avec **React** (front-end), **Django** (back-end) et **PostgreSQL** (base de données). Le front-end et le back-end communiquent par une **API REST**.

![Liste des salles](docs/captures/03-salles.png)

## Sommaire

1. [Présentation du projet](#1-présentation-du-projet)
2. [Fonctionnalités](#2-fonctionnalités)
3. [Captures d'écran](#3-captures-décran)
4. [Conception UML](#4-conception-uml)
5. [Architecture technique](#5-architecture-technique)
6. [Sécurité et intégrité des données](#6-sécurité-et-intégrité-des-données)
7. [Installation](#7-installation)
8. [Tests](#8-tests)
9. [Structure du dépôt](#9-structure-du-dépôt)
10. [Limites et perspectives](#10-limites-et-perspectives)

## 1. Présentation du projet

### Problématique

Quand plusieurs services partagent les mêmes salles, une réservation gérée à la main entraîne des doubles réservations, un manque de visibilité sur les disponibilités et aucun contrôle sur qui peut modifier quoi.

### Objectifs

- Centraliser les salles, les réunions et les utilisateurs dans une seule application.
- Empêcher deux réunions d'occuper la même salle au même moment.
- Donner à chacun les droits qui correspondent à son rôle.
- Séparer clairement l'interface, les règles de gestion et les données.

### Évolution

Une première version existait en PHP et MySQL. Le projet a été réécrit avec React, Django et PostgreSQL en conservant ses fonctionnalités.

## 2. Fonctionnalités

| Fonctionnalité | Visiteur | Utilisateur | Administrateur |
| --- | :---: | :---: | :---: |
| Créer un compte, se connecter, réinitialiser son mot de passe | ✔ | | |
| Consulter et rechercher les salles | | ✔ | ✔ |
| Réserver une salle | | ✔ | ✔ |
| Consulter les réunions, filtrer par date et par salle | | ✔ | ✔ |
| Modifier ou supprimer ses propres réunions à venir | | ✔ | ✔ |
| Consulter la liste des utilisateurs | | ✔ | ✔ |
| Gérer son compte et son mot de passe | | ✔ | ✔ |
| Modifier ou supprimer toute réunion à venir | | | ✔ |
| Ajouter, modifier ou supprimer une salle | | | ✔ |
| Modifier un utilisateur, activer ou désactiver son compte | | | ✔ |

### Principales règles de gestion

- Une salle n'accueille qu'une réunion par créneau.
- L'heure de début précède l'heure de fin, et la date ne peut pas être passée.
- Une réunion compte au moins un participant.
- Une réunion passée n'est plus modifiable.
- Une salle liée à une réunion ne peut pas être supprimée.

La liste complète figure dans le [dossier d'analyse et de conception](docs/analyse-conception.md).

## 3. Captures d'écran

Les réunions à venir visibles sur ces captures ont été ajoutées aux données de démonstration pour illustrer les différents cas.

### Connexion et inscription

| Connexion | Inscription |
| :---: | :---: |
| ![Page de connexion](docs/captures/01-connexion.png) | ![Page d'inscription](docs/captures/02-inscription.png) |

### Réservation d'une salle

L'utilisateur choisit la date, les heures, l'objectif et les participants. Ici, le créneau demandé est déjà occupé : la réservation est refusée.

![Réservation refusée car le créneau est occupé](docs/captures/05-reservation-conflit.png)

### Suivi des réunions

L'administrateur peut agir sur toutes les réunions à venir. Les réunions passées sont grisées et verrouillées.

![Liste des réunions vue par un administrateur](docs/captures/06-reunions.png)

Un utilisateur simple (ici `ahmed`) ne peut agir que sur les réunions qu'il organise.

![Liste des réunions vue par un utilisateur](docs/captures/09-reunions-utilisateur.png)

Toute suppression demande une confirmation.

![Fenêtre de confirmation](docs/captures/07-confirmation.png)

### Administration

| Modification d'une salle | Gestion des utilisateurs |
| :---: | :---: |
| ![Formulaire de modification d'une salle](docs/captures/04-formulaire-salle.png) | ![Liste des utilisateurs](docs/captures/08-utilisateurs.png) |

### Version mobile

<img src="docs/captures/10-mobile.png" alt="Liste des salles sur mobile" width="300">

## 4. Conception UML

### Cas d'utilisation

![Diagramme de cas d'utilisation](docs/uml/1-cas-utilisation.svg)

### Classes

Un utilisateur **organise** des réunions et **participe** à des réunions : ce sont deux associations distinctes. Chaque réunion se déroule dans une seule salle.

![Diagramme de classes](docs/uml/2-classes.svg)

### Séquence d'une réservation

![Diagramme de séquence de la réservation](docs/uml/4-sequence-reservation.svg)

Autres diagrammes : [séquence de la connexion](docs/uml/3-sequence-connexion.svg), [activité de la réservation](docs/uml/5-activite-reservation.svg) et [déploiement](docs/uml/6-deploiement.svg). Les sources PlantUML sont dans [docs/uml](docs/uml).

## 5. Architecture technique

```mermaid
flowchart LR
    N["Navigateur<br/>React"] -- "JSON sur HTTP" --> A["API REST<br/>Django REST Framework"]
    A -- "SQL" --> B[("PostgreSQL")]
    A -- "fichiers" --> M["Photos des salles"]
```

| Couche | Technologies | Rôle |
| --- | --- | --- |
| Front-end | React 19, React Router 7, Vite 8 | Écrans, navigation, appels à l'API |
| Back-end | Python, Django 6, Django REST Framework | Règles de gestion, droits, validation |
| Base de données | PostgreSQL | Stockage et contraintes d'intégrité |
| Modélisation | UML, PlantUML | Analyse et conception |

### Aperçu de l'API REST

| Méthode | Route | Action |
| --- | --- | --- |
| `POST` | `/api/auth/connexion/` | Ouvrir une session |
| `GET` | `/api/salles/?nom=` | Rechercher les salles |
| `POST` | `/api/salles/` | Ajouter une salle (administrateur) |
| `GET` | `/api/reunions/?date=&salle=` | Filtrer les réunions |
| `POST` | `/api/reunions/` | Réserver une salle |
| `PUT` | `/api/reunions/{id}/` | Modifier une réunion |
| `DELETE` | `/api/reunions/{id}/` | Supprimer une réunion |
| `POST` | `/api/utilisateurs/{id}/etat/` | Activer ou désactiver un compte (administrateur) |

Toutes les routes, avec leurs droits d'accès et leurs codes de réponse, sont décrites dans le [dossier de conception](docs/analyse-conception.md#4-api-rest).

## 6. Sécurité et intégrité des données

- **Mots de passe** : ils sont hachés avec PBKDF2 et jamais stockés en clair.
- **Sessions** : l'authentification repose sur un jeton valable 12 heures, supprimé à la déconnexion, au changement de mot de passe et à la désactivation du compte.
- **Droits** : l'API les contrôle à chaque requête. Masquer un bouton dans l'interface ne suffirait pas.
- **Réservations simultanées** : la salle est verrouillée en base (`SELECT … FOR UPDATE`) pendant la vérification du créneau. Deux demandes envoyées en même temps ne peuvent donc pas être acceptées toutes les deux.
- **Mot de passe oublié** : un lien à usage unique est envoyé par email. La réponse ne révèle pas si l'adresse est inscrite.
- **Photos** : le format et la taille (2 Mo maximum) sont vérifiés par le serveur.
- **Configuration** : les informations secrètes sont dans `backend/.env`, exclu du dépôt.

## 7. Installation

**Prérequis** : Python 3.12 ou plus, Node.js 22 ou plus, PostgreSQL 15 ou plus. Les commandes sont données pour Windows (PowerShell), depuis la racine du projet.

### Étape 1 : base de données

```powershell
createdb -U postgres gestion_salles
```

Si `createdb` n'est pas reconnu, utiliser son chemin complet, par exemple `& "C:\Program Files\PostgreSQL\18\bin\createdb.exe"`.

### Étape 2 : back-end

```powershell
cd backend
python -m venv .venv
.venv\Scripts\python -m pip install -r requirements.txt
copy .env.example .env
```

Dans `backend/.env`, renseigner `DB_PASSWORD` (mot de passe PostgreSQL) et `DJANGO_SECRET_KEY` (longue chaîne aléatoire), puis :

```powershell
.venv\Scripts\python manage.py migrate
.venv\Scripts\python manage.py charger_donnees
.venv\Scripts\python manage.py runserver
```

### Étape 3 : front-end

Dans un second terminal :

```powershell
cd frontend
npm install
npm run dev
```

Ouvrir ensuite <http://localhost:3000>.

### Comptes de démonstration

Mot de passe commun : `123456`. Ces comptes sont réservés à la démonstration.

| Login | Rôle | État |
| --- | --- | --- |
| `yassine`, `youssef`, `ayman` | Administrateur | Activé |
| `ahmed` | Utilisateur | Activé |
| `zouhair`, `nabil` | Utilisateur | Désactivé |

Pour partir d'une base vide, remplacer `charger_donnees` par `createsuperuser`.

Sans serveur SMTP configuré, le lien de réinitialisation du mot de passe s'affiche dans le terminal de Django.

## 8. Tests

Le back-end compte 21 tests automatisés. Ils couvrent l'authentification, les droits, la gestion des salles et des photos, les conflits de réservation, les réunions passées et les filtres.

```powershell
cd backend
.venv\Scripts\python manage.py test
```

## 9. Structure du dépôt

```
backend/
  config/              Configuration de Django
  gestion/             Modèles, API, droits, tests et données de démonstration
frontend/
  src/pages/           Écrans de l'application
  src/composants/      Éléments réutilisables (menu, pagination, confirmation…)
docs/
  analyse-conception.md
  uml/                 Diagrammes et sources PlantUML
  captures/            Captures d'écran
```

## 10. Limites et perspectives

- La capacité de la salle est affichée, mais elle n'est pas comparée au nombre de participants.
- Les participants ne reçoivent pas d'invitation par email.
- Un affichage en calendrier faciliterait la recherche d'un créneau libre.
- La configuration fournie est destinée au développement. Une mise en production demanderait un serveur web, HTTPS et un serveur d'emails.
