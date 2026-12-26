# Kurum takibi

26 Aralık 2026 · K1 danışman ve sınıf bağlantısı, K2 izleme ve konu analizi

Öğrenci görüşmeleri ve 14 günlük pilot proje sahibinin kararıyla ertelendi. Öğrenci kabulü açık kalıyor. Kurum çalışması teknik geliştirme ve yerel deneme kapsamında ilerliyor. Gerçek okul dağıtımı, öğretmen görüşmeleri ve gerçek katılımcı verileri bu kapsamın dışında.

## Kullanım akışı

1. Herkese açık [örnek sınıf](http://127.0.0.1:8000/kurum/ornek) dört kurgusal öğrenciyle çalışır. Dönem değiştirilebilir ve isimden öğrenci özeti açılabilir. Bu sayfa öğrenci veritabanından rapor okumaz ve yazma işlemi sunmaz.
2. Danışman [kurum girişinden](http://127.0.0.1:8000/kurum) oturum açar, sınıfını oluşturur ve her öğrenci için ayrı bir kod üretir. Kod bir defa gösterilir, 24 saat geçerlidir. Danışman kodu ilgili öğrenciye özel olarak iletir. Yanlış kişiye ulaşan veya kaybolan davet iptal edilip yenilenir. Davet bir e-posta adresine bağlı değildir.
3. Öğrenci [Profil → Kurum bağlantım](http://127.0.0.1:8000/profil/kurum) sayfasında kodu girer. Sınıf, kurum, danışman ve görünür bilgiler önce gösterilir. Onay kutusu işaretlenip katılım tamamlanana kadar paylaşım açılmaz.
4. Danışman yalnızca kendi sınıflarını görür. Aynı okuldaki ikinci danışman ve katalog yöneticisi de bu sınırın dışındadır. Öğrencinin aynı anda tek sınıfı, sınıfın tek danışmanı vardır. İkinci kuruma geçişte önce bağlantı sonlandırılır.
5. Öğrenci profilinden, danışman öğrenci özetinden bağlantıyı kesebilir. Sonraki istekler eski üyeliğe erişemez. Günlük ve deneme verileri öğrencide kalır. Yeniden katılımda paylaşım yeni bir başlangıçtan itibaren açılır.

## Görünür veri

- Son 7 veya 30 gün bugünü içerir. Sadece katılımdan sonra oluşturulan ve çalışma tarihi katılım gününden önce olmayan kayıtlar sayılır. Aynı gün katılımdan önce girilenler ve sonradan düzenlenen eski kayıtlar ayrıca kayıt numarasıyla dışarıda tutulur.
- Ad soyad, katılım tarihi, son kayıt günü, soru, video, konu çalışması ve deneme sayıları görünür. Çalışma günü hesabı soru, video ve konu kaydı olan farklı günleri sayar. Yalnızca deneme giren öğrenci sınıfın kayıt giren öğrenci sayısına dahildir. Süre ve plan kayıtları dışarıda tutulur.
- Katalogdaki ders ve konular ayrı gösterilir. Öğrencinin kendisinin yazdığı başlıklar tek grupta toplanır. Dağılımı bilinmeyen sorular soru adedine dahildir. Doğruluk hesabında doğru sayısı işaretli soru sayısına bölünür. Hiç işaretli soru yoksa oran gösterilmez.
- Deneme türü, soru sayısı, tarih ve tam denemelerde net görünür. Eksik deneme için toplam net üretilmez. E-posta, kişisel hedefler, kitaplık, özel başlıklar, notlar, yanlış defteri, fotoğraflar, video adı ve bağlantısı rapor sorgularına alınmaz.
- Kodun özeti veritabanında tutulur. Açık kod danışmanın oturumunda bir sonraki panel gösterimine kadar bulunur. Öğrencinin katılım onayı oturuma bağlıdır. Tüketme işlemi aynı veritabanı işlemi içinde daveti kilitler ve siler. Bağlantı bilgisi öğrenci dışa aktarımına dahildir.

## Kurulum ve hesap işlemleri

Mevcut 008 kurulumunu önce yedekle ve geri yüklemeyi ayrı ortamda doğrula. Yazma trafiği kapalıyken [009 geçişini](../../database/migrations/009_institutions.sql) bir kez uygula. Yeni kurulumda güncel schema.sql ve seed.sql yeterlidir. Geri dönüş için önceki kod ve doğrulanmış yedeği birlikte kullan. Gerçek veri girişinden sonra eski kopyayı doğrudan yüklemek yeni kayıtları kaybettirebilir.

[Danışman aracı](../../database/advisor.php) yalnız CLI ile çalışır. Web üzerinden kurumsal rol oluşturulamaz. Uygulamanın doğru yerel yapılandırmasını kullanan dizinde çalıştırılır. Parolayı komuta veya dosyaya yazma. PowerShell 7 örneği şöyledir.

~~~powershell
$php = 'C:\xampp\php\php.exe'
Read-Host -MaskInput 'Danışman parolası' | & $php database/advisor.php new 'Örnek Okul' 'danisman@example.org' 'Örnek Danışman'
~~~

- Yeni kurum ve ilk danışman için `new SCHOOL EMAIL NAME` kullanılır. Komut kurum numarasını döndürür. Aynı kurumun sonraki danışmanı için `add SCHOOL_ID EMAIL NAME` kullanılır.
- Parola değişimi için aynı gizli giriş yöntemiyle `password EMAIL` çalıştırılır. Önceki oturumlar sonraki istekte kapanır.
- Yetkiyi sonlandırmak için parolasız `disable EMAIL` çalıştırılır. Bu işlem seçilen danışmanı devre dışı bırakır, açık kodlarını ve öğrenci bağlantılarını kaldırır. Geri alınabilir geçici duraklatma değildir.

## Denetim ve devam

[Entegrasyon testleri](../../tests/InstitutionTest.php) ayrı test veritabanında iki kurum, üç danışman, iki öğrenci ve katalog yöneticisiyle çalışır. Bu kontrollerin kapsamı oturumlar, onay, davet yarışları, görünür alanlar, dönemler, iptal ve yeniden katılmadır. Gerçek cihaz, görsel inceleme ve saha kabulü bekliyor. Gerçek okulla kullanmadan önce yetki verme süreci, katılımcı izinleri, görünür veriler ve saklama süreleri okul ile kararlaştırılmalı.

Sonraki kapsam öğretmenin takip listesi, ödev ve toplu deneme aktarımıdır. Öğrenci günlüğüne danışmanın kendiliğinden kayıt yazması veya tüm okulu gören genel bir hesap bu sürümde yoktur.
