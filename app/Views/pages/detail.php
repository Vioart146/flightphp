<a href="<?= e($back) ?>">← Retour</a>
<dl class="panel">
    <?php foreach ($data as $key => $value): ?>
        <dt><?= e($key) ?></dt>
        <dd><?= e($key === 'Statut' ? statusLabel($value) : $value) ?></dd>
    <?php endforeach; ?>
</dl>
<div class="actions">
    <?php foreach ($links as $label => $url): ?>
        <a class="button" href="<?= e($url) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
    <?php foreach ($buttons as $button): ?>
        <form method="post" action="<?= e($button['url']) ?>" data-confirm="Confirmer cette action ?">
            <?= token($csrf) ?>
            <button class="secondary"><?= e($button['label']) ?></button>
        </form>
    <?php endforeach; ?>
</div>
