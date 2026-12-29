<?php

require_once 'baglanti/veritabani.php';
require_once 'ortak/ust_alt.php';
yetki_kontrol(['admin', 'komisyon', 'ogrenci', 'danisman']);

$rol = $_SESSION['rol'];
$donem = aktif_donem_getir($conn);


function php_yedek_eslestir($veri) {
    $ogrenciler = $veri['ogrenciler'];
    $isletmeler = $veri['isletmeler'];
    $tercihler = $veri['tercihler'];

    $engelli = [];
    foreach ($veri['engelli_ciftler'] as $c) {
        $engelli[$c['ogrenci_id'] . '-' . $c['isletme_id']] = true;
    }

    $ogr_map = [];
    foreach ($ogrenciler as $o) {
        $ogr_map[(int)$o['id']] = $o;
    }
    $isl_map = [];
    $kalan = [];
    foreach ($isletmeler as $i) {
        $id = (int)$i['id'];
        $isl_map[$id] = $i;
        $kalan[$id] = (int)$i['kontenjan'];
    }

    $adaylar = [];
    foreach ($tercihler as $t) {
        $oid = (int)$t['ogrenci_id'];
        $iid = (int)$t['isletme_id'];
        $sira = (int)$t['sira'];
        if (!isset($ogr_map[$oid], $isl_map[$iid])) continue;
        if ((int)$ogr_map[$oid]['program_id'] !== (int)$isl_map[$iid]['program_id']) continue;
        if (isset($engelli[$oid . '-' . $iid])) continue;

        $tp = round(100 * (3 - $sira + 1) / 3, 2);
        $up = ulasim_puani_hesapla((int)$isl_map[$iid]['ulasim_dakika']);
        $toplam = round(0.75 * $tp + 0.25 * $up, 2);

        $adaylar[] = [
            'ogrenci_id' => $oid,
            'isletme_id' => $iid,
            'tercih_sirasi' => $sira,
            'tercih_puani' => $tp,
            'ulasim_puani' => $up,
            'toplam_puan' => $toplam,
            'gno' => (float)$ogr_map[$oid]['gno'],
        ];
    }

    usort($adaylar, function ($a, $b) {
        if ($a['toplam_puan'] != $b['toplam_puan']) return ($b['toplam_puan'] <=> $a['toplam_puan']);
        if ($a['gno'] != $b['gno']) return ($b['gno'] <=> $a['gno']);
        return ($a['tercih_sirasi'] <=> $b['tercih_sirasi']);
    });

    $yerlesen = [];
    $sonuclar = [];
    foreach ($adaylar as $a) {
        if (isset($yerlesen[$a['ogrenci_id']])) continue;
        if (($kalan[$a['isletme_id']] ?? 0) <= 0) continue;
        $yerlesen[$a['ogrenci_id']] = true;
        $kalan[$a['isletme_id']]--;
        $sonuclar[] = [
            'ogrenci_id' => $a['ogrenci_id'],
            'isletme_id' => $a['isletme_id'],
            'tercih_sirasi' => $a['tercih_sirasi'],
            'tercih_puani' => $a['tercih_puani'],
            'ulasim_puani' => $a['ulasim_puani'],
            'toplam_puan' => $a['toplam_puan'],
            'gerekce' => 'Sistem puanlaması ile oluşturuldu',
        ];
    }
    foreach ($ogrenciler as $o) {
        $oid = (int)$o['id'];
        if (!isset($yerlesen[$oid])) {
            $sonuclar[] = [
                'ogrenci_id' => $oid,
                'isletme_id' => null,
                'tercih_sirasi' => null,
                'tercih_puani' => 0,
                'ulasim_puani' => 0,
                'toplam_puan' => 0,
                'gerekce' => 'Uygun tercihlerin kontenjanı dolu veya ön görüşme engeli var',
            ];
        }
    }
    return ['kaynak' => 'Manuel', 'sonuclar' => $sonuclar];
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['islem'] ?? '') === 'calistir' && in_array($rol, ['admin','komisyon'], true) && $donem) {
    $donem_id = (int)$donem['id'];

    $ogrenciler = [];
    $program_filtresi = $rol === 'komisyon' ? ' AND program_id = ' . (int)($_SESSION['program_id'] ?? 0) : '';
    $res = mysqli_query($conn, "SELECT id, program_id, gno FROM ogrenciler WHERE on_kosul_durum = 'Uygun' AND donem_id = $donem_id" . $program_filtresi);
    while ($r = mysqli_fetch_assoc($res)) {
        $ogrenciler[] = ['id' => (int)$r['id'], 'program_id' => (int)$r['program_id'], 'gno' => (float)$r['gno']];
    }

  
    $isletmeler = [];
    $donem_bitis = mysqli_real_escape_string($conn, $donem['bitis_tarihi']);
    $isletme_program_filtresi = $rol === 'komisyon' ? ' AND program_id = ' . (int)($_SESSION['program_id'] ?? 0) : '';
    $res = mysqli_query($conn, "
        SELECT id, program_id, kontenjan, ulasim_dakika, gorusme_gerekli
        FROM isletmeler
        WHERE aktif = 1 AND ek5_durum = 'Uygun' AND ek5_isg_uygun = 1 AND kontenjan > 0
          AND protokol_bitis IS NOT NULL AND protokol_bitis >= '$donem_bitis'" . $isletme_program_filtresi);
    $gorusme_isteyenler = [];
    while ($r = mysqli_fetch_assoc($res)) {
        $iid = (int)$r['id'];
        $isletmeler[] = ['id' => $iid, 'program_id' => (int)$r['program_id'], 'kontenjan' => (int)$r['kontenjan'], 'ulasim_dakika' => (int)$r['ulasim_dakika']];
        if ((int)$r['gorusme_gerekli'] === 1) {
            $gorusme_isteyenler[$iid] = true;
        }
    }

  
    $tercihler = [];
    $res = mysqli_query($conn, "SELECT ogrenci_id, isletme_id, sira FROM tercihler WHERE donem_id = $donem_id");
    while ($r = mysqli_fetch_assoc($res)) {
        $tercihler[] = ['ogrenci_id' => (int)$r['ogrenci_id'], 'isletme_id' => (int)$r['isletme_id'], 'sira' => (int)$r['sira']];
    }

   
    $gorusme_durum = [];
    $res = mysqli_query($conn, "SELECT ogrenci_id, isletme_id, sonuc FROM gorusmeler WHERE donem_id = $donem_id");
    while ($r = mysqli_fetch_assoc($res)) {
        $gorusme_durum[(int)$r['ogrenci_id'] . '-' . (int)$r['isletme_id']] = $r['sonuc'];
    }
    $engelli_ciftler = [];
    foreach ($tercihler as $t) {
        $anahtar = $t['ogrenci_id'] . '-' . $t['isletme_id'];
        $sonuc = $gorusme_durum[$anahtar] ?? 'Yok';
        if ($sonuc === 'Ret' || (isset($gorusme_isteyenler[$t['isletme_id']]) && $sonuc !== 'Kabul')) {
            $engelli_ciftler[] = ['ogrenci_id' => $t['ogrenci_id'], 'isletme_id' => $t['isletme_id']];
        }
    }

    $girdi_veri = [
        'ogrenciler' => $ogrenciler,
        'isletmeler' => $isletmeler,
        'tercihler' => $tercihler,
        'engelli_ciftler' => $engelli_ciftler,
    ];

    $sonuc_veri = php_yedek_eslestir($girdi_veri);
    mesaj_koy('basari', 'Yerleştirme önerileri oluşturuldu.');

    
    $stmt = mysqli_prepare($conn, "
        INSERT INTO yerlestirmeler (ogrenci_id, isletme_id, donem_id, tercih_sirasi, tercih_puani, ulasim_puani, toplam_puan, durum, kaynak, degisiklik_gerekcesi)
        VALUES (?,?,?,?,?,?,?,'Oneri',?,?)
        ON DUPLICATE KEY UPDATE
            isletme_id = IF(durum = 'Ilan Edildi', isletme_id, VALUES(isletme_id)),
            tercih_sirasi = IF(durum = 'Ilan Edildi', tercih_sirasi, VALUES(tercih_sirasi)),
            tercih_puani = IF(durum = 'Ilan Edildi', tercih_puani, VALUES(tercih_puani)),
            ulasim_puani = IF(durum = 'Ilan Edildi', ulasim_puani, VALUES(ulasim_puani)),
            toplam_puan = IF(durum = 'Ilan Edildi', toplam_puan, VALUES(toplam_puan)),
            kaynak = IF(durum = 'Ilan Edildi', kaynak, VALUES(kaynak)),
            degisiklik_gerekcesi = IF(durum = 'Ilan Edildi', degisiklik_gerekcesi, VALUES(degisiklik_gerekcesi)),
            durum = IF(durum = 'Ilan Edildi', durum, 'Oneri')
    ");
    $kaynak = $sonuc_veri['kaynak'];
    foreach ($sonuc_veri['sonuclar'] as $s) {
        $oid = (int)$s['ogrenci_id'];
        $iid = $s['isletme_id'] !== null ? (int)$s['isletme_id'] : null;
        $ts = $s['tercih_sirasi'] !== null ? (int)$s['tercih_sirasi'] : null;
        $tp = (float)$s['tercih_puani'];
        $up = (float)$s['ulasim_puani'];
        $top = (float)$s['toplam_puan'];
        $gerekce = $s['gerekce'] ?? '';
        mysqli_stmt_bind_param($stmt, 'iiiidddss', $oid, $iid, $donem_id, $ts, $tp, $up, $top, $kaynak, $gerekce);
        mysqli_stmt_execute($stmt);
    }
    log_ekle($conn, 'Eşleştirme Çalıştırıldı', "Kaynak: $kaynak, Toplam öğrenci: " . count($sonuc_veri['sonuclar']));
    header('Location: eslestirme.php');
    exit;
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['islem'] ?? '') === 'komisyon_onay' && in_array($rol, ['admin','komisyon'], true)) {
    $id = (int)($_POST['yerlestirme_id'] ?? 0);
    $karar_no = trim($_POST['karar_no'] ?? '');
    $karar_tarihi = $_POST['karar_tarihi'] ?: date('Y-m-d');
    $yeni_isletme = (int)($_POST['yeni_isletme_id'] ?? 0);
    $gerekce = trim($_POST['degisiklik_gerekcesi'] ?? '');

    if ($karar_no === '') {
        mesaj_koy('hata', 'Komisyon onayı için Karar No girilmesi zorunludur.');
    } else {
        $mevcut = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM yerlestirmeler WHERE id = $id"));
        if ($mevcut) {
            if ($yeni_isletme > 0 && $yeni_isletme !== (int)$mevcut['isletme_id']) {
                if ($gerekce === '') {
                    mesaj_koy('hata', 'İşletme elle değiştiriliyorsa gerekçe yazmak zorunludur (FR-09).');
                    header('Location: eslestirme.php');
                    exit;
                }
             
                $kont = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT kontenjan FROM isletmeler WHERE id = $yeni_isletme"))['kontenjan'];
                $dolu = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS s FROM yerlestirmeler WHERE isletme_id = $yeni_isletme AND durum IN ('Komisyon Onayladi','Ilan Edildi') AND id <> $id"))['s'];
                if ($dolu >= $kont) {
                    mesaj_koy('hata', 'Seçilen işletmenin onaylı kontenjanı dolu!');
                    header('Location: eslestirme.php');
                    exit;
                }
                $stmt = mysqli_prepare($conn, "UPDATE yerlestirmeler SET isletme_id=?, durum='Komisyon Onayladi', kaynak='Manuel', karar_no=?, karar_tarihi=?, degisiklik_gerekcesi=? WHERE id=?");
                mysqli_stmt_bind_param($stmt, 'isssi', $yeni_isletme, $karar_no, $karar_tarihi, $gerekce, $id);
                mysqli_stmt_execute($stmt);
                log_ekle($conn, 'Manuel Değişiklik & Onay', "Yerleştirme #$id -> İşletme #$yeni_isletme | Karar: $karar_no | Gerekçe: $gerekce");
            } else {
                $stmt = mysqli_prepare($conn, "UPDATE yerlestirmeler SET durum='Komisyon Onayladi', karar_no=?, karar_tarihi=? WHERE id=?");
                mysqli_stmt_bind_param($stmt, 'ssi', $karar_no, $karar_tarihi, $id);
                mysqli_stmt_execute($stmt);
                log_ekle($conn, 'Komisyon Onayı', "Yerleştirme #$id onaylandı. Karar: $karar_no");
            }
            mesaj_koy('basari', 'Yerleştirme komisyon tarafından onaylandı.');
        }
    }
    header('Location: eslestirme.php');
    exit;
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['islem'] ?? '') === 'ilan_et' && $rol === 'admin') {
    mysqli_query($conn, "UPDATE yerlestirmeler SET durum = 'Ilan Edildi' WHERE durum = 'Komisyon Onayladi' AND isletme_id IS NOT NULL");
    $adet = mysqli_affected_rows($conn);
    log_ekle($conn, 'Yerleştirme Listesi İlan Edildi', "$adet adet komisyon onaylı yerleştirme ilan edildi.");
    mesaj_koy('basari', "$adet adet yerleştirme öğrenci portalında ilan edildi.");
    header('Location: eslestirme.php');
    exit;
}


