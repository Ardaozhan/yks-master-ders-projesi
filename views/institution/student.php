<?php
declare(strict_types=1);
use App\Core\{Csrf, ExamFormat};
$example = $example ?? false;
$base = $example ? '/kurum/ornek' : '/kurum/panel';
?>
<div class="journal school">
    <?php if ($example): ?><p class="example-caption">Örnek öğrenci · Tüm veriler kurgusaldır.</p><?php endif; ?>
    <a href="<?= e(url($base.'?sinif='.$class.'&gun='.$days)) ?>">Sınıfa dön · <?= e($student['classroom']) ?></a>
    <h1><?= e($student['full_name']) ?></h1>
    <p>Katılım <?= e(date('d.m.Y',strtotime($student['joined_at']))) ?></p>
    <?php require __DIR__.'/period.php'; ?>
    <h2><?= (int)$student['study_days'] ?> günde çalışma kaydı · <?= (int)$student['exams'] ?> deneme</h2>
    <p><?= (int)$student['questions'] ?> soru · <?= (int)$student['videos'] ?> video · <?= (int)$student['lessons'] ?> konu çalışması</p>
    <p>Yalnızca katılım sonrası kayıtlar gösterilir. Kayıt olmaması öğrencinin çalışmadığı anlamına gelmez.</p>
    <div class="school-columns">
    <section><?php require __DIR__.'/topics.php'; ?></section>
    <section>
    <h2>Deneme sonuçları</h2>
    <?php if (!$exams): ?><p>Bu dönemde deneme kaydı yok.</p><?php endif; ?>
    <?php foreach ($exams as $exam): ?>
        <p class="plan-line"><span><?= e(date('d.m.Y',strtotime($exam['taken_on']))) ?> · <?= e($exam['format_label']) ?> · <?= (int)$exam['question_count'] ?> soru</span>
            <strong><?= $exam['missing'] ? 'Eksik bölüm' : e(ExamFormat::net((int)$exam['quarters'])).' net' ?></strong></p>
    <?php endforeach; ?>
    </section>
    </div>
    <?php if (!$example): ?>
    <details class="manage">
        <summary>Sınıf bağlantısını sonlandır</summary>
        <form method="post" action="<?= e(url('/kurum/panel')) ?>">
            <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
            <input type="hidden" name="class_id" value="<?= $class ?>">
            <input type="hidden" name="days" value="<?= $days ?>">
            <input type="hidden" name="id" value="<?= $member ?>">
            <p>Öğrencinin kayıtları korunur. Yeniden erişim için yeni davet ve öğrenci onayı gerekir.</p>
            <input type="hidden" name="action" value="remove">
            <button class="danger" name="confirm" value="yes">Öğrenciyi sınıftan çıkar</button>
        </form>
    </details>
    <?php endif; ?>
</div>
