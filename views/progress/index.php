<?php
declare(strict_types=1);
use App\Core\Csrf;
$labels = ['not_started' => 'Çalışılmadı', 'in_progress' => 'Çalışılıyor', 'done' => 'Tamamlandı'];
$done = count(array_filter($topics, fn ($topic) => $topic['status'] === 'done'));
?>
<h1>Konu İlerlemesi</h1>
<form method="get" action="<?= e(url('/ilerleme')) ?>">
    <label for="type">Sınav türü</label>
    <select id="type" name="tur">
        <?php foreach (['TYT', 'AYT'] as $option): ?>
            <option <?= $type === $option ? 'selected' : '' ?>><?= e($option) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Türü seç</button>
</form>
<form method="get" action="<?= e(url('/ilerleme')) ?>">
    <input type="hidden" name="tur" value="<?= e($type) ?>">
    <label for="subject">Ders</label>
    <select id="subject" name="ders">
        <?php foreach ($subjects as $subject): ?>
            <option value="<?= e($subject['id']) ?>" <?= (int) $subject['id'] === $subjectId ? 'selected' : '' ?>>
                <?= e($subject['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Dersi göster</button>
</form>
<?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
<p><?= e($done) ?>/<?= e(count($topics)) ?> konu tamamlandı</p>
<progress value="<?= e($done) ?>" max="<?= e(max(1, count($topics))) ?>"
    aria-label="<?= e($done . '/' . count($topics) . ' konu tamamlandı') ?>"></progress>
<?php if (!$topics): ?><div class="empty-state"><p>Bu ders için aktif konu yok.</p><a class="button" href="<?= e(url('/katalog')) ?>">Kataloğa git</a></div><?php endif; ?>
<div class="card-grid">
<?php foreach ($topics as $topic): ?>
    <article class="card">
        <h2><?= e($topic['name']) ?></h2>
        <p>Durum: <span class="badge badge-<?= e($topic['status']) ?>"><?= e($labels[$topic['status']]) ?></span></p>
        <form method="post" action="<?= e(url('/ilerleme')) ?>">
            <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
            <input type="hidden" name="type" value="<?= e($type) ?>">
            <input type="hidden" name="subject_id" value="<?= e($subjectId) ?>">
            <input type="hidden" name="topic_id" value="<?= e($topic['id']) ?>">
            <label for="status-<?= e($topic['id']) ?>">Durum</label>
            <select id="status-<?= e($topic['id']) ?>" name="status">
                <?php foreach ($labels as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $topic['status'] === $value ? 'selected' : '' ?>>
                        <?= e($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Kaydet</button>
        </form>
    </article>
<?php endforeach; ?>
</div>
