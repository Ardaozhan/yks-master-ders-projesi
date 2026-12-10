# Test Sonuçları

## Test ortamı

Testleri 2 Aralık 2026 tarihinde Windows NT 10.0.26300.0 üzerinde çalıştırdım. Komut satırında PHP 8.2.12 kullandım. MariaDB istemcisinin `--version` çıktısı 10.4.32 sürümünü gösterdi; bu bilgi sunucunun sürümünü ayrıca doğrulamaz.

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
| AdminTest.php | Yönetim alanı doğrulaması, yinelenen ders ve konu, aktiflik ve geçmiş | 11 | Başarılı |
| ApiTest.php | Web ve API yöntemleri, yetki, CSRF, doğrulama ve plan işlemleri | 25 | Başarılı |
| AuthTest.php | Parola doğrulama ve rol kontrolü | 4 | Başarılı |
| CsrfTest.php | Geçerli, geçersiz ve eksik CSRF belirteci | 3 | Başarılı |
| DailyTotalsTest.php | Boş ve karma günlük plan toplamları | 2 | Başarılı |
| LikeTest.php | Arama ifadesinde özel karakterlerin kaçırılması | 2 | Başarılı |
| PlanRepositoryTest.php | Plan sahipliği, notlar, durum değişimi, haftalık toplam ve haftalık liste sınırları, kullanıcı ayrımı ve dönen alanlar | 12 | Başarılı |
| PlanValidatorTest.php | Plan ve durum alanları, sınır değerleri ve süre biçimi | 12 | Başarılı |
| RepositoryTest.php | Veritabanında ders arama ve konu listeleme | 2 | Başarılı |
| RouterTest.php | Rota, yöntem, temel yol ve sayısal parametre eşleştirmesi | 7 | Başarılı |
| SessionTest.php | Çıkışta oturum verisinin temizlenmesi ve oturum kimliğinin yenilenmesi | 1 | Başarılı |
| StudentFeaturesTest.php | Profil doğrulama, konu ilerlemesi ve geçmiş filtreleri | 9 | Başarılı |
| ValidatorTest.php | Kayıt alanları ve parola sınırları | 8 | Başarılı |
| WeekTest.php | Yıl geçişinde hafta başlangıcı, bitişi ve ISO hafta numarası | 3 | Başarılı |

PlanRepositoryTest.php haftalık tarih aralığı sınırlarını ve aynı adlı TYT/AYT derslerinin ayrı tutulmasını kontrol eder.

## Toplam sonuç

2 Aralık 2026 tarihinde tam test paketini yerel ortamda (XAMPP, PHP CLI) çalıştırdım. Oturum testi dahil 14 test dosyasında **101 başarılı, 0 başarısız** kontrol elde ettim.

## Elle yapılan kontroller

Aşağıdaki oturumlu tarayıcı akışlarının sonuçlarını henüz doldurmadım:

- Öğrenci girişi ve çıkışı
- Plan oluşturma, düzenleme, durum değiştirme ve silme
- Konu ilerlemesi ve çalışma geçmişi
- Profil güncelleme ve yönetici işlemleri

## Bilinen sınırlamalar

- Otomatik test sonuçları, yukarıdaki oturumlu tarayıcı akışlarının elle kontrol edildiğini göstermez.
