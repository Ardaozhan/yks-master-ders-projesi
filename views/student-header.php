<?php
declare(strict_types=1);
use App\Core\{Auth, Csrf};
$primary = ['/bugun'=>'Günlüğüm', '/haftalik'=>'Haftam', '/denemeler'=>'Denemelerim', '/yanlislar'=>'Yanlış defterim'];
$secondary = ['/profil'=>'Profilim', '/gelisim'=>'Gelişimim', '/gecmis'=>'Geçmişim', '/ilerleme'=>'Konularım',
    '/kitaplik'=>'Kitaplığım', '/hedefler'=>'Hedeflerim', '/profil/kurum'=>'Kurum paylaşımı', '/profil/hesap'=>'Hesap ayarları'];
$section = '/'.explode('/',trim($path,'/'))[0];
$active = match ($section) {
    '/plan','/calisma','/gunluk' => '/bugun',
    '/gelisim' => '/haftalik',
    default => $section
};
?>
<header class="edition-head">
    <div class="container">
        <a class="edition-logo" href="<?= e(url('/bugun')) ?>">YKS MASTER<span aria-hidden="true">/</span></a>
        <nav aria-label="Ana menü">
            <?php foreach ($primary as $href=>$label): ?>
                <a href="<?= e(url($href)) ?>" <?= $active === $href ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <details class="edition-account">
            <summary><span><?= e(Auth::user()['full_name']) ?></span></summary>
            <div>
                <?php foreach ($secondary as $href=>$label): ?>
                    <a href="<?= e(url($href)) ?>" <?= $path === $href ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
                <?php endforeach; ?>
                <form method="post" action="<?= e(url('/cikis')) ?>">
                    <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
                    <button>Çıkış yap</button>
                </form>
            </div>
        </details>
    </div>
</header>
