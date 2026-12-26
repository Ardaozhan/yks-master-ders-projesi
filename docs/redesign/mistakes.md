# Yanlış defteri

26 Aralık 2026 · S4 · Bireysel öğrenci

## Kullanım

Öğrenci Yanlışlar menüsünden, soru kaydından, Konular sayfasından veya denemenin ilgili bölümünden soru ekler. İlk sonucu yanlış ya da boş olarak işaretler. Soru başlığı, konu ve hata nedeni zorunludur. Öğrenci kendi nedenini seçtiğinde açıklama da gerekir. Bir fotoğraf ve tekrar tarihi ekleyebilir.

Katalogdaki konu seçildiğinde uygulama bağlanan denemenin sınav türü ve bölümünü kontrol eder. Katalog dışındaki konuyu öğrenci kendi adıyla kaydeder. Bu adın doğruluğunu sistem tahmin etmez. Serbest konular aynı hesaptaki adlarına göre gruplanır. Defterdeki sorular deneme netlerini ve günlük pratik toplamlarını değiştirmez.

Konu, hata nedeni, durum ve deneme filtreleri birlikte çalışır. Üstteki sayılar tüm defteri kapsar. Deneme silinirse soru, bölümün kayıt anındaki etiketi, fotoğraf ve çözüm geçmişi kalır. Soru silinirse ona bağlı fotoğraf ve tekrarlar da silinir.

## Tekrar ve geçmiş

Tekrar tarihi isteğe bağlıdır. İstanbul tarihine göre bugün veya geçmiş bir güne planlanmış sorular Bugün ekranında gösterilir. Planlanan tekrar ve son çözüm sonucu ayrı ölçülerdir. Doğru çözülüp yeniden tarih verilmiş bir soru hem doğru çözülenler arasında hem tarihi gelince tekrar listesinde görünür.

Her çözümde sonuç, kayıt zamanı, varsa not, önceki ve sonraki tekrar tarihleri yeni bir satırda tutulur. Yeni tarih seçilmezse tekrar hatırlatması kapanır. Önceki sonuçlar değişmez. Öğrenci soruyu tekrar açtığında önceki çözüm notları kapalıdır. Tekrarlar için uygulama dışı bildirim gönderilmez.

## Fotoğraf ve erişim

PHP sunucusunda GD ve Fileinfo gerekir. JPEG yön düzeltmesi EXIF eklentisi açıkken çalışır. PHP dosya yükleme sınırı en az 6 MB olmalı ve POST sınırı bu değerden büyük olmalıdır. GD yoksa fotoğrafsız kayıt kullanılabilir. WebP desteği GD derlemesine bağlıdır.

Ürün sınırı 6 MiB, 16 milyon piksel ve kenar başına 6000 pikseldir. Sunucu yalnız JPEG, PNG ve WebP kabul eder. Dosyanın istemciden gelen adına veya tür bildirimine güvenmez. [OWASP dosya yükleme rehberi](https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html) ile [PHP görsel çözümleme belgesi](https://www.php.net/manual/en/function.imagecreatefromstring.php) esas alınarak tür, boyut ve piksel kontrollerinden sonra görüntü açılır. Uzun kenar en fazla 2000 piksele indirilir ve görsel JPEG olarak yeniden kodlanır. Özgün dosya, dosya adı, saydamlık ve konum bilgileri saklanmaz. Küçük yazılar için sorunun yakın çekilmesi önerilir.

Görsel özel bir veritabanı tablosundadır. Liste sorguları dosya içeriğini çekmez. İstek, aktif öğrenci oturumunun kimliğiyle sorgulanır. Başka hesabın sorusu ile var olmayan soru aynı 404 yanıtını verir. Görselin web sunucusunda statik bir yolu yoktur. Görsel ve notlar veritabanı yedeklerine dahildir. Pilot öncesinde yedek erişimi, saklama süresi ve kapasite ayrıca gözden geçirilmelidir.

## Doğrulama

[005 geçişi](../../database/migrations/005_mistakes.sql) mevcut şemaya üç tablo ekler. Geçişi yalnız eski kurulumda, yedek aldıktan sonra bir kez çalıştırın. [Sunucu testleri](../../tests/MistakeTest.php) iki öğrenciyle dosya erişimi, yükleme, düzenleme, silme, yinelenen istekler, eski sürümle güncelleme, filtre ve geçmiş davranışını kapsar. [Form testleri](../../frontend/mistakes.test.js) konu seçimini ve yükleme uyarısını kontrol eder. Görsel inceleme ve gerçek öğrenci kabulü yapılmadı.
