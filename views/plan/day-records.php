<?php
declare(strict_types=1);
use App\Core\{ExamFormat, LearningEntry};
?>
<section id="log">
    <div class="heading">
        <h2><?= $isToday ? 'Bugünkü çalışmalarım' : 'Çalışmalarım' ?></h2>
        <?php if ($records || $exams): ?>
            <select id="filter" aria-label="Kayıt türüne göre filtrele" hidden>
                <option value="">Tümü</option>
                <?php foreach (LearningEntry::LABELS + ['exam'=>'Deneme','time'=>'Süre'] as $code=>$label): ?>
                    <option value="<?= e($code) ?>"><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
    </div>
    <?php if ($records || $exams): ?>
    <ul class="rows">
        <?php foreach ($records as $record):
            $kind = $record['entry_kind'];
            $href = ($kind === 'time' ? '/calisma?record=' : '/gunluk?id=').$record['id'];
            $heading = $kind === 'video' ? $record['video_title'] : $record['topic_name'];
            $subtitle = $record['topic_id'] ? $record['exam_type'].' '.$record['subject_name'] :
                ($kind === 'video' && $record['topic_name'] !== $heading ? $record['topic_name'] : '');
            $subtitle = $subtitle ?: ($record['library_name'] ?: $record['resource'] ?: $record['teacher']);
            $context = match ($kind) {
                'questions' => $record['question_count'].' soru',
                'time' => $record['actual_minutes'].' dk',
                default => LearningEntry::LABELS[$kind]
            };
        ?>
        <li data-record="<?= e($kind) ?>">
            <a class="row" href="<?= e(url($href)) ?>">
                <span><strong class="name"><?= e($heading) ?></strong><small><?= e($subtitle ?? '') ?></small></span>
                <span class="detail"><strong><?= e($context) ?></strong>
                    <?php if ($kind === 'questions' && $record['correct_answers'] !== null): ?>
                        <small><span class="long"><?= (int)$record['correct_answers'] ?> doğru · <?= (int)$record['wrong_answers'] ?> yanlış · <?= (int)$record['blank_answers'] ?> boş</span>
                        <span class="short"><?= (int)$record['correct_answers'] ?> D · <?= (int)$record['wrong_answers'] ?> Y · <?= (int)$record['blank_answers'] ?> B</span></small>
                    <?php endif; ?>
                </span>
                <span class="open" aria-hidden="true">→</span>
            </a>
            <?php if ($record['note'] !== null && $record['note'] !== ''): ?>
                <details class="record-note"><summary>Notum</summary><p><?= e($record['note']) ?></p></details>
            <?php endif; ?>
            <?php if ($kind === 'video' && $record['video_url']): ?>
                <a class="record-link" href="<?= e($record['video_url']) ?>" rel="noreferrer noopener" target="_blank">Videoyu aç ↗</a>
            <?php endif; ?>
        </li>
        <?php endforeach; ?>
        <?php foreach ($exams as $exam): ?>
        <li data-record="exam">
            <a class="row" href="<?= e(url('/denemeler/sonuc?id='.$exam['id'])) ?>">
                <span><strong class="name"><?= e($exam['name']) ?></strong><small><?= e($exam['format_label']) ?> · Deneme</small></span>
                <span class="detail"><strong><?= e(ExamFormat::net((int)$exam['quarters'])) ?> net</strong>
                    <?php if ($exam['missing']): ?><small><?= (int)$exam['missing'] ?> bölüm eksik</small><?php endif; ?>
                </span>
                <span class="open" aria-hidden="true">→</span>
            </a>
        </li>
        <?php endforeach; ?>
    </ul>
    <p id="none" role="status" hidden>Bu türde kayıt yok.</p>
    <?php else: ?>
        <p id="none"><?= $future ? 'Çalışmalarını bu tarih geldiğinde ekleyebilirsin.' : 'Henüz kayıt yok. Çözdüğün soruları, izlediğin videoyu veya çalıştığın konuyu ekle.' ?></p>
    <?php endif; ?>
    <a class="more" href="<?= e(url('/gecmis')) ?>">Tüm kayıtlarım →</a>
</section>
