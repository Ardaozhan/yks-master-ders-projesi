# Güncel yol haritası

[Öğrenci öncelikli geliştirme planı ve inceleme](docs/redesign/student-first.md) · 26 Aralık 2026

Öğrenci soru, video, konu ve sınav çalışmalarını süre zorunluluğu olmadan kaydeder, gelişimini yorumlar ve tekrarını izler. Öğrenci onay verirse sınıf danışmanı katılım sonrası çalışma özetlerini izler. S7 görüşmeleri ve pilot ertelendi.

## Arayüz yenilemesi · 26 Aralık 2026

Öğrenci günlüğünde soru, video, konu ve deneme sayıları birlikte gösterilir. Hızlı giriş mevcut günlük doğrulamasını ve kayıt anahtarını kullanır. Günlük grafik seçili haftayı gösterir. Haftam, gelişim, denemeler, yanlış defteri ve danışmanın sınıf raporu yenilendi. Sınıf raporunda kayıt girmeyen öğrenciler filtrelenebilir.

Three.js pengueni ayrı yüklenir. Hareket azaltmada sabit kalır. Veri tasarrufunda ve WebGL kullanılamadığında günlük, karakter olmadan kullanılabilir. Yerel tarayıcıda masaüstü ve mobil genişliklerde günlük, kayıt, rapor ve sınıf ekranları kontrol edildi. Bu çalışma gerçek öğrenci pilotunu veya fiziksel cihaz testini kapsamaz.

- [x] SC-6 — Öğrenci dakika girmeden soru, video ve konu kaydı oluşturur, düzenler ve günlük, haftalık, geçmiş toplamlarını doğrular.

**S1 teknik durumu** — [Günlük testleri](tests/LearningTest.php) ve [form davranışları](frontend/student.test.js) geçti. Günlük yerel tarayıcıda kontrol edildi. Öğrenci kabulü açık.

- [x] SC-7 — Öğrenci kişisel hedef ve ders hedefi belirler, kitabını veya video serisini tekilleştirir, ilerlemeyi günceller ve kaynağa bağlı geçmişi arşivleme sonrasında da görür.

**S2 teknik durumu** — [Kitaplık ve hedef testleri](tests/LibraryTest.php), iki öğrenci hesabında yetki sınırları, haftalık hedef hesabı ve geçmiş koruması doğrulandı.

- [x] SC-8 — Öğrenci TYT, AYT ve branş denemelerini bölüm bazında kaydeder, eksiklerini tamamlar ve karşılaştırılabilir netleri günlük pratikten ayrı izler.

**S3 teknik durumu** — [Kılavuz doğrulaması ve kurallar](docs/redesign/exams.md), [sunucu testleri](tests/ExamTest.php) ve [form testleri](frontend/exams.test.js) tamamlandı. Denemeler yerel önizlemede açık. Görsel kabul ve öğrenci pilotu yapılmadı.

- [x] SC-9 — Öğrenci yanlış veya boş sorusunu konuya ve denemeye bağlar, özel fotoğraf ekler, tekrar tarihini seçer ve önceki çözümleri koruyarak yeni sonuç kaydeder.

**S4 teknik durumu** — [Yanlış defteri](docs/redesign/mistakes.md), [sunucu testleri](tests/MistakeTest.php) ve [form testleri](frontend/mistakes.test.js) yerel önizlemede doğrulandı. Ayrı öğrenci hesaplarında fotoğraf erişimi ve tekrar geçmişi sınandı. Görsel kabul ve öğrenci pilotu açık.

- [x] SC-10 — Öğrenci 7 ve 30 günlük gelişimini önceki dönemle karşılaştırır, dayanak kayıtları açar, video ve tekrar önerilerini erteleyip kapatabilir.

**S5 teknik durumu** — [Gelişim raporu](docs/redesign/growth.md) ve [testler](tests/GrowthTest.php) tamamlandı. Kaynak bağlantıları, öneri tercihleri, dönem sınırları ve eksik sonuçlar kontrol edildi. Görsel kabul ve öğrenci pilotu açık.

