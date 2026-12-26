# Öğrenci günlüğü API v1

26 Aralık 2026 · Kök yol `/api/v1`. Bu sürüm soru, video ve konu günlüğü içindir. Eski [plan API’si](../API.md) ayrı çalışır. Mobil uygulama ve cihazda bekleyen kayıt kuyruğu bu teslimde yoktur.

## Oturum

Aynı sunucuya ait çerez deposunda önce `GET /giris` ile formun `_csrf` değerini al. Giriş ekranındaki `POST /giris` formunu e-posta, parola ve bu belirteçle gönder. Yönlendirmeyi takip et. Çerez değişebilir. Başarıyı yalnız yönlendirmeye göre belirleme. `GET /api/v1/session` 200 döndüğünde `data.user_id`, `data.csrf` ve `data.version` alanlarını kullan. Oturum çerezini, parolayı ve CSRF değerini günlüklere veya çevrimdışı kayıt gövdelerine yazma.

Yazma isteklerine aynı oturum çerezini, `Content-Type: application/json` ve `X-CSRF-Token` başlığını ekle. Sunucu kayıt sahibini oturumdan alır. Oturum biterse, rol veya parola değişirse bekleyen işlemleri durdur. Yeniden girişte aynı öğrenci kimliğini doğrulamadan bekleyen işlemleri gönderme. Çıkış için mevcut CSRF değeriyle `POST /cikis` formunu gönder. Yerel geliştirme dışında HTTPS kullan.

## Yollar

| Yöntem | Yol | Başarılı yanıtın data alanı |
| --- | --- | --- |
| GET | /api/v1/session | user_id, csrf, version |
| GET | /api/v1/records | items ve before |
| GET | /api/v1/records/42 | Öğrenciye ait güncel kayıt ve revision |
| POST | /api/v1/records | Oluşturulan kaydın id değeri |
| PUT | /api/v1/records/42 | Değiştirilen kaydın id değeri |
| DELETE | /api/v1/records/42 | Silinen kaydın id değeri |

Tüm başarılı işlemler 200 döner. Liste, günlük kayıtlarını kimliğe göre yeniden eskiye en fazla 20 satırla getirir. `before` değerini sonraki isteğe `?before=42` şeklinde ekle. Değer null ise liste bitti. Yeni kayıtları görmek için ilk sayfayı yeniden iste. Bu yöntem artımlı eşitleme veya silinmiş kayıt akışı sağlamaz.

## Veri biçimi

UTF-8 JSON nesnesi kullanılır. Gövde sınırı 16 KiB. Aşağıdaki gövde bir oluşturma örneğidir. Gerçek istemci her yeni işlem için kendi rastgele anahtarını üretir.

```json
{
  "request_key": "83994a7987a4d183ac487be6c2eeebc1",
  "entry_kind": "questions",
  "studied_on": "2026-12-26",
  "title": "Yaş problemleri",
  "question_count": 30,
  "correct_answers": 21,
  "wrong_answers": 6,
  "blank_answers": 3
}
```

- `entry_kind` için questions, video veya topic. Düzenlemede tür sabittir. `studied_on` İstanbul tarihine göre bugün veya daha eski bir gün, YYYY-MM-DD biçimindedir.
- Soru ve konu kaydında pozitif tamsayı `topic_id` veya en fazla 150 karakter `title` gerekir. Katalog seçilirse serbest başlık saklanmaz. Ders ve konu kimlikleri için mevcut `/api/subjects?tur=TYT` ve `/api/konular?ders=2` kullanılabilir.
- Soru adedi 1–9999 arası tamsayıdır. Doğru, yanlış ve boş adetleri birlikte girilir veya tümü atlanır. Toplamları soru sayısına eşit olmalıdır.
- Video için `video_title` en fazla 200 karakter ve zorunludur. `teacher` en fazla 100, `video_url` en fazla 1000 karakterdir. Yalnız HTTP ve HTTPS bağlantıları desteklenir.
- İsteğe bağlı `actual_minutes` 1–600 arası tamsayı, `resource_id` öğrenciye ait kaynak kimliği, `resource` en fazla 150 ve `note` en fazla 255 karakterdir. İsteğe bağlı değerler null olabilir. Sayı alanları JSON tamsayısıdır. Alan doğrulamasını web ile [LearningEntry](../../src/Core/LearningEntry.php) paylaşır.
- PUT güncel verinin tamamını alır. GET sonucundan id alanını çıkar, revision alanını koru ve yeni request_key ekle. Atlanan isteğe bağlı alanlar temizlenir. DELETE gövdesinde yalnız request_key ve revision kullanılır.

## Çevrimdışı yeniden gönderim

Her değişiklik için 16 rastgele baytın 32 küçük onaltılık karakterlik karşılığını üret. Anahtarı ve gövdeyi aynı kullanıcıya bağlı tut. Zaman aşımında aynı yöntem, yol, gövde ve anahtarla yeniden dene. Nesne anahtarlarının sırası sonucu değiştirmez. İşlem daha önce tamamlandıysa aynı kimlik döner. Bu yanıt tarihsel işlem onayıdır. Kaydın en son durumunu GET ile oku. Bir anahtarı başka işlem veya değişmiş veriyle kullanmak 409 döndürür.

PUT ve DELETE için son okunan pozitif revision gerekir. Eski sürümde 409 alınca yerel değişiklikleri sakla, güncel veriyi getir ve iki sürümü kullanıcıya göster. Kabul edilen yeni düzenlemeyi yeni anahtarla gönder. Silinmiş bir kaydı kendiliğinden yeniden oluşturma.

## Hatalar

Yanıt alanları status, data, error, errors. Başarıda status ok, hatada error olur. Alan hataları varsa errors içinde yer alır. Türkçe mesajı göster, program akışını HTTP durumuna göre belirle.

| HTTP | Beklenen davranış |
| --- | --- |
| 400 | JSON nesnesini veya sayfa anahtarını düzelt |
| 401 | Oturumu yeniden aç |
| 403 | Öğrenci rolünü ve güncel CSRF belirtecini kontrol et |
| 404 | Kayıt bulunamadı veya bu hesaba ait değil |
| 405 | Desteklenen yöntemi kullan |
| 409 | Sürüm, kaynak veya işlem anahtarı uyuşmazlığını çöz |
| 413, 415 | Gövde boyutunu veya içerik türünü düzelt |
| 422 | Alanları ve sonuç dağılımını düzelt |
| 500, bağlantı kesilmesi | İşlemi tamamlanmış sayma. Aynı anahtarla sınırlı yeniden deneme yap |

[Uçtan uca testler](../../tests/StudentAccessTest.php) kullanıcı ayrımını, sayfalamayı, aynı anahtarın tekrarını ve sürüm çatışmalarını denetler.
