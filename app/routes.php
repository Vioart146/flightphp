<?php

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\CommerceController;
use App\Controllers\DirectoryController;
use App\Controllers\HomeController;
use App\Controllers\ProfileController;

Flight::route('GET /', fn() => $controller(HomeController::class)->home());
Flight::route('GET|POST /login', fn() => $controller(AuthController::class)->login());
Flight::route('GET|POST /register', fn() => $controller(AuthController::class)->register());
Flight::route('POST /logout', fn() => $controller(AuthController::class)->logout());
Flight::route('GET /dashboard', fn() => $controller(HomeController::class)->dashboard());

foreach (['categories', 'products', 'clients', 'suppliers'] as $type) {
    Flight::route('GET /' . $type, fn() => $controller(DirectoryController::class)->directory($type));
    Flight::route('GET|POST /' . $type . '/new', fn() => $controller(DirectoryController::class)->directoryForm($type));
    Flight::route('GET /' . $type . '/@id:[0-9]+', fn($id) => $controller(DirectoryController::class)->directoryDetail($type, (int) $id));
    Flight::route('GET|POST /' . $type . '/@id:[0-9]+/edit', fn($id) => $controller(DirectoryController::class)->directoryForm($type, (int) $id));
    Flight::route('POST /' . $type . '/@id:[0-9]+/state', fn($id) => $controller(DirectoryController::class)->directoryState($type, (int) $id));
}

Flight::route('GET /orders', fn() => $controller(CommerceController::class)->orders());
Flight::route('GET|POST /orders/new', fn() => $controller(CommerceController::class)->orderForm());
Flight::route('GET /orders/@id:[0-9]+', fn($id) => $controller(CommerceController::class)->orderDetail((int) $id));
Flight::route('POST /orders/@id:[0-9]+/status', fn($id) => $controller(CommerceController::class)->orderStatus((int) $id));

Flight::route('GET /purchases', fn() => $controller(CommerceController::class)->purchases());
Flight::route('GET|POST /purchases/new', fn() => $controller(CommerceController::class)->purchaseForm());
Flight::route('GET /purchases/@id:[0-9]+', fn($id) => $controller(CommerceController::class)->purchaseDetail((int) $id));
Flight::route('POST /purchases/@id:[0-9]+/status', fn($id) => $controller(CommerceController::class)->purchaseStatus((int) $id));

Flight::route('GET|POST /profile', fn() => $controller(ProfileController::class)->profile());
Flight::route('GET /accounts', fn() => $controller(AdminController::class)->accounts());
Flight::route('POST /accounts/@id:[0-9]+', fn($id) => $controller(AdminController::class)->accountAction((int) $id));
Flight::route('GET|POST /settings', fn() => $controller(AdminController::class)->settings());
Flight::route('GET /history', fn() => $controller(AdminController::class)->history());

Flight::map('notFound', static function () use ($controller): void {
    $controller(HomeController::class)->error(404, 'Page introuvable.');
});