- [x] SC-11 — Öğrenci kayıtlarını hızlı girer, önceden sakladığı kodla hesabını kurtarır, kendi verilerini indirip hesabını silebilir. Mobil günlük sözleşmesi ve geçişler teknik testlerden geçer.

**S6 teknik durumu** — [Ürün kalitesi](docs/redesign/quality.md), [API v1](docs/redesign/mobile-v1.md) ve [hesap testleri](tests/StudentAccessTest.php) yerel önizlemede doğrulandı. Tarayıcı, gerçek cihaz ve öğrenci kabulü açık. [S7 hazırlığı](docs/redesign/pilot.md) tamamlandı. Henüz katılımcı gözlemi yok.

- [ ] SC-12 — Beş öğrenciyle görevler ve 12 öğrenciyle 14 günlük pilot ölçülür. Veri bütünlüğü ile kullanılabilirlik doğrulanır ve öğrenci kabulü belgelenir.

**S7 teknik durumu** — [Görev provası](tests/PilotFlowTest.php) ve [ölçüm aracı](tools/pilot.py) yerelde doğrulandı. 445 PHP, 19 JavaScript ve 11 raporlama testi geçti. [Gerçek gözlemler](docs/redesign/pilot.md), cihaz ve erişilebilirlik incelemesi açık. Görüşme ve pilot ertelendi.

**Kurum geliştirmesi · 26 Aralık 2026** — [Danışman hesabı ve sınıf raporları](docs/redesign/institutions.md) yerel önizlemede. Öğrenci kabulü açık kalırken kurum geliştirmesi kullanıcı kararıyla başladı.

- [x] SC-13 — Danışman kendi sınıfını oluşturur. Öğrenci tek kullanımlık daveti kontrol edip paylaşımı onaylar. İki taraf da bağlantıyı sonlandırabilir.

- [x] SC-14 — Danışman kendi öğrencilerinin son 7 ve 30 günlük özetlerini ve sınıfın konu dağılımını görür. Kişisel içerik ve önceki kayıtlar korunur.

[Entegrasyon testleri](tests/InstitutionTest.php) iki kurum ve üç danışmanla çalıştırıldı. Yedekten geri yükleme ve 009 geçişi, 486 PHP, 19 JavaScript, 11 Python testi ve 144 PHP dosyasında sözdizimi kontrolü geçti. Gerçek kurum dağıtımı yapılmadı.

Öğrenci çalışma sırası S1–S7 belgesinde. Aşağıdaki F1–F7 kayıtları önceki kararları ve yapılan işlerin kanıtlarını korur. Yeni sırayla çelişen hedefler güncel değildir.

[Ürün ve geliştirme planı](docs/redesign/plan.md) · [Ekran akışları](docs/redesign/flows.md) · [Öğrenci görüşme rehberi](docs/redesign/pilot.md)

# YKS MASTER geliştirme planı

Durum — 26 Aralık 2026 tarihinde Arda tarafından onaylandı. Öğrencinin plan, çalışma, deneme ve tekrar akışını geliştirmek ilk pilotun hedefidir. Dış yayın ayrı karara bağlıdır.

İlk pilot için tek geliştiriciyle testler dahil yaklaşık 31–49 kişi-gün öngörülür. Bu bir takvim taahhüdü değildir.

Öğrencinin çalışmasını güvenle planlayıp kaydetmesini, deneme sonucundan tarihli tekrar oluşturmasını ve tekrar sonrasında yeniden deneme sonucunu izlemesini sağlamak.

## Başarı ölçütleri

- [ ] SC-1 — Öğrenci akışları mobil ve masaüstünde, hata ve klavye durumlarıyla tamamlanır.
- [ ] SC-2 — İzole testler kullanıcı yetkilerini, veri bütünlüğünü ve geri yüklemeyi doğrular.
- [x] SC-3 — Tek Bugün örnek karesi Arda tarafından onaylanır.

