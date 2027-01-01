<?php
/**
 * Kayıt Güncelleme Sayfası
 * 3. Hafta: id üzerinden kaydı getirme, doğrulama, UPDATE (PDO prepared statement)
 *           ve geçersiz/bulunmayan id durumunda anlaşılır mesaj gösterme.
 * 5. Hafta: Sunucu tarafında kayıt sahipliği kontrolü (kullanici_id).
 */
require_once 'oturum_kontrol.php';
require_once 'baglan.php';

$id_ham = $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['id'] ?? null) : ($_GET['id'] ?? null);
$id     = filter_var($id_ham, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

$kayit = null;
$erisim_hatasi = '';

if ($id === false) {
    $erisim_hatasi = 'Geçersiz kayıt numarası (ID) gönderildi.';
} else {
    // Kaydı hem id hem de oturumdaki kullanıcı kimliğiyle sorgula (Kayıt sahipliği kontrolü)
    $sorgu = $pdo->prepare('SELECT * FROM rezervasyonlar WHERE id = :id AND kullanici_id = :kullanici_id LIMIT 1');
    $sorgu->execute([
        ':id'           => $id,
        ':kullanici_id' => $aktif_kullanici_id,
    ]);
    $kayit = $sorgu->fetch();

    if (!$kayit) {
        $erisim_hatasi = 'Kayıt bulunamadı veya bu kaydı düzenleme yetkiniz yok.';
    }
}

$hatalar = [];
$form = $kayit ? [
    'saha_adi'     => $kayit['saha_adi'],
    'tarih'        => $kayit['tarih'],
    'saat'         => $kayit['saat'],
    'fiyat'        => (string)$kayit['fiyat'],
    'kapora'       => (string)$kayit['kapora'],
    'durum'        => $kayit['durum'],
    'musteri'      => $kayit['musteri'] === '-' ? '' : $kayit['musteri'],
    'telefon'      => $kayit['telefon'] === '-' ? '' : $kayit['telefon'],
    'odeme_durumu' => $kayit['odeme_durumu'],
] : [];

if ($erisim_hatasi === '' && $_SERVER['REQUEST_METHOD'] === 'POST') {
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
        $guncelle = $pdo->prepare('
            UPDATE rezervasyonlar
            SET saha_adi = :saha_adi,
                tarih = :tarih,
                saat = :saat,
                fiyat = :fiyat,
                kapora = :kapora,
                durum = :durum,
                musteri = :musteri,
                telefon = :telefon,
                odeme_durumu = :odeme_durumu
            WHERE id = :id AND kullanici_id = :kullanici_id
        ');
        $guncelle->execute([
            ':saha_adi'     => $temiz['saha_adi'],
            ':tarih'        => $temiz['tarih'],
            ':saat'         => $temiz['saat'],
            ':fiyat'        => $temiz['fiyat'],
            ':kapora'       => $temiz['kapora'],
            ':durum'        => $temiz['durum'],
            ':musteri'      => $temiz['musteri'],
            ':telefon'      => $temiz['telefon'],
            ':odeme_durumu' => $temiz['odeme_durumu'],
            ':id'           => $id,
            ':kullanici_id' => $aktif_kullanici_id,
        ]);

        $_SESSION['basari_mesaji'] = '#' . $id . ' numaralı kayıt başarıyla güncellendi.';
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
    <title>Kayıt Düzenle - Halı Saha Takip Sistemi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="stil.css" rel="stylesheet">
</head>
<body>

<header class="app-header py-3 mb-4">
    <div class="container d-flex justify-content-between align-items-center">
        <h1 class="h4 mb-0 fw-bold"><i class="fa-solid fa-pen-to-square me-2"></i>Kayıt Düzenle</h1>
        <a href="index.php" class="btn btn-outline-light btn-sm">
            <i class="fa-solid fa-arrow-left me-1"></i> Listeye Dön
        </a>
    </div>
</header>

<main class="container pb-5" style="max-width: 720px;">
    <?php if ($erisim_hatasi !== ''): ?>
        <div class="alert alert-danger p-4 shadow-sm">
            <h5 class="fw-bold mb-2"><i class="fa-solid fa-shield-halved me-2"></i>Erişim / Kayıt Hatası</h5>
            <p class="mb-3"><?= guvenli($erisim_hatasi) ?></p>
            <a href="index.php" class="btn btn-mor btn-sm">Ana Sayfaya Dön</a>
        </div>
    <?php else: ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="mb-3 text-muted small">
                    Düzenlenen Kayıt: <strong>#<?= (int)$id ?></strong>
                </div>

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

                <form method="POST" action="duzenle.php?id=<?= (int)$id ?>" novalidate>
                    <input type="hidden" name="id" value="<?= (int)$id ?>">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="saha_adi" class="form-label fw-semibold">Saha Adı *</label>
                            <input type="text" class="form-control <?= isset($hatalar['saha_adi']) ? 'is-invalid' : '' ?>"
                                   id="saha_adi" name="saha_adi" value="<?= guvenli($form['saha_adi']) ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label for="tarih" class="form-label fw-semibold">Tarih *</label>
                            <input type="date" class="form-control <?= isset($hatalar['tarih']) ? 'is-invalid' : '' ?>"
                                   id="tarih" name="tarih" value="<?= guvenli($form['tarih']) ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label for="saat" class="form-label fw-semibold">Saat Aralığı *</label>
                            <input type="text" class="form-control <?= isset($hatalar['saat']) ? 'is-invalid' : '' ?>"
                                   id="saat" name="saat" value="<?= guvenli($form['saat']) ?>" required>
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
                                   id="musteri" name="musteri" value="<?= guvenli($form['musteri']) ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="telefon" class="form-label fw-semibold">Telefon Numarası</label>
                            <input type="text" class="form-control <?= isset($hatalar['telefon']) ? 'is-invalid' : '' ?>"
                                   id="telefon" name="telefon" value="<?= guvenli($form['telefon']) ?>">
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
                            <i class="fa-solid fa-floppy-disk me-1"></i> Değişiklikleri Kaydet
                        </button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</main>
</body>
</html>
