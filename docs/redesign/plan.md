> Bu belgenin çalışma sırasını [öğrenci öncelikli plan](student-first.md) güncelledi.

# YKS MASTER ürün ve geliştirme planı

**Durum** — 26 Aralık 2026 tarihinde onaylandı. İlk hedef, öğrencinin plan yapmasını, yaptığı çalışmayı kaybetmeden kaydetmesini ve deneme sonucundan tekrar çıkarmasını sağlayan kapalı pilot.

**Varsayım** — İlk kullanıcılar 12. sınıf ve mezun öğrenciler. Çalışma alışkanlıkları, ihtiyaçlar ve başarı eşikleri henüz kullanıcı araştırmasıyla doğrulanmadı. Pilot 12 gönüllüyle 14 gün sürer. Herkese açık yayın, kapsam ve işletim kararı ayrıca verilir.

**Ürün kararı** — Günlük çalışma, haftalık kapasite ve denemeden tekrara kadar olan akış birlikte ele alınır. İlk sürümde otomatik koçluk iddiası yoktur. Öğrenciye gösterilen her öneri gerekçeli, değiştirilebilir ve reddedilebilir olur.

[Öğrenci görüşme rehberi](student-research.md) · [Ekran akışları](flows.md) · [Proje takibi](../../PROJECT.md)

## Bugünkü durum ve etkisi

- [Rotalar](../../src/routes.php) günlük plan, haftalık özet, konu ilerlemesi, geçmiş, profil ve yönetici işlemlerini içeriyor. Öğrenci planı oluşturup durum ve süre girebiliyor. Hesap ve katalog altyapısı mevcut.
- [Plan kayıtları](../../src/Repositories/PlanRepository.php), plan tarihi değişince ilişkili çalışma tarihini de güncelliyor. Planı silmek veya durumu tekrar planlandı yapmak çalışma kaydını silebiliyor. Gerçek çalışma geçmişinin korunması ilk önceliktir.
- [Şema](../../database/schema.sql) her plana en fazla bir çalışma kaydı bağlar ve konu seçimini zorunlu tutar. Bu yapı farklı günlerdeki oturumları ve katalog dışı çalışmaları ayrı kaydetmeyi desteklemez.
- [Başlangıç kataloğunda](../../database/seed.sql) 17 ders ve 88 konu bulunuyor. Kapsamın güncel ve eksiksiz olduğu doğrulanmadı. [İlerleme ekranındaki](../../views/progress/index.php) oran, seçili derste listelenen konulara dayanır. Kullanıcıya kapsamın tüm sınavı temsil ettiği söylenmemeli.
- [Haftalık özet](../../src/Repositories/SummaryRepository.php) hedef ve gerçekleşen süreleri gösteriyor. Deneme, yanlış nedeni ve tekrar takvimi için mevcut şemada bir kayıt modeli bulunmuyor.
- [Plan formu](../../views/plan/form.php) ders seçimiyle konu seçeneklerini gösteriyor. [Denetleyici](../../src/Controllers/PlanController.php) konu listesini mevcut seçime göre hazırlıyor. Yeni planda JavaScript kapalıyken seçimi sunucuya taşıyan ara adım bulunmadığından konu seçimi engellenebilir.

Bu bulgular kod ve belgelerden çıkarıldı. Öğrencilerin hangi sorunları ne sıklıkta yaşadığı henüz bilinmiyor.

## Öğrencinin kullanacağı akış

1. **Başlangıç.** Öğrenci hedef derslerini, uygun günlerini ve günlük yaklaşık dakikasını girebilir veya bu adımı atlayabilir. İlk planı oluşturmak için bütün profili doldurması gerekmez.
2. **Bugün.** Hızlı plan, konu veya serbest çalışma adı ve süre ile oluşturulur. Öncelikli çalışma seçilirken süresi gelen tekrar, yarım kalan iş ve bugünün boş kapasitesi dikkate alınır. Seçim gerekçesi görünür. Öğrenci sırayı değiştirebilir.
3. **Çalışmayı kaydet.** Öğrenci planlı veya plansız bir çalışma oturumu ekler. Süre ve tarih sonradan düzeltilebilir. İsteğe bağlı soru ve doğru, yanlış, boş bilgileri kaydedilir. Bir planın birden fazla oturumu olabilir.
4. **Yarım kalanı taşı.** 45 dakikalık hedefin bugün 20 dakikası çalışıldıysa bugün 20 dakika gerçekleşme olarak kalır. Öğrenci kalan 25 dakikayı yarına ayırabilir. Hafta toplamında hedef 45, gerçekleşme 20 dakikadır. Tamamlanmış kısmın ve kalan kısmın hedefi iki kez sayılmaz.
5. **Denemeden tekrara.** Öğrenci bir branş denemesinin tarihini, dersini ve doğru, yanlış, boş sayılarını girer. İsterse bir yanlışın konusunu ve nedenini seçer, tekrar günü belirler ve ardından yeniden deneme sonucunu kaydeder. Sonuç ile ilgili tekrar arasında bağlantı kurulur. Konu seçimi veya neden girme zorunlu olmaz.
6. **Haftayı gözden geçir.** Planlanan ve gerçekleşen süre, yarım kalanlar, bekleyen tekrarlar ve isteğe bağlı soru sonuçları ayrı gösterilir. Kapasite aşılırsa öğrenciye açıkça belirtilir ve planı düzenleme seçeneği sunulur.