- [ ] SC-4 — Öğrenci çalışmasını veri kaybı olmadan kaydedip kalan süreyi taşıyabilir ve deneme sonucundan tarihli tekrar oluşturabilir.

- [ ] SC-5 — Beş öğrenciden en az dördü görevleri yardımsız tamamlar. 12 kişilik pilotta en az sekiz öğrenci iki haftanın her birinde çalışmasını kaydeder, en az altısı denemeden tekrar oluşturur ve en az dördü tekrarı tamamlayıp yeni sonuç girer.

## Tasarım çerçevesi

Mobil öncelikli çalışma ajandası. Mevcut #1e5aa8, #174a8b ve #f08a24 paleti korunur. Hareket azaltma tercihi desteklenir. Giriş ve kayıtta uydurma istatistik kullanılmaz.

Krem veya bej zeminle ince serif, tek italik ve turuncu birleşimi, küçük harf etiket, ince üst şerit, yuvarlak kart, gölge, gradyan, glassmorphism, daire ikon, emoji, kenar renk şeridi ve boş sayfa kullanılmaz.

## Fazlar

### F1 — Mevcut sürümü koruma ve test tabanı

Durum — 26 Aralık 2026 tarihinde teknik doğrulama tamamlandı. [F1 sonuçları](docs/redesign/baseline.md). Öğrenci görüşmeleri F6 başına alındı.

- [x] F1-1 — Ders teslimi ve çalışma kopyası ayrılır, izole test sonuçları ve mevcut teknik davranış kaydedilir. Kanıt türü review.
- [x] F1-2 — Yedek ayrı veritabanına geri yüklenir. Kanıt türü review.
- [x] F1-3 — Başlangıç kataloğundaki ders ve konuların kapsamı, tekrarları ve eksik konu durumunda izlenecek yol doğrulanır. Kanıt türü review.

### F2 — Bugün tasarım kararı

Durum — [Tek örnek kare](docs/redesign/today-390x844.png) ve [tasarım incelemesi](docs/redesign/today.md) hazır. Arda 26 Aralık 2026 tarihinde bu yönde ilerlenmesini onayladı.

- [x] F2-1 — 390x844 tek örnek kare hazırlanır ve diğer ekranlardan önce Arda onaylar. Kanıt türü review.
- [x] F2-2 — Palet, erişilebilirlik ve hareket kuralları gözden geçirilir. Kanıt türü review.
- [x] F2-3 — Öğrenci görevleri ve tek kare bulguları tasarım kararına bağlanır. Kanıt türü review.

### F3 — Günlük çalışma akışı

Durum — Günlük akış uygulandı. 26 Aralık 2026 tarihinde izole yeni kurulum ve F1 geçişi doğrulandı. PHP test paketi 170, ajanda testleri 4 başarılı kontrol verdi. Masaüstü ve mobil görsel inceleme yapılmadı.

Arda’nın talebiyle F5 kapsamında planlanan giriş, kayıt, çıkış ve tanıtım ekranları öne alındı. `/tanitim#ornek` örnek verilerle 45 dakikalık bir hedefin nasıl taşındığını gösterir. WebGL 2 bulunmadığında, veri tasarrufunda veya azaltılmış harekette standart form kullanılabilir.

- [ ] F3-1 — PHP SSR, ortak tasarım sistemi, mobil ve masaüstü plan formu ve günlük özet tamamlanır. Kanıt türü review.
- [x] F3-2 — JavaScript kapalıyken plan işlemleri çalışır; HTML ve API ortak doğrulama ve güvenli durum kurallarıyla test edilir. Kanıt türü review.
- [x] F3-3 — İlk kullanım atlanabilir; hedef ders ve müsait zaman girilebilir. Hızlı plan, plansız ve katalog dışı çalışma ile çoklu oturumlar kaydedilir. Kanıt türü review.
- [x] F3-4 — 45 dakikalık hedefin 20 dakikası kaydedildikten sonra kalan 25 dakika yarına taşınır; tarih, silme ve duruma dönüşte geçmiş korunur. Sürümlü geçiş ve API uyumu sınanır. Kanıt türü review.

