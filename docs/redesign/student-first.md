# YKS MASTER | Öğrenci ürün planı

26 Aralık 2026 · Revizyon 2 · Bireysel öğrenci öncelikli
[Uygulama takibi](../../PROJECT.md) · [Önceki kararlar](plan.md) · [Teknik başlangıç](baseline.md)

## Ürün kararı

Öğrenci üç soruyu yanıtlayabilmeli. Bugün ne yaptım? Nerede gelişiyorum? Bir sonraki çalışmada neye dönmeliyim? Ders, konu ve tarihe bağlanan öğrenci kayıtları bu üç sorunun ortak kaynağı. Gün planı, çalışma dakikası ve takvim isteğe bağlı yardımcı araçlar.

**S1 uygulama kaydı** — 26 Aralık 2026. Günlük, hafta ve geçmiş akışları yerel önizlemede. [Veri geçişi](../../database/migrations/002_learning_log.sql), [kayıt ve toplam testleri](../../tests/LearningTest.php), [form testleri](../../frontend/student.test.js). Soru veya konu için listeden seçim ya da serbest başlık gerekir. Videoda tek başına ad yeterlidir. S1 teknik doğrulaması, öğrenci pilotu ve tarayıcı incelemesinden ayrı tutulur.

**S2 uygulama kaydı** — 26 Aralık 2026. [Hedefler ve kitaplık](../../tests/LibraryTest.php) yerel önizlemede. [Üçüncü veri geçişi](../../database/migrations/003_student_library.sql) daha önceki serbest kaynak adlarını değiştirmez. Kaynakta tamamlanan sayfa, test veya video sayısı öğrencinin bildirimine dayanır. Günlük soru adedi farklı bir ölçüdür. Güncel ders hedefleri yalnız içinde bulunulan haftayla karşılaştırılır. Önceki haftalara bugünkü hedef uygulanmaz. Kaynak arşivlenirse eski kayıtlar bulunur, yeni kayıt bağlanamaz. Tanıtımda örnek soru dağılımı ve haftalık özet kullanılır. Kapak için üç ekran boyutu ve bir günlük görsel önbelleği vardır. Tarayıcı hız ölçümü yapılmadı.

**S3 uygulama kaydı** — 26 Aralık 2026. [Denemeler ve resmî kılavuz kontrolü](exams.md) yerel önizlemede. Tam TYT, AYT test grupları ve değişken uzunlukta branş denemeleri kaydedilebilir. Eksik bölümler sonradan tamamlanabilir. Net geçmişi aynı tür, kural yılı ve uzunlukla sınırlıdır. Denemeler günlük ve haftalık görünümde ayrı sayılır. [Sunucu testleri](../../tests/ExamTest.php) ve [anlık hesap testleri](../../frontend/exams.test.js) geçti. Görsel kontrol ve pilot açık.

**S4 uygulama kaydı** — 26 Aralık 2026. [Yanlış defteri](mistakes.md) yerel önizlemede. Denemeden soru ekleme, konu ve hata nedeni filtreleri, özel fotoğraf, tekrar tarihi ve önceki çözümleri koruma doğrulandı. [PHP testleri](../../tests/MistakeTest.php) ve [form testleri](../../frontend/mistakes.test.js) geçti. Görsel kabul ve pilot açık.

**S5 uygulama kaydı** — 26 Aralık 2026. [Gelişim ve öneriler](growth.md) yerel önizlemede. 7 ve 30 günlük raporlar, önceki dönem, ders dağılımı, yanıtlama ve doğruluk, karşılaştırılabilir denemeler, video ve tekrar önerileri eklendi. [İki hesaplı testler](../../tests/GrowthTest.php) geçti. Gerçek önizleme sunucusunda geçici hesapla iki dönem de denendi. Görsel inceleme ve öğrenci kabulü açık.

**S6 uygulama kaydı** — 26 Aralık 2026. [Ürün kalitesi ve veri geçişi](quality.md) ile [mobil günlük sözleşmesi](mobile-v1.md) yerel önizlemede doğrulandı. Hesap kurtarma için önceden kod almak gerekir. [S7 görevleri ve pilot gözlem şablonları](pilot.md) hazırlandı. Gerçek cihaz, görsel ve klavye incelemesi, öğrenci görevleri ve pilot henüz yapılmadı.

**S7 uygulama kaydı** — 26 Aralık 2026. [Teknik görev provası](../../tests/PilotFlowTest.php) ve [gözlem aracı](pilot.md) hazır. Geçmişte video, öğretmen, konu ve kaynak aranabilir. Özetlerde işaretli soru sayısı ve ilgili kayıtlar açılır. Deneme sayfasından bağlı sorulara ulaşılır. Gerçek görev testi ve 14 günlük pilot başlamadı.

**Örnek öğrenci günü.** Ece TYT matematikte Problemler videosu izledi. Kitabından 30 soruya baktı, 21 doğru, 6 yanlış, 3 boş kaydetti. Ertesi gün aynı konuda başka bir kaynaktan yalnızca 20 soru girdi. Hafta toplamı 50 sorudur. Ayrıntısı bilinen 30 soru vardır. İşaretlenen 27 sorudaki doğruluk 21/27 olur. Diğer 20 sorudan başarı yüzdesi çıkmaz. Ece süresini bilmese de tüm kayıtlarını görür. Videoyu kaydetmesi konuyu otomatik olarak bitirmez.

## Başlangıç incelemesi

- Mevcut PHP uygulaması oturum, öğrenci yetkisi, ders kataloğu, çalışma geçmişi, tarih filtreleri, planlar ve süre kayıtlarını destekliyor. Bunlar korunacak. Eski katalog pasif olsa da geçmişi okunabilmeli.
- Mevcut ana ekran ile tanıtım metni dakikaları öne çıkarıyor. Eski tasarım onayı görsel dil için bir referans. Yeni ana sayfa hiyerarşisi ve yeni görevler ayrıca değerlendirilmeli.
- Başlangıç kataloğunun güncel kapsamı doğrulanmadı. Eksik konu için serbest başlık sunulacak. Katalogdaki tamamlanma oranı sınava hazır olma yüzdesi olarak sunulmayacak.
- Eski yönetici kataloğu düzenliyor. Kurum, öğretmen, sınıf ve yetki ilişkisi henüz yok. Kişisel kayıtlara yönetici erişimi açılmayacak.
- İlk teknik ölçümde tanıtım ve öğrenci kapağında aynı 563.296 baytlık görsel kullanılıyordu. Yerel kaynak yanıtında açık bir önbellek süresi yoktu. Tarayıcı açılış süresi bilinmiyor.

## Ekranlar ve akış

| Ekran | İlk karar | İkinci adım |
|---|---|---|
| Bugün | Soru, video veya konu ekle | Günün kayıtlarını düzelt, istersen plan aç |
| Geçmiş | Gün, ders veya konudan kayıt bul | Kaynak, yanlış, video ve notlara dön |
| Hafta | Hacim ve doğruluğu ayrı gör | Gün ve derse in, önceki dönemle karşılaştır |
| Konular | Dersi ve eksik konuyu seç | Çalışma geçmişi, ilgili videolar, tekrarlar ve durum |
| Denemeler | Branş veya tam deneme gir | Yanlışını konuya bağla, tekrar ve yeniden ölçüm oluştur |
| Kitaplık | Kitap, test, video veya kişisel not bul | Kaldığın yeri aç veya kaynağa kayıt ekle |
| Profil | Alan, hedef, çalışma tercihleri ve gizlilik | Dışa aktarım, hesap ve cihaz ayarları |

Mobilde en sık dört işlev doğrudan erişilir kalır. Yeni bölümleri eklerken menüyü büyütmeden görev sıklığıyla yeniden grupla. Her görev klavyeyle ve temel HTML formuyla tamamlanabilir olmalı. Geri dönüşte seçili gün ve konu korunmalı.

## Teslim sırası

Tahminler tek geliştirici için başlangıç aralıklarıdır. Öğrenci görüşme süreleri ve pilotun 14 takvim günü ayrıca planlanır. Her aşamada eklenen kayıtlar düzenlenebilir, silinebilir ve yalnız sahibine görünür olmalı. Sonraki aşamaya geçerken önceki doğrulamalar da çalıştırılır.

