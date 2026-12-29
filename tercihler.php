<?php

require_once 'baglanti/veritabani.php';
require_once 'ortak/ust_alt.php';
yetki_kontrol(['ogrenci', 'admin', 'komisyon', 'danisman']);

$rol = $_SESSION['rol'];
$donem = aktif_donem_getir($conn);


$ogr = null;
if ($rol === 'ogrenci') {
    $ogr = mevcut_ogrenci_getir($conn);
} else {
    $secili_id = (int)($_GET['ogrenci_id'] ?? 0);
    $where_role = '';
    if ($rol === 'danisman') {
        $danisman_id = (int)($_SESSION['kullanici_id'] ?? 0);
        $where_role = " AND o.danisman_id = " . $danisman_id;
    } elseif ($rol === 'komisyon') {
        $program_id = (int)($_SESSION['program_id'] ?? 0);
        $where_role = " AND o.program_id = " . $program_id;
    }

    if ($secili_id > 0) {
        $sql = "SELECT o.*, p.program_adi, p.bolum_adi
                FROM ogrenciler o JOIN programlar p ON p.id = o.program_id
                WHERE o.id = ? " . $where_role . " LIMIT 1";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'i', $secili_id);
        mysqli_stmt_execute($stmt);
        $ogr = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    } else {
        $sql = "SELECT o.*, p.program_adi, p.bolum_adi
                FROM ogrenciler o JOIN programlar p ON p.id = o.program_id
                WHERE 1=1 " . $where_role . " ORDER BY o.id LIMIT 1";
        $res = mysqli_query($conn, $sql);
        $ogr = $res ? mysqli_fetch_assoc($res) : null;
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['islem'] ?? '') === 'kaydet' && $ogr && $donem) {
    
    $k_stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS s FROM yerlestirmeler WHERE ogrenci_id = ? AND donem_id = ? AND durum = 'Ilan Edildi'");
    mysqli_stmt_bind_param($k_stmt, 'ii', $ogr['id'], $donem['id']);
    mysqli_stmt_execute($k_stmt);
    if ((int)mysqli_fetch_assoc(mysqli_stmt_get_result($k_stmt))['s'] > 0) {
        mesaj_koy('hata', 'Yerleştirme sonucu ilan edildiği için tercihler değiştirilemez.');
        header('Location: tercihler.php' . ($rol !== 'ogrenci' ? '?ogrenci_id=' . $ogr['id'] : ''));
        exit;
    }

  
    $ikamet = trim($_POST['ikamet_ilce'] ?? $ogr['ikamet_ilce']);
    $ulasim = trim($_POST['ulasim_durumu'] ?? $ogr['ulasim_durumu']);
    $u_stmt = mysqli_prepare($conn, "UPDATE ogrenciler SET ikamet_ilce = ?, ulasim_durumu = ? WHERE id = ?");
    mysqli_stmt_bind_param($u_stmt, 'ssi', $ikamet, $ulasim, $ogr['id']);
    mysqli_stmt_execute($u_stmt);

    $secimler = [
        1 => (int)($_POST['tercih_1'] ?? 0),
        2 => (int)($_POST['tercih_2'] ?? 0),
        3 => (int)($_POST['tercih_3'] ?? 0),
    ];

    $dolu_secimler = array_filter($secimler, function ($v) { return $v > 0; });
    if (count($dolu_secimler) === 0) {
        mesaj_koy('hata', 'En az 1 adet işletme tercihi seçmelisiniz.');
    } elseif (count($dolu_secimler) !== count(array_unique($dolu_secimler))) {
        mesaj_koy('hata', 'Aynı işletmeyi birden fazla sırada seçemezsiniz.');
    } else {
       
        $sil = mysqli_prepare($conn, "DELETE FROM tercihler WHERE ogrenci_id = ? AND donem_id = ?");
        mysqli_stmt_bind_param($sil, 'ii', $ogr['id'], $donem['id']);
        mysqli_stmt_execute($sil);

        $ekle = mysqli_prepare($conn, "INSERT INTO tercihler (ogrenci_id, donem_id, isletme_id, sira) VALUES (?,?,?,?)");
        $yeni_sira = 1;
        foreach ($dolu_secimler as $isletme_id) {
            
            $chk = mysqli_prepare($conn, "SELECT id FROM isletmeler WHERE id = ? AND program_id = ? AND ek5_durum = 'Uygun' AND ek5_isg_uygun = 1 AND kontenjan > 0 AND (protokol_bitis IS NULL OR protokol_bitis >= ?) LIMIT 1");
            mysqli_stmt_bind_param($chk, 'iis', $isletme_id, $ogr['program_id'], $donem['bitis_tarihi']);
            mysqli_stmt_execute($chk);
            if (mysqli_fetch_assoc(mysqli_stmt_get_result($chk))) {
                mysqli_stmt_bind_param($ekle, 'iiii', $ogr['id'], $donem['id'], $isletme_id, $yeni_sira);
                mysqli_stmt_execute($ekle);
                $yeni_sira++;
            }
        }
        log_ekle($conn, 'Tercih Kaydedildi', $ogr['ogrenci_no'] . ' için ' . ($yeni_sira - 1) . ' tercih kaydedildi.');
        mesaj_koy('basari', 'Tercihleriniz başarıyla kaydedildi.');
    }
    header('Location: tercihler.php' . ($rol !== 'ogrenci' ? '?ogrenci_id=' . $ogr['id'] : ''));
    exit;
}


