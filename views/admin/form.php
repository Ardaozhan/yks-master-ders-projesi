<?php
$key = $kind . '-' . ($item['id'] ?? 'new');
$values = $form === $key ? $old : ($item ?? []);
$fieldErrors = $form === $key ? $errors : [];
$action = $kind === 'subject' ? '/yonetim/ders' : '/yonetim/konu';
$action .= $item ? '/guncelle' : '';
?>
<details <?= $form === $key ? 'open' : '' ?>><summary><?= $item ? 'Düzenle' : ($kind === 'subject'
    ? 'Ders ekle' : 'Konu ekle') ?></summary>
    <form method="post" action="<?= e(url($action)) ?>">
        <input type="hidden" name="_csrf" value="<?= e($token) ?>">
        <?php if ($item): ?><input type="hidden" name="id" value="<?= e((string) $item['id']) ?>"><?php endif; ?>
        <?php if ($kind === 'topic'): ?>
            <input type="hidden" name="subject_id" value="<?= e((string) $selected['id']) ?>">
        <?php else: ?>
            <label>Sınav türü <select name="exam_type">
                <?php foreach (['TYT', 'AYT'] as $option): ?>
                    <option <?= ($values['exam_type'] ?? $type) === $option ? 'selected' : '' ?>>
                        <?= e($option) ?>
                    </option>
                <?php endforeach; ?>
            </select></label><span class="error"><?= e($fieldErrors['exam_type'] ?? '') ?></span>
        <?php endif; ?>
        <label>Ad <input name="name" value="<?= e($values['name'] ?? '') ?>" required maxlength="100"></label>
        <span class="error"><?= e($fieldErrors['name'] ?? '') ?></span>
        <label>Sıra <input name="sort_order" type="number" min="0" max="999" required
            value="<?= e((string) ($values['sort_order'] ?? '0')) ?>"></label>
        <span class="error"><?= e($fieldErrors['sort_order'] ?? '') ?></span>
        <?php foreach (['id', 'subject_id'] as $field): ?>
            <?php if (isset($fieldErrors[$field])): ?><p class="error"><?= e($fieldErrors[$field]) ?></p><?php endif; ?>
        <?php endforeach; ?>
        <button class="btn <?= $item ? 'btn-secondary secondary' : '' ?>">Kaydet</button>
    </form>
</details>
