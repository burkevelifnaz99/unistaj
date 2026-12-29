<?php

require_once 'baglanti/veritabani.php';
require_once 'ortak/ust_alt.php';
giris_kontrol();

$rol = $_SESSION['rol'];
$donem = aktif_donem_getir($conn);
$yonetici_mi = in_array($rol, ['admin', 'komisyon'], true);

// İşletmeyi yalnızca yönetici pasife alabilir; başvuru ve yerleştirme geçmişi silinmez.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['islem'] ?? '') === 'pasife_al' && $rol === 'admin') {
    $id = (int)($_POST['isletme_id'] ?? 0);
    $stmt = mysqli_prepare($conn, "UPDATE isletmeler SET aktif=0 WHERE id=?");
    mysqli_stmt_bind_param($stmt, 'i', $id); mysqli_stmt_execute($stmt);
    $us = mysqli_prepare($conn, "UPDATE kullanicilar SET aktif=0 WHERE isletme_id=? AND rol='isletme'"); mysqli_stmt_bind_param($us, 'i', $id); mysqli_stmt_execute($us);
    log_ekle($conn, 'İşletme Pasife Alındı', "İşletme ID #$id");
    mesaj_koy('basari', 'İşletme pasife alındı. İlişkili geçmiş kayıtları korundu.');
    header('Location: isletmeler.php'); exit;
}

