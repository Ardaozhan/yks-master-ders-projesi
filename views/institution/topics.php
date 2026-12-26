<?php declare(strict_types=1); ?>
<h2><?= isset($member) ? 'Ders ve konu özeti' : 'Sınıfın çalıştığı konular' ?></h2>
<?php if (!$topics): ?>
    <p>Bu dönemde soru, video veya konu kaydı yok.</p>
<?php else: ?>
    <p>Doğruluk yalnızca doğru ve yanlış sayıları bilinen, işaretlenmiş sorulardan hesaplanır.</p>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Konu dağılımı">
        <table>
            <thead><tr><th>Ders ve konu</th><?php if (!isset($member)): ?><th>Öğrenci</th><?php endif; ?><th>Soru</th><th>Doğru</th><th>Yanlış</th><th>Boş</th><th>Doğruluk</th><th>Video</th><th>Konu çalışması</th></tr></thead>
            <tbody>
                <?php foreach ($topics as $row):
                    $answered = (int)$row['correct'] + (int)$row['wrong'];
                    $known = $answered + (int)$row['blanks'];
                ?>
                    <tr><th scope="row"><?= e($row['subject']) ?><br><?= e($row['topic']) ?></th>
                        <?php if (!isset($member)): ?><td><?= (int)$row['students'] ?></td><?php endif; ?>
                        <td><?= (int)$row['questions'] ?></td>
                        <?php foreach (['correct','wrong','blanks'] as $key): ?><td><?= $known ? (int)$row[$key] : '—' ?></td><?php endforeach; ?>
                        <td><?= $answered ? '%'.round(100*$row['correct']/$answered).' ('.$answered.' işaretli)' : '—' ?></td>
                        <td><?= (int)$row['videos'] ?></td><td><?= (int)$row['lessons'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
