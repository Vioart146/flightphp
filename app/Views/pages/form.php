<a href="<?= e($back) ?>">← Retour</a>
<?php if ($error): ?>
    <p class="error" role="alert"><?= e($error) ?></p>
<?php endif; ?>
<form class="panel form" method="post">
    <?= token($csrf) ?>
    <?php foreach ($fields as $field): ?>
        <?php fieldHtml($field, $values[$field['name']] ?? ''); ?>
    <?php endforeach; ?>
    <button>Enregistrer</button>
</form>
