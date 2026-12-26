# YKS MASTER ekran akışları

[Ürün planı](plan.md) kapsam ve öncelikleri belirler.

Bu belge 26 Aralık 2026 tarihinde çalışma klasöründeki PHP şablonları, rotalar, denetleyiciler ve JavaScript üzerinden hazırlanmış tasarım önerisidir. Canlı kullanım ve görsel değerlendirme yapılmadı. Ekran metinlerindeki ders, konu ve süreler örnektir.

## Gezinme ve ortak davranış

Mevcut `views/layout.php` öğrenciye Bugün, Haftalık Özet, Konu İlerlemesi, Geçmiş, Katalog ve Profil bağlantılarını sunuyor. Yönetici Yönetim ve Katalog görüyor. Girişten sonra öğrenci `/bugun`, yönetici `/yonetim` adresine yönlendiriliyor. Kaynaklar `src/routes.php` ve `src/Controllers/AuthController.php`.

Öneri, mobilde Bugün, Hafta, Konular ve Geçmiş bağlantılarını ana gezintide tutmak. Profil üst bölümden açılır. Konular alanında ilerleme `/ilerleme` ve katalog `/katalog` erişimi bulunur. Masaüstünde aynı isimler ve hiyerarşi kullanılır. Yönetici kendi Yönetim ve Katalog bağlantılarını görür. Mevcut adresler ve yetki sınırları korunur. Sayfa başlıkları, seçili bağlantı ve ana içeriğe atlama bağlantısı her görünümde anlamlı kalır.

Tasarım yönü bir çalışma ajandasıdır. Tarih, ders, konu, hedef süre ve gerçek süre görsel düzenin asli malzemesidir. Uzun ders adları ve büyük yazı boyutları için alan bırakılır. Krem veya bej zeminle ince serif ve tek italik turuncu birleşimi, küçük harf etiketleri, ince üst şerit, yuvarlak kart, gölge, gradyan, cam efekti, daire ikon, emoji, kenar renk şeridi ve boş sayfa kullanılmaz.

Tüm formlarda etiket ve hata metni alanla ilişkilendirilir. Başarılı işlem sonucu duyurulur. İstek sürerken ilgili işlem bekleme durumunu açıklar, yinelenen gönderim engellenir ve başarısızlıkta tekrar denenebilir. Sayfadan ayrılmadan açılan paneller klavyeyle kullanılabilir, Escape ile kapanır ve odak açan kontrole döner. JavaScript kapalıyken normal bağlantılar, GET ve POST formları üzerinden temel işlemler kullanılabilir. Bağlantı kesildiğinde girilmiş veri korunur ve belirsiz sonuçta kayıt durumu doğrulanmadan yeniden gönderim önerilmez.

## İlk kullanım ve denemeden tekrara akış

Aşağıdaki davranışlar ürün önerisidir. İlk kullanımda öğrenci hedef derslerini, uygun günlerini ve günlük süresini girebilir veya soruları atlayabilir. Katalogda olmayan konuda serbest açıklamayla ve önceden plan oluşturmadan da çalışma kaydedebilir. Aynı plana farklı günlerde birden çok oturum eklenebilir.

Bugün ve Geçmiş ekranlarında “Deneme ekle” erişimi sunulur. Öğrenci branşı, tarihi, doğru, yanlış ve boş sayılarını girer. Toplam soru sayısı girilmişse toplam bu sayılarla tutarlı olmalıdır. Alanlar boş veya eksik olduğunda neyin eksik olduğu açıklanır, girilen değerler korunur ve sonuç tamamlanmış gibi sunulmaz. Kaydedilmiş sonuç Geçmiş'ten yeniden açılabilir. Örneğin 20 soruda 14 doğru, 4 yanlış ve 2 boş bir sonuçtur.

Öğrenci isterse yanlışın konusunu ve nedenini seçer. Bilgi eksikliği, dikkat ve süre yönetimi örnek nedenlerdir. Bir neden veya konu seçimi zorunlu tutulmaz. İstediği sonuç için tekrar tarihi belirler. Vadesi gelen tekrarlar Konular alanından açılabilir ve Bugün ekranında gerekçesiyle önerilebilir. Öğrenci öneriyi reddedebilir veya günü değiştirebilir. Reddetmek deneme sonucunu ve kayıtlı tekrarı silmez. Tekrarı tamamladıktan sonra kısa bir yeniden deneme sonucunu ilişkilendirir. Bu bağlantı öğrencinin hangi yanlışa ne zaman döndüğünü ve sonraki sonucunu görmesine yardımcı olur.

