<?php
require_once 'baglanti/veritabani.php';
if (isset($_SESSION['kullanici_id'])) { header('Location: panel.php'); exit; }
$hata='';
$roller=['ogrenci','isletme','danisman','komisyon','admin'];
$rol_etiket=['ogrenci'=>'Öğrenci','isletme'=>'İşletme','danisman'=>'Danışman','komisyon'=>'Komisyon','admin'=>'Yönetici'];
if ($_SERVER['REQUEST_METHOD']==='POST') {
 $rol=$_POST['rol']??''; $kimlik=trim($_POST['kimlik']??''); $sifre=$_POST['sifre']??'';
 if (!in_array($rol,$roller,true)||$kimlik===''||$sifre==='') $hata='Lütfen kullanıcı türünü ve giriş bilgilerinizi doldurun.';
 else {
  $stmt=mysqli_prepare($conn,"SELECT k.* FROM kullanicilar k LEFT JOIN isletmeler i ON i.id=k.isletme_id WHERE (k.kullanici_adi=? OR (k.rol IN ('admin','danisman','komisyon') AND k.ad_soyad=?)) AND k.rol=? AND k.aktif=1 AND (k.rol<>'isletme' OR i.aktif=1) LIMIT 1");
  mysqli_stmt_bind_param($stmt,'sss',$kimlik,$kimlik,$rol); mysqli_stmt_execute($stmt); $u=mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  if ($u && password_verify($sifre,$u['sifre_hash'])) {
   session_regenerate_id(true); $_SESSION['kullanici_id']=(int)$u['id']; $_SESSION['kullanici_adi']=$u['kullanici_adi']; $_SESSION['ad_soyad']=$u['ad_soyad']; $_SESSION['rol']=$u['rol']; $_SESSION['program_id']=$u['program_id']; $_SESSION['isletme_id']=$u['isletme_id']; $_SESSION['hosgeldin_bildirimi']=1;
   log_ekle($conn,'Giriş Yapıldı','Kullanıcı sisteme giriş yaptı.'); if ($u['rol']==='ogrenci') { $oid=(int)$u['id']; $oq=mysqli_query($conn, "SELECT danisman_id FROM ogrenciler WHERE kullanici_id=$oid LIMIT 1"); $or=$oq?mysqli_fetch_assoc($oq):null; if ($or && empty($or['danisman_id'])) { header('Location: danisman_sec.php'); exit; } } header('Location: panel.php'); exit;
  } else $hata='Giriş bilgileri hatalı veya hesabınız henüz onaylanmamış.';
 }
}
?>
<!DOCTYPE html><html lang="tr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>ÜNİSTAJ | Giriş</title><link rel="stylesheet" href="tasarim/style.css"></head>
<body class="login-body"><main class="auth-shell"><aside class="auth-aside"><div class="brand-mark">FÜ</div><div><span class="eyebrow">FIRAT ÜNİVERSİTESİ · OSB MYO</span><h1>ÜNİSTAJ</h1><p>Mesleki uygulama sürecinin tüm adımları, tek bir dijital noktada.</p></div><div class="auth-aside-foot">3+1 Mesleki Uygulama Eğitimi Takip Sistemi</div></aside>
<section class="auth-main"><div class="auth-heading"><span class="eyebrow">HESABINIZA ERİŞİN</span><h2>Tekrar hoş geldiniz</h2><p>Devam etmek için bilgilerinizi girin.</p></div>
<?php if($hata): ?><div class="alert alert-danger"><?php echo e($hata); ?></div><?php endif; ?>
<form method="post" class="auth-form"><label for="rol">Kullanıcı türü</label><select name="rol" id="rol" required><option value="">Kullanıcı türünü seçin</option><?php foreach($rol_etiket as $k=>$v): ?><option value="<?php echo e($k); ?>" <?php echo (($_POST['rol']??'')===$k)?'selected':''; ?>><?php echo e($v); ?></option><?php endforeach; ?></select>
<label for="kimlik" id="kimlik-label">Giriş bilgisi</label><input id="kimlik" name="kimlik" required value="<?php echo e($_POST['kimlik']??''); ?>" placeholder="Önce kullanıcı türünü seçin">
<label for="sifre">Şifre</label><input id="sifre" type="password" name="sifre" required placeholder="Şifrenizi girin">
<button class="btn btn-primary btn-block" type="submit">Giriş Yap <span>→</span></button></form>
<div class="auth-switch">İlk kez mi kullanıyorsunuz? <a href="kayit.php">Hesap oluşturun</a></div><p class="auth-note">Yönetici hesapları yalnızca sistem tarafından tanımlanır.</p></section></main>
<script>
const role=document.getElementById('rol'), label=document.getElementById('kimlik-label'), input=document.getElementById('kimlik');
function updateIdentity(){const r=role.value;let t='Giriş bilgisi',p='Önce kullanıcı türünü seçin';if(r==='ogrenci'){t='Öğrenci numarası';p='Öğrenci numaranızı girin'}else if(r==='isletme'){t='İşletme adı';p='Kayıtlı işletme adını girin'}else if(r==='admin'||r==='danisman'||r==='komisyon'){t='Ad soyad';p='Adınızı ve soyadınızı girin'}label.textContent=t;input.placeholder=p;} role.addEventListener('change',updateIdentity);updateIdentity();
</script></body></html>