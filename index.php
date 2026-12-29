<?php

require_once 'baglanti/veritabani.php';

if (isset($_SESSION['kullanici_id'])) {
    header('Location: panel.php');
} else {
    header('Location: giris.php');
}
exit;
?>
