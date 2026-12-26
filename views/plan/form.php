<?php
declare(strict_types=1);
use App\Core\Csrf;
?>
<section class="journal compact-form">
    <h1><?= $plan ? 'Planı düzenle' : 'Yeni plan' ?></h1>
    <?php $formPath = $plan ? '/plan/duzenle?id=' . $plan['id'] . '&' : '/plan/yeni?'; ?>
    <nav class="segments" aria-label="Plan türü">
        <?php foreach (['TYT'=>'TYT','AYT'=>'AYT','free'=>'Serbest çalışma'] as $key=>$label): ?>
            <a href="<?= e(url($formPath . http_build_query(['tur'=>$key,'tarih'=>$date]))) ?>" <?= $key === $type ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <?php if (isset($errors['request_key'])): ?><p role="alert"><?= e($errors['request_key']) ?></p><?php endif; ?>
    <form method="post" action="<?= e(url($plan ? '/plan/guncelle' : '/plan')) ?>">
        <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
        <?php if ($plan): ?>
            <input type="hidden" name="id" value="<?= e($plan['id']) ?>">
        <?php endif; ?>
        <label for="date">Tarih</label>
        <input id="date" type="date" name="date" value="<?= e($date) ?>" aria-describedby="date-error" <?= isset($errors['date']) ? 'aria-invalid="true"' : '' ?> required>
        <span class="error" id="date-error"><?= e($errors['date'] ?? '') ?></span>
        <input type="hidden" name="request_key" value="<?= bin2hex(random_bytes(16)) ?>">
        <input type="hidden" name="type" value="<?= e($type) ?>">
        <?php if ($type === 'free'): ?>
            <label for="title">Çalışma adı</label>
            <input name="title" id="title" required maxlength="150" aria-describedby="title-error" value="<?= e($old['title'] ?? $plan['title'] ?? '') ?>">
            <span class="error" id="title-error"><?= e($errors['title'] ?? '') ?></span>
        <?php else: ?>
        <input type="hidden" name="catalog" value="1">
        <label for="topic">Ders ve konu</label>
        <select id="topic" name="topic_id" aria-describedby="topic-error" <?= isset($errors['topic_id']) ? 'aria-invalid="true"' : '' ?> required>
            <option value="">Konu seç</option>
            <?php $selectedTopic = (int) ($old['topic_id'] ?? $plan['topic_id'] ?? 0); ?>
            <?php foreach ($groups as $subject => $options): ?>
                <optgroup label="<?= e($subject) ?>">
                <?php foreach ($options as $topic): ?>
                    <option value="<?= (int) $topic['id'] ?>" <?= $selectedTopic === (int) $topic['id'] ? 'selected' : '' ?>><?= e($subject . ' · ' . $topic['name']) ?></option>
                <?php endforeach; ?>
                </optgroup>
            <?php endforeach; ?>
            <?php if ($plan && $plan['exam_type'] === $type && !in_array((int) $plan['topic_id'], $activeIds, true)): ?>
                <option value="<?= (int) $plan['topic_id'] ?>" selected><?= e($plan['topic_name']) ?> (pasif)</option>
            <?php endif; ?>
        </select>
        <span class="error" id="topic-error"><?= e($errors['topic_id'] ?? '') ?></span>
        <?php endif; ?>
        <label for="target">Hedef süre (dakika)</label>
        <input id="target" type="number" name="target_minutes" min="<?= min(5, (int) ($plan['target_minutes'] ?? 5)) ?>" max="600" required
            value="<?= e($old['target_minutes'] ?? ($plan['target_minutes'] ?? 30)) ?>" aria-describedby="target-error" <?= isset($errors['target_minutes']) ? 'aria-invalid="true"' : '' ?>>
        <span class="error" id="target-error"><?= e($errors['target_minutes'] ?? '') ?></span>
        <details <?= isset($errors['note']) || !empty($old['note']) || !empty($plan['note']) ? 'open' : '' ?>><summary>Not ekle</summary>
        <label class="visually-hidden" for="note">Plan notu</label>
        <textarea id="note" name="note" maxlength="255" aria-describedby="note-error" <?= isset($errors['note']) ? 'aria-invalid="true"' : '' ?>><?= e($old['note'] ?? ($plan['note'] ?? '')) ?></textarea>
        <span class="error" id="note-error"><?= e($errors['note'] ?? '') ?></span>
        </details>
        <button type="submit">Kaydet</button>
        <a href="<?= e(url('/bugun?tarih=' . rawurlencode($date))) ?>">Vazgeç</a>
    </form>
</section>
