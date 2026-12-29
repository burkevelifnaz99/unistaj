<?php
require_once 'baglanti/veritabani.php';
require_once 'ortak/ust_alt.php';
yetki_kontrol(['ogrenci']);
$ogr=mevcut_ogrenci_getir($conn);
if(!$ogr){ mesaj_koy('hata','Öğrenci profiliniz bulunamadı. Yöneticiyle iletişime geçin.'); header('Location: panel.php'); exit; }
$ogr_id=(int)$ogr['id']; $program_id=(int)$ogr['program_id']; $hata='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  $danisman_id=(int)($_POST['danisman_id']??0);
  $q=mysqli_prepare($conn,"SELECT id FROM kullanicilar WHERE id=? AND rol='danisman' AND aktif=1 AND program_id=? LIMIT 1");
  mysqli_stmt_bind_param($q,'ii',$danisman_id,$program_id); mysqli_stmt_execute($q);
  if(mysqli_fetch_assoc(mysqli_stmt_get_result($q))){
    $u=mysqli_prepare($conn,"UPDATE ogrenciler SET danisman_id=? WHERE id=?"); mysqli_stmt_bind_param($u,'ii',$danisman_id,$ogr_id);
    if(mysqli_stmt_execute($u)){ log_ekle($conn,'Danışman Seçildi',"Öğrenci #$ogr_id danışman #$danisman_id seçti."); mesaj_koy('basari','Danışman seçiminiz kaydedildi.'); header('Location: panel.php'); exit; }
    $hata='Seçiminiz kaydedilemedi.';
  } else $hata='Lütfen kendi bölüm/programınızda görev yapan onaylı bir danışman seçin.';
}
$q=mysqli_prepare($conn,"SELECT id,ad_soyad,email FROM kullanicilar WHERE rol='danisman' AND aktif=1 AND program_id=? ORDER BY ad_soyad"); mysqli_stmt_bind_param($q,'i',$program_id); mysqli_stmt_execute($q); $danismanlar=mysqli_stmt_get_result($q);
ust_yaz('Danışman Seçimi','danisman-sec');
?>
<section class="card"><div class="card-header"><h2 class="card-title">Danışmanınızı Seçin</h2><span class="badge badge-burgundy"><?php echo e($ogr['program_adi']); ?></span></div>
<p class="muted">Yalnızca bölüm/programınızla eşleşen ve yönetici tarafından onaylanmış danışmanlar listelenir. Seçiminiz danışman paneline aktarılır.</p>
<?php if($hata): ?><div class="alert alert-danger"><?php echo e($hata); ?></div><?php endif; ?>
<?php if(mysqli_num_rows($danismanlar)===0): ?><div class="alert alert-warning">Şu anda programınız için onaylı danışman bulunmuyor. Yönetici danışman hesabını onayladığında bu sayfadan tekrar seçim yapabilirsiniz.</div><a class="btn btn-outline" href="cikis.php">Çıkış Yap</a>
<?php else: ?><form method="post" class="auth-form"><label for="danisman_id">Danışman öğretim elemanı</label><select name="danisman_id" id="danisman_id" required><option value="">Danışman seçin</option><?php while($d=mysqli_fetch_assoc($danismanlar)): ?><option value="<?php echo (int)$d['id']; ?>"><?php echo e($d['ad_soyad']); ?><?php echo $d['email']?' — '.e($d['email']):''; ?></option><?php endwhile; ?></select><button class="btn btn-primary" type="submit">Danışmanımı Kaydet</button></form><?php endif; ?></section>
<?php alt_yaz(); ?>
