# Gestion des salles de réunion

Application web Full Stack : **React** (front-end), **Django REST Framework** (API REST) et **PostgreSQL** (base de données).

L'analyse, les diagrammes UML et la liste des routes de l'API sont dans [docs/analyse-conception.md](docs/analyse-conception.md).

## Prérequis

Python 3.12 ou plus, Node.js 22 ou plus, PostgreSQL 15 ou plus.

## Installation (Windows, PowerShell)

**1. Base de données**

```powershell
createdb -U postgres gestion_salles
```

**2. Back-end**

```powershell
cd backend
python -m venv .venv
.venv\Scripts\python -m pip install -r requirements.txt
copy .env.example .env      # puis renseigner DB_PASSWORD et DJANGO_SECRET_KEY
.venv\Scripts\python manage.py migrate
.venv\Scripts\python manage.py charger_donnees
.venv\Scripts\python manage.py runserver
```

**3. Front-end**, dans un second terminal

```powershell
cd frontend
npm install
npm run dev
```

L'application est disponible sur <http://localhost:3000>.

## Comptes de démonstration

Mot de passe commun : `123456` (à ne pas utiliser en production).

| Login | Rôle | État |
| --- | --- | --- |
| yassine, youssef, ayman | ADMIN | activé |
| ahmed | USER | activé |
| zouhair, nabil | USER | désactivé |

Pour partir d'une base vide, remplacer `charger_donnees` par `createsuperuser`.

## Emails

Sans serveur SMTP configuré dans `backend/.env`, le lien de réinitialisation du mot de passe s'affiche dans le terminal de Django.

## Tests

```powershell
cd backend
.venv\Scripts\python manage.py test
```

## Structure

```
backend/     API REST Django (application « gestion »)
frontend/    Interface React
docs/        Analyse, conception et diagrammes UML
```
