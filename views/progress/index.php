<?php
declare(strict_types=1);
use App\Core\Csrf;
$labels = ['not_started' => 'Çalışılmadı', 'in_progress' => 'Çalışılıyor', 'done' => 'Tamamlandı'];
$done = count(array_filter($topics, fn ($topic) => $topic['status'] === 'done'));
?>
<div class="page-heading"><h1>Konu İlerlemesi</h1></div>
<div class="toolbar-group">
<form method="get" action="<?= e(url('/ilerleme')) ?>" class="toolbar">
    <div class="field">
    <label for="type">Sınav türü</label>
    <select id="type" name="tur">
        <?php foreach (['TYT', 'AYT'] as $option): ?>
            <option <?= $type === $option ? 'selected' : '' ?>><?= e($option) ?></option>
        <?php endforeach; ?>
    </select>
    </div>
    <button type="submit">Türü seç</button>
</form>
<form method="get" action="<?= e(url('/ilerleme')) ?>" class="toolbar">
    <input type="hidden" name="tur" value="<?= e($type) ?>">
    <div class="field"><label for="subject">Ders</label>
    <select id="subject" name="ders">
        <?php foreach ($subjects as $subject): ?>
            <option value="<?= e($subject['id']) ?>" <?= (int) $subject['id'] === $subjectId ? 'selected' : '' ?>>
                <?= e($subject['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    </div>
    <button type="submit">Dersi göster</button>
</form>
</div>
<?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
<p><?= e($done) ?>/<?= e(count($topics)) ?> konu tamamlandı · %<?= count($topics) ? e((int) round($done / count($topics) * 100)) : '0' ?></p>
<progress value="<?= e($done) ?>" max="<?= e(max(1, count($topics))) ?>"
    aria-label="<?= e($done . '/' . count($topics) . ' konu tamamlandı') ?>"></progress>
<?php if (!$topics): ?><div class="empty-state"><p>Bu ders için aktif konu yok.</p><a class="button" href="<?= e(url('/katalog')) ?>">Kataloğa git</a></div><?php endif; ?>
<div class="topic-list">
<?php foreach ($topics as $topic): ?>
    <article class="topic-row">
        <h2><?= e($topic['name']) ?></h2>
        <span class="badge badge-<?= e($topic['status']) ?>"><?= e($labels[$topic['status']]) ?></span>
        <form method="post" action="<?= e(url('/ilerleme')) ?>">
            <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
            <input type="hidden" name="type" value="<?= e($type) ?>">
            <input type="hidden" name="subject_id" value="<?= e($subjectId) ?>">
            <input type="hidden" name="topic_id" value="<?= e($topic['id']) ?>">
            <label class="visually-hidden" for="status-<?= e($topic['id']) ?>">Durum — <?= e($topic['name']) ?></label>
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
