# Lost and Found

Application de gestion des objets trouvés d'un établissement scolaire, réalisée avec FlightPHP.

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
La commande d’initialisation refuse de remplacer une base déjà présente. Sur une installation neuve, elle crée storage/lost-found.sqlite.

## Lancement en développement

Depuis la racine du projet:

```bash
php -S localhost:8000 -t public
```

Ouvrir ensuite <http://localhost:8000>. La page d’accueil affiche les objets disponibles. Les pages de connexion et d’inscription sont accessibles depuis la navigation.