<?php
declare(strict_types=1);
use App\Core\{Auth, Csrf, Session};
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$entry = in_array($view, ['auth/login','auth/recover','auth/register','auth/logout','auth/institution','home'], true);
$school = in_array($view, ['institution/panel', 'institution/student'], true);
$student = !$entry && !$school && Auth::hasRole('student');
$base = rtrim($GLOBALS['config']['base_path'], '/');
$path = $base !== '' && str_starts_with($path, $base . '/') ? substr($path, strlen($base)) : $path;
?>
<!doctype html>
<html lang="tr">
    <head>
        <meta charset="utf-8">
        <meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= $title !== '' ? e($title) . ' · ' : '' ?>YKS MASTER</title>
        <link rel="stylesheet" href="<?= e(asset('/assets/css/app.css')) ?>">
        <?php if (!$entry): ?><link rel="stylesheet" href="<?= e(asset('/assets/css/journal.css')) ?>"><?php endif; ?>
        <?php if ($student): ?>
            <link rel="stylesheet" href="<?= e(asset('/assets/css/student.css')) ?>">
            <script type="module" src="<?= e(asset('/assets/js/student.js')) ?>"></script>
            <?php if ($view === 'growth/index'): ?>
                <link rel="stylesheet" href="<?= e(asset('/assets/css/growth.css')) ?>">
            <?php endif; ?>
            <?php if (str_starts_with($view,'mistakes/')): ?>
                <link rel="stylesheet" href="<?= e(asset('/assets/css/mistakes.css')) ?>">
                <?php if ($view === 'mistakes/form'): ?><script type="module" src="<?= e(asset('/assets/js/mistakes.js')) ?>"></script><?php endif; ?>
            <?php endif; ?>
            <?php if (str_starts_with($view,'exams/')): ?>
                <link rel="stylesheet" href="<?= e(asset('/assets/css/exams.css')) ?>">
                <?php if ($view === 'exams/form'): ?><script type="module" src="<?= e(asset('/assets/js/exams.js')) ?>"></script><?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>
        <?php if ($entry): ?><link rel="stylesheet" href="<?= e(asset('/assets/css/entry.css')) ?>"><?php endif; ?>
        <link rel="stylesheet" href="<?= e(asset('/assets/css/motion.css')) ?>">
        <?php if ($student): ?>
            <link rel="stylesheet" href="<?= e(asset('/assets/css/edition.css')) ?>">
            <?php if ($view === 'plan/today'): ?>
                <link rel="stylesheet" href="<?= e(asset('/assets/css/day.css')) ?>">
                <script type="module" src="<?= e(asset('/assets/js/day.js')) ?>"></script>
            <?php endif; ?>
        <?php endif; ?>
        <?php if (in_array($view, ['home', 'auth/login', 'auth/institution', 'plan/today'], true)): ?>
            <script type="module" src="<?= e(asset('/assets/js/character.js')) ?>"></script>
            <noscript><style>[data-mascot]{display:none}.entry .login-layout,.landing .cover{grid-template-columns:1fr}</style></noscript>
        <?php endif; ?>
        <?php if ($school): ?>
            <link rel="stylesheet" href="<?= e(asset('/assets/css/school.css')) ?>">
            <script type="module" src="<?= e(asset('/assets/js/school.js')) ?>"></script>
        <?php endif; ?>
        <?php if ($view === 'home'): ?>
            <link rel="stylesheet" href="<?= e(asset('/assets/css/landing.css')) ?>">
            <script type="module" src="<?= e(asset('/assets/js/landing.js')) ?>"></script>
        <?php endif; ?>
        <script defer src="<?= e(asset('/assets/js/app.js')) ?>"></script>
    </head>
    <body class="<?= $view === 'home' ? 'entry landing' : ($entry ? 'entry' : ($student ? 'student' : '')) ?>" data-base-path="<?= e($GLOBALS['config']['base_path']) ?>">
        <a class="skip-link" href="#main">İçeriğe atla</a>
        <?php if ($entry): ?>
        <div class="entry-bar">
            <a class="entry-brand wordmark" href="<?= e(url('/')) ?>">YKS MASTER</a>
            <?php if ($view === 'home'): ?>
                <nav class="explore" aria-label="Tanıtım">
                    <a href="#ornek">Örnek günlük</a>
                    <a href="#kesfet">Özellikler</a>
                    <a href="#okullar">Okullar için</a>
                </nav>
                <nav class="gate-links" aria-label="Hesap">
                    <a href="<?= e(url('/kurum')) ?>">Kurum girişi</a>
                    <a class="gate-primary" href="<?= e(url($accountPath ?? '/giris')) ?>"><?= $accountPath ? e($accountLabel) : 'Öğrenci girişi' ?></a>
                </nav>
            <?php elseif (in_array($view, ['auth/register','auth/login'], true)): ?>
                <a class="entry-switch" href="<?= e(url($view === 'auth/login' ? '/kayit' : '/giris')) ?>"><?= $view === 'auth/login' ? 'Hesap oluştur' : 'Giriş yap' ?></a>
            <?php endif; ?>
        </div>
        <?php elseif ($school): ?>
        <header class="school-header">
            <div class="container line">
                <a href="<?= e(url('/')) ?>">YKS MASTER<span aria-hidden="true"> /</span></a>
                <?php if ($path === '/kurum/ornek'): ?>
                    <a href="<?= e(url('/kurum')) ?>">Kurum girişi ↗</a>
                <?php else: ?>
                    <a href="<?= e(url('/kurum/panel')) ?>">Sınıflarım</a>
                    <form method="post" action="<?= e(url('/cikis')) ?>">
                        <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
                        <button>Çıkış yap</button>
                    </form>
                <?php endif; ?>
            </div>
        </header>
        <?php elseif ($student): ?>
            <?php require __DIR__.'/student-header.php'; ?>
        <?php else: ?>
        <header>
            <div class="container header">
                <a class="brand" href="<?= e(url('/')) ?>">YKS MASTER</a>
                <button type="button" class="menu-toggle" aria-expanded="true" aria-controls="main-menu" hidden>Menü</button>
                <nav id="main-menu" aria-label="Ana menü">
                    <?php if (Auth::user()): ?>
                        <?php $links = Auth::hasRole('advisor') ? ['/kurum/panel'=>'Sınıflarım'] : ['/yonetim' => 'Yönetim', '/katalog' => 'Katalog']; ?>
                        <?php foreach ($links as $href => $label): ?>
                            <a href="<?= e(url($href)) ?>" <?= $path === $href
                                || str_starts_with($path, $href . '/') ? 'aria-current="page"' : '' ?>>
                                <?= e($label) ?>
                            </a>
                        <?php endforeach; ?>
                        <form method="post" action="<?= e(url('/cikis')) ?>">
                            <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
                            <button type="submit">Çıkış</button>
                        </form>
                    <?php else: ?>
                        <a href="<?= e(url('/giris')) ?>" <?= $path === '/giris' ? 'aria-current="page"' : '' ?>>Giriş</a>
                        <a href="<?= e(url('/kayit')) ?>" <?= $path === '/kayit' ? 'aria-current="page"' : '' ?>>Kayıt</a>
                    <?php endif; ?>
                </nav>
            </div>
        </header>
        <?php endif; ?>
        <main id="main" tabindex="-1" class="<?= $entry ? 'entry-stage' : 'container' ?>">
            <?php if (!$entry && ($message = Session::pull('message'))): ?>
                <p class="notice" role="status"><?= e($message) ?></p>
            <?php endif; ?>
            <?= $content ?>
        </main>
    </body>
</html>
