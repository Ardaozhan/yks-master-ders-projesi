<?php
declare(strict_types=1);
use App\Core\Duration;
$labels = ['planned' => 'Planlandı', 'in_progress' => 'Devam ediyor', 'completed' => 'Tamamlandı'];
$active = [];
foreach (['baslangic' => 'Başlangıç', 'bitis' => 'Bitiş'] as $key => $label) {
    if ($filters[$key] !== '') $active[] = $label . ': ' . $filters[$key];
}
foreach ($subjects as $subject) if ((string) $subject['id'] === $filters['ders']) $active[] = 'Ders: ' . $subject['name'];
foreach ($allTopics as $topic) if ((string) $topic['id'] === $filters['konu']) $active[] = 'Konu: ' . $topic['name'];
?>
<div class="page-heading"><h1>Geçmiş</h1></div>
<form method="get" action="<?= e(url('/gecmis')) ?>" class="toolbar history-filters">
    <div class="field">
    <label for="start">Başlangıç</label>
    <input id="start" type="date" name="baslangic" value="<?= e($filters['baslangic']) ?>" aria-describedby="start-error" <?= isset($errors['baslangic']) ? 'aria-invalid="true"' : '' ?>>
    <span class="error" id="start-error"><?= e($errors['baslangic'] ?? '') ?></span>
    </div><div class="field">
    <label for="end">Bitiş</label>
    <input id="end" type="date" name="bitis" value="<?= e($filters['bitis']) ?>" aria-describedby="end-error" <?= isset($errors['bitis']) ? 'aria-invalid="true"' : '' ?>>
    <span class="error" id="end-error"><?= e($errors['bitis'] ?? '') ?></span>
    </div><div class="field">
    <label for="subject">Ders</label>
    <select id="subject" name="ders" data-topic-select="topic" data-history-topics="<?= e(json_encode($allTopics, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) ?>">
        <option value="">Tüm dersler</option>
        <?php foreach ($subjects as $subject): ?>
            <option value="<?= e($subject['id']) ?>"
                <?= $filters['ders'] === (string) $subject['id'] ? 'selected' : '' ?>>
                <?= e($subject['exam_type'] . ' — ' . $subject['name'] . (!$subject['is_active'] ? ' (pasif)' : '')) ?>
            </option>
        <?php endforeach; ?>
    </select>
    </div><div class="field">
    <label for="topic">Konu</label>
    <select id="topic" name="konu">
        <option value="">Tüm konular</option>
        <?php foreach ($topics as $topic): ?>
            <option value="<?= e($topic['id']) ?>" <?= $filters['konu'] === (string) $topic['id'] ? 'selected' : '' ?>>
                <?= e($topic['name'] . (!$topic['is_active'] ? ' (pasif)' : '')) ?>
            </option>
        <?php endforeach; ?>
    </select>
    </div>
    <button type="submit">Filtrele</button>
</form>
<?php if ($active): ?>
    <p>Aktif filtreler: <?= e(implode(', ', $active)) ?>
        · <a href="<?= e(url('/gecmis')) ?>">Filtreleri temizle</a></p>
<?php endif; ?>
<?php if (!$hasData): ?>
    <div class="empty-state"><p>Henüz çalışma kaydın yok.</p><a class="button" href="<?= e(url('/plan/yeni')) ?>">İlk planını ekle</a></div>
<?php elseif (!$plans): ?>
    <div class="empty-state"><p>Bu filtrelerle sonuç bulunamadı.</p><a class="button" href="<?= e(url('/gecmis')) ?>">Filtreleri temizle</a></div>
<?php endif; ?>
<?php if ($plans): ?><div class="history-list table-wrap"><table>
<thead><tr><th>Tarih</th><th>Sınav · Ders</th><th>Konu</th><th>Durum</th><th>Hedef</th><th>Gerçekleşen</th></tr></thead><tbody>
<?php foreach ($plans as $plan): ?>
    <tr>
        <td class="history-date"><?= e(date('d.m.Y', strtotime($plan['plan_date']))) ?></td>
        <td class="history-subject" title="<?= e($plan['exam_type'] . ' · ' . $plan['subject_name']) ?>"><?= e($plan['exam_type'] . ' · ' . $plan['subject_name']) ?></td>
        <td class="history-topic"><a href="<?= e(url('/gecmis/detay?id=' . $plan['id'])) ?>"><?= e($plan['topic_name']) ?></a></td>
        <td class="history-status"><span class="badge badge-<?= e($plan['status']) ?>"><?= e($labels[$plan['status']]) ?></span></td>
        <td class="history-target"><?= e(Duration::formatMinutes((int) $plan['target_minutes'])) ?></td>
        <td class="history-actual"><?= $plan['actual_minutes'] !== null ? e(Duration::formatMinutes((int) $plan['actual_minutes'])) : '—' ?></td>
    </tr>
<?php endforeach; ?>
</tbody></table></div><?php endif; ?>
<nav class="segments" aria-label="Sayfalama">
    <?php if ($page > 1): ?>
        <a href="<?= e(url('/gecmis?' . http_build_query($filters + ['sayfa' => $page - 1]))) ?>">Önceki</a>
    <?php endif; ?>
    <?php if ($page * 20 < $total): ?>
        <a href="<?= e(url('/gecmis?' . http_build_query($filters + ['sayfa' => $page + 1]))) ?>">Sonraki</a>
    <?php endif; ?>
</nav>
