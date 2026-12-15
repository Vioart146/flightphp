<section class="hero">
    <h2><?= e($shop) ?></h2>
    <p><?= e($instructions) ?></p>
    <a class="button" href="/products">Découvrir les produits</a>
</section>

<h2>Notre sélection</h2>
<div class="cards">
    <?php foreach ($products as $product): ?>
        <article>
            <h3><?= e($product['nom']) ?></h3>
            <p><?= e($product['category']) ?></p>
            <p><?= e($product['description_produit']) ?></p>
            <strong><?= e(number_format((float) $product['prix'], 0, ',', ' ')) ?> MGA</strong>
        </article>
    <?php endforeach; ?>
    <?php if (!$products): ?>
        <p>Aucun produit au catalogue.</p>
    <?php endif; ?>
</div>
