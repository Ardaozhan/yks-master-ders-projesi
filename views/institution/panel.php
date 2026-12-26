<?php
declare(strict_types=1);
use App\Core\{Auth, Csrf};
$example = $example ?? false;
$token = $example ? '' : Csrf::token();
$base = $example ? '/kurum/ornek' : '/kurum/panel';
$detailPath = $example ? '/kurum/ornek' : '/kurum/ogrenci';
?>
<div class="journal school">
    <?php if ($example): ?><p class="notice">Örnek sınıf · Tüm veriler kurgusaldır. <a href="<?= e(url('/kurum')) ?>">Kurum girişine dön</a></p><?php endif; ?>
    <div class="line">
        <div>
            <p><?= $example ? 'Danışman görünümü' : e(Auth::user()['full_name']) ?><?= $class ? ' · '.e($classes[$class]['institution']) : '' ?></p>
            <h1>Sınıflarım</h1>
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
        <nav class="segments" aria-label="Sınıf seçimi">
            <?php foreach ($classes as $id=>$room): ?>
                <a href="<?= e(url($base.'?sinif='.$id.'&gun='.$days)) ?>" <?= $class===$id ? 'aria-current="page"' : '' ?>>
                    <?= e($room['name']) ?> · <?= (int)$room['students'] ?>
                </a>
            <?php endforeach; ?>
        </nav>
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
            <h2><?= $active ?> / <?= count($students) ?> öğrenci kayıt girdi</h2>
            <p><?= array_sum(array_column($students,'questions')) ?> soru · <?= array_sum(array_column($students,'videos')) ?> video · <?= array_sum(array_column($students,'lessons')) ?> konu çalışması · <?= array_sum(array_column($students,'exams')) ?> deneme</p>
            <div class="table-wrap" role="region" aria-label="Öğrenci listesi" tabindex="0">
                <table>
                    <thead><tr><th>Öğrenci</th><th>Son kayıt</th><th>Soru</th><th>Video</th><th>Konu çalışması</th><th>Deneme</th></tr></thead>
                    <tbody>
                    <?php foreach ($students as $row): $last = max($row['last_study'],$row['last_exam']); ?>
                        <tr><th scope="row"><a href="<?= e(url($detailPath.'?sinif='.$class.'&uye='.$row['id'].'&gun='.$days)) ?>"><?= e($row['full_name']) ?></a></th>
                            <td><?= $last ? e(date('d.m.Y',strtotime($last))) : 'Kayıt yok' ?></td>
                            <?php foreach (['questions','videos','lessons','exams'] as $column): ?><td><?= (int)$row[$column] ?></td><?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php require __DIR__.'/topics.php'; ?>
        <?php endif; ?>
    <?php endif; ?>
</div>