Öneri sırası önce bugün veya daha önce tarihi gelen tekrar, ardından yarım kalan çalışma, sonra bugüne planlanmış diğer çalışmadır. Aynı grupta en erken tarih, eşit tarihte öğrencinin belirlediği sıra kullanılır. Örneğin “Tekrar günü bugün” veya “25 dakika kaldı” gerekçesi gösterilir. Kapasite doluysa yeni iş otomatik eklenmez, kapasite uyarısı ve tarih değiştirme seçeneği sunulur. Kapasite girilmemişse varsayılan bir sayı uydurulmaz, öğrenciye kapasite ekleme veya mevcut işleri görme yolu sunulur. Hiç iş yoksa ilk plan bağlantısı gösterilir. Otomatik öneri kayıt oluşturmaz. Tekrar oluştururken aynı deneme sonucu ve tarih için mevcut kayıt kontrol edilir ve öğrenciye gösterilir.

Örnek bir hafta, ürün davranışını anlatan kurgudur. Öğrenci pazartesi 45 dakikalık matematik planının 20 dakikasını yapar, kalan 25 dakikayı salıya taşır. Salı 25 dakika daha çalışır. Çarşamba 20 soruluk branş denemesini 14 doğru, 4 yanlış ve 2 boş olarak kaydeder. Bir yanlış için cuma tekrar planlar ve cuma 15 dakika çalışır. Haftalık gerçekleşen süre 60 dakikadır. İlk planın hedefi 45 dakika, ayrı tekrarın hedefi 15 dakikaysa toplam hedef 60 dakikadır. Deneme süresi ayrıca girilmedikçe çalışma süresine eklenmez.

## Fazlar ve teslim koşulları

Tahminler tek geliştirici için geliştirme ve ilgili testleri kapsayan kaba **kişi-gün** değerleridir. Takvim sözü değildir. Kullanıcı bulma, karar bekleme ve 14 günlük pilot takvim süresi ayrıca hesaplanır.

| Faz | İş ve teslim | Bitiş için kanıt | Efor |
|---|---|---|---|
| F1 | Mevcut sürümü koruma, izole test, teknik başlangıç ölçümü, katalog kapsamı, yedek ve geri yükleme | [F1 doğrulama raporu](baseline.md). Katalog dışı kayıt yolu belirlenir. | 3–5 gün |
| F2 | Görev senaryoları ve 390×844 Bugün örnek karesi | Tek kare Arda tarafından değerlendirilir ve onaylanır. Diğer ekranlar bu karardan sonra hazırlanır. | 2–3 gün |
| F3 | Atlanabilir başlangıç, hızlı plan, çoklu oturum, plansız çalışma, kalan süreyi taşıma ve kayıt koruma | 45/20/25 senaryosu, mükerrer gönderim, hata ve yetki testleri. Eski verilerin geçiş ve geri yükleme denemesi. | 9–14 gün |
| F4 | Haftalık kapasite, konu ve geçmiş bağlantıları, isteğe bağlı soru sonuçları, branş denemesi, yanlış nedeni ve tarihli tekrar | Deneme → tekrar → yeniden deneme uçtan uca testi. Öneri gerekçesi, reddetme ve kapasite senaryoları. | 10–15 gün |
| F5 | Hesap, katalog yönetimi ve erişilebilirlik iyileştirmeleri | Rol sınırları, klavye kullanımı, alan hataları ve yönetici katalog işlemlerinin testleri. | 3–5 gün |
| F6 | Pilot öncesi beş öğrenciyle keşif, başlangıç ölçümü ve görev testi, 12 öğrencilik 14 günlük kapalı pilot ve düzeltmeler | Ölçüm raporu, veri bütünlüğü kontrolleri ve pilot karar kaydı. | 4–7 gün |
| F7 | Yayın kararı verilirse hesap kurtarma, kişisel veri süreçleri, güvenli dağıtım, yedek ve işletim | Ayrı kapsam ve tahmin. Geri yükleme, güvenlik ve operasyon kontrolleri tamamlanır. | Ayrı tahmin |

