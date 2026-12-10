<?php
declare(strict_types=1);
use App\Core\{Csrf, Duration};
$labels = ['planned' => 'Planlandı', 'in_progress' => 'Devam ediyor', 'completed' => 'Tamamlandı'];
?>
<div class="page-heading"><div><h1>Bugün</h1><p><?= e($day->format('d.m.Y')) ?></p></div>
    <a class="button" href="<?= e(url('/plan/yeni?tarih=' . $date)) ?>">Yeni plan ekle</a></div>
<div class="date-row">
    <form action="<?= e(url('/bugun')) ?>" method="get" class="toolbar">
        <div class="field">
        <label for="date">Tarih</label>
        <input id="date" type="date" name="tarih" value="<?= e($date) ?>" required>
        </div>
        <button type="submit">Göster</button>
    </form>
    <nav class="segments" aria-label="Gün seçimi">
    <a href="<?= e(url('/bugun?tarih=' . $day->modify('-1 day')->format('Y-m-d'))) ?>">Önceki gün</a>
    <a href="<?= e(url('/bugun?tarih=' . $day->modify('+1 day')->format('Y-m-d'))) ?>">Sonraki gün</a>
    </nav>
</div>
<section class="stats" data-daily-stats data-date="<?= e($date) ?>" aria-label="Günlük özet">
    <div><span>Plan</span><strong data-stat="plans"><?= e($totals['plans']) ?></strong></div>
    <div><span>Tamamlanan</span><strong data-stat="completed"><?= e($totals['completed']) ?></strong></div>
    <div><span>Toplam hedef</span><strong data-stat="target"><?= e(Duration::formatMinutes($totals['target'])) ?></strong></div>
    <div><span>Toplam gerçekleşen</span><strong data-stat="actual"><?= e(Duration::formatMinutes($totals['actual'])) ?></strong></div>
</section>
<?php if (!$plans): ?>
    <div class="empty-state"><p>Bu gün için plan yok.</p><a class="button" href="<?= e(url('/plan/yeni?tarih=' . $date)) ?>">İlk planını ekle</a></div>
<?php endif; ?>
<div class="card-grid">
<?php foreach ($plans as $plan): ?>
    <?php $current = (int) ($old['id'] ?? 0) === (int) $plan['id']; ?>
    <article class="card" data-plan-id="<?= e($plan['id']) ?>">
        <div class="plan-heading"><h2><?= e($plan['subject_name']) ?> — <?= e($plan['topic_name']) ?></h2>
        <span data-badge class="badge badge-<?= e($plan['status']) ?>"><?= e($labels[$plan['status']]) ?></span></div>
        <p class="meta"><?= e($plan['exam_type']) ?> · Hedef: <?= e(Duration::formatMinutes((int) $plan['target_minutes'])) ?> ·
            Gerçekleşen: <span data-actual><?= $plan['actual_minutes'] !== null
                ? e(Duration::formatMinutes((int) $plan['actual_minutes'])) : '—' ?></span></p>
        <p data-message aria-live="polite"></p>
        <?php if ($plan['note']): ?>
            <p>Plan notu: <?= e($plan['note']) ?></p>
        <?php endif; ?>
        <div class="actions">
        <a class="button secondary" href="<?= e(url('/plan/duzenle?id=' . $plan['id'])) ?>">Düzenle</a>
        <form method="post" action="<?= e(url('/plan/sil')) ?>" data-delete-plan
            data-confirm="<?= e($plan['topic_name'] . ' planı silinsin mi?') ?>">
            <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
            <input type="hidden" name="id" value="<?= e($plan['id']) ?>">
            <button class="danger" type="submit">Sil</button>
        </form>
        </div>
        <details <?= $current ? 'open' : '' ?>>
        <summary>Durumu güncelle</summary>
        <form method="post" action="<?= e(url('/plan/durum')) ?>" data-status-form>
            <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
            <input type="hidden" name="id" value="<?= e($plan['id']) ?>">
            <label for="status-<?= e($plan['id']) ?>">Durum</label>
            <select id="status-<?= e($plan['id']) ?>" name="status" aria-describedby="status-error-<?= e($plan['id']) ?>" <?= $current && isset($errors['status']) ? 'aria-invalid="true"' : '' ?>>
                <?php foreach ($labels as $value => $label): ?>
                    <option value="<?= e($value) ?>"
                        <?= ($current ? $old['status'] : $plan['status']) === $value ? 'selected' : '' ?>>
                        <?= e($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <span class="error" id="status-error-<?= e($plan['id']) ?>"><?= e($current ? ($errors['status'] ?? '') : '') ?></span>
            <label for="actual-<?= e($plan['id']) ?>">Gerçekleşen süre (dakika)</label>
            <input id="actual-<?= e($plan['id']) ?>" name="actual_minutes" type="number" min="1" max="600"
                value="<?= e($current ? $old['actual_minutes'] : ($plan['actual_minutes'] ?: '')) ?>" aria-describedby="actual-error-<?= e($plan['id']) ?>" <?= $current && isset($errors['actual_minutes']) ? 'aria-invalid="true"' : '' ?>>
            <span class="error" id="actual-error-<?= e($plan['id']) ?>"><?= e($current ? ($errors['actual_minutes'] ?? '') : '') ?></span>
            <label for="note-<?= e($plan['id']) ?>">Çalışma notu</label>
            <textarea id="note-<?= e($plan['id']) ?>" name="note" maxlength="255" aria-describedby="note-error-<?= e($plan['id']) ?>" <?= $current && isset($errors['note']) ? 'aria-invalid="true"' : '' ?>><?= e(
                $current ? $old['note'] : ($plan['record_note'] ?? '')
            ) ?></textarea>
            <span class="error" id="note-error-<?= e($plan['id']) ?>"><?= e($current ? ($errors['note'] ?? '') : '') ?></span>
            <button type="submit">Durumu kaydet</button>
        </form>
        </details>
    </article>
<?php endforeach; ?>
</div>
