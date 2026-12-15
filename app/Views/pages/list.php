<?php if ($new): ?>
    <a class="button" href="<?= e($new) ?>">+ Nouveau</a>
<?php endif; ?>

<?php if ($filters): ?>
    <form class="filters panel" method="get">
        <?php foreach ($filters as $field): ?>
            <?php fieldHtml($field, $_GET[$field['name']] ?? '', true); ?>
        <?php endforeach; ?>
        <button>Filtrer</button>
        <a href="<?= e($base) ?>">Réinitialiser</a>
    </form>
<?php endif; ?>

<p><?= e($total) ?> résultat(s)</p>
<div class="tablewrap">
    <table>
        <thead>
            <tr>
                <?php foreach ($columns as $label): ?>
                    <th><?= e($label) ?></th>
                <?php endforeach; ?>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <?php foreach ($columns as $key => $label): ?>
                        <td><?= e($key === 'status' ? statusLabel($row[$key]) : $row[$key]) ?></td>
                    <?php endforeach; ?>
                    <td><a href="<?= e($base . '/' . $row['id']) ?>">Détail</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr><td colspan="<?= count($columns) + 1 ?>">Aucun résultat.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="pager">
    <?php if ($page > 1): ?>
        <a href="?<?= e(http_build_query(array_merge($_GET, ['page' => $page - 1]))) ?>">← Précédent</a>
    <?php endif; ?>
    <span>Page <?= $page ?> / <?= $pages ?></span>
    <?php if ($page < $pages): ?>
        <a href="?<?= e(http_build_query(array_merge($_GET, ['page' => $page + 1]))) ?>">Suivant →</a>
    <?php endif; ?>
</div>
