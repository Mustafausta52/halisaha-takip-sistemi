<?php
/**
 * Kayıt Silme İşlemi
 * 3. Hafta: Yalnızca POST isteğiyle çalışma ve PDO prepared statement (DELETE) kullanma
 * 5. Hafta: Kayıt sahipliği kontrolü (WHERE id = :id AND kullanici_id = :kullanici_id)
 */
require_once 'oturum_kontrol.php';
require_once 'baglan.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['hata_mesaji'] = 'Silme işlemi yalnızca POST isteği ile yapılabilir.';
    header('Location: index.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false || $id === null) {
    $_SESSION['hata_mesaji'] = 'Silinecek kayıt için geçersiz ID gönderildi.';
    header('Location: index.php');
    exit;
}

$sil = $pdo->prepare('DELETE FROM rezervasyonlar WHERE id = :id AND kullanici_id = :kullanici_id');
$sil->execute([
    ':id'           => $id,
    ':kullanici_id' => $aktif_kullanici_id,
]);

if ($sil->rowCount() > 0) {
    $_SESSION['basari_mesaji'] = '#' . $id . ' numaralı kayıt başarıyla silindi.';
} else {
    $_SESSION['hata_mesaji'] = 'Kayıt bulunamadı veya bu kaydı silme yetkiniz yok.';
}

header('Location: index.php');
exit;
