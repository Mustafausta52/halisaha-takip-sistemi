# Test Senaryoları ve Sonuçları (`TESTLER.md`)

**Proje:** Halı Saha Takip Sistemi  
**Öğrenci:** Mustafa Usta (254309013)  

---

## 1. Kayıt Ekleme ve Doğrulama Testi (2. Hafta)

- **Adım 1:** `mustafa` / `123456` bilgileriyle giriş yapılır.
- **Adım 2:** **Yeni Kayıt Ekle** (`ekle.php`) sayfasına gidilir.
- **Adım 3 (Negatif Test):** Saha Adı boş bırakılıp veya Ücret `-100` girilip **Kaydet** butonuna basılır.
  - **Beklenen / Gözlenen Sonuç:** Sunucu tarafı doğrulama (`formuDogrula()`) hatayı yakalar, veritabanına kayıt eklenmez, hata listesi gösterilir ve diğer alanlardaki veriler formda korunur.
- **Adım 4 (Pozitif Test):** Saha Adı `Saha D (Test)`, Tarih `2026-12-20`, Saat `20:00 - 21:00`, Ücret `1300`, Durum `Dolu`, Müşteri `Ali Veli`, Telefon `0555 000 11 22`, Kapora `500` girilerek **Kaydet** butonuna basılır.
  - **Beklenen / Gözlenen Sonuç:** Kayıt `rezervasyonlar` tablosuna `kullanici_id = 1` ile eklenir, `index.php` sayfasına yönlendirilir ve yeni kart listede görünür.

---

## 2. Kayıt Güncelleme ve Geçersiz ID Testi (3. Hafta)

- **Adım 1 (Pozitif Test):** Eklenen kaydın **Düzenle** butonuna (`duzenle.php?id=<yeni_id>`) tıklanır. Müşteri adı `Ali Veli (Güncel)` ve Kapora `1300` yapılarak **Değişiklikleri Kaydet** butonuna basılır.
  - **Beklenen / Gözlenen Sonuç:** `UPDATE` sorgusu çalışır, sayfaya dönüldüğünde güncel bilgiler kartta görünür.
- **Adım 2 (Negatif Test):** Adres çubuğuna `duzenle.php?id=99999` veya `duzenle.php?id=abc` yazılır.
  - **Beklenen / Gözlenen Sonuç:** Anlaşılır hata mesajı gösterilir (*"Geçersiz kayıt numarası (ID) gönderildi"* veya *"Kayıt bulunamadı veya bu kaydı düzenleme yetkiniz yok"*), form açılmaz.

---

## 3. Kayıt Silme Testi (3. Hafta)

- **Adım 1 (GET Güvenlik Testi):** Tarayıcıdan doğrudan `sil.php?id=1` açılmaya çalışılır.
  - **Beklenen / Gözlenen Sonuç:** `sil.php` yalnızca `POST` kabul ettiği için silme yapılmaz, *"Silme işlemi yalnızca POST isteği ile yapılabilir."* uyarısı ile ana sayfaya yönlendirilir.
- **Adım 2 (POST Testi):** Test kaydının kartındaki **Sil** butonuna basılır ve onay penceresi onaylanır.
  - **Beklenen / Gözlenen Sonuç:** `DELETE` sorgusu çalışır, kayıt veritabanından silinir ve listeden kalkar.

---

## 4. Arama, Filtreleme ve Sıralama Testi (4. Hafta)

- **Adım 1 (Ayrı Arama):** Arama kutusuna `Emre` yazılıp **Uygula**'ya basılır.
  - **Sonuç:** Yalnızca `Emre Kaya` rezervasyonu listelenir, arama kutusunda `Emre` değeri korunur.
- **Adım 2 (Ayrı Filtre):** Durum filtresinden `Boş` seçilir.
  - **Sonuç:** Yalnızca `durum = 'bos'` kayıtları gelir, seçili `Boş` değeri korunur.