Yeni öğrenci ilk soruları atlayıp 20 soruluk sonucunu Bugün'den kaydeder ve tek bir yanlışına tarih seçer. Zamanı kısıtlı 12. sınıf öğrencisi 45 dakikalık çalışmanın 20 dakikasını kaydeder, kalan 25 dakikayı uygun gününe taşır ve vadesi gelen tekrarı değiştirir. Daha esnek programlı mezun, Geçmiş'ten denemesini açar, yanlış nedenini işaretler ve Konular'daki tekrardan sonra yeni sonucunu ekler. Örnekler varsayımsaldır.

**Kabul senaryoları**

- Bugün ve Geçmiş'ten aynı deneme oluşturma akışına ulaşılır, kaydedilmiş sonuç Geçmiş'te tekrar açılır.
- 20 soruluk 14/4/2 sonucu geçerlidir. Toplamı aşan, eksik veya geçersiz alanlar açıklanır ve girişler korunur.
- Yanlışın nedeni ve konusu isteğe bağlıdır. Tarihli tekrar Konular'dan bulunur, reddedilen öneri veriyi silmez.
- Tekrar tamamlandıktan sonra yeniden deneme sonucu eklenir ve önceki sonuçla ilişkisi görülür.
- Planlı veya plansız ve katalog dışı çalışma kaydedilir, çoklu oturumların tarihleri korunur. Ağ hatasında yeniden göndermeden kayıt durumu kontrol edilir.

## Bugün ve plan işlemleri

**Mevcut durum.** `/bugun` seçilen tarihi, günlük toplamları, planları, durum formunu ve düzenleme veya silme işlemlerini gösterir. Günlük sorgu planları kimlik sırasıyla getirir. Plan oluşturma ve düzenleme ayrı sayfalardadır. Durum kaydında gerçekleşen süre ve çalışma notu bulunur. Başarılı form işlemleri ilgili güne döner. `views/plan/today.php`, `views/plan/form.php`, `src/Controllers/PlanController.php` ve `src/Repositories/PlanRepository.php`.

**Öneri.** Üstte seçili tarih ve yeni plan eylemi görünür. Sıradaki çalışma önerisinde devam eden çalışma, yaklaşan tekrar ve öğrencinin müsait süresi dikkate alınır. Gerekçe açıkça gösterilir. Öğrenci başka bir çalışma seçebilir veya öneriyi reddedebilir. Günün diğer planları ve tamamlananlar listelenir. Seçili güne ait hedef ve gerçekleşen süre ayrı gösterilir.

Yeni plan akışı tarih, TYT veya AYT, ders, konu, hedef dakika ve isteğe bağlı plan notunu alır. Örnek giriş “TYT / Matematik / Problemler / 45 dakika”. Sınav türü ve ders değiştiğinde geçersiz konu seçimi temizlenir. Seçenekler yüklenirken durum duyurulur. Hata halinde tekrar yükleme sunulur. JavaScript kapalıyken sınav türü ve ders seçimi, mevcut sunucu rotalarını ve GET ile yeniden yüklemeyi kullanarak konu seçimine ulaşmalıdır. Bu davranış tasarım kabul koşuludur, bugünkü mevcut davranış olarak doğrulanmamıştır.

Durum güncellemede Planlandı, Devam ediyor ve Tamamlandı seçenekleri ile gerçekleşen süre ve çalışma notu korunur. “Başla” yalnızca planın durumunu Devam ediyor olarak değiştirir, sayaç başlatmaz. Devam eden çalışma için “Çalışmayı bitir” gerçekleşen süre ve çalışma notu formunu açar. Tamamlamada geçersiz veya eksik süre alan yanında açıklanır. Başarılı tamamlamanın ardından öğrenciye isterse konu durumunu güncelleme seçeneği sunulur. Konu otomatik tamamlanmaz ve bu adım atlanabilir.

