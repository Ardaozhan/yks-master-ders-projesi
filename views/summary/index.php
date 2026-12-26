<?php
declare(strict_types=1);
use App\Core\Duration;
$months = [1 => 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos',
    'Eylül', 'Ekim', 'Kasım', 'Aralık'];
?>
<div class="line page-heading">
    <h1>Haftam</h1>
    <nav class="segments" aria-label="Rapor seçimi">
        <a href="<?= e(url('/gelisim?gun=7')) ?>">Son 7 gün</a>
        <a href="<?= e(url('/gelisim?gun=30')) ?>">Son 30 gün</a>
        <a aria-current="page" href="<?= e(url('/haftalik?hafta='.$start->format('Y-m-d'))) ?>">Haftalık özet</a>
    </nav>
</div>
<div class="line week-page">
    <nav aria-label="Hafta seçimi">
        <a aria-label="Önceki hafta" href="<?= e(url('/haftalik?hafta='.$start->modify('-7 days')->format('Y-m-d'))) ?>">‹</a>
        <strong><?= e($start->format('j').' '.$months[(int)$start->format('n')].' – '.$end->format('j').' '.$months[(int)$end->format('n')].' '.$end->format('Y')) ?></strong>
        <a aria-label="Sonraki hafta" href="<?= e(url('/haftalik?hafta='.$start->modify('+7 days')->format('Y-m-d'))) ?>">›</a>
    </nav>
    <?php if (!$isCurrentWeek): ?><a href="<?= e(url('/haftalik')) ?>">Bu haftaya dön</a><?php endif; ?>
</div>
<div class="weekly-overview">
    <?php $period = $activity; require __DIR__.'/../plan/learning-summary.php'; ?>
    <?php require __DIR__.'/../plan/week.php'; ?>
</div>
    <?php if ($totals['plans'] || $totals['actual']): ?>
        <p>
            <?php if ($totals['plans']): ?>
                <?= (int) $totals['completed'] ?> / <?= (int) $totals['plans'] ?> plan tamamlandı · Hedef <?= e(Duration::formatMinutes((int) $totals['target'])) ?>
            <?php endif; ?>
            <?php if ($totals['actual']): ?>
                <?= $totals['plans'] ? ' · ' : '' ?>Kaydettiğin süre <?= e(Duration::formatMinutes((int) $totals['actual'])) ?>
            <?php endif; ?>
        </p>
    <?php endif; ?>
    <?php if ($capacity): ?>
        <p>Haftalık çalışma süren <?= e(Duration::formatMinutes($capacity)) ?>.
            <?php $balance = $capacity - (int) $totals['target']; ?>
            <?= $balance === 0 ? 'Tamamını planladın.' : e(Duration::formatMinutes(abs($balance))) . ($balance > 0 ? ' daha planlayabilirsin.' : ' fazladan planladın.') ?>
            <a href="<?= e(url('/tercihler')) ?>">Süreyi değiştir</a>
        </p>
    <?php endif; ?>
<?php if ($isCurrentWeek): ?>
    <section class="week-goals">
        <div class="line"><h2>Ders hedeflerim</h2><a href="<?= e(url('/hedefler')) ?>"><?= $targets ? 'Hedefleri düzenle' : 'Hedef belirle' ?></a></div>
        <?php $counts = array_column($subjects, 'questions', 'subject_id'); ?>
        <?php foreach ($targets as $id=>$goal):
            $count = (int) ($counts[$id] ?? 0);
            $limit = (int) $goal['weekly_questions'];
        ?>
            <div class="goal-result">
                <strong><?= e($goal['exam_type'].' · '.$goal['name']) ?></strong>
                <?php if ($limit): ?>
                    <span><?= $count ?> / <?= $limit ?> soru · <?= $count >= $limit ? 'Hedefe ulaştın' : ($limit - $count).' kaldı' ?></span>
                    <progress aria-label="<?= e($goal['name']) ?> haftalık soru hedefi" value="<?= min($count,$limit) ?>" max="<?= $limit ?>"></progress>
                <?php endif; ?>
                <?php if ($goal['target_net'] !== null): ?><span>Hedef net <?= e(str_replace('.', ',', (string) $goal['target_net'])) ?></span><?php endif; ?>
            </div>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
