<?php
declare(strict_types=1);
use App\Core\Csrf;
$connection = $membership ?? $preview;
?>
<section class="journal compact-form">
    <a href="<?= e(url('/profil')) ?>">Profilime dön</a>
    <h1>Kurum bağlantım</h1>
    <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <?php if ($connection): ?>
        <h2><?= e($connection['institution']) ?> · <?= e($connection['classroom']) ?></h2>
        <p>Danışmanın <strong><?= e($connection['advisor']) ?></strong></p>
        <?php if ($membership): ?>
            <p><?= e(date('d.m.Y H:i',strtotime($membership['joined_at']))) ?> tarihinde paylaşımı açtın.</p>
        <?php else: ?>
            <p>Henüz hiçbir bilgin paylaşılmadı. Okulunu, sınıfını ve danışmanını kontrol et.</p>
        <?php endif; ?>
    <?php else: ?>
        <p>Şu an bir sınıfa bağlı değilsin. Danışmanının verdiği kodla önce sınıf bilgilerini görebilirsin.</p>
    <?php endif; ?>
    <h2>Danışmanın neleri görebilir?</h2>
    <p>Adını ve sınıfa katıldıktan sonra kaydettiğin çalışmaların son 7 veya 30 günlük özetini görür.
        Buna son çalışma tarihi, çalıştığın gün sayısı, ders ve konu bazında soru, doğru, yanlış, boş, video ve konu çalışması sayıları,
        deneme tarihi, türü, soru sayısı ve tamamlanan denemelerin netleri dahildir.</p>
    <p>Katılmadan önceki kayıtların, özel başlıkların, e-postan, notların, video bağlantıların ve yanlış defterin gizli kalır.
        Bağlantıyı kestiğinde danışmanın erişimi sona erer. Kendi kayıtların silinmez.</p>
    <form method="post" action="<?= e(url('/profil/kurum')) ?>">
        <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
        <?php if ($membership): ?>
            <input type="hidden" name="id" value="<?= (int)$membership['id'] ?>">
            <label class="choice"><input type="checkbox" name="confirm" value="yes" required> Sınıftan ayrılmak istiyorum.</label>
            <button class="danger" name="action" value="leave">Paylaşımı sonlandır</button>
        <?php elseif ($preview): ?>
            <input type="hidden" name="nonce" value="<?= e($preview['nonce']) ?>">
            <label class="choice"><input type="checkbox" name="confirm" value="yes" required> Bu bilgilerin yukarıdaki danışmanla paylaşılmasını onaylıyorum.</label>
            <button name="action" value="join">Sınıfa katıl</button>
            <a href="<?= e(url('/profil/kurum')) ?>">Vazgeç</a>
        <?php else: ?>
            <label for="invite-code">Davet kodu</label>
            <input id="invite-code" name="code" maxlength="32" autocomplete="off" spellcheck="false" required>
            <button name="action" value="preview">Sınıfı kontrol et</button>
        <?php endif; ?>
    </form>
</section>
