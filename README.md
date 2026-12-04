# La Tournée des crèmeries — Projet Web 1 (582-32W-MA)

Application Web de l'Association des glaciers et des glacières du Canada.
PHP orienté objet (MVC), Twig, MySQL (PDO), HTML, CSS et JavaScript vanilla.

## Lien 
https://github.com/StephannieMagnan/cremeries
http://e2596350.webdevmaisonneuve.ca/cremeries/

## État : sprint 1 — utilisateurs, gestion client, login

- Création de compte client : prénom, nom, courriel, date de naissance, téléphone et mot de passe, tous obligatoires (validation JS + PHP, critères en direct, `password_hash()`)
- Connexion / déconnexion (`password_verify()`, `session_regenerate_id()`, jeton CSRF, déconnexion en POST)
- Rôles (client, admin) et contrôle d'accès sur les routes privées (ex. : Mes crèmeries réservé à l'admin)
- Navigation complète du site ; les pages des sprints suivants affichent « bientôt disponible »
- Profil client : consultation et modification, villes selon la province (API, sans rechargement)

## Structure

| Dossier        | Rôle                                                                      |
|----------------|---------------------------------------------------------------------------|
| `Models/`      | Modèles : une classe par table, accès à la base avec PDO (`CRUD` hérite de `PDO`) |
| `Controllers/` | Contrôleurs : méthodes d'action appelées par les routes                   |
| `views/`       | Vues Twig (`.php.twig`) : gabarit commun, pages, partiels                  |
| `Routes/`      | Routeur (`Route.php`, paramètres `{id}`) et liste des routes (`web.php`)   |
| `Providers/`   | Services : affichage Twig et JSON, session, authentification, validation, règles du mot de passe |
| `config/`      | Configuration de la base de données (`config.php` n'est pas publié)        |
| `css/main.css`           | Feuille principale : importe les thèmes et contient les styles communs |
| `css/Theme-clair/`, `css/Theme-sombre/` | Couleurs de chaque thème                      |
| `js/`, `fonts/`          | Scripts et polices (WOFF2)                                         |

## Installation

1. Démarrer MySQL avec XAMPP, puis importer `cremeries.sql` dans phpMyAdmin.
   Le script crée la base `cremeries`, ses tables et les données de démonstration.
2. Copier `config/config.exemple.php` sous le nom `config/config.php` et entrer les accès à la base.
3. Installer les dépendances : `composer install` (crée le dossier `vendor/`).
4. Lancer le serveur PHP intégré depuis le dossier du projet :
   `php -S localhost:8000 serveur.php`
5. Ouvrir `http://localhost:8000` dans le navigateur. Pour arrêter le serveur : `Ctrl + C`.

## Comptes de démonstration

| Rôle   | Courriel              | Mot de passe |
|--------|-----------------------|--------------|
| Admin  | josee@exemple.ca      | Admin123!    |
| Client | melodie@exemple.ca    | Client123!   |
| Admin  | thomas@exemple.ca     | Admin123!    |
| Client | camille@exemple.ca    | Client123!   |

## Routes

| Méthode | Route            | Fonction                                   | Accès     |
|---------|------------------|--------------------------------------------|-----------|
| GET     | `/`              | Accueil                                    | Tous      |
| GET     | `/register`      | Formulaire de création de compte           | Visiteur  |
| POST    | `/register`      | Créer le compte client                     | Visiteur  |
| GET     | `/login`         | Formulaire de connexion                    | Visiteur  |
| POST    | `/login`         | Se connecter                               | Visiteur  |
| POST    | `/logout`        | Se déconnecter                             | Connecté  |
| GET     | `/account`       | Afficher le profil                         | Connecté  |
| GET     | `/account/edit`  | Formulaire de modification du profil       | Connecté  |
| POST    | `/account/edit`  | Enregistrer le profil                      | Connecté  |
| GET     | `/account/orders`| Mes commandes (contenu au sprint 3)        | Connecté  |
| GET     | `/shops/favorites` | Mes favoris (contenu au sprint 3)        | Connecté  |
| GET     | `/shops/owned`   | Mes crèmeries (contenu au sprint 2)        | Admin     |

## API JSON

Toutes les réponses sont en JSON (`Content-Type: application/json`).
En cas d'erreur, le format est toujours `{ "erreur": "message" }` avec un code HTTP 400, 404 ou 500.

### POST `/api/cities`

Villes d'une province, triées par nom.

- Corps : `{ "province_id": 9 }` (JSON) ou `province_id=9` (formulaire)
- 200 : `[ { "id": 15, "name": "Montréal" }, { "id": 17, "name": "Sherbrooke" } ]`
- 400 : identifiant manquant ou invalide — 404 : province inexistante

### POST `/api/account/password/validate`

Critères du mot de passe remplis pendant la saisie. Le mot de passe n'est ni enregistré ni journalisé.
La validation finale est refaite par le serveur à la création du compte.

- Corps : `{ "password": "Glace!2026" }`
- 200 : `{ "valide": true, "criteres": [ { "cle": "longueur", "libelle": "Au moins 8 caractères", "rempli": true }, … ] }`
- 400 : mot de passe manquant

## Polices

| Police        | Fichiers                            |
|---------------|-------------------------------------|
| BudgePair     | `fonts/budgepair-regular.woff2`     |
| Super Popstar | `fonts/super-popstar-regular.woff2` |
| Castelle      | `fonts/castelle-*.woff2`            |