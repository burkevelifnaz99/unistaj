<?php
require_once 'baglanti/veritabani.php';
require_once 'ortak/ust_alt.php';
yetki_kontrol(['admin']);
$mesaj=''; $hata='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $id=(int)($_POST['kullanici_id']??0); $islem=$_POST['islem']??''; $ret_gerekcesi=trim($_POST['ret_gerekcesi']??'');
    if ($id>0 && in_array($islem,['onayla','reddet'],true)) {
        mysqli_begin_transaction($conn);
        try {
            $q=mysqli_prepare($conn,"SELECT id,rol,isletme_id,aktif FROM kullanicilar WHERE id=? AND rol IN ('isletme','danisman','komisyon') FOR UPDATE");
            mysqli_stmt_bind_param($q,'i',$id); mysqli_stmt_execute($q); $u=mysqli_fetch_assoc(mysqli_stmt_get_result($q));
            if (!$u) throw new Exception('Başvuru bulunamadı veya daha önce işlenmiş.');
            if ($islem==='onayla') {
                if ($u['rol']==='isletme') {
                    if (!(int)$u['isletme_id']) throw new Exception('İşletme hesabına bağlı işletme kaydı bulunamadı.');
                    $b=mysqli_prepare($conn,"UPDATE isletmeler SET aktif=1 WHERE id=?"); mysqli_stmt_bind_param($b,'i',$u['isletme_id']); mysqli_stmt_execute($b);
                    if (mysqli_stmt_affected_rows($b)<0) throw new Exception('İşletme etkinleştirilemedi.');
                }
                $a=mysqli_prepare($conn,"UPDATE kullanicilar SET aktif=1 WHERE id=?"); mysqli_stmt_bind_param($a,'i',$id); mysqli_stmt_execute($a);
                $mesaj=$u['rol']==='isletme'?'İşletme başvurusu onaylandı. İşletme havuzunda görünür ve yetkilisi giriş yapabilir.':'Hesap onaylandı ve etkinleştirildi.';
            } else {
                $business_id=(int)($u['isletme_id']??0);
                $d=mysqli_prepare($conn,"UPDATE kullanicilar SET aktif=0, ret_gerekcesi=? WHERE id=?"); mysqli_stmt_bind_param($d,'si',$ret_gerekcesi,$id); mysqli_stmt_execute($d);
                $mesaj='Başvuru reddedildi. Ret gerekçesi kaydedildi.';
            }
            mysqli_commit($conn);
        } catch(Throwable $ex) { mysqli_rollback($conn); $hata=$ex->getMessage(); }
    }
}
$bekleyen=mysqli_query($conn,"SELECT k.id,k.ad_soyad,k.email,k.rol,k.olusturma_tarihi,i.unvan,i.sektor,i.vergi_no,i.ilce,i.telefon AS isletme_telefon,i.kontenjan,i.ulasim_dakika,i.egitici_adi,i.egitici_belge,i.egitici_sayisi,i.protokol_no,i.protokol_baslangic,i.protokol_bitis,i.servis_var,i.yemek_var,i.gorusme_gerekli,p.program_adi AS isletme_programi, pk.program_adi AS kullanici_programi FROM kullanicilar k LEFT JOIN isletmeler i ON i.id=k.isletme_id LEFT JOIN programlar p ON p.id=i.program_id LEFT JOIN programlar pk ON pk.id=k.program_id WHERE k.rol IN ('isletme','danisman','komisyon') AND (k.aktif=0 OR (k.rol='isletme' AND i.aktif=0)) ORDER BY k.olusturma_tarihi ASC");
ust_yaz('Hesap Onayları','onaylar');
?>
<main class="main-content"><div class="page-header"><div><h1>Hesap ve İşletme Onayları</h1><p>Yeni işletme, danışman ve komisyon başvurularını inceleyin. Onaylanan işletmeler işletme havuzuna eklenir.</p></div></div>
<?php if($mesaj): ?><div class="alert alert-success"><?php echo e($mesaj); ?></div><?php endif; ?>
<?php if($hata): ?><div class="alert alert-danger"><?php echo e($hata); ?></div><?php endif; ?>
<section class="content-card"><div class="section-heading"><h2>Onay bekleyen başvurular</h2></div>
<?php if(!$bekleyen || mysqli_num_rows($bekleyen)===0): ?><p class="muted">Bekleyen başvuru bulunmuyor.</p><?php else: ?><div class="table-wrap"><table><thead><tr><th>Başvuru</th><th>Tür</th><th>İletişim / Bilgi</th><th>Başvuru Tarihi</th><th>İşlem</th></tr></thead><tbody>
<?php while($u=mysqli_fetch_assoc($bekleyen)): ?><tr><td><strong><?php echo e($u['rol']==='isletme'?($u['unvan']?:$u['ad_soyad']):$u['ad_soyad']); ?></strong><?php if($u['rol']==='isletme'): ?><div class="muted">Yetkili: <?php echo e($u['ad_soyad']); ?></div><?php endif; ?></td><td><?php echo e(rol_adi($u['rol'])); ?></td><td><?php echo e($u['email']); ?><?php if($u['rol']==='isletme'): ?><div class="muted"><?php echo e($u['sektor']); ?> · <?php echo e($u['isletme_programi']); ?> · Vergi No: <?php echo e($u['vergi_no']); ?></div><div class="muted">İlçe: <?php echo e($u['ilce']); ?> · Kontenjan: <?php echo (int)$u['kontenjan']; ?> · Ulaşım: <?php echo (int)$u['ulasim_dakika']; ?> dk</div><div class="muted">Eğitici: <?php echo e($u['egitici_adi']); ?> · <?php echo e($u['egitici_belge']); ?> · Personel: <?php echo (int)$u['egitici_sayisi']; ?></div><div class="muted">Protokol: <?php echo e($u['protokol_no']); ?> · <?php echo e($u['protokol_baslangic']); ?> – <?php echo e($u['protokol_bitis']); ?> · Servis: <?php echo e($u['servis_var']); ?> · Yemek: <?php echo e($u['yemek_var']); ?> · Ön görüşme: <?php echo (int)$u['gorusme_gerekli']?'Gerekli':'Gerekli değil'; ?></div><?php elseif(in_array($u['rol'],['danisman','komisyon'],true)): ?><div class="muted">Bölüm / Program: <?php echo e($u['kullanici_programi']); ?></div><?php endif; ?></td><td><?php echo e($u['olusturma_tarihi']); ?></td><td><form method="post" class="inline-actions"><input type="hidden" name="kullanici_id" value="<?php echo (int)$u['id']; ?>"><button class="btn btn-primary" name="islem" value="onayla">Onayla</button><input type="text" name="ret_gerekcesi" placeholder="Ret gerekçesi (reddederken yazın)" style="max-width:220px"><button class="btn btn-secondary" name="islem" value="reddet" onclick="return confirm('Bu başvuruyu reddetmek istediğinize emin misiniz?')">Reddet</button></form></td></tr><?php endwhile; ?>
</tbody></table></div><?php endif; ?></section></main>
<?php alt_yaz(); ?>
