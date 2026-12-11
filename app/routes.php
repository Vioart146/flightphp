<?php

Flight::route('GET /', fn() => $c->home());
Flight::route('GET|POST /login', fn() => $c->login());
Flight::route('GET|POST /register', fn() => $c->register());
Flight::route('POST /logout', fn() => $c->logout());

Flight::route('GET /dashboard', fn() => $c->dashboard());

Flight::route('GET /objects', fn() => $c->objects());
Flight::route('GET|POST /objects/new', fn() => $c->objectForm());
Flight::route('GET /objects/@id:[0-9]+', fn($id) => $c->objectDetail((int) $id));
Flight::route('GET|POST /objects/@id:[0-9]+/edit', fn($id) => $c->objectForm((int) $id));
foreach (['delete', 'restore'] as $action) {
    Flight::route('POST /objects/@id:[0-9]+/' . $action, fn($id) => $c->objectState((int) $id, $action));
}

Flight::route('GET /claims', fn() => $c->claims());
Flight::route('GET|POST /claims/new', fn() => $c->claimForm());
Flight::route('GET /claims/@id:[0-9]+', fn($id) => $c->claimDetail((int) $id));
Flight::route('GET|POST /claims/@id:[0-9]+/edit', fn($id) => $c->claimForm((int) $id));
Flight::route('GET|POST /claims/@id:[0-9]+/action', fn($id) => $c->claimAction((int) $id));
Flight::route('POST /claims/@id:[0-9]+/delete', fn($id) => $c->claimDelete((int) $id));

$directories = ['membres_ecole', 'categories', 'lieux'];
foreach ($directories as $type) {
    Flight::route('GET /' . $type, fn() => $c->directory($type));
    Flight::route('GET|POST /' . $type . '/new', fn() => $c->directoryForm($type));
    Flight::route('GET /' . $type . '/@id:[0-9]+', fn($id) => $c->directoryDetail($type, (int) $id));
    Flight::route('GET|POST /' . $type . '/@id:[0-9]+/edit', fn($id) => $c->directoryForm($type, (int) $id));
    Flight::route('POST /' . $type . '/@id:[0-9]+/state', fn($id) => $c->directoryState($type, (int) $id));
}

Flight::route('GET|POST /profile', fn() => $c->profile());
Flight::route('GET /accounts', fn() => $c->accounts());
Flight::route('POST /accounts/@id:[0-9]+', fn($id) => $c->accountAction((int) $id));
Flight::route('GET|POST /settings', fn() => $c->settings());
Flight::route('GET /history', fn() => $c->history());

Flight::map('notFound', fn() => $c->error(404, 'Page introuvable.'));
