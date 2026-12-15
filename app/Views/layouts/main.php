<?php
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function token(string $csrf): string
{
    return '<input type="hidden" name="_csrf" value="' . e($csrf) . '"><input type="hidden" name="_nonce" value="' . bin2hex(random_bytes(16)) . '">';
}

function statusLabel($value): string
{
    return [
        'draft' => 'Brouillon',
        'validated' => 'Validée',
        'delivered' => 'Livrée',
        'cancelled' => 'Annulée',
        'ordered' => 'Commandée',
        'received' => 'Reçue',
    ][$value] ?? (string) $value;
}

function roleLabel($value): string
{
    return ['user' => 'Client', 'manager' => 'Gestionnaire', 'admin' => 'Administrateur'][$value] ?? (string) $value;
}

require_once __DIR__ . '/../components/form-fields.php';

$pageTemplates = [
    'home' => __DIR__ . '/../pages/home.php',
    'dashboard' => __DIR__ . '/../pages/dashboard.php',
    'form' => __DIR__ . '/../pages/form.php',
    'list' => __DIR__ . '/../pages/list.php',
    'detail' => __DIR__ . '/../pages/detail.php',
    'commerce_detail' => __DIR__ . '/../pages/commerce-detail.php',
    'accounts' => __DIR__ . '/../pages/accounts.php',
    'error' => __DIR__ . '/../pages/error.php',
];

if (!isset($pageTemplates[$kind])) {
    throw new \LogicException('Type de vue non reconnu : ' . $kind);
}
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | Paperstore</title>
    <link rel="stylesheet" href="/assets/style.css">
    <script src="/assets/app.js" defer></script>
</head>
<body>
<?php require __DIR__ . '/../partials/navigation.php'; ?>
<main>
    <div class="heading">
        <div><p class="eyebrow">GESTION DE PAPETERIE</p><h1><?= e($title) ?></h1></div>
        <?php if ($u): ?>
            <span class="pill"><?= e($u['first_name'] ?: $u['email']) ?> · <?= e(roleLabel($u['role'])) ?></span>
        <?php endif; ?>
    </div>
    <?php require __DIR__ . '/../partials/flash.php'; ?>
    <?php require $pageTemplates[$kind]; ?>
</main>
<?php require __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>
