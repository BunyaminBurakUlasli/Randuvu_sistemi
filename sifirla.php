<?php
/**
 * Yonca Hastanesi — Demo verilerini yeniden yükleme (yalnızca POST)
 */
require_once __DIR__ . '/functions.php';
$kullanici = giris_zorunlu();

$donus = guvenli_donus($_POST['donus'] ?? 'index.php');

// Sıfırlama bütün hesapların randevularını sildiği için yalnızca yöneticiye açıktır.
if (!yonetici_mi((int) $kullanici['id'])) {
    flash_ekle('hata', 'Demo verilerini yalnızca yönetici sıfırlayabilir.');
    yonlendir($donus);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    flash_ekle('hata', 'Sıfırlama işlemi yalnızca form üzerinden yapılabilir.');
    yonlendir($donus);
}

if (!csrf_dogrula($_POST['csrf'] ?? null)) {
    flash_ekle('hata', 'Oturum doğrulaması başarısız oldu. Lütfen tekrar deneyin.');
    yonlendir($donus);
}

$eklenen = randevulari_sifirla();

flash_ekle('bilgi', 'Demo verileri yeniden yüklendi. ' . $eklenen . ' örnek randevu MySQL veritabanına eklendi.');
yonlendir('index.php#randevular');
