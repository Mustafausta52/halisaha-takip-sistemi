<?php
/**
 * Yeni Kullanıcı Kayıt Sayfası
 * 5. Hafta Görevi: Parolayı password_hash() ile güvenli saklama.
 */
session_start();
require_once 'baglan.php';

if (!empty($_SESSION['kullanici_id'])) {
    header('Location: index.php');
    exit;
}

$hatalar = [];
$kullanici_adi = '';
$ad_soyad      = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kullanici_adi = trim((string)($_POST['kullanici_adi'] ?? ''));
    $ad_soyad      = trim((string)($_POST['ad_soyad'] ?? ''));
    $sifre         = (string)($_POST['sifre'] ?? '');
    $sifre_tekrar  = (string)($_POST['sifre_tekrar'] ?? '');

    if ($kullanici_adi === '' || !preg_match('/^[a-zA-Z0-9_]{3,30}$/', $kullanici_adi)) {
        $hatalar[] = 'Kullanıcı adı 3-30 karakter arası, yalnızca harf, rakam ve alt çizgi içermelidir.';
    }
    if ($ad_soyad === '') {
        $hatalar[] = 'Ad Soyad alanı zorunludur.';
    }
    if (strlen($sifre) < 6) {
        $hatalar[] = 'Şifre en az 6 karakter olmalıdır.';
    } elseif ($sifre !== $sifre_tekrar) {
        $hatalar[] = 'Şifre ve şifre tekrarı birbiriyle eşleşmiyor.';
    }

    if (empty($hatalar)) {
        $kontrol = $pdo->prepare('SELECT id FROM kullanicilar WHERE kullanici_adi = :kullanici_adi LIMIT 1');
        $kontrol->execute([':kullanici_adi' => $kullanici_adi]);
        if ($kontrol->fetch()) {
            $hatalar[] = 'Bu kullanıcı adı zaten kullanılıyor.';
        } else {
            $sifre_hash = password_hash($sifre, PASSWORD_DEFAULT);
            $ekle = $pdo->prepare('INSERT INTO kullanicilar (kullanici_adi, ad_soyad, sifre_hash) VALUES (:kullanici_adi, :ad_soyad, :sifre_hash)');
            $ekle->execute([
                ':kullanici_adi' => $kullanici_adi,
                ':ad_soyad'      => $ad_soyad,
                ':sifre_hash'    => $sifre_hash,
            ]);

            $_SESSION['basari_mesaji'] = 'Hesabınız oluşturuldu. Şimdi giriş yapabilirsiniz.';
            header('Location: giris.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kayıt Ol - Halı Saha Takip Sistemi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="stil.css" rel="stylesheet">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="app-header p-4 text-center">
            <i class="fa-solid fa-user-plus fa-2x mb-2"></i>
            <h4 class="mb-1 fw-bold">Yeni Hesap Oluştur</h4>
            <p class="mb-0 small opacity-75">Halı Saha Takip Sistemi</p>
        </div>
        <div class="p-4">
            <?php if (!empty($hatalar)): ?>
                <div class="alert alert-danger py-2">
                    <ul class="mb-0 ps-3">
                        <?php foreach ($hatalar as $h): ?>
                            <li><?= guvenli($h) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="kayit_ol.php" novalidate>
                <div class="mb-3">
                    <label for="ad_soyad" class="form-label fw-semibold">Ad Soyad</label>
                    <input type="text" class="form-control" id="ad_soyad" name="ad_soyad"
                           value="<?= guvenli($ad_soyad) ?>" required placeholder="ör. Mustafa Usta">
                </div>
                <div class="mb-3">
                    <label for="kullanici_adi" class="form-label fw-semibold">Kullanıcı Adı</label>
                    <input type="text" class="form-control" id="kullanici_adi" name="kullanici_adi"
                           value="<?= guvenli($kullanici_adi) ?>" required placeholder="ör. mustafa25">
                </div>
                <div class="mb-3">
                    <label for="sifre" class="form-label fw-semibold">Şifre</label>
                    <input type="password" class="form-control" id="sifre" name="sifre" required placeholder="En az 6 karakter">
                </div>
                <div class="mb-3">
                    <label for="sifre_tekrar" class="form-label fw-semibold">Şifre Tekrar</label>
                    <input type="password" class="form-control" id="sifre_tekrar" name="sifre_tekrar" required placeholder="Şifreyi tekrar girin">
                </div>
                <button type="submit" class="btn btn-mor w-100 fw-semibold py-2">
                    <i class="fa-solid fa-check me-1"></i> Kayıt Ol
                </button>
            </form>

            <div class="text-center mt-3">
                <a href="giris.php" class="small fw-semibold text-decoration-none">
                    <i class="fa-solid fa-arrow-left me-1"></i> Giriş Sayfasına Dön
                </a>
            </div>
        </div>
    </div>
</div>
</body>
</html>
