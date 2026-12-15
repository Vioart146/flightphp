<a href="<?= e($back) ?>">← Retour</a>
<dl class="panel">
    <?php foreach ($data as $key => $value): ?>
        <dt><?= e($key) ?></dt>
        <dd><?= e($key === 'Statut' ? statusLabel($value) : $value) ?></dd>
    <?php endforeach; ?>
</dl>

<h2>Articles</h2>
<div class="tablewrap">
    <table>
        <thead>
            <tr>
                <th>Produit</th>
                <th>Quantité</th>
                <th>Prix / coût unitaire (MGA)</th>
                <th>Sous-total (MGA)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($lines as $line): ?>
                <tr>
                    <td><?= e($line['product']) ?></td>
                    <td><?= e($line['quantity']) ?></td>
                    <td><?= e(number_format((float) $line['price'], 2, ',', ' ')) ?></td>
                    <td><?= e(number_format((float) $line['subtotal'], 2, ',', ' ')) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$lines): ?>
                <tr><td colspan="4">Aucun article.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="actions">
    <?php foreach ($buttons as $button): ?>
        <form method="post" action="<?= e($button['url']) ?>" data-confirm="Confirmer cette action ?">
            <?= token($csrf) ?>
            <input type="hidden" name="status" value="<?= e($button['status']) ?>">
            <button class="secondary"><?= e($button['label']) ?></button>
        </form>
    <?php endforeach; ?>
</div>
