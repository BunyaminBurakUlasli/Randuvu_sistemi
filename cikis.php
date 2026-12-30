<?php
/**
 * YoncaHastanesi — Oturum kapatma (5. Hafta)
 * Oturumu sonlandırır ve giriş ekranına yönlendirir.
 */
require_once __DIR__ . '/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_dogrula($_POST['csrf'] ?? null)) {
    cikis_yap();
    yonlendir('giris.php?cikis=1');
}

flash_ekle('hata', 'Çıkış işlemi yalnızca form üzerinden yapılabilir.');
yonlendir('index.php');