| Sıra | İş ve kapsam | Çıkış ölçütü | Efor |
|---|---|---|---|
| S1 | Günlük kayıt, konu veya serbest başlık, soru adedi, isteğe bağlı doğru/yanlış/boş, kitap veya test, video adı, öğretmen, bağlantı, konu çalışması, not ve isteğe bağlı süre. Gün, hafta, geçmiş. | Örnek gün dakika girmeden kaydedilir. Aynı gönderim iki kez sayılmaz. Düzeltme ve silme tüm toplamları yeniler. Eski süre kayıtları korunur. | 4–7 gün |
| S2 | Kişisel hedef ve kaynaklar. Alan, sınav yılı, üniversite, bölüm, sıralama ve ders hedefleri. Kitap, baskı, sayfa, test, video dizisi, kaldığı yer, özel not ve konu eşleştirmesi. | Aynı kitap iki kez sayılmaz. Kaynağı arşivlemek çalışmaları silmez. Hedefler değiştirilebilir, ilk kullanım atlanabilir. | 4–6 gün |
| S3 | Branş ve tam TYT/AYT denemeleri. Yayın, tarih, bölüm bazlı doğru/yanlış/boş ve net, geçmiş karşılaştırması. | Kullanılacak sınav kuralları ve yılın resmi kılavuzu kaydedilip doğrulanır. Eksik bölümler işaretlenir. Deneme soruları günlük pratikle iki defa toplanmaz. | 5–8 gün |
| S4 | Yanlış defteri. Bilgi, dikkat, işlem, süre veya öğrenci açıklaması. Özel soru görseli, not, tekrar tarihi, yeniden çözüm ve aynı konudaki deneme bağlantısı. | Başka hesap dosyaya doğrudan erişemez. Dosya türü ve boyutu sınırlıdır. Öğrenci aynı yanlışı yeniden çözüp önceki sonucu korur. | 4–7 gün |
| S5 | Gelişim ve öneri. 7/30 günlük dönem, ders dağılımı, yanıtlama oranı, doğruluk, deneme trendi, video sonrası pratik ve geciken tekrar. | Her bulgu kaynak kayıtlara açılır. Eksik dağılım, yetersiz örnek ve karşılaştırılamayan sınav belirtilir. Öğrenci öneriyi erteleyebilir veya kapatabilir. | 4–7 gün |
| S6 | Ürün kalitesi. Katalog kontrolü, erişilebilirlik, performans, hızlı mobil giriş, hesap kurtarma, veri dışa aktarma ve silme, tanıtımın gerçek akışla uyumu, sürümlü mobil veri sözleşmesi. | Geri yükleme ve geçiş provası, iki hesapla izolasyon, klavye ve hata senaryoları tamam. Ölçülemeyen maddeler açık kalır. | 4–7 gün |
| S7 | Araştırma, öğrenci pilotu ve düzeltme. Beş görüşme ve görev testi, ardından 12 öğrenciyle 14 günlük pilot. | Aşağıdaki eşikler ölçülür. Kayıp veri, hatalı toplam, yetki ihlali veya temel görev engeli kalmaz. Başarısız ölçüt düzeltilir ve yeniden denenir. | 3–5 gün + pilot |

## Ölçüm ve veri kuralları

1. Soru toplamı çalışılan setteki soru sayısıdır ve boşları içerir. Sonuç varsa doğru + yanlış + boş toplamı setle aynı olmalı. Yalnız adedi girilen sette dağılım bilinmiyor. Eksik veri sıfıra çevrilmez. Birleştirilmiş doğruluk, doğru toplamının işaretlenen toplamına bölümüdür. Payda sıfırsa oran gösterilmez.
2. Bir video kaydı öğrencinin beyanıdır. Başlık zorunlu, kanal/öğretmen, bağlantı, not ve süre isteğe bağlı. Video sayısı izleme kaydı adedidir. Aynı videonun tekrar izlenmesi yeni çalışmadır. Sunucu öğrenci bağlantısını açmaz.
3. Konu çalışması ve tamamlanma ayrı tutulur. Bir konu için iki oturum iki çalışma sayılır. Tekil konu sayılacaksa kimlik bazında sayılır ve açıkça etiketlenir. Serbest başlık kendiliğinden kataloğa bağlanmaz.
4. Çalışma günü İstanbul yerel tarihidir. Geleceğe yalnız plan eklenebilir. Süre girilmezse bilinmiyor olarak kalır. Bir çalışma silinince ilgili toplamlar kayıttan yeniden hesaplanır.
5. Pratik sorusu ve deneme sonucu farklı ölçümlerdir. Net kuralı ve sınav yapısı sürümlenir. Puan veya sıralama tahmini için asılsız kesinlik üretilmez.
6. İlk öneri adayları aynı konudaki video sonrası pratik kaydı eksikliği ve öğrencinin seçtiği tekrar tarihi. Kayıt eksikliği, öğrencinin çalışmadığını kanıtlamaz. Dönem, adet ve gerekçe gösterilir.

## Mühendislik ve arayüz

