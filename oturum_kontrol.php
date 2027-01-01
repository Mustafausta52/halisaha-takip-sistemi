<?php
/**
 * Oturum Kontrolü ve Flash Mesaj Yardımcıları
 * 5. Hafta Görevi: Kayıt sayfalarına erişim için giriş yapılmasını zorunlu tutma.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Kullanıcı giriş yapmamışsa giriş sayfasına yönlendir
if (empty($_SESSION['kullanici_id'])) {
    $_SESSION['hata_mesaji'] = 'Devam etmek için lütfen giriş yapın.';
    header('Location: giris.php');
    exit;
}

$aktif_kullanici_id   = (int)$_SESSION['kullanici_id'];
$aktif_kullanici_adi  = (string)($_SESSION['kullanici_adi'] ?? '');
$aktif_ad_soyad       = (string)($_SESSION['ad_soyad'] ?? 'Kullanıcı');
