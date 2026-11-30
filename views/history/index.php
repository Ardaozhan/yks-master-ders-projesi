<?php
declare(strict_types=1);
use App\Core\Duration;
$labels = ['planned' => 'Planlandı', 'in_progress' => 'Devam ediyor', 'completed' => 'Tamamlandı'];
$active = array_filter($filters, fn ($value) => $value !== '');
?>
<h1>Geçmiş</h1>
<form method="get" action="<?= e(url('/gecmis')) ?>">
    <label for="start">Başlangıç</label>
    <input id="start" type="date" name="baslangic" value="<?= e($filters['baslangic']) ?>">
    <span class="error"><?= e($errors['baslangic'] ?? '') ?></span>
    <label for="end">Bitiş</label>
    <input id="end" type="date" name="bitis" value="<?= e($filters['bitis']) ?>">
    <span class="error"><?= e($errors['bitis'] ?? '') ?></span>
    <label for="subject">Ders</label>
    <select id="subject" name="ders">
        <option value="">Tüm dersler</option>
        <?php foreach ($subjects as $subject): ?>
            <option value="<?= e($subject['id']) ?>"
                <?= $filters['ders'] === (string) $subject['id'] ? 'selected' : '' ?>>
                <?= e($subject['exam_type'] . ' — ' . $subject['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <label for="topic">Konu</label>
    <select id="topic" name="konu">
        <option value="">Tüm konular</option>
        <?php foreach ($topics as $topic): ?>
            <option value="<?= e($topic['id']) ?>" <?= $filters['konu'] === (string) $topic['id'] ? 'selected' : '' ?>>
                <?= e($topic['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Filtrele</button>
</form>
<?php if ($active): ?>
    <p>Aktif filtreler: <?= e(http_build_query($active, '', ', ')) ?>
        · <a href="<?= e(url('/gecmis')) ?>">Filtreleri temizle</a></p>
<?php endif; ?>
<?php if (!$hasData): ?>
    <div class="empty-state"><p>Henüz çalışma kaydın yok.</p><a class="button" href="<?= e(url('/plan/yeni')) ?>">İlk planını ekle</a></div>
<?php elseif (!$plans): ?>
    <div class="empty-state"><p>Bu filtrelerle sonuç bulunamadı.</p><a class="button" href="<?= e(url('/gecmis')) ?>">Filtreleri temizle</a></div>
<?php endif; ?>
<div class="card-grid">
<?php foreach ($plans as $plan): ?>
    <article class="card">
        <h2><a href="<?= e(url('/gecmis/detay?id=' . $plan['id'])) ?>"><?= e($plan['topic_name']) ?></a></h2>
        <p><?= e(date('d.m.Y', strtotime($plan['plan_date']))) ?> ·
            <?= e($plan['exam_type'] . ' — ' . $plan['subject_name']) ?></p>
        <p>Durum: <span class="badge badge-<?= e($plan['status']) ?>"><?= e($labels[$plan['status']]) ?></span></p>
        <p>Hedef: <?= e(Duration::formatMinutes((int) $plan['target_minutes'])) ?> · Gerçekleşen:
            <?= $plan['actual_minutes'] !== null
                ? e(Duration::formatMinutes((int) $plan['actual_minutes'])) : '—' ?></p>
    </article>
<?php endforeach; ?>
</div>
<nav aria-label="Sayfalama">
    <?php if ($page > 1): ?>
        <a href="<?= e(url('/gecmis?' . http_build_query($filters + ['sayfa' => $page - 1]))) ?>">Önceki</a>
    <?php endif; ?>
    <?php if ($page * 20 < $total): ?>
        <a href="<?= e(url('/gecmis?' . http_build_query($filters + ['sayfa' => $page + 1]))) ?>">Sonraki</a>
    <?php endif; ?>
</nav>