Durum değişimi, plan silme ve taşıma çalışma oturumlarını silmez veya gerçekleşme tarihlerini değiştirmez. Plan silinirken etkisi açıklanır ve onay istenir, geçmiş oturumlar korunur. 45 dakikalık hedefin bugün 20 dakikası çalışıldığında yalnız kalan 25 dakika yarına taşınabilir. Günlük hedef ve gerçekleşen süreler çift sayılmaz. Düzenleme sonrası ilgili tarihe dönülür. Mevcut kod plan tarihi değişince çalışma kaydının tarihini de değiştirir ve Planlandıya dönüşte kaydı siler. Bu davranışlar değiştirilecek gereksinimlerdir. Kaynak src/Repositories/PlanRepository.php ve docs/API.md.

**Kabul senaryoları**

- Boş bir günde öğrenci ilk plan ekleme yolunu bulur. Tarih önceden seçili gelir ve kayıt sonrası o gün görünür.
- Öneri gerekçesini ve uygun süreyi gösterir, öğrenci başka plan seçebilir veya öneriyi reddedebilir.
- Başla durum değiştirir ve sayaç başlatmaz. Çalışmayı bitir formu açar, kayıt sonrası konu ilerlemesi yalnız öğrenci seçerse güncellenir.
- JavaScript açık ve kapalıyken Planlandıya dönüş çalışma oturumlarını ve notlarını korur.
- 45 dakika hedeften bugün kaydedilen 20 dakika bugün kalır, kalan 25 dakika yarın görünür ve toplam hedef çift sayılmaz.
- Geçersiz süre, alanın yanında açıklanır ve girilmiş diğer bilgiler kaybolmaz. Durum kaydı başarısızsa eski durum başarılıymış gibi gösterilmez.
- Ders ve konu seçimi JavaScript açık ve kapalı olarak tamamlanır. Yükleme başarısızlığında öğrenci yeniden deneyebilir.
- Silmeyi iptal etmek planı korur. Klavye odağı işlem bitiminde anlamlı bir konuma döner.

## Hafta

**Mevcut durum.** `/haftalik` önceki ve sonraki haftaya gider, toplamları, derslere göre özeti, tamamlanan çalışmaları ve günlere ayrılmış planları gösterir. Kayıtsız haftada boş durum bulunur. Kaynak `views/summary/index.php` ve `src/Controllers/SummaryController.php`.

**Öneri.** Tarih aralığı ve hafta geçişleri üstte kalır. Günler sıralı gösterilir, her günün satırında planlı ve tamamlanan çalışmalar ayırt edilir. Ders özeti gerçekleşen süreyi metinle de sunar. Mobilde tablo okunabilir sıraya dönüşür veya kontrollü yatay kaydırma kullanılır. Seçili haftadaki bir güne geçiş, o tarihle `/bugun` adresine gider. Boş hafta mesajı öğrenciye seçili hafta bağlamını ve plan ekleme yolunu verir.

**Kabul senaryoları**

- Önceki ve sonraki hafta tarih aralığıyla birlikte değişir. Yıl değişimi dahil tarihler doğru kalır.
- Bir gün açıldığında aynı tarih günlük ekranda görünür. Klavyeyle hafta ve gün bağlantıları takip edilir.
- Veri olmayan hafta sıfır veriyi başarı gibi yorumlamaz ve plan ekleme bağlantısı sunar. Süreler renk ve görsel işaret olmadan da okunur.

## Konular ve katalog

**Mevcut durum.** `/ilerleme` sınav türü ve ders seçtirir, konu durumlarını ayrı formlarla kaydeder. `/katalog` tür, arama ve ders seçimiyle konuları gösterir. Aktif konusu olmayan ders ve sonuçsuz arama için ayrı mesajlar var. Kaynaklar `views/progress/index.php`, `views/catalog/index.php` ve `src/Controllers/ProgressController.php`.

**Öneri.** Konular alanı iki açık bölüme ayrılır. İlerleme öğrencinin konu durumlarını gösterir, Katalog ders ve konuları keşfetmeyi sağlar. Öğrenci TYT Matematik'i seçtiğinde konu adı ve Başlanmadı, Devam ediyor veya Tamamlandı durumu metinle görünür. Bir konudan “Plan ekle” seçilirse plan formu sınav türü, ders ve konuyu ön seçili açar. Kayıt öncesinde aktiflik ve eşleşme sunucuda doğrulanır. Kaydetmenin sonucu ilgili konuya bağlanır. Filtrelerin seçili değerleri ve geri dönüş yolu korunur. Arama sonucu yoksa filtreyi temizleme, henüz ders seçilmediyse ders seçme eylemi sunulur.

