<aside class="auth-panel">
    <div class="auth-panel-intro">
        <strong class="auth-brand">YKS MASTER</strong>
        <h2><?= $panel === 'login' ? 'Kaldığınız yerden devam edin' : 'Nasıl çalışır?' ?></h2>
        <?php if ($panel === 'login'): ?>
            <p class="auth-panel-copy">Planlarınız, çalışma süreleriniz ve konu ilerlemeniz hesabınızda kayıtlı.</p>
        <?php endif; ?>
    </div>
    <?php if ($panel === 'register'): ?>
        <ol class="auth-steps">
            <li><span>01</span><div><strong>Günlük planını oluştur</strong><p>Ders, konu ve hedef süreyi seç.</p></div></li>
            <li><span>02</span><div><strong>Çalışmanı işle</strong><p>Durumu ve gerçekleşen süreyi kaydet.</p></div></li>
            <li><span>03</span><div><strong>İlerlemeni gör</strong><p>Haftalık özet ve TYT–AYT konu ilerlemesi.</p></div></li>
        </ol>
    <?php endif; ?>
</aside>
