<?php

require_once 'baglanti/veritabani.php';
require_once 'ortak/ust_alt.php';
giris_kontrol();

$rol = $_SESSION['rol'];
$donem = aktif_donem_getir($conn);
$toplam_saat = (int)($donem['toplam_saat'] ?? 600);
$devamsizlik_siniri = (int)($toplam_saat * 0.20); // 120 saat

$kayit_yetkili = in_array($rol, ['admin', 'komisyon', 'isletme'], true);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['islem'] ?? '') === 'ekle' && $kayit_yetkili && $donem) {
    $ogrenci_id = (int)($_POST['ogrenci_id'] ?? 0);
    $hafta_no = max(1, min(16, (int)($_POST['hafta_no'] ?? 1)));
    $tarih = $_POST['tarih'] ?: date('Y-m-d');
    $durum = $_POST['durum'] ?? 'Var';
    $saat = max(1, min(40, (int)($_POST['saat'] ?? 8)));
    $aciklama = trim($_POST['aciklama'] ?? '');
    $kaydeden_id = (int)$_SESSION['kullanici_id'];

    
    $isl_res = mysqli_query($conn, "SELECT isletme_id FROM yerlestirmeler WHERE ogrenci_id = $ogrenci_id AND donem_id = " . (int)$donem['id'] . " LIMIT 1");
    $isl_row = mysqli_fetch_assoc($isl_res);
    $isletme_id = $isl_row['isletme_id'] ?? null;

    if ($ogrenci_id <= 0) {
        mesaj_koy('hata', 'Lütfen öğrenci seçin.');
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO devam_kayitlari (ogrenci_id, isletme_id, donem_id, tarih, hafta_no, durum, saat, aciklama, kaydeden_id) VALUES (?,?,?,?,?,?,?,?,?)");
        mysqli_stmt_bind_param($stmt, 'iiisisisi', $ogrenci_id, $isletme_id, $donem['id'], $tarih, $hafta_no, $durum, $saat, $aciklama, $kaydeden_id);
        mysqli_stmt_execute($stmt);
        log_ekle($conn, 'Devam Kaydı Eklendi', "Öğrenci #$ogrenci_id - Hafta $hafta_no - $durum ($saat saat)");
        mesaj_koy('basari', 'Devam kaydı eklendi.');
    }
    header('Location: devam.php');
    exit;
}


$ozet_sql = "
    SELECT o.id, o.ogrenci_no, o.ad_soyad,
        COALESCE(SUM(CASE WHEN d.durum = 'Var' THEN d.saat ELSE 0 END), 0) AS devam_saat,
        COALESCE(SUM(CASE WHEN d.durum IN ('Yok','Izinli','Raporlu') THEN d.saat ELSE 0 END), 0) AS devamsiz_saat
    FROM ogrenciler o
    LEFT JOIN devam_kayitlari d ON d.ogrenci_id = o.id
";
if ($rol === 'ogrenci') {
    $ogr = mevcut_ogrenci_getir($conn);
    $ozet_sql .= " WHERE o.id = " . (int)($ogr['id'] ?? 0);
}
$ozet_sql .= " GROUP BY o.id ORDER BY o.ogrenci_no";
$ozetler = mysqli_query($conn, $ozet_sql);


$detay_sql = "
    SELECT d.*, o.ogrenci_no, o.ad_soyad
    FROM devam_kayitlari d
    JOIN ogrenciler o ON o.id = d.ogrenci_id
";
if ($rol === 'ogrenci') {
    $ogr = $ogr ?? mevcut_ogrenci_getir($conn);
    $detay_sql .= " WHERE d.ogrenci_id = " . (int)($ogr['id'] ?? 0);
} elseif ($rol === 'danisman') { $did=(int)($_SESSION['kullanici_id']??0); $detay_sql .= " WHERE o.danisman_id=$did"; } elseif ($rol==='komisyon') { $pid=(int)($_SESSION['program_id']??0); $detay_sql .= " WHERE o.program_id=$pid"; } elseif ($rol==='isletme') { $iid=(int)($_SESSION['isletme_id']??0); $detay_sql .= " JOIN yerlestirmeler y ON y.ogrenci_id=o.id WHERE y.isletme_id=$iid"; }
$detay_sql .= " ORDER BY d.tarih DESC, d.id DESC LIMIT 100";
$kayitlar = mysqli_query($conn, $detay_sql);

$ogr_sql="SELECT id, ogrenci_no, ad_soyad FROM ogrenciler"; if($rol==='danisman'){$did=(int)($_SESSION['kullanici_id']??0);$ogr_sql.=" WHERE danisman_id=$did";}elseif($rol==='komisyon'){$pid=(int)($_SESSION['program_id']??0);$ogr_sql.=" WHERE program_id=$pid";}elseif($rol==='isletme'){$iid=(int)($_SESSION['isletme_id']??0);$ogr_sql.=" WHERE id IN (SELECT ogrenci_id FROM yerlestirmeler WHERE isletme_id=$iid)";} $ogrenci_secim=mysqli_query($conn,$ogr_sql." ORDER BY ogrenci_no");

ust_yaz('Devam Takibi', 'devam');
?>