**Kabul senaryoları**

- TYT ve AYT arasında geçiş doğru ders kümesini gösterir. Konu durumu kaydedilip sayfa yenilendiğinde aynı değer görünür.
- Kaydetme reddedildiğinde kullanıcıya açıklama gösterilir ve başarısız durum kaydedilmiş gibi sunulmaz.
- Konudan plan ekle seçilince uygun sınav türü, ders ve konu formda seçili gelir. Artık aktif olmayan konu sunucuda reddedilir ve kullanıcıya yeni seçim sunulur.
- Boş arama sonucu, aktif konu bulunmaması ve ilk ders seçimi birbirinden anlaşılır biçimde ayrılır.

## Geçmiş ve çalışma detayı

**Mevcut durum.** `/gecmis` bugüne kadarki planları, durumları tamamlanmış olsun veya olmasın, başlangıç ve bitiş tarihi, ders ve konu filtreleri ile sayfalar. Gelecek tarihli planları içermez. Hiç kayıt olmaması ve filtreyle sonuç bulunmaması ayrılır. Detay ekranında plan ve çalışma bilgileri gösterilir. Kaynaklar `views/history/index.php`, `views/history/detail.php`, `src/Controllers/HistoryController.php` ve `src/Repositories/HistoryRepository.php`.

**Öneri.** En yeni anlaşılır kayıtlar tarih, ders, konu, durum, hedef ve gerçekleşen süreyle listelenir. Geçerli filtreler görünür, filtreyi temizleme erişilebilir olur. Detaydan dönüşte seçili filtreler ve sayfa korunur. Mevcut detay bağlantısının `/gecmis` adresine döndüğü dikkate alınarak bağlamı koruma geliştirme işidir. Başlangıçtan önceki bitiş tarihi alan yanında açıklanır. Boş geçmiş ilk planı eklemeye, sonuçsuz filtre filtre temizlemeye yönlendirir.

**Kabul senaryoları**

- Tarih ve ders filtresi uygulanır, bir kayıt açılır ve dönüşte aynı filtre ve sayfa korunur.
- Geçersiz tarih aralığı anlaşılır hata verir. Sıfır sonuç ile henüz kayıt bulunmaması ayrı mesaj alır.
- Detay yetkisiz veya bulunmayan kayıt için bilgi sızdırmadan uygun hata ekranına gider.

## Ana sayfa ve hata ekranları

**Mevcut durum.** `views/home.php` uygulamanın günlük plan ve ilerleme amacını anlatır, giriş ve kayıt bağlantılarıyla örnek plan gösterir. `views/errors/403.php`, `404.php` ve `405.php` kısa açıklama ve ana sayfaya dönüş bağlantısı içerir. `public/index.php` 500 durumunu ele alır. Ayrı bir `views/errors/500.php` şablonu mevcut değildir.

**Öneri.** Ana sayfa ilk ziyarette çalışma planı, haftalık özet ve konu takibini kısa bir anlatımla gösterir. Örnek planın kurgu olduğu açıkça belirtilir. “Gününü planla, çalışmanı takip et” metninin yanında “Kayıt ol” ve “Giriş yap” eylemleri yer alır. Giriş yapmış kullanıcı kendi rolüne uygun ana ekrana yönlenebilir.

Hata sayfaları başlık, kısa açıklama ve güvenli dönüş sunar. 403 için “Bu sayfaya erişim yetkin yok veya formun süresi dolmuş olabilir” ve uygun ana ekrana dönüş önerilir. 404 için “Aradığın sayfayı bulamadık” ve ana ekrana dönüş gösterilir. 405 için “Bu işlem bu şekilde yapılamıyor” ve önceki güvenli sayfaya dönüş sunulur. 500 için “Bir sorun oluştu. Lütfen daha sonra tekrar dene” mesajı, güvenli ana sayfa bağlantısı ve hata ayrıntılarını kullanıcıya göstermeyen bir sunucu kaydı önerilir. İşlem sonucu belirsizse tekrar göndermeden önce kaydın kontrol edilmesi belirtilir.

**Kabul senaryoları**

