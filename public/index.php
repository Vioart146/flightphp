<?php
require __DIR__.'/../vendor/autoload.php';
use App\Models\Database;
use App\Controllers\AppController;
date_default_timezone_set('Indian/Antananarivo');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off']);
session_start();
if(!is_file(__DIR__.'/../storage/lost-found.sqlite')) {http_response_code(503); exit('Exécutez php scripts/init.php depuis la racine.');}
$c=new AppController(Database::connect());
require __DIR__.'/../app/routes.php';
Flight::start();
