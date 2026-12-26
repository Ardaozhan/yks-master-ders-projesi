<?php
declare(strict_types=1);
use App\Core\Mistake;

$examId = $exam['id'] ?? 0;
$link = static fn (int $p) => url('/yanlislar?'.http_build_query(array_filter(['sayfa'=>$p,'konu'=>$topic,'deneme'=>$examId,'neden'=>$reason,'durum'=>$filter])));
$add = $exam ? '/denemeler/sonuc?id='.$examId.'#defter' : '/yanlislar/yeni'.($topic ? '?konu='.$topic : '');
$today = date('Y-m-d');
?>
<section class="journal notebook">
    <div class="line page-heading"><h1>Yanlış defterim</h1><a class="button" href="<?= e(url($add)) ?>">Soru ekle</a></div>
    <?php if ($exam): ?>
        <p>Deneme · <a href="<?= e(url('/denemeler/sonuc?id='.$examId)) ?>"><?= e($exam['name']) ?></a> · <a href="<?= e(url('/yanlislar')) ?>">Tüm defteri aç</a></p>
    <?php endif; ?>
    <?php if (!$counts['total']): ?>
        <section class="book-intro">
            <h2><?= $topic && isset($topics[$topic]) ? e($topics[$topic]) : 'Hangi soru seni zorladı?' ?></h2>
            <p>Bir soru kaydet, nerede takıldığını yaz. Tekrar çözerken önceki notların kapalı kalır. Sonucunu girince iki çözümü karşılaştırabilirsin.</p>
            <a href="<?= e(url($add)) ?>">İlk soruyu ekle →</a>
            <a href="<?= e(url('/denemeler')) ?>">Denemeden seç →</a>
        </section>
    <?php else: ?>
        <nav class="book-totals" aria-label="Defterin tamamı">
            <?php foreach (['all'=>['Tüm sorular',$counts['total']],'due'=>['Tekrar zamanı',$counts['due']],'solved'=>['Son çözüm doğru',$counts['solved']]] as $code=>[$label,$number]): ?>
                <a href="<?= e(url('/yanlislar?durum='.$code)) ?>" <?= $filter===$code && !$reason && !$topic && !$exam ? 'aria-current="page"' : '' ?>><b><?= $number ?></b><?= $label ?></a>
            <?php endforeach; ?>
        </nav>
        <form class="book-filters" action="<?= e(url('/yanlislar')) ?>" method="get">
            <?php if ($exam): ?><input type="hidden" name="deneme" value="<?= (int)$examId ?>"><?php endif; ?>
            <label>Durum<select name="durum">
                <?php foreach (Mistake::FILTERS as $id=>$label): ?>
                    <option value="<?= $id ?>" <?= $filter===$id ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select></label>
            <label>Konu<select name="konu">
                <option value="">Tüm konular</option>
                <?php foreach ($topics as $id=>$label): ?>
                    <option value="<?= e($id) ?>" <?= $topic===$id ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select></label>
            <label>Hata nedeni<select name="neden">
                <option value="">Tüm nedenler</option>
                <?php foreach (Mistake::REASONS as $id=>$label): ?>
                    <option value="<?= $id ?>" <?= $id===$reason ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select></label>
            <button>Filtrele</button>
        </form>
        <?php if (!$items): ?>
            <p><?= $filter==='due' && !$counts['due'] ? 'Tekrar tarihi gelmiş soru yok.' : 'Bu seçimde henüz soru yok.' ?> <a href="<?= e(url('/yanlislar')) ?>">Filtreleri temizle</a></p>
        <?php endif; ?>
        <ol class="book-list">
            <?php foreach ($items as $row):
                $review = $row['review_on'];
                $when = !$review ? 'Tarih seçilmedi' : ($review===$today ? 'Bugün' : date('d.m.Y',strtotime($review)));
            ?>
                <li><a href="<?= e(url('/yanlislar/detay?id='.$row['id'])) ?>">
                    <span><small><?= e($row['topic_label']) ?></small>
                        <b><?= e($row['question']) ?></b>
                        <small><?= Mistake::REASONS[$row['reason']] ?><?= $row['has_image'] ? ' · Fotoğraflı' : '' ?><?= $row['source_label'] ? ' · '.e($row['source_label']) : '' ?></small>
                    </span>
                    <span><?= $row['last_result'] ? 'Son çözüm' : 'İlk sonuç' ?> · <?= Mistake::RESULTS[$row['last_result'] ?? $row['original_result']] ?>
                        <small><?= (int)$row['attempts'] ?> tekrar</small>
                    </span>
                    <span class="<?= $review && $review<=$today ? 'due' : '' ?>"><?= $review && $review<$today ? 'Gecikti · ' : '' ?><?= e($when) ?><small>Tekrar çöz →</small></span>
                </a></li>
            <?php endforeach; ?>
        </ol>
        <nav class="line" aria-label="Defter sayfaları">
            <?php if ($page>1): ?><a href="<?= e($link($page-1)) ?>">← Önceki</a><?php endif; ?>
            <?php if ($more): ?><a href="<?= e($link($page+1)) ?>">Sonraki →</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
