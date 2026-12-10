# Test Sonuçları

## Test ortamı

Testleri 10 Aralık 2026 tarihinde Windows NT 10.0.26300.0 üzerinde çalıştırdım. Komut satırında PHP 8.2.12 kullandım. MariaDB istemcisinin `--version` çıktısı 10.4.32 sürümünü gösterdi; bu bilgi sunucunun sürümünü ayrıca doğrulamaz.

## Testlerin çalıştırılması

Uygulama klasöründe aşağıdaki komutu çalıştırdım:

```powershell
C:\xampp\php\php.exe tests\run.php
```

`run.php`, `tests` klasöründeki `*Test.php` dosyalarını çalıştırıp her kontrolün sonucunu ve toplamları yazdırır. API testleri için cURL, veritabanı yapılandırması ve `localhost:8000` adresinde çalışan uygulama gerekir. Veritabanına bağlı bazı testler yapılandırma dosyası bulunduğunda çalışır.

## Dosyalara göre kapsam ve sonuç

Sayılar tam çalıştırmadaki kontrol sayılarını gösterir.

| Dosya | Test ettiği kapsam | Test sayısı | Sonuç |
| --- | --- | ---: | --- |
| AccessibilityTest.php | Sayfa başlıkları, içeriğe atlama, hata bağlantıları ve geçmiş filtreleri | 8 | Başarılı |
| AdminTest.php | Yönetim alanı doğrulaması, yinelenen ders ve konu, aktiflik ve geçmiş | 11 | Başarılı |
| ApiTest.php | Web ve API yöntemleri, yetki, CSRF, doğrulama ve plan işlemleri | 25 | Başarılı |
| AuthTest.php | Parola doğrulama ve rol kontrolü | 4 | Başarılı |
| CsrfTest.php | Geçerli, geçersiz ve eksik CSRF belirteci | 3 | Başarılı |
| DailyTotalsTest.php | Boş ve karma günlük plan toplamları | 2 | Başarılı |
| LoginThrottleTest.php | Oturumdan bağımsız giriş denemesi sınırı, bilinmeyen e-posta, farklı IP, e-posta genel sınırı, başarılı girişte temizleme | 9 | Başarılı |
| InputValidationTest.php | Kimlik, sayısal alan ve tarih doğrulaması | 6 | Başarılı |
| LikeTest.php | Arama ifadesinde özel karakterlerin kaçırılması | 2 | Başarılı |
| PlanRepositoryTest.php | Plan sahipliği, notlar, durum değişimi, haftalık toplam ve haftalık liste sınırları, kullanıcı ayrımı ve dönen alanlar | 12 | Başarılı |
| PlanValidatorTest.php | Plan ve durum alanları, sınır değerleri ve süre biçimi | 12 | Başarılı |
| ProfileTest.php | Profil parola değişikliği: otomatik doldurulan mevcut parola, hatalı ve doğru mevcut parola, bölümün açılıp kapanması | 5 | Başarılı |
| RepositoryTest.php | Veritabanında ders arama ve konu listeleme | 2 | Başarılı |
| RouterTest.php | Rota, yöntem, temel yol ve sayısal parametre eşleştirmesi | 7 | Başarılı |
| SecurityHardeningTest.php | Güvenlik başlıkları, JSON, istek ve oturum sınırları | 11 | Başarılı |
| SessionTest.php | Çıkışta oturum verisinin temizlenmesi ve oturum kimliğinin yenilenmesi | 1 | Başarılı |
| StudentFeaturesTest.php | Profil doğrulama, konu ilerlemesi ve geçmiş filtreleri | 10 | Başarılı |
| ValidatorTest.php | Kayıt alanları ve parola sınırları | 8 | Başarılı |
| WeekTest.php | Yıl geçişinde hafta başlangıcı, bitişi ve ISO hafta numarası | 3 | Başarılı |

PlanRepositoryTest.php haftalık tarih aralığı sınırlarını ve aynı adlı TYT/AYT derslerinin ayrı tutulmasını kontrol eder.

## Toplam sonuç

10 Aralık 2026 tarihinde 19 test dosyasını çalıştırdım: 140 kontrol başarılı oldu, oturum testi ise geçici oturum dizinine yazma izni olmadığı için başarısız oldu. Oturum testinin bir kontrolü uygun izinli ortamda geçerse toplam **141 başarılı, 0 başarısız** olur; bu toplamı bu çalıştırmada doğrulayamadım.

## Tarayıcı akış kontrolleri

Bu akışları 10.12.2026 tarihinde yerel uygulamada Chromium ve Playwright betiğiyle çalıştırdım.

| Akış | Kontrol edilen adımlar | Sonuç |
| --- | --- | --- |
| A — Öğrenci girişi ve çıkışı | Hatalı ve doğru giriş, çıkış, çıkış sonrası yönlendirme | Başarılı (4 adım) |
| B — Plan işlemleri | Plan oluşturma, düzenleme, AJAX durum ve toplamlar, silme | Başarılı (4 adım) |
| C — İlerleme ve geçmiş | Konu durumu, geri alma, tarih ve ders filtresi, detay | Başarılı (4 adım) |
| D — Profil | Ad güncelleme ve geri alma | Başarılı (2 adım) |
| E — Yönetim | Öğrenci yetkisi, yönetim, konu adı ve aktiflik, geri alma | Başarılı (5 adım) |
| F — Kayıt doğrulaması | Kullanılmış e-posta ile kayıt denemesi | Başarılı (1 adım) |
| G — Erişilebilirlik ve görünüm | Klavye odağı, mobil menü, azaltılmış hareket | Başarılı (3 adım) |

## Bilinen sınırlamalar

- Tarayıcı akışlarını yalnızca yerel uygulamada Chromium ile kontrol ettim; diğer tarayıcıları kontrol etmedim.