### F4 — Hafta, konular ve geçmiş

Durum — planlandı. Tahmini emek 10–15 kişi-gün.

- [ ] F4-1 — Özet toplamları ve ilgili güne geçiş doğrulanır. Kanıt türü review.
- [ ] F4-2 — Katalog, konu ilerlemesi, geçmiş filtreleri ve detaydan dönüş doğrulanır. Kanıt türü review.
- [ ] F4-3 — Haftalık kapasite ve isteğe bağlı soru, doğru, yanlış ve boş kaydı bulunur. Branş denemesinden hata nedeni ve konuya bağlı tarihli tekrar ve yeniden denemeye geçilir. Kanıt türü review.
- [ ] F4-4 — Öneri gerekçesi ve kapasitesi görünür, öğrenci öneriyi reddedebilir. Kanıt türü review.

### F5 — Hesap ve yönetim

Durum — planlandı. Tahmini emek 3–5 kişi-gün.

- [ ] F5-1 — Ana sayfa, kayıt, giriş, profil, parola, yönetim ve hata ekranları ve rol sınırları doğrulanır. Kanıt türü review.
- [ ] F5-2 — Hesap ve yönetim akışlarında erişilebilirlik ve rol sınırları kontrol edilir. Kanıt türü review.

### F6 — Pilot ve kalite

Durum — planlandı. Tahmini emek 4–7 kişi-gün.

- [ ] F6-1 — İzole regresyon, kullanıcı testi, performans ve erişilebilirlik raporlanır; tarayıcı ve görsel inceleme yalnız açık izinle yapılır. Kanıt türü review.
- [ ] F6-2 — Geçiş ve veriyle geri dönüş ayrı ortamda denenir. Kanıt türü review.
- [ ] F6-3 — Beş kişilik görev testi ve 12 öğrenciyle 14 günlük kapalı pilotun ölçümleri ve düzeltmeleri raporlanır. Kanıt türü review.
- [ ] F6-4 — Beş öğrenciden en az dördü görevleri yardımsız tamamlar. 12 kişilik pilotta en az sekiz öğrenci iki haftanın her birinde çalışmasını kaydeder, en az altısı denemeden tekrar oluşturur ve en az dördü tekrarı tamamlayıp yeni sonuç girer. Kanıt türü review.

- [ ] F6-5 — Pilot öncesinde beş öğrenciyle keşif yapılır. Korunan F1 sürümündeki başlangıç ölçümü ile yeni sürümün görev sonuçları ayrı raporlanır. Kanıt türü review.

### F7 — Dış yayına hazırlık

Durum — planlandı. Dış yayın kararı verilirse ayrıca tahmin edilir.

- [ ] F7-1 — Yayın kararı verilirse hesap kurtarma ve kişisel veri süreçleri değerlendirilir. Kanıt türü review.
- [ ] F7-2 — TLS, işletim, dağıtım, sağlık, otomatik yedek ve geri yükleme doğrulanır. Kanıt türü review.
- [ ] F7-3 — API sözleşmesi, sürüm ve dağıtım yönergeleri hazırlanır. Kanıt türü review.

## Katalog kapsamı

Kararlar onaylandı. in kapsamda, later koşula bağlı ertelenmiş demektir.

