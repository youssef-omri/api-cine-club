# api-cine-club

## Description

`api-cine-club` est une API REST développée avec Laravel 13 permettant de gérer la programmation d'un ciné-club associatif. Elle permet de consulter le catalogue des séances de projection (`screenings`), de les filtrer par genre cinématographique (`genres`) et d'afficher les étiquettes associées (`tags`). Les membres authentifiés par jeton Laravel Sanctum peuvent proposer de nouvelles séances, modifier leurs propres projections et supprimer celles qu'ils ont créées. L'accès en écriture est protégé par des Form Requests (avec messages de validation en français) et par une Policy garantissant que seul l'organisateur d'une séance peut la modifier ou la supprimer.

## Les quatre rôles

| Rôle | Modèle | Relations principales | Champs clés |
| :--- | :--- | :--- | :--- |
| **Propriétaire** | `User` | `hasMany(Screening)` | `id`, `name`, `email`, `password` |
| **Ressource principale** | `Screening` | `belongsTo(User)`, `belongsTo(Genre)`, `belongsToMany(Tag)` | `id`, `user_id`, `genre_id`, `title`, `slug`, `synopsis`, `ticket_price`, `max_seats`, `screening_date`, `is_open` |
| **Ressource parente** | `Genre` | `hasMany(Screening)` | `id`, `name`, `slug`, `description` |
| **Étiquette** | `Tag` | `belongsToMany(Screening)` | `id`, `name`, `slug` |

## Installation

### Bash

```bash
git clone https://github.com/youssef-omri/api-cine-club.git
cd api-cine-club
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed
php artisan test
php artisan serve
```

### PowerShell

```powershell
git clone https://github.com/youssef-omri/api-cine-club.git
cd api-cine-club
composer install
Copy-Item .env.example .env
php artisan key:generate
New-Item -ItemType File -Path database/database.sqlite -Force | Out-Null
php artisan migrate:fresh --seed
php artisan test
php artisan serve
```

### Comptes de test

Les comptes suivants sont créés automatiquement par le seeder (`DatabaseSeeder`) :

| Nom | Email | Mot de passe |
| :--- | :--- | :--- |
| Alice | `alice@cineclub.test` | `password` |
| Bob | `bob@cineclub.test` | `password` |

## Endpoints

| Méthode | URI | Accès | Codes HTTP | Description |
| :--- | :--- | :--- | :--- | :--- |
| `POST` | `/api/register` | Public | `201`, `422` | Inscrit un nouveau membre et génère un jeton Sanctum |
| `POST` | `/api/login` | Public | `201`, `422` | Authentifie un membre et génère un jeton Sanctum |
| `POST` | `/api/logout` | Jeton Bearer (`auth:sanctum`) | `204`, `401` | Révoque le jeton d'accès courant |
| `GET` | `/api/screenings` | Public | `200` | Liste paginée (10/page) des séances, filtrable via `?genre=<slug>` et `?tag=<slug>` |
| `GET` | `/api/screenings/{screening}` | Public | `200`, `404` | Détail d'une séance avec organisateur, genre et étiquettes |
| `POST` | `/api/screenings` | Jeton Bearer (`auth:sanctum`) | `201`, `401`, `422` | Crée une nouvelle séance rattachée à l'utilisateur connecté |
| `PUT` | `/api/screenings/{screening}` | Jeton Bearer + `ScreeningPolicy::update` | `200`, `401`, `403`, `404`, `422` | Met à jour une séance existante (propriétaire uniquement) |
| `DELETE` | `/api/screenings/{screening}` | Jeton Bearer + `ScreeningPolicy::delete` | `204`, `401`, `403`, `404` | Supprime une séance (propriétaire uniquement) |
| `GET` | `/api/genres` | Public | `200` | Liste des genres avec le compteur `screenings_count` |
| `GET` | `/api/genres/{genre}` | Public | `200`, `404` | Détail d'un genre (identifié par son `slug`) avec `screenings_count` et ses séances |
| `GET` | `/api/tags` | Public | `200` | Liste des étiquettes avec le compteur `screenings_count` |
| `GET` | `/api/tags/{tag}` | Public | `200`, `404` | Détail d'une étiquette avec le compteur `screenings_count` |

## Authentification par jeton

L'API utilise **Laravel Sanctum** en mode jetons personnels (Bearer Token) sans session ni cookie CSRF. Lors de la connexion sur `POST /api/login`, l'API renvoie un jeton en clair dans le champ `token`. Ce jeton doit ensuite être transmis dans l'en-tête `Authorization: Bearer <token>` pour chaque route protégée, accompagné de `Accept: application/json`.

