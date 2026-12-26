<?php
declare(strict_types=1);
use App\Core\Csrf;
?>
<section class="auth-layout">
    <?php require __DIR__.'/panel.php'; ?>
    <div class="auth-form-column"><div class="auth-form-inner">
        <h1>Parolamı yenile</h1>
        <p>Profilindeki Hesap ve verilerim bölümünden önceden aldığın tek kullanımlık kodu gir. Açık bir oturumun ve mevcut parolan varsa oradan kod oluşturabilirsin.</p>
        <?php if ($error): ?><p class="error" role="alert" tabindex="-1" autofocus><?= e($error) ?></p><?php endif; ?>
        <form method="post" action="<?= e(url('/parola-yenile')) ?>" data-auth-form data-pending="Yenileniyor…">
            <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
            <label for="email">Öğrenci e-postası</label>
            <input type="email" name="email" id="email" autocomplete="username" value="<?= e($email) ?>" maxlength="254" required aria-describedby="email-error">
            <span id="email-error" class="error"></span>
            <label for="code">Kurtarma kodu</label>
            <input name="code" id="code" autocomplete="one-time-code" spellcheck="false" maxlength="48" required aria-describedby="code-error">
            <span id="code-error" class="error"></span>
            <label for="password">Yeni parola (en az 8 karakter)</label>
            <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" required aria-describedby="password-error">
            <span id="password-error" class="error"></span>
            <label for="repeat">Yeni parolayı tekrar yaz</label>
            <input type="password" id="repeat" name="repeat_password" autocomplete="new-password" minlength="8" required aria-describedby="repeat-error">
            <span id="repeat-error" class="error"></span>
            <button type="submit">Parolayı yenile</button>
        </form>
        <p><a href="<?= e(url('/giris')) ?>">Girişe dön</a></p>
    </div></div>
</section>