| Kalem | Karar | Faz | Gerekçe |
|---|---|---|---|
| WEB-UX-01 | in | F3 | Akış kalitesi için: Implement responsive layouts across mobile, tablet, and desktop |
| WEB-A11Y-01 | in | F6 | Akış kalitesi için: Meet WCAG 2.2 Level AA contrast, landmarks, and text alternatives |
| WEB-A11Y-02 | in | F6 | Akış kalitesi için: Support full keyboard navigation and visible focus indicators |
| WEB-UX-02 | later | — | Genel sayfa indeksleme hedefi netleşince. |
| WEB-UX-03 | later | — | Sosyal paylaşım hedefi netleşince. |
| WEB-DEL-01 | later | — | İndeksleme hedefi netleşince. |
| WEB-PERF-01 | in | F6 | Akış kalitesi için: Meet Core Web Vitals thresholds for LCP, INP, and CLS |
| WEB-UX-04 | in | F3 | Akış kalitesi için: Validate form inputs client- and server-side with accessible errors |
| WEB-UX-05 | in | F5 | Akış kalitesi için: Serve custom 404 and 500 error pages with accurate status codes |
| WEB-PRV-01 | later | — | Zorunlu olmayan çerez ya da analiz eklenirse. |
| WEB-PRV-02 | in | F7 | Yayın kararı verilirse: Publish KVKK Aydınlatma Metni and cookie disclosure |
| WEB-BAS-01 | in | F5 | Akış kalitesi için: Provide favicon set and Web App Manifest metadata |
| WEB-SEC-01 | in | F7 | Yayın kararı verilirse: Configure HTTP security headers including CSP and HSTS |
| WEB-SEC-02 | in | F7 | Yayın kararı verilirse: Enforce HTTPS with valid TLS certificate and HTTP redirect |
| WEB-DEL-02 | in | F7 | Yayın kararı verilirse: Configure custom domain DNS, reproducible builds, and rollback |
| WEB-OPS-01 | in | F7 | Yayın kararı verilirse: Automate off-site backups for CMS, database, and uploaded media |
| WEB-QUA-01 | in | F6 | Akış kalitesi için: Verify rendering and core flows across Baseline modern browsers |
| WEB-DOC-01 | in | F7 | Yayın kararı verilirse: Document environment variables, domain access, and deploy steps |
| API-SEC-01 | in | F5 | Akış kalitesi için: Enforce strong authentication and Argon2id/bcrypt password hashing |
| API-SEC-02 | in | F3 | Akış kalitesi için: Enforce object- and function-level authorization on every route |
| API-SEC-03 | in | F3 | Akış kalitesi için: Validate all inputs with strict schemas and payload size limits |
| API-SEC-04 | in | F3 | Akış kalitesi için: Prevent mass assignment and excessive data exposure via DTOs |
| API-SEC-05 | in | F6 | Akış kalitesi için: Review endpoints against OWASP API Security Top 10 risks |
| API-SEC-06 | in | F7 | Yayın kararı verilirse: Apply rate limiting and quotas on auth and public endpoints |
| API-SEC-07 | in | F1 | Akış kalitesi için: Store secrets and environment config outside source control |
| API-SEC-08 | in | F7 | Yayın kararı verilirse: Restrict CORS to explicit trusted origins, methods, and headers |
| API-SEC-09 | in | F7 | Yayın kararı verilirse: Require TLS in transit and enforce strict Content-Type checks |
| API-BAS-01 | later | — | Mevcut istemciler korunarak API hata sözleşmesi sürüm kararıyla ele alınır. |
| API-BAS-02 | in | F7 | Yayın kararı verilirse: Define an explicit API versioning and breaking-change strategy |
| API-PERF-01 | in | F7 | Yayın kararı verilirse: Paginate collection endpoints with default and maximum limits |
| API-OPS-01 | in | F7 | Yayın kararı verilirse: Emit structured JSON logs with correlation IDs and PII redaction |
| API-OPS-02 | later | — | Çok bileşenli bağımlılık veya ölçülen ihtiyaç oluşursa. |
| API-OPS-03 | in | F3 | Çalışma oturumları ve veri geçişi öncesinde sürümlü şema geçişleri. |
| API-OPS-04 | in | F7 | Yayın kararı verilirse: Expose liveness and readiness health check endpoints |
| API-OPS-05 | in | F7 | Yayın kararı verilirse: Automate encrypted database backups and verify restore drills |
| API-DOC-01 | in | F7 | Yayın kararı verilirse: Maintain an accurate OpenAPI specification and contract tests |
| API-PRV-01 | in | F7 | Yayın kararı verilirse: Implement KVKK personal data deletion, export, and retention rules |

