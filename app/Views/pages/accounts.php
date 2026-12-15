<div class="cards">
    <?php foreach ($rows as $row): ?>
        <article>
            <h3><?= e(trim($row['first_name'] . ' ' . $row['last_name']) ?: $row['email']) ?></h3>
            <p><?= e($row['email']) ?></p>
            <form method="post" action="/accounts/<?= e($row['id']) ?>" data-confirm="Confirmer les nouveaux droits ?">
                <?= token($csrf) ?>
                <?php fieldHtml([
                    'name' => 'role',
                    'label' => 'Rôle',
                    'type' => 'select',
                    'options' => ['user' => 'Client', 'manager' => 'Gestionnaire', 'admin' => 'Administrateur'],
                ], $row['role']); ?>
                <?php fieldHtml([
                    'name' => 'active',
                    'label' => 'État',
                    'type' => 'select',
                    'options' => [1 => 'Actif', 0 => 'Désactivé'],
                ], $row['active']); ?>
                <button <?= ((int) $row['id'] === (int) $u['id']) ? 'disabled' : '' ?>>Modifier</button>
            </form>
        </article>
    <?php endforeach; ?>
</div>