- **Adım 3 (Birlikte Kullanım):** Arama kutusuna `Saha A`, Durum filtresine `Dolu`, Sıralama olarak `Tarihe Göre (Yeniden Eskiye)` seçilir.
  - **Sonuç:** Her üç kriter birlikte uygulanır ve form alanlarında seçili değerler korunur.
- **Adım 4 (Sonuç Bulunmayan Arama):** Arama kutusuna `OlmayanMusteriXYZ` yazılır.
  - **Sonuç:** *"Kayıt bulunamadı."* uyarı kutusu ve filtre sıfırlama butonu gösterilir.

---

## 5. İki Hesap Arası Kayıt Sahipliği ve Yetkisiz Erişim Testi (5. Hafta)

- **Adım 1:** `mustafa` hesabıyla giriş yapılır. `mustafa`'ya ait kayıtların (`id: 1..5`) göründüğü, `ahmet`'e ait kayıtların (`id: 6..8`) görünmediği doğrulanır.
- **Adım 2 (Yetkisiz Düzenleme Denemesi):** `mustafa` oturumu açıkken adres çubuğuna `ahmet`'in kaydı olan `duzenle.php?id=6` yazılır.
  - **Beklenen / Gözlenen Sonuç:** Sunucu tarafında `WHERE id = 6 AND kullanici_id = 1` eşleşmediği için *"Kayıt bulunamadı veya bu kaydı düzenleme yetkiniz yok."* mesajı gösterilir; kayıt görüntülenmez ve güncellenemez.
- **Adım 3 (Yetkisiz Silme Denemesi):** `mustafa` oturumu açıkken `sil.php` adresine `id=6` ile `POST` isteği gönderilir.
  - **Beklenen / Gözlenen Sonuç:** `DELETE FROM rezervasyonlar WHERE id = 6 AND kullanici_id = 1` sorgusu `0` satır etkiler, *"Kayıt bulunamadı veya bu kaydı silme yetkiniz yok."* uyarısı verilir.
- **Adım 4 (Çıkış ve Oturum Koruma Testi):** **Çıkış** butonuna basılır (`cikis.php`). Ardından doğrudan `index.php`, `ekle.php` veya `duzenle.php?id=1` açılmaya çalışılır.
  - **Beklenen / Gözlenen Sonuç:** `oturum_kontrol.php` tüm istekleri `giris.php` sayfasına yönlendirir.
- **Adım 5:** `ahmet` / `123456` ile giriş yapılır ve `id: 6` kaydının hâlâ bozulmadan yerinde durduğu doğrulanır.

---

## 6. WhatsApp Mesaj Gönderme Testi (Ek Özellik)

- **Adım 1:** `mustafa` hesabıyla giriş yapılır ve telefon numarası kayıtlı bir **DOLU** rezervasyon kartındaki yeşil **WhatsApp** butonuna tıklanır.
  - **Beklenen / Gözlenen Sonuç:** `#wpMesajModal` penceresi açılır; müşteri adı, saha/tarih/saat bilgisi, normalize edilmiş telefon numarası (`+905...`) ve varsayılan *Rezervasyon Onayı* şablonu otomatik olarak doldurulur.
- **Adım 2:** Hazır şablon menüsünden *Maç Hatırlatma* ve *Ödeme / Kalan Tutar Hatırlatma* seçilir.
  - **Beklenen / Gözlenen Sonuç:** Mesaj metni ve `WhatsApp'ta Gönder` bağlantısının `https://wa.me/905...?text=...` URL'i anlık olarak güncellenir.
- **Adım 3:** Sağ alt köşedeki yüzen WhatsApp butonuna tıklanıp geçersiz bir numara (`123`) ve ardından geçerli bir numara (`0555 111 22 33`) girilir.
  - **Beklenen / Gözlenen Sonuç:** Geçersiz numarada gönder butonu pasif kalır ve uyarı gösterilir; geçerli numarada `+905551112233` formatına çevrilir ve gönder butonu aktifleşir.
