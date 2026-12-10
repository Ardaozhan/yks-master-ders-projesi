<?php
declare(strict_types=1);
use App\Core\Duration;
$months = [1 => 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos',
    'Eylül', 'Ekim', 'Kasım', 'Aralık'];
?>
<h1>Haftalık Özet</h1>
<p><?= e($start->format('j') . ' ' . $months[(int) $start->format('n')]) ?> -
    <?= e($end->format('j') . ' ' . $months[(int) $end->format('n')] . ' ' . $end->format('Y')) ?></p>
<nav aria-label="Hafta seçimi">
    <a href="<?= e(url('/haftalik?hafta=' . $start->modify('-7 days')->format('Y-m-d'))) ?>">Önceki hafta</a>
    <a href="<?= e(url('/haftalik?hafta=' . $start->modify('+7 days')->format('Y-m-d'))) ?>">Sonraki hafta</a>
    <a href="<?= e(url('/bugun')) ?>">Günlük plan</a>
</nav>
<?php if (!(int) $totals['plans']): ?>
    <div class="empty-state"><p>Bu hafta için kayıt yok.</p><a class="button" href="<?= e(url('/bugun')) ?>">Plan ekle</a></div>
<?php else: ?>
    <p>Plan: <?= e($totals['plans']) ?> · Tamamlanan: <?= e($totals['completed']) ?></p>
    <p>Hedef: <?= e(Duration::formatMinutes((int) $totals['target'])) ?> ·
        Gerçekleşen: <?= e(Duration::formatMinutes((int) $totals['actual'])) ?></p>
    <?php $maxActual = max(1, ...array_map(fn ($subject) => (int) $subject['actual'], $subjects)); ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Ders</th><th>Plan</th><th>Tamamlanan</th><th>Gerçekleşen</th></tr></thead>
        <tbody>
            <?php foreach ($subjects as $subject): ?>
                <tr><td><?= e($subject['name'] . ' (' . $subject['exam_type'] . ')') ?></td><td><?= e($subject['plans']) ?></td>
                    <td><?= e($subject['completed']) ?></td>
                    <td class="subject-bar"><span class="bar-track" role="img" aria-label="<?= e($subject['name'] . ' (' . $subject['exam_type'] . '): ' . Duration::formatMinutes((int) $subject['actual'])) ?>"><span class="bar-fill" style="width: <?= e((int) $subject['actual'] / $maxActual * 100) ?>%"></span></span>
                        <?= e(Duration::formatMinutes((int) $subject['actual'])) ?></td></tr>
            <?php endforeach; ?>
        </tbody>
    </table></div>
    <h2>Tamamlanan çalışmalar</h2>
    <ul>
        <?php foreach ($completed as $item): ?>
            <li><?= e($item['subject'] . ' (' . $item['exam_type'] . ')') ?> — <?= e($item['topic']) ?></li>
        <?php endforeach; ?>
    </ul>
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
        <?php foreach ($plans as $plan): ?>
            <?php if ($currentDate !== $plan['plan_date']): ?>
                <?php if ($currentDate !== null): ?></tbody></table></div><?php endif; ?>
                <?php $currentDate = $plan['plan_date']; $day = new DateTimeImmutable($currentDate); ?>
                <h3><?= e($days[(int) $day->format('N')] . ' ' . $day->format('d.m.Y')) ?></h3>
                <div class="table-wrap"><table class="weekly-plans-table">
                    <thead><tr><th>Ders</th><th>Konu</th><th>Hedef süre</th><th>Durum</th><th>Gerçekleşen süre</th></tr></thead>
                    <tbody>
            <?php endif; ?>
            <tr>
                <td><?= e($plan['subject_name'] . ' (' . $plan['exam_type'] . ')') ?></td>
                <td><?= e($plan['topic_name']) ?></td>
                <td><?= e(Duration::formatMinutes((int) $plan['target_minutes'])) ?></td>
                <td><span class="badge badge-<?= e($plan['status']) ?>"><?= e($labels[$plan['status']]) ?></span></td>
                <td><?= e($plan['actual_minutes'] !== null ? Duration::formatMinutes((int) $plan['actual_minutes']) : '—') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</section>