- Ziyaretçi uygulamanın amacını, örnek içeriğin niteliğini ve giriş ile kayıt yollarını klavyeyle bulur. Giriş yapmış öğrencinin ve yöneticinin dönüş bağlantıları kendi yetkilerine uygun yere gider.
- 403, 404 ve 405 yanıtları uygun durum kodunu korur, açıklama ve çalışan dönüş yolu sunar. Süresi dolmuş formdan yenilenmiş bir form açılabilir.
- Sunucu hatasında 500 kodu korunur, parola veya teknik ayrıntı gösterilmez ve kullanıcı güvenli dönüşe erişir. Başarısız bir kayıt başarılı gösterilmez.

## Giriş, kayıt ve profil

**Mevcut durum.** Kayıtta ad, e-posta, parola ve öğrenci türü alınır. Giriş hata ve deneme sınırı mesajları gösterebilir. Profilde ad, öğrenci türü ve mevcut parola doğrulamasıyla parola değişikliği bulunur. E-posta salt okunurdur. Kaynaklar `views/auth`, `views/profile/index.php`, `src/Controllers/AuthController.php` ve `src/Controllers/ProfileController.php`.

**Öneri.** Giriş ve kayıt formları kısa alan sırası, görünür etiketler ve alan yanındaki hatalarla sunulur. Parola gösterme kontrolü isteğe bağlı yardımcıdır, JavaScript kapalıyken parola alanı çalışır. Profilde kişisel bilgiler ve parola bölümü ayrılır. Başarılı kayıt girişe yönlendirir. Parola hatası veya deneme sınırı açıkça gösterilir, parola değerleri hata sonrasında yeniden doldurulmaz.

**Kabul senaryoları**

- Kayıtta geçersiz e-posta ve eksik öğrenci türü açıkça işaretlenir. Başarılı kayıt giriş sayfasına ulaşır.
- Hatalı giriş ve bekleme süresi mesajları klavyeyle erişilir. İşlem sırasında eylem durumu görünür.
- Profil güncellemesi ve yanlış mevcut parola senaryosunda doğru sonuç gösterilir, e-posta düzenlenebilir gibi sunulmaz.

## Yönetici

**Mevcut durum.** `/yonetim` sınav türü ve aramayla dersleri listeler, sayfalar ve seçilen dersin konularını gösterir. Ders ve konu ekleme, düzenleme ve etkinlik durumunu değiştirme formları vardır. Kaynaklar `views/admin/index.php`, `views/admin/form.php`, `views/admin/toggle.php` ve `src/Controllers/AdminController.php`.

**Öneri.** Önce TYT veya AYT ile ders listesi gösterilir, seçilen dersin konuları ikinci bölümde açılır. Mobilde bu iki bölüm sıralı sunulur. Ders veya konu düzenleme formunda ad ve sıra alanları ile ilgili hata birlikte görülür. Aktif ve pasif durum metinle ifade edilir. Pasifleştirme öncesinde etkisi açıkça anlatılır ve onay istenir. Başarılı işlem seçili ders ve sınav türünde kalır. Arama bağlamını korumak ayrıca uygulanır. Başka kullanıcının verilerine erişim veya katalog dışı yönetim bu ekin kapsamına dahil değildir.

**Kabul senaryoları**

- Yönetici ders ve konu ekler, ad veya sıra hatasında girdi ve alan hatası korunur. Aynı ad reddi açıkça görünür.
- Pasifleştirme iptalinde değişiklik olmaz. İşlem tamamlandığında ilgili kayıt seçili bağlamda pasif görünür.
- Dar ekranda ders seçimi ve konu yönetimi klavyeyle tamamlanır. Sonuç bulunmayan arama ile henüz ders bulunmaması farklı eylemler sunar.
- Öğrenci yönetici rotasına erişemez. Yetki hatası ve bulunamayan sayfa anlaşılır geri dönüş sunar.

## Ortak doğrulama sınırı

Bu belge davranış ve kabul hedeflerini tarif eder. Önerilen ekranlar henüz uygulanmadı. Uygulama aşamasında JavaScript açık ve kapalı akışlar, klavye odağı, ekran okuyucu duyuruları, dar ve geniş ekran, yükleme ve ağ hatası, rol yetkileri ve veri bütünlüğü test edilmelidir. Görsel tasarım değerlendirmesi ayrıca yapılır.