$sql = "
    SELECT y.*, o.ogrenci_no, o.ad_soyad, o.gno, p.program_adi, i.unvan AS isletme_adi
    FROM yerlestirmeler y
    JOIN ogrenciler o ON o.id = y.ogrenci_id
    JOIN programlar p ON p.id = o.program_id
    LEFT JOIN isletmeler i ON i.id = y.isletme_id
    WHERE 1=1
";
if ($rol === 'danisman') {
    $did=(int)($_SESSION['kullanici_id'] ?? 0);
    $sql .= " AND o.danisman_id = $did";
}
if ($rol === 'komisyon') {
    $pid = (int)($_SESSION['program_id'] ?? 0);
    if ($pid > 0) $sql .= " AND o.program_id = $pid";
}
if ($rol === 'ogrenci') {
    $ogr = mevcut_ogrenci_getir($conn);
    $oid = (int)($ogr['id'] ?? 0);
    $sql .= " AND y.ogrenci_id = $oid AND y.durum = 'Ilan Edildi'";
}
$sql .= " ORDER BY y.durum DESC, y.toplam_puan DESC, o.gno DESC";
$liste = mysqli_query($conn, $sql);

$uygun_isletme_listesi = [];
$r_isl = mysqli_query($conn, "SELECT id, unvan, program_id, kontenjan FROM isletmeler WHERE aktif = 1 AND ek5_durum = 'Uygun' AND ek5_isg_uygun = 1 ORDER BY unvan");
while ($row = mysqli_fetch_assoc($r_isl)) {
    $uygun_isletme_listesi[] = $row;
}

