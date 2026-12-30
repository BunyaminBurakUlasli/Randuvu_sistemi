<?php
/**
 * YoncaHastanesi — Randevu durumu güncelleme (onayla / tamamla / iptal et)
 */
require_once __DIR__ . '/functions.php';
$kullanici = giris_zorunlu();
$kapsam = kayit_kapsami($kullanici);

$donus = guvenli_donus($_POST['donus'] ?? 'index.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    flash_ekle('hata', 'Durum güncellemesi yalnızca form üzerinden yapılabilir.');
    yonlendir($donus);
}

if (!csrf_dogrula($_POST['csrf'] ?? null)) {
    flash_ekle('hata', 'Oturum doğrulaması başarısız oldu. Lütfen tekrar deneyin.');
    yonlendir($donus);
}

$id = (int) ($_POST['id'] ?? 0);
$yeniDurum = (string) ($_POST['durum'] ?? '');

if ($id <= 0 || !isset(durumlar()[$yeniDurum])) {
    flash_ekle('hata', 'Geçersiz randevu veya durum bilgisi.');
    yonlendir($donus);
}

$randevu = randevu_getir($id, $kapsam);
$izinler = $randevu !== null ? randevu_izinleri($randevu, $kapsam === null) : [];
$gerekliIzin = ['onaylandi' => 'onayla', 'tamamlandi' => 'tamamla', 'iptal' => 'iptal'][$yeniDurum] ?? '';

if (empty($izinler[$gerekliIzin])) {
    flash_ekle('hata', $kapsam !== null && $gerekliIzin !== 'iptal'
        ? 'Randevuları yalnızca yönetici onaylayabilir.'
        : 'Bu randevu bulunamadı veya durumu artık değiştirilemez.');
    yonlendir($donus . '#randevular');
}

if (randevu_durum_guncelle($id, $yeniDurum, $kapsam)) {
    $mesajlar = [
        'onaylandi'  => 'Randevu onaylandı. Hasta da kendi listesinde “Onaylandı” olarak görecek.',
        'tamamlandi' => 'Randevu tamamlandı olarak işaretlendi.',
        'iptal'      => 'Randevu iptal edildi.',
    ];
    flash_ekle('basari', $mesajlar[$yeniDurum] ?? 'Randevu durumu güncellendi.');
} else {
    flash_ekle('hata', 'Randevu bulunamadı veya durum güncellenemedi.');
}

yonlendir($donus . '#randevular');
