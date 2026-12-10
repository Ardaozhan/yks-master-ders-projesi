<?php
$key = $kind . '-' . ($item['id'] ?? 'new');
$values = $form === $key ? $old : ($item ?? []);
$fieldErrors = $form === $key ? $errors : [];
$action = $kind === 'subject' ? '/yonetim/ders' : '/yonetim/konu';
$action .= $item ? '/guncelle' : '';
?>
<details id="<?= e($key) ?>" <?= $form === $key || (!$item && ($kind === 'subject' ? !$subjects : !$topics)) ? 'open' : '' ?>><summary><?= $item ? ($kind === 'subject' ? 'Dersi düzenle' : 'Konuyu düzenle') : ($kind === 'subject'
    ? 'Ders ekle' : 'Konu ekle') ?></summary>
    <form method="post" action="<?= e(url($action)) ?>">
        <input type="hidden" name="_csrf" value="<?= e($token) ?>">
        <?php if ($item): ?><input type="hidden" name="id" value="<?= e((string) $item['id']) ?>"><?php endif; ?>
        <?php if ($kind === 'topic'): ?>
            <input type="hidden" name="subject_id" value="<?= e((string) $selected['id']) ?>">
        <?php else: ?>
            <label for="<?= e($key) ?>-exam-type">Sınav türü</label>
            <select id="<?= e($key) ?>-exam-type" name="exam_type">
                <?php foreach (['TYT', 'AYT'] as $option): ?>
                    <option <?= ($values['exam_type'] ?? $type) === $option ? 'selected' : '' ?>>
                        <?= e($option) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <span class="error"><?= e($fieldErrors['exam_type'] ?? '') ?></span>
        <?php endif; ?>
        <label for="<?= e($key) ?>-name">Ad</label>
        <input id="<?= e($key) ?>-name" name="name" value="<?= e($values['name'] ?? '') ?>" required maxlength="100">
        <span class="error"><?= e($fieldErrors['name'] ?? '') ?></span>
        <label for="<?= e($key) ?>-sort-order">Sıra</label>
        <input id="<?= e($key) ?>-sort-order" name="sort_order" type="number" min="0" max="999" required
            value="<?= e((string) ($values['sort_order'] ?? '0')) ?>">
        <span class="error"><?= e($fieldErrors['sort_order'] ?? '') ?></span>
        <?php foreach (['id', 'subject_id'] as $field): ?>
            <?php if (isset($fieldErrors[$field])): ?><p class="error"><?= e($fieldErrors[$field]) ?></p><?php endif; ?>
        <?php endforeach; ?>
        <div class="actions admin-form-actions">
            <button class="btn <?= $item ? 'btn-secondary secondary' : '' ?>">Kaydet</button>
        </div>
    </form>
</details>
