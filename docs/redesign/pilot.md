# S7 öğrenci kabulü

26 Aralık 2026 · Görüşmeler ve pilot ertelendi. Gözlem ve pilot verisi henüz yok. [Kurum geliştirmesi](institutions.md) ayrı yürütülüyor.

Bu protokol [öğrenci öncelikli planın kabul ölçütlerini](student-first.md) kullanır. Önceki F6 görüşme rehberi tarihsel kayıttır. Aşağıdaki örnekler görev metinleridir. Gerçek öğrenci sonucu olarak kullanılamaz.

## Hazırlık

- Gönüllü katılım, ayrılma hakkı, tutulacak sınırlı veriler, erişim ve silme tarihi önceden açıklanır. Reşit olmayanlar için gereken izinler belirlenip alınmadan çalışmaya başlanmaz. Görüşmeler kaydedilmeden yürütülebilir.
- Her katılımcıya bağımsız bir test hesabı ve rastgele katılımcı kodu verilir. Önizleme yedekleri paylaşılmaz. Telefon, e-posta, gerçek net, fotoğraf, parola, kurtarma kodu ve not içerikleri değerlendirme tablosuna yazılmaz. Doldurulmuş gözlemler depoya eklenmez.
- Görevler için aynı sürüm ve eşdeğer örnek kayıtlar hazırlanır. Örnekler mevcut haftada TYT Matematik / Problemler için 21 doğru, 6 yanlış, 3 boş içeren 30 soru, yalnız adedi bilinen 20 soru, “Yaş problemleri 1” başlıklı video ve bir TYT denemesidir. Her görevden önce bağımsız başlangıç durumuna dönülür. Pilot başlamadan örnek kayıtlar ayrılır.
- Giriş yapılmış Bugün ekranından başla. Katılımcının ekranını yönlendirme. Takıldığında “Burada ne olmasını bekledin?” diye sor. İpucu verildiyse süreyi ve yardımı ayrıca kaydet.

## Beş öğrenciyle pilot öncesi görüşme

Önce eski yöntemle son bir haftayı anlattır. “Dün çözdüğün bir testi nasıl bulursun?”, “Son denemenden sonra hangi soruya geri döndün?”, “Bir konuyu tekrar çalışmaya nasıl karar verdin?” sorularını kullan. Sonucu veya kişisel notu kopyalamadan kullandığı yöntemi ve işlem süresini kaydet. Ardından görevleri tek tek oku. Başarı ölçütlerini gözlemci kendine saklar.

| Görev | Katılımcıya okunacak metin | Gözlemcinin kontrolü |
| --- | --- | --- |
| A | Bugün TYT matematikte 25 problem çözdün. Bunu kaydet. | Tek kayıt, doğru gün ve konu, 25 soru. Görev metni bittikten kayıt onayına kadar geçen süre. |
| B | Daha önce izlediğin “Yaş problemleri 1” videosunun kaydını bul. | Doğru video ve tarih açıldı. |
| C | 30 soruluk testte bir doğruyu yanlış saymışsın. Dağılımı düzelt. | 22 doğru, 5 yanlış, 3 boş. Toplam 30 olarak kaldı. |
| D | TYT denemendeki 8. matematik sorusunu dikkat hatası yüzünden kaçırdın. Yarın yeniden çözmek üzere kaydet. | Doğru deneme, bölüm, konu, neden ve tekrar tarihi aynı kayıtta. |
| E | Bu hafta kaç soru kaydettin? Hangi sorulardaki sonuçlardan doğruluk oranı hesaplandı? | Toplam 50, dağılımı girilmiş 30, işaretli 27. Öğrenci ilgili kayıtları açabiliyor. |

Her görev için bağımsız, yardımlı, tamamlanmadı veya ölçülmedi seçeneklerinden birini kaydet. Başarı sayısına yalnız bağımsız sonuçlar girer. Ölçülmemiş görevler tamamlanmadan kabul kararı verilmez. Her görev için en az 4/5 bağımsız başarı, A görevinde en fazla 20 saniye ortanca ve sıfır kritik veri hatası hedeflenir. Veri kaybı, iki kez yazma, başka hesabın verisini görme veya yanlış toplam kritik hatadır. Bir hata görülürse tekrar üret, düzelt ve aynı görevi yeniden ölç.

## 14 günlük pilot

12 gönüllü için başlangıç günü ve bitiş günü önceden kaydedilir. 1–7. günler ve 8–14. günler ayrı izlenir. Katılımcının kendi girdiği kayıtlar sayılır. Örnekler ve test hesapları hariç tutulur.

| Ölçü | Hedef | Gözlenen |
| --- | --- | --- |
| Her iki haftada da en az bir çalışma kaydı olan öğrenci | 8/12 | Ölçülmedi |
| Denemeden bir tekrar oluşturan öğrenci | 6/12 | Ölçülmedi |
| O tekrarın ardından aynı soruya yeni sonuç giren öğrenci | 4/12 | Ölçülmedi |

