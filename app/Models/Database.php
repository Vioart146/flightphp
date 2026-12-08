<?php
namespace App\Models;
use PDO;
final class Database {
 public static function connect(): PDO {
  $db = new PDO('sqlite:'.dirname(__DIR__,2).'/storage/lost-found.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
  $db->exec('PRAGMA foreign_keys=ON; PRAGMA busy_timeout=5000'); return $db;
 }
}
