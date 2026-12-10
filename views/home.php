<?php declare(strict_types=1); ?>
<section class="home">
    <div class="home-intro">
        <h1>YKS MASTER</h1>
        <p>Çalışmalarınızı düzenlemek için başlayın.</p>
        <p>Günlük planınızı hazırlayın, haftalık özetinizi ve konu ilerlemenizi takip edin.</p>
        <div class="home-actions">
            <a class="button" href="<?= e(url('/kayit')) ?>">Kayıt ol</a>
            <a class="button secondary" href="<?= e(url('/giris')) ?>">Giriş yap</a>
        </div>
    </div>
    <div class="home-preview" aria-label="Örnek günlük plan">
        <h2>Örnek günlük plan</h2>
        <div class="preview-row"><span>TYT Matematik</span><strong>60 dk</strong></div>
        <div class="preview-row"><span>TYT Türkçe</span><strong>40 dk</strong></div>
        <div class="preview-row"><span>AYT Fizik</span><strong>45 dk</strong></div>
        <div class="preview-week" aria-label="Örnek haftalık çalışma süreleri">
            <span>Pzt <strong>60 dk</strong></span><span>Sal <strong>45 dk</strong></span>
            <span>Çar <strong>90 dk</strong></span><span>Per <strong>60 dk</strong></span>
            <span>Cum <strong>75 dk</strong></span><span>Cmt <strong>120 dk</strong></span>
            <span class="preview-current">Paz <strong>145 dk</strong></span>
        </div>
    </div>
</section>