$uygun_isletmeler = [];
$mevcut_tercihler = [1 => 0, 2 => 0, 3 => 0];
if ($ogr && $donem) {
    $stmt = mysqli_prepare($conn, "
        SELECT * FROM isletmeler
        WHERE aktif = 1 AND program_id = ? AND ek5_durum = 'Uygun' AND ek5_isg_uygun = 1 AND kontenjan > 0
          AND (protokol_bitis IS NOT NULL AND protokol_bitis >= ?)
        ORDER BY ulasim_dakika ASC, unvan ASC
    ");
    mysqli_stmt_bind_param($stmt, 'is', $ogr['program_id'], $donem['bitis_tarihi']);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $uygun_isletmeler[] = $row;
    }

    $t_stmt = mysqli_prepare($conn, "SELECT sira, isletme_id FROM tercihler WHERE ogrenci_id = ? AND donem_id = ? ORDER BY sira");
    mysqli_stmt_bind_param($t_stmt, 'ii', $ogr['id'], $donem['id']);
    mysqli_stmt_execute($t_stmt);
    $t_res = mysqli_stmt_get_result($t_stmt);
    while ($row = mysqli_fetch_assoc($t_res)) {
        $mevcut_tercihler[(int)$row['sira']] = (int)$row['isletme_id'];
    }
}

$tum_ogrenciler = null;
if ($rol !== 'ogrenci') {
    $liste_where = '';
    if ($rol === 'danisman') {
        $liste_where = ' WHERE danisman_id = ' . (int)($_SESSION['kullanici_id'] ?? 0);
    } elseif ($rol === 'komisyon') {
        $liste_where = ' WHERE program_id = ' . (int)($_SESSION['program_id'] ?? 0);
    }
    $tum_ogrenciler = mysqli_query($conn, "SELECT id, ogrenci_no, ad_soyad FROM ogrenciler" . $liste_where . " ORDER BY ogrenci_no");
}

ust_yaz('Başvuru ve Tercih Formu ()', 'tercihler');
?>