<div class="info-box">
    <strong>Devamsızlık Kuralı (Yönerge Madde 13):</strong>
    Mazeretli (İzinli / Raporlu) dahil toplam devamsızlık <strong>%20 sınırını (<?php echo $devamsizlik_siniri; ?> saat)</strong> aşarsa öğrenci başarısız sayılır.
    (<?php echo $devamsizlik_siniri; ?> saatte sınır aşımı yoktur; <?php echo $devamsizlik_siniri + 1; ?> saat ve üzeri sınır aşımıdır.)
</div>

<?php if ($kayit_yetkili): ?>
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Yeni Devam Kaydı Gir</h2>
        <span class="muted">1 iş günü = 8 saat, 1 hafta = 40 saat</span>
    </div>
    <form method="POST" action="devam.php">
        <input type="hidden" name="islem" value="ekle">
        <div class="three-col">
            <div class="form-group">
                <label>Öğrenci *</label>
                <select name="ogrenci_id" required>
                    <option value="">Seçiniz</option>
                    <?php while ($o = mysqli_fetch_assoc($ogrenci_secim)): ?>
                        <option value="<?php echo (int)$o['id']; ?>"><?php echo e($o['ogrenci_no'] . ' - ' . $o['ad_soyad']); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Hafta No (1-16)</label>
                <input type="number" name="hafta_no" min="1" max="16" value="1" required>
            </div>
            <div class="form-group">
                <label>Tarih</label>
                <input type="date" name="tarih" value="<?php echo date('Y-m-d'); ?>" required>
            </div>
            <div class="form-group">
                <label>Durum</label>
                <select name="durum">
                    <option value="Var">Var (V)</option>
                    <option value="Yok">Yok (Y)</option>
                    <option value="Izinli">İzinli (İ)</option>
                    <option value="Raporlu">Raporlu (R)</option>
                </select>
            </div>
            <div class="form-group">
                <label>Saat</label>
                <input type="number" name="saat" min="1" max="40" value="8" required>
            </div>
            <div class="form-group">
                <label>Açıklama</label>
                <input type="text" name="aciklama" placeholder="Opsiyonel">
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Devam Kaydını Ekle</button>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Öğrenci Devamsızlık Özeti</h2>
        <span class="muted">Sınır: <?php echo $devamsizlik_siniri; ?> saat (%20)</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Öğrenci</th>
                    <th>Devam (Saat)</th>
                    <th>Devamsızlık (Saat)</th>
                    <th>Oran (%)</th>
                    <th>Durum</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php while ($oz = mysqli_fetch_assoc($ozetler)):
                    $oran = ($toplam_saat > 0) ? ($oz['devamsiz_saat'] / $toplam_saat) * 100 : 0;
                    $asildi = ((int)$oz['devamsiz_saat'] > $devamsizlik_siniri);
                    $yaklasti = (!$asildi && $oz['devamsiz_saat'] >= $devamsizlik_siniri * 0.75);
                ?>
                <tr>
                    <td><strong><?php echo e($oz['ad_soyad']); ?></strong> <span class="muted">(<?php echo e($oz['ogrenci_no']); ?>)</span></td>
                    <td><?php echo (int)$oz['devam_saat']; ?> saat</td>
                    <td><strong><?php echo (int)$oz['devamsiz_saat']; ?></strong> / <?php echo $devamsizlik_siniri; ?> saat</td>
                    <td>%<?php echo number_format($oran, 1); ?></td>
                    <td>
                        <?php if ($asildi): ?>
                            <span class="badge badge-danger">%20 Sınırı Aşıldı</span>
                        <?php elseif ($yaklasti): ?>
                            <span class="badge badge-warning">Sınıra Yaklaşıyor</span>
                        <?php else: ?>
                            <span class="badge badge-success">Normal</span>
                        <?php endif; ?>
                    </td>
                    <td><a href="form_yazdir.php?form=ek2&ogrenci_id=<?php echo (int)$oz['id']; ?>" target="_blank" class="btn btn-outline btn-sm">Yazdır</a></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Detaylı Devam Kayıtları</h2>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Tarih</th>
                    <th>Hafta</th>
                    <th>Öğrenci</th>
                    <th>Durum</th>
                    <th>Saat</th>
                    <th>Açıklama</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($kayitlar) === 0): ?>
                    <tr><td colspan="6" class="muted">Henüz devam kaydı girilmemiş.</td></tr>
                <?php endif; ?>
                <?php while ($k = mysqli_fetch_assoc($kayitlar)): ?>
                <tr>
                    <td><?php echo e($k['tarih']); ?></td>
                    <td><?php echo (int)$k['hafta_no']; ?>. Hafta</td>
                    <td><?php echo e($k['ad_soyad']); ?> <span class="muted">(<?php echo e($k['ogrenci_no']); ?>)</span></td>
                    <td><span class="badge <?php echo rozet_sinifi($k['durum']); ?>"><?php echo e($k['durum']); ?></span></td>
                    <td><?php echo (int)$k['saat']; ?> saat</td>
                    <td><?php echo e($k['aciklama']); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php alt_yaz(); ?>
