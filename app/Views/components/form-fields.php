<?php
function fieldHtml(array $field, $value = '', bool $filter = false): void
{
    $name = e($field['name']);
    $type = $field['type'];

    if ($type === 'line_items') {
        $rows = is_array($value) && $value !== []
            ? $value
            : [['product_id' => '', 'quantity' => '', 'unit_cost' => '']];
        $products = $field['options']['products'];
        $withCost = !empty($field['options']['cost']);
        ?>
        <fieldset class="line-items-field">
            <legend><?= e($field['label']) ?></legend>
            <div class="line-items" data-lines>
                <?php foreach ($rows as $row): ?>
                    <?php require __DIR__ . '/line-item.php'; ?>
                <?php endforeach; ?>
            </div>
            <button type="button" class="secondary" data-add-line>+ Ajouter un article</button>
            <template data-line-template>
                <?php $row = []; require __DIR__ . '/line-item.php'; ?>
            </template>
        </fieldset>
        <?php
        return;
    }

    ?>
    <label>
        <?= e($field['label']) ?>
        <?php if ($type === 'select'): ?>
            <select name="<?= $name ?>">
                <option value=""><?= $filter ? 'Tous / défaut' : 'Choisir' ?></option>
                <?php foreach ($field['options'] as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= (string) $key === (string) $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        <?php elseif ($type === 'textarea'): ?>
            <textarea name="<?= $name ?>"><?= e(is_scalar($value) ? $value : '') ?></textarea>
        <?php else: ?>
            <?php $step = $type === 'number' ? ' step="0.01" min="0"' : ''; ?>
            <input type="<?= e($type) ?>" name="<?= $name ?>" value="<?= e($type === 'password' || !is_scalar($value) ? '' : $value) ?>"<?= $step ?>>
        <?php endif; ?>
    </label>
    <?php
}
