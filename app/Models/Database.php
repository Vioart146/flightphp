<?php
namespace App\Models;

use PDO;

final class Database {
    public static function path(): string
    {
        return dirname(__DIR__, 2) . '/storage/lost-found.sqlite';
    }

    public static function connect(?string $path = null): PDO
    {
        $path ??= self::path();

        $db = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 5,
        ]);

        $db->exec('PRAGMA foreign_keys = ON');
        $db->exec('PRAGMA busy_timeout = 5000');

        return $db;
    }
}
