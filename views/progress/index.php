<?php
declare(strict_types=1);
use App\Core\Csrf;
$labels = ['not_started' => 'Çalışılmadı', 'in_progress' => 'Çalışılıyor', 'done' => 'Tamamlandı'];
$done = count(array_filter($topics, fn ($topic) => $topic['status'] === 'done'));
?>
<div class="page-heading"><h1>Konu İlerlemesi</h1><a href="<?= e(url('/katalog')) ?>">Ders kataloğu</a></div>
<div class="topic-tools">
<nav class="segments" aria-label="Sınav türü">
    <?php foreach (['TYT', 'AYT'] as $exam): ?>
        <a href="<?= e(url('/ilerleme?tur='.$exam)) ?>" <?= $type === $exam ? 'aria-current="page"' : '' ?>><?= $exam ?></a>
    <?php endforeach; ?>
</nav>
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
<div class="subject-score">
    <p><?= e($done) ?> / <?= count($topics) ?> konu tamamlandı</p>
    <progress value="<?= e($done) ?>" max="<?= max(1, count($topics)) ?>" aria-label="Konu ilerlemesi"></progress>
</div>
<?php if ($topics): ?>
<div class="topic-search" hidden>
    <input type="search" id="topic-query" aria-label="Bu derste konu ara" placeholder="Bu derste konu ara">
    <select id="topic-filter" aria-label="Konu durumuna göre filtrele">
        <option value="">Tüm durumlar</option>
        <?php foreach ($labels as $value => $label): ?>
            <option value="<?= e($value) ?>"><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
    <span role="status" id="topic-count"></span>
</div>
<?php endif; ?>
<?php if (!$topics): ?><div class="empty-state"><p>Bu ders için aktif konu yok.</p><a class="button" href="<?= e(url('/katalog')) ?>">Kataloğa git</a></div><?php endif; ?>
<p class="topic-notice" role="status" tabindex="-1"></p>
<div class="topic-list">
<?php foreach ($topics as $topic): ?>
    <article class="topic-row" id="topic-row-<?= (int) $topic['id'] ?>" data-progress="<?= e($topic['status']) ?>">
        <div><h2><?= e($topic['name']) ?></h2>
        <a href="<?= e(url('/gunluk?tur=questions&konu='.$topic['id'])) ?>">Soru ekle</a> ·
        <a href="<?= e(url('/yanlislar?konu='.$topic['id'])) ?>">Yanlışlarım</a> ·
        <a href="<?= e(url('/plan/yeni?' . http_build_query(['tur'=>$type, 'konu'=>$topic['id']]))) ?>">Plan ekle</a></div>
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
