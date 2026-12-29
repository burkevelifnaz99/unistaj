<?php

require_once 'baglanti/veritabani.php';
require_once 'ortak/ust_alt.php';
giris_kontrol();

$rol = $_SESSION['rol'];
$donem = aktif_donem_getir($conn);


$isletme_sayisi = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS s FROM isletmeler WHERE aktif = 1"))['s'];
$uygun_isletme = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS s FROM isletmeler WHERE aktif = 1 AND ek5_durum = 'Uygun' AND ek5_isg_uygun = 1"))['s'];
$toplam_kontenjan = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(kontenjan), 0) AS s FROM isletmeler WHERE aktif = 1 AND ek5_durum = 'Uygun' AND ek5_isg_uygun = 1"))['s'] ?? 0);
$ogrenci_sayisi = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS s FROM ogrenciler"))['s'];
$yerlesme_sayisi = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS s FROM yerlestirmeler WHERE durum IN ('Komisyon Onayladi','Ilan Edildi') AND isletme_id IS NOT NULL"))['s'];
$ilan_sayisi = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS s FROM yerlestirmeler WHERE durum = 'Ilan Edildi'"))['s'];
$bekleyen_rapor = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS s FROM haftalik_raporlar WHERE durum = 'Gonderildi'"))['s'];

ust_yaz('Ana Gösterge Paneli', 'panel');
?>

<?php if ($donem): ?>
<div class="info-box">
    <strong>Aktif Dönem:</strong> <?php echo e($donem['ad']); ?>
    &nbsp;|&nbsp; <strong>Eğitim Tarihleri:</strong> <?php echo e($donem['baslangic_tarihi']); ?> – <?php echo e($donem['bitis_tarihi']); ?>
    &nbsp;|&nbsp; <strong>Süre:</strong> <?php echo (int)$donem['toplam_hafta']; ?> hafta / <?php echo (int)$donem['toplam_saat']; ?> saat (30 AKTS)
    &nbsp;|&nbsp; <strong>Devamsızlık Sınırı (%20):</strong> <?php echo (int)($donem['toplam_saat'] * 0.20); ?> saat
</div>
<?php endif; ?>

<?php if ($rol === 'admin'): ?>
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Toplam İşletme</div>
        <div class="stat-value"><?php echo $isletme_sayisi; ?></div>
        <div class="stat-note"><?php echo $uygun_isletme; ?> tanesi uygunluk koşullarını karşılıyor</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Onaylı Kontenjan</div>
        <div class="stat-value"><?php echo $toplam_kontenjan; ?></div>
        <div class="stat-note">Yalnızca uygun işletmelerin kapasitesi</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Kayıtlı Öğrenci</div>
        <div class="stat-value"><?php echo $ogrenci_sayisi; ?></div>
        <div class="stat-note"><?php echo $yerlesme_sayisi; ?> onaylı/ilanlı yerleştirme</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">İlan Edilen / Bekleyen Rapor</div>
        <div class="stat-value"><?php echo $ilan_sayisi; ?> / <?php echo $bekleyen_rapor; ?></div>
        <div class="stat-note">İlan edilen atama / inceleme bekleyen </div>
    </div>
</div>
<?php elseif ($rol === 'ogrenci'):
    $ogr = mevcut_ogrenci_getir($conn);
    $ogr_id = (int)($ogr['id'] ?? 0);
    $tercih_sayisi = 0; $rapor_sayisi = 0; $devam_sayisi = 0;
    if ($ogr_id) {
        $q=mysqli_query($conn,"SELECT COUNT(*) s FROM tercihler WHERE ogrenci_id=$ogr_id"); if($q) $tercih_sayisi=(int)mysqli_fetch_assoc($q)['s'];
        $q=mysqli_query($conn,"SELECT COUNT(*) s FROM haftalik_raporlar WHERE ogrenci_id=$ogr_id"); if($q) $rapor_sayisi=(int)mysqli_fetch_assoc($q)['s'];
        $q=mysqli_query($conn,"SELECT COUNT(*) s FROM devam_kayitlari WHERE ogrenci_id=$ogr_id"); if($q) $devam_sayisi=(int)mysqli_fetch_assoc($q)['s'];
    }
