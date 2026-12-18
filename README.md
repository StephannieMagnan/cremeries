# La Tournée des crèmeries — Projet Web 1 (582-32W-MA)

Application Web de l'Association des glaciers et des glacières du Canada.
PHP orienté objet (MVC), Twig, MySQL (PDO), HTML, CSS et JavaScript vanilla.

## Lien 
https://github.com/StephannieMagnan/cremeries
http://e2596350.webdevmaisonneuve.ca/cremeries/

## Sprint 1 — utilisateurs, gestion client, login

- Création de compte client : prénom, nom, courriel, date de naissance, téléphone et mot de passe, tous obligatoires (validation JS + PHP, critères en direct, `password_hash()`)
- Connexion / déconnexion (`password_verify()`, `session_regenerate_id()`, jeton CSRF, déconnexion en POST)
- Rôles (client, admin) et contrôle d'accès sur les routes privées (ex. : Mes crèmeries réservé à l'admin)
- Navigation complète du site
- Profil client : consultation et modification, villes selon la province (API, sans rechargement)

## Sprint 2 — crèmeries, produits, commandes, accueil

- Accueil : cartes des crèmeries (image, nom, adresse, ville, description, note), recherche par nom et par province, pagination (9 par page)
- Fiche d'une crèmerie `/shops/{id}` : images, adresse, ville, province et avis (devis, section 6.1)
- Mes crèmeries (administrateur) : ajouter, modifier, supprimer ses propres crèmeries; accès refusé (403) pour les crèmeries des autres, même par l'adresse
- Formulaire de crèmerie : villes selon la province, images dynamiques (1 champ au départ, jusqu'à 3, aperçu, erreur de chargement), validation JS + PHP
- Produits d'une crèmerie : ajouter, modifier, supprimer (un produit déjà commandé est conservé)
- Commandes : modèles `Order` et `OrderItem`, total calculé par requête

## Sprint 3 — recherche, favoris, avis, commandes, thème

- Accueil : recherche par nom, filtres (province, ville, note minimale) et tri (nom A à Z ou Z à A, meilleure note, proximité) **sans rechargement**, à partir de l'API `/api/stores`. Les critères sont gardés dans l'adresse (`URL` et `URLSearchParams`) : la page peut être rechargée ou partagée, et les boutons Précédent / Suivant fonctionnent. Sans JavaScript, le même formulaire est envoyé en GET.
- Tri par proximité : la position est demandée au navigateur (géolocalisation), envoyée dans `latitude` et `longitude`, et le serveur calcule la distance (formule de haversine). En cas de refus, un message explique pourquoi et le tri par nom est utilisé. Les 13 crèmeries ont des coordonnées. Dans le formulaire, `js/geocodage.js` demande la position de l'adresse à l'API Nominatim (OpenStreetMap) avec `fetch` et la place dans des champs cachés `latitude` et `longitude`. Si l'adresse est introuvable, la crèmerie est placée à la fin du tri par proximité.
- Favoris : le cœur ajoute ou retire la crèmerie sans rechargement (`POST /api/favorites`), affiche l'action disponible (♡ / ♥, `aria-pressed`) et un message de confirmation ou d'erreur. Page **Mes favoris** (`/shops/favorites`). Visiteur : le cœur invite à se connecter, puis ramène à la page. Sans JavaScript, le cœur est un formulaire.
- Avis : liste des avis sur la fiche, 5 par page avec la même pagination que l'accueil (`?page=2`, le lien ouvre la page à la section des avis; voir Crèmerie Meu Meu et Hoche Glacé, 9 avis chacune) et formulaire pour les clients (note de 1 à 5 étoiles, commentaire de 10 à 500 caractères, un seul avis par crèmerie). Le nouvel avis apparaît sans rechargement, la note moyenne est mise à jour et le formulaire est retiré. Le serveur vérifie la connexion, le rôle et l'avis déjà donné.
- Menu sur la fiche d'une crèmerie : ses produits et leurs prix (de 4 à 6 produits par crèmerie dans les données de démonstration).
- Mes commandes (`/account/orders`) : date, numéro, statut (payée, annulée) et total calculé. Détail d'une commande (`/account/orders/{id}`) : produits, crèmerie, quantités, prix et sous-totaux. La commande d'un autre client donne une erreur 404.
- Super administrateur (`admin@exemple.ca`, rôle `superadmin`) : page **Utilisateurs** (`/admin/users`) avec recherche par nom ou courriel et filtre par rôle; création d'un administrateur; changement de rôle (client ⇄ administrateur); suppression d'un compte. Un administrateur qui possède des crèmeries reste administrateur et ne peut pas être supprimé; un client qui a des commandes ne peut pas être supprimé; le compte super administrateur ne peut pas être modifié depuis cette page.
- Thème clair / sombre : thème du système par défaut, bouton dans l'en-tête, choix gardé dans `localStorage`.
- API : réponses JSON cohérentes et codes HTTP adaptés (400, 401, 403, 404, 405, 409, 422, 500), jeton CSRF envoyé dans l'en-tête `X-Jeton-CSRF` pour les appels qui modifient des données, messages compréhensibles dans l'interface (serveur injoignable, réponse inattendue).
- Photos des crèmeries téléversées (`<input type="file">`) : JPG ou PNG, 2 Mo au plus, de 1 à 3 photos. Aperçu dès le choix du fichier, message si le fichier n'est pas une image ou est trop lourd; le serveur vérifie le type réel du fichier (`getimagesize()`, sans extension PHP supplémentaire) et l'enregistre sous un nom aléatoire dans `uploads/cremeries/`. En modification, chaque photo peut être remplacée ou retirée; les fichiers remplacés et ceux d'une crèmerie supprimée sont effacés du dossier.
- Commande à partir du menu de la fiche (client connecté) : quantité de chaque produit (0 à 20), total calculé pendant le choix, bouton **Commander**. Le paiement est simulé : la commande est enregistrée avec le statut « payée », reçoit le numéro suivant (`CMD-2026-0051`…) et s'ouvre dans Mes commandes, où chaque commande indique sa crèmerie. Le prix payé vient de la base de données.
- Données de démonstration : 87 produits (gâteau et sandwich à la crème glacée dans toutes les crèmeries), 33 avis, 3 favoris et une commande d'un deuxième client.

## Structure

| Dossier        | Rôle                                                                      |
|----------------|---------------------------------------------------------------------------|
| `Models/`      | Modèles : une classe par table, accès à la base avec PDO (`CRUD` hérite de `PDO`) |
| `Controllers/` | Contrôleurs : méthodes d'action appelées par les routes                   |
| `views/`       | Vues Twig (`.php.twig`) : gabarit commun, pages, partiels                  |
| `Routes/`      | Routeur (`Route.php`, paramètres `{id}`) et liste des routes (`web.php`)   |
| `Providers/`   | Services : affichage Twig et JSON, session, authentification, validation, règles du mot de passe, téléversement des photos |
| `config/`      | Configuration de la base de données (`config.php` n'est pas publié)        |
| `css/main.css`           | Feuille principale : importe les thèmes et contient les styles communs |
| `css/theme-clair/`, `css/theme-sombre/` | Couleurs de chaque thème                      |
| `js/`                    | Scripts : `outils.js` (appels à l'API, messages), `recherche.js`, `favoris.js`, `avis.js`, `theme.js`, `villes.js`, `images.js`, `geocodage.js`, `commande.js`, `validation.js`, `mot-de-passe.js`, `confirmation.js` |
| `fonts/`                 | Polices (WOFF2)                                                    |
| `uploads/cremeries/`     | Photos téléversées (non publiées dans Git; `uploads/.htaccess` empêche l'exécution de scripts) |

## Installation

1. Démarrer MySQL avec XAMPP, puis importer `cremeries.sql` dans phpMyAdmin.
   Le script crée la base `cremeries`, ses tables et les données de démonstration.
2. Copier `config/config.exemple.php` sous le nom `config/config.php` et entrer les accès à la base.
3. Installer les dépendances : `composer install` (crée le dossier `vendor/`).
4. Lancer le serveur PHP intégré depuis le dossier du projet :
   `php -S localhost:8000 serveur.php`
5. Ouvrir `http://localhost:8000` dans le navigateur. Pour arrêter le serveur : `Ctrl + C`.

Sur N0C, sélectionner la base dans phpMyAdmin et importer plutôt `cremeries_n0c.sql` (sans `DROP` / `CREATE` / `USE`), puis téléverser le projet avec le dossier `vendor/`. Le dossier `uploads/cremeries/` doit exister et être accessible en écriture.

## Comptes de démonstration

| Rôle        | Courriel              | Mot de passe | Pour tester                                            |
|-------------|-----------------------|--------------|--------------------------------------------------------|
| Super admin | admin@exemple.ca      | Admin123!    | Gestion de tous les comptes                            |
| Admin       | josee@exemple.ca      | Admin123!    | 9 crèmeries, produits                                  |
| Admin       | thomas@exemple.ca     | Admin123!    | 4 crèmeries                                            |
| Client      | melodie@exemple.ca    | Client123!   | 3 commandes, 2 favoris, avis sur Tutto Gelato          |
| Client      | karim@exemple.ca      | Client123!   | 1 commande                                             |
| Client      | camille@exemple.ca    | Client123!   | Avis à donner (ex. : Les Givrés)                       |

## Routes

| Méthode | Route                   | Fonction                                   | Accès        |
|---------|-------------------------|--------------------------------------------|--------------|
| GET     | `/`                     | Accueil : crèmeries, recherche, filtres, tri, pagination | Tous |
| GET     | `/register`             | Formulaire de création de compte           | Visiteur     |
| POST    | `/register`             | Créer le compte client                     | Visiteur     |
| GET     | `/login`                | Formulaire de connexion                    | Visiteur     |
| POST    | `/login`                | Se connecter                               | Visiteur     |
| POST    | `/logout`               | Se déconnecter                             | Connecté     |
| GET     | `/account`              | Afficher le profil                         | Connecté     |
| GET     | `/account/edit`         | Formulaire de modification du profil       | Connecté     |
| POST    | `/account/edit`         | Enregistrer le profil                      | Connecté     |
| GET     | `/account/orders`       | Mes commandes                              | Connecté     |
| GET     | `/account/orders/{id}`  | Détail d'une de mes commandes              | Connecté     |
| GET     | `/shops/favorites`      | Mes favoris                                | Connecté     |
| POST    | `/shops/{id}/favorite`  | Ajouter ou retirer un favori (sans JavaScript) | Connecté |
| GET     | `/shops/{id}`           | Fiche d'une crèmerie : photos, menu et avis | Tous        |
| POST    | `/shops/{id}/reviews`   | Publier un avis (sans JavaScript)          | Client       |
| POST    | `/shops/{id}/orders`    | Commander des produits du menu (paiement simulé) | Client |
| GET     | `/shops/owned`          | Mes crèmeries                              | Admin        |
| GET     | `/shops/create`         | Formulaire d'ajout d'une crèmerie          | Admin        |
| POST    | `/shops/create`         | Ajouter la crèmerie et ses photos (fichiers) | Admin      |
| GET     | `/shops/{id}/edit`      | Formulaire de modification                 | Propriétaire |
| POST    | `/shops/{id}/edit`      | Enregistrer la crèmerie et ses photos (fichiers) | Propriétaire |
| POST    | `/shops/{id}/delete`    | Supprimer la crèmerie                      | Propriétaire |
| GET     | `/shops/{id}/products`  | Produits de la crèmerie et ajout           | Propriétaire |
| POST    | `/shops/{id}/products`  | Ajouter un produit                         | Propriétaire |
| GET     | `/products/{id}/edit`   | Formulaire de modification d'un produit    | Propriétaire |
| POST    | `/products/{id}/edit`   | Enregistrer le produit                     | Propriétaire |
| POST    | `/products/{id}/delete` | Supprimer le produit                       | Propriétaire |
| GET     | `/admin/users`              | Gestion des comptes                    | Super admin |
| GET     | `/admin/users/create`       | Formulaire d'ajout d'un administrateur     | Super admin  |
| POST    | `/admin/users`              | Créer un administrateur                    | Super admin  |
| POST    | `/admin/users/{id}/role`    | Passer un compte au rôle client ou administrateur | Super admin |
| POST    | `/admin/users/{id}/delete`  | Supprimer un compte                        | Super admin  |

## API JSON

Toutes les réponses sont en JSON (`Content-Type: application/json`).

**Erreurs** : le format est toujours le même, quel que soit le code HTTP :

```json
{ "erreur": "Message à afficher", "erreurs": { "champ": "Message du champ" } }
```

`erreurs` est présent seulement quand des champs précis sont en cause (400 de `/api/stores`, 422 des avis).

| Code | Signification                                                        |
|------|----------------------------------------------------------------------|
| 400  | Paramètre manquant ou invalide                                       |
| 401  | Connexion requise                                                    |
| 403  | Jeton CSRF absent ou invalide, ou rôle qui ne permet pas l'action    |
| 404  | Ressource inexistante (crèmerie, province, adresse de l'API)         |
| 405  | Méthode HTTP non acceptée par cette adresse (en-tête `Allow`)        |
| 409  | Conflit : avis déjà donné                                            |
| 422  | Données d'un formulaire invalides                                    |
| 500  | Erreur du serveur (aucun détail interne n'est envoyé)                |

Les appels qui modifient des données (`/api/favorites`, `/api/shops/{id}/reviews`) demandent un utilisateur connecté et le jeton de la session dans l'en-tête `X-Jeton-CSRF` (lu dans `<meta name="jeton-csrf">`). `js/outils.js` (`Cremeries.appelApi()`) l'ajoute automatiquement.

### GET `/api/stores`

Recherche, filtres et tri des crèmeries de l'accueil. Tous les paramètres sont facultatifs.

| Paramètre     | Valeur                                                            |
|---------------|-------------------------------------------------------------------|
| `q`           | Partie du nom (100 caractères au plus)                            |
| `province_id` | Identifiant d'une province                                        |
| `city_id`     | Identifiant d'une ville (de la province choisie, s'il y en a une) |
| `min_rating`  | Note moyenne minimale, de 1 à 5                                   |
| `sort`        | `name` (défaut), `name_desc`, `rating` ou `proximity`             |
| `latitude`, `longitude` | Position du visiteur, obligatoires avec `sort=proximity` (-90 à 90, -180 à 180) |
| `page`        | Numéro de page (9 crèmeries par page)                             |

- Exemple : `/api/stores?q=glace&city_id=15&sort=name`
- 200 :

```json
{
  "total": 13, "page": 1, "pages": 2, "par_page": 9,
  "criteres": { "sort": "proximity", "latitude": 45.5017, "longitude": -73.5673 },
  "shops": [
    {
      "id": 4, "name": "Le Blueboy", "description": "…",
      "address": "150, avenue du Mont-Royal Est", "city": "Montréal", "province_code": "QC",
      "image_url": "/images/cremeries/4-1.jpg", "rating": 3, "reviews_count": 1,
      "distance_km": 2.5, "favori": false, "url": "/shops/4"
    }
  ]
}
```

`criteres` contient les critères réellement appliqués : le JavaScript s'en sert pour écrire l'adresse. `distance_km` vaut `null` sauf avec le tri par proximité; `favori` est toujours `false` pour un visiteur.

- 400 : critère invalide (ex. `sort=xyz`, ville d'une autre province, `proximity` sans position)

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

### POST `/api/favorites`

Met une crèmerie dans l'état demandé pour l'utilisateur connecté (l'appel peut être répété sans effet de bord).

- Corps : `{ "shop_id": 13, "favori": true }` (`true` : ajouter, `false` : retirer)
- 200 : `{ "shop_id": 13, "favori": true, "message": "« Dee Dee's Ice Cream » a été ajoutée à vos favoris." }`
- 400 : `shop_id` ou `favori` invalide — 401 : non connecté — 403 : jeton invalide — 404 : crèmerie inexistante

### POST `/api/shops/{id}/reviews`

Publie l'avis du client connecté sur la crèmerie `{id}`.

- Corps : `{ "rating": 5, "comment": "Le gelato pistache est excellent." }` (note de 1 à 5, commentaire de 10 à 500 caractères)
- 201 :

```json
{
  "message": "Merci! Votre avis a été publié.",
  "avis": { "id": 11, "author": "Camille T.", "rating": 5, "comment": "…", "created_at": "2026-12-16 14:05:00" },
  "note": { "rating": 5, "reviews_count": 1 }
}
```

- 401 : non connecté — 403 : jeton invalide ou utilisateur qui n'est pas un client — 404 : crèmerie inexistante — 409 : avis déjà donné — 422 : note ou commentaire invalide (`erreurs.rating`, `erreurs.comment`)

## Tests fonctionnels (devis, point 31)

Tous les scénarios ont été testés dans Chromium (Playwright), en bureau (1440 px) et en mobile (390 px), avec et sans JavaScript :

| # | Scénario                                                               | Résultat |
|---|------------------------------------------------------------------------|----------|
| 1 | Un visiteur peut rechercher et consulter les crèmeries                 | Réussi   |
| 2 | Les filtres et le tri fonctionnent sur mobile et sur ordinateur        | Réussi   |
| 3 | Les résultats de recherche sont actualisés sans rechargement complet   | Réussi   |
| 4 | Le thème clair ou sombre est correctement appliqué et mémorisé         | Réussi   |
| 5 | Un client peut créer un compte, se connecter et se déconnecter         | Réussi   |
| 6 | Les favoris sont ajoutés et retirés correctement                       | Réussi   |
| 7 | Un propriétaire peut créer, modifier et supprimer ses crèmeries selon les autorisations | Réussi |
| 8 | Les villes proposées correspondent à la province sélectionnée          | Réussi   |
| 9 | Les validations des formulaires détectent les données invalides (JavaScript et serveur) | Réussi |
| 10 | Les images sont prévisualisées dès qu'un fichier est choisi (fichier invalide ou trop lourd refusé) | Réussi |
| 11 | Un client peut consulter son profil et ses commandes                  | Réussi   |
| 12 | Un client ne peut pas consulter les commandes d'un autre utilisateur (404) | Réussi |
| 13 | Les erreurs d'API sont correctement gérées (erreur 500, réseau coupé, réponse qui n'est pas du JSON, codes 400 / 403 / 404 / 405) | Réussi |
| 14 | Les fonctionnalités essentielles restent accessibles sans JavaScript (recherche, favoris, avis) | Réussi |
| 15 | Un client commande à partir du menu; la commande apparaît dans Mes commandes avec sa crèmerie (ajout) | Réussi |

## Polices

| Police        | Fichiers                            |
|---------------|-------------------------------------|
| BudgePair     | `fonts/budgepair-regular.woff2`     |
| Super Popstar | `fonts/super-popstar-regular.woff2` |
| Castelle      | `fonts/castelle-*.woff2`            |