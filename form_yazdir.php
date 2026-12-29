<?php

require_once 'baglanti/veritabani.php';
giris_kontrol();

$form = $_GET['form'] ?? 'ek1';
$baslik_haritasi = [
    'ek1' => ' Öğrenci Başvuru, Tercih ve Yerleştirme Formu',
    'ek2' => ' Mesleki Uygulama Eğitimi Devam Takip Çizelgesi',
    'ek3' => 'İşyeri Değerlendirmesi Başarı ve Performans Değerlendirme Formu',
    'ek5' => 'İşletme Uygunluğu İşletme Ön Değerlendirme (Uygunluk) Formu',
    'ek9' => ' Haftalık Faaliyet Raporu',
];
$baslik = $baslik_haritasi[$form] ?? 'Resmi Form Çıktısı';
$donem = aktif_donem_getir($conn);


$rol = $_SESSION['rol'];
$kendi_ogr = ($rol === 'ogrenci') ? mevcut_ogrenci_getir($conn) : null;
$ogrenci_id = ($rol === 'ogrenci') ? (int)($kendi_ogr['id'] ?? 0) : (int)($_GET['ogrenci_id'] ?? 0);
$isletme_id = (int)($_GET['isletme_id'] ?? 0);
$rapor_id = (int)($_GET['rapor_id'] ?? 0);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title><?php echo e($baslik); ?></title>
    <link rel="stylesheet" href="tasarim/style.css">
