-- =========================================================================
-- Halı Saha Takip Sistemi - Veritabanı Kurulum Dosyası
-- Öğrenci: Mustafa Usta (254309013)
-- Ders: İnternet Programcılığı I (Vize Sonrası 5 Haftalık Proje)
-- =========================================================================

CREATE DATABASE IF NOT EXISTS `halisaha_takip`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `halisaha_takip`;

-- Mevcut tablolar varsa temiz kurulum için sırayla kaldır
DROP TABLE IF EXISTS `rezervasyonlar`;
DROP TABLE IF EXISTS `kullanicilar`;

-- 1. Kullanıcılar Tablosu (5. Hafta)
CREATE TABLE `kullanicilar` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kullanici_adi` VARCHAR(50) NOT NULL,
  `ad_soyad` VARCHAR(100) NOT NULL,
  `sifre_hash` VARCHAR(255) NOT NULL,
  `olusturma_tarihi` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_kullanici_adi` (`kullanici_adi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Rezervasyonlar / Saha Kayıtları Tablosu (1. - 5. Hafta)
CREATE TABLE `rezervasyonlar` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kullanici_id` INT UNSIGNED NOT NULL,
  `saha_adi` VARCHAR(100) NOT NULL,
  `tarih` DATE NOT NULL,
  `saat` VARCHAR(30) NOT NULL,
  `fiyat` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `kapora` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `durum` ENUM('bos', 'dolu') NOT NULL DEFAULT 'bos',
  `musteri` VARCHAR(100) NOT NULL DEFAULT '-',
  `telefon` VARCHAR(25) NOT NULL DEFAULT '-',
  `odeme_durumu` VARCHAR(50) NOT NULL DEFAULT '-',
  `olusturma_tarihi` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_kullanici_id` (`kullanici_id`),
  KEY `idx_durum` (`durum`),
  KEY `idx_tarih` (`tarih`),
  CONSTRAINT `fk_rezervasyon_kullanici`
    FOREIGN KEY (`kullanici_id`) REFERENCES `kullanicilar` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================================================================
-- Test Hesapları (Her iki hesabın şifresi: 123456)
-- Parolalar PHP password_hash('123456', PASSWORD_DEFAULT) ile üretilmiştir.
-- =========================================================================
INSERT INTO `kullanicilar` (`id`, `kullanici_adi`, `ad_soyad`, `sifre_hash`) VALUES
(1, 'mustafa', 'Mustafa Usta', '$2y$10$cbyTBQI6Om/2PnNVK0LGteqjcN8cpkbOw3jfHBzIBU.r7C12S6TUm'),
(2, 'ahmet', 'Ahmet Yılmaz', '$2y$10$cbyTBQI6Om/2PnNVK0LGteqjcN8cpkbOw3jfHBzIBU.r7C12S6TUm');

-- =========================================================================
-- Örnek Kayıtlar (1. Test Hesabı: mustafa - id: 1)
-- =========================================================================
INSERT INTO `rezervasyonlar`
(`kullanici_id`, `saha_adi`, `tarih`, `saat`, `fiyat`, `kapora`, `durum`, `musteri`, `telefon`, `odeme_durumu`) VALUES
(1, 'Saha A (Açık Saha)', '2026-12-17', '19:00 - 20:00', 1200.00, 400.00, 'dolu', 'Emre Kaya', '0555 111 22 33', 'Kapora Alındı'),
(1, 'Saha B (Kapalı Saha)', '2026-12-17', '19:00 - 20:00', 1400.00, 0.00, 'bos', '-', '-', '-'),
(1, 'Saha A (Açık Saha)', '2026-12-17', '20:00 - 21:00', 1200.00, 1200.00, 'dolu', 'Mehmet Demir', '0532 999 88 77', 'Ödendi'),
(1, 'Saha B (Kapalı Saha)', '2026-12-18', '21:00 - 22:00', 1400.00, 500.00, 'dolu', 'Caner Öz', '0544 333 22 11', 'Kapora Alındı'),
(1, 'Saha C (VIP Kapalı)', '2026-12-18', '22:00 - 23:00', 1600.00, 0.00, 'bos', '-', '-', '-');

-- =========================================================================
-- Örnek Kayıtlar (2. Test Hesabı: ahmet - id: 2)
-- =========================================================================
INSERT INTO `rezervasyonlar`
(`kullanici_id`, `saha_adi`, `tarih`, `saat`, `fiyat`, `kapora`, `durum`, `musteri`, `telefon`, `odeme_durumu`) VALUES
(2, 'Merkez Saha 1 (Açık)', '2026-12-17', '20:00 - 21:00', 1100.00, 1100.00, 'dolu', 'Burak Şahin', '0505 444 55 66', 'Ödendi'),
(2, 'Merkez Saha 2 (Kapalı)', '2026-12-17', '21:00 - 22:00', 1350.00, 0.00, 'bos', '-', '-', '-'),
(2, 'Merkez Saha 1 (Açık)', '2026-12-19', '19:00 - 20:00', 1100.00, 350.00, 'dolu', 'Kerem Aktürk', '0533 777 88 99', 'Kapora Alındı');

-- =========================================================================
-- 1. Hafta Kontrol Sorguları (Referans):
-- SELECT * FROM rezervasyonlar;
-- SELECT * FROM rezervasyonlar WHERE id = 1;
-- =========================================================================
