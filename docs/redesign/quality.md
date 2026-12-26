# S6 teknik kabul kaydı

26 Aralık 2026 · Yerel önizleme

## Öğrenci hesabı

Profil → Hesap ve verilerim sayfasından mevcut parola ile tek kullanımlık kurtarma kodu oluşturulur. Kod yalnız oluşturulduğunda gösterilir. Parolayı unutma ekranı e-posta, kayıtlı kod ve iki kez girilen yeni parolayı ister. E-posta gönderimi ve kimlik doğrulamalı destek süreci yoktur. Önceden kod almayan veya kodunu kaybeden öğrenci, parolasını da unuttuysa kendi başına kurtarma yapamaz. Pilot öncesinde bu sınır öğrencilere açıklanmalıdır.

Kod 16 rastgele bayttan üretilir, doğrulayıcısı saklanır ve bir yıl geçerlidir. Yeni kod eskisini iptal eder. Kullanılan kod, parola değişimi veya kurtarma sonrası geçersizdir. Kurtarma sonucunda otomatik giriş yapılmaz. Oturum sürümü her istekte kontrol edilir. Yeni parola diğer cihazlardaki oturumları geçersiz kılar. İlgili tasarım kaynakları [OWASP parola kurtarma](https://cheatsheetseries.owasp.org/cheatsheets/Forgot_Password_Cheat_Sheet.html) ve [OWASP yeniden doğrulama](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html) rehberleridir. Bu inceleme bağımsız bir güvenlik denetimi değildir.

JSON indirme ve silme için mevcut parola ve CSRF doğrulanır. İndirme, profil, plan, tercihler, hedefler, günlük, kitaplık, deneme, yanlış defteri, tekrar geçmişi, öneri tercihleri ve katalog etiketlerini içerir. Soru görselleri JPEG olarak Base64 alanındadır. Dosya şifrelenmemiştir. Parola, kurtarma doğrulayıcısı, oturum verisi ve işlem anahtarları dahil edilmez. Silme için ayrıca HESABIMI SİL onayı gerekir. Uygulama verileri tek işlemde kaldırılır. Eski yedekler ve daha önce indirilen dosyalar değişmez. Yedek erişimi ve saklama süresi pilot öncesinde kararlaştırılmalıdır.

## Katalog

[ÖSYM 2026 YKS Kılavuzu, Tablo 1B](https://dokuman.osym.gov.tr/pdfdokuman/2026/YKS/basvuru_kilavuz06022026.pdf#page=50) ve [MEB 2026 konu ve kazanımları](https://ttkb.meb.gov.tr/meb_iys_dosyalar/2025_11/26164023_2026_yks.pdf) kaynak alındı. Deneme ekranındaki branşlarla başlangıç kataloğu karşılaştırıldı. AYT Geometri, Tarih-2, Coğrafya-2, Felsefe Grubu ve Din Kültürü için 25 çalışma başlığı eklendi. Geometri uygulamada matematik içinden ayrı izlenebilen çalışma grubudur. Katalog 22 ders ve 113 konu içerir. Başlıklar resmî kazanımların tamamının bire bir dökümü değildir. 2027 için kapsam doğrulaması yapılmadı. Katalog dışı konu serbest yazılabilir.

## Kullanım ve performans

- Kayıt formunda öğrencinin son üç aktif konusu gösterilir. Soru sayısı elle veya 10, 20, 30, 40 kısayollarından seçilebilir. JavaScript olmadığında konu bağlantıları ve standart form kullanılabilir.
- Ana içeriğe atlama, doğrulama hatasına odak, tarih seçiciden Escape ile çıkış ve sayı düğmelerinin seçili durumu kod ve test düzeyinde kontrol edildi. Tarayıcıda gerçek klavye sırası, dokunmatik kullanım, ekran okuyucu ve görsel kabul açık.
- Tanıtımda denemeler, yanlış defteri, raporlar ve gerçek örnek veri mantığı anlatılır. Giriş ekranı ve tanıtım öğrenci günlüğünün stil dosyasını yüklemez. Sürümlü CSS ve JS ile kapak görselleri yerel HTTP sunucusunda 86400 saniye önbellek başlığı döndürür. Öğrencinin özel HTML yanıtları no-store kullanır.
- Bir geçici öğrenciyle yerel PHP sunucusunda her yol için bir ısınma isteğinden sonra beş HTTP isteğinin ortancası ölçüldü. Bugün 37,4 ms, 30 günlük gelişim 21,6 ms, soru ekleme 59,3 ms, hesap ayarları 24,8 ms ve AYT kataloğu 27,6 ms. Bu örnek yalnız yerel HTML yanıtını ölçer. Yük altında kapasite, gerçek cihazda LCP, INP, CLS ve Apache çalışma zamanı ölçülmedi.
- [Mobil v1 sözleşmesi](mobile-v1.md) soru, video ve konu kayıtlarını kapsar. Mobil uygulama bu aşamanın dışında kalır.

## Geçiş ve geri yükleme

S5 yedeği ayrı MariaDB örneğinde geri yüklendi ve yeniden alınan dökümle karşılaştırıldı. [007](../../database/migrations/007_student_access.sql) ve [008](../../database/migrations/008_catalog.sql) uygulandı. Mevcut tabloların önceki sütunları ve eski katalog satırları korundu. Katalog geçişinin tekrar uygulanması dökümü değiştirmedi. F1 yedeğinden tüm geçişler de çalıştırıldı. Son tablo ve sütunlar sıfır kurulumla karşılaştırıldı. Yerel önizlemede yazma durduruldu, doğrulanmış yedekle güncel döküm eşitliği kontrol edildi, geçiş uygulandı ve eski satırlar yeniden karşılaştırıldı.

Geri dönüş gerekirse yazmayı durdur. Yeni kayıtları ayrı bir döküme al. Önceki şema ve kodu izole bir hedefe geri yükle, satırları karşılaştır, yeni kayıtların aktarımını doğrulamadan canlı veriyi değiştirme. Önceki kodun oturum sürümü kontrolü yapmadığını dikkate al.

[Hesap, katalog ve API testleri](../../tests/StudentAccessTest.php) yalnız geçici hesaplarda çalıştırıldı. [Form testleri](../../frontend/student.test.js) birim düzeyindedir. Gerçek öğrencilerle görüşme ve pilot henüz yapılmadı.
