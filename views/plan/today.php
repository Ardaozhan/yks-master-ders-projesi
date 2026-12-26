<?php
declare(strict_types=1);
use App\Core\Csrf;

$months = [1=>'Ocak','Şubat','Mart','Nisan','Mayıs','Haziran','Temmuz','Ağustos','Eylül','Ekim','Kasım','Aralık'];
$weekdays = [1=>'Pazartesi','Salı','Çarşamba','Perşembe','Cuma','Cumartesi','Pazar'];
$isToday = $date === date('Y-m-d');
$next = $day->modify('+1 day')->format('Y-m-d');
$token = Csrf::token();
$pending = array_filter($plans, fn ($p) => $p['status'] !== 'completed');
$priority = fn ($p) => [$p['status'] === 'in_progress' ? 0 : 1, in_array($p['subject_id'], $prefs['subjects'] ?? []) ? 0 : 1, $p['id']];
usort($pending, fn ($a,$b) => $priority($a) <=> $priority($b));
$focus = $pending[0] ?? null;
foreach ($pending as $p) {
    if ((int) $p['id'] === filter_var($_GET['plan'] ?? '', FILTER_VALIDATE_INT)) {
        $focus = $p;
    }
}
$left = $focus ? max(0, $focus['target_minutes'] - (int) $focus['actual_minutes']) : 0;
$when = $day->format('j') . ' ' . $months[(int) $day->format('n')] . ' ' . $weekdays[(int) $day->format('N')];
$capacity = in_array((int) $day->format('N'), $prefs['days'] ?? []) ? $prefs['minutes'] : null;
$future = $date > date('Y-m-d');
$firstName = preg_split('/\s+/u', trim(App\Core\Auth::user()['full_name']))[0];
$addPlan = url('/plan/yeni?tarih=' . $date);
$target = (int) $totals['target'];
$actual = (int) $totals['actual'];
$remaining = max(0, $target - $actual);
$period = [$activity[$date] ?? []];
require __DIR__.'/period.php';
?>
<?php if ($errors): ?><div role="alert" class="error"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>
<div class="notebook">
    <?php require __DIR__.'/daily-header.php'; ?>
    <div class="workspace sections">
        <?php require __DIR__.'/day-records.php'; ?>
        <?php require __DIR__.'/chart.php'; ?>
    </div>
