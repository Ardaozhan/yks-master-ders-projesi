<?php
declare(strict_types=1);
$shortDays = ['Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt', 'Paz'];
$selectedDay = $date ?? date('Y-m-d');
?>
<?php $peak = max([1, ...array_column($activity,'questions')]); ?>
<nav class="week-strip" aria-label="Haftanın günleri">
    <?php foreach ($shortDays as $offset => $shortDay):
        $stamp = $start->modify("+$offset days");
        $key = $stamp->format('Y-m-d');
        if ((int) $stamp->format('Y') < 1000 || (int) $stamp->format('Y') > 9999) {
            echo '<span aria-hidden="true"></span>';
            continue;
        }
        $dayActual = (int) ($activity[$key]['actual'] ?? 0);
        $dayTarget = (int) ($activity[$key]['target'] ?? 0);
        $questionCount = (int) ($activity[$key]['questions'] ?? 0);
        $otherCount = (int) ($activity[$key]['videos'] ?? 0) + (int) ($activity[$key]['lessons'] ?? 0);
        $examCount = (int) ($activity[$key]['exams'] ?? 0);
        $current = $selectedDay === $key;
        $isCurrentDay = $key === date('Y-m-d');
        $description = $stamp->format('d.m.Y') . ($isCurrentDay ? ', bugün' : '')
            . ($dayActual ? ", $dayActual dakika çalışıldı" : '')
            . ", $dayTarget dakika planlandı, $questionCount soru, $otherCount video veya konu kaydı, $examCount deneme";
    ?>
        <a href="<?= e(url('/bugun?tarih='.$key)) ?>" aria-label="<?= e($description) ?>"
            <?= $current ? 'aria-current="date"' : '' ?> <?= $isCurrentDay ? 'class="is-today"' : '' ?>>
            <span class="week-volume" aria-hidden="true"><i style="height:<?= $questionCount ? max(1, round(100*$questionCount/$peak,2)) : 0 ?>%"></i></span>
            <span><?= $shortDay ?></span>
            <time datetime="<?= e($key) ?>"><?= $stamp->format('j') ?></time>
            <?php if ($questionCount || $otherCount || !$examCount): ?>
                <small><?= $questionCount ? $questionCount . ' soru' : ($otherCount ? $otherCount . ' kayıt' : ($dayActual ? $dayActual . ' dk' : ($dayTarget ? 'Plan var' : '—'))) ?></small>
            <?php endif; ?>
            <?php if ($examCount): ?><small><?= $examCount ?> deneme</small><?php endif; ?>
        </a>
    <?php endforeach; ?>
</nav>
