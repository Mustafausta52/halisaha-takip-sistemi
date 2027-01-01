<?php
/**
 * Kullanıcı Giriş Sayfası
 * 5. Hafta Görevi: password_verify() ile doğrulama ve PHP oturumu başlatma.
 */
session_start();
require_once 'baglan.php';

if (!empty($_SESSION['kullanici_id'])) {
    header('Location: index.php');
    exit;
}

$hata = $_SESSION['hata_mesaji'] ?? '';
unset($_SESSION['hata_mesaji']);

$basari = $_SESSION['basari_mesaji'] ?? '';
unset($_SESSION['basari_mesaji']);

$kullanici_adi = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kullanici_adi = trim((string)($_POST['kullanici_adi'] ?? ''));
    $sifre         = (string)($_POST['sifre'] ?? '');

    if ($kullanici_adi === '' || $sifre === '') {
        $hata = 'Kullanıcı adı ve şifre alanları zorunludur.';
    } else {
        $sorgu = $pdo->prepare('SELECT id, kullanici_adi, ad_soyad, sifre_hash FROM kullanicilar WHERE kullanici_adi = :kullanici_adi LIMIT 1');
        $sorgu->execute([':kullanici_adi' => $kullanici_adi]);
        $kullanici = $sorgu->fetch();

        if ($kullanici && password_verify($sifre, $kullanici['sifre_hash'])) {
            session_regenerate_id(true);
            $_SESSION['kullanici_id']  = (int)$kullanici['id'];
            $_SESSION['kullanici_adi'] = $kullanici['kullanici_adi'];
            $_SESSION['ad_soyad']      = $kullanici['ad_soyad'];
            $_SESSION['basari_mesaji'] = 'Hoş geldiniz, ' . $kullanici['ad_soyad'] . '!';

            header('Location: index.php');
            exit;
        } else {
            $hata = 'Kullanıcı adı veya şifre hatalı.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş Yap - Halı Saha Takip Sistemi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="stil.css" rel="stylesheet">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="app-header p-4 text-center">
            <i class="fa-solid fa-futbol fa-2x mb-2"></i>
            <h4 class="mb-1 fw-bold">Halı Saha Takip Sistemi</h4>
            <p class="mb-0 small opacity-75">Yönetim Paneline Giriş</p>
        </div>
        <div class="p-4">
            <?php if ($hata !== ''): ?>
                <div class="alert alert-danger py-2">
                    <i class="fa-solid fa-circle-exclamation me-1"></i><?= guvenli($hata) ?>
                </div>
            <?php endif; ?>

            <?php if ($basari !== ''): ?>
                <div class="alert alert-success py-2">
                    <i class="fa-solid fa-circle-check me-1"></i><?= guvenli($basari) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="giris.php" novalidate>
                <div class="mb-3">
                    <label for="kullanici_adi" class="form-label fw-semibold">Kullanıcı Adı</label>
                    <input type="text" class="form-control" id="kullanici_adi" name="kullanici_adi"
                           value="<?= guvenli($kullanici_adi) ?>" required autofocus placeholder="ör. mustafa">
                </div>
                <div class="mb-3">
                    <label for="sifre" class="form-label fw-semibold">Şifre</label>
                    <input type="password" class="form-control" id="sifre" name="sifre" required placeholder="••••••">
                </div>
                <button type="submit" class="btn btn-mor w-100 fw-semibold py-2">
                    <i class="fa-solid fa-right-to-bracket me-1"></i> Giriş Yap
                </button>
            </form>

            <div class="text-center mt-3">
                <span class="text-muted small">Hesabınız yok mu?</span>
                <a href="kayit_ol.php" class="small fw-semibold text-decoration-none">Yeni Hesap Oluştur</a>
            </div>

            <hr class="my-3">
            <div class="small text-muted bg-light p-2 rounded border">
                <strong>Test Hesapları:</strong><br>
                1) <code>mustafa</code> / <code>123456</code><br>
                2) <code>ahmet</code> / <code>123456</code>
            </div>
        </div>
    </div>
</div>
</body>
</html>
