<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

Flight::route('/', function (): void {
    Flight::json([
        'application' => 'Lost and Found',
        'status' => 'ok',
        'message' => 'hello',
    ]);
});

Flight::start();