- PHP ile sunucuda oluşturulan sayfalar, MariaDB, mevcut erişim kuralları ve işlem kilitleri korunur. S1 çalışma kaydına tür ve isteğe bağlı alan ekler. Mevcut tarih, konu, sahiplik ve geçmiş sorgularını kullanır. Önceki kayıtlar süre türünde kalır. Sınav bölümleri ve tekrar ilişkileri ayrı tablolara gider.
- Her değişiklikte hesap kimliği oturumdan alınır. Başka öğrenci kimliğiyle okuma, güncelleme ve silme başarısız olmalı. Form doğrulaması, CSRF, çıktıda kaçış, yinelenen istek ve bağlantı hatası test edilir. Notlar varsayılan olarak özeldir.
- Sürüm geçişi yalnız yedeği geri yüklenmiş kopyada ve yeni şemada sınanır. Yayın öncesi yazmayı durdur, tam yedek al, geri yüklenebilirliği ve satır toplamlarını denetle. Sorun halinde önceki kod ve veri kopyasına dön. Geçişten sonraki yeni kayıtları dışa aktarmadan yedekle ezme.
- Görsel yönü öğrencinin gerçek soru dağılımı, konu listesi ve kaynak geçmişi belirler. Büyük tanıtım görseli öğrenci çalışma alanını kaplamaz. Hareket yalnız yön değişimi ve kaydetme sonucunu anlatır. Azaltılmış hareket tercihi ve düşük bağlantı koşulu korunur.
- Tasarım briflerinde krem/bej zemin, ince serif ve turuncu birleşimi, tek italik, küçük harf etiket, ince üst şerit, kart yığını, gölge, gradyan, glassmorphism, daire ikon, emoji, kenar renk şeridi ve boş sayfa kullanılmaz.
- İlk panelde tanıtım fotoğrafı ve 3B paketi için sıfır istek hedeflenir. Tanıtımda ekran ölçüsüne uygun görsel, sürümlü statik kaynak önbelleği ve görünür alanda öncelik. Kişisel HTML önbelleğe alınmaz. Mobil hedefler LCP ≤2,5 sn, INP ≤200 ms ve CLS ≤0,1. Bunlar ölçülmüş sonuçlar değildir. Tarayıcı testi ayrıca izin gerektirir.
- Mobil istemci için içerik türleri, alan doğrulaması ve hata anlamları sunucuda ortak tutulur. S6 içinde kimlik doğrulama, çevrimdışı tekrar gönderim, sürüm çatışması ve sayfalama sözleşmesi belgelenir. İlk öğrenci sürümünde ayrı mobil uygulama yoktur.

## Kabul deneyi ve kurum geçişi

Beş öğrenciyle görüşmeler kullanıcı kararıyla pilot öncesinde yapılır. Başlangıç ölçümünü koru. Önce kendi kullandıkları yöntemle son çalışmalarını anlatsınlar. Sonra rehberlik olmadan soru kaydı, video bulma, yanlış düzeltme, denemeden tekrar ve haftalık yorum görevlerini denesinler. Her görevde en az 4/5 bağımsız başarı, basit soru kaydında ortanca en fazla 20 saniye, kritik veri hatasında sıfır hedeflenir. Kişisel içerik yerine görev sonucu, hata sınıfı ve süre kaydedilir.

14 günlük pilotta en az 8/12 öğrenci iki haftanın her birinde kayıt yapar, 6/12 öğrenci denemeden tekrar çıkarır, 4/12 öğrenci tekrar sonrası yeni sonuç kaydeder. Öğrenci tarafının kabulü gerçek gözlem, veri bütünlüğü ve kullanılabilirlik sonuçlarıyla belgelenir. Test kodu bu kanıtların yerini tutmaz.

**26 Aralık 2026 güncellemesi** — Kullanıcı kararıyla görüşmeler ve pilot ertelendi. Öğrenci kabulü açık. [Kurum geliştirmesi](institutions.md) sınıf ve danışman eşleştirmesi, öğrenci onayı, erişim iptali, sınıf konu özeti ve öğrenci raporlarıyla başladı. Danışman yalnızca öğrencinin bağlantı sonrasındaki çalışma özetlerini görür. Eski yönetici rolüne öğrenci takibi eklenmedi.

## Uygulama öncesi plan incelemesi

| Kontrol | Bulgu ve karar |
|---|---|
| İlk kullanım sürtünmesi | Tüm alanları zorunlu yapmak tekrar kullanımı zorlaştırır. İlk soruda konu veya başlık ve adet yeterli. |
| Yanıltıcı rapor | Toplam soru sayısı tek başına doğruluk vermez. Ayrıntısı bulunan soru adedi ayrıca gösterilir. |
| Geçmiş ve tekrar | Ayrı bir ikinci günlük aynı işi iki defa saydırabilir. S1 mevcut çalışma kayıtlarını genişletir. |
| Sıra | Öğretmen paneli, mobil uygulama ve otomatik öneri ilk teslimi geciktirir. Önce gerçek kayıt ve ölçüm. |
| Doğrulanabilirlik | Teknik sonuç ile öğrenme faydasını ayır. Süre ve pilot eşikleri aday hedeflerdir. Başarı, kullanıcı testi olmadan ilan edilmez. |

Karar — S1 uygulamaya hazır. İlk inceleme noktası kayıt, düzeltme, geçmiş ve hafta toplamlarının aynı örnek günle doğrulanmasıdır.
