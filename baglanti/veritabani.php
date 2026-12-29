<?php


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Europe/Istanbul');


$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'unistaj';

mysqli_report(MYSQLI_REPORT_OFF);
$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

if (!$conn) {
    die('
        <div style="font-family: Arial, sans-serif; max-width: 640px; margin: 60px auto; padding: 24px; border: 1px solid #d4d4d8; border-top: 5px solid #7B1E34; border-radius: 8px; background: #191a20; color: #d9d7d8;">
            <h2 style="color: #c4778b; margin-top: 0;">Veritabanı Bağlantısı Kurulamadı</h2>
            <p>Lütfen XAMPP üzerinde <strong>MySQL</strong> servisinin açık olduğundan ve <code>veritabani/unistaj.sql</code> dosyasının phpMyAdmin ile içe aktarıldığından emin olun.</p>
            <p style="color:#aaa3ac; font-size:14px;">Hata detayı: ' . htmlspecialchars(mysqli_connect_error(), ENT_QUOTES, 'UTF-8') . '</p>
        </div>
    ');
}

mysqli_set_charset($conn, 'utf8mb4');


function unistaj_sema_guncelle($conn) {
    $kolon = mysqli_query($conn, "SHOW COLUMNS FROM ogrenciler LIKE 'danisman_id'");
    if ($kolon && mysqli_num_rows($kolon) === 0) {
        mysqli_query($conn, "ALTER TABLE ogrenciler ADD COLUMN danisman_id INT NULL AFTER program_id, ADD INDEX idx_ogrenci_danisman (danisman_id)");
    }
    $eklenecek = [
      'kullanicilar' => [
        'personel_no' => "ALTER TABLE kullanicilar ADD COLUMN personel_no VARCHAR(40) NULL AFTER email",
        'ret_gerekcesi' => "ALTER TABLE kullanicilar ADD COLUMN ret_gerekcesi TEXT NULL AFTER aktif"
      ],
      'ogrenciler' => [
        'danisman_id' => "ALTER TABLE ogrenciler ADD COLUMN danisman_id INT NULL AFTER program_id"
      ],
      'isletmeler' => [
        'basvuru_sahibi_id' => "ALTER TABLE isletmeler ADD COLUMN basvuru_sahibi_id INT NULL AFTER id"
      ]
    ];
    foreach ($eklenecek as $tablo => $alanlar) {
      foreach ($alanlar as $alan => $sql) {
        $r = mysqli_query($conn, "SHOW COLUMNS FROM `$tablo` LIKE '$alan'");
        if ($r && mysqli_num_rows($r) === 0) { mysqli_query($conn, $sql); }
      }
    }
}
unistaj_sema_guncelle($conn);


function e($metin) {
    return htmlspecialchars((string)($metin ?? ''), ENT_QUOTES, 'UTF-8');
}


function giris_kontrol() {
    if (!isset($_SESSION['kullanici_id'])) {
        header('Location: giris.php');
        exit;
    }
}


function yetki_kontrol($izinli_roller) {
    giris_kontrol();
    $mevcut_rol = $_SESSION['rol'] ?? '';
    if (!in_array($mevcut_rol, $izinli_roller, true)) {
        http_response_code(403);
        echo '<!DOCTYPE html><html lang="tr"><head><meta charset="UTF-8"><title>Yetkisiz Erişim</title><link rel="stylesheet" href="tasarim/style.css"></head><body class="login-body"><div class="login-card"><h2 style="color:#7B1E34;">Yetkisiz Erişim (403)</h2><p>Bu sayfayı görüntülemek için yetkiniz bulunmuyor.</p><a class="btn btn-primary" href="panel.php">Panele Dön</a></div></body></html>';
        exit;
    }
}


function aktif_donem_getir($conn) {
    $sorgu = mysqli_query($conn, "SELECT * FROM donemler WHERE aktif = 1 ORDER BY id DESC LIMIT 1");
    if ($sorgu && mysqli_num_rows($sorgu) > 0) {
        return mysqli_fetch_assoc($sorgu);
    }
    return null;
}

function mevcut_ogrenci_getir($conn) {
    $kullanici_id = (int)($_SESSION['kullanici_id'] ?? 0);
    $stmt = mysqli_prepare($conn, "SELECT o.*, p.program_adi, p.bolum_adi FROM ogrenciler o JOIN programlar p ON p.id = o.program_id WHERE o.kullanici_id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $kullanici_id);
    mysqli_stmt_execute($stmt);
    $sonuc = mysqli_stmt_get_result($stmt);
    return mysqli_fetch_assoc($sonuc);
}


function log_ekle($conn, $islem, $detay = '') {
    $kullanici_id = isset($_SESSION['kullanici_id']) ? (int)$_SESSION['kullanici_id'] : null;
    $kullanici_adi = $_SESSION['kullanici_adi'] ?? 'sistem';
    $rol = $_SESSION['rol'] ?? 'sistem';

    $stmt = mysqli_prepare($conn, "INSERT INTO islem_kayitlari (kullanici_id, kullanici_adi, rol, islem, detay) VALUES (?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, 'issss', $kullanici_id, $kullanici_adi, $rol, $islem, $detay);
    mysqli_stmt_execute($stmt);
}

// Rol adını Türkçeye çevir
function rol_adi($rol) {
    $roller = [
        'admin' => 'Müdürlük / Yönetici',
        'komisyon' => 'Bölüm / MUE Komisyonu',
        'isletme' => 'İşletme Yetkilisi',
        'ogrenci' => 'Öğrenci',
        'danisman' => 'Danışman'
    ];
    return $roller[$rol] ?? $rol;
}

function rozet_sinifi($durum) {
    $harita = [
        'Uygun' => 'badge-success',
        'Kabul' => 'badge-success',
        'Onaylandi' => 'badge-success',
        'Ilan Edildi' => 'badge-success',
        'Basarili' => 'badge-success',
        'Başarılı' => 'badge-success',
        'Var' => 'badge-success',
        'Sartli' => 'badge-warning',
        'Bekliyor' => 'badge-warning',
        'Oneri' => 'badge-info',
        'Komisyon Onayladi' => 'badge-burgundy',
        'Gonderildi' => 'badge-info',
        'Duzeltme Istendi' => 'badge-warning',
        'Izinli' => 'badge-info',
        'Raporlu' => 'badge-warning',
        'Uygun Degil' => 'badge-danger',
        'Ret' => 'badge-danger',
        'Iptal' => 'badge-danger',
        'Yok' => 'badge-danger',
        'Eksik' => 'badge-warning',
    ];
    return $harita[$durum] ?? 'badge-dark';
}


function ulasim_puani_hesapla($dakika) {
    if ($dakika <= 30) {
        return 100;
    } elseif ($dakika <= 60) {
        return 60;
    } else {
        return 20;
    }
}


function protokol_gecerli_mi($bitis_tarihi, $donem_bitis) {
    if (empty($bitis_tarihi)) {
        return false;
    }
    return $bitis_tarihi >= $donem_bitis;
}


function mesaj_koy($tur, $metin) {
    $_SESSION['flash_mesaj'] = ['tur' => $tur, 'metin' => $metin];
}

function mesaj_goster() {
    if (isset($_SESSION['flash_mesaj'])) {
        $m = $_SESSION['flash_mesaj'];
        unset($_SESSION['flash_mesaj']);
        $sinif = $m['tur'] === 'hata' ? 'alert-danger' : ($m['tur'] === 'uyari' ? 'alert-warning' : 'alert-success');
        echo '<div class="alert ' . $sinif . '" role="alert">' . e($m['metin']) . '</div>';
    }
}
?>
