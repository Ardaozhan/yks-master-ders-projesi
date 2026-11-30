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
                <tr><td><?= e($subject['name']) ?></td><td><?= e($subject['plans']) ?></td>
                    <td><?= e($subject['completed']) ?></td>
                    <td class="subject-bar"><span class="bar-track" role="img" aria-label="<?= e($subject['name'] . ': ' . Duration::formatMinutes((int) $subject['actual'])) ?>"><span class="bar-fill" style="width: <?= e((int) $subject['actual'] / $maxActual * 100) ?>%"></span></span>
                        <?= e(Duration::formatMinutes((int) $subject['actual'])) ?></td></tr>
            <?php endforeach; ?>
        </tbody>
    </table></div>
    <h2>Tamamlanan çalışmalar</h2>
    <ul>
        <?php foreach ($completed as $item): ?>
            <li><?= e($item['subject']) ?> — <?= e($item['topic']) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
