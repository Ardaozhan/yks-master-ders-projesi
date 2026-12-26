<?php
declare(strict_types=1);
use App\Core\LearningEntry;
foreach ($records as $record):
    $kind = $record['entry_kind'];
    $isTime = $kind === 'time';
    $label = $isTime ? 'Süre' : LearningEntry::LABELS[$kind];
    $href = ($isTime ? '/calisma?record=' : '/gunluk?id=') . $record['id'];
    $heading = $kind === 'video' ? $record['video_title'] : $record['topic_name'];
    $context = $kind === 'questions' ? $record['question_count'].' soru' : $label;
    $caption = array_filter([
        date('d.m.Y', strtotime($record['studied_on'])),
        $record['topic_id'] ? $record['exam_type'].' '.$record['subject_name'] : '',
        $kind === 'video' && $record['topic_name'] !== $heading ? $record['topic_name'] : '',
        $record['teacher'],
        $record['library_name'] ? trim($record['library_name'].' '.$record['library_edition']) : '',
        $record['resource'],
        $record['actual_minutes'] !== null ? $record['actual_minutes'].' dk' : '',
    ], static fn ($v) => $v !== null && $v !== '');
?>
    <article class="log-row">
        <div>
            <small><?= e($label.' · '.implode(' · ', $caption)) ?></small>
            <h3><a href="<?= e(url($href)) ?>"><?= e($heading) ?></a></h3>
            <?php if ($kind === 'video' && $record['video_url']): ?>
                <p><a href="<?= e($record['video_url']) ?>" rel="noreferrer noopener" target="_blank">Videoyu aç</a></p>
            <?php elseif ($kind === 'questions'): ?>
                <p><strong><?= (int) $record['question_count'] ?> soru</strong>
                <?php if ($record['correct_answers'] !== null): ?>
                    · <?= (int) $record['correct_answers'] ?> doğru · <?= (int) $record['wrong_answers'] ?> yanlış · <?= (int) $record['blank_answers'] ?> boş
                <?php endif; ?></p>
                <?php if ($record['wrong_answers'] || $record['blank_answers']): ?>
                    <a href="<?= e(url('/yanlislar/yeni?konu='.(int)$record['topic_id'])) ?>">Yanlış defterine ekle</a>
                <?php endif; ?>
            <?php endif; ?>
            <?php if ($record['note'] !== null && $record['note'] !== ''): ?><p><?= e($record['note']) ?></p><?php endif; ?>
        </div>
        <a href="<?= e(url($href)) ?>" aria-label="<?= e('Düzenle · '.$heading.' · '.$context.' · '.$caption[0]) ?>">Düzenle</a>
    </article>
<?php endforeach; ?>
