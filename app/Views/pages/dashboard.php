<p>Indicateurs des commandes et du stock.</p>
<div class="cards">
    <?php foreach ($stats as $label => $value): ?>
        <article>
            <p><?= e($label) ?></p>
            <strong class="number"><?= e($value) ?></strong>
        </article>
    <?php endforeach; ?>
</div>