F1–F6 toplamı **31–49 kişi-gün**. Görüşme eforu F6’ya taşındı. Faz tahminleri ilk planın değerleridir. Toplam tahmin F3 veri geçişi örneği sonrasında gözden geçirilir. Sayaç, tam deneme trendleri ve ileri öneriler pilot bulgularına göre sonraya bırakılır.

| Öncelik | Teslim | Bağımlılık ve kapsam daraltma |
|---|---|---|
| P0 · F1–F3 | Yedek, geçiş, çalışma kaydını koruma, hızlı plan ve 45/20/25 taşıma | Önce yedek ve geri yükleme, sonra veri modeli, geçiş ve hesap testleri, ardından form ve API. Güvenlik ve temel erişilebilirlik her adımda korunur. |
| P0 · F4 | Asgari branş denemesi, tarihli tekrar ve yeniden sonuç | Kayıt sahipliği, geçiş ve ayrı tarihli çalışma altyapısı gereklidir. Deneme tarihi, ders ve doğru/yanlış/boş ile tekrar tarihi yeterlidir. |
| P1 · F3 | Atlanabilir başlangıç ve müsait gün kapasitesi | Günlük akış çalıştıktan sonra eklenir. Efor aşarsa başlangıç soruları ertelenir, öğrenci doğrudan plan yapar. |
| P1 · F4 | Yanlış nedeni, soru ayrıntıları ve otomatik gerekçeli sıralama | Deneme ve tekrar kayıtları gereklidir. Efor aşarsa neden ve soru ayrıntıları ile otomatik sıralama ertelenir, öğrenci tarihli tekrarı kendisi seçer. |
| P0 · F5–F6 | Rol kontrolü, klavye akışı, kullanıcı testi ve pilot | Önce temel döngü çalışır. Kayıt koruma, güvenlik, geri yükleme ve ölçüm pilot öncesinde tamamlanır. |

## Tasarım ve erişilebilirlik

Mobil öncelikli yön, öğrencinin gerçek tarih, ders, konu ve süre bilgisinden türetilir. Mevcut renkler korunur. Hareket azaltma tercihi, görünür odak, metinle açıklanan durumlar, alanlara bağlı hata mesajları ve JavaScript kapalı temel işlemler kabul koşuludur. Yükleme, boş sonuç, bağlantı hatası ve yinelenen gönderim durumları tasarlanır.

Tasarım briflerinde krem veya bej zeminle ince serif ve tek italik turuncu birleşimi, küçük harf etiket, ince üst şerit, yuvarlak kart, gölge, gradyan, glassmorphism, daire ikon, emoji, kenar renk şeridi ve boş sayfa kullanılmaz. F2'de tek Bugün karesi onaylandıktan sonra diğer ekranlara geçilir. Görsel ve tarayıcı incelemesi ayrıca açık izin gerektirir.

## Veri, geçiş ve mevcut sözleşme

Mevcut PHP sunucu taraflı şablonları, PDO erişimi ve rotaları korunarak ilerlenmesi önerilir. Çalışma oturumunda öğrenci, bağımsız gerçekleşme tarihi, süre ve isteğe bağlı plan ilişkisi bulunur. Plansız veya katalog dışı kayıt için kullanıcıya ait serbest açıklama saklanır. Hedef ve güne ayrılan kalan süreler ayrı modellenir. Deneme, sonuç, isteğe bağlı yanlış nedeni ve tekrara ilişki için küçük, açık tablolar kullanılır. Her sorgu öğrenci sahipliğini denetler.

Günlük gerçekleşme oturumun kendi tarihinden hesaplanır. Hedef ve oturum toplamları önce ayrı ayrı gruplanır, ardından birleştirilir. Böylece birden çok oturumun JOIN işlemi hedefi çoğaltması önlenir. Günlük ve haftalık hedefler o güne ayrılan süreyi sayar. Pazar 45 dakikalık hedefin 20 dakikası çalışılıp 25 dakikası pazartesiye taşınırsa ilk haftanın hedefi 20, sonraki haftanın hedefi 25 dakikadır. Toplam 45 dakika korunur. Kalan süre 1–4 dakika olduğunda [mevcut 5 dakikalık yeni plan alt sınırı](../../src/Core/PlanValidator.php) taşıma işlemini engellemez ve süre yuvarlanmaz. Bu sınırlar otomatik test edilir.

Taşıma bir işlem bütünlüğü içinde yapılır. Tekrarlanan istek için kullanıcı ve işlem anahtarıyla tek sonuç saklanır. Ağ hatası sonrasında kayıt durumu kontrol edilir, ikinci kayıt açılmaz. Plan iptali veya silinmesi gerçekleşmiş oturumu otomatik silmez. Öğrenci çalışma kaydını ayrıca ve açıkça silebilir. JavaScript kapalıyken ders seçimi GET ile sunucuya gönderilir, denetleyici seçilen dersin konularıyla formu yeniden açar ve geçerli değerleri korur.

