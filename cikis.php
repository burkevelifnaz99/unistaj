<?php

require_once 'baglanti/veritabani.php';

if (isset($_SESSION['kullanici_id'])) {
    log_ekle($conn, 'Çıkış Yapıldı', 'Kullanıcı oturumu kapattı.');
}

session_unset();
session_destroy();
header('Location: giris.php');
exit;
?>
