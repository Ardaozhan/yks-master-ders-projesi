<?php
declare(strict_types=1);
use App\Core\{Auth, Csrf};
$example = $example ?? false;
$token = $example ? '' : Csrf::token();
$base = $example ? '/kurum/ornek' : '/kurum/panel';
$detailPath = $example ? '/kurum/ornek' : '/kurum/ogrenci';
?>
<div class="journal school">
    <?php if ($example): ?><p class="example-caption">Örnek sınıf · Tüm veriler kurgusaldır.</p><?php endif; ?>
    <div class="line">
        <div>
            <p><?= $example ? 'Danışman görünümü' : e(Auth::user()['full_name']) ?><?= $class ? ' · '.e($classes[$class]['institution']) : '' ?></p>
            <h1><?= $class ? '<span>'.e($classes[$class]['name']).'</span> Sınıf raporu' : 'Sınıflarım' ?></h1>
        </div>
        <?php if (!$example): ?>
        <details <?= !$classes || $error ? 'open' : '' ?>>
            <summary>Yeni sınıf oluştur</summary>
            <form class="line" method="post" action="<?= e(url('/kurum/panel')) ?>">
                <input type="hidden" name="_csrf" value="<?= e($token) ?>">
                <input type="hidden" name="class_id" value="<?= $class ?>">
                <label>Sınıf adı <input name="name" maxlength="60" placeholder="Örneğin 12-B" required></label>
                <button name="action" value="create">Oluştur</button>
            </form>
        </details>
        <?php endif; ?>
    </div>
    <?php if (!empty($error)): ?><p role="alert" class="error"><?= e($error) ?></p><?php endif; ?>
    <?php if (!$class): ?>
        <h2>İlk sınıfınızı oluşturun</h2>
        <p>Her öğrenci için ayrı bir davet kodu oluşturabilirsiniz. Öğrenci bağlantıyı onayladığında adı sınıf listesine gelir.</p>
    <?php else: ?>
        <?php if (count($classes)>1): ?>
        <nav class="segments" aria-label="Sınıf seçimi">
            <?php foreach ($classes as $id=>$room): ?>
                <a href="<?= e(url($base.'?sinif='.$id.'&gun='.$days)) ?>" <?= $class===$id ? 'aria-current="page"' : '' ?>>
                    <?= e($room['name']) ?> · <?= (int)$room['students'] ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <?php endif; ?>
        <?php if (!$example): ?>
        <details class="manage" <?= !$students || $issued ? 'open' : '' ?>>
            <summary>Öğrenci davet et · <?= count($pending) ?> bekleyen davet</summary>
            <p>Her kod bir kez kullanılabilir ve 24 saat geçerlidir. Öğrenci kodu Profil → Kurum bağlantım bölümüne girer.</p>
            <?php if ($issued): ?>
                <p role="status">Davet #<?= (int)$issued['id'] ?> · Bu kod yalnızca şimdi görünür.</p>
                <output class="invite-code"><?= e($issued['code']) ?></output>
            <?php endif; ?>
            <form method="post" action="<?= e(url('/kurum/panel')) ?>">
                <input type="hidden" name="_csrf" value="<?= e($token) ?>">
                <input type="hidden" name="class_id" value="<?= $class ?>">
                <input type="hidden" name="days" value="<?= $days ?>">
                <button name="action" value="invite">Davet kodu oluştur</button>
            </form>
            <?php foreach ($pending as $invite): ?>
                <form class="line" method="post" action="<?= e(url('/kurum/panel')) ?>">
                    <input type="hidden" name="_csrf" value="<?= e($token) ?>">
                    <input type="hidden" name="class_id" value="<?= $class ?>">
                    <input type="hidden" name="days" value="<?= $days ?>">
                    <input type="hidden" name="id" value="<?= (int)$invite['id'] ?>">
                    <span>#<?= (int)$invite['id'] ?> · Son kullanım <?= e(date('d.m.Y H:i',strtotime($invite['expires_at']))) ?></span>
                    <button class="secondary" name="action" value="cancel" aria-label="Davet #<?= (int)$invite['id'] ?> iptal">Daveti iptal et</button>
                </form>
            <?php endforeach; ?>
        </details>
        <?php endif; ?>
        <?php if (!$students): ?>
            <p>Henüz sınıfa katılan öğrenci yok.</p>
        <?php else: ?>
            <?php require __DIR__.'/period.php'; ?>
            <?php $active = count(array_filter($students,fn($s)=>$s['last_study'] || $s['last_exam'])); ?>
            <div class="class-stats">
                <strong><?= $active ?> / <?= count($students) ?> öğrenci kayıt girdi</strong>
                <span><?= (int)array_sum(array_column($students,'questions')) ?> soru</span>
                <span><?= (int)array_sum(array_column($students,'videos')) ?> video</span>
                <span><?= (int)array_sum(array_column($students,'lessons')) ?> konu</span>
                <span><?= (int)array_sum(array_column($students,'exams')) ?> deneme</span>
            </div>
            <div class="school-columns">
                <section>
                    <div class="line">
                        <h2>Öğrenciler</h2>
                        <?php if (count($students)>$active): ?>
                            <button hidden type="button" id="missing-only" aria-pressed="false" aria-controls="roster">Kayıt girmeyenler (<?= count($students)-$active ?>)</button>
                        <?php endif; ?>
                    </div>
                    <div class="roster-row roster-head" aria-hidden="true">
                        <span>Ad soyad</span><span>Soru</span><span>Video</span><span>Konu</span><span>Deneme</span><span></span>
                    </div>
                    <ul id="roster">
                        <?php foreach ($students as $row): $last = max($row['last_study'],$row['last_exam']); ?>
                        <li <?= $last ? 'data-active' : '' ?>>
                            <a class="roster-row" href="<?= e(url($detailPath.'?sinif='.$class.'&uye='.$row['id'].'&gun='.$days)) ?>">
                                <span><?= e($row['full_name']) ?><small><?= $last ? 'Son kayıt · '.e(date('d.m.Y',strtotime($last))) : 'Kayıt yok' ?></small></span>
                                <?php foreach (['questions'=>'soru','videos'=>'video','lessons'=>'konu','exams'=>'deneme'] as $column=>$label): ?>
                                    <span><?= $last ? (int)$row[$column] : '—' ?><small><?= $label ?></small></span>
                                <?php endforeach; ?>
                                <span aria-hidden="true">→</span>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <p>Yalnızca katılım sonrası kayıtlar gösterilir. Kayıt olmaması öğrencinin çalışmadığı anlamına gelmez.</p>
                </section>
                <section><?php require __DIR__.'/topics.php'; ?></section>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