?>
<div class="role-welcome"><span class="eyebrow">ÖĞRENCİ ALANI</span><h2>Mesleki uygulama süreciniz</h2><p>Başvurularınızı, işletme tercihlerinizi ve haftalık çalışmalarınızı buradan takip edebilirsiniz.</p><p><a class="btn btn-outline btn-sm" href="danisman_sec.php">Danışmanımı Görüntüle / Değiştir</a></p></div>
<div class="stats-grid role-stats"><div class="stat-card"><div class="stat-label">Kaydedilen tercih</div><div class="stat-value"><?php echo $tercih_sayisi; ?> / 3</div><div class="stat-note">İşletme tercihlerinizi yönetin</div></div><div class="stat-card"><div class="stat-label">Haftalık rapor</div><div class="stat-value"><?php echo $rapor_sayisi; ?></div><div class="stat-note">Gönderdiğiniz rapor sayısı</div></div><div class="stat-card"><div class="stat-label">Devam kaydı</div><div class="stat-value"><?php echo $devam_sayisi; ?></div><div class="stat-note">Kaydedilen devam günleri</div></div></div>
<?php elseif ($rol === 'isletme'):
    $iid=(int)($_SESSION['isletme_id'] ?? 0); $kontenjan=0; $gorusme=0; $yerlesmis=0;
    if($iid){$q=mysqli_query($conn,"SELECT kontenjan FROM isletmeler WHERE id=$iid"); if($q && ($x=mysqli_fetch_assoc($q)))$kontenjan=(int)$x['kontenjan']; $q=mysqli_query($conn,"SELECT COUNT(*) s FROM gorusmeler WHERE isletme_id=$iid");if($q)$gorusme=(int)mysqli_fetch_assoc($q)['s'];$q=mysqli_query($conn,"SELECT COUNT(*) s FROM yerlestirmeler WHERE isletme_id=$iid");if($q)$yerlesmis=(int)mysqli_fetch_assoc($q)['s'];}
?>
<div class="role-welcome"><span class="eyebrow">İŞLETME PORTALI</span><h2>İşletme süreçlerinizi yönetin</h2><p>Öğrenci ön görüşmelerini, kontenjanınızı ve size yapılan yerleştirmeleri takip edin.</p></div>
<div class="stats-grid role-stats"><div class="stat-card"><div class="stat-label">Kontenjan</div><div class="stat-value"><?php echo $kontenjan; ?></div><div class="stat-note">Tanımlı öğrenci kapasitesi</div></div><div class="stat-card"><div class="stat-label">Ön görüşme</div><div class="stat-value"><?php echo $gorusme; ?></div><div class="stat-note">Gelen öğrenci görüşmeleri</div></div><div class="stat-card"><div class="stat-label">Yerleştirme</div><div class="stat-value"><?php echo $yerlesmis; ?></div><div class="stat-note">İşletmenize yapılan atamalar</div></div></div>
<?php elseif ($rol === 'danisman'):
    $pid=(int)($_SESSION['program_id'] ?? 0); $ogr_s=0; $rapor_b=0;
    if($pid){$danisman_uid=(int)($_SESSION['kullanici_id']??0);$q=mysqli_query($conn,"SELECT COUNT(*) s FROM ogrenciler WHERE program_id=$pid AND danisman_id=$danisman_uid");if($q)$ogr_s=(int)mysqli_fetch_assoc($q)['s'];$q=mysqli_query($conn,"SELECT COUNT(*) s FROM haftalik_raporlar r JOIN ogrenciler o ON o.id=r.ogrenci_id WHERE o.danisman_id=$danisman_uid AND r.durum='Gonderildi'");if($q)$rapor_b=(int)mysqli_fetch_assoc($q)['s'];}
?>
<div class="role-welcome"><span class="eyebrow">AKADEMİK DANIŞMAN ALANI</span><h2>Öğrenci takibi ve akademik değerlendirme</h2><p>Sorumlu olduğunuz öğrencilerin devam durumlarını ve haftalık raporlarını izleyin.</p></div>
<div class="stats-grid role-stats"><div class="stat-card"><div class="stat-label">Program öğrencisi</div><div class="stat-value"><?php echo $ogr_s; ?></div><div class="stat-note">Programınıza kayıtlı öğrenci</div></div><div class="stat-card"><div class="stat-label">İnceleme bekleyen rapor</div><div class="stat-value"><?php echo $rapor_b; ?></div><div class="stat-note">Gönderilen haftalık raporlar</div></div></div>
<?php elseif ($rol === 'komisyon'):
    $bekleyen_y=(int)(mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) s FROM yerlestirmeler WHERE durum='Oneri'"))['s'] ?? 0);
    $ogrenci_sayisi=(int)(mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) s FROM ogrenciler"))['s'] ?? 0);
?>
<div class="role-welcome"><span class="eyebrow">KOMİSYON ALANI</span><h2>Başvuru ve yerleştirme değerlendirmeleri</h2><p>Öğrenci tercihlerini, işletme görüşmelerini ve yerleştirme önerilerini inceleyin.</p></div>
<div class="stats-grid role-stats"><div class="stat-card"><div class="stat-label">Değerlendirilecek öğrenci</div><div class="stat-value"><?php echo $ogrenci_sayisi; ?></div><div class="stat-note">Sistemde kayıtlı öğrenci</div></div><div class="stat-card"><div class="stat-label">Yerleştirme önerisi</div><div class="stat-value"><?php echo $bekleyen_y; ?></div><div class="stat-note">Komisyon kararı bekleyen</div></div></div>
<?php endif; ?>

