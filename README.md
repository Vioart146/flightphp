# Lost and Found

Application de gestion des objets trouvés d'un établissement scolaire, réalisée avec FlightPHP.

## Prérequis

- PHP 8.1 ou plus récent
- Composer 2
- Extensions PHP `pdo_sqlite` et `sqlite3`

## Installation

Depuis votre dossier (exemple `flightphp`) :

```bash
composer install
```

## Lancement en développement

```bash
php -S localhost:8000 -t public
```

Ouvrir ensuite <http://localhost:8000>. La route `/` renvoie un JSON de vérification.
