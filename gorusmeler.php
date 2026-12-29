<?php

require_once 'baglanti/veritabani.php';
require_once 'ortak/ust_alt.php';
yetki_kontrol(['admin', 'komisyon', 'isletme', 'danisman']);

$rol = $_SESSION['rol'];
$donem = aktif_donem_getir($conn);
$kendi_isletme_id = (int)($_SESSION['isletme_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['islem'] ?? '') === 'kaydet' && $donem && $rol !== 'danisman') {
    $ogrenci_id = (int)($_POST['ogrenci_id'] ?? 0);
    $isletme_id = $rol === 'isletme' ? $kendi_isletme_id : (int)($_POST['isletme_id'] ?? 0);
    $sonuc = $_POST['sonuc'] ?? 'Bekliyor';
    $gerekce = trim($_POST['gerekce'] ?? '');
    $tarih = $_POST['gorusme_tarihi'] ?: date('Y-m-d');

    if ($ogrenci_id <= 0 || $isletme_id <= 0) {
        mesaj_koy('hata', 'Lütfen öğrenci ve işletme seçin.');
    } elseif ($sonuc === 'Ret' && $gerekce === '') {
        // BR-04 Kritik Kural: Gerekçesiz ret kabul edilemez!
        mesaj_koy('hata', 'Kural (BR-04): İşletme öğrenciyi reddederken gerekçe yazmak zorundadır.');
    } else {
        $stmt = mysqli_prepare($conn, "
            INSERT INTO gorusmeler (ogrenci_id, isletme_id, donem_id, gorusme_tarihi, sonuc, gerekce)
            VALUES (?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE gorusme_tarihi = VALUES(gorusme_tarihi), sonuc = VALUES(sonuc), gerekce = VALUES(gerekce)
        ");
        mysqli_stmt_bind_param($stmt, 'iiisss', $ogrenci_id, $isletme_id, $donem['id'], $tarih, $sonuc, $gerekce);
        mysqli_stmt_execute($stmt);
        log_ekle($conn, 'Ön Görüşme Kaydedildi', "Öğrenci #$ogrenci_id - İşletme #$isletme_id -> $sonuc");
        mesaj_koy('basari', 'Ön görüşme sonucu kaydedildi.');
    }
    header('Location: gorusmeler.php');
    exit;
}


$sql = "
    SELECT g.*, o.ogrenci_no, o.ad_soyad, i.unvan
    FROM gorusmeler g
    JOIN ogrenciler o ON o.id = g.ogrenci_id
    JOIN isletmeler i ON i.id = g.isletme_id
    WHERE 1=1
";
if ($rol === 'isletme') {
    $sql .= " AND g.isletme_id = $kendi_isletme_id";
} elseif ($rol === 'danisman') {
    $did=(int)($_SESSION['kullanici_id'] ?? 0); $sql .= " AND o.danisman_id = $did";
} elseif ($rol === 'komisyon') {
    $pid = (int)($_SESSION['program_id'] ?? 0); $sql .= " AND o.program_id = $pid";
}
$sql .= " ORDER BY g.id DESC";
$gorusmeler = mysqli_query($conn, $sql);

$ogr_sql = "SELECT id, ogrenci_no, ad_soyad FROM ogrenciler"; if ($rol==='danisman') { $did=(int)($_SESSION['kullanici_id']??0); $ogr_sql .= " WHERE danisman_id = $did"; } elseif ($rol==='komisyon') { $pid=(int)($_SESSION['program_id'] ?? 0); $ogr_sql .= " WHERE program_id = $pid"; } $ogr_sql .= " ORDER BY ogrenci_no"; $ogrenciler = mysqli_query($conn, $ogr_sql);
$isletmeler_sql = "SELECT id, unvan FROM isletmeler WHERE aktif = 1" . ($rol === 'isletme' ? " AND id = $kendi_isletme_id" : "") . " ORDER BY unvan";
$isletmeler = mysqli_query($conn, $isletmeler_sql);

ust_yaz('İşletme Ön Görüşmeleri', 'gorusmeler');
?>

<?php if ($rol !== 'danisman'): ?>
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Ön Görüşme Sonucu Kaydet</h2>
        <span class="muted">Ret verilirse gerekçe zorunludur (BR-04)</span>
    </div>
    <form method="POST" action="gorusmeler.php">
        <input type="hidden" name="islem" value="kaydet">
        <div class="three-col">
            <div class="form-group">
                <label>Öğrenci *</label>
                <select name="ogrenci_id" required>
                    <option value="">Seçiniz</option>
                    <?php while ($o = mysqli_fetch_assoc($ogrenciler)): ?>
                        <option value="<?php echo (int)$o['id']; ?>"><?php echo e($o['ogrenci_no'] . ' - ' . $o['ad_soyad']); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label>İşletme *</label>
                <select name="isletme_id" required>
                    <?php while ($i = mysqli_fetch_assoc($isletmeler)): ?>
                        <option value="<?php echo (int)$i['id']; ?>"><?php echo e($i['unvan']); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Görüşme Tarihi</label>
                <input type="date" name="gorusme_tarihi" value="<?php echo date('Y-m-d'); ?>">
            </div>
        </div>
        <div class="two-col">
            <div class="form-group">
                <label>Sonuç *</label>
                <select name="sonuc" required>
                    <option value="Bekliyor">Bekliyor</option>
                    <option value="Kabul">Kabul</option>
                    <option value="Ret">Ret (Gerekçe Zorunlu)</option>
                </select>
            </div>
            <div class="form-group">
                <label>Gerekçe / Not</label>
                <input type="text" name="gerekce" placeholder="Kabul veya ret açıklaması">
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Görüşmeyi Kaydet</button>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Kayıtlı Ön Görüşmeler</h2>
        <span class="muted">Görüşme gerektiren işletmelerde Ret sonucu eşleştirmeyi engeller</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Tarih</th>
                    <th>Öğrenci</th>
                    <th>İşletme</th>
                    <th>Sonuç</th>
                    <th>Gerekçe</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($gorusmeler) === 0): ?>
                    <tr><td colspan="5" class="muted">Henüz görüşme kaydı yok.</td></tr>
                <?php endif; ?>
                <?php while ($g = mysqli_fetch_assoc($gorusmeler)): ?>
                <tr>
                    <td><?php echo e($g['gorusme_tarihi']); ?></td>
                    <td><strong><?php echo e($g['ad_soyad']); ?></strong> <span class="muted">(<?php echo e($g['ogrenci_no']); ?>)</span></td>
                    <td><?php echo e($g['unvan']); ?></td>
                    <td><span class="badge <?php echo rozet_sinifi($g['sonuc']); ?>"><?php echo e($g['sonuc']); ?></span></td>
                    <td><?php echo e($g['gerekce']); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php alt_yaz(); ?>
