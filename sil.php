<?php
/**
 * Yonca Hastanesi — Kayıt silme işlemi (yalnızca POST)
 */
require_once __DIR__ . '/functions.php';
$kullanici = giris_zorunlu();
$kapsam = kayit_kapsami($kullanici);

$donus = guvenli_donus($_POST['donus'] ?? 'index.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    flash_ekle('hata', 'Silme işlemi yalnızca form üzerinden yapılabilir.');
    yonlendir($donus);
}

if (!csrf_dogrula($_POST['csrf'] ?? null)) {
    flash_ekle('hata', 'Oturum doğrulaması başarısız oldu. Lütfen tekrar deneyin.');
    yonlendir($donus);
}

// Hasta randevusunu silemez, iptal eder; böylece kayıt yöneticide de görünür kalır.
if ($kapsam !== null) {
    flash_ekle('hata', 'Randevuları yalnızca yönetici silebilir. Gelemeyecekseniz randevunuzu iptal edebilirsiniz.');
    yonlendir($donus . '#randevular');
}

$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    flash_ekle('hata', 'Geçersiz randevu id değeri. Silme işlemi yapılmadı.');
    yonlendir($donus . '#randevular');
}

if (randevu_sil($id, $kapsam)) {
    flash_ekle('basari', 'Randevu #' . $id . ' kalıcı olarak silindi.');
} else {
    flash_ekle('hata', 'Randevu bulunamadı; silme yapılmadı.');
}

yonlendir($donus . '#randevular');