<?php if ($rol === 'ogrenci'):
    $ogr = mevcut_ogrenci_getir($conn);
    $yerlesme = null;
    $tercih_adedi = 0;
    if ($ogr && $donem) {
        $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS s FROM tercihler WHERE ogrenci_id = ? AND donem_id = ?");
        mysqli_stmt_bind_param($stmt, 'ii', $ogr['id'], $donem['id']);
        mysqli_stmt_execute($stmt);
        $tercih_adedi = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['s'];

        $stmt2 = mysqli_prepare($conn, "SELECT y.*, i.unvan FROM yerlestirmeler y LEFT JOIN isletmeler i ON i.id = y.isletme_id WHERE y.ogrenci_id = ? AND y.donem_id = ? AND y.durum = 'Ilan Edildi' LIMIT 1");
        mysqli_stmt_bind_param($stmt2, 'ii', $ogr['id'], $donem['id']);
        mysqli_stmt_execute($stmt2);
        $yerlesme = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt2));
    }
?>
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Öğrenci Durum Özeti</h2>
        <span class="badge badge-burgundy"><?php echo e($ogr['program_adi'] ?? ''); ?></span>
    </div>
    <div class="two-col">
        <div>
            <p><strong>Öğrenci No:</strong> <?php echo e($ogr['ogrenci_no'] ?? '-'); ?></p>
            <p><strong>GNO:</strong> <?php echo e($ogr['gno'] ?? '-'); ?> / 4.00</p>
            <p><strong>Ön Koşul Durumu:</strong> <span class="badge <?php echo rozet_sinifi($ogr['on_kosul_durum'] ?? ''); ?>"><?php echo e($ogr['on_kosul_durum'] ?? '-'); ?></span></p>
        </div>
        <div>
            <p><strong>Kaydedilen Tercih Sayısı:</strong> <?php echo $tercih_adedi; ?> / 3</p>
            <p><strong>Yerleştirme Sonucu:</strong>
                <?php if ($yerlesme && $yerlesme['unvan']): ?>
                    <span class="badge badge-success"><?php echo e($yerlesme['unvan']); ?> (İlan Edildi)</span>
                <?php else: ?>
                    <span class="badge badge-warning">Henüz ilan edilmedi</span>
                <?php endif; ?>
            </p>
            <div class="btn-group">
                <a href="tercihler.php" class="btn btn-primary btn-sm">Tercihlerimi Yönet ()</a>
                <a href="form_yazdir.php?form=ek1&ogrenci_id=<?php echo (int)($ogr['id'] ?? 0); ?>" target="_blank" class="btn btn-outline btn-sm"> Yazdır</a>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Hızlı İşlemler</h2>
        <span class="muted">Rolünüze göre sık kullanılan modüller</span>
    </div>
    <div class="quick-links">
        <a href="isletmeler.php" class="quick-link">
            <strong>İşletme Havuzu ve Uygunluk</strong>
            <span>İşletme kartları, protokol tarihi, kontenjan ve İSG kontrolü</span>
        </a>
        <?php if (in_array($rol, ['admin','komisyon'], true)): ?>
        <a href="ogrenciler.php" class="quick-link">
            <strong>Öğrenci Yönetimi</strong>
            <span>Öğrenci listesi, GNO ve ön koşul uygunluk durumu</span>
        </a>
        <a href="eslestirme.php" class="quick-link">
            <strong>Yerleştirme İşlemleri</strong>
            <span>Öneri üret, komisyon onayı ver, listeyi ilan et</span>
        </a>
        <?php endif; ?>
        <?php if ($rol === 'ogrenci'): ?>
        <a href="tercihler.php" class="quick-link">
            <strong>Başvuru ve Tercihler</strong>
            <span>Uygun işletmeleri gör ve 3 sıralı tercih kaydet</span>
        </a>
        <?php endif; ?>
        <?php if ($rol === 'isletme'): ?>
        <a href="isletme_basvurulari.php" class="quick-link"><strong>Öğrenci Başvuruları</strong><span>İşletmenizi tercih eden öğrencileri inceleyin.</span></a>
        <?php endif; ?>
        <?php if (in_array($rol, ['admin','komisyon','isletme'], true)): ?>
        <a href="gorusmeler.php" class="quick-link">
            <strong>İşletme Ön Görüşmeleri</strong>
            <span>Görüşme sonucu: Kabul veya gerekçeli ret kaydı</span>
        </a>
        <?php endif; ?>
        <a href="devam.php" class="quick-link">
            <strong>Devam Takibi</strong>
            <span>Günlük/haftalık devam ve %20 (120 saat) sınır kontrolü</span>
        </a>
        <a href="raporlar.php" class="quick-link">
            <strong>Haftalık Raporlar</strong>
            <span>Faaliyet raporu gönderimi, inceleme ve onaylama</span>
        </a>
        <a href="notlar.php" class="quick-link">
            <strong>Başarı Notları (Başarı Değerlendirmesi)</strong>
            <span>%40 işyeri, %30 danışman, %20 dosya, %10 sunum</span>
        </a>
    </div>
</div>

<?php alt_yaz(); ?>
