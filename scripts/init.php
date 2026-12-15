<?php
require __DIR__ . '/../vendor/autoload.php';

use App\Models\Database;

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Ce script doit être exécuté en ligne de commande.\n");
    exit(1);
}

$reset = in_array('--reset', $argv, true);
$help = in_array('--help', $argv, true) || in_array('-h', $argv, true);

if ($help) {
    echo "Usage : php scripts/init.php [--reset]\n";
    echo "Sans option, une base existante est conservée. --reset la remplace après en avoir fait une sauvegarde.\n";
    exit(0);
}

$databasePath = Database::path();
$storagePath = dirname($databasePath);
$schemaPath = dirname(__DIR__) . '/database/schema.sql';
$seedPath = dirname(__DIR__) . '/database/seed.sql';

if (is_file($databasePath) && !$reset) {
    fwrite(STDERR, "La base existe déjà : aucune modification effectuée.\n");
    fwrite(STDERR, "Pour la remplacer, exécutez explicitement : php scripts/init.php --reset\n");
    exit(1);
}

foreach ([$schemaPath, $seedPath] as $sqlFile) {
    if (!is_file($sqlFile) || !is_readable($sqlFile)) {
        fwrite(STDERR, "Fichier SQL introuvable ou illisible : {$sqlFile}\n");
        exit(1);
    }
}

if (!is_dir($storagePath) && !mkdir($storagePath, 0775, true) && !is_dir($storagePath)) {
    fwrite(STDERR, "Impossible de créer le dossier de stockage : {$storagePath}\n");
    exit(1);
}

$temporaryPath = $storagePath . '/papeterie-' . bin2hex(random_bytes(6)) . '.sqlite';
$backupPath = null;
$db = null;

try {
    $db = Database::connect($temporaryPath);
    $db->beginTransaction();
    $db->exec((string) file_get_contents($schemaPath));
    $db->exec((string) file_get_contents($seedPath));
    $db->commit();

    $integrity = $db->query('PRAGMA integrity_check')->fetchColumn();
    if ($integrity !== 'ok') {
        throw new \RuntimeException('Le contrôle d’intégrité SQLite a échoué.');
    }

    if ($db->query('PRAGMA foreign_key_check')->fetch() !== false) {
        throw new \RuntimeException('Le contrôle des clés étrangères a échoué.');
    }

    $expectedTables = ['utilisateurs', 'clients', 'categories', 'produits', 'commandes', 'lignes_commande', 'fournisseurs', 'achats', 'lignes_achat', 'journal_actions', 'parametres'];
    $statement = $db->query("SELECT name FROM sqlite_master WHERE type = 'table'");
    $createdTables = $statement->fetchAll(\PDO::FETCH_COLUMN);
    foreach ($expectedTables as $table) {
        if (!in_array($table, $createdTables, true)) {
            throw new \RuntimeException("La table attendue '{$table}' n’a pas été créée.");
        }
    }

    $db = null;

    if (is_file($databasePath)) {
        $backupPath = $databasePath . '.backup-' . date('Ymd-His');
        if (!copy($databasePath, $backupPath)) {
            throw new \RuntimeException('Impossible de sauvegarder la base existante ; elle a été conservée.');
        }

        if (!unlink($databasePath)) {
            throw new \RuntimeException('Sauvegarde créée, mais impossible de remplacer la base existante.');
        }
    }

    if (!rename($temporaryPath, $databasePath)) {
        if ($backupPath !== null && is_file($backupPath)) {
            copy($backupPath, $databasePath);
        }

        throw new \RuntimeException('Impossible de placer la nouvelle base dans le dossier de stockage.');
    }

    echo "Base initialisée avec le schéma et les données de démonstration.\n";
    if ($backupPath !== null) {
        echo "Ancienne base sauvegardée dans : {$backupPath}\n";
    }
} catch (\Throwable $error) {
    if ($db instanceof \PDO && $db->inTransaction()) {
        $db->rollBack();
    }

    $db = null;
    if (is_file($temporaryPath)) {
        unlink($temporaryPath);
    }

    fwrite(STDERR, "Échec de l’initialisation : {$error->getMessage()}\n");
    exit(1);
}
