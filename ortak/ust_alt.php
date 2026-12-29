<?php


function ust_yaz($sayfa_basligi = 'ÜNİSTAJ', $aktif_menu = 'panel') {
    $rol = $_SESSION['rol'] ?? '';
    $ad_soyad = $_SESSION['ad_soyad'] ?? 'Kullanıcı';
    $rol_etiket = rol_adi($rol);
    $bas_harf = mb_strtoupper(mb_substr($ad_soyad, 0, 1, 'UTF-8'), 'UTF-8');

   
    $menuler = [
        ['kod' => 'panel', 'dosya' => 'panel.php', 'etiket' => 'Ana Panel', 'roller' => ['admin','komisyon','isletme','ogrenci','danisman']],
        ['kod' => 'programlar', 'dosya' => 'programlar.php', 'etiket' => 'Programlar', 'roller' => ['admin','komisyon','ogrenci','danisman']],
        ['kod' => 'isletmeler', 'dosya' => 'isletmeler.php', 'etiket' => 'İşletmeler', 'roller' => ['admin','komisyon','isletme','ogrenci','danisman']],
        ['kod' => 'ogrenciler', 'dosya' => 'ogrenciler.php', 'etiket' => 'Öğrenciler', 'roller' => ['admin','komisyon','danisman']],
        ['kod' => 'basvuranlar', 'dosya' => 'isletme_basvurulari.php', 'etiket' => 'Öğrenci Başvuruları', 'roller' => ['isletme']],
        ['kod' => 'danisman-sec', 'dosya' => 'danisman_sec.php', 'etiket' => 'Danışmanımı Seç', 'roller' => ['ogrenci']],
        ['kod' => 'tercihler', 'dosya' => 'tercihler.php', 'etiket' => 'Başvuru ve Tercihler', 'roller' => ['ogrenci','admin','komisyon','danisman']],
        ['kod' => 'gorusmeler', 'dosya' => 'gorusmeler.php', 'etiket' => 'Ön Görüşmeler', 'roller' => ['admin','komisyon','isletme','danisman']],
        ['kod' => 'eslestirme', 'dosya' => 'eslestirme.php', 'etiket' => 'Yerleştirme İşlemleri', 'roller' => ['admin','komisyon','danisman']],
        ['kod' => 'devam', 'dosya' => 'devam.php', 'etiket' => 'Devam Takibi', 'roller' => ['admin','komisyon','isletme','ogrenci','danisman']],
        ['kod' => 'raporlar', 'dosya' => 'raporlar.php', 'etiket' => 'Haftalık Raporlar', 'roller' => ['admin','komisyon','isletme','ogrenci','danisman']],
        ['kod' => 'notlar', 'dosya' => 'notlar.php', 'etiket' => 'Değerlendirme', 'roller' => ['admin','komisyon','danisman']],
        ['kod' => 'onaylar', 'dosya' => 'hesap_onaylari.php', 'etiket' => 'Hesap Onayları', 'roller' => ['admin']],
        ['kod' => 'personel', 'dosya' => 'personel_yonetimi.php', 'etiket' => 'Danışman ve Komisyon', 'roller' => ['admin']],
        ['kod' => 'kayitlar', 'dosya' => 'islem_kayitlari.php', 'etiket' => 'İşlem Kayıtları', 'roller' => ['admin']],
    ];
    ?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($sayfa_basligi); ?> | ÜNİSTAJ 3+1</title>
    <link rel="stylesheet" href="tasarim/style.css">
</head>
<body>
<div class="app-layout">
    <!-- Sol Menü (Koyu Gri / Bordo Vurgu) -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="brand-badge">FÜ</div>
            <div>
                <div class="brand-title">ÜNİSTAJ</div>
                <div class="brand-sub">Elazığ OSB MYO</div>
            </div>
        </div>

        <nav class="sidebar-nav">
            <?php foreach ($menuler as $m): ?>
                <?php if (in_array($rol, $m['roller'], true)): ?>
                    <a href="<?php echo e($m['dosya']); ?>" class="nav-link <?php echo $aktif_menu === $m['kod'] ? 'active' : ''; ?>">
                        <span class="nav-dot"></span>
                        <span><?php echo e($m['etiket']); ?></span>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-footer">
            <div class="user-chip">
                <div class="user-avatar"><?php echo e($bas_harf); ?></div>
                <div class="user-info">
                    <div class="user-name"><?php echo e($ad_soyad); ?></div>
                    <div class="user-role"><?php echo e($rol_etiket); ?></div>
                </div>
            </div>
            <a href="cikis.php" class="btn btn-logout">Çıkış Yap</a>
        </div>
    </aside>

   
    <div class="main-area">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="menu-toggle" id="menuToggle" aria-label="Menüyü aç/kapat">&#9776;</button>
                <div>
                    <h1 class="page-title"><?php echo e($sayfa_basligi); ?></h1>
                    <p class="page-subtitle">Fırat Üniversitesi Elazığ OSB MYO • Mesleki Uygulama Eğitimi Yönetim Sistemi</p>
                </div>
            </div>
            <div class="topbar-right">
                <span class="role-pill"><?php echo e($rol_etiket); ?></span>
            </div>
        </header>

        <main class="content">
            <?php if (!empty($_SESSION['hosgeldin_bildirimi'])): unset($_SESSION['hosgeldin_bildirimi']); ?><div class="welcome-toast" role="status"><span class="welcome-toast-mark">FÜ</span><div><strong>ÜNİSTAJ’a hoş geldin</strong><small>Mesleki uygulama sürecin burada başlıyor.</small></div></div><?php endif; ?>
            <?php mesaj_goster(); ?>
    <?php
}

function alt_yaz() {
    ?>
        </main>
        <footer class="footer">
            <span>Fırat Üniversitesi Elazığ OSB MYO • 3+1 Mesleki Uygulama Eğitimi Otomasyonu</span>
            <span>3+1 Mesleki Uygulama Eğitimi</span>
        </footer>
    </div>
</div>
<script src="tasarim/uygulama.js"></script>
</body>
</html>
    <?php
}
?>
