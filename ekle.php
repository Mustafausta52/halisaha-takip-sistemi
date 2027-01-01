<?php
/**
 * Yeni Saha / Rezervasyon Kaydı Ekleme Sayfası
 * 2. Hafta: Sunucu tarafı doğrulama ve PDO hazırlanan sorgu (INSERT)
 * 5. Hafta: Kayıt eklerken kullanıcı kimliğini oturumdan alma
 */
require_once 'oturum_kontrol.php';
require_once 'baglan.php';

$hatalar = [];
$form = [
    'saha_adi'     => '',
    'tarih'        => date('Y-m-d'),
    'saat'         => '19:00 - 20:00',
    'fiyat'        => '1200',
    'kapora'       => '0',
    'durum'        => 'bos',
    'musteri'      => '',
    'telefon'      => '',
    'odeme_durumu' => 'Kapora Alındı',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sonuc   = formuDogrula($_POST);
    $hatalar = $sonuc['hatalar'];
    $form    = [
        'saha_adi'     => (string)($_POST['saha_adi'] ?? ''),
        'tarih'        => (string)($_POST['tarih'] ?? ''),
        'saat'         => (string)($_POST['saat'] ?? ''),
        'fiyat'        => (string)($_POST['fiyat'] ?? ''),
        'kapora'       => (string)($_POST['kapora'] ?? '0'),
        'durum'        => (string)($_POST['durum'] ?? 'bos'),
        'musteri'      => (string)($_POST['musteri'] ?? ''),
        'telefon'      => (string)($_POST['telefon'] ?? ''),
        'odeme_durumu' => (string)($_POST['odeme_durumu'] ?? ''),
    ];

    if (empty($hatalar)) {
        $temiz = $sonuc['temiz'];
        $sql = 'INSERT INTO rezervasyonlar
                (kullanici_id, saha_adi, tarih, saat, fiyat, kapora, durum, musteri, telefon, odeme_durumu)
                VALUES
                (:kullanici_id, :saha_adi, :tarih, :saat, :fiyat, :kapora, :durum, :musteri, :telefon, :odeme_durumu)';
        $sorgu = $pdo->prepare($sql);
        $sorgu->execute([
            ':kullanici_id' => $aktif_kullanici_id,
            ':saha_adi'     => $temiz['saha_adi'],
            ':tarih'        => $temiz['tarih'],
            ':saat'         => $temiz['saat'],
            ':fiyat'        => $temiz['fiyat'],
            ':kapora'       => $temiz['kapora'],
            ':durum'        => $temiz['durum'],
            ':musteri'      => $temiz['musteri'],
            ':telefon'      => $temiz['telefon'],
            ':odeme_durumu' => $temiz['odeme_durumu'],
        ]);

        $_SESSION['basari_mesaji'] = 'Yeni saha / rezervasyon kaydı başarıyla eklendi.';
        header('Location: index.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yeni Kayıt Ekle - Halı Saha Takip Sistemi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="stil.css" rel="stylesheet">
</head>
<body>

<header class="app-header py-3 mb-4">
    <div class="container d-flex justify-content-between align-items-center">
        <h1 class="h4 mb-0 fw-bold"><i class="fa-solid fa-plus-circle me-2"></i>Yeni Kayıt Ekle</h1>
        <a href="index.php" class="btn btn-outline-light btn-sm">
            <i class="fa-solid fa-arrow-left me-1"></i> Listeye Dön
        </a>
    </div>
</header>

<main class="container pb-5" style="max-width: 720px;">
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <?php if (!empty($hatalar)): ?>
                <div class="alert alert-danger">
                    <strong>Lütfen aşağıdaki <?= count($hatalar) ?> hatayı düzeltin:</strong>
                    <ul class="mb-0 mt-1">
                        <?php foreach ($hatalar as $hata): ?>
                            <li><?= guvenli($hata) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="ekle.php" novalidate>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="saha_adi" class="form-label fw-semibold">Saha Adı *</label>
                        <input type="text" class="form-control <?= isset($hatalar['saha_adi']) ? 'is-invalid' : '' ?>"
                               id="saha_adi" name="saha_adi" value="<?= guvenli($form['saha_adi']) ?>"
                               placeholder="ör. Saha A (Açık Saha)" required>
                    </div>
                    <div class="col-md-3">
                        <label for="tarih" class="form-label fw-semibold">Tarih *</label>
                        <input type="date" class="form-control <?= isset($hatalar['tarih']) ? 'is-invalid' : '' ?>"
                               id="tarih" name="tarih" value="<?= guvenli($form['tarih']) ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label for="saat" class="form-label fw-semibold">Saat Aralığı *</label>
                        <input type="text" class="form-control <?= isset($hatalar['saat']) ? 'is-invalid' : '' ?>"
                               id="saat" name="saat" value="<?= guvenli($form['saat']) ?>"
                               placeholder="19:00 - 20:00" required>
                    </div>

                    <div class="col-md-4">
                        <label for="fiyat" class="form-label fw-semibold">Saha Ücreti (TL) *</label>
                        <input type="number" step="0.01" class="form-control <?= isset($hatalar['fiyat']) ? 'is-invalid' : '' ?>"
                               id="fiyat" name="fiyat" value="<?= guvenli($form['fiyat']) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label for="durum" class="form-label fw-semibold">Durum *</label>
                        <select class="form-select <?= isset($hatalar['durum']) ? 'is-invalid' : '' ?>" id="durum" name="durum">
                            <option value="bos" <?= $form['durum'] === 'bos' ? 'selected' : '' ?>>Boş</option>
                            <option value="dolu" <?= $form['durum'] === 'dolu' ? 'selected' : '' ?>>Dolu (Rezerveli)</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="kapora" class="form-label fw-semibold">Alınan Kapora (TL)</label>
                        <input type="number" step="0.01" class="form-control <?= isset($hatalar['kapora']) ? 'is-invalid' : '' ?>"
                               id="kapora" name="kapora" value="<?= guvenli($form['kapora']) ?>">
                    </div>

                    <div class="col-md-4">
                        <label for="musteri" class="form-label fw-semibold">Müşteri Ad Soyad</label>
                        <input type="text" class="form-control <?= isset($hatalar['musteri']) ? 'is-invalid' : '' ?>"
                               id="musteri" name="musteri" value="<?= guvenli($form['musteri']) ?>"
                               placeholder="Dolu ise zorunlu">
                    </div>
                    <div class="col-md-4">
                        <label for="telefon" class="form-label fw-semibold">Telefon Numarası</label>
                        <input type="text" class="form-control <?= isset($hatalar['telefon']) ? 'is-invalid' : '' ?>"
                               id="telefon" name="telefon" value="<?= guvenli($form['telefon']) ?>"
                               placeholder="0555 111 22 33">
                    </div>
                    <div class="col-md-4">
                        <label for="odeme_durumu" class="form-label fw-semibold">Ödeme Durumu</label>
                        <select class="form-select" id="odeme_durumu" name="odeme_durumu">
                            <option value="Kapora Alındı" <?= $form['odeme_durumu'] === 'Kapora Alındı' ? 'selected' : '' ?>>Kapora Alındı</option>
                            <option value="Ödendi" <?= $form['odeme_durumu'] === 'Ödendi' ? 'selected' : '' ?>>Ödendi</option>
                            <option value="Nakit" <?= $form['odeme_durumu'] === 'Nakit' ? 'selected' : '' ?>>Nakit</option>
                            <option value="Kredi Kartı" <?= $form['odeme_durumu'] === 'Kredi Kartı' ? 'selected' : '' ?>>Kredi Kartı</option>
                            <option value="IBAN / Havale" <?= $form['odeme_durumu'] === 'IBAN / Havale' ? 'selected' : '' ?>>IBAN / Havale</option>
                        </select>
                    </div>
                </div>

                <div class="mt-4 d-flex justify-content-end gap-2">
                    <a href="index.php" class="btn btn-outline-secondary">İptal</a>
                    <button type="submit" class="btn btn-mor px-4">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Kaydet
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>
</body>
</html>
