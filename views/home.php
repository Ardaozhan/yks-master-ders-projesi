<?php declare(strict_types=1); ?>
<section class="cover" aria-labelledby="hero-title">
    <div class="cover-text">
        <h1 id="hero-title">Bugün ne<br><span>çalıştın?</span></h1>
        <p>TYT ve AYT için çözdüğün soruları, izlediğin videoları ve deneme netlerini kaydet. Haftadan haftaya neyin değiştiğini gör.</p>
        <div class="cover-actions">
            <a class="entry-button" href="<?= e(url($accountPath ?? '/kayit')) ?>"><?= $accountPath ? e($accountLabel) : 'Günlüğümü oluştur' ?></a>
            <a class="try-link" href="#ornek">Örneği dene <span aria-hidden="true">↓</span></a>
        </div>
    </div>
    <canvas class="cover-mascot" width="700" height="350" aria-hidden="true"
        data-mascot="<?= e(asset('/assets/js/mascot.min.js')) ?>"></canvas>
</section>
<section id="ornek" class="sample-day" aria-labelledby="sample-title">
    <div>
        <h2 id="sample-title">30 soru çözdün.<br>Kaçı doğru?</h2>
        <p>3 soruyu boş bıraktın. Doğru sayısını değiştir, işaretlediğin 27 soruda doğruluk oranının nasıl değiştiğini gör.</p>
        <div id="practice-dial" hidden>
            <label for="sample-correct">Doğru sayısı <output for="sample-correct" id="correct-amount">21</output></label>
            <input type="range" id="sample-correct" min="0" max="27" value="21" step="1">
            <button id="sample-report" type="button">Haftalık özeti gör</button>
        </div>
        <small class="sample-disclaimer">Bu örnek hesabına kaydedilmez.</small>
    </div>
    <div class="book-stage">
        <div class="day-sheet">
            <div class="sample-score"><strong id="accuracy">%78</strong> test doğruluğu</div>
            <div class="answer-strip" aria-hidden="true"><span id="right-part"></span><span id="wrong-part"></span></div>
            <h3 id="sample-heading">Bugünün günlüğü</h3>
            <dl>
                <div><dt><span id="sample-subject">TYT Matematik</span> <small id="sample-topic-label">Problemler</small></dt><dd id="sample-math">30 soru</dd></div>
                <div><dt>İzlenen video</dt><dd id="sample-video">1</dd></div>
                <div><dt>Konu çalışması</dt><dd id="sample-topic">2</dd></div>
            </dl>
        </div>
        <p id="sample-result" aria-live="polite">21 doğru · 6 yanlış · 3 boş. İşaretlenenlerde doğruluk %78.</p>
        <button type="button" id="book-toggle" hidden>3B defterde aç</button>
    </div>
</section>
<section class="study-story" id="kesfet" aria-labelledby="story-title">
    <div>
        <h2 id="story-title">Günlüğümde <br>neler var?</h2>
        <a class="entry-button" href="<?= e(url($accountPath ?? '/kayit')) ?>"><?= $accountPath ? e($accountLabel) : 'İlk kaydımı ekle' ?></a>
    </div>
    <div>
        <details open><summary>Son izlediğim videoyu nasıl bulurum?</summary>
        <p>Video adını ve bağlantısını günlüğüne ekle. Geçmişim bölümünde ders veya konu seçerek kaydı bulup videoyu yeniden aç.</p></details>
        <details><summary>Bu hafta ne kadar ilerledim?</summary>
        <p>Derslerine göre soru, video ve konu kayıtlarını karşılaştır. Sonuçlarını girdiğin sorularda doğru, yanlış ve boş dağılımını gör.</p></details>
        <details><summary>Kitabımda nerede kalmıştım?</summary>
        <p>Kitaplığında tamamladığın sayfa, test veya video sayısını güncelle. Kaynağa bağlı çalışmaları tek yerden aç.</p></details>
        <details><summary>Denemede hangi dersten net kazandım?</summary>
        <p>Bir TYT, AYT veya branş denemesi ekle. Aynı tür ve soru sayısındaki önceki denemene göre her bölümün net farkını gör.</p></details>
        <details><summary>Yanlış yaptığım soruyu tekrar nasıl bulurum?</summary>
        <p>Denemeden yanlış defterine geç. Soru fotoğrafını, hata nedenini ve istersen tekrar tarihini ekle. Yeniden çözdüğünde önceki sonuçların defterinde kalır.</p></details>
        <details><summary>Geçen aya göre ne değişti?</summary>
        <p>Gelişimim ekranında son 7 veya 30 günü önceki dönemle karşılaştır. Doğruluğu hesaplarken hangi soruların kullanıldığını ve hangi videodan sonra soru kaydı olmadığını gör.</p></details>
        <details><summary>Ders hedefimi nasıl takip ederim?</summary>
        <p>Örneğin TYT matematik için haftada 100 soru hedefle. Günlüğe eklediğin soruları ve kalan sayıyı Haftam bölümünde gör.</p></details>
        <details><summary>Hangi konularım kaldı?</summary>
        <p>Katalogdaki konuları işaretle. Tekrar çalışmak istediğin bir konuyu seçip günlük planına ekle.</p></details>
    </div>
</section>
<section id="okullar" aria-labelledby="school-title">
    <div>
        <h2 id="school-title">Sınıfın hangi konulara çalıştı?</h2>
        <p>Danışman olarak son 7 veya 30 gündeki çalışmaları ders ve konu bazında incele. Öğrenci adına tıklayarak deneme sonuçlarına ve çalışma özetine ulaş.</p>
        <a class="entry-button" href="<?= e(url('/kurum/ornek')) ?>">Örnek sınıfı incele</a>
    </div>
    <div>
        <h3>Öğrenci ne paylaşır?</h3>
        <p>Öğrenci daveti onayladığında danışmanı, katılımından sonraki çalışmalarının özetini görebilir. Kişisel notları ve soru fotoğrafları paylaşılmaz.</p>
        <a href="<?= e(url('/kurum')) ?>">Kurum girişi →</a>
    </div>
</section>
<footer class="entry-foot"><a class="wordmark" href="<?= e(url('/')) ?>">YKS MASTER</a><a class="text-link" href="<?= e(url($accountPath ?? '/giris')) ?>"><?= $accountPath ? e($accountLabel) : 'Öğrenci girişi' ?></a></footer>