<?php if ($rol !== 'ogrenci' && $tum_ogrenciler): ?>
<div class="card">
    <form method="GET" action="tercihler.php" style="display:flex; gap:10px; align-items:end; flex-wrap:wrap;">
        <div class="form-group" style="margin:0; min-width:280px;">
            <label>Öğrenci Seçin</label>
            <select name="ogrenci_id">
                <?php while ($to = mysqli_fetch_assoc($tum_ogrenciler)): ?>
                    <option value="<?php echo (int)$to['id']; ?>" <?php echo ($ogr && $ogr['id'] == $to['id']) ? 'selected' : ''; ?>>
                        <?php echo e($to['ogrenci_no'] . ' - ' . $to['ad_soyad']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-dark">Göster</button>
    </form>
</div>
<?php endif; ?>

<?php if (!$ogr): ?>
    <div class="alert alert-warning">Öğrenci kaydı bulunamadı.</div>
<?php else: ?>
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Öğrenci Bilgileri (GNO Salt Okunur)</h2>
        <a href="form_yazdir.php?form=ek1&ogrenci_id=<?php echo (int)$ogr['id']; ?>" target="_blank" class="btn btn-outline btn-sm"> Yazdır</a>
    </div>
    <div class="three-col">
        <div><strong>Ad Soyad:</strong><br><?php echo e($ogr['ad_soyad']); ?></div>
        <div><strong>Öğrenci No:</strong><br><?php echo e($ogr['ogrenci_no']); ?></div>
        <div><strong>Program:</strong><br><?php echo e($ogr['program_adi']); ?></div>
        <div><strong>GNO:</strong><br><span class="badge badge-burgundy"><?php echo number_format((float)$ogr['gno'], 2); ?> / 4.00</span></div>
        <div><strong>Ön Koşul:</strong><br><span class="badge <?php echo rozet_sinifi($ogr['on_kosul_durum']); ?>"><?php echo e($ogr['on_kosul_durum']); ?></span></div>
        <div><strong>Tercih Son Tarihi:</strong><br><?php echo e($donem['tercih_son_tarih'] ?? '-'); ?></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Sıralı İşletme Tercihleri (En Fazla 3 Tercih)</h2>
        <span class="muted">Uygun işletme sayısı: <?php echo count($uygun_isletmeler); ?></span>
    </div>

    <?php if ($ogr['on_kosul_durum'] !== 'Uygun'): ?>
        <div class="alert alert-warning">Ön koşul durumunuz <strong><?php echo e($ogr['on_kosul_durum']); ?></strong>. Komisyon onayı olmadan eşleştirmeye dahil edilmezsiniz.</div>
    <?php endif; ?>

    <form method="POST" action="tercihler.php<?php echo $rol !== 'ogrenci' ? '?ogrenci_id=' . (int)$ogr['id'] : ''; ?>">
        <input type="hidden" name="islem" value="kaydet">

        <div class="two-col">
            <div class="form-group">
                <label>İkamet İlçesi</label>
                <input type="text" name="ikamet_ilce" value="<?php echo e($ogr['ikamet_ilce']); ?>">
            </div>
            <div class="form-group">
                <label>Ulaşım Beyanı</label>
                <input type="text" name="ulasim_durumu" value="<?php echo e($ogr['ulasim_durumu']); ?>" placeholder="Örn: Otobüs, Servis, Yürüyerek">
            </div>
        </div>

        <?php for ($s = 1; $s <= 3; $s++): ?>
        <div class="form-group">
            <label><?php echo $s; ?>. Tercih İşletmesi <?php echo $s === 1 ? '*' : '(Opsiyonel)'; ?></label>
            <select name="tercih_<?php echo $s; ?>" class="tercih-select" <?php echo $s === 1 ? 'required' : ''; ?>>
                <option value="">-- İşletme Seçiniz --</option>
                <?php foreach ($uygun_isletmeler as $isl): ?>
                    <option value="<?php echo (int)$isl['id']; ?>" <?php echo ($mevcut_tercihler[$s] === (int)$isl['id']) ? 'selected' : ''; ?>>
                        <?php echo e($isl['unvan'] . ' | Kontenjan: ' . $isl['kontenjan'] . ' | Ulaşım: ' . $isl['ulasim_dakika'] . ' dk' . ($isl['gorusme_gerekli'] ? ' (Ön Görüşmeli)' : '')); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endfor; ?>

        <button type="submit" class="btn btn-primary">Tercihleri Kaydet</button>
    </form>
</div>
<?php endif; ?>

<?php alt_yaz(); ?>
