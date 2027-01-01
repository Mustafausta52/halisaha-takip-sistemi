# Halı Saha Takip Sistemi

**Ders:** İnternet Programcılığı I (Vize Sonrası 5 Haftalık Proje Görevi)  
**Öğrenci:** Mustafa Usta  
**Öğrenci No:** 254309013  

Bu proje, Halı Saha işletmelerinin saha ve saat bazlı rezervasyonlarını, müşteri bilgilerini, kapora/ödeme durumlarını ve günlük cirolarını takip etmeleri için PHP 8 ve MySQL (PDO) kullanılarak geliştirilmiş çok kullanıcılı bir web uygulamasıdır.

---

## Dosya Yapısı

- `kurulum.sql`: `halisaha_takip` veritabanı, `kullanicilar` ve `rezervasyonlar` tabloları, örnek kayıtlar ve test hesapları.
- `baglan.php`: PDO veritabanı bağlantısı, XSS koruma fonksiyonu (`guvenli()`), sunucu tarafı form doğrulama (`formuDogrula()`) ve WhatsApp bağlantı yardımcıları (`whatsappTelefonNormalize()`, `whatsappMesajLinki()`).
- `oturum_kontrol.php`: Oturum doğrulama; giriş yapmamış kullanıcıları `giris.php` sayfasına yönlendirir.
- `giris.php` / `kayit_ol.php` / `cikis.php`: `password_hash()` ve `password_verify()` tabanlı kimlik doğrulama ve oturum yönetimi.
- `index.php`: Kullanıcının kendi kayıtlarını listeleme, arama, durum/saha filtreleme, kodda tanımlı sıralama, ciro istatistikleri ve hazır şablonlu WhatsApp mesaj gönderme (`wa.me`).
- `ekle.php`: Yeni saha/rezervasyon kaydı ekleme (sunucu tarafı doğrulama + PDO `INSERT`).
- `duzenle.php`: Kayıt güncelleme (ID doğrulama + kayıt sahipliği kontrolü + PDO `UPDATE`).
- `sil.php`: Yalnızca `POST` isteği ile kayıt silme (kayıt sahipliği kontrolü + PDO `DELETE`).
- `stil.css`: Mor temalı Bootstrap 5 yardımcı stilleri ve WhatsApp buton stilleri.
- `TESTLER.md`: Fonksiyonel ve güvenlik test senaryoları.
- `5_Haftalik_Proje_Raporu.md`: 1-5. hafta arası ayrıntılı çalışma raporu.

---

## XAMPP Kurulum Adımları

1. **XAMPP'ı Başlatın:** XAMPP Control Panel üzerinden **Apache** ve **MySQL** servislerini başlatın (`Start`).
2. **Proje Klasörünü Kopyalayın:** Bu klasörü `C:\xampp\htdocs\Halisaha_Takip_Sistemi` konumuna kopyalayın.
3. **Veritabanını İçe Aktarın:**
   - Tarayıcıdan `http://localhost/phpmyadmin` adresine gidin.
   - Üst menüden **İçe Aktar (Import)** sekmesine tıklayın.
   - Proje klasöründeki `kurulum.sql` dosyasını seçip **Git / İçe Aktar** butonuna basın.
   - `halisaha_takip` veritabanının, `kullanicilar` ve `rezervasyonlar` tablolarının örnek verilerle oluştuğunu doğrulayın.
4. **Veritabanı Bağlantı Ayarlarını Kontrol Edin (`baglan.php`):**
   ```php
   $db_host = 'localhost';
   $db_ad   = 'halisaha_takip';
   $db_kull = 'root';
   $db_sifr = '';
   ```
   *(Varsayılan XAMPP kurulumunda `root` kullanıcısının şifresi boştur; farklı ise `baglan.php` içinden güncelleyin.)*
5. **Uygulamayı Açın:** Tarayıcıdan `http://localhost/Halisaha_Takip_Sistemi/` adresine gidin.

---

## Test Hesapları (Yalnızca Bu Proje İçin)

| Rol | Kullanıcı Adı | Şifre | Ad Soyad |
| :--- | :--- | :--- | :--- |
| 1. Test Hesabı | `mustafa` | `123456` | Mustafa Usta |
| 2. Test Hesabı | `ahmet` | `123456` | Ahmet Yılmaz |

---

## Teknik Mimari Özeti

1. **PDO Bağlantısı (`baglan.php`):** `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION` ve `PDO::ATTR_EMULATE_PREPARES => false` ayarlarıyla tüm sorgular hazırlanan ifadeler (`prepare` / `execute`) üzerinden çalıştırılır; SQL Injection engellenir.
2. **Kullanıcı Oturumu (`oturum_kontrol.php`, `giris.php`, `cikis.php`):** Girişte `password_verify()` ile doğrulama yapılır, `session_regenerate_id(true)` ile oturum sabitleme (session fixation) önlenir ve `$_SESSION['kullanici_id']` atanır. Korumalı tüm sayfalarda `oturum_kontrol.php` oturumu doğrular.
3. **Kayıt Sahipliği Kontrolü:** Yeni kayıtlarda `kullanici_id` değeri formdan değil, doğrudan `$_SESSION['kullanici_id']` üzerinden alınır. Listeleme (`index.php`), düzenleme (`duzenle.php`) ve silme (`sil.php`) sorgularında `WHERE id = :id AND kullanici_id = :kullanici_id` koşulu sunucu tarafında zorunlu tutulur.
