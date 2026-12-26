# F1 · Başlangıç sürümü ve doğrulama

26 Aralık 2026 · [Ürün planı](plan.md) · [Faz takibi](../../PROJECT.md)

Arda’nın kararıyla beş öğrenciyle görüşme ve görev sürelerinin ölçümü F6 başına alındı. Aşağıdaki bulgular teknik testlere dayanıyor. Öğrencilerin kullanım sıklığı, görev başarısı veya memnuniyeti hakkında sonuç çıkarılamaz.

## Sürüm ve test ortamı

Masaüstündeki teslimin `7_Kaynak_Kod` dizini, geliştirme klasörü ve kaynak arşivindeki 91 dosyanın göreli yolları ve SHA-256 değerleri eşleşti. Yerel bağlantı ayarları ile oturumlar arşiv dışında tutuldu. Teslim dizinine yazılmadı.

PHP 8.2.12, MariaDB 10.4.32 ve ayrı oturum klasörüyle kaynak arşivinden açılan kopyada [şema](../../database/schema.sql) ve [başlangıç verisi](../../database/seed.sql) kullanıldı. Testlere yalnız test veritabanı için yetkili bir hesap verildi. PHP sunucusu localhost üzerinde çalıştı. [Test çalıştırıcısı](../../tests/run.php) 19 dosyada **141 başarılı, 0 başarısız, 0 atlanan kontrol** verdi. [10 Aralık raporundaki](../TEST-SONUCLARI.md) geçici oturum klasörü sorunu bu çalıştırmada görülmedi. Önceki tarihli rapor korunuyor.

## Öğrenci görevlerinin teknik karşılığı

Örnek öğrenciyle TYT Matematik / Problemler planı açıldı. [Plan işlemleri](../../src/Repositories/PlanRepository.php) üzerinden aynı kayıtta üç aşama sınandı. Deney işlemi geri alındı.

| İşlem | 27 Aralık Pazar hedef / gerçekleşen | 28 Aralık Pazartesi hedef / gerçekleşen | Çalışma tarihi |
|---|---:|---:|---|
| 45 dakika planla, 20 dakika çalış | 45 / 20 | 0 / 0 | 27 Aralık |
| Plan tarihini bir gün ileri al | 0 / 0 | 45 / 20 | 28 Aralık |
| Planlandı durumuna geri dön | 0 / 0 | 45 / 0 | Kayıt silindi |

**F3 için zorunlu regresyon senaryosu.** Kalanı taşı işleminden sonra pazar 20 / 20, pazartesi 25 / 0 görünmeli. İki haftanın toplam hedefi 45 dakika kalmalı. Durumu değiştirme geçmişi silmemeli. [Eski silme testi](../../tests/PlanRepositoryTest.php), [API](../API.md), [istemci](../../public/assets/js/app.js) ve [haftalık hesap](../../src/Repositories/SummaryRepository.php) birlikte güncellenmeli. Arşivdeki davranış ölçümü ileride yeni ürüne başarı şartı olarak uygulanmamalı.

Plansız 15 dakika ve denemeden tekrar oluşturma görevleri için başlangıç sürümünde bağımsız kayıt yolu yok. [Araştırma rehberinde](student-research.md) bu iki görev eski sürümde “özellik yok” olarak işaretlenecek.

## Katalog

| Tür | Ders | Konu | Ders içi yinelenen konu | Konusuz ders |
|---|---:|---:|---:|---:|
| TYT | 10 | 50 | 0 | 0 |
| AYT | 7 | 38 | 0 | 0 |

TYT derslerinin her birinde beş konu var. AYT Matematik, Fizik ve Biyoloji altışar, diğer dört ders beşer konu içeriyor. Bu sayılar kurulum verisini tanımlar. Resmî müfredat kapsamı doğrulanmadı. İlerleme göstergesi paydasını “katalogdaki konular” diye açıklamalı. Konusunu bulamayan öğrenci F3’te serbest başlıkla süre kaydedebilmeli. Böyle bir kayıt süreye dahil edilmeli, katalogdaki tamamlanan konu oranını değiştirmemeli.

## Yedek ve geri yükleme

Kapalı yerel veritabanının kopyasından alınan mantıksal yedek, boş bir doğrulama veritabanına yüklendi. Yedi tablonun satır sayıları ve tablo bütünlük kontrolleri geçti. Sabit sırayla, açıklamasız üretilen iki SQL çıktısı bayt düzeyinde eşleşti. Kaynak veri dosyalarının işlem öncesi ve sonrası özetleri eşit kaldı. Geçici sunucular kapatıldı.

Yalnız yerel erişim için ayrılan klasör `%LOCALAPPDATA%\YKS-Master\backups\F1-20261226`. Kaynak arşivi `source.zip`, yerel SQL yedeği `yks-master.sql`, kontrol çıktıları `restore.json`, `baseline.json` ve `test-output.txt` içinde. SQL dosyası özel veri içerir. Depoya veya görüşme ortamına kopyalanmamalı. Bu yedek tek cihazdadır. Haricî yedekleme ve yeni veri modelinden geri dönüş ileriki fazlarda ayrıca sınanacaktır.
