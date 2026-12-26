<?php
declare(strict_types=1);
use App\Core\Csrf;
use App\Repositories\LibraryRepository;
?>
<section class="journal compact-form resource-form">
    <h1><?= e($title) ?></h1>
    <?php if ($errors): ?><div role="alert" class="error"><?= e(implode(' ', array_unique($errors))) ?></div><?php endif; ?>
    <form method="post" action="<?= e(url('/kitaplik/kaynak')) ?>">
        <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
        <input type="hidden" name="request_key" value="<?= e($key) ?>">
        <?php if ($item): ?><input type="hidden" name="id" value="<?= (int) $item['id'] ?>"><?php endif; ?>
        <label>Kaynak adı
            <input name="name" required maxlength="140" value="<?= e($values['name'] ?? '') ?>" placeholder="Örneğin TYT Problemler Soru Bankası">
        </label>
        <div class="goal-pair">
            <label>Tür
                <select name="kind" id="resource-kind">
                    <?php foreach (LibraryRepository::KINDS as $keyName=>$label): ?>
                        <option value="<?= e($keyName) ?>" <?= $values['kind'] === $keyName ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Baskı veya dönem
                <input name="edition" maxlength="40" value="<?= e($values['edition'] ?? '') ?>" placeholder="İsteğe bağlı">
            </label>
        </div>
        <label>İlgili konu
            <select name="topic_id">
                <option value="">Konuya bağlama</option>
                <?php foreach ($options as $id=>$label): ?>
                    <option value="<?= (int) $id ?>" <?= (string) ($values['topic_id'] ?? '') === (string) $id ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <fieldset>
            <legend>İlerlemeyi nasıl takip edeceksin?</legend>
            <label>Birim
                <select name="unit" id="resource-unit">
                    <?php foreach (LibraryRepository::UNITS as $code=>$label): ?>
                        <option value="<?= e($code) ?>" <?= $values['unit'] === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <div class="goal-pair">
                <label>Toplam<input name="total_units" type="number" inputmode="numeric" min="1" max="999999" placeholder="Bilinmiyorsa boş bırak" value="<?= e($values['total_units'] ?? '') ?>"></label>
                <label>Tamamlanan<input name="completed_units" type="number" inputmode="numeric" min="0" max="999999" value="<?= e($values['completed_units']) ?>"></label>
            </div>
        </fieldset>
        <label>Bağlantı (isteğe bağlı)
            <input type="url" name="link" maxlength="1000" value="<?= e($values['link'] ?? '') ?>">
        </label>
        <label>Özel not
            <textarea name="private_note" maxlength="1000" placeholder="Kaldığın bölüm, tekrar bakacağın testler…"><?= e($values['private_note'] ?? '') ?></textarea>
        </label>
        <button type="submit">Kaydet</button><a href="<?= e(url('/kitaplik')) ?>">Vazgeç</a>
    </form>
</section>
