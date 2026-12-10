<?php
declare(strict_types=1);
use App\Core\Duration;
$months = [1 => 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos',
    'Eylül', 'Ekim', 'Kasım', 'Aralık'];
?>
<div class="page-heading"><div><h1>Haftalık Özet</h1>
<p><?= e($start->format('j') . ' ' . $months[(int) $start->format('n')]) ?> -
    <?= e($end->format('j') . ' ' . $months[(int) $end->format('n')] . ' ' . $end->format('Y')) ?></p></div></div>
<nav class="segments" aria-label="Hafta seçimi">
    <a href="<?= e(url('/haftalik?hafta=' . $start->modify('-7 days')->format('Y-m-d'))) ?>">Önceki hafta</a>
    <a href="<?= e(url('/haftalik?hafta=' . $start->modify('+7 days')->format('Y-m-d'))) ?>">Sonraki hafta</a>
    <a href="<?= e(url('/bugun')) ?>">Günlük plan</a>
</nav>
<?php if (!(int) $totals['plans']): ?>
    <div class="empty-state"><p>Bu hafta için kayıt yok.</p><a class="button" href="<?= e(url('/bugun')) ?>">Plan ekle</a></div>
<?php else: ?>
    <section class="stats" aria-label="Haftalık Özet">
        <div><span>Plan</span><strong><?= e($totals['plans']) ?></strong></div>
        <div><span>Tamamlanan</span><strong><?= e($totals['completed']) ?></strong></div>
        <div><span>Hedef</span><strong><?= e(Duration::formatMinutes((int) $totals['target'])) ?></strong></div>
        <div><span>Gerçekleşen</span><strong><?= e(Duration::formatMinutes((int) $totals['actual'])) ?></strong></div>
    </section>
    <?php $maxActual = max(1, ...array_map(fn ($subject) => (int) $subject['actual'], $subjects)); ?>
    <div class="table-wrap"><table class="subject-summary">
        <thead><tr><th>Ders</th><th>Plan</th><th>Tamamlanan</th><th>Gerçekleşen</th></tr></thead>
        <tbody>
            <?php foreach ($subjects as $subject): ?>
                <tr><td><?= e($subject['name'] . ' (' . $subject['exam_type'] . ')') ?></td><td><?= e($subject['plans']) ?></td>
                    <td><?= e($subject['completed']) ?></td>
                    <td class="subject-bar"><span class="subject-bar-content"><span class="bar-track" role="img" aria-label="<?= e($subject['name'] . ' (' . $subject['exam_type'] . '): ' . Duration::formatMinutes((int) $subject['actual'])) ?>"><span class="bar-fill" style="width: <?= e((int) $subject['actual'] / $maxActual * 100) ?>%"></span></span>
                        <span><?= e(Duration::formatMinutes((int) $subject['actual'])) ?></span></span></td></tr>
            <?php endforeach; ?>
        </tbody>
    </table></div>
    <details class="completed-list"><summary>Tamamlanan çalışmalar (<?= count($completed) ?>)</summary>
    <ul>
        <?php foreach ($completed as $item): ?>
            <li><?= e($item['subject'] . ' (' . $item['exam_type'] . ')') ?> — <?= e($item['topic']) ?></li>
        <?php endforeach; ?>
    </ul>
    </details>
<?php endif; ?>
<section aria-labelledby="weekly-plans-title">
    <h2 id="weekly-plans-title">Haftanın planları</h2>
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
                <tr class="weekly-day"><th colspan="5" scope="rowgroup"><?= e($days[(int) $day->format('N')] . ' ' . $day->format('d.m.Y')) ?></th></tr>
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
</section>
