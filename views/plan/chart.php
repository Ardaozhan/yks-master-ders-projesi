<?php
declare(strict_types=1);
$maximum = max([1, ...array_column($activity,'questions')]);
$weekCount = (int)array_sum(array_column($activity,'questions'));
$range = $start->format('j').($start->format('m') === $end->format('m') ? '' : ' '.$months[(int)$start->format('n')])
    .' – '.$end->format('j').' '.$months[(int)$end->format('n')];
$weekLink = url('/haftalik?hafta='.$date);
?>
<section id="week">
    <div class="heading">
        <h2><a href="<?= e($weekLink) ?>"><?= $day->format('oW') === date('oW') ? 'Bu hafta' : 'Haftam' ?></a></h2>
        <span id="range"><?= e($range) ?></span>
    </div>
    <p class="count"><b><?= number_format($weekCount,0,',','.') ?></b> soru</p>
    <div id="chart" role="group" aria-label="Günlere göre soru sayısı">
        <?php foreach (['Pzt','Sal','Çar','Per','Cum','Cmt','Paz'] as $offset=>$short):
            $stamp = $start->modify("+$offset days");
            if ((int)$stamp->format('Y') < 1000 || (int)$stamp->format('Y') > 9999): ?>
                <span></span>
            <?php continue; endif;
            $key = $stamp->format('Y-m-d');
            $count = (int)($activity[$key]['questions'] ?? 0);
            $examCount = (int)($activity[$key]['exams'] ?? 0);
            $label = $stamp->format('d.m.Y').", $count soru, $examCount deneme";
            ?>
            <a href="<?= e(url('/bugun?tarih='.$key)) ?>" aria-label="<?= e($label) ?>" title="<?= e($label) ?>"
                <?= $date === $key ? 'aria-current="date"' : '' ?>>
                <?php if ($count || $key <= date('Y-m-d')): ?><span><?= $count ?></span><?php endif; ?>
                <span class="bar" style="height:<?= $count ? max(1,round(65*$count/$maximum,2)) : 0 ?>%"></span>
                <time datetime="<?= e($key) ?>" class="day"><?= $short ?></time>
            </a>
        <?php endforeach; ?>
    </div>
    <p id="week-detail">Günlük kayıtlarını görmek için bir gün seç.</p>
    <?php foreach ($activity as $examDate=>$metrics):
        if (empty($metrics['exams'])) continue; ?>
        <p><a href="<?= e(url('/bugun?tarih='.$examDate)) ?>"><?= e($weekdays[(int)date('N',strtotime($examDate))]) ?> · <small><?= (int)$metrics['exams'] ?> deneme</small></a></p>
    <?php endforeach; ?>
    <a class="more" href="<?= e($weekLink) ?>">Haftalık özet →</a>
    <a class="more" href="<?= e(url('/gelisim')) ?>">Gelişimim →</a>
    <?php if ($due): ?>
        <p><a href="<?= e(url('/yanlislar?durum=due')) ?>">Tekrar zamanı gelen <?= (int)$due ?> soru →</a></p>
    <?php endif; ?>
    <?php if ($isToday):
        $goalLine = array_filter([$goal['exam_year'] ?? '', $goal['university'] ?? '', $goal['department'] ?? '',
            isset($goal['target_rank']) ? 'İlk '.number_format((int)$goal['target_rank'],0,',','.') : '']);
        if ($goalLine): ?>
            <p><a href="<?= e(url('/hedefler')) ?>"><?= e(implode(' · ', $goalLine)) ?></a></p>
        <?php endif; ?>
    <?php endif; ?>
</section>
