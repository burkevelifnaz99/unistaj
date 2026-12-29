<?php

require_once 'baglanti/veritabani.php';
require_once 'ortak/ust_alt.php';
yetki_kontrol(['admin', 'komisyon', 'danisman']);

$donem = aktif_donem_getir($conn);


if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['islem'] ?? '') === 'pasife_al' && ($_SESSION['rol'] ?? '') === 'admin') {
    $id = (int)($_POST['ogrenci_id'] ?? 0);
    $stmt = mysqli_prepare($conn, "UPDATE ogrenciler SET aktif=0 WHERE id=?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $us = mysqli_prepare($conn, "UPDATE kullanicilar k JOIN ogrenciler o ON o.kullanici_id=k.id SET k.aktif=0 WHERE o.id=? AND k.rol='ogrenci'");
    mysqli_stmt_bind_param($us, 'i', $id); mysqli_stmt_execute($us);
    log_ekle($conn, 'Öğrenci Pasife Alındı', "Öğrenci ID #$id");
    mesaj_koy('basari', 'Öğrenci pasife alındı. Geçmiş kayıtları korundu.');
    header('Location: ogrenciler.php'); exit;
}



if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['islem'] ?? '') === 'ekle' && in_array($_SESSION['rol'], ['admin','komisyon'], true)) {
    $ogrenci_no = trim($_POST['ogrenci_no'] ?? '');
    $ad_soyad = trim($_POST['ad_soyad'] ?? '');
    $program_id = (int)($_POST['program_id'] ?? 0);
    $gno = (float)($_POST['gno'] ?? 0);
    $ikamet_ilce = trim($_POST['ikamet_ilce'] ?? 'Elazığ Merkez');
    $telefon = trim($_POST['telefon'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $on_kosul_durum = $_POST['on_kosul_durum'] ?? 'Uygun';
    $on_kosul_notu = trim($_POST['on_kosul_notu'] ?? '');
    $donem_id = (int)($donem['id'] ?? 1);

    if ($ogrenci_no === '' || $ad_soyad === '' || $program_id <= 0 || $gno < 0 || $gno > 4) {
        mesaj_koy('hata', 'Bilgileri kontrol edin. GNO 0.00 ile 4.00 arasında olmalıdır.');
    } else {
        $stmt = mysqli_prepare($conn, "
            INSERT INTO ogrenciler (ogrenci_no, ad_soyad, program_id, donem_id, gno, telefon, email, ikamet_ilce, on_kosul_durum, on_kosul_notu)
            VALUES (?,?,?,?,?,?,?,?,?,?)
        ");
        mysqli_stmt_bind_param($stmt, 'ssiidsssss', $ogrenci_no, $ad_soyad, $program_id, $donem_id, $gno, $telefon, $email, $ikamet_ilce, $on_kosul_durum, $on_kosul_notu);
        if (mysqli_stmt_execute($stmt)) {
            log_ekle($conn, 'Öğrenci Eklendi', "$ogrenci_no - $ad_soyad (GNO: $gno)");
            mesaj_koy('basari', 'Öğrenci başarıyla eklendi.');
        } else {
            mesaj_koy('hata', 'Kayıt eklenemedi. Öğrenci numarası zaten mevcut olabilir.');
        }
    }
    header('Location: ogrenciler.php');
    exit;
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['islem'] ?? '') === 'uygunluk_guncelle') {
    $id = (int)($_POST['ogrenci_id'] ?? 0);
    $durum = $_POST['on_kosul_durum'] ?? 'Uygun';
    $stmt = mysqli_prepare($conn, "UPDATE ogrenciler SET on_kosul_durum = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'si', $durum, $id);
    mysqli_stmt_execute($stmt);
    log_ekle($conn, 'Öğrenci Uygunluk Güncellendi', "Öğrenci ID #$id -> $durum");
    mesaj_koy('basari', 'Öğrenci ön koşul durumu güncellendi.');
    header('Location: ogrenciler.php');
    exit;
}

$programlar = [];
$p_res = mysqli_query($conn, "SELECT * FROM programlar ORDER BY program_adi");
while ($row = mysqli_fetch_assoc($p_res)) {
    $programlar[] = $row;
}

// Öğrenci listesini role göre getir
$kosullar = ["o.aktif = 1"];

if ($_SESSION['rol'] === 'komisyon') {
    $pid = (int)($_SESSION['program_id'] ?? 0);

    if ($pid > 0) {
        $kosullar[] = "o.program_id = $pid";
    }
} elseif ($_SESSION['rol'] === 'danisman') {
    $did = (int)($_SESSION['kullanici_id'] ?? 0);

    if ($did > 0) {
        $kosullar[] = "o.danisman_id = $did";
    }
}

$ogrenci_sql = "
    SELECT o.*, p.program_adi,
        (
            SELECT COUNT(*)
            FROM tercihler t
            WHERE t.ogrenci_id = o.id
            AND t.donem_id = o.donem_id
        ) AS tercih_sayisi,
        d.ad_soyad AS danisman_adi
    FROM ogrenciler o
    INNER JOIN programlar p ON p.id = o.program_id
    LEFT JOIN kullanicilar d
        ON d.id = o.danisman_id
        AND d.rol = 'danisman'
    WHERE " . implode(' AND ', $kosullar) . "
    ORDER BY o.program_id, o.ogrenci_no
";

$ogrenciler = mysqli_query($conn, $ogrenci_sql);

if (!$ogrenciler) {
    die("Öğrenci sorgusu hatası: " . mysqli_error($conn));
}
ust_yaz('Öğrenci Yönetimi', 'ogrenciler');
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Kayıtlı Öğrenciler</h2>
        <input type="text" class="search-input" data-table-search="ogrenciTablo" placeholder="Ad, no veya program ara...">
    </div>
    <div class="table-wrap">
        <table id="ogrenciTablo">
            <thead>
                <tr>
                    <th>Öğrenci No</th>
                    <th>Ad Soyad</th>
                    <th>Program</th>
                    <th>Danışman</th>
                    <th>GNO</th>
                    <th>İkamet</th>
                    <th>Tercih</th>
                    <th>Ön Koşul Durumu</th>
                    <th>Güncelle</th>
                    <?php if ($_SESSION['rol'] === 'admin'): ?><th>Yönetici İşlemi</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php while ($o = mysqli_fetch_assoc($ogrenciler)): ?>
                <tr>
                    <td><strong><?php echo e($o['ogrenci_no']); ?></strong></td>
                    <td>
                        <?php echo e($o['ad_soyad']); ?>
                        <div class="muted"><?php echo e($o['email'] ?: $o['telefon']); ?></div>
                    </td>
                    <td><?php echo e($o['program_adi']); ?></td>
                    <td><?php $did=(int)($o['danisman_id']??0); $dq=$did?mysqli_query($conn,"SELECT ad_soyad FROM kullanicilar WHERE id=$did"):false; $dr=$dq?mysqli_fetch_assoc($dq):null; echo e($dr['ad_soyad']??'Atanmamış'); ?></td>
                    <td><strong><?php echo number_format((float)$o['gno'], 2); ?></strong></td>
                    <td><?php echo e($o['ikamet_ilce']); ?></td>
                    <td><span class="badge badge-burgundy"><?php echo (int)$o['tercih_sayisi']; ?> / 3</span></td>
                    <td><span class="badge <?php echo rozet_sinifi($o['on_kosul_durum']); ?>"><?php echo e($o['on_kosul_durum']); ?></span></td>
                    <td>
                        <form method="POST" action="ogrenciler.php" style="display:flex; gap:6px; align-items:center;">
                            <input type="hidden" name="islem" value="uygunluk_guncelle">
                            <input type="hidden" name="ogrenci_id" value="<?php echo (int)$o['id']; ?>">
                            <select name="on_kosul_durum" style="min-width:120px; padding:5px 8px; font-size:12.5px;">
                                <?php foreach (['Inceleniyor','Uygun','Eksik','Uygun Degil'] as $d): ?>
                                    <option value="<?php echo e($d); ?>" <?php echo $o['on_kosul_durum'] === $d ? 'selected' : ''; ?>><?php echo e($d); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-dark btn-sm">Kaydet</button>
                            <a href="form_yazdir.php?form=ek1&ogrenci_id=<?php echo (int)$o['id']; ?>" target="_blank" class="btn btn-outline btn-sm">Başvuru Bilgisi</a>
                        </form>
                    </td>
                    <?php if ($_SESSION['rol'] === 'admin'): ?><td><form method="POST" onsubmit="return confirm('Bu öğrenciyi pasife almak istiyor musunuz? Geçmiş kayıtları korunacaktır.');"><input type="hidden" name="islem" value="pasife_al"><input type="hidden" name="ogrenci_id" value="<?php echo (int)$o['id']; ?>"><button class="btn btn-outline btn-sm" type="submit">Pasife Al</button></form></td><?php endif; ?>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (in_array($_SESSION['rol'], ['admin','komisyon'], true)): ?>
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Yeni Öğrenci Ekle</h2>
        <span class="muted">OBS listesi veya manuel giriş</span>
    </div>
    <form method="POST" action="ogrenciler.php">
        <input type="hidden" name="islem" value="ekle">
        <div class="three-col">
            <div class="form-group">
                <label>Öğrenci No *</label>
                <input type="text" name="ogrenci_no" required placeholder="Örn: 250501010">
            </div>
            <div class="form-group">
                <label>Ad Soyad *</label>
                <input type="text" name="ad_soyad" required>
            </div>
            <div class="form-group">
                <label>Program *</label>
                <select name="program_id" required>
                    <option value="">Seçiniz</option>
                    <?php foreach ($programlar as $p): ?>
                        <option value="<?php echo (int)$p['id']; ?>"><?php echo e($p['program_adi']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>GNO (0.00 - 4.00) *</label>
                <input type="number" step="0.01" min="0" max="4" name="gno" value="3.00" required>
            </div>
            <div class="form-group">
                <label>İkamet İlçesi</label>
                <input type="text" name="ikamet_ilce" value="Elazığ Merkez">
            </div>
            <div class="form-group">
                <label>Ön Koşul Durumu</label>
                <select name="on_kosul_durum">
                    <option value="Inceleniyor">İnceleniyor</option>
                    <option value="Uygun">Uygun</option>
                    <option value="Eksik">Eksik</option>
                    <option value="Uygun Degil">Uygun Degil</option>
                </select>
            </div>
            <div class="form-group">
                <label>Telefon</label>
                <input type="text" name="telefon">
            </div>
            <div class="form-group">
                <label>E-posta</label>
                <input type="email" name="email">
            </div>
            <div class="form-group">
                <label>Ön Koşul Açıklaması</label>
                <input type="text" name="on_kosul_notu" placeholder="Opsiyonel">
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Öğrenciyi Kaydet</button>
    </form>
</div>

<?php endif; ?>
<?php alt_yaz(); ?>