</div>
<div class="agenda journal">
    <details class="schedule" <?= $future || isset($_GET['plan']) || $errors ? 'open' : '' ?>>
        <summary>Günlük plan ve süre<?= $target ? ' · Hedef ' . $target . ' dk' : '' ?></summary>
    <section class="study-cover" aria-labelledby="focus-title">
        <div class="study-copy">
            <?php if ($focus): ?>
                <p><?= e(trim($focus['exam_type'] . ' ' . $focus['subject_name'])) ?> · <?= (int) $focus['target_minutes'] ?> dk</p>
                <h2 id="focus-title"><?= e($focus['topic_name']) ?></h2>
                <strong><?= $left ? $left . ' dk kaldı' : 'Hedefe ulaştın' ?></strong>
            <?php else: ?>
                <p>Merhaba, <?= e($firstName) ?></p>
                <h2 id="focus-title"><?= $plans ? 'Günün planı bitti.' : 'Nereden başlayalım?' ?></h2>
                <strong><?= $plans ? ($actual ? $actual . ' dk çalıştın' : 'Tebrikler!') : ($capacity ? 'Ayırdığın süre ' . (int) $capacity . ' dk' : 'İlk hedefini seç.') ?></strong>
            <?php endif; ?>
        </div>
        <div class="study-controls">
            <?php if ($focus && !$future): ?>
                <?php if ($focus['status'] === 'planned'): ?>
                    <form method="post" action="<?= e(url('/plan/durum')) ?>">
                        <input type="hidden" name="_csrf" value="<?= e($token) ?>">
                        <input type="hidden" name="id" value="<?= (int) $focus['id'] ?>">
                        <button class="start-study" name="status" value="in_progress">Başla <span aria-hidden="true">→</span></button>
                    </form>
                <?php endif; ?>
                <?php require __DIR__ . '/quick-session.php'; ?>
                <?php if (!$left && $focus['actual_minutes']): ?>
                    <form method="post" action="<?= e(url('/plan/durum')) ?>">
                        <input type="hidden" name="_csrf" value="<?= e($token) ?>">
                        <input type="hidden" name="id" value="<?= (int) $focus['id'] ?>">
                        <input type="hidden" name="actual_minutes" value="<?= (int) $focus['actual_minutes'] ?>">
                        <button name="status" value="completed">Tamamla</button>
                    </form>
                <?php endif; ?>
            <?php elseif ($focus): ?>
                <a class="start-study" href="<?= e(url('/plan/duzenle?id=' . $focus['id'])) ?>">Planı düzenle</a>
            <?php else: ?>
                <a class="start-study" href="<?= e($addPlan) ?>">Plan ekle <span aria-hidden="true">→</span></a>
                <?php if (!$future): ?><a href="<?= e(url('/calisma?date='.$date)) ?>">Çalışma kaydet</a><?php endif; ?>
            <?php endif; ?>
            <?php if ($focus && $left > 0 && $date < '9999-12-31'): ?>
            <form method="post" action="<?= e(url('/plan/tasi')) ?>">
                <input type="hidden" name="_csrf" value="<?= e($token) ?>">
                <input type="hidden" name="request_key" value="<?= bin2hex(random_bytes(16)) ?>">
                <input type="hidden" name="id" value="<?= (int) $focus['id'] ?>">
                <input type="hidden" name="from" value="<?= e($date) ?>">
                <input type="hidden" name="to" value="<?= e($next) ?>">
                <button class="carry">Kalan <?= $left ?> dk’yı <?= $isToday ? 'yarına' : 'ertesi güne' ?> taşı</button>
            </form>
            <?php endif; ?>
            <?php if (!empty($focus['note'])): ?><p class="focus-note"><?= e($focus['note']) ?></p><?php endif; ?>
        </div>
    </section>
    <div class="day-body">
        <section class="daily-report">
            <div class="line"><h2>Günün özeti</h2><a href="<?= e(url('/haftalik?hafta='.$date)) ?>">Haftayı gör</a></div>
            <p class="report-number"><?= $future ? $target . ' dk planladın' : ($actual ? $actual . ' dk çalıştın' : 'Süre kaydı yok') ?></p>
            <?php if ($target): ?>
                <progress aria-label="Günlük çalışma hedefi" value="<?= min($actual, $target) ?>" max="<?= $target ?>"></progress>
                <div class="line"><span>Hedef <?= $target ?> dk</span><b><?= $remaining ? $remaining . ' dk kaldı' : 'Hedefe ulaştın' ?></b></div>
            <?php else: ?>
                <p><?= $actual ? 'Plansız çalışmaların da süreye dahil.' : 'Plan eklediğinde günlük hedefini burada göreceksin.' ?></p>
            <?php endif; ?>
            <?php if ($capacity && $target > $capacity): ?>
                <p role="status">Planın ayırdığın <?= (int) $capacity ?> dakikayı <?= $target - $capacity ?> dakika aşıyor.</p>
            <?php endif; ?>
        </section>
        <section class="agenda-list">
            <div class="line"><h2>Günün planı</h2><?php if ($plans): ?><a href="<?= e($addPlan) ?>">+ Plan ekle</a><?php endif; ?></div>
            <?php if (!$plans): ?>
                <p>Hangi sınava çalışacaksın?</p>
                <nav class="plan-choices" aria-label="Hızlı plan oluştur">
                    <?php foreach (['TYT'=>'TYT','AYT'=>'AYT','free'=>'Serbest çalışma'] as $key=>$label): ?>
                        <a href="<?= e($addPlan.'&tur='.$key) ?>"><?= $label ?> <span aria-hidden="true">↗</span></a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>
            <?php foreach ($plans as $item):
                $selected = $item['id'] === ($focus['id'] ?? null);
                $status = ['completed'=>'Tamamlandı','in_progress'=>'Devam ediyor','planned'=>'Planlandı'][$item['status']];
                $edit = $item['status'] === 'completed' || $selected;
                $link = $edit ? '/plan/duzenle?id='.$item['id'] : '/bugun?tarih='.$date.'&plan='.$item['id'];
            ?>
                <a class="plan-line" href="<?= e(url($link)) ?>" <?= $selected ? 'aria-current="true"' : '' ?>>
                    <span><b><?= e($item['topic_name']) ?></b>
                    <small><?= e(trim($item['exam_type'].' '.$item['subject_name'])) ?> · <?= $status ?></small></span>
                    <strong><?= (int) $item['target_minutes'] ?> dk<small><?= $edit ? 'Düzenle' : 'Seç' ?></small></strong>
                </a>
            <?php endforeach; ?>
            <?php if ($focus && !$future): ?><a class="unplanned" href="<?= e(url('/calisma?date='.$date)) ?>">Plansız çalışma kaydet</a><?php endif; ?>
        </section>
    </div>
    <?php if (!$prefs): ?>
        <details class="intro-preferences"><summary>Çalışma tercihleri</summary>
        <form method="post" class="line intro" action="<?= e(url('/tercihler')) ?>">
            <input type="hidden" name="_csrf" value="<?= e($token) ?>">
            <a href="<?= e(url('/tercihler')) ?>">Hedef derslerini ve müsait günlerini seç</a>
            <button name="skip" value="1" class="secondary">Atla</button>
        </form></details>
    <?php endif; ?>
    <?php if ($plans): ?>
    <details class="manage"><summary>Planları yönet · <?= (int) $totals['completed'] ?>/<?= count($plans) ?> tamamlandı</summary>
        <?php foreach ($plans as $p): ?>
        <section class="plan-tools">
            <h3><?= e($p['topic_name']) ?> · <?= (int) $p['actual_minutes'] ?> / <?= (int) $p['target_minutes'] ?> dk</h3>
            <div class="actions">
                <a href="<?= e(url('/plan/duzenle?id='.$p['id'])) ?>">Düzenle</a>
                <?php if (!$future): ?><a href="<?= e(url('/calisma?plan='.$p['id'].'&date='.$date)) ?>">Süre ekle</a><?php endif; ?>
                <form method="post" action="<?= e(url('/plan/durum')) ?>">
                    <input type="hidden" name="_csrf" value="<?= e($token) ?>">
                    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                    <?php if ($p['actual_minutes'] && $p['status'] !== 'completed'): ?>
                        <input type="hidden" name="actual_minutes" value="<?= (int) $p['actual_minutes'] ?>">
                        <button name="status" value="completed">Tamamla</button>
                    <?php endif; ?>
                    <?php if ($p['status'] !== 'planned'): ?><button class="secondary" name="status" value="planned">Planlandıya dön</button><?php endif; ?>
                </form>
                <form method="post" action="<?= e(url('/plan/sil')) ?>" data-confirm="server">
                    <input type="hidden" name="_csrf" value="<?= e($token) ?>">
                    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                    <button class="danger">Sil</button>
                </form>
            </div>
        </section>
        <?php endforeach; ?>
    </details>
    <?php endif; ?>
    </details>
</div>