ust_yaz('Eşleştirme, Onay ve İlan', 'eslestirme');
?>

<?php if (in_array($rol, ['admin','komisyon'], true)): ?>
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Akıllı Eşleştirme Kontrolü</h2>
        <span class="badge badge-burgundy">Algoritma Sadece Öneri Üretir (FR-08)</span>
    </div>
    <p class="muted" style="margin-top:0;">
        Puanlama formülü: <strong>S = 0,75 × Tercih Puanı + 0,25 × Ulaşım Puanı</strong> (Eşitlikte yüksek GNO önceliklidir).
        İSG uygun olmayan, protokol süresi yetersiz veya ön görüşmede reddedilen çiftler otomatik olarak elenir.
    </p>
    <div class="btn-group">
        <form method="POST" action="eslestirme.php">
            <input type="hidden" name="islem" value="calistir">
            <button type="submit" class="btn btn-primary">Yerleştirme Önerisi Oluştur</button>
        </form>
        <?php if ($rol === 'admin'): ?>
        <form method="POST" action="eslestirme.php">
            <input type="hidden" name="islem" value="ilan_et">
            <button type="submit" class="btn btn-dark" data-onay="Komisyon onaylı tüm yerleştirmeler öğrencilere ilan edilecek. Onaylıyor musunuz?">Onaylı Listeyi İlan Et (Müdürlük)</button>
        </form>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title"><?php echo $rol === 'ogrenci' ? 'Yerleştirme Sonucum' : 'Yerleştirme Önerileri ve Kararlar'; ?></h2>
        <input type="text" class="search-input" data-table-search="eslesmeTablo" placeholder="Öğrenci veya işletme ara...">
    </div>
    <div class="table-wrap">
        <table id="eslesmeTablo">
            <thead>
                <tr>
                    <th>Öğrenci</th>
                    <th>Program / GNO</th>
                    <th>Önerilen / Atanan İşletme</th>
                    <th>Puan Dökümü</th>
                    <th>Kaynak</th>
                    <th>Durum</th>
                    <?php if (in_array($rol, ['admin','komisyon'], true)): ?>
                    <th>Komisyon İşlemi</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($liste) === 0): ?>
                    <tr><td colspan="7" class="muted">
                        <?php echo $rol === 'ogrenci' ? 'Yerleştirme sonucunuz henüz müdürlük tarafından ilan edilmedi.' : 'Henüz eşleştirme çalıştırılmadı. Yukarıdaki butona tıklayın.'; ?>
                    </td></tr>
                <?php endif; ?>
                <?php while ($y = mysqli_fetch_assoc($liste)): ?>
                <tr>
                    <td>
                        <strong><?php echo e($y['ad_soyad']); ?></strong>
                        <div class="muted"><?php echo e($y['ogrenci_no']); ?></div>
                    </td>
                    <td>
                        <?php echo e($y['program_adi']); ?>
                        <div class="muted">GNO: <?php echo number_format((float)$y['gno'], 2); ?></div>
                    </td>
                    <td>
                        <?php if ($y['isletme_adi']): ?>
                            <strong><?php echo e($y['isletme_adi']); ?></strong>
                            <?php if ($y['tercih_sirasi']): ?>
                                <div class="muted"><?php echo (int)$y['tercih_sirasi']; ?>. Tercih</div>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="badge badge-danger">Yerleşemedi</span>
                        <?php endif; ?>
                        <?php if ($y['degisiklik_gerekcesi']): ?>
                            <div class="muted"><?php echo e($y['degisiklik_gerekcesi']); ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <strong><?php echo number_format((float)$y['toplam_puan'], 2); ?> / 100</strong>
                        <div class="muted">T: <?php echo number_format((float)$y['tercih_puani'], 1); ?> • U: <?php echo number_format((float)$y['ulasim_puani'], 1); ?></div>
                    </td>
                    <td><span class="badge badge-dark"><?php echo e($y['kaynak']); ?></span></td>
                    <td>
                        <span class="badge <?php echo rozet_sinifi($y['durum']); ?>"><?php echo e($y['durum']); ?></span>
                        <?php if ($y['karar_no']): ?>
                            <div class="muted">Karar: <?php echo e($y['karar_no']); ?></div>
                        <?php endif; ?>
                    </td>
                    <?php if (in_array($rol, ['admin','komisyon'], true)): ?>
                    <td>
                        <?php if ($y['durum'] !== 'Ilan Edildi'): ?>
                        <form method="POST" action="eslestirme.php" style="display:grid; gap:5px; min-width:210px;">
                            <input type="hidden" name="islem" value="komisyon_onay">
                            <input type="hidden" name="yerlestirme_id" value="<?php echo (int)$y['id']; ?>">
                            <input type="text" name="karar_no" placeholder="Karar No (Örn: K-2027/01)" value="<?php echo e($y['karar_no']); ?>" required style="padding:5px 8px; font-size:12px;">
                            <input type="date" name="karar_tarihi" value="<?php echo e($y['karar_tarihi'] ?: date('Y-m-d')); ?>" style="padding:5px 8px; font-size:12px;">
                            <select name="yeni_isletme_id" style="padding:5px 8px; font-size:12px;">
                                <option value="">Öneriyi koru</option>
                                <?php foreach ($uygun_isletme_listesi as $ui): ?>
                                    <option value="<?php echo (int)$ui['id']; ?>"><?php echo e($ui['unvan']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input type="text" name="degisiklik_gerekcesi" placeholder="Değişiklik varsa gerekçe" style="padding:5px 8px; font-size:12px;">
                            <button type="submit" class="btn btn-primary btn-sm">Komisyon Onayla</button>
                        </form>
                        <?php else: ?>
                            <span class="muted">İlan edildi (Kilitli)</span>
                        <?php endif; ?>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php alt_yaz(); ?>