Exemple complet avec `curl.exe` sous Windows :

```powershell
# 1. Connexion et récupération du jeton
curl.exe -s -X POST "http://127.0.0.1:8000/api/login" `
  -H "Accept: application/json" `
  -H "Content-Type: application/json" `
  -d "{\"email\":\"alice@cineclub.test\",\"password\":\"password\",\"device_name\":\"curl\"}"

# 2. Création d'une séance avec le jeton Bearer
curl.exe -s -X POST "http://127.0.0.1:8000/api/screenings" `
  -H "Accept: application/json" `
  -H "Content-Type: application/json" `
  -H "Authorization: Bearer VOTRE_JETON_ICI" `
  -d "{\"genre_id\":1,\"title\":\"Blade Runner 2049\",\"synopsis\":\"Projection spéciale en 4K\",\"ticket_price\":12.50,\"max_seats\":80,\"screening_date\":\"2026-12-20\",\"is_open\":true,\"tags\":[1,2]}"
```

## Codes d'erreur

Toutes les erreurs sur les routes `/api/*` sont retournées au format JSON :

| Code HTTP | Signification | Cas d'usage |
| :--- | :--- | :--- |
| `401 Unauthorized` | Non authentifié | Jeton absent, invalide ou révoqué après un appel à `/api/logout` |
| `403 Forbidden` | Accès refusé | Tentative de modification (`PUT`) ou de suppression (`DELETE`) d'une séance appartenant à un autre membre |
| `404 Not Found` | Ressource introuvable | Identifiant ou slug inexistant (ex. `GET /api/screenings/999999`) |
| `422 Unprocessable Content` | Données invalides | Identifiants de connexion erronés ou erreur de validation sur les champs envoyés (messages en français) |

## Choix d'architecture

1. **Pourquoi votre ressource principale est-elle celle qui appartient à l'utilisateur, et que protège concrètement votre Policy dans votre domaine ?**
   Dans un ciné-club, chaque séance (`Screening`) est proposée et organisée par un membre précis (`User`). Le lien d'appartenance `user_id` permet d'identifier l'organisateur responsable de la projection. `ScreeningPolicy` protège concrètement les opérations d'écriture (`update` et `delete`) en vérifiant que `$user->id === $screening->user_id`, ce qui empêche un autre membre connecté de modifier le tarif du billet, la jauge de places, la date de projection ou de supprimer une séance qu'il n'organise pas.

2. **À quel besoin réel d'un utilisateur de votre API répond votre filtre ?**
   Un membre ou visiteur du ciné-club souhaite souvent consulter uniquement les projections correspondant à son genre favori (par exemple `sci-fi` ou `thriller`) sans devoir parcourir tout le catalogue ni paginer l'ensemble des séances. Le paramètre `?genre=<slug>` sur `GET /api/screenings` répond directement à ce besoin en filtrant côté base de données par le slug exact du genre parent.

3. **Quelle requête de votre API produirait un problème N+1 sans `with()`, et comment l'avez-vous évité ?**
   Lors de l'appel à `GET /api/screenings`, `ScreeningResource` sérialise pour chaque séance ses relations `user`, `genre` et `tags`. Sans chargement anticipé (*eager loading*), Laravel exécuterait trois requêtes SQL supplémentaires par séance affichée (soit un problème N+1 dès que plusieurs séances sont retournées). Ce problème a été évité en appelant `Screening::query()->with(['user', 'genre', 'tags'])` dans `ScreeningController::index()`, et garanti en développement et en test grâce à `Model::preventLazyLoading(! app()->isProduction())` dans `AppServiceProvider`.

## Fonctionnalités bonus

1. **Inscription d'un membre (`POST /api/register`)** : valide `name`, `email` (unique) et `password` (`min:8` + `confirmed`) via `RegisterRequest` avec messages en français, crée l'utilisateur avec mot de passe haché (`Hash::make`) et renvoie `201` avec un jeton Sanctum et les informations du profil.
2. **Endpoints en lecture seule pour les étiquettes (`GET /api/tags`, `GET /api/tags/{tag}`)** : exposés via `TagController` et `TagResource` avec le compteur `screenings_count` (`withCount('screenings')` / `loadCount('screenings')`).
3. **Second filtre par étiquette (`?tag=<slug>` sur `GET /api/screenings`)** : permet de filtrer les séances selon le slug exact d'une étiquette (`whereHas('tags', ...)`), seul ou combiné avec `?genre=<slug>`.
