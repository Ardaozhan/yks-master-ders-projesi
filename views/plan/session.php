<?php
declare(strict_types=1);
use App\Core\Csrf;
?>
<section class="journal">
<h1><?= e($title) ?></h1>
<?php if ($plan): ?>
    <h2><?= e($plan['topic_name']) ?></h2>
    <p>Hedef <?= (int) $plan['target_minutes'] ?> dk · Şu ana kadar <?= (int) $plan['actual_minutes'] ?> dk</p>
    <p>Yalnız bu oturumda çalıştığın süreyi gir.</p>
<?php endif; ?>
<?php if ($errors): ?><div role="alert"><?php foreach ($errors as $field=>$message): ?>
    <p class="error" id="<?= e($field) ?>-error"><?= e($message) ?></p>
<?php endforeach; ?></div><?php endif; ?>
<form method="post" action="<?= e(url('/calisma')) ?>">
    <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
    <input type="hidden" name="request_key" value="<?= e($key) ?>">
    <?php if ($record): ?>
        <input type="hidden" name="record" value="<?= (int) $record['id'] ?>">
    <?php elseif ($plan): ?>
        <input type="hidden" name="plan" value="<?= (int) $plan['id'] ?>">
    <?php else: ?>
        <label for="title">Ne çalıştın?</label>
        <input id="title" name="title" required maxlength="150" value="<?= e($name) ?>" aria-describedby="title-error" placeholder="Örneğin paragraf soruları">
    <?php endif; ?>
    <label for="date">Çalıştığın gün</label>
    <input id="date" name="date" type="date" required max="<?= e($today) ?>" value="<?= e($date) ?>" aria-describedby="date-error">
    <label for="actual_minutes">Süre (dakika)</label>
    <input id="actual_minutes" data-left="<?= $plan ? max(0, $plan['target_minutes'] - (int) $plan['actual_minutes']) : 0 ?>" name="actual_minutes" type="number" min="1" max="600" required value="<?= e($minutes) ?>" aria-describedby="actual_minutes-error">
    <label for="note">Çalışma notu (isteğe bağlı)</label>
    <textarea id="note" name="note" maxlength="255" aria-describedby="note-error"><?= e($note) ?></textarea>
    <?php if ($plan): ?>
        <label class="choice"><input type="checkbox" name="finished" value="1" <?= input('finished') ? 'checked' : '' ?>> Bu planı tamamladım</label>
    <?php endif; ?>
    <button>Kaydet</button>
    <a href="<?= e(url('/bugun?tarih=' . ($plan['plan_date'] ?? $record['studied_on'] ?? $today))) ?>">Vazgeç</a>
</form>
<?php if ($record): ?>
    <details><summary>Bu kaydı sil</summary>
        <form method="post" action="<?= e(url('/calisma')) ?>">
            <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
            <input type="hidden" name="record" value="<?= (int) $record['id'] ?>">
            <p>Bu oturumun süresi ve notu silinecek.</p>
            <button class="danger" name="remove" value="yes">Kaydı kalıcı olarak sil</button>
        </form>
    </details>
<?php endif; ?>
</section>
