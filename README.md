# YKS MASTER

## Proje hakkında

YKS sınavına hazırlanırken günlük çalışma planımı ve ilerlememi takip etmeme yardımcı olacak bir web uygulaması geliştirdim. TYT ve AYT dersleri üzerinden plan yapabiliyor, çalışmalarımı kaydedebiliyor ve geçmişimi inceleyebiliyorum.

[Öğrenci öncelikli plan ve kabul ölçütleri](docs/redesign/student-first.md) · [Pilot rehberi ve yerel ölçüm aracı](docs/redesign/pilot.md)

## Kurum takibi

[Danışman hesabı oluşturma ve yetki yönetimi](docs/redesign/institutions.md) · [Kurum girişi](http://127.0.0.1:8000/kurum) · [Örnek sınıf](http://127.0.0.1:8000/kurum/ornek)

Danışman sınıf oluşturur. Öğrenci Profil → Kurum bağlantım üzerinden daveti onayladıktan sonra yalnızca o sınıfın danışmanı katılım sonrası çalışma özetlerini görür. Öğrenci ya da danışman bağlantıyı kesebilir.

## Özellikler

- Soru, video ve konu günlüğü. Süre isteğe bağlıdır. Soru setinde doğru, yanlış ve boş alanları birlikte girilir veya tümü boş bırakılır.
- Günlük ve haftalık özetlerden sonucu girilmiş soru setlerine veya yalnızca adedi bilinenlere geçiş. Doğruluk hesabında işaretlenen soru sayısı gösterilir.
- Geçmişte video adı, öğretmen, konu ve kaynak araması. Günlükte ve geçmişte aynı kayıt düzenlenebilir.

- Hedeflerim bölümünde alan, sınav yılı, üniversite, bölüm, sıralama, ders bazında hedef net ve haftalık soru sayısı. Hedef karşılaştırması yalnız içinde bulunulan hafta için gösterilir.
- Kitaplıkta kitap, baskı, test seti ve video serileri. Kaynağa bağlı çalışma günlüğü ve arşiv. Tamamlanan sayfa, test veya video sayısı öğrenci tarafından güncellenir.
- [TYT, AYT ve branş denemeleri](docs/redesign/exams.md). Bölüm bazında net, eksik sonuçları tamamlama ve aynı uzunluktaki denemelerde değişim grafiği. Denemeler pratik sayacından ayrı tutulur.
- [Yanlış defteri](docs/redesign/mistakes.md). Deneme ve konu bağlantısı, öğrenciye özel soru fotoğrafı, hata nedeni, tekrar tarihi ve yeniden çözüm geçmişi.
- [Gelişimim](docs/redesign/growth.md). Son 7 veya 30 gün, önceki dönemle karşılaştırma, derslere göre dağılım, yanıtlama, doğruluk, deneme netleri, video sonrası soru ve tekrar önerileri.
- Günlük plan oluşturma, düzenleme, silme ve çalışma durumunu güncelleme.
- Haftalık özet, konu ilerlemesi, filtrelenebilir geçmiş ve profil.
- Yöneticiler için ders ve konu yönetimi.
- [Hesap ve veri yönetimi](docs/redesign/quality.md). Önceden alınan tek kullanımlık kodla parola kurtarma, özel verileri JSON indirme ve parola onaylı hesap silme.
- Plan işlemleri, ders seçimi ve [sürümlü öğrenci günlüğü](docs/redesign/mobile-v1.md) için JSON API.

## Kullanılan teknolojiler

PHP 8.2, PDO, MySQL veya MariaDB 10.4 (XAMPP), HTML, CSS ve JavaScript kullandım.

## Kurulum

1. XAMPP ile MySQL servisini başlatıp `yks_master` adlı utf8mb4 veritabanını oluşturuyorum.
2. `database/schema.sql` ve ardından `database/seed.sql` dosyalarını içe aktarıyorum.
3. `config/config.example.php` dosyasını `config/config.php` olarak kopyalayıp bağlantı bilgilerini düzenliyorum.
4. `php database/create_admin.php email@example.com "Ad Soyad"` komutuyla yönetici oluşturup parolayı terminale giriyorum.
5. İsteğe bağlı olarak `php database/demo_seed.php email@example.com "Ad Soyad"` ile örnek veriler ekliyorum.
6. `php -S localhost:8000 -t public public/index.php` komutuyla çalıştırıp `http://localhost:8000` adresini açıyorum.

Fotoğraflı kayıt için PHP GD ve Fileinfo eklentilerini etkinleştirin. GD kurulu ancak kapalıysa yerel sunucuyu `php -d extension=gd -S localhost:8000 -t public public/index.php` ile başlatabilirsiniz. Fotoğraf sınırı 6 MB.

Apache kullanırsam projeyi `htdocs` içine yerleştirip `public/` üzerinden açıyorum. `mod_rewrite` ve `AllowOverride All` açık olmalı; alt klasör için `config/config.php` içindeki `base_path` değerini örneğin `/yks/public` olarak ayarlıyorum.

## Klasör yapısı

- `src/`: yönlendirici, denetleyiciler, doğrulama ve veritabanı işlemleri.
- `views/`: sayfalar; `public/`: giriş noktası ve statik dosyalar.
- `database/`: şema, başlangıç verileri ve komutlar; `tests/`: testler.
- `docs/`: proje ve API belgeleri.

## Mevcut veritabanını güncelleme

F1 şemasında önce yedek alın ve ayrı bir veritabanında geri yüklemeyi doğrulayın. Yazma işlemlerini durdurduktan sonra sırayla `database/migrations/001_study_sessions.sql`, `002_learning_log.sql`, `003_student_library.sql`, `004_practice_exams.sql`, `005_mistakes.sql`, `006_suggestion_choices.sql`, `007_student_access.sql`, `008_catalog.sql` ve `009_institutions.sql` dosyalarını birer kez uygulayın. Yalnızca henüz uygulanmayan dosyaları çalıştırın. Tarih, süre ve notları yedekle karşılaştırın. Sıfır kurulumda güncel `schema.sql` ve ardından `seed.sql` kullanılır. Geçişleri ayrıca çalıştırmayın. Katalog ekleri için geçici tablo oluşturma yetkisi gerekir.

## Tanıtım sayfası

`/tanitim#ornek` giriş yapmadan veya oturum açıkken denenebilir. Doğru sayısını değiştirmek ve haftalık özete geçmek örnek veriyi günceller, öğrenci hesabına yazılmaz. `/kurum` danışman girişidir. [Örnek sınıf](http://127.0.0.1:8000/kurum/ornek) kurgusal kayıtlarla herkese açıktır.

Hazır ajanda paketi PHP uygulamasıyla sunulur. Node.js yalnızca paketi yeniden üretmek ve test etmek için gerekir. `frontend` dizininde `npm ci`, `npm test` ve `npm run build` çalıştırın. Günlük, tanıtım ve giriş sayfaları `public/assets/js/mascot.min.js` dosyasını paylaşır. Tanıtımda isteğe bağlı defter aynı modülden açılır. Girişte kanatlar parola alanının odağına ve görünürlük düğmesine tepki verir. 3B karakter, veri tasarrufu kapalıysa ve WebGL 2 destekleniyorsa yüklenir. Hareket azaltma tercihinde sabit kalır. Three.js lisansı paketle aynı dizindedir.

## Sayfalar ve roller

Misafirler ana sayfayı, kayıt ve giriş sayfalarını kullanır. Öğrenciler Bugün, Gelişim, Haftalık Özet, Denemeler, Yanlışlar, Kitaplık, Konular, Geçmiş, Katalog ve Profil sayfalarına erişir. Profil → Hesap ve verilerim bölümünden kurtarma kodunu önceden oluşturmak gerekir. E-posta ile parola sıfırlama yoktur. Yönetici katalog yönetimi ve katalog sayfalarını kullanır.

## API

İstek ve yanıt örneklerini [API belgesinde](docs/API.md) açıkladım.

## Testler

`php tests/run.php` ile testleri çalıştırıyorum. Veritabanı testleri için yapılandırılmış ve şeması yüklenmiş bir veritabanı gerekir. Testler için ayrı bir veritabanı kullanın. Fotoğraf yükleme testleri sunucuda GD ve Fileinfo gerektirir. HTTP testleri için uygulama `localhost:8000` üzerinde çalışmalıdır.
