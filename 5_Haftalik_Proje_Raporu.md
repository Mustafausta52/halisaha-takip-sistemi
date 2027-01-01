# İnternet Programcılığı I – Vize Sonrası 5 Haftalık Proje Raporu

**Öğrenci Adı Soyadı:** Mustafa Usta  
**Öğrenci Numarası:** 254309013  
**Proje Adı:** Halı Saha Takip Sistemi  
**Kullanılan Teknolojiler:** PHP 8.2, MySQL (PDO), HTML5, CSS3, Bootstrap 5.3, FontAwesome 6.4  

---

## 1. Hafta: Veritabanını Kurma ve Tabloyu Tasarlama

### Yapılan Çalışmalar
- XAMPP Control Panel üzerinden Apache ve MySQL servisleri başlatıldı ve phpMyAdmin üzerinden `halisaha_takip` adında `utf8mb4_unicode_ci` karakter setine sahip veritabanı oluşturuldu.
- Vize öncesi projedeki halı saha veri yapısı (`id`, `adi`/`saha_adi`, `saat`, `fiyat`, `durum`, `musteri`, `telefon`, `odeme_durumu`) incelenerek uygun MySQL sütunları ve veri türleri belirlendi (`DECIMAL(10,2)` ücret/kapora, `DATE` tarih, `ENUM('bos','dolu')` durum).
- `id` sütunu `INT UNSIGNED NOT NULL AUTO_INCREMENT` ve `PRIMARY KEY` olarak tanımlandı.
- `INSERT` sorgusuyla en az üç örnek kayıt eklendi; `SELECT * FROM rezervasyonlar;` ve `SELECT * FROM rezervasyonlar WHERE id = 1;` sorguları ile kayıtlar doğrulandı.
- Tablo yapısını ve örnek kayıtları içeren `kurulum.sql` dosyası proje klasörüne eklendi.

### Ders Sonu Kontrolü
- Örnek kayıtların phpMyAdmin üzerinde görüntülendiği ve `id` ile yapılan `SELECT` sorgusunda doğru kaydın döndüğü doğrulandı.

---

## 2. Hafta: PDO ile Bağlantı, Listeleme ve Kayıt Ekleme

### Yapılan Çalışmalar
- PHP ile MySQL bağlantısı PDO kullanılarak kuruldu ve bağlantı kodu tek bir dosyada (`baglan.php`) toplandı.
- `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION` ve `PDO::ATTR_EMULATE_PREPARES => false` ayarları yapılandırılarak güvenli sorgu altyapısı oluşturuldu.
- Listeleme sayfası (`index.php`) sabit dizi yerine doğrudan MySQL `rezervasyonlar` tablosundan PDO ile veri okuyacak şekilde güncellendi.
- Kayıt ekleme formu (`ekle.php`) MySQL'e bağlandı. `formuDogrula()` fonksiyonu ile boş alanlar, pozitif ücret kontrolü, kapora üst sınırı ve dolu rezervasyonlarda müşteri/telefon zorunluluğu PHP tarafında doğrulandı.
- Veriler `prepare()` ve `execute()` kullanılarak PDO hazırlanan sorgu yöntemiyle veritabanına kaydedildi.
- Kullanıcıdan gelen tüm metinlerin HTML çıktısında XSS güvenliği için `htmlspecialchars($metin, ENT_QUOTES, 'UTF-8')` (`guvenli()` fonksiyonu) kullanıldı.

### Ders Sonu Kontrolü
- Formdan yeni bir kayıt eklenip sayfa yenilendiğinde kaydın listede kalıcı olarak göründüğü ve zorunlu alanlar boş bırakıldığında kayıt oluşmayıp hata mesajlarının gösterildiği doğrulandı.

---

## 3. Hafta: Kayıt Güncelleme ve Silme

