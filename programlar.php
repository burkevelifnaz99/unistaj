<?php

require_once 'baglanti/veritabani.php';
require_once 'ortak/ust_alt.php';
giris_kontrol();

$program_kisit = in_array($_SESSION['rol'] ?? '', ['danisman','komisyon'], true) ? ' WHERE p.id = ' . (int)($_SESSION['program_id'] ?? 0) : '';
$sorgu = mysqli_query($conn, "
    SELECT p.*,
        (SELECT COUNT(*) FROM isletmeler i WHERE i.program_id = p.id AND i.aktif = 1 AND i.ek5_durum = 'Uygun' AND i.ek5_isg_uygun = 1) AS uygun_isletme,
        (SELECT COALESCE(SUM(i.kontenjan),0) FROM isletmeler i WHERE i.program_id = p.id AND i.aktif = 1 AND i.ek5_durum = 'Uygun' AND i.ek5_isg_uygun = 1) AS toplam_kontenjan,
        (SELECT COUNT(*) FROM ogrenciler o WHERE o.program_id = p.id) AS ogrenci_sayisi
    FROM programlar p" . $program_kisit . "
    ORDER BY p.bolum_adi, p.program_adi
");

ust_yaz('Önlisans Programları (Tablo 1)', 'programlar');
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Elazığ OSB MYO 3+1 Kapsamındaki Programlar</h2>
        <input type="text" class="search-input" data-table-search="programTablo" placeholder="Program veya bölüm ara...">
    </div>

    <div class="table-wrap">
        <table id="programTablo">
            <thead>
                <tr>
                    <th>Kod</th>
                    <th>Önlisans Bölümü</th>
                    <th>Önlisans Programı</th>
                    <th>Uygun İşletme</th>
                    <th>Onaylı Kontenjan</th>
                    <th>Kayıtlı Öğrenci</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($p = mysqli_fetch_assoc($sorgu)): ?>
                <tr>
                    <td><span class="badge badge-dark"><?php echo e($p['kod']); ?></span></td>
                    <td><?php echo e($p['bolum_adi']); ?></td>
                    <td><strong><?php echo e($p['program_adi']); ?></strong></td>
                    <td><?php echo (int)$p['uygun_isletme']; ?></td>
                    <td><span class="badge badge-burgundy"><?php echo (int)$p['toplam_kontenjan']; ?></span></td>
                    <td><?php echo (int)$p['ogrenci_sayisi']; ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php alt_yaz(); ?>