<?php if ($exams): ?>
    <section class="exam-list"><div class="line"><h2>Haftanın denemeleri (<?= count($exams) ?>)</h2><a href="<?= e(url('/denemeler')) ?>">Tüm denemeler</a></div>
        <?php require __DIR__.'/../exams/rows.php'; ?>
    </section>
<?php endif; ?>
<?php if (!$subjects && !$exams): ?>
    <?php $suggestedDay = $start <= new DateTimeImmutable('today') && $end >= new DateTimeImmutable('today') ? date('Y-m-d') : $start->format('Y-m-d'); ?>
    <div class="empty-state"><p>Bu hafta için kayıt yok.</p>
        <a class="button" href="<?= e(url('/bugun?tarih='.$suggestedDay)) ?>">Günü aç</a>
    </div>
<?php elseif ($subjects): ?>
    <h2>Derslere göre çalışmalar</h2>
    <div class="table-wrap"><table class="subject-summary">
        <thead><tr><th>Ders</th><th>Soru</th><th>Video</th><th>Konu çalışması</th><th>Süre</th></tr></thead>
        <tbody>
            <?php foreach ($subjects as $subject): ?>
                <tr><td><?= e($subject['name'] . ' (' . $subject['exam_type'] . ')') ?></td><td><?= (int) $subject['questions'] ?></td>
                    <td><?= (int) $subject['videos'] ?></td><td><?= (int) $subject['lessons'] ?></td>
                    <td><?= $subject['actual'] ? e(Duration::formatMinutes((int) $subject['actual'])) : '—' ?></td></tr>
            <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php if ($completed): ?>
    <details class="completed-list"><summary>Tamamlanan çalışmalar (<?= count($completed) ?>)</summary>
    <ul>
        <?php foreach ($completed as $item): ?>
            <li><?= e($item['subject'] . ' (' . $item['exam_type'] . ')') ?> — <?= e($item['topic']) ?></li>
        <?php endforeach; ?>
    </ul>
    </details>
    <?php endif; ?>
<details class="weekly-plans"><summary>Haftanın planları</summary>

    <?php if (!$plans): ?>
        <p>Bu hafta için plan yok.</p>
    <?php else: ?>
        <?php
        $days = [1 => 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi', 'Pazar'];
        $labels = ['planned' => 'Planlandı', 'in_progress' => 'Devam ediyor', 'completed' => 'Tamamlandı'];
        $currentDate = null;
        ?>
        <div class="table-wrap"><table class="weekly-plans-table">
            <thead><tr><th>Ders</th><th>Konu</th><th>Hedef süre</th><th>Durum</th><th>Gerçekleşen süre</th></tr></thead><tbody>
        <?php foreach ($plans as $plan): ?>
            <?php if ($currentDate !== $plan['plan_date']): ?>
                <?php $currentDate = $plan['plan_date']; $day = new DateTimeImmutable($currentDate); ?>
                <tr class="weekly-day"><th colspan="5" scope="rowgroup"><a href="<?= e(url('/bugun?tarih='.$currentDate)) ?>"><?= e($days[(int) $day->format('N')] . ' ' . $day->format('d.m.Y')) ?></a></th></tr>
            <?php endif; ?>
            <tr class="weekly-plan">
                <td class="weekly-subject"><?= e($plan['subject_name'] . ' (' . $plan['exam_type'] . ')') ?></td>
                <td class="weekly-topic"><?= e($plan['topic_name']) ?></td>
                <td class="weekly-target"><?= e(Duration::formatMinutes((int) $plan['target_minutes'])) ?></td>
                <td class="weekly-status"><span class="badge badge-<?= e($plan['status']) ?>"><?= e($labels[$plan['status']]) ?></span></td>
                <td class="weekly-actual"><?= e($plan['actual_minutes'] !== null ? Duration::formatMinutes((int) $plan['actual_minutes']) : '—') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</details>
<?php endif; ?>