Geçiş öncesi yedek alınır. Sürümlü şema geçişi önce ayrı veritabanında denenir. Süresi bulunan her çalışma kaydı saklanan `studied_on` tarihiyle bir oturuma dönüştürülür. `actual_minutes` NULL olan kayıt gerçekleşmiş çalışma sayılmaz. Süresiz not varsa ilgili planda korunur ve süre girilmediği açıkça gösterilir. Geçmişte taşınmış tarihin asıl tarihi bilinmiyorsa tahmin edilmez. Süreli ve süresiz kayıt sayıları, notlar, süre, sahiplik ve örnek kullanıcı toplamları karşılaştırılır. Yeni yazmalar başlamadan önce geri yükleme denenir. Yeni veriler üretildikten sonra eski sürüme dönüşte veri kaybı yaşanmaması için aktarım ve bakım penceresi ayrıca denenir.

Mevcut API istemcileri, [API belgesi](../API.md) ve [tarayıcı kodu](../../public/assets/js/app.js) birlikte ele alınır. Durumu planlandı yapınca kayıt silinmesini bekleyen [test](../../tests/PlanRepositoryTest.php) yeni koruma davranışına göre değiştirilir. Eski istemcinin aynı isteği çalıştırması veri silmemeli. Yanıt biçimi ve anlamı için uyumluluk testleri yazılır, kaçınılmaz sözleşme değişikliği sürümlenip belgelenir. [Akış belgesindeki](flows.md) tarih taşıma veya silme hakkındaki eski öneriler bu koruma kararına göre güncellenir.

## Kabul ve ölçüm

26 Aralık kararıyla beş öğrenciyle görüşmeler F6 başına, pilot öncesine alındı. Önce F1 arşivindeki sürüm temiz örnek verilerle ölçülür. Ardından aynı görevlerle yeni sürüm değerlendirilir. Görüşme ve gözlem sonuçları teknik testlerden ayrı tutulur. Hedef, beş öğrenciden en az dördünün yardım almadan ilk planı, 45/20/25 taşımasını ve geçmiş kaydını tamamlamasıdır. Görev süresi, yardım isteği ve bırakma nedeni kaydedilir. Bu eşikler öneridir, istatistiksel genelleme değildir.

Kapalı pilotta 12 öğrenciden en az sekizinin 1–7. günlerde ve 8–14. günlerde en az birer çalışma kaydı oluşturması hedeflenir. İlk yedi gün her öğrenciye örnek bir branş denemesini yapma veya kendi sonucunu girme fırsatı sunulur. En az altısının bir sonuçtan tarihli tekrar oluşturması, en az dördünün bu tekrarı tamamlayıp tekrar sonucu girmesi hedeflenir. Payda pilotu kabul eden 12 öğrencidir. Daha az kişi katılırsa gerçekleşen payda ve neden ayrıca raporlanır. Kayıp veya hesaplar arası veri sızıntısı olmaması ve 45/20/25 hesabında çift sayım bulunmaması geçiş koşuludur. Küçük gönüllü grup nedeniyle sonuçlar tüm öğrencilere genellenmez.

Öğrenci başına ölçüm için yerelde rastgele takma kimlik kullanılır. Olaylarda bu kimlik, görev türü, başarı durumu, hata türü ve zaman tutulur. Deneme sonucu ile tarihli tekrar ve tamamlanan tekrarla sonraki sonuç, uygulamanın kendi kayıt ilişkilerinden yerel olarak sayılır. Rapor yalnız kişi sayılarını ve paydaları içerir. Serbest not, parola ve sınav sonuçları analiz olaylarına yazılmaz. Kimlik eşleme erişimi sınırlanır ve pilot öncesinde belirlenen süre sonunda silinir. Katılım ve saklama süresi açıklanır. Reşit olmayanlarla çalışma usulü netleşmeden katılım başlatılmaz. Öğrenci geri bildirimi ve görev gözlemleri kimliksiz kaydedilir.

Hedefler tutmazsa otomatik olarak özellik eklenmez. Önce kayıt kaybı ve yetki sorunları giderilir. Kullanıcılar ilk görevi bulamıyorsa başlangıç ve günlük akış sadeleştirilip yeniden denenir. Deneme akışı denenmiyorsa nedenleri görüşülür, veri giriş yükü azaltılır veya ilgili kapsam yeniden değerlendirilir. Pilot sonucu ve devam kararı yazılı olarak kaydedilir.
