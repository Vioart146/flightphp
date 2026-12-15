# Paperstore

Application web de gestion de Paperstore, une papeterie qui vend des produits fabriqués en papier et suit ses ventes et ses approvisionnements, réalisée avec FlightPHP.

## Prérequis

- PHP 8.1 ou plus récent
- Composer 2
- Extensions PHP `pdo_sqlite` et `sqlite3`

## Installation

Depuis la racine du projet :

```bash
composer install
```

Créez la base SQLite et ses données de démonstration :

```bash
php scripts/init.php
```

La commande d’initialisation refuse de remplacer une base déjà présente. Sur une installation neuve, elle crée `storage/papeterie.sqlite`. Le même chemin est utilisé par le script d'initialisation, l'application et la connexion PDO.

Pour recréer explicitement la base, utilisez `php scripts/init.php --reset` ; l'ancienne base est sauvegardée avant remplacement.

## Fonctionnalités disponibles

- Catalogue public de produits ; gestion des catégories, produits, clients et fournisseurs par le personnel.
- Commandes client multi-articles avec transitions brouillon → validation → livraison ou annulation.
- Approvisionnements multi-articles avec transitions brouillon → commandé → réceptionné ; le stock augmente à la réception.
- Profils, rôles, paramètres de la papeterie et journal des actions.

La validation d'une commande décrémente le stock dans une transaction. L'annulation d'une commande validée le restaure ; la livraison n'applique pas une seconde décrémentation.

## Organisation des vues

Les templates sont séparés par responsabilité dans `app/Views/` :

- `layouts/main.php` fournit la structure HTML commune et sélectionne le template de page.
- `partials/` regroupe la navigation, les messages flash et le pied de page.
- `components/` regroupe les champs de formulaire et les lignes de commande/approvisionnement.
- `pages/` contient un template par type d'écran (`home`, `dashboard`, `form`, `list`, `detail`, `commerce-detail`, `accounts`, `error`).

Les contrôleurs transmettent les données à `BaseController::view()` ; les templates présentent ces données et n'effectuent pas de requêtes SQL.

## Lancement en développement

Depuis la racine du projet:

```bash
php -S localhost:8000 -t public
```

Ouvrir ensuite <http://localhost:8000>. La page d’accueil affiche le tableau de bord. Les pages de connexion et d’inscription sont accessibles depuis la navigation.
