<?php
/**
 * Ana Panel: Listeleme, Arama, Filtreleme ve Sıralama
 * 2. Hafta: PDO ile MySQL listeleme ve htmlspecialchars() kullanımı
 * 4. Hafta: Arama, filtreleme (birlikte) ve kodda tanımlı sıralama seçenekleri
 * 5. Hafta: Oturum kontrolü ve kullanıcıya özel kayıt sahipliği
 */
require_once 'oturum_kontrol.php';
require_once 'baglan.php';

$basari_mesaji = $_SESSION['basari_mesaji'] ?? '';
unset($_SESSION['basari_mesaji']);

$hata_mesaji = $_SESSION['hata_mesaji'] ?? '';
unset($_SESSION['hata_mesaji']);

// Arama, filtreleme ve sıralama parametrelerini al
$arama  = trim((string)($_GET['arama'] ?? ''));
$durum  = trim((string)($_GET['durum'] ?? ''));
$saha   = trim((string)($_GET['saha'] ?? ''));
$sirala = trim((string)($_GET['sirala'] ?? 'tarih_asc'));

// 4. Hafta: Sıralama seçenekleri kodda önceden belirlenir (SQL Injection koruması)
$izinli_siralamalar = [
    'tarih_asc'  => ['etiket' => 'Tarihe Göre (Eskiden Yeniye)', 'sql' => 'tarih ASC, saat ASC, id ASC'],
    'tarih_desc' => ['etiket' => 'Tarihe Göre (Yeniden Eskiye)', 'sql' => 'tarih DESC, saat DESC, id DESC'],
    'id_asc'     => ['etiket' => 'Kayıt ID (Artan)',             'sql' => 'id ASC'],
    'id_desc'    => ['etiket' => 'Kayıt ID (Azalan)',            'sql' => 'id DESC'],
];

if (!array_key_exists($sirala, $izinli_siralamalar)) {
    $sirala = 'tarih_asc';
}

// Dinamik WHERE koşulları (Her zaman oturumdaki kullanıcıya göre filtrelenir)
$kosullar = ['kullanici_id = :kullanici_id'];
$parametreler = [':kullanici_id' => $aktif_kullanici_id];

if ($arama !== '') {
    $kosullar[] = '(saha_adi LIKE :arama_saha OR musteri LIKE :arama_musteri OR telefon LIKE :arama_tel)';
    $aranan_ifade = '%' . $arama . '%';
    $parametreler[':arama_saha']    = $aranan_ifade;
    $parametreler[':arama_musteri'] = $aranan_ifade;
    $parametreler[':arama_tel']     = $aranan_ifade;
}

if (in_array($durum, ['bos', 'dolu'], true)) {
    $kosullar[] = 'durum = :durum';
    $parametreler[':durum'] = $durum;
} else {
    $durum = '';
}

if ($saha !== '') {
    $kosullar[] = 'saha_adi = :saha_adi';
    $parametreler[':saha_adi'] = $saha;
}

$where_sql = implode(' AND ', $kosullar);
$order_sql = $izinli_siralamalar[$sirala]['sql'];

$sql = "SELECT * FROM rezervasyonlar WHERE {$where_sql} ORDER BY {$order_sql}";
$sorgu = $pdo->prepare($sql);
$sorgu->execute($parametreler);
$kayitlar = $sorgu->fetchAll();

// Kullanıcının mevcut saha adlarını filtre dropdown'ı için çek
$saha_sorgu = $pdo->prepare('SELECT DISTINCT saha_adi FROM rezervasyonlar WHERE kullanici_id = :kullanici_id ORDER BY saha_adi ASC');
$saha_sorgu->execute([':kullanici_id' => $aktif_kullanici_id]);
$saha_listesi = $saha_sorgu->fetchAll(PDO::FETCH_COLUMN);

// İstatistikleri kullanıcının kendi tüm kayıtları üzerinden hesapla
$istatistik_sorgu = $pdo->prepare('
    SELECT
        COUNT(*) AS toplam_seans,
        SUM(CASE WHEN durum = "dolu" THEN 1 ELSE 0 END) AS dolu_seans,
        SUM(CASE WHEN durum = "bos" THEN 1 ELSE 0 END) AS bos_seans,
        COALESCE(SUM(CASE WHEN durum = "dolu" THEN fiyat ELSE 0 END), 0) AS toplam_ciro,
        COALESCE(SUM(CASE WHEN durum = "dolu" THEN kapora ELSE 0 END), 0) AS alinan_kapora
    FROM rezervasyonlar
    WHERE kullanici_id = :kullanici_id
');
$istatistik_sorgu->execute([':kullanici_id' => $aktif_kullanici_id]);
$istatistik = $istatistik_sorgu->fetch();

$toplam_seans  = (int)($istatistik['toplam_seans'] ?? 0);
$dolu_seans    = (int)($istatistik['dolu_seans'] ?? 0);
$bos_seans     = (int)($istatistik['bos_seans'] ?? 0);
$toplam_ciro   = (float)($istatistik['toplam_ciro'] ?? 0);
$alinan_kapora = (float)($istatistik['alinan_kapora'] ?? 0);
$kalan_tutar   = max(0, $toplam_ciro - $alinan_kapora);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Halı Saha Takip Sistemi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="stil.css" rel="stylesheet">
</head>
<body>

<header class="app-header py-3 mb-4">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <i class="fa-solid fa-futbol fa-lg"></i>
            <div>
                <h1 class="h4 mb-0 fw-bold">Halı Saha Takip Sistemi</h1>
                <small class="opacity-75">Rezervasyon ve Saha Yönetim Paneli</small>
            </div>
        </div>
        <div class="d-flex align-items-center gap-3">
            <span class="badge bg-light text-dark px-3 py-2">
                <i class="fa-solid fa-user me-1 text-primary"></i>
                <?= guvenli($aktif_ad_soyad) ?> (<?= guvenli($aktif_kullanici_adi) ?>)
            </span>
            <a href="ekle.php" class="btn btn-light btn-sm fw-semibold">
                <i class="fa-solid fa-plus me-1"></i> Yeni Kayıt Ekle
            </a>
            <a href="cikis.php" class="btn btn-outline-light btn-sm">
                <i class="fa-solid fa-right-from-bracket me-1"></i> Çıkış
            </a>
        </div>
    </div>
</header>

<main class="container pb-5">
    <?php if ($basari_mesaji !== ''): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fa-solid fa-circle-check me-1"></i> <?= guvenli($basari_mesaji) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Kapat"></button>
        </div>
    <?php endif; ?>

    <?php if ($hata_mesaji !== ''): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-1"></i> <?= guvenli($hata_mesaji) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Kapat"></button>
        </div>
    <?php endif; ?>

    <!-- İstatistik Kartları -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="stat-card p-3">
                <div class="text-muted small fw-semibold">TOPLAM SEANS</div>
                <div class="fs-3 fw-bold mt-1"><?= $toplam_seans ?></div>
                <div class="small text-muted">Sizin kayıtlarınız</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-card p-3">
                <div class="text-muted small fw-semibold">DOLU / BOŞ</div>
                <div class="fs-3 fw-bold mt-1">
                    <span class="text-danger"><?= $dolu_seans ?></span>
                    <span class="text-muted fs-5">/</span>
                    <span class="text-success"><?= $bos_seans ?></span>
                </div>
                <div class="small text-muted">Aktif rezervasyonlar</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-card p-3">
                <div class="text-muted small fw-semibold">TAHMİNİ CİRO</div>
                <div class="fs-3 fw-bold mt-1 text-primary"><?= number_format($toplam_ciro, 0, ',', '.') ?> TL</div>
                <div class="small text-muted">Alınan: <?= number_format($alinan_kapora, 0, ',', '.') ?> TL</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-card p-3">
                <div class="text-muted small fw-semibold">KALAN TAHSİLAT</div>
                <div class="fs-3 fw-bold mt-1 text-warning"><?= number_format($kalan_tutar, 0, ',', '.') ?> TL</div>
                <div class="small text-muted">Sahada alınacak</div>
            </div>
        </div>
    </div>

    <!-- Arama, Filtreleme ve Sıralama Formu (4. Hafta) -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="index.php" class="row g-2 align-items-end">
                <div class="col-12 col-md-4">
                    <label for="arama" class="form-label small fw-semibold mb-1">Arama (Saha, Müşteri, Telefon)</label>
                    <input type="text" class="form-control" id="arama" name="arama"
                           value="<?= guvenli($arama) ?>" placeholder="Kelime ile ara...">
                </div>
                <div class="col-6 col-md-2">
                    <label for="durum" class="form-label small fw-semibold mb-1">Durum Filtresi</label>
                    <select class="form-select" id="durum" name="durum">
                        <option value="">Tümü</option>
                        <option value="dolu" <?= $durum === 'dolu' ? 'selected' : '' ?>>Dolu</option>
                        <option value="bos" <?= $durum === 'bos' ? 'selected' : '' ?>>Boş</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label for="saha" class="form-label small fw-semibold mb-1">Saha Filtresi</label>
                    <select class="form-select" id="saha" name="saha">
                        <option value="">Tüm Sahalar</option>
                        <?php foreach ($saha_listesi as $saha_secenek): ?>
                            <option value="<?= guvenli($saha_secenek) ?>" <?= $saha === $saha_secenek ? 'selected' : '' ?>>
                                <?= guvenli($saha_secenek) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-8 col-md-2">
                    <label for="sirala" class="form-label small fw-semibold mb-1">Sıralama</label>
                    <select class="form-select" id="sirala" name="sirala">
                        <?php foreach ($izinli_siralamalar as $anahtar => $bilgi): ?>
                            <option value="<?= guvenli($anahtar) ?>" <?= $sirala === $anahtar ? 'selected' : '' ?>>
                                <?= guvenli($bilgi['etiket']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-4 col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-mor w-100">
                        <i class="fa-solid fa-magnifying-glass me-1"></i> Uygula
                    </button>
                    <a href="index.php" class="btn btn-outline-secondary" title="Filtreleri Temizle">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Kayıt Listesi -->
    <?php if (empty($kayitlar)): ?>
        <div class="alert alert-warning text-center py-4 shadow-sm">
            <i class="fa-solid fa-circle-info fa-2x mb-2 d-block"></i>
            <strong>Kayıt bulunamadı.</strong><br>
            <span class="small">Arama veya filtre kriterlerinize uygun kayıt yok ya da henüz saha kaydı eklemediniz.</span>
            <div class="mt-3">
                <a href="ekle.php" class="btn btn-mor btn-sm">
                    <i class="fa-solid fa-plus me-1"></i> İlk Kaydı Ekle
                </a>
                <?php if ($arama !== '' || $durum !== '' || $saha !== ''): ?>
                    <a href="index.php" class="btn btn-outline-secondary btn-sm ms-1">Filtreleri Sıfırla</a>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($kayitlar as $kayit): ?>
                <?php
                $dolu_mu    = $kayit['durum'] === 'dolu';
                $kalan      = max(0, (float)$kayit['fiyat'] - (float)$kayit['kapora']);
                $tarih_tr   = date('d.m.Y', strtotime($kayit['tarih']));
                $wp_telefon = $dolu_mu ? whatsappTelefonNormalize($kayit['telefon']) : '';
                ?>
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="saha-card h-100 d-flex flex-column <?= $dolu_mu ? 'durum-dolu' : 'durum-bos' ?>">
                        <div class="p-3 flex-grow-1">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <span class="badge bg-light text-dark border mb-1">#<?= (int)$kayit['id'] ?></span>
                                    <h5 class="fw-bold mb-0"><?= guvenli($kayit['saha_adi']) ?></h5>
                                </div>
                                <span class="badge <?= $dolu_mu ? 'badge-dolu' : 'badge-bos' ?> px-2 py-1">
                                    <?= $dolu_mu ? 'DOLU' : 'BOŞ' ?>
                                </span>
                            </div>

                            <div class="small text-muted mb-3">
                                <i class="fa-regular fa-calendar me-1"></i><?= guvenli($tarih_tr) ?>
                                <span class="mx-2">|</span>
                                <i class="fa-regular fa-clock me-1"></i><?= guvenli($kayit['saat']) ?>
                            </div>

                            <ul class="list-unstyled small mb-0">
                                <li class="mb-1">
                                    <strong>Müşteri:</strong> <?= guvenli($kayit['musteri']) ?>
                                </li>
                                <li class="mb-1">
                                    <strong>Telefon:</strong> <?= guvenli($kayit['telefon']) ?>
                                </li>
                                <li class="mb-1">
                                    <strong>Ücret:</strong> <?= number_format((float)$kayit['fiyat'], 2, ',', '.') ?> TL
                                    <?php if ($dolu_mu): ?>
                                        <span class="text-muted">(Alınan: <?= number_format((float)$kayit['kapora'], 2, ',', '.') ?> TL, Kalan: <?= number_format($kalan, 2, ',', '.') ?> TL)</span>
                                    <?php endif; ?>
                                </li>
                                <li>
                                    <strong>Ödeme Durumu:</strong> <?= guvenli($kayit['odeme_durumu']) ?>
                                </li>
                            </ul>
                        </div>

                        <div class="bg-light px-3 py-2 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div class="d-flex align-items-center gap-1">
                                <a href="duzenle.php?id=<?= (int)$kayit['id'] ?>" class="btn btn-outline-mor btn-sm">
                                    <i class="fa-solid fa-pen-to-square me-1"></i> Düzenle
                                </a>
                                <?php if ($wp_telefon !== ''): ?>
                                    <button type="button"
                                            class="btn btn-outline-wp btn-sm"
                                            data-bs-toggle="modal"
                                            data-bs-target="#wpMesajModal"
                                            data-wp-mod="kayit"
                                            data-wp-musteri="<?= guvenli($kayit['musteri']) ?>"
                                            data-wp-telefon="<?= guvenli($kayit['telefon']) ?>"
                                            data-wp-telefon-norm="<?= guvenli($wp_telefon) ?>"
                                            data-wp-saha="<?= guvenli($kayit['saha_adi']) ?>"
                                            data-wp-tarih="<?= guvenli($tarih_tr) ?>"
                                            data-wp-saat="<?= guvenli($kayit['saat']) ?>"
                                            data-wp-fiyat="<?= guvenli(number_format((float)$kayit['fiyat'], 2, ',', '.')) ?>"
                                            data-wp-kapora="<?= guvenli(number_format((float)$kayit['kapora'], 2, ',', '.')) ?>"
                                            data-wp-kalan="<?= guvenli(number_format($kalan, 2, ',', '.')) ?>"
                                            data-wp-kalan-raw="<?= guvenli((string)$kalan) ?>"
                                            data-wp-odeme="<?= guvenli($kayit['odeme_durumu']) ?>"
                                            title="WhatsApp ile mesaj gönder">
                                        <i class="fa-brands fa-whatsapp me-1"></i> WhatsApp
                                    </button>
                                <?php endif; ?>
                            </div>

                            <form method="POST" action="sil.php" class="m-0"
                                  onsubmit="return confirm('Bu kaydı kalıcı olarak silmek istediğinize emin misiniz?');">
                                <input type="hidden" name="id" value="<?= (int)$kayit['id'] ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm">
                                    <i class="fa-solid fa-trash me-1"></i> Sil
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<!-- Sağ Alt Hızlı WhatsApp Butonu -->
<button type="button"
        class="wp-float-btn"
        data-bs-toggle="modal"
        data-bs-target="#wpMesajModal"
        data-wp-mod="serbest"
        title="Hızlı WhatsApp Mesajı Gönder"
        aria-label="Hızlı WhatsApp Mesajı Gönder">
    <i class="fa-brands fa-whatsapp"></i>
</button>

<!-- WhatsApp Mesaj Gönderme Modalı -->
<div class="modal fade" id="wpMesajModal" tabindex="-1" aria-labelledby="wpMesajModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header text-white" style="background-color: #128c45;">
                <h5 class="modal-title fw-bold" id="wpMesajModalLabel">
                    <i class="fa-brands fa-whatsapp me-2"></i>WhatsApp Mesaj Gönder
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Kapat"></button>
            </div>
            <div class="modal-body">
                <div id="wpRezervasyonBilgi" class="alert alert-light border small py-2 mb-3 d-none"></div>

                <div class="mb-3">
                    <label for="wpTelefonInput" class="form-label fw-semibold small mb-1">Telefon Numarası</label>
                    <input type="text" class="form-control" id="wpTelefonInput" placeholder="05XX XXX XX XX">
                    <div id="wpTelefonDurum" class="form-text"></div>
                </div>

                <div class="mb-3" id="wpSablonAlani">
                    <label for="wpSablonSelect" class="form-label fw-semibold small mb-1">Hazır Mesaj Şablonu</label>
                    <select class="form-select" id="wpSablonSelect">
                        <option value="onay">Rezervasyon Onayı</option>
                        <option value="hatirlatma">Maç Hatırlatma</option>
                        <option value="odeme">Ödeme / Kalan Tutar Hatırlatma</option>
                        <option value="iptal">İptal / Değişiklik Bilgisi</option>
                        <option value="serbest">Serbest Mesaj</option>
                    </select>
                </div>

                <div class="mb-2">
                    <label for="wpMesajInput" class="form-label fw-semibold small mb-1">Mesajınız</label>
                    <textarea class="form-control" id="wpMesajInput" rows="6" placeholder="Göndermek istediğiniz mesajı yazın..."></textarea>
                </div>
            </div>
            <div class="modal-footer bg-light d-flex justify-content-between">
                <button type="button" class="btn btn-outline-secondary btn-sm" id="wpKopyalaBtn">
                    <i class="fa-regular fa-copy me-1"></i> Kopyala
                </button>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Kapat</button>
                    <a href="#" target="_blank" rel="noopener noreferrer" class="btn btn-wp btn-sm fw-semibold disabled" id="wpGonderLink" aria-disabled="true">
                        <i class="fa-brands fa-whatsapp me-1"></i> WhatsApp'ta Gönder
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    const modalEl = document.getElementById('wpMesajModal');
    if (!modalEl) return;

    const bilgiKutusu   = document.getElementById('wpRezervasyonBilgi');
    const telefonInput  = document.getElementById('wpTelefonInput');
    const telefonDurum  = document.getElementById('wpTelefonDurum');
    const sablonAlani   = document.getElementById('wpSablonAlani');
    const sablonSelect  = document.getElementById('wpSablonSelect');
    const mesajInput    = document.getElementById('wpMesajInput');
    const gonderLink    = document.getElementById('wpGonderLink');
    const kopyalaBtn    = document.getElementById('wpKopyalaBtn');

    let aktifKayit = null;

    function telefonNormalize(raw) {
        let digits = String(raw || '').replace(/\D+/g, '');
        if (!digits) return '';
        if (digits.startsWith('00')) digits = digits.slice(2);
        if (digits.length === 10 && digits.startsWith('5')) return '90' + digits;
        if (digits.length === 11 && digits.startsWith('05')) return '90' + digits.slice(1);
        if (digits.length === 12 && digits.startsWith('905')) return digits;
        return (digits.length >= 10 && digits.length <= 15) ? digits : '';
    }

    function sablonUret(tip, k) {
        if (!k) return '';
        const kalanVar = parseFloat(k.kalanRaw) > 0;
        const odemeSatiri = kalanVar
            ? `Alınan Kapora: ${k.kapora} TL\nKalan Tutar: ${k.kalan} TL (Sahada alınacaktır)`
            : `Ödeme Durumu: ${k.odeme} (Tamamı ödendi)`;

        if (tip === 'onay') {
            return `Merhaba ${k.musteri},\n\nHalı saha rezervasyonunuz onaylanmıştır.\n\nSaha: ${k.saha}\nTarih: ${k.tarih}\nSaat: ${k.saat}\nToplam Ücret: ${k.fiyat} TL\n${odemeSatiri}\n\nİyi maçlar dileriz!`;
        }
        if (tip === 'hatirlatma') {
            return `Merhaba ${k.musteri},\n\nYaklaşan halı saha maçınızı hatırlatmak isteriz.\n\nSaha: ${k.saha}\nTarih: ${k.tarih}\nSaat: ${k.saat}\n${kalanVar ? 'Kalan Ödeme: ' + k.kalan + ' TL\n' : ''}\nMaç saatinden 10 dakika önce tesiste olmanızı rica ederiz. İyi maçlar!`;
        }
        if (tip === 'odeme') {
            return kalanVar
                ? `Merhaba ${k.musteri},\n\n${k.tarih} ${k.saat} tarihli ${k.saha} rezervasyonunuz için kalan ödeme tutarı ${k.kalan} TL'dir (Toplam: ${k.fiyat} TL, Alınan: ${k.kapora} TL).\n\nBilginize sunar, iyi günler dileriz.`
                : `Merhaba ${k.musteri},\n\n${k.tarih} ${k.saat} tarihli ${k.saha} rezervasyonunuzun ödemesi (${k.fiyat} TL) tamamlanmıştır. Teşekkür eder, iyi maçlar dileriz!`;
        }
        if (tip === 'iptal') {
            return `Merhaba ${k.musteri},\n\n${k.tarih} ${k.saat} tarihli ${k.saha} rezervasyonunuzla ilgili değişiklik/iptal bilgisi vermek istiyoruz. Detaylar için bizimle iletişime geçebilirsiniz.`;
        }
        return '';
    }

    function gonderBaglantisiniGuncelle() {
        const normTel = telefonNormalize(telefonInput.value);
        const mesaj = mesajInput.value.trim();

        if (normTel) {
            telefonDurum.textContent = 'Gönderilecek numara: +' + normTel;
            telefonDurum.className = 'form-text text-success';
            const url = 'https://wa.me/' + normTel + (mesaj ? '?text=' + encodeURIComponent(mesaj) : '');
            gonderLink.href = url;
            gonderLink.classList.remove('disabled');
            gonderLink.removeAttribute('aria-disabled');
        } else {
            telefonDurum.textContent = telefonInput.value.trim() === ''
                ? 'Örn: 0555 111 22 33'
                : 'Geçerli bir telefon numarası giriniz.';
            telefonDurum.className = telefonInput.value.trim() === ''
                ? 'form-text text-muted'
                : 'form-text text-danger';
            gonderLink.href = '#';
            gonderLink.classList.add('disabled');
            gonderLink.setAttribute('aria-disabled', 'true');
        }
    }

    modalEl.addEventListener('show.bs.modal', function (event) {
        const btn = event.relatedTarget;
        const mod = btn ? btn.getAttribute('data-wp-mod') : 'serbest';

        if (mod === 'kayit' && btn) {
            aktifKayit = {
                musteri:   btn.getAttribute('data-wp-musteri') || '',
                telefon:   btn.getAttribute('data-wp-telefon') || '',
                saha:      btn.getAttribute('data-wp-saha') || '',
                tarih:     btn.getAttribute('data-wp-tarih') || '',
                saat:      btn.getAttribute('data-wp-saat') || '',
                fiyat:     btn.getAttribute('data-wp-fiyat') || '',
                kapora:    btn.getAttribute('data-wp-kapora') || '',
                kalan:     btn.getAttribute('data-wp-kalan') || '',
                kalanRaw:  btn.getAttribute('data-wp-kalan-raw') || '0',
                odeme:     btn.getAttribute('data-wp-odeme') || '',
            };
            telefonInput.value = aktifKayit.telefon;
            bilgiKutusu.textContent = `${aktifKayit.musteri} — ${aktifKayit.saha} (${aktifKayit.tarih} | ${aktifKayit.saat})`;
            bilgiKutusu.classList.remove('d-none');
            sablonAlani.classList.remove('d-none');
            sablonSelect.value = 'onay';
            mesajInput.value = sablonUret('onay', aktifKayit);
        } else {
            aktifKayit = null;
            telefonInput.value = '';
            bilgiKutusu.textContent = '';
            bilgiKutusu.classList.add('d-none');
            sablonAlani.classList.add('d-none');
            mesajInput.value = 'Merhaba, halı saha rezervasyonunuzla ilgili iletişime geçiyoruz.';
        }

        kopyalaBtn.innerHTML = '<i class="fa-regular fa-copy me-1"></i> Kopyala';
        gonderBaglantisiniGuncelle();
    });

    sablonSelect.addEventListener('change', function () {
        if (aktifKayit) {
            mesajInput.value = sablonUret(sablonSelect.value, aktifKayit);
            gonderBaglantisiniGuncelle();
        }
    });

    telefonInput.addEventListener('input', gonderBaglantisiniGuncelle);
    mesajInput.addEventListener('input', gonderBaglantisiniGuncelle);

    kopyalaBtn.addEventListener('click', function () {
        if (!navigator.clipboard) return;
        navigator.clipboard.writeText(mesajInput.value).then(function () {
            kopyalaBtn.innerHTML = '<i class="fa-solid fa-check me-1 text-success"></i> Kopyalandı';
            setTimeout(function () {
                kopyalaBtn.innerHTML = '<i class="fa-regular fa-copy me-1"></i> Kopyala';
            }, 1500);
        });
    });

    gonderLink.addEventListener('click', function (e) {
        if (gonderLink.classList.contains('disabled')) {
            e.preventDefault();
        }
    });
})();
</script>
</body>
</html>