// Yeni işletme ekleme (admin/komisyon)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['islem'] ?? '') === 'ekle' && $yonetici_mi) {
    $unvan = trim($_POST['unvan'] ?? '');
    $vergi_no = trim($_POST['vergi_no'] ?? '');
    $sektor = trim($_POST['sektor'] ?? '');
    $ilce = trim($_POST['ilce'] ?? 'Elazığ Merkez');
    $yetkili_adi = trim($_POST['yetkili_adi'] ?? '');
    $telefon = trim($_POST['telefon'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $program_id = (int)($_POST['program_id'] ?? 0);
    $kontenjan = max(0, (int)($_POST['kontenjan'] ?? 0));
    $ulasim_dakika = max(1, (int)($_POST['ulasim_dakika'] ?? 30));
    $egitici_adi = trim($_POST['egitici_adi'] ?? '');
    $egitici_belge = trim($_POST['egitici_belge'] ?? '');
    $egitici_sayisi = max(1, (int)($_POST['egitici_sayisi'] ?? 1));
    $protokol_no = trim($_POST['protokol_no'] ?? '');
    $protokol_baslangic = $_POST['protokol_baslangic'] ?: null;
    $protokol_bitis = $_POST['protokol_bitis'] ?: null;
    $servis_var = $_POST['servis_var'] ?? 'Bilinmiyor';
    $yemek_var = $_POST['yemek_var'] ?? 'Bilinmiyor';
    $gorusme_gerekli = isset($_POST['gorusme_gerekli']) ? 1 : 0;

    if ($unvan === '' || $sektor === '' || $yetkili_adi === '' || $program_id <= 0) {
        mesaj_koy('hata', 'Lütfen zorunlu alanları (Unvan, Sektör, Yetkili, Program) doldurun.');
    } else {
        // Mükerrer vergi no uyarısı (FR-02)
        if ($vergi_no !== '') {
            $k = mysqli_prepare($conn, "SELECT COUNT(*) AS s FROM isletmeler WHERE vergi_no = ?");
            mysqli_stmt_bind_param($k, 's', $vergi_no);
            mysqli_stmt_execute($k);
            if ((int)mysqli_fetch_assoc(mysqli_stmt_get_result($k))['s'] > 0) {
                mesaj_koy('uyari', 'Uyarı: Bu vergi numarasıyla kayıtlı başka bir işletme zaten var (yine de şube/yeni kayıt olarak eklendi).');
            }
        }

        // 9 kuralı: eğitici personel başına en çok 5 öğrenci uyarısı
        if ($kontenjan > $egitici_sayisi * 5) {
            mesaj_koy('uyari', 'Uyarı (9): Eğitici personel başına en fazla 5 öğrenci düşmelidir.');
        }

        $stmt = mysqli_prepare($conn, "
            INSERT INTO isletmeler (
                unvan, vergi_no, sektor, ilce, yetkili_adi, telefon, email,
                program_id, kontenjan, ulasim_dakika, egitici_adi, egitici_belge, egitici_sayisi,
                protokol_no, protokol_baslangic, protokol_bitis, servis_var, yemek_var, gorusme_gerekli
            ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
        ");
        mysqli_stmt_bind_param(
            $stmt, 'sssssssiiississsssi',
            $unvan, $vergi_no, $sektor, $ilce, $yetkili_adi, $telefon, $email,
            $program_id, $kontenjan, $ulasim_dakika, $egitici_adi, $egitici_belge, $egitici_sayisi,
            $protokol_no, $protokol_baslangic, $protokol_bitis, $servis_var, $yemek_var, $gorusme_gerekli
        );
        mysqli_stmt_execute($stmt);
        log_ekle($conn, 'İşletme Eklendi', $unvan . ' (Kontenjan: ' . $kontenjan . ')');
        if (!isset($_SESSION['flash_mesaj'])) {
            mesaj_koy('basari', 'İşletme başarıyla kaydedildi. Şimdi işletme uygunluk değerlendirmesini yapabilirsiniz.');
        }
    }
    header('Location: isletmeler.php');
    exit;
}

// İşletme Uygunluğu Güncelleme (admin/komisyon)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['islem'] ?? '') === 'ek5_kaydet' && $yonetici_mi) {
    $id = (int)($_POST['isletme_id'] ?? 0);
    $alan = isset($_POST['ek5_alan_uygun']) ? 1 : 0;
    $altyapi = isset($_POST['ek5_altyapi_uygun']) ? 1 : 0;
    $egitici = isset($_POST['ek5_egitici_uygun']) ? 1 : 0;
    $isg = isset($_POST['ek5_isg_uygun']) ? 1 : 0;
    $fiziksel = isset($_POST['ek5_fiziksel_uygun']) ? 1 : 0;
    $inceleme = isset($_POST['ek5_yerinde_inceleme']) ? 1 : 0;
    $durum = $_POST['ek5_durum'] ?? 'Bekliyor';
    $aciklama = trim($_POST['ek5_aciklama'] ?? '');

    // BR-01 Kritik Kural: İSG uygun değilse kesinlikle "Uygun" yapılamaz!
    if ($durum === 'Uygun' && ($isg === 0 || $alan === 0 || $altyapi === 0 || $egitici === 0 || $fiziksel === 0)) {
        $durum = 'Uygun Degil';
        mesaj_koy('hata', 'Uygunluk Kontrolü (BR-01): Zorunlu kriterlerden biri (özellikle İSG) işaretlenmeden işletme "Uygun" yapılamaz! Durum "Uygun Degil" olarak kaydedildi.');
    }

    $stmt = mysqli_prepare($conn, "
        UPDATE isletmeler
        SET ek5_alan_uygun=?, ek5_altyapi_uygun=?, ek5_egitici_uygun=?, ek5_isg_uygun=?,
            ek5_fiziksel_uygun=?, ek5_yerinde_inceleme=?, ek5_durum=?, ek5_aciklama=?
        WHERE id=?
    ");
    mysqli_stmt_bind_param($stmt, 'iiiiiissi', $alan, $altyapi, $egitici, $isg, $fiziksel, $inceleme, $durum, $aciklama, $id);
    mysqli_stmt_execute($stmt);
    log_ekle($conn, 'İşletme Uygunluğu Güncellendi', "İşletme ID #$id -> $durum (İSG: $isg)");
    if (!isset($_SESSION['flash_mesaj'])) {
        mesaj_koy('basari', 'işletme uygunluk değerlendirmesi kaydedildi.');
    }
    header('Location: isletmeler.php');
    exit;
}

// Program listesi
$programlar = [];
$p_res = mysqli_query($conn, "SELECT * FROM programlar ORDER BY program_adi");
while ($row = mysqli_fetch_assoc($p_res)) {
    $programlar[] = $row;
}

// İşletmeleri role göre listele
$sql = "SELECT i.*, p.program_adi FROM isletmeler i JOIN programlar p ON p.id = i.program_id WHERE i.aktif = 1";
if ($rol === 'isletme' && $_SESSION['isletme_id']) {
    $sql .= " AND i.id = " . (int)$_SESSION['isletme_id'];
} elseif (in_array($rol, ['ogrenci','danisman','komisyon'], true) && !empty($_SESSION['program_id'])) {
    $sql .= " AND i.program_id = " . (int)$_SESSION['program_id'];
    if ($rol === 'ogrenci') $sql .= " AND i.ek5_durum = 'Uygun' AND i.ek5_isg_uygun = 1 AND i.kontenjan > 0";
}
$sql .= " ORDER BY i.id DESC";
$isletmeler = mysqli_query($conn, $sql);

// İşletme Uygunluğu düzenleme için seçili işletme
$ek5_isletme = null;
if ($yonetici_mi && isset($_GET['ek5'])) {
    $ek5_id = (int)$_GET['ek5'];
    $stmt = mysqli_prepare($conn, "SELECT i.*, p.program_adi FROM isletmeler i JOIN programlar p ON p.id = i.program_id WHERE i.id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $ek5_id);
    mysqli_stmt_execute($stmt);
    $ek5_isletme = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}

ust_yaz('İşletme Havuzu ve Uygunluk Uygunluk', 'isletmeler');
?>

<?php if ($ek5_isletme): ?>
<div class="card">
    <div class="card-header">
        <h2 class="card-title">İşletme Uygunluk Değerlendirmesi — <?php echo e($ek5_isletme['unvan']); ?></h2>
        <a href="isletmeler.php" class="btn btn-outline btn-sm">Kapat</a>
    </div>
    <div class="alert alert-info">
        <strong>Kural (BR-01):</strong> İSG, alan uyumu, teknik altyapı, eğitici personel ve fiziksel koşullardan herhangi biri eksikse işletme puanla telafi edilemez ve <strong>Uygun</strong> olarak işaretlenemez.
    </div>
    <form method="POST" action="isletmeler.php">
        <input type="hidden" name="islem" value="ek5_kaydet">
        <input type="hidden" name="isletme_id" value="<?php echo (int)$ek5_isletme['id']; ?>">

        <div class="checkbox-grid">
            <label class="check-item"><input type="checkbox" name="ek5_alan_uygun" <?php echo $ek5_isletme['ek5_alan_uygun'] ? 'checked' : ''; ?>> Faaliyet alanı programa uygun</label>
            <label class="check-item"><input type="checkbox" name="ek5_altyapi_uygun" <?php echo $ek5_isletme['ek5_altyapi_uygun'] ? 'checked' : ''; ?>> Teknik altyapı / ekipman var</label>
            <label class="check-item"><input type="checkbox" name="ek5_egitici_uygun" <?php echo $ek5_isletme['ek5_egitici_uygun'] ? 'checked' : ''; ?>> Yeterli eğitici personel var</label>
            <label class="check-item"><input type="checkbox" name="ek5_isg_uygun" <?php echo $ek5_isletme['ek5_isg_uygun'] ? 'checked' : ''; ?>> İSG mevzuatına uygun</label>
            <label class="check-item"><input type="checkbox" name="ek5_fiziksel_uygun" <?php echo $ek5_isletme['ek5_fiziksel_uygun'] ? 'checked' : ''; ?>> Fiziksel koşullar uygun</label>
            <label class="check-item"><input type="checkbox" name="ek5_yerinde_inceleme" <?php echo $ek5_isletme['ek5_yerinde_inceleme'] ? 'checked' : ''; ?>> Yerinde inceleme yapıldı</label>
        </div>

        <div class="two-col">
            <div class="form-group">
                <label>Uygunluk Durumu</label>
                <select name="ek5_durum">
                    <?php foreach (['Bekliyor','Uygun','Sartli','Uygun Degil'] as $d): ?>
                        <option value="<?php echo e($d); ?>" <?php echo $ek5_isletme['ek5_durum'] === $d ? 'selected' : ''; ?>><?php echo e($d); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Açıklama / Gerekçe</label>
                <input type="text" name="ek5_aciklama" value="<?php echo e($ek5_isletme['ek5_aciklama']); ?>" placeholder="Değerlendirme notu">
            </div>
        </div>

        <div class="btn-group">
            <button type="submit" class="btn btn-primary">Uygunluk Durumunu Kaydet</button>
            <a href="form_yazdir.php?form=ek5&isletme_id=<?php echo (int)$ek5_isletme['id']; ?>" target="_blank" class="btn btn-outline">Değerlendirme Formunu Yazdır</a>
        </div>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Kayıtlı İşletmeler</h2>
        <input type="text" class="search-input" data-table-search="isletmeTablo" placeholder="İşletme, program veya ilçe ara...">
    </div>
    <div class="table-wrap">
        <table id="isletmeTablo">
            <thead>
                <tr>
                    <th>İşletme Unvanı</th>
                    <th>Program</th>
                    <th>Konum / Ulaşım</th>
                    <th>Kontenjan</th>
                    <th>Protokol Bitiş</th>
                    <th>Uygunluk / İş Güvenliği</th>
                    <th>Görüşme</th>
                    <th>İşlem</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($isletmeler) === 0): ?>
                    <tr><td colspan="8" class="muted">Gösterilecek işletme bulunamadı.</td></tr>
                <?php endif; ?>
                <?php while ($i = mysqli_fetch_assoc($isletmeler)):
                    $protokol_ok = $donem ? protokol_gecerli_mi($i['protokol_bitis'], $donem['bitis_tarihi']) : true;
                ?>
                <tr>
                    <td>
                        <strong><?php echo e($i['unvan']); ?></strong>
                        <div class="muted"><?php echo e($i['sektor']); ?> • Yetkili: <?php echo e($i['yetkili_adi']); ?></div>
                    </td>
                    <td><?php echo e($i['program_adi']); ?></td>
                    <td>
                        <?php echo e($i['ilce']); ?>
                        <div class="muted"><?php echo (int)$i['ulasim_dakika']; ?> dk (Puan: <?php echo ulasim_puani_hesapla((int)$i['ulasim_dakika']); ?>)</div>
                    </td>
                    <td><strong><?php echo (int)$i['kontenjan']; ?></strong> <span class="muted">/ <?php echo (int)$i['egitici_sayisi']; ?> eğitici</span></td>
                    <td>
                        <?php echo e($i['protokol_bitis'] ?: '-'); ?>
                        <?php if (!$protokol_ok): ?>
                            <div><span class="badge badge-danger">Süre Yetersiz</span></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge <?php echo rozet_sinifi($i['ek5_durum']); ?>"><?php echo e($i['ek5_durum']); ?></span>
                        <div><?php echo $i['ek5_isg_uygun'] ? '<span class="muted">İSG: Uygun</span>' : '<span class="badge badge-danger">İSG: Eksik</span>'; ?></div>
                    </td>
                    <td><?php echo $i['gorusme_gerekli'] ? '<span class="badge badge-warning">Gerekli</span>' : '<span class="muted">Yok</span>'; ?></td>
                    <td>
                        <div class="btn-group">
                            <?php if ($yonetici_mi): ?>
                                <a href="isletmeler.php?ek5=<?php echo (int)$i['id']; ?>" class="btn btn-dark btn-sm">İşletme Uygunluğu</a>
                            <?php endif; ?>
                            <a href="form_yazdir.php?form=ek5&isletme_id=<?php echo (int)$i['id']; ?>" target="_blank" class="btn btn-outline btn-sm">Yazdır</a>
                            <?php if ($rol === 'admin'): ?><form method="POST" onsubmit="return confirm('Bu işletmeyi pasife almak istiyor musunuz? İlişkili geçmiş kayıtları korunacaktır.');"><input type="hidden" name="islem" value="pasife_al"><input type="hidden" name="isletme_id" value="<?php echo (int)$i['id']; ?>"><button type="submit" class="btn btn-outline btn-sm">Pasife Al</button></form><?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($yonetici_mi): ?>
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Yeni İşletme Ekle (UI-04)</h2>
        <span class="muted">Ekleme sonrası İşletme Uygunluğu onayı verilir</span>
    </div>
    <form method="POST" action="isletmeler.php">
        <input type="hidden" name="islem" value="ekle">
        <div class="three-col">
            <div class="form-group">
                <label>Ticaret Unvanı *</label>
                <input type="text" name="unvan" required>
            </div>
            <div class="form-group">
                <label>Vergi No</label>
                <input type="text" name="vergi_no">
            </div>
            <div class="form-group">
                <label>Faaliyet Alanı (Sektör) *</label>
                <input type="text" name="sektor" required>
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
                <label>Yetkili Adı *</label>
                <input type="text" name="yetkili_adi" required>
            </div>
            <div class="form-group">
                <label>İlçe</label>
                <input type="text" name="ilce" value="Elazığ OSB">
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
                <label>Kontenjan</label>
                <input type="number" name="kontenjan" min="0" value="2">
            </div>
            <div class="form-group">
                <label>Tahmini Ulaşım (Dakika)</label>
                <input type="number" name="ulasim_dakika" min="1" value="30">
            </div>
            <div class="form-group">
                <label>Eğitici Personel Adı</label>
                <input type="text" name="egitici_adi">
            </div>
            <div class="form-group">
                <label>Eğitici Nitelik / Belge (9)</label>
                <input type="text" name="egitici_belge" placeholder="Lisans / Önlisans / Ustalık">
            </div>
            <div class="form-group">
                <label>Eğitici Personel Sayısı</label>
                <input type="number" name="egitici_sayisi" min="1" value="1">
            </div>
            <div class="form-group">
                <label>Protokol No</label>
                <input type="text" name="protokol_no" placeholder="PRT-2026-006">
            </div>
            <div class="form-group">
                <label>Protokol Başlangıç</label>
                <input type="date" name="protokol_baslangic">
            </div>
            <div class="form-group">
                <label>Protokol Bitiş</label>
                <input type="date" name="protokol_bitis">
            </div>
            <div class="form-group">
                <label>Servis İmkanı</label>
                <select name="servis_var">
                    <option value="Evet">Evet</option>
                    <option value="Hayir">Hayır</option>
                    <option value="Bilinmiyor">Bilinmiyor</option>
                </select>
            </div>
            <div class="form-group">
                <label>Yemek İmkanı</label>
                <select name="yemek_var">
                    <option value="Evet">Evet</option>
                    <option value="Hayir">Hayır</option>
                    <option value="Bilinmiyor">Bilinmiyor</option>
                </select>
            </div>
        </div>
        <label class="check-item" style="max-width: 340px; margin-bottom: 14px;">
            <input type="checkbox" name="gorusme_gerekli"> Bu işletme yerleştirme öncesi ön görüşme istiyor
        </label>
        <button type="submit" class="btn btn-primary">İşletmeyi Kaydet</button>
    </form>
</div>
<?php endif; ?>

<?php alt_yaz(); ?>
