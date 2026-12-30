<?php
/**
 * YoncaHastanesi — Veritabanı bağlantısı (PDO)
 * -------------------------------------------------------------------------
 * 2. Hafta: PDO ile MySQL bağlantısı.
 * Bağlantı kodu yalnızca bu dosyada tutulur; diğer sayfalar `baglanti()`
 * fonksiyonunu kullanır. Bu dosya functions.php tarafından bir kez yüklenir.
 *
 * Ayarlar XAMPP varsayılanlarına göre tanımlanmıştır. Farklı bir sunucu
 * kullanılacaksa aşağıdaki sabitler değiştirilebilir.
 */

if (!defined('YONCA_DB_HOST')) {
    define('YONCA_DB_HOST', '127.0.0.1');
}

if (!defined('YONCA_DB_PORT')) {
    define('YONCA_DB_PORT', 3306);
}

if (!defined('YONCA_DB_ADI')) {
    define('YONCA_DB_ADI', 'yonca_hastanesi');
}

if (!defined('YONCA_DB_KULLANICI')) {
    define('YONCA_DB_KULLANICI', 'root');
}

if (!defined('YONCA_DB_SIFRE')) {
    define('YONCA_DB_SIFRE', '');
}

if (!defined('YONCA_DB_CHARSET')) {
    define('YONCA_DB_CHARSET', 'utf8mb4');
}

/**
 * PDO bağlantısını döndürür.
 *
 * Bağlantı yalnızca ilk çağrıda kurulur; sonraki çağrılar aynı nesneyi
 * kullanır (static $pdo). Böylece sayfa başına tek bağlantı açılır.
 *
 * @throws PDOException Bağlantı kurulamazsa.
 */
function baglanti(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        YONCA_DB_HOST,
        YONCA_DB_PORT,
        YONCA_DB_ADI,
        YONCA_DB_CHARSET
    );

    $pdo = new PDO($dsn, YONCA_DB_KULLANICI, YONCA_DB_SIFRE, [
        // Hataları sessizce yutma; istisna olarak fırlat.
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        // Satırları isimli dizi olarak getir.
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        // MySQL tarafında gerçek hazırlanan sorgular kullan.
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    return $pdo;
}
