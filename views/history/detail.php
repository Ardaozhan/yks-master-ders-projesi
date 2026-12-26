<?php
declare(strict_types=1);
use App\Core\Duration;
$labels = ['planned' => 'Planlandı', 'in_progress' => 'Devam ediyor', 'completed' => 'Tamamlandı'];
?>
<h1>Çalışma detayı</h1>
<p><a href="<?= e(url('/gecmis?' . http_build_query(array_intersect_key($_GET, array_flip(['baslangic','bitis','ders','konu','sayfa','oturum']))))) ?>">Geçmişe dön</a></p>
<article class="card">
    <h2><?= e($plan['subject_name'] . ' — ' . $plan['topic_name']) ?></h2>
    <p>Sınav türü: <?= e($plan['exam_type']) ?></p>
    <p>Plan tarihi: <?= e(date('d.m.Y', strtotime($plan['plan_date']))) ?></p>
    <p>Durum: <span class="badge badge-<?= e($plan['status']) ?>"><?= e($labels[$plan['status']]) ?></span></p>
    <p>Hedef: <?= e(Duration::formatMinutes((int) $plan['target_minutes'])) ?></p>
    <p>Gerçekleşen: <?= $plan['actual_minutes'] !== null
        ? e(Duration::formatMinutes((int) $plan['actual_minutes'])) : '—' ?></p>
    <p>Plan notu: <?= e($plan['note'] ?: '—') ?></p>
    <p>Çalışma notu: <?= e($plan['record_note'] ?: '—') ?></p>
    <p>Çalışma tarihi: <?= e($plan['studied_on'] ?: '—') ?></p>
    <p>Plan oluşturulma: <?= e($plan['created_at']) ?> · Plan güncelleme: <?= e($plan['updated_at']) ?></p>
    <p>Kayıt oluşturulma: <?= e($plan['record_created_at'] ?: '—') ?> ·
        Kayıt güncelleme: <?= e($plan['record_updated_at'] ?: '—') ?></p>
</article>
