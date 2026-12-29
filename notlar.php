<?php

require_once 'baglanti/veritabani.php';
require_once 'ortak/ust_alt.php';
giris_kontrol();

$rol = $_SESSION['rol'];
$donem = aktif_donem_getir($conn);
$sinir_saat = (int)(($donem['toplam_saat'] ?? 600) * 0.20);
$not_yetkili = in_array($rol, ['admin', 'komisyon', 'isletme'], true);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['islem'] ?? '') === 'kaydet' && $not_yetkili && $donem) {
    $ogrenci_id = (int)($_POST['ogrenci_id'] ?? 0);
    $isyeri = max(0, min(100, (float)($_POST['isyeri_notu'] ?? 0)));
    $danisman = max(0, min(100, (float)($_POST['danisman_notu'] ?? 0)));
    $dosya = max(0, min(100, (float)($_POST['dosya_notu'] ?? 0)));
    $sunum = max(0, min(100, (float)($_POST['sunum_notu'] ?? 0)));
    $isg = max(0, min(100, (float)($_POST['isg_notu'] ?? 0)));
    $aciklama = trim($_POST['aciklama'] ?? '');

    $toplam = round(($isyeri * 0.40) + ($danisman * 0.30) + ($dosya * 0.20) + ($sunum * 0.10), 2);

    
    $dev_res = mysqli_query($conn, "SELECT COALESCE(SUM(CASE WHEN durum IN ('Yok','Izinli','Raporlu') THEN saat ELSE 0 END), 0) AS s FROM devam_kayitlari WHERE ogrenci_id = $ogrenci_id");
    $devamsiz_saat = (int)mysqli_fetch_assoc($dev_res)['s'];

  
    if ($devamsiz_saat > $sinir_saat) {
        $durum = 'Basarisiz (Devamsizlik)';
    } elseif ($isg < 60) {
        $durum = 'Basarisiz (ISG Esigi)';
    } elseif ($toplam >= 60) {
        $durum = 'Basarili';
    } else {
        $durum = 'Basarisiz (Not)';
    }

    $stmt = mysqli_prepare($conn, "
        INSERT INTO notlar (ogrenci_id, donem_id, isyeri_notu, danisman_notu, dosya_notu, sunum_notu, isg_notu, toplam_not, basari_durumu, aciklama)
        VALUES (?,?,?,?,?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE
            isyeri_notu = VALUES(isyeri_notu),
            danisman_notu = VALUES(danisman_notu),
            dosya_notu = VALUES(dosya_notu),
            sunum_notu = VALUES(sunum_notu),
            isg_notu = VALUES(isg_notu),
            toplam_not = VALUES(toplam_not),
            basari_durumu = VALUES(basari_durumu),
            aciklama = VALUES(aciklama)
    ");
    mysqli_stmt_bind_param($stmt, 'iiddddddss', $ogrenci_id, $donem['id'], $isyeri, $danisman, $dosya, $sunum, $isg, $toplam, $durum, $aciklama);
    mysqli_stmt_execute($stmt);
    log_ekle($conn, 'Başarı Notu Kaydedildi', "Öğrenci #$ogrenci_id -> $toplam ($durum)");
    mesaj_koy('basari', "Not kaydedildi. Hesaplanan toplam puan: $toplam / 100 — $durum");
    header('Location: notlar.php');
    exit;
}

$sql = "
    SELECT o.id, o.ogrenci_no, o.ad_soyad, p.program_adi,
           n.isyeri_notu, n.danisman_notu, n.dosya_notu, n.sunum_notu, n.isg_notu, n.toplam_not, n.basari_durumu, n.aciklama
    FROM ogrenciler o
    JOIN programlar p ON p.id = o.program_id
    LEFT JOIN notlar n ON n.ogrenci_id = o.id
";
if ($rol === 'ogrenci') {
    $ogr = mevcut_ogrenci_getir($conn);
    $sql .= " WHERE o.id = " . (int)($ogr['id'] ?? 0);
} elseif ($rol==='danisman') { $did=(int)($_SESSION['kullanici_id']??0); $sql .= " WHERE o.danisman_id=$did"; } elseif ($rol==='komisyon') { $pid=(int)($_SESSION['program_id']??0); $sql .= " WHERE o.program_id=$pid"; } elseif ($rol==='isletme') { $iid=(int)($_SESSION['isletme_id']??0); $sql .= " WHERE o.id IN (SELECT ogrenci_id FROM yerlestirmeler WHERE isletme_id=$iid)"; }
$sql .= " ORDER BY o.ogrenci_no";
$notlar = mysqli_query($conn, $sql);

$ogr_sql="SELECT id, ogrenci_no, ad_soyad FROM ogrenciler"; if($rol==='danisman'){$did=(int)($_SESSION['kullanici_id']??0);$ogr_sql.=" WHERE danisman_id=$did";}elseif($rol==='komisyon'){$pid=(int)($_SESSION['program_id']??0);$ogr_sql.=" WHERE program_id=$pid";}elseif($rol==='isletme'){$iid=(int)($_SESSION['isletme_id']??0);$ogr_sql.=" WHERE id IN (SELECT ogrenci_id FROM yerlestirmeler WHERE isletme_id=$iid)";} $ogrenci_secim=mysqli_query($conn,$ogr_sql." ORDER BY ogrenci_no");

ust_yaz('Başarı ve Değerlendirme Notları', 'notlar');
?>

<div class="info-box">
    <strong>Değerlendirme Formülü (Madde 17 / Yönerge Madde 26):</strong>
    İşyeri (İşyeri Değerlendirmesi) <strong>%40</strong> + Akademik Danışman (Danışman Değerlendirmesi) <strong>%30</strong> + Dosya &amp; Rapor (/17) <strong>%20</strong> + Dönem Sonu Sunum (1) <strong>%10</strong>.
    Ayrıca <strong>İSG puanı en az 60/100</strong> olmalı ve devamsızlık <strong>%20 (<?php echo $sinir_saat; ?> saat)</strong> sınırını aşmamalıdır.
</div>

<?php if ($not_yetkili): ?>
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Not Girişi ve Otomatik Hesaplama</h2>
        <span class="muted">Değerler yazılırken toplam puan canlı hesaplanır</span>
    </div>

    <div class="score-preview">
        <div>
            <div style="font-size:13px; color:#CBD5E1;">Canlı Toplam Puan Önizlemesi</div>
            <div id="canliDurum" style="font-size:13px; color:#E2E8F0;">Değerleri girerek önizleyin</div>
        </div>
        <strong id="canliPuan">0.00 / 100</strong>
    </div>

    <form method="POST" action="notlar.php" id="notHesapForm">
        <input type="hidden" name="islem" value="kaydet">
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
                <label>İşyeri Sorumlusu (İşyeri Değerlendirmesi) — %40</label>
                <input type="number" step="0.01" min="0" max="100" id="isyeri_notu" name="isyeri_notu" value="80" required>
            </div>
            <div class="form-group">
                <label>Akademik Danışman (Danışman Değerlendirmesi) — %30</label>
                <input type="number" step="0.01" min="0" max="100" id="danisman_notu" name="danisman_notu" value="80" required>
            </div>
            <div class="form-group">
                <label>Haftalık Rapor &amp; Dosya — %20</label>
                <input type="number" step="0.01" min="0" max="100" id="dosya_notu" name="dosya_notu" value="80" required>
            </div>
            <div class="form-group">
                <label>Dönem Sonu Sunum (1) — %10</label>
                <input type="number" step="0.01" min="0" max="100" id="sunum_notu" name="sunum_notu" value="80" required>
            </div>
            <div class="form-group">
                <label>İSG Kültürü Puanı (En az 60 şart!)</label>
                <input type="number" step="0.01" min="0" max="100" id="isg_notu" name="isg_notu" value="80" required>
            </div>
        </div>
        <div class="form-group">
            <label>Değerlendirme Notu</label>
            <input type="text" name="aciklama" placeholder="Opsiyonel açıklama">
        </div>
        <button type="submit" class="btn btn-primary">Notu Hesapla ve Kaydet</button>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Değerlendirme Sonuçları</h2>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Öğrenci</th>
                    <th>İşyeri (%40)</th>
                    <th>Danışman (%30)</th>
                    <th>Dosya (%20)</th>
                    <th>Sunum (%10)</th>
                    <th>İSG Eşiği</th>
                    <th>Toplam</th>
                    <th>Durum</th>
                    <th>İşyeri Değerlendirmesi</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($n = mysqli_fetch_assoc($notlar)):
                    $durum = $n['basari_durumu'] ?: 'Bekliyor';
                    $rozet = str_starts_with($durum, 'Basarili') ? 'badge-success' : (str_starts_with($durum, 'Basarisiz') ? 'badge-danger' : 'badge-warning');
                ?>
                <tr>
                    <td><strong><?php echo e($n['ad_soyad']); ?></strong><div class="muted"><?php echo e($n['ogrenci_no']); ?></div></td>
                    <td><?php echo $n['isyeri_notu'] !== null ? number_format((float)$n['isyeri_notu'], 1) : '-'; ?></td>
                    <td><?php echo $n['danisman_notu'] !== null ? number_format((float)$n['danisman_notu'], 1) : '-'; ?></td>
                    <td><?php echo $n['dosya_notu'] !== null ? number_format((float)$n['dosya_notu'], 1) : '-'; ?></td>
                    <td><?php echo $n['sunum_notu'] !== null ? number_format((float)$n['sunum_notu'], 1) : '-'; ?></td>
                    <td><?php echo $n['isg_notu'] !== null ? number_format((float)$n['isg_notu'], 1) : '-'; ?></td>
                    <td><strong><?php echo $n['toplam_not'] !== null ? number_format((float)$n['toplam_not'], 2) : '-'; ?></strong></td>
                    <td><span class="badge <?php echo $rozet; ?>"><?php echo e($durum); ?></span></td>
                    <td><a href="form_yazdir.php?form=ek3&ogrenci_id=<?php echo (int)$n['id']; ?>" target="_blank" class="btn btn-outline btn-sm">Yazdır</a></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php alt_yaz(); ?>
