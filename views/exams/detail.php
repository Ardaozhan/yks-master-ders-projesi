<?php
declare(strict_types=1);
use App\Core\{Csrf, ExamFormat};
$id = (int)$exam['id'];
?>
<section class="journal exams">
    <div class="line page-heading">
        <a href="<?= e(url('/denemeler')) ?>">← Denemelerim</a>
        <a href="<?= e(url('/denemeler/duzenle?id='.$id)) ?>"><?= $exam['missing'] ? 'Eksik bölümleri gir' : 'Düzenle' ?></a>
    </div>
    <h1><?= e($exam['name']) ?></h1>
    <p><?= e(date('d.m.Y',strtotime($exam['taken_on']))) ?><?= $exam['publisher'] !== '' ? ' · '.e($exam['publisher']) : '' ?></p>
    <section class="exam-banner">
        <div>
            <h2><?= e($exam['format_label']) ?> · <?= (int)$exam['question_count'] ?> soru</h2>
            <p class="exam-value"><?= e(ExamFormat::net((int)$exam['quarters'])) ?> net</p>
            <?php if ($exam['missing']): ?>
                <p>Girilen bölümlerin toplamı. <?= (int)$exam['missing'] ?> bölüm eksik olduğu için grafiğe eklenmedi.</p>
            <?php elseif ($previous): ?>
                <p>Önceki denemeye göre <?= e(ExamFormat::net($exam['quarters'] - $previous['quarters'], true)) ?> net</p>
            <?php else: ?>
                <p>Bu tür ve soru sayısındaki ilk tam kaydın.</p>
            <?php endif; ?>
        </div>
        <?php if ($exam['missing']): ?>
            <a href="<?= e(url('/denemeler/duzenle?id='.$id)) ?>">Sonuçları tamamla →</a>
        <?php else: ?>
            <a href="<?= e(url('/denemeler?seri='.$seriesKey)) ?>">Net gelişimini gör →</a>
        <?php endif; ?>
    </section>
    <h2>Bölüm sonuçları</h2>
    <div class="table-wrap">
        <table class="exam-table">
            <thead><tr><th>Bölüm</th><th>Doğru</th><th>Yanlış</th><th>Boş</th><th>Net</th><?php if ($previous): ?><th>Fark</th><?php endif; ?></tr></thead>
            <tbody>
                <?php foreach ($exam['sections'] as $key=>$row): ?>
                <tr>
                    <th scope="row"><?= e($row['section_label']) ?></th>
                    <?php if ($row['correct_answers'] === null): ?>
                        <td colspan="<?= $previous ? 5 : 4 ?>">Sonuç girilmedi</td>
                    <?php else:
                        $net = ExamFormat::quarters((int)$row['correct_answers'], (int)$row['wrong_answers']);
                    ?>
                        <td><?= (int)$row['correct_answers'] ?></td><td><?= (int)$row['wrong_answers'] ?></td>
                        <td><?= (int)$row['blank_answers'] ?></td><td><b><?= e(ExamFormat::net($net)) ?></b></td>
                        <?php if ($previous):
                            $old = $previous['sections'][$key];
                            $diff = $net - ExamFormat::quarters((int)$old['correct_answers'], (int)$old['wrong_answers']);
                        ?><td><?= e(ExamFormat::net($diff, true)) ?></td><?php endif; ?>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($previous): ?>
        <p>Karşılaştırılan deneme <a href="<?= e(url('/denemeler/sonuc?id='.$previous['id'])) ?>"><?= e($previous['name']) ?> · <?= e(date('d.m.Y',strtotime($previous['taken_on']))) ?></a></p>
    <?php endif; ?>
    <?php if ($exam['note'] !== ''): ?><h2>Notum</h2><p class="exam-text"><?= e($exam['note']) ?></p><?php endif; ?>
    <section class="exam-mistakes" id="defter">
        <div class="line">
            <h2>Yanlış defterim</h2>
            <?php if ($linked): ?><a href="<?= e(url('/yanlislar?deneme='.$id)) ?>">Bu denemedeki sorular →</a><?php endif; ?>
        </div>
        <?php if ($linked): ?>
            <ul class="exam-reviews">
                <?php foreach (array_slice($linked, 0, 3) as $review): ?>
                    <li><a href="<?= e(url('/yanlislar/detay?id='.(int)$review['id'])) ?>">
                        <?= e($review['question']) ?> · <?= e($review['topic_label']) ?>
                        <?php if ($review['review_on']): ?>
                            · Tekrar <?= e(date('d.m.Y', strtotime($review['review_on']))) ?>
                        <?php elseif ($review['last_result'] === 'right'): ?>
                            · Doğru çözüldü
                        <?php endif; ?>
                    </a></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <?php foreach ($exam['sections'] as $row): ?>
            <a href="<?= e(url('/yanlislar/yeni?kaynak='.$id.':'.$row['section_code'])) ?>"><?= e($row['section_label']) ?> · Soru ekle</a>
        <?php endforeach; ?>
    </section>
    <p class="exam-note">YKS <?= (int)$exam['rules_year'] ?> düzeni · Net = doğru − yanlış ÷ 4. Bu değer sınav puanı veya sıralama tahmini değildir.</p>
    <details>
        <summary>Denemeyi sil</summary>
        <form action="<?= e(url('/denemeler/sil')) ?>" method="post">
            <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="revision" value="<?= (int)$exam['revision'] ?>">
            <p>Deneme, tüm bölüm sonuçları ve notun kalıcı olarak silinecek. Yanlış defterindeki sorular korunacak.</p>
            <button class="danger" name="confirm" value="yes">Silme işlemini onayla</button>
        </form>
    </details>
</section>