## Kapsam daraltma

Efor aşılırsa atlanabilir başlangıç soruları, yanlış nedeni ve soru ayrıntıları ile otomatik sıralama ertelenebilir. Tarihli tekrar ve yeniden sonuç dahil temel döngü, kayıt koruma ve güvenlik korunur. Değişiklikler uygulama öncesinde bu belgeye ve proje durumuna işlenir.

## Daha sonra

Sayaç, tam deneme trendleri ve ileri öneriler. Kurum tarafında öğretmenin takip listesi, ödev, toplu deneme aktarımı ve görüşme raporları sırada.

## Sonraki adım

Kurum danışmanı için takip listesini geliştirmek, ardından ödev ve toplu deneme aktarımına ilerlemek. S7 görüşmeleri ve pilot Arda kararıyla ertelendi. Gerçek cihaz ve öğrenci kabulü açık.

<!-- proje:evidence:start -->
## Phase criterion evidence

- F1 / F1-1: open; passes=true; evidence=docs/redesign/baseline.md — 91 dosya eşleşti, 141 kontrol geçti, taşıma ve sıfırlama üç aşamada ölçüldü.; verified_by=verify.py (otomatik)
- F1 / F1-2: open; passes=true; evidence=docs/redesign/baseline.md — MariaDB geri yükleme, 7 tablo ve özdeş SQL çıktısı.; verified_by=verify.py (otomatik)
- F1 / F1-3: open; passes=true; evidence=docs/redesign/baseline.md — TYT 10/50 ve AYT 7/38, yinelenen konu ve konusuz ders yok.; verified_by=verify.py (otomatik)
- F2 / F2-1: open; passes=true; evidence=docs/redesign/today-390x844.png gösterildikten sonra Arda devam et dedi.; verified_by=Arda
- F2 / F2-2: open; passes=true; evidence=docs/redesign/today.md — Palet kontrastı, hareket tercihi, odak ve metin büyütme kuralları gözden geçirildi.; verified_by=Codex
- F2 / F2-3: open; passes=true; evidence=docs/redesign/today.md — Beş görev tek kareyle eşleştirildi, süre hesapları kontrol edildi.; verified_by=Codex
- F3 / F3-1: open; passes=false
- F3 / F3-2: open; passes=true; evidence=HTTP ile JS gerektirmeyen plan formu, durum ve API yolları. StudyFlowTest, ApiTest ve PlanRepositoryTest.; verified_by=tests/run.php
- F3 / F3-3: open; passes=true; evidence=StudyFlowTest tercih, serbest plan, plansız çalışma ve PlanRepositoryTest çoklu oturum testleri.; verified_by=tests/run.php
- F3 / F3-4: open; passes=true; evidence=45/20/25 dk, çift gönderim, silme, önceki durum ve F1 yedeğindeki tarih, süre, notların korunması.; verified_by=tests/run.php ve izole MariaDB deneyi
- F4 / F4-1: open; passes=false
- F4 / F4-2: open; passes=false
- F4 / F4-3: open; passes=false
- F4 / F4-4: open; passes=false
- F5 / F5-1: open; passes=false
- F5 / F5-2: open; passes=false
- F6 / F6-1: open; passes=false
- F6 / F6-2: open; passes=false
- F6 / F6-3: open; passes=false
- F6 / F6-4: open; passes=false
- F6 / F6-5: open; passes=false
- F7 / F7-1: open; passes=false
- F7 / F7-2: open; passes=false
- F7 / F7-3: open; passes=false
<!-- proje:evidence:end -->