</head>
<body>
    <div class="no-print" style="max-width:860px; margin:16px auto 0 auto; display:flex; gap:10px; justify-content:flex-end;">
        <button type="button" class="btn btn-primary" onclick="window.print()">Yazdır / PDF Kaydet</button>
        <button type="button" class="btn btn-outline" onclick="window.close()">Kapat</button>
    </div>

    <div class="print-page">
        <div class="print-header">
            <div>
                <div style="font-size:12px; color:#64748B;">T.C. FIRAT ÜNİVERSİTESİ • ELAZIĞ ORGANİZE SANAYİ BÖLGESİ MYO</div>
                <h2><?php echo e($baslik); ?></h2>
            </div>
            <div style="text-align:right; font-size:12px; color:#64748B;">
                Tarih: <?php echo date('d.m.Y'); ?><br>
                Dönem: <?php echo e($donem['donem_kodu'] ?? '-'); ?>
            </div>
        </div>

        <?php if ($form === 'ek1' || $form === 'ek2' || $form === 'ek3'):
            $stmt = mysqli_prepare($conn, "SELECT o.*, p.program_adi, p.bolum_adi FROM ogrenciler o JOIN programlar p ON p.id = o.program_id WHERE o.id = ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, 'i', $ogrenci_id);
            mysqli_stmt_execute($stmt);
            $ogr = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        ?>
            <?php if (!$ogr): ?>
                <p>Öğrenci kaydı bulunamadı.</p>
            <?php else: ?>
                <table class="print-table" style="margin-bottom:18px;">
                    <tr><th>Adı Soyadı</th><td><?php echo e($ogr['ad_soyad']); ?></td><th>Öğrenci No</th><td><?php echo e($ogr['ogrenci_no']); ?></td></tr>
                    <tr><th>Program</th><td><?php echo e($ogr['program_adi']); ?></td><th>GNO</th><td><?php echo number_format((float)$ogr['gno'], 2); ?></td></tr>
                    <tr><th>Telefon</th><td><?php echo e($ogr['telefon'] ?: '-'); ?></td><th>E-posta</th><td><?php echo e($ogr['email'] ?: '-'); ?></td></tr>
                    <tr><th>İkamet</th><td><?php echo e($ogr['ikamet_ilce']); ?></td><th>Ulaşım</th><td><?php echo e($ogr['ulasim_durumu']); ?></td></tr>
                </table>

                <?php if ($form === 'ek1'):
                    $ter = mysqli_query($conn, "SELECT t.sira, i.unvan, i.sektor, i.ilce FROM tercihler t JOIN isletmeler i ON i.id = t.isletme_id WHERE t.ogrenci_id = $ogrenci_id ORDER BY t.sira");
                    $yer = mysqli_fetch_assoc(mysqli_query($conn, "SELECT y.*, i.unvan, i.sgk_sicil_no, i.yetkili_adi FROM yerlestirmeler y LEFT JOIN isletmeler i ON i.id = y.isletme_id WHERE y.ogrenci_id = $ogrenci_id LIMIT 1"));
                ?>
                    <h3>İşletme Tercihleri</h3>
                    <table class="print-table" style="margin-bottom:18px;">
                        <tr><th>Sıra</th><th>İşletme Unvanı</th><th>Faaliyet Alanı</th><th>İlçe</th></tr>
                        <?php while ($t = mysqli_fetch_assoc($ter)): ?>
                            <tr><td><?php echo (int)$t['sira']; ?></td><td><?php echo e($t['unvan']); ?></td><td><?php echo e($t['sektor']); ?></td><td><?php echo e($t['ilce']); ?></td></tr>
                        <?php endwhile; ?>
                    </table>
                    <h3>Yerleştirme Bilgisi</h3>
                    <table class="print-table">
                        <tr><th>Yerleştirilen İşletme</th><td><?php echo e($yer['unvan'] ?? 'Henüz kesinleşmedi'); ?></td></tr>
                        <tr><th>SGK Sicil No</th><td><?php echo e($yer['sgk_sicil_no'] ?? '-'); ?></td></tr>
                        <tr><th>Yetkili</th><td><?php echo e($yer['yetkili_adi'] ?? '-'); ?></td></tr>
                        <tr><th>Durum / Karar No</th><td><?php echo e(($yer['durum'] ?? '-') . ' / ' . ($yer['karar_no'] ?? '-')); ?></td></tr>
                    </table>
                <?php elseif ($form === 'ek2'):
                    $dev = mysqli_query($conn, "SELECT * FROM devam_kayitlari WHERE ogrenci_id = $ogrenci_id ORDER BY hafta_no, tarih");
                ?>
                    <h3>Devam Kayıtları</h3>
                    <table class="print-table">
                        <tr><th>Hafta</th><th>Tarih</th><th>Durum</th><th>Saat</th><th>Açıklama</th></tr>
                        <?php if (mysqli_num_rows($dev) === 0): ?>
                            <tr><td colspan="5">Henüz devam kaydı yok.</td></tr>
                        <?php endif; ?>
                        <?php while ($d = mysqli_fetch_assoc($dev)): ?>
                            <tr><td><?php echo (int)$d['hafta_no']; ?></td><td><?php echo e($d['tarih']); ?></td><td><?php echo e($d['durum']); ?></td><td><?php echo (int)$d['saat']; ?></td><td><?php echo e($d['aciklama']); ?></td></tr>
                        <?php endwhile; ?>
                    </table>
                    <p class="muted" style="margin-top:10px;">İşaretleme: (V) Var, (Y) Yok, (İ) İzinli, (R) Raporlu. Devamsızlık sınırı toplam 600 saatin %20'sidir (120 saat).</p>
                <?php elseif ($form === 'ek3'):
                    $not = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM notlar WHERE ogrenci_id = $ogrenci_id LIMIT 1"));
                ?>
                    <h3>Değerlendirme Özeti (100 Tam Puan)</h3>
                    <table class="print-table">
                        <tr><th>Bileşen</th><th>Ağırlık</th><th>Puan</th></tr>
                        <tr><td>İşyeri Eğitim Sorumlusu Değerlendirmesi (İşyeri Değerlendirmesi)</td><td>%40</td><td><?php echo $not ? e($not['isyeri_notu']) : '-'; ?></td></tr>
                        <tr><td>Akademik Danışman Değerlendirmesi (Danışman Değerlendirmesi)</td><td>%30</td><td><?php echo $not ? e($not['danisman_notu']) : '-'; ?></td></tr>
                        <tr><td>Haftalık Rapor ve Dosya (/17)</td><td>%20</td><td><?php echo $not ? e($not['dosya_notu']) : '-'; ?></td></tr>
                        <tr><td>Dönem Sonu Sunum (1)</td><td>%10</td><td><?php echo $not ? e($not['sunum_notu']) : '-'; ?></td></tr>
                        <tr><td>İSG Kültürü Eşik Notu (En az 60 şart)</td><td>Eşik</td><td><?php echo $not ? e($not['isg_notu']) : '-'; ?></td></tr>
                        <tr><th>Genel Toplam / Durum</th><th>%100</th><th><?php echo $not ? e($not['toplam_not'] . ' — ' . $not['basari_durumu']) : '-'; ?></th></tr>
                    </table>
                <?php endif; ?>
            <?php endif; ?>

        <?php elseif ($form === 'ek5'):
            $isl = mysqli_fetch_assoc(mysqli_query($conn, "SELECT i.*, p.program_adi FROM isletmeler i JOIN programlar p ON p.id = i.program_id WHERE i.id = $isletme_id LIMIT 1"));
        ?>
            <?php if (!$isl): ?>
                <p>İşletme kaydı bulunamadı.</p>
            <?php else: ?>
                <table class="print-table" style="margin-bottom:18px;">
                    <tr><th>Ticaret Unvanı</th><td><?php echo e($isl['unvan']); ?></td><th>Sektör</th><td><?php echo e($isl['sektor']); ?></td></tr>
                    <tr><th>Program</th><td><?php echo e($isl['program_adi']); ?></td><th>Kontenjan</th><td><?php echo (int)$isl['kontenjan']; ?></td></tr>
                    <tr><th>Yetkili</th><td><?php echo e($isl['yetkili_adi']); ?></td><th>SGK Sicil No</th><td><?php echo e($isl['sgk_sicil_no'] ?: '-'); ?></td></tr>
                    <tr><th>Protokol No</th><td><?php echo e($isl['protokol_no'] ?: '-'); ?></td><th>Protokol Bitiş</th><td><?php echo e($isl['protokol_bitis'] ?: '-'); ?></td></tr>
                </table>
                <table class="print-table">
                    <tr><th>Uygunluk Kriteri</th><th>Durum</th></tr>
                    <tr><td>Faaliyet alanı ilgili programın eğitim hedeflerine uygun mu?</td><td><?php echo $isl['ek5_alan_uygun'] ? 'Evet' : 'Hayır'; ?></td></tr>
                    <tr><td>Teknik altyapı ve ekipman yeterli mi?</td><td><?php echo $isl['ek5_altyapi_uygun'] ? 'Evet' : 'Hayır'; ?></td></tr>
                    <tr><td>Alanında yeterli eğitici personel var mı?</td><td><?php echo $isl['ek5_egitici_uygun'] ? 'Evet' : 'Hayır'; ?></td></tr>
                    <tr><td>İş sağlığı ve güvenliği mevzuatına uygun mu?</td><td><?php echo $isl['ek5_isg_uygun'] ? 'Evet' : 'Hayır'; ?></td></tr>
                    <tr><td>Uygun fiziksel çalışma koşulları mevcut mu?</td><td><?php echo $isl['ek5_fiziksel_uygun'] ? 'Evet' : 'Hayır'; ?></td></tr>
                    <tr><td>İşletmede yerinde inceleme yapıldı mı?</td><td><?php echo $isl['ek5_yerinde_inceleme'] ? 'Evet' : 'Hayır'; ?></td></tr>
                    <tr><th>SONUÇ</th><th><?php echo e($isl['ek5_durum']); ?></th></tr>
                </table>
                <?php if ($isl['ek5_aciklama']): ?>
                    <p style="margin-top:12px;"><strong>Açıklama:</strong> <?php echo e($isl['ek5_aciklama']); ?></p>
                <?php endif; ?>
            <?php endif; ?>

        <?php elseif ($form === 'ek9'):
            $rap = mysqli_fetch_assoc(mysqli_query($conn, "SELECT r.*, o.ogrenci_no, o.ad_soyad FROM haftalik_raporlar r JOIN ogrenciler o ON o.id = r.ogrenci_id WHERE r.id = $rapor_id LIMIT 1"));
            if ($rol === 'ogrenci' && $rap && (int)$rap['ogrenci_id'] !== $ogrenci_id) {
                $rap = null;
            }
        ?>
            <?php if (!$rap): ?>
                <p>Rapor bulunamadı veya görüntüleme yetkiniz yok.</p>
            <?php else: ?>
                <table class="print-table" style="margin-bottom:18px;">
                    <tr><th>Öğrenci</th><td><?php echo e($rap['ad_soyad']); ?></td><th>Öğrenci No</th><td><?php echo e($rap['ogrenci_no']); ?></td></tr>
                    <tr><th>Hafta No</th><td><?php echo (int)$rap['hafta_no']; ?></td><th>Tarih Aralığı</th><td><?php echo e($rap['tarih_araligi']); ?></td></tr>
                </table>
                <h3>Bu Hafta Yürütülen Faaliyetler</h3>
                <p style="border:1px solid #CBD5E1; padding:12px; min-height:90px;"><?php echo nl2br(e($rap['yapilan_isler'])); ?></p>
                <h3>Edinilen Bilgi ve Beceriler</h3>
                <p style="border:1px solid #CBD5E1; padding:12px; min-height:60px;"><?php echo nl2br(e($rap['kazanilan_beceriler'])); ?></p>
                <h3>Karşılaşılan Sorunlar ve Çözüm Önerileri</h3>
                <p style="border:1px solid #CBD5E1; padding:12px; min-height:60px;"><?php echo nl2br(e($rap['sorunlar'])); ?></p>
                <p><strong>Durum:</strong> <?php echo e($rap['durum']); ?> | <strong>Yorum:</strong> <?php echo e($rap['danisman_yorumu']); ?></p>
            <?php endif; ?>
        <?php endif; ?>

        <div class="signature-grid">
            <div class="signature-box"><strong>Öğrenci</strong><br><br>Ad Soyad / Tarih / İmza</div>
            <div class="signature-box"><strong>İşyeri Eğitim Sorumlusu</strong><br><br>Ad Soyad / Kaşe / İmza</div>
            <div class="signature-box"><strong>Akademik Danışman / Komisyon</strong><br><br>Ad Soyad / Tarih / İmza</div>
        </div>
    </div>
</body>
</html>
