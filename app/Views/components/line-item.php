<div class="line-item">
    <select name="product_ids[]" aria-label="Produit">
        <option value="">Choisir un produit</option>
        <?php foreach ($products as $id => $label): ?>
            <option value="<?= e($id) ?>" <?= (string) $id === (string) ($row['product_id'] ?? '') ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
    <input name="quantities[]" type="number" min="1" step="1" placeholder="Quantité" value="<?= e($row['quantity'] ?? '') ?>" aria-label="Quantité">
    <?php if ($withCost): ?>
        <input name="unit_costs[]" type="number" min="0" step="0.01" placeholder="Coût unitaire (MGA)" value="<?= e($row['unit_cost'] ?? '') ?>" aria-label="Coût unitaire">
    <?php endif; ?>
    <button type="button" class="secondary" data-remove-line>Retirer</button>
</div>
