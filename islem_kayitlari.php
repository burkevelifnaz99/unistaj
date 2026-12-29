<?php

require_once 'baglanti/veritabani.php';
require_once 'ortak/ust_alt.php';
yetki_kontrol(['admin']);

$kayitlar = mysqli_query($conn, "SELECT * FROM islem_kayitlari ORDER BY id DESC LIMIT 200");

ust_yaz('İşlem Kayıtları (Audit Log)', 'kayitlar');
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Son 200 Sistem İşlemi</h2>
        <input type="text" class="search-input" data-table-search="logTablo" placeholder="Kullanıcı veya işlem ara...">
    </div>
    <div class="table-wrap">
        <table id="logTablo">
            <thead>
                <tr>
                    <th>Tarih / Saat</th>
                    <th>Kullanıcı</th>
                    <th>Rol</th>
                    <th>İşlem</th>
                    <th>Detay</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($k = mysqli_fetch_assoc($kayitlar)): ?>
                <tr>
                    <td><?php echo e($k['tarih']); ?></td>
                    <td><strong><?php echo e($k['kullanici_adi']); ?></strong></td>
                    <td><span class="badge badge-dark"><?php echo e(rol_adi($k['rol'])); ?></span></td>
                    <td><strong><?php echo e($k['islem']); ?></strong></td>
                    <td><?php echo e($k['detay']); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php alt_yaz(); ?>
