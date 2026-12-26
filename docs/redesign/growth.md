# Gelişim ve öneriler

26 Aralık 2026 · S5 · Öğrenci hesabı

Gelişim menüsü son 7 günü açar. Öğrenci 30 güne geçebilir veya Haftalık özet bağlantısıyla takvim haftasını görebilir. Bugün ekranı her iki rapora da bağlantı verir. Grafik, tablo, deneme ve öneriler sunucuda oluşturulur. Ek JavaScript paketi veya görsel dosyası gerekmez.

## Dönem ve ölçüm

- Dönem, İstanbul tarihine göre bugünü içerir. Karşılaştırma hemen öncesindeki eşit uzunlukta, çakışmayan dönemi kullanır. Örneğin 26 Aralık’ta son yedi gün 20–26 Aralık, önceki yedi gün 13–19 Aralık’tır.
- Soru setleri toplam soru adedine göre toplanır. Video ve konu çalışması, tekrarlar dahil kayıt sayısıdır. Süre kaydı, plan, deneme ve yanlış defterindeki tekrarlar bu sayılara eklenmez.
- Yanıtlama, işaretlenen soru sayısının sonuç dağılımı bilinen soru sayısına oranıdır. Doğruluk, doğru sayısının işaretli soru sayısına oranıdır. Kayıt yüzdelerinin ortalaması alınmaz. Payda yoksa çizgi gösterilir. Örneğin 30 soruda 21 doğru, 6 yanlış ve 3 boş ile yalnız adedi bilinen 20 soru birlikte 50 soru eder. Dağılım 30 soru için bilinir. Yanıtlama %90, doğruluk %77,8 olur.
- Dersler katalog bağlantısıyla TYT ve AYT bazında ayrılır. Serbest başlıklar için ders tahmin edilmez. Sayaçlar filtreli geçmişe, günlük sütunlar seçilen güne açılır. Öğrenci bir kaydı değiştirince rapor tekrar açıldığında yeni toplamı görür.
- Denemelerde yalnız seçili dönemin aynı tür, kural yılı ve soru sayısındaki tam sonuçları karşılaştırılır. Fark, son netten ilk net çıkarılarak bulunur. Aynı gün için kayıt sırası kullanılır. Tek sonuçta fark gösterilmez. Eksik bölümler ayrıca belirtilir. Her sonuç kendi deneme sayfasına bağlanır.

## Önerinin gerekçesi

1. Bir katalog konusu için dönemdeki en son video ve aynı konudaki en son soru seti incelenir. Son video gününde veya sonrasında bir soru kaydı yoksa öğrenciye kayıt ekleme bağlantısı gösterilir. Aynı gün yapılan çalışmalarda sıralama bilinmediğinden eksik pratik önerisi verilmez. Konu bağlantısı olmayan videoların sayısı ayrıca belirtilir. Kayıt yokluğundan çalışmanın yapılmadığı sonucu çıkarılmaz.
2. Öğrencinin seçtiği tekrar tarihi bugünden önceyse soru önerilerde yer alır. Önceki aylardan kalan tekrarlar da gösterilir. Bugün yapılacak tekrarlar Bugün ekranında kalır. Bir sonraki çözümün tarihi yoksa o soru için öneri kalkar.
3. Yarın göster seçimi İstanbul saatiyle ertesi gün başında sona erer. Kapat seçimi aynı kaynak sürümü için geçerlidir. Her ikisi de Gizlenen öneriler bölümünden geri alınabilir ve iki dönem arasında korunur. Video konusu veya tarihi değişirse, yeni video eklenirse ya da yanlış kaydı güncellenirse öneri yeniden değerlendirilir. Öneri tercihleri kayıtları ve tekrar tarihini değiştirmez.
4. Tercih kaydedilirken oturumdaki öğrenciye ait güncel rapor tekrar hesaplanır. Artık geçerli olmayan bir öneri veya başka hesaba ait kaynak için değişiklik reddedilir. Kaynak silindiğinde tercihi de silinir.

## Kurulum ve kontrol

[006 geçişi](../../database/migrations/006_suggestion_choices.sql) yalnız öneri tercihlerini saklayan tabloyu ekler. Veri geçişi öncesinde yedek alınır. Yeni kurulumda güncel şema yeterlidir. [Gelişim testleri](../../tests/GrowthTest.php) dönem sınırlarını, yanıt kapsamını, filtreleri, karşılaştırmaları, öneri yaşam döngüsünü ve iki hesapla veri ayrımını denetler. Tarayıcı görünümü ve gerçek öğrenci kullanım sonuçları ayrıca değerlendirilecek.
