<?php

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\ClaimController;
use App\Controllers\DirectoryController;
use App\Controllers\HomeController;
use App\Controllers\ObjectController;
use App\Controllers\ProfileController;

Flight::route('GET /', fn() => $controller(HomeController::class)->home());
Flight::route('GET|POST /login', fn() => $controller(AuthController::class)->login());
Flight::route('GET|POST /register', fn() => $controller(AuthController::class)->register());
Flight::route('POST /logout', fn() => $controller(AuthController::class)->logout());

Flight::route('GET /dashboard', fn() => $controller(HomeController::class)->dashboard());

Flight::route('GET /objects', fn() => $controller(ObjectController::class)->objects());
Flight::route('GET|POST /objects/new', fn() => $controller(ObjectController::class)->objectForm());
Flight::route('GET /objects/@id:[0-9]+', fn($id) => $controller(ObjectController::class)->objectDetail((int) $id));
Flight::route('GET|POST /objects/@id:[0-9]+/edit', fn($id) => $controller(ObjectController::class)->objectForm((int) $id));
foreach (['delete', 'restore'] as $action) {
    Flight::route('POST /objects/@id:[0-9]+/' . $action, fn($id) => $controller(ObjectController::class)->objectState((int) $id, $action));
}

Flight::route('GET /claims', fn() => $controller(ClaimController::class)->claims());
Flight::route('GET|POST /claims/new', fn() => $controller(ClaimController::class)->claimForm());
Flight::route('GET /claims/@id:[0-9]+', fn($id) => $controller(ClaimController::class)->claimDetail((int) $id));
Flight::route('GET|POST /claims/@id:[0-9]+/edit', fn($id) => $controller(ClaimController::class)->claimForm((int) $id));
Flight::route('GET|POST /claims/@id:[0-9]+/action', fn($id) => $controller(ClaimController::class)->claimAction((int) $id));
Flight::route('POST /claims/@id:[0-9]+/delete', fn($id) => $controller(ClaimController::class)->claimDelete((int) $id));

foreach (['membres_ecole', 'categories', 'lieux'] as $type) {
    Flight::route('GET /' . $type, fn() => $controller(DirectoryController::class)->directory($type));
    Flight::route('GET|POST /' . $type . '/new', fn() => $controller(DirectoryController::class)->directoryForm($type));
    Flight::route('GET /' . $type . '/@id:[0-9]+', fn($id) => $controller(DirectoryController::class)->directoryDetail($type, (int) $id));
    Flight::route('GET|POST /' . $type . '/@id:[0-9]+/edit', fn($id) => $controller(DirectoryController::class)->directoryForm($type, (int) $id));
    Flight::route('POST /' . $type . '/@id:[0-9]+/state', fn($id) => $controller(DirectoryController::class)->directoryState($type, (int) $id));
}

Flight::route('GET|POST /profile', fn() => $controller(ProfileController::class)->profile());
Flight::route('GET /accounts', fn() => $controller(AdminController::class)->accounts());
Flight::route('POST /accounts/@id:[0-9]+', fn($id) => $controller(AdminController::class)->accountAction((int) $id));
Flight::route('GET|POST /settings', fn() => $controller(AdminController::class)->settings());
Flight::route('GET /history', fn() => $controller(AdminController::class)->history());

Flight::map('notFound', static function () use ($controller): void {
    $controller(HomeController::class)->error(404, 'Page introuvable.');
});
