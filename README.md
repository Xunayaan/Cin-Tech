# CinéTech — Ma Liste (À voir / Déjà vu)

Plateforme Symfony de catalogue de films. Vous trouverez la documentation finale du projet en racine du repository "Documentation.pdf" .

- boutons **« À voir »** et **« Déjà vu »** sur le catalogue et sur la fiche d'un film, qui basculent **sans recharger la page** (AJAX) ;
- entrée **« Ma Liste »** dans le menu, avec un onglet *À voir* et un onglet *Déjà vu* ;
- **durée totale** de l'onglet affiché (recalculée en direct), **date d'ajout** de chaque film et **tri par date** ;
- **CRUD complet** (ajouter, consulter, modifier, retirer) ;
- entité de liaison `WatchlistItem` (utilisateur ↔ film) ;
- tests PHPUnit (1 unitaire + fonctionnels) et revue de sécurité OWASP.

## 1. Prérequis

| Outil | Version |
|---|---|
| PHP | **8.4 ou plus** (exigé par `composer.json` / Symfony 8.1) — dans Laragon : *Menu > PHP > Version* |
| Composer | 2.x |
| MySQL (Laragon) | 8.x ou MariaDB, démarré |

## 2. Installation

```bash
# 1. Dépendances
git clone https://github.com/Xunayaan/Cin-Tech
composer install

# 2. Configuration locale (fichier .env.local, non versionné)
#    - DATABASE_URL vers la base Laragon
#    - APP_SECRET : une chaîne aléatoire (ne pas laisser vide)
```

Exemple de `.env.local` :

```dotenv
APP_SECRET=remplacez-par-une-longue-chaine-aleatoire
DATABASE_URL="mysql://root:@127.0.0.1:3306/cinetech?serverVersion=8.0.30&charset=utf8mb4"
```

> `.env` contient aussi des lignes `DATABASE_URL` : la **dernière** ligne gagne (celle de Laragon, `cinetech`).

## 3. Base de données et migrations

La base `cinetech` contient déjà les tables `movie`, `user`, `review` et `category`.

```bash
# Voir l'état des migrations
symfony console doctrine:migrations:status

# Préparer la migration 
symfony console make:migration

# Appliquer la migration de la fonctionnalité (crée la table watchlist_item)
symfony console doctrine:migrations:migrate


*(Facultatif)* Jeu de données de démonstration — **attention, `--purge` vide les tables** :

```bash
php bin/console doctrine:fixtures:load
```

Les fixtures créent `user@cinetech.fr` / `admin123` (rôle admin).

## 4. Lancer l'application

```bash
symfony server:start -d 
```

Parcours de test : se connecter → `/catalogue` → cliquer **À voir** / **Déjà vu** (le bouton change sans rechargement) → menu **Ma Liste**.

## 5. Tests PHPUnit

Créer une fois la base de test (nom `cinetech_test`, suffixe ajouté automatiquement) :

```bash
symfony console doctrine:database:create --env=test
```

Le schéma est recréé automatiquement avant chaque test fonctionnel (`tests/DatabaseWebTestCase.php`) : pas de migration à lancer pour les tests.

```bash
php bin/phpunit                                   # ou : vendor/bin/phpunit
vendor/bin/phpunit tests/Unit                     # test unitaire seulement
vendor/bin/phpunit tests/Controller               # tests fonctionnels
```

| Fichier | Type | Ce qui est vérifié |
|---|---|---|
| `tests/Unit/Service/WatchlistCalculatorTest.php` | unitaire | durée totale par état, format « 2 h 05 min », résumé, changement d'état |
| `tests/Controller/WatchlistControllerTest.php` | fonctionnel | accès protégé, filtre + durée totale, tri par date, CRUD complet, accès refusé aux éléments d'autrui |
| `tests/Controller/WatchlistToggleControllerTest.php` | fonctionnel | AJAX : ajout / changement / retrait, CSRF invalide, état invalide, non connecté, boutons du catalogue |

## 6. Fichiers de la fonctionnalité

```
src/Enum/WatchStatus.php                      états : to_watch / watched
src/Entity/WatchlistItem.php                  entité de liaison User <-> Movie
src/Repository/WatchlistItemRepository.php    requêtes (tri en liste blanche)
src/Service/WatchlistCalculator.php           logique métier : durée totale
src/Service/WatchlistManager.php              règle de basculement
src/Form/WatchlistItemType.php
src/Controller/WatchlistController.php        pages HTML (CRUD)
src/Controller/WatchlistToggleController.php  endpoint AJAX
assets/controllers/watchlist_controller.js    contrôleur Stimulus (fetch)
templates/watchlist/*.twig, templates/_partials/_watchlist_buttons.html.twig
migrations/Version20261202140000.php
```

Fichiers existants modifiés : `MovieController.php`, `movie/index.html.twig`, `movie/show.html.twig`, `_partials/_navbar.html.twig`, `config/packages/security.yaml`, `tests/Controller/ReviewControllerTest.php`.

## 7. Sécurité (OWASP Top 10)

| Risque | Mesure |
|---|---|
| A01 Contrôle d'accès | `access_control` sur `^/ma-liste`, `#[IsGranted]`, **Voter** : un membre ne voit / modifie / supprime que ses éléments (anti-IDOR, 403 sinon) ; l'utilisateur est toujours pris dans la session, jamais dans la requête |
| A01/A05 CSRF | jeton obligatoire sur l'AJAX (en-tête `X-CSRF-Token`), sur la suppression et sur les formulaires Symfony ; méthode POST uniquement pour toute modification |
| A03 Injection | Doctrine avec paramètres liés ; sens du tri et état validés par liste blanche ; Twig échappe toutes les sorties (XSS) |
| A04 Conception | contrainte unique (user, film) en base **et** `UniqueEntity` ; note limitée à 500 caractères ; suppression en cascade |
| A05 Configuration | erreur d'indentation corrigée dans `security.yaml` (`when@test`) ; `APP_SECRET` à définir en `.env.local` ; `APP_ENV=prod` et `APP_DEBUG=0` en production |
| A07 Authentification | connexion existante conservée (CSRF activé) ; les routes AJAX redirigent vers `/login` si la session a expiré |
| A08 Intégrité | scripts CDN existants avec attribut `integrity` |
| A09 Journalisation | non ajoutée (hors périmètre) ; Monolog est déjà installé |
