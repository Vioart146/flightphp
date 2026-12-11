<?php
require __DIR__.'/../vendor/autoload.php';
use App\Models\Database;
date_default_timezone_set('Indian/Antananarivo');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off']);
session_start();
if(!is_file(__DIR__.'/../storage/lost-found.sqlite')) {http_response_code(503); exit('Exécutez php scripts/init.php depuis la racine.');}
$db = Database::connect();
$controller = static function (string $class) use ($db): object {
    static $instances = [];
    return $instances[$class] ??= new $class($db);
};
require __DIR__.'/../app/routes.php';
Flight::start();
