<?php

require_once 'baglanti/veritabani.php';
require_once 'ortak/ust_alt.php';
giris_kontrol();

$rol = $_SESSION['rol'];
$donem = aktif_donem_getir($conn);


if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['islem'] ?? '') === 'gonder' && $rol === 'ogrenci' && $donem) {
    $ogr = mevcut_ogrenci_getir($conn);
    $hafta_no = max(1, min(16, (int)($_POST['hafta_no'] ?? 1)));
    $tarih_araligi = trim($_POST['tarih_araligi'] ?? '');
    $yapilan_isler = trim($_POST['yapilan_isler'] ?? '');
    $kazanilan = trim($_POST['kazanilan_beceriler'] ?? '');
    $sorunlar = trim($_POST['sorunlar'] ?? '');

    if ($ogr && $yapilan_isler !== '' && $tarih_araligi !== '') {
        $stmt = mysqli_prepare($conn, "
            INSERT INTO haftalik_raporlar (ogrenci_id, donem_id, hafta_no, tarih_araligi, yapilan_isler, kazanilan_beceriler, sorunlar)
            VALUES (?,?,?,?,?,?,?)
        ");
        mysqli_stmt_bind_param($stmt, 'iiissss', $ogr['id'], $donem['id'], $hafta_no, $tarih_araligi, $yapilan_isler, $kazanilan, $sorunlar);
        mysqli_stmt_execute($stmt);
        log_ekle($conn, 'Haftalık Rapor Gönderildi', $ogr['ogrenci_no'] . " - $hafta_no. Hafta");
        mesaj_koy('basari', 'Haftalık faaliyet raporunuz gönderildi.');
    } else {
        mesaj_koy('hata', 'Tarih aralığı ve yapılan işler alanları zorunludur.');
    }
    header('Location: raporlar.php');
    exit;
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['islem'] ?? '') === 'incele' && in_array($rol, ['admin','komisyon','isletme'], true)) {
    $id = (int)($_POST['rapor_id'] ?? 0);
    $durum = $_POST['durum'] ?? 'Onaylandi';
    $yorum = trim($_POST['danisman_yorumu'] ?? '');
    $stmt = mysqli_prepare($conn, "UPDATE haftalik_raporlar SET durum = ?, danisman_yorumu = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'ssi', $durum, $yorum, $id);
    mysqli_stmt_execute($stmt);
    log_ekle($conn, 'Haftalık Rapor İncelendi', "Rapor #$id -> $durum");
    mesaj_koy('basari', 'Rapor inceleme sonucu kaydedildi.');
    header('Location: raporlar.php');
    exit;
}

$sql = "
    SELECT r.*, o.ogrenci_no, o.ad_soyad
    FROM haftalik_raporlar r
    JOIN ogrenciler o ON o.id = r.ogrenci_id
";
if ($rol === 'ogrenci') {
    $ogr = mevcut_ogrenci_getir($conn);
    $sql .= " WHERE r.ogrenci_id = " . (int)($ogr['id'] ?? 0);
} elseif ($rol === 'danisman') {
    $did=(int)($_SESSION['kullanici_id']??0); $sql .= " WHERE o.danisman_id = $did";
} elseif ($rol === 'komisyon') {
    $pid=(int)($_SESSION['program_id']??0); $sql .= " WHERE o.program_id = $pid";
} elseif ($rol === 'isletme') {
    $iid=(int)($_SESSION['isletme_id']??0); $sql .= " JOIN yerlestirmeler y ON y.ogrenci_id=o.id WHERE y.isletme_id=$iid";
}
$sql .= " ORDER BY r.id DESC";
$raporlar = mysqli_query($conn, $sql);

ust_yaz('Haftalık Faaliyet Raporları ()', 'raporlar');
?>

<?php if ($rol === 'ogrenci'): ?>
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Yeni Haftalık Rapor Oluştur</h2>
        <span class="muted"> formatında danışman ve işletme onayına gider</span>
    </div>
    <form method="POST" action="raporlar.php">
        <input type="hidden" name="islem" value="gonder">
        <div class="two-col">
            <div class="form-group">
                <label>Hafta No (1-16) *</label>
                <input type="number" name="hafta_no" min="1" max="16" value="1" required>
            </div>
            <div class="form-group">
                <label>Tarih Aralığı *</label>
                <input type="text" name="tarih_araligi" placeholder="Örn: 15.02.2027 - 19.02.2027" required>
            </div>
        </div>
        <div class="form-group">
            <label>Bu Hafta Yürütülen Faaliyetler / Yapılan İşler *</label>
            <textarea name="yapilan_isler" required placeholder="Hafta boyunca yaptığınız çalışmaları özetleyin..."></textarea>
        </div>
        <div class="two-col">
            <div class="form-group">
                <label>Edinilen Bilgi ve Beceriler</label>
                <textarea name="kazanilan_beceriler" placeholder="Öğrendiğiniz teknik bilgiler ve araçlar..."></textarea>
            </div>
            <div class="form-group">
                <label>Karşılaşılan Sorunlar ve Çözüm Önerileri</label>
                <textarea name="sorunlar" placeholder="Varsa yaşadığınız sorunlar..."></textarea>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Raporu Gönder</button>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Gönderilen Raporlar</h2>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Hafta</th>
                    <th>Öğrenci</th>
                    <th>Yapılan İşler &amp; Kazanımlar</th>
                    <th>Durum</th>
                    <th>Yorum / İşlem</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($raporlar) === 0): ?>
                    <tr><td colspan="5" class="muted">Henüz haftalık faaliyet raporu gönderilmedi.</td></tr>
                <?php endif; ?>
                <?php while ($r = mysqli_fetch_assoc($raporlar)): ?>
                <tr>
                    <td>
                        <strong><?php echo (int)$r['hafta_no']; ?>. Hafta</strong>
                        <div class="muted"><?php echo e($r['tarih_araligi']); ?></div>
                    </td>
                    <td>
                        <?php echo e($r['ad_soyad']); ?>
                        <div class="muted"><?php echo e($r['ogrenci_no']); ?></div>
                    </td>
                    <td style="min-width:260px;">
                        <div><?php echo nl2br(e($r['yapilan_isler'])); ?></div>
                        <?php if ($r['kazanilan_beceriler']): ?>
                            <div class="muted" style="margin-top:4px;"><strong>Kazanım:</strong> <?php echo e($r['kazanilan_beceriler']); ?></div>
                        <?php endif; ?>
                        <?php if ($r['danisman_yorumu']): ?>
                            <div class="muted" style="margin-top:4px; color: var(--bordo-koyu);"><strong>Yorum:</strong> <?php echo e($r['danisman_yorumu']); ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge <?php echo rozet_sinifi($r['durum']); ?>"><?php echo e($r['durum']); ?></span>
                        <div style="margin-top:6px;">
                            <a href="form_yazdir.php?form=ek9&rapor_id=<?php echo (int)$r['id']; ?>" target="_blank" class="btn btn-outline btn-sm"> Yazdır</a>
                        </div>
                    </td>
                    <td>
                        <?php if (in_array($rol, ['admin','komisyon','isletme'], true)): ?>
                        <form method="POST" action="raporlar.php" style="display:grid; gap:5px; min-width:190px;">
                            <input type="hidden" name="islem" value="incele">
                            <input type="hidden" name="rapor_id" value="<?php echo (int)$r['id']; ?>">
                            <select name="durum" style="padding:5px 8px; font-size:12px;">
                                <option value="Onaylandi" <?php echo $r['durum'] === 'Onaylandi' ? 'selected' : ''; ?>>Onayla</option>
                                <option value="Duzeltme Istendi" <?php echo $r['durum'] === 'Duzeltme Istendi' ? 'selected' : ''; ?>>Düzeltme İste</option>
                            </select>
                            <input type="text" name="danisman_yorumu" value="<?php echo e($r['danisman_yorumu']); ?>" placeholder="Görüş / yorum" style="padding:5px 8px; font-size:12px;">
                            <button type="submit" class="btn btn-dark btn-sm">Kaydet</button>
                        </form>
                        <?php else: ?>
                            <span class="muted">İnceleme sonucu yukarıda</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php alt_yaz(); ?>