Her ölçüde aynı kişi en fazla bir kez sayılır. Eksik gözlem ve ayrılan katılımcılar ayrıca raporlanır. Pilot bitiminde katılımcıların kendi yönteminde neden kalmak veya uygulamaya geçmek istediğini sor. Kritik engelleri önce düzelt. Kurum aşaması için öğrenci kabulü ayrıca belgelenir.

[Boş görev tablosu](task-observations.csv) ve [boş pilot tablosu](pilot-observations.csv) yalnız şablondur. Doldurulmuş kopyaları erişimi sınırlı bir yerde tut.

## Yerel gözlem aracı

[Ölçüm aracı](../../tools/pilot.py) Python 3 ile çevrimdışı çalışır. Uygulama veritabanına erişmez. Gerçek oturum açmaz, deneme hesabı veya gözlem üretmez. Proje kökünde PowerShell ile çalıştırılır.

```powershell
$pilot = Join-Path $env:LOCALAPPDATA 'YKS-Master\pilot-s7'
# Yalnız yeni bir çalışma klasörü için
py -3 -B tools/pilot.py init "$pilot"
# Mevcut çalışma için
py -3 -B tools/pilot.py report "$pilot"
```

İlk komut proje klasörünün dışına rastgele kodlarla iki boş UTF-8 CSV yazar. Mevcut klasörün üzerine yazmaz. Kodlar yeni bir test çalışmasında yeniden üretilir. Doldurulmuş dosyalar sınırlı erişimli yerel klasörde kalır. Her ölçüm turunu ayrı sakla. Bir düzeltme sonrası yeniden ölçümde eski başarısızlığı silme.

### Görev tablosu

- Her T kodunun beş satırı var. Başlıkları, görev harflerini ve kodları değiştirme. Süreler saniye cinsindendir. Ondalık ayırıcı olarak virgül veya nokta kullan. Eski yöntem süresini `baseline_seconds`, uygulama süresini `app_seconds` alanına yaz. Yardım veya başarısızlık halinde görev durdurulana kadar geçen süreyi kaydet. Ölçülemeyeni boş bırak.
- `outcome` alanı bağımsız başarı için `independent`, yardım için `assisted`, tamamlanamayan görev için `failed`, ölçülmeyen görev için `unmeasured` değerini alır. A ortancası beş gözlem tamamlandığında hesaplanır. Eski yöntem ayrıca gösterilir.
- `error_class` alanında gezinme için `navigation`, veri girişi için `input`, yorumlama için `interpretation`, teknik sorun için `technical`, veri hatası için `data`, diğer durumlarda `other` kullan. Hata yoksa boş bırak. Serbest metin yazma.
- Her iki tabloda da `critical_data_error` için kritik hata varsa 1, kontrol edilip yoksa 0 yaz. Boş hücre kontrol edilmedi anlamına gelir. Kritik hatayı öncelikle incele. Açık bir temel görev engeli varsa sayısal hedefler tutsa da kabul verme.

### Pilot tablosu

Her P koduna tek satır ayır. `week_1_record` ve `week_2_record` ilgili haftada en az bir kişisel kayıt olduğunu gösterir. `review_from_exam` denemeye bağlı tekrar, `new_result_after_review` aynı sorunun sonraki çözümüdür. İlgisiz iki olayı birleştirme. Her göstergede evet 1, hayır 0, bilinmiyor boş hücredir. `withdrawn` ayrılanlar için 1, devam edenler için 0 olur. Ayrılma durumunda kişisel içerik saklama. Ayrılanların başarıları hesaba katılmaz. Eksik katılımda payda küçültülmez ve kabul açık kalır.

Gerçek başlangıç günü önceden kaydedilince rapor komutuna `--start YYYY-MM-DD` ekle. İlk gün ve sonraki 13 takvim günü bittikten sonra pilot eşikleri değerlendirilebilir. Tarihsiz rapor pilota onay vermez. Sonuçlar gözlemcinin beyanına dayanır. Kritik sorunların kapanması, cihaz kontrolleri, katılımcı geri bildirimi ve öğrenci kabul kararı ayrıca belgelenir.

## Teknik prova · 26 Aralık 2026

[Beş ayrı test hesabıyla HTTP provası](../../tests/PilotFlowTest.php) aynı örnek veriden başlar. Bir görevdeki değişiklik diğerinin toplamına yansımaz. Tekrar gönderim, video arama, geçersiz düzeltme, sürüm çakışması, denemeden tekrar, hesaplar arası erişim ve doğruluk paydası kontrol edilir. Boş bırakılan tüm sorularda yüzde gösterilmez. [Raporlama testleri](../../tools/test_pilot.py) yapay sınır değerleriyle çalışır.

```powershell
py -3 -B -m unittest discover -s tools -p 'test_pilot.py'
```

Teknik testler öğrenci görev süresi, kullanılabilirlik, öğrenme faydası veya pilot katılımı ölçmez. Gerçek gözlem sayısı sıfırdır.
