<?php
/**
 * Veritabanı Bağlantısı (PDO) ve Ortak Yardımcı Fonksiyonlar
 * 2. Hafta Görevi: Bağlantı kodunu tek bir dosyada tutma ve XSS koruması.
 */

$db_host = 'localhost';
$db_ad   = 'halisaha_takip';
$db_kull = 'root';
$db_sifr = '1234'; // MySQL84 varsayılan şifresi (XAMPP şifresizse aşağıda otomatik '' denenir)
$db_char = 'utf8mb4';

$dsn = "mysql:host={$db_host};dbname={$db_ad};charset={$db_char}";

$pdo_ayarlar = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $db_kull, $db_sifr, $pdo_ayarlar);
} catch (PDOException $e) {
    try {
        // Standart şifresiz XAMPP MySQL kurulumları için yedek bağlantı
        $pdo = new PDO($dsn, $db_kull, '', $pdo_ayarlar);
    } catch (PDOException $e2) {
        http_response_code(500);
        die('Veritabanı bağlantısı kurulamadı. Lütfen MySQL84 (veya XAMPP MySQL) servisinin çalıştığından ve "kurulum.sql" dosyasının içe aktarıldığından emin olun.');
    }
}

/**
 * Kullanıcıdan gelen metinleri HTML çıktısında XSS'e karşı güvenli hâle getirir.
 */
function guvenli(?string $metin): string
{
    return htmlspecialchars((string)$metin, ENT_QUOTES, 'UTF-8');
}

/**
 * Rezervasyon formu verilerini sunucu tarafında doğrular.
 *
 * @return array{hatalar: array<string, string>, temiz: array<string, mixed>}
 */
function formuDogrula(array $veri): array
{
    $hatalar = [];

    $saha_adi     = trim((string)($veri['saha_adi'] ?? ''));
    $tarih        = trim((string)($veri['tarih'] ?? ''));
    $saat         = trim((string)($veri['saat'] ?? ''));
    $fiyat_ham    = trim((string)($veri['fiyat'] ?? ''));
    $kapora_ham   = trim((string)($veri['kapora'] ?? '0'));
    $durum        = trim((string)($veri['durum'] ?? 'bos'));
    $musteri      = trim((string)($veri['musteri'] ?? ''));
    $telefon      = trim((string)($veri['telefon'] ?? ''));
    $odeme_durumu = trim((string)($veri['odeme_durumu'] ?? ''));

    if ($saha_adi === '') {
        $hatalar['saha_adi'] = 'Saha adı zorunludur.';
    } elseif (mb_strlen($saha_adi) > 100) {
        $hatalar['saha_adi'] = 'Saha adı en fazla 100 karakter olabilir.';
    }

    if ($tarih === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tarih)) {
        $hatalar['tarih'] = 'Geçerli bir tarih seçiniz (YYYY-AA-GG).';
    }

    if ($saat === '') {
        $hatalar['saat'] = 'Saat aralığı zorunludur (ör. 19:00 - 20:00).';
    } elseif (mb_strlen($saat) > 30) {
        $hatalar['saat'] = 'Saat aralığı en fazla 30 karakter olabilir.';
    }

    if ($fiyat_ham === '' || !is_numeric($fiyat_ham) || (float)$fiyat_ham <= 0) {
        $hatalar['fiyat'] = 'Saha ücreti 0\'dan büyük sayısal bir değer olmalıdır.';
    }

    if ($kapora_ham === '' || !is_numeric($kapora_ham) || (float)$kapora_ham < 0) {
        $hatalar['kapora'] = 'Kapora / alınan tutar 0 veya pozitif bir sayı olmalıdır.';
    } elseif (is_numeric($fiyat_ham) && (float)$kapora_ham > (float)$fiyat_ham) {
        $hatalar['kapora'] = 'Alınan tutar saha ücretinden büyük olamaz.';
    }

    if (!in_array($durum, ['bos', 'dolu'], true)) {
        $hatalar['durum'] = 'Geçersiz saha durumu seçildi.';
    }

    if ($durum === 'dolu') {
        if ($musteri === '' || $musteri === '-') {
            $hatalar['musteri'] = 'Dolu rezervasyonlarda müşteri adı soyadı zorunludur.';
        }
        if ($telefon === '' || $telefon === '-') {
            $hatalar['telefon'] = 'Dolu rezervasyonlarda telefon numarası zorunludur.';
        }
        if ($odeme_durumu === '' || $odeme_durumu === '-') {
            $odeme_durumu = 'Kapora Alındı';
        }
    } else {
        // Boş saha kaydında müşteri/ödeme alanlarını temizle
        $musteri      = '-';
        $telefon      = '-';
        $odeme_durumu = '-';
        $kapora_ham   = '0';
    }

    return [
        'hatalar' => $hatalar,
        'temiz'   => [
            'saha_adi'     => $saha_adi,
            'tarih'        => $tarih,
            'saat'         => $saat,
            'fiyat'        => is_numeric($fiyat_ham) ? round((float)$fiyat_ham, 2) : 0.0,
            'kapora'       => is_numeric($kapora_ham) ? round((float)$kapora_ham, 2) : 0.0,
            'durum'        => $durum,
            'musteri'      => $musteri,
            'telefon'      => $telefon,
            'odeme_durumu' => $odeme_durumu,
        ],
    ];
}

/**
 * Telefon numarasını WhatsApp (wa.me) formatına (ülke kodu ile, sadece rakam) dönüştürür.
 * Örn: "0551 107 70 71" -> "905511077071"
 */
function whatsappTelefonNormalize(?string $telefon): string
{
    $rakamlar = preg_replace('/\D+/', '', (string)$telefon);
    if ($rakamlar === null || $rakamlar === '') {
        return '';
    }

    if (strpos($rakamlar, '00') === 0) {
        $rakamlar = substr($rakamlar, 2);
    }

    if (strlen($rakamlar) === 10 && strpos($rakamlar, '5') === 0) {
        return '90' . $rakamlar;
    }

    if (strlen($rakamlar) === 11 && strpos($rakamlar, '05') === 0) {
        return '90' . substr($rakamlar, 1);
    }

    if (strlen($rakamlar) === 12 && strpos($rakamlar, '905') === 0) {
        return $rakamlar;
    }

    return (strlen($rakamlar) >= 10 && strlen($rakamlar) <= 15) ? $rakamlar : '';
}

/**
 * Verilen telefon numarası ve mesaj metni için güvenli wa.me bağlantısı üretir.
 */
function whatsappMesajLinki(?string $telefon, string $mesaj = ''): string
{
    $numara = whatsappTelefonNormalize($telefon);
    if ($numara === '') {
        return '';
    }

    $url = 'https://wa.me/' . $numara;
    if ($mesaj !== '') {
        $url .= '?text=' . rawurlencode($mesaj);
    }

    return $url;
}