### Yapılan Çalışmalar
- Düzenleme sayfasında (`duzenle.php`) URL'den gelen `id` değeri `filter_var(..., FILTER_VALIDATE_INT)` ile doğrulandı ve ilgili kayıt MySQL'den çekilerek mevcut bilgiler formda gösterildi.
- Form gönderildiğinde alanlar `formuDogrula()` ile tekrar doğrulandı ve kayıt PDO hazırlanan `UPDATE` sorgusuyla güncellendi.
- Silme işlemi (`sil.php`) yalnızca `POST` isteği kabul edecek şekilde tasarlandı (`$_SERVER['REQUEST_METHOD'] === 'POST'`). Silme işlemi PDO hazırlanan `DELETE` sorgusuyla gerçekleştirildi.
- Geçersiz veya veritabanında bulunmayan bir `id` gönderildiğinde sistemin çökmesi yerine kullanıcıya anlaşılır hata mesajı gösterilmesi sağlandı.

### Ders Sonu Kontrolü
- Yeni bir kayıt eklenip düzenlendi, sayfa tekrar açılarak değişikliğin veritabanına yansıdığı doğrulandı ve ardından `POST` ile silme işlemi gerçekleştirilerek dört temel CRUD işleminin MySQL üzerinden sorunsuz çalıştığı teyit edildi.

---

## 4. Hafta: Arama, Filtreleme ve Sıralama

### Yapılan Çalışmalar
- `index.php` üzerine metin alanında kelimeyle arama (`arama`: saha adı, müşteri adı ve telefon alanlarında `LIKE` sorgusu) eklendi.
- `durum` (`Tümü`, `Dolu`, `Boş`) ve `saha` alanlarına göre filtreleme eklendi; arama ve filtre parametrelerinin aynı anda (birlikte) çalışması sağlandı.
- Tarihe ve `id` değerine göre artan/azalan sıralama eklendi. SQL Injection riskini önlemek için sıralama seçenekleri kodda önceden tanımlı `$izinli_siralamalar` beyaz listesi (whitelist) üzerinden seçildi.
- Arama/filtre sonucunda eşleşen kayıt bulunmadığında kullanıcıya bilgilendirme mesajı ve filtre sıfırlama seçeneği gösterildi.
- Form gönderildikten sonra arama metni, seçili durum, seçili saha ve sıralama değeri form alanlarında korundu.

### Ders Sonu Kontrolü
- Arama ve filtreleme ayrı ayrı ve birlikte test edildi, sonuçlar tarih ve `id` bazında iki yönde sıralandı ve eşleşmeyen bir arama yapılarak "Kayıt bulunamadı" mesajının görüntülendiği doğrulandı.

---

## 5. Hafta: Kullanıcı Girişi, Kayıt Sahipliği ve Son Testler

### Yapılan Çalışmalar
- `kullanicilar` tablosu oluşturuldu ve farklı kayıtlara sahip iki test hesabı (`mustafa` ve `ahmet`) hazırlandı. Parolalar `password_hash()` ile şifrelenerek saklandı, girişte (`giris.php`) `password_verify()` ile doğrulandı.
- PHP oturum yönetimi (`oturum_kontrol.php`, `giris.php`, `kayit_ol.php`, `cikis.php`) tamamlandı. Giriş yapmayan kullanıcıların kayıt sayfalarına erişimi engellenerek `giris.php` ekranına yönlendirilmesi sağlandı.
- `rezervasyonlar` tablosuna `kullanici_id` yabancı anahtarı eklendi. Kayıt eklerken kullanıcı kimliği formdan değil, doğrudan `$_SESSION['kullanici_id']` üzerinden alındı.
- Listeleme, arama, düzenleme ve silme sorgularında `WHERE ... AND kullanici_id = :kullanici_id` koşulu ile sunucu tarafında kayıt sahipliği kontrolü uygulandı.
- `kurulum.sql`, `README.md` ve `TESTLER.md` dosyaları son sürüme göre güncellendi.

### Ders Sonu Kontrolü
- İki test hesabıyla ayrı ayrı giriş yapıldı. Bir hesabın diğer hesaba ait kaydın düzenleme adresini açma (`duzenle.php?id=...`) ve silme (`sil.php`) denemelerinin sunucu tarafından engellendiği ve kaydı değiştirmediği doğrulandı.
- Çıkış yapıldığında tüm korunan sayfaların giriş ekranına yönlendirdiği ve projenin `kurulum.sql` + `README.md` adımlarıyla temiz bir veritabanında sorunsuz çalıştığı doğrulandı.
