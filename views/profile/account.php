<?php
declare(strict_types=1);
use App\Core\Csrf;
$token = Csrf::token();
?>
<section class="journal account-data">
    <div class="line page-heading"><h1>Hesap ve verilerim</h1><a href="<?= e(url('/profil')) ?>">Profile dön</a></div>
    <?php if ($error): ?><p class="error" role="alert" tabindex="-1" autofocus><?= e($error) ?></p><?php endif; ?>
    <?php if ($code): ?>
        <section class="saved-code">
            <h2>Kurtarma kodunu şimdi sakla</h2>
            <p>Bu kodu yalnızca bu sayfada bir kez görebilirsin. Parola yöneticine kaydet ve kimseyle paylaşma.</p>
            <code><?= e($code) ?></code>
            <p>Kod bir yıl geçerlidir. Yeni kod oluşturduğunda veya parolanı değiştirdiğinde geçersiz olur.</p>
            <a href="<?= e(url('/profil/hesap')) ?>">Kaydettim, kodu gizle</a>
        </section>
    <?php else: ?>
        <?php foreach (['issue'=>'Kurtarma kodu','export'=>'Verilerimi indir','delete'=>'Hesabımı sil'] as $key=>$name): ?>
            <details <?= ($error ? $action===$key : $key==='issue') ? 'open' : '' ?>>
                <summary><?= $name ?></summary>
                <?php if ($key==='issue'): ?>
                    <p>Parolanı unutursan giriş ekranında bu kodla yenileyebilirsin. Kodu önceden alıp güvenli bir yerde sakla. Yeni kod önceki kodun yerine geçer.</p>
                    <?php if ($expires): ?><p><?= $expires>=date('Y-m-d') ? 'Mevcut kodun son günü '.e(date('d.m.Y',strtotime($expires))) : 'Kodunun süresi dolmuş.' ?></p><?php endif; ?>
                <?php elseif ($key==='export'): ?>
                    <p>JSON dosyası profilini, çalışmalarını, hedeflerini, kaynaklarını, denemelerini, özel notlarını ve soru fotoğraflarını içerir. Yalnızca güvendiğin bir cihaza indir.</p>
                <?php else: ?>
                    <p>Hesabın, günlük kayıtların, denemelerin, özel fotoğrafların ve diğer tüm öğrenci verilerin uygulamadan kalıcı olarak silinecek. Bu işlem geri alınamaz. Önce istersen verilerini indir. Önceden alınmış yedekler bu işlemle değişmez.</p>
                <?php endif; ?>
                <form method="post" action="<?= e(url('/profil/hesap')) ?>" <?= $key==='export' ? 'data-download' : '' ?>>
                    <input type="hidden" name="_csrf" value="<?= e($token) ?>">
                    <input type="hidden" name="action" value="<?= $key ?>">
                    <label for="<?= $key ?>-password">Mevcut parolan</label>
                    <input type="password" id="<?= $key ?>-password" name="current_password" autocomplete="current-password" required>
                    <?php if ($key==='delete'): ?>
                        <label for="confirm">Onaylamak için HESABIMI SİL yaz</label>
                        <input id="confirm" name="confirm" autocomplete="off" required>
                    <?php endif; ?>
                    <button class="<?= $key==='delete' ? 'danger' : '' ?>"><?= ['issue'=>'Tek kullanımlık kod oluştur','export'=>'JSON dosyasını indir','delete'=>'Hesabımı kalıcı olarak sil'][$key] ?></button>
                </form>
            </details>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
