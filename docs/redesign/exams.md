# Deneme sonuçları

26 Aralık 2026 · S3 · Öğrenci hesabı

Öğrenci Bugün sayfasında seçtiği tarih için deneme ekleyebilir. Denemeler menüsü kayıtları en son çözülenden başlayarak gösterir. Aynı gün çözülen denemelerde ekleme sırası kullanılır. Sonuç sayfasındaki fark, aynı grupta o tarihten önceki en yakın tam kayıtla hesaplanır. Öğrenci bu kaydı açıp karşılaştırmayı kontrol edebilir.

## 2026 kuralları ve kaynaklar

ÖSYM’nin [2026 YKS Kılavuzu](https://www.osym.gov.tr/2026yuksekogretim-kurumlari-sinavi-yks-kilavuzu) 26 Aralık 2026 tarihinde kontrol edildi. PDF sayfa numaraları kapak dahil verilmiştir.

- [Bölüm 3.1, PDF s. 21](https://dokuman.osym.gov.tr/pdfdokuman/2026/YKS/basvuru_kilavuz06022026.pdf#page=21) ve [Tablo 1A–1B, PDF s. 50](https://dokuman.osym.gov.tr/pdfdokuman/2026/YKS/basvuru_kilavuz06022026.pdf#page=50) test içeriklerini ve soru sayılarını verir. TYT toplamı 120 sorudur. Türkçe 40, Sosyal Bilimler 20, Temel Matematik 40, Fen Bilimleri 20 sorudur. AYT’de Edebiyat–Sosyal Bilimler 1, Sosyal Bilimler 2, Matematik ve Fen Bilimlerinin her biri 40 sorudur. Din Kültürü yerine sunulan ilave felsefe soruları ikinci kez sayılmaz.
- [Tablo 1D, PDF s. 51](https://dokuman.osym.gov.tr/pdfdokuman/2026/YKS/basvuru_kilavuz06022026.pdf#page=51) temel alınarak SAY için matematik ve fen, EA için edebiyat–sosyal 1 ve matematik, SÖZ için edebiyat–sosyal 1 ve sosyal 2 birlikte sunulur. Her çift 80 soru, dört test birlikte 160 sorudur. Bunlar öğrencinin pratik yapması için seçimlerdir. Branş denemelerinde başlangıç sayısı değiştirilebilir. Geometri için önerilen 10 soru bir ürün tercihidir.
- [Ham puan hesabı, PDF s. 33](https://dokuman.osym.gov.tr/pdfdokuman/2026/YKS/basvuru_kilavuz06022026.pdf#page=33) uygulanır. Bir doğru bir net, bir yanlış eksi çeyrek net, boş sıfırdır. Değerler hesap sırasında çeyrek net cinsinden tam sayı tutulur. Örneğin 30 doğru ve 5 yanlış 28,75 net, 0 doğru ve 3 yanlış −0,75 nettir. Toplam, test netlerinin ağırlıksız toplamıdır. YKS puanı, baraj veya sıralama hesaplanmaz.
- Bölüm düzeni ayrıca ÖSYM’nin [TYT](https://dokuman.osym.gov.tr/pdfdokuman/2026/yks/tsk/yks_tyt_2026_kitapcik_d350.pdf) ve [AYT](https://dokuman.osym.gov.tr/pdfdokuman/2026/yks/tsk/yks_ayt_2026_kitapcik_kt12.pdf) kitapçıklarıyla karşılaştırıldı.

## Kayıt ve karşılaştırma

- Deneme adı ve çözüm tarihi gereklidir. Yayın ve not isteğe bağlıdır. Gelecek tarih kabul edilmez. Kontrol edilmiş bir bölümde doğru ve yanlış birlikte girilir. Boş yazılmadıysa kalan soru sayısı hesaplanır. Üç değer de girildiyse toplam bölüm uzunluğuna eşit olmalıdır.
- Hiçbir sayı girilmeyen bölüm eksik kalır. İki sıfır girilirse bütün sorular boş sayılır. En az bir bölüm girilmelidir. Eksik kayıtlar listede ve gün sayacında görünür. Tamamlanınca grafik ve karşılaştırmaya girer.
- Grafik aynı tür, kural yılı ve aynı soru sayısındaki son sekiz tam denemeyi çözüm sırasına göre gösterir. Noktalar arası mesafe süreyi temsil etmez. Aynı uzunluktaki yayınların zorlukları değişebilir.
- Kural yılı hedef sınav yılından bağımsızdır. S3 yalnız doğrulanan 2026 düzenini uygular. Yeni kılavuz çıktığında kurallar ve testler ayrıca gözden geçirilir. Eski kayıtlarda tür, yıl, bölüm adları, soru sayıları ve cevap dağılımları korunur.
- Deneme sonuçları çalışma kayıtlarından ayrıdır. Günlük pratik, haftalık soru hedefi ve kaynak sayacı değişmez. Aynı soruların öğrenci tarafından ayrıca pratik olarak girildiği otomatik olarak saptanamaz.

## Teknik doğrulama

[Şema geçişi](../../database/migrations/004_practice_exams.sql) iki yeni tablo ekler. Yeni kurulumda doğrudan güncel şema kullanılır. Mevcut kurulumda önce yedek alınıp geçiş uygulanır, sonra kod etkinleştirilir. Geri dönüşte önceki uygulama kullanılabilir. Kullanıcı girişi olmuşsa tablolar korunmalıdır.

[PHP testleri](../../tests/ExamTest.php) biçimler, sınırlar, geçmiş, sayfalama, iki hesap arasındaki erişim, CSRF, çift gönderim, eşzamanlı düzenleme ve silmeyi kontrol eder. [JS testleri](../../frontend/exams.test.js) tarayıcı açmadan formdaki anlık hesapları ve tür değişimini sınar. JavaScript kapalıyken sonuçlar sunucuda hesaplanır. Tarayıcı görsel kontrolü ve öğrenci pilotu yapılmadı.
