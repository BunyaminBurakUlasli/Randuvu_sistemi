<?php
/**
 * YoncaHastanesi — Çekirdek yardımcılar
 * Oturum, örnek veriler, doğrulama, filtreleme ve biçimlendirme işlevleri.
 */
if (!defined('MEDIRANDEVU_BASLATILDI')) {
    define('MEDIRANDEVU_BASLATILDI', true);
}

mb_internal_encoding('UTF-8');

// XAMPP varsayılanı Europe/Berlin olduğu için saat dilimi burada sabitlenir.
date_default_timezone_set('Europe/Istanbul');

// 2. Hafta: PDO bağlantısı tek dosyadan yüklenir.
require_once __DIR__ . '/baglanti.php';

/* -------------------------------------------------------------------------
 * Oturum
 * ---------------------------------------------------------------------- */

/**
 * Oturumu başlatır ve CSRF anahtarını hazırlar.
 * Randevu verileri artık oturumda değil, MySQL veritabanında tutulur.
 */
function oturum_hazirla(): void
{
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        $params = session_get_cookie_params();
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => $params['path'] !== '' ? $params['path'] : '/',
            'domain'   => $params['domain'] ?? '',
            'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    if (!isset($_SESSION['csrf']) || !is_string($_SESSION['csrf']) || strlen($_SESSION['csrf']) < 32) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
}

/* -------------------------------------------------------------------------
 * Kullanıcı oturumu ve yetki (5. hafta)
 * ---------------------------------------------------------------------- */

function kullanici_bul_eposta(string $eposta): ?array
{
    $sorgu = baglanti()->prepare(
        'SELECT `id`, `ad_soyad`, `eposta`, `sifre_hash`
         FROM `kullanicilar`
         WHERE `eposta` = :eposta
         LIMIT 1'
    );
    $sorgu->execute([':eposta' => $eposta]);
    $satir = $sorgu->fetch();

    return $satir ?: null;
}

function giris_dogrula(string $eposta, string $sifre): ?array
{
    $kullanici = kullanici_bul_eposta($eposta);

    if ($kullanici === null) {
        return null;
    }

    if (!password_verify($sifre, (string) $kullanici['sifre_hash'])) {
        return null;
    }

    return $kullanici;
}

/**
 * Ad soyad (ve isteğe bağlı e-posta) ile kullanıcı bulur.
 * E-posta verilmezse ve aynı ad soyadla birden fazla hesap varsa null döner;
 * bu durumda kullanıcıdan e-posta girmesi istenir.
 */
function kullanici_bul_ad_soyad(string $adSoyad, string $eposta = ''): ?array
{
    $sql = 'SELECT `id`, `ad_soyad`, `eposta`, `sifre_hash`
            FROM `kullanicilar`
            WHERE `ad_soyad` = :ad_soyad';
    $parametreler = [':ad_soyad' => $adSoyad];

    if ($eposta !== '') {
        $sql .= ' AND `eposta` = :eposta';
        $parametreler[':eposta'] = $eposta;
    }

    $sorgu = baglanti()->prepare($sql . ' LIMIT 2');
    $sorgu->execute($parametreler);
    $satirlar = $sorgu->fetchAll();

    return count($satirlar) === 1 ? $satirlar[0] : null;
}

/**
 * Ad soyad + parola doğrulaması yapar; e-posta isteğe bağlıdır.
 */
function giris_dogrula_ad_soyad(string $adSoyad, string $sifre, string $eposta = ''): ?array
{
    $kullanici = kullanici_bul_ad_soyad($adSoyad, $eposta);

    if ($kullanici === null) {
        return null;
    }

    return password_verify($sifre, (string) $kullanici['sifre_hash'])
        ? $kullanici
        : null;
}

/**
 * İlk kez gelen kullanıcı için ad soyad, isteğe bağlı e-posta ve şifreyle hesap oluşturur.
 * Parola password_hash() ile özetlenir; hata durumunda alan bazlı mesaj döner.
 *
 * @return array{kullanici: ?array, hatalar: array<string, string>}
 */
function kullanici_kaydet(array $girdi): array
{
    $adSoyad = trim((string) ($girdi['ad_soyad'] ?? ''));
    $eposta = trim((string) ($girdi['eposta'] ?? ''));
    $sifre = (string) ($girdi['sifre'] ?? '');
    $sifreTekrar = (string) ($girdi['sifre_tekrar'] ?? '');
    $hatalar = [];

    if ($adSoyad === '') {
        $hatalar['ad_soyad'] = 'Ad soyad alanı zorunludur.';
    } elseif (mb_strlen($adSoyad, 'UTF-8') < 3 || mb_strlen($adSoyad, 'UTF-8') > 80) {
        $hatalar['ad_soyad'] = 'Ad soyad 3–80 karakter olmalıdır.';
    } elseif (!preg_match('/^[\p{L}\s.\'-]+$/u', $adSoyad)) {
        $hatalar['ad_soyad'] = 'Ad soyad yalnızca harf, boşluk ve . \' - karakterlerini içerebilir.';
    } elseif (kullanici_bul_ad_soyad($adSoyad) !== null) {
        $hatalar['ad_soyad'] = 'Bu ad soyadla kayıtlı bir hesap zaten var. Giriş yapabilir veya farklı bir ad soyad kullanabilirsiniz.';
    }

    if ($eposta !== '') {
        if (!filter_var($eposta, FILTER_VALIDATE_EMAIL)) {
            $hatalar['eposta'] = 'Geçerli bir e-posta adresi girin veya alanı boş bırakın.';
        } elseif (kullanici_bul_eposta($eposta) !== null) {
            $hatalar['eposta'] = 'Bu e-posta adresiyle kayıtlı bir hesap zaten var.';
        }
    }

    if (strlen($sifre) < 8) {
        $hatalar['sifre'] = 'Şifre en az 8 karakter olmalıdır.';
    } elseif (strlen($sifre) > 72) {
        $hatalar['sifre'] = 'Şifre en fazla 72 karakter olabilir.';
    } elseif ($sifre !== $sifreTekrar) {
        $hatalar['sifre_tekrar'] = 'Şifreler birbiriyle eşleşmiyor.';
    }

    if ($hatalar !== []) {
        return ['kullanici' => null, 'hatalar' => $hatalar];
    }

    $sorgu = baglanti()->prepare(
        'INSERT INTO `kullanicilar` (`ad_soyad`, `eposta`, `sifre_hash`)
         VALUES (:ad_soyad, :eposta, :sifre_hash)'
    );
    $sorgu->execute([
        ':ad_soyad'   => $adSoyad,
        ':eposta'     => $eposta !== '' ? $eposta : null,
        ':sifre_hash' => password_hash($sifre, PASSWORD_DEFAULT),
    ]);

    $pdo = baglanti();
    $yeniId = (int) $pdo->lastInsertId();
    $bul = $pdo->prepare('SELECT `id`, `ad_soyad`, `eposta`, `sifre_hash` FROM `kullanicilar` WHERE `id` = :id LIMIT 1');
    $bul->execute([':id' => $yeniId]);

    return ['kullanici' => $bul->fetch() ?: null, 'hatalar' => []];
}

function giris_yap(array $kullanici): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        oturum_hazirla();
    }

    if (!headers_sent()) {
        session_regenerate_id(true);
    }
    $_SESSION['kullanici_id'] = (int) $kullanici['id'];
    $_SESSION['kullanici_ad'] = (string) $kullanici['ad_soyad'];
    $_SESSION['kullanici_eposta'] = (string) $kullanici['eposta'];
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function cikis_yap(): void
{
    oturum_hazirla();
    $_SESSION = [];

    if (ini_get('session.use_cookies') && !headers_sent()) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $params['path'] !== '' ? $params['path'] : '/',
            'domain'   => $params['domain'] ?? '',
            'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    session_destroy();
}

function aktif_kullanici(): ?array
{
    oturum_hazirla();

    $id = (int) ($_SESSION['kullanici_id'] ?? 0);
    if ($id <= 0) {
        return null;
    }

    return [
        'id'      => $id,
        'ad_soyad'=> (string) ($_SESSION['kullanici_ad'] ?? ''),
        'eposta'  => (string) ($_SESSION['kullanici_eposta'] ?? ''),
    ];
}

function giris_yapildi_mi(): bool
{
    return aktif_kullanici() !== null;
}

function giris_zorunlu(): array
{
    $kullanici = aktif_kullanici();

    if ($kullanici === null) {
        flash_ekle('hata', 'Bu sayfaya erişmek için giriş yapmalısınız.');
        yonlendir('giris.php');
    }

    return $kullanici;
}

/**
 * Hesabın yönetici olup olmadığını döndürür.
 * Rol oturumda tutulmaz, her istekte veritabanından okunur; böylece yetki
 * kaldırıldığında açık oturumlarda da hemen geçersiz olur.
 */
function yonetici_mi(int $kullaniciId): bool
{
    static $roller = [];

    if (!isset($roller[$kullaniciId])) {
        $sorgu = baglanti()->prepare('SELECT `rol` FROM `kullanicilar` WHERE `id` = :id LIMIT 1');
        $sorgu->execute([':id' => $kullaniciId]);
        $roller[$kullaniciId] = (string) $sorgu->fetchColumn();
    }

    return $roller[$kullaniciId] === 'yonetici';
}

/**
 * Randevu işlemlerinde kullanılacak sahiplik kapsamı.
 * Yönetici için null (bütün kayıtlar), diğerleri için kendi id değeri döner.
 */
function kayit_kapsami(array $kullanici): ?int
{
    $id = (int) $kullanici['id'];

    return yonetici_mi($id) ? null : $id;
}

/**
 * Bir randevuda hangi işlemlerin yapılabileceğini belirler.
 * Onaylama, tamamlama ve silme yalnızca yöneticiye aittir. Hasta, saati geçmemiş
 * bekleyen veya onaylı randevusunu değiştirebilir ya da iptal edebilir.
 *
 * @return array{duzenle: bool, onayla: bool, tamamla: bool, iptal: bool, sil: bool}
 */
function randevu_izinleri(array $randevu, bool $yonetici): array
{
    $durum = (string) ($randevu['durum'] ?? '');
    $acik = $durum === 'bekliyor' || $durum === 'onaylandi';
    $gelecekte = strtotime(($randevu['tarih'] ?? '') . ' ' . ($randevu['saat'] ?? '')) > time();

    return [
        'duzenle' => $yonetici || ($acik && $gelecekte),
        'onayla'  => $yonetici && $durum === 'bekliyor',
        'tamamla' => $yonetici && $durum === 'onaylandi',
        'iptal'   => $acik && ($yonetici || $gelecekte),
        'sil'     => $yonetici,
    ];
}

/**
 * Hastanın bu saatle üst üste gelen başka bir açık randevusu var mı?
 */
function hasta_saati_dolu(int $kullaniciId, string $adSoyad, string $hizmet, string $tarih, string $saat, int $haricId = 0): bool
{
    $sorgu = baglanti()->prepare(
        "SELECT `hizmet`, TIME_FORMAT(`saat`, '%H:%i') AS `saat`
         FROM `randevular`
         WHERE `kullanici_id` = :kullanici_id
           AND `ad_soyad` = :ad_soyad
           AND `tarih` = :tarih
           AND `durum` <> 'iptal'
           AND `id` <> :haric_id"
    );
    $sorgu->execute([
        ':kullanici_id' => $kullaniciId,
        ':ad_soyad'     => $adSoyad,
        ':tarih'        => $tarih,
        ':haric_id'     => $haricId,
    ]);

    $baslangic = saat_dakika($saat);
    $bitis = $baslangic + (int) hizmet_bilgisi($hizmet)['sure'];

    foreach ($sorgu->fetchAll() as $satir) {
        $digerBaslangic = saat_dakika((string) $satir['saat']);
        $digerBitis = $digerBaslangic + (int) hizmet_bilgisi((string) $satir['hizmet'])['sure'];

        if ($baslangic < $digerBitis && $digerBaslangic < $bitis) {
            return true;
        }
    }

    return false;
}

/**
 * Hesapları randevu sayılarıyla listeler (yönetici ekranı için).
 *
 * @return array<int, array{ad_soyad: string, sayi: int}>
 */
function hesaplari_getir(): array
{
    $sorgu = baglanti()->query(
        'SELECT k.`id`, k.`ad_soyad`, COUNT(r.`id`) AS `sayi`
         FROM `kullanicilar` k
         LEFT JOIN `randevular` r ON r.`kullanici_id` = k.`id`
         GROUP BY k.`id`, k.`ad_soyad`
         ORDER BY k.`ad_soyad`'
    );

    $hesaplar = [];
    foreach ($sorgu->fetchAll() as $satir) {
        $hesaplar[(int) $satir['id']] = [
            'ad_soyad' => (string) $satir['ad_soyad'],
            'sayi'     => (int) $satir['sayi'],
        ];
    }

    return $hesaplar;
}

function aktif_kullanici_id(): int
{
    $kullanici = aktif_kullanici();
    return $kullanici ? (int) $kullanici['id'] : 0;
}

/* -------------------------------------------------------------------------
 * Sabit veri kaynakları
 * ---------------------------------------------------------------------- */

/**
 * Poliklinik kataloğu.
 */
function hizmetler(): array
{
    static $hizmetler = null;

    if ($hizmetler === null) {
        $hizmetler = [
            'dahiliye' => [
                'ad'       => 'Dahiliye (İç Hastalıkları)',
                'kisa'     => 'Dahiliye',
                'sure'     => 20,
                'fiyat'    => 450,
                'aciklama' => 'Genel sağlık kontrolü, iç hastalıkları muayenesi ve kronik hastalık takibi.',
                'ikon'     => 'stethoscope',
                'renk'     => 'teal',
            ],
            'kardiyoloji' => [
                'ad'       => 'Kardiyoloji',
                'kisa'     => 'Kardiyoloji',
                'sure'     => 25,
                'fiyat'    => 650,
                'aciklama' => 'Kalp ve damar sağlığı değerlendirmesi, tansiyon ve ritim takibi.',
                'ikon'     => 'heart-pulse',
                'renk'     => 'blue',
            ],
            'ortopedi' => [
                'ad'       => 'Ortopedi ve Travmatoloji',
                'kisa'     => 'Ortopedi',
                'sure'     => 25,
                'fiyat'    => 600,
                'aciklama' => 'Kas, iskelet ve eklem ağrıları için değerlendirme ve tedavi planı.',
                'ikon'     => 'bone',
                'renk'     => 'amber',
            ],
            'goz' => [
                'ad'       => 'Göz Hastalıkları',
                'kisa'     => 'Göz',
                'sure'     => 20,
                'fiyat'    => 500,
                'aciklama' => 'Görme kontrolü, göz muayenesi ve görme keskinliği değerlendirmesi.',
                'ikon'     => 'eye',
                'renk'     => 'mint',
            ],
            'dis' => [
                'ad'       => 'Diş Hekimliği',
                'kisa'     => 'Diş',
                'sure'     => 30,
                'fiyat'    => 550,
                'aciklama' => 'Ağız ve diş sağlığı muayenesi, kontrol ve koruyucu tedavi planlaması.',
                'ikon'     => 'tooth',
                'renk'     => 'violet',
            ],
            'dermatoloji' => [
                'ad'       => 'Dermatoloji',
                'kisa'     => 'Dermatoloji',
                'sure'     => 20,
                'fiyat'    => 500,
                'aciklama' => 'Cilt, saç ve tırnak sağlığı için hekim değerlendirmesi.',
                'ikon'     => 'skin',
                'renk'     => 'rose',
            ],
            'cocuk' => [
                'ad'       => 'Çocuk Sağlığı ve Hastalıkları',
                'kisa'     => 'Çocuk Sağlığı',
                'sure'     => 20,
                'fiyat'    => 450,
                'aciklama' => 'Bebek, çocuk ve ergen sağlığı için rutin kontrol ve gelişim takibi.',
                'ikon'     => 'baby',
                'renk'     => 'mint',
            ],
            'kbb' => [
                'ad'       => 'Kulak Burun Boğaz',
                'kisa'     => 'KBB',
                'sure'     => 20,
                'fiyat'    => 500,
                'aciklama' => 'Kulak, burun ve boğaz şikâyetleri için muayene ve değerlendirme.',
                'ikon'     => 'ear',
                'renk'     => 'indigo',
            ],
            'noroloji' => [
                'ad'       => 'Nöroloji',
                'kisa'     => 'Nöroloji',
                'sure'     => 25,
                'fiyat'    => 600,
                'aciklama' => 'Baş ağrısı, sinir sistemi ve nörolojik şikâyetler için değerlendirme.',
                'ikon'     => 'brain',
                'renk'     => 'violet',
            ],
            'uroloji' => [
                'ad'       => 'Üroloji',
                'kisa'     => 'Üroloji',
                'sure'     => 20,
                'fiyat'    => 550,
                'aciklama' => 'Böbrek, idrar yolları ve ürolojik sağlık için muayene ve takip.',
                'ikon'     => 'kidney',
                'renk'     => 'blue',
            ],
            'kadin-dogum' => [
                'ad'       => 'Kadın Hastalıkları ve Doğum',
                'kisa'     => 'Kadın Doğum',
                'sure'     => 25,
                'fiyat'    => 650,
                'aciklama' => 'Kadın sağlığı, gebelik takibi ve jinekolojik değerlendirme.',
                'ikon'     => 'female',
                'renk'     => 'rose',
            ],
            'fizik-tedavi' => [
                'ad'       => 'Fizik Tedavi ve Rehabilitasyon',
                'kisa'     => 'Fizik Tedavi',
                'sure'     => 30,
                'fiyat'    => 600,
                'aciklama' => 'Kas-iskelet ağrıları, hareket kısıtlılığı ve rehabilitasyon programları.',
                'ikon'     => 'activity',
                'renk'     => 'amber',
            ],
            'gogus' => [
                'ad'       => 'Göğüs Hastalıkları',
                'kisa'     => 'Göğüs',
                'sure'     => 20,
                'fiyat'    => 550,
                'aciklama' => 'Solunum yolu şikâyetleri, astım ve akciğer sağlığı değerlendirmesi.',
                'ikon'     => 'lungs',
                'renk'     => 'teal',
            ],
            'psikiyatri' => [
                'ad'       => 'Ruh Sağlığı ve Psikiyatri',
                'kisa'     => 'Psikiyatri',
                'sure'     => 40,
                'fiyat'    => 700,
                'aciklama' => 'Kaygı, depresyon ve ruh sağlığı için uzman hekim değerlendirmesi.',
                'ikon'     => 'psychology',
                'renk'     => 'indigo',
            ],
        ];
    }

    return $hizmetler;
}

/**
 * Randevu durumları.
 */
function durumlar(): array
{
    static $durumlar = null;

    if ($durumlar === null) {
        $durumlar = [
            'bekliyor' => [
                'ad'   => 'Bekliyor',
                'renk' => 'amber',
                'dot'  => '#d97706',
                'ikon' => 'clock',
            ],
            'onaylandi' => [
                'ad'   => 'Onaylandı',
                'renk' => 'teal',
                'dot'  => '#0d9488',
                'ikon' => 'check-circle',
            ],
            'tamamlandi' => [
                'ad'   => 'Tamamlandı',
                'renk' => 'blue',
                'dot'  => '#0284c7',
                'ikon' => 'check',
            ],
            'iptal' => [
                'ad'   => 'İptal',
                'renk' => 'coral',
                'dot'  => '#e11d48',
                'ikon' => 'close',
            ],
        ];
    }

    return $durumlar;
}

/**
 * Doktor listesi.
 * Her poliklinikte en az üç hekim bulunur: Op. Dr., Doç. Dr. ve Prof. Dr.
 */
function personeller(): array
{
    static $personeller = null;

    if ($personeller === null) {
        $personeller = [
            'farketmez' => ['ad' => 'Fark etmez', 'rol' => 'Doktor fark etmez'],

            // Dahiliye
            'ayse'            => ['ad' => 'Op. Dr. Ayşe Kılıç', 'rol' => 'Dahiliye', 'hizmet' => 'dahiliye'],
            'dahiliye-doc'    => ['ad' => 'Doç. Dr. Murat Özkan', 'rol' => 'Dahiliye', 'hizmet' => 'dahiliye'],
            'dahiliye-prof'   => ['ad' => 'Prof. Dr. Fatma Yıldırım', 'rol' => 'Dahiliye', 'hizmet' => 'dahiliye'],

            // Kardiyoloji
            'burak'           => ['ad' => 'Op. Dr. Burak Erdem', 'rol' => 'Kardiyoloji', 'hizmet' => 'kardiyoloji'],
            'kardiyoloji-doc' => ['ad' => 'Doç. Dr. Elif Kaplan', 'rol' => 'Kardiyoloji', 'hizmet' => 'kardiyoloji'],
            'kardiyoloji-prof'=> ['ad' => 'Prof. Dr. Ahmet Tunç', 'rol' => 'Kardiyoloji', 'hizmet' => 'kardiyoloji'],

            // Ortopedi ve Travmatoloji
            'selin'           => ['ad' => 'Op. Dr. Selin Acar', 'rol' => 'Ortopedi', 'hizmet' => 'ortopedi'],
            'ortopedi-doc'    => ['ad' => 'Doç. Dr. Kerem Yalçın', 'rol' => 'Ortopedi', 'hizmet' => 'ortopedi'],
            'ortopedi-prof'   => ['ad' => 'Prof. Dr. Hakan Demir', 'rol' => 'Ortopedi', 'hizmet' => 'ortopedi'],

            // Göz Hastalıkları
            'emre'            => ['ad' => 'Op. Dr. Emre Şahin', 'rol' => 'Göz Hastalıkları', 'hizmet' => 'goz'],
            'goz-doc'         => ['ad' => 'Doç. Dr. Zeynep Arslan', 'rol' => 'Göz Hastalıkları', 'hizmet' => 'goz'],
            'goz-prof'        => ['ad' => 'Prof. Dr. Nihat Korkmaz', 'rol' => 'Göz Hastalıkları', 'hizmet' => 'goz'],

            // Diş Hekimliği
            'merve'           => ['ad' => 'Op. Dr. Merve Aydın', 'rol' => 'Diş Hekimliği', 'hizmet' => 'dis'],
            'dis-doc'         => ['ad' => 'Doç. Dr. Sinan Bulut', 'rol' => 'Diş Hekimliği', 'hizmet' => 'dis'],
            'dis-prof'        => ['ad' => 'Prof. Dr. Aylin Çetin', 'rol' => 'Diş Hekimliği', 'hizmet' => 'dis'],

            // Dermatoloji
            'onur'            => ['ad' => 'Op. Dr. Onur Yalçın', 'rol' => 'Dermatoloji', 'hizmet' => 'dermatoloji'],
            'dermatoloji-doc' => ['ad' => 'Doç. Dr. Derya Şen', 'rol' => 'Dermatoloji', 'hizmet' => 'dermatoloji'],
            'dermatoloji-prof'=> ['ad' => 'Prof. Dr. Levent Aksoy', 'rol' => 'Dermatoloji', 'hizmet' => 'dermatoloji'],

            // Çocuk Sağlığı ve Hastalıkları
            'deniz'           => ['ad' => 'Op. Dr. Deniz Koç', 'rol' => 'Çocuk Sağlığı', 'hizmet' => 'cocuk'],
            'cocuk-doc'       => ['ad' => 'Doç. Dr. Pınar Güneş', 'rol' => 'Çocuk Sağlığı', 'hizmet' => 'cocuk'],
            'cocuk-prof'      => ['ad' => 'Prof. Dr. Serkan Polat', 'rol' => 'Çocuk Sağlığı', 'hizmet' => 'cocuk'],

            // Kulak Burun Boğaz
            'ceren'           => ['ad' => 'Op. Dr. Ceren Aksoy', 'rol' => 'KBB', 'hizmet' => 'kbb'],
            'kbb-doc'         => ['ad' => 'Doç. Dr. Barış Ünal', 'rol' => 'KBB', 'hizmet' => 'kbb'],
            'kbb-prof'        => ['ad' => 'Prof. Dr. Nihal Erdoğan', 'rol' => 'KBB', 'hizmet' => 'kbb'],

            // Nöroloji
            'noroloji-op'     => ['ad' => 'Op. Dr. Gizem Kurt', 'rol' => 'Nöroloji', 'hizmet' => 'noroloji'],
            'noroloji-doc'    => ['ad' => 'Doç. Dr. Tolga Bayram', 'rol' => 'Nöroloji', 'hizmet' => 'noroloji'],
            'noroloji-prof'   => ['ad' => 'Prof. Dr. Aysel Doğan', 'rol' => 'Nöroloji', 'hizmet' => 'noroloji'],

            // Üroloji
            'uroloji-op'      => ['ad' => 'Op. Dr. Umut Şimşek', 'rol' => 'Üroloji', 'hizmet' => 'uroloji'],
            'uroloji-doc'     => ['ad' => 'Doç. Dr. Cem Aslan', 'rol' => 'Üroloji', 'hizmet' => 'uroloji'],
            'uroloji-prof'    => ['ad' => 'Prof. Dr. İbrahim Koçak', 'rol' => 'Üroloji', 'hizmet' => 'uroloji'],

            // Kadın Hastalıkları ve Doğum
            'kadin-dogum-op'  => ['ad' => 'Op. Dr. Esra Yavuz', 'rol' => 'Kadın Doğum', 'hizmet' => 'kadin-dogum'],
            'kadin-dogum-doc' => ['ad' => 'Doç. Dr. Gülşen Aktaş', 'rol' => 'Kadın Doğum', 'hizmet' => 'kadin-dogum'],
            'kadin-dogum-prof'=> ['ad' => 'Prof. Dr. Hüseyin Özdemir', 'rol' => 'Kadın Doğum', 'hizmet' => 'kadin-dogum'],

            // Fizik Tedavi ve Rehabilitasyon
            'fizik-tedavi-op' => ['ad' => 'Op. Dr. Seda Kaya', 'rol' => 'Fizik Tedavi', 'hizmet' => 'fizik-tedavi'],
            'fizik-tedavi-doc'=> ['ad' => 'Doç. Dr. Okan Yücel', 'rol' => 'Fizik Tedavi', 'hizmet' => 'fizik-tedavi'],
            'fizik-tedavi-prof'=> ['ad' => 'Prof. Dr. Nurten Aydın', 'rol' => 'Fizik Tedavi', 'hizmet' => 'fizik-tedavi'],

            // Göğüs Hastalıkları
            'gogus-op'        => ['ad' => 'Op. Dr. Bora Tekin', 'rol' => 'Göğüs', 'hizmet' => 'gogus'],
            'gogus-doc'       => ['ad' => 'Doç. Dr. Sevilay Çakır', 'rol' => 'Göğüs', 'hizmet' => 'gogus'],
            'gogus-prof'      => ['ad' => 'Prof. Dr. Mehmet Ali Kılıç', 'rol' => 'Göğüs', 'hizmet' => 'gogus'],

            // Ruh Sağlığı ve Psikiyatri
            'psikiyatri-op'   => ['ad' => 'Op. Dr. İrem Solak', 'rol' => 'Psikiyatri', 'hizmet' => 'psikiyatri'],
            'psikiyatri-doc'  => ['ad' => 'Doç. Dr. Kaan Ersoy', 'rol' => 'Psikiyatri', 'hizmet' => 'psikiyatri'],
            'psikiyatri-prof' => ['ad' => 'Prof. Dr. Filiz Tanrıverdi', 'rol' => 'Psikiyatri', 'hizmet' => 'psikiyatri'],
        ];
    }

    return $personeller;
}

/**
 * Belirli bir poliklinikte görevli doktorları döndürür.
 *
 * @return array<string, array{ad: string, rol: string, hizmet: string}>
 */
function poliklinik_doktorlari(string $hizmet): array
{
    $sonuc = [];

    foreach (personeller() as $anahtar => $personel) {
        if ($anahtar === 'farketmez') {
            continue;
        }

        if ((string) ($personel['hizmet'] ?? '') === $hizmet) {
            $sonuc[$anahtar] = $personel;
        }
    }

    return $sonuc;
}

/**
 * 08:30 – 17:30 arası 30 dakikalık saat dilimleri.
 */
function saat_dilimleri(): array
{
    static $dilimler = null;

    if ($dilimler === null) {
        $dilimler = [];
        for ($dakika = 8 * 60 + 30; $dakika <= 17 * 60 + 30; $dakika += 30) {
            $dilimler[] = sprintf('%02d:%02d', intdiv($dakika, 60), $dakika % 60);
        }
    }

    return $dilimler;
}

/**
 * Demo sıfırlamada MySQL'e yüklenen örnek randevular.
 */
function varsayilan_randevular(int $kullaniciId = 0): array
{
    $gun = static function (int $offset): string {
        $tarih = date('Y-m-d', strtotime(($offset >= 0 ? '+' : '') . $offset . ' day'));

        // Pazar kapalı: geçmişteki örnek cumartesiye, diğerleri pazartesiye kayar.
        return hastane_acik_mi($tarih)
            ? $tarih
            : date('Y-m-d', strtotime($tarih . ($offset < 0 ? ' -1 day' : ' +1 day')));
    };

    $tum = [
        1 => [
            ['ad_soyad' => 'Elif Yılmaz',  'telefon' => '0532 418 72 90', 'eposta' => 'elif.yilmaz@ornek.com',  'hizmet' => 'dahiliye',    'tarih' => $gun(0),  'saat' => '10:00', 'personel' => 'ayse',  'durum' => 'onaylandi',  'not' => 'Tansiyon ve şeker takibi için kontrol randevusu.'],
            ['ad_soyad' => 'Mert Kaya',    'telefon' => '0541 226 90 31', 'eposta' => 'mert.kaya@ornek.com',    'hizmet' => 'kardiyoloji', 'tarih' => $gun(0),  'saat' => '11:30', 'personel' => 'burak', 'durum' => 'bekliyor',   'not' => 'Efor sırasında çarpıntı şikâyeti var.'],
            ['ad_soyad' => 'Zeynep Demir', 'telefon' => '0555 903 14 27', 'eposta' => 'zeynep.demir@ornek.com', 'hizmet' => 'dermatoloji', 'tarih' => $gun(0),  'saat' => '14:00', 'personel' => 'onur',  'durum' => 'onaylandi',  'not' => 'Ciltte kaşıntı ve kuruluk şikâyeti bulunuyor.'],
            ['ad_soyad' => 'Can Aydın',    'telefon' => '0533 771 08 64', 'eposta' => 'can.aydin@ornek.com',    'hizmet' => 'ortopedi',    'tarih' => $gun(0),  'saat' => '16:30', 'personel' => 'selin', 'durum' => 'bekliyor',   'not' => 'Sol dizde ağrı; merdiven inerken artıyor.'],
            ['ad_soyad' => 'Selin Arslan', 'telefon' => '0507 342 65 18', 'eposta' => 'selin.arslan@ornek.com', 'hizmet' => 'goz',         'tarih' => $gun(1),  'saat' => '09:30', 'personel' => 'emre',  'durum' => 'onaylandi',  'not' => 'Görme bulanıklığı; gözlük numarası kontrolü yapılacak.'],
            ['ad_soyad' => 'Ahmet Çelik',  'telefon' => '0530 457 91 26', 'eposta' => 'ahmet.celik@ornek.com',  'hizmet' => 'dahiliye',    'tarih' => $gun(-1), 'saat' => '16:00', 'personel' => 'ayse',  'durum' => 'tamamlandi', 'not' => 'Yıllık genel sağlık kontrolü tamamlandı.'],
        ],
        2 => [
            ['ad_soyad' => 'Burak Şahin',  'telefon' => '0538 610 49 52', 'eposta' => 'burak.sahin@ornek.com',  'hizmet' => 'dis',         'tarih' => $gun(1),  'saat' => '12:00', 'personel' => 'merve', 'durum' => 'bekliyor',   'not' => 'Diş eti hassasiyeti ve rutin kontrol muayenesi.'],
            ['ad_soyad' => 'Deniz Koç',    'telefon' => '0546 285 77 03', 'eposta' => 'deniz.koc@ornek.com',    'hizmet' => 'cocuk',       'tarih' => $gun(2),  'saat' => '15:00', 'personel' => 'deniz', 'durum' => 'onaylandi',  'not' => 'Çocuk hastanın rutin gelişim kontrolü.'],
            ['ad_soyad' => 'Ece Yıldız',   'telefon' => '0552 114 36 80', 'eposta' => 'ece.yildiz@ornek.com',   'hizmet' => 'kbb',         'tarih' => $gun(3),  'saat' => '11:00', 'personel' => 'ceren', 'durum' => 'bekliyor',   'not' => 'Tekrarlayan boğaz ağrısı ve burun tıkanıklığı.'],
            ['ad_soyad' => 'Melis Tunç',   'telefon' => '0544 802 13 59', 'eposta' => 'melis.tunc@ornek.com',   'hizmet' => 'kardiyoloji', 'tarih' => $gun(-3), 'saat' => '13:00', 'personel' => 'burak', 'durum' => 'iptal',      'not' => 'Hasta iş programı nedeniyle randevuyu iptal etti.'],
        ],
    ];

    if ($kullaniciId > 0) {
        return $tum[$kullaniciId] ?? [];
    }

    $sonuc = [];
    foreach ($tum as $kid => $liste) {
        foreach ($liste as $r) {
            $r['kullanici_id'] = $kid;
            $sonuc[] = $r;
        }
    }

    return $sonuc;
}

function randevu_satirini_donustur(array $satir): array
{
    return [
        'id'           => (int) ($satir['id'] ?? 0),
        'kullanici_id' => (int) ($satir['kullanici_id'] ?? 0),
        'ad_soyad'     => (string) ($satir['ad_soyad'] ?? ''),
        'telefon'    => (string) ($satir['telefon'] ?? ''),
        'eposta'     => (string) ($satir['eposta'] ?? ''),
        'hizmet'     => (string) ($satir['hizmet'] ?? ''),
        'tarih'      => (string) ($satir['tarih'] ?? ''),
        'saat'       => (string) ($satir['saat'] ?? ''),
        'personel'   => (string) ($satir['personel'] ?? 'farketmez'),
        'durum'      => (string) ($satir['durum'] ?? 'bekliyor'),
        'not'        => (string) ($satir['hasta_notu'] ?? ''),
        'sms'        => (bool) ($satir['sms'] ?? false),
        'olusturma'  => strtotime((string) ($satir['olusturma'] ?? '')) ?: time(),
    ];
}

/**
 * Randevuları MySQL'den okur. Kullanıcı id değeri null ise bütün hesapların
 * kayıtları döner (yönetici).
 *
 * @return array<int, array<string, mixed>>
 */
function randevulari_getir(?int $kullaniciId): array
{
    $sql = 'SELECT `id`, `kullanici_id`, `ad_soyad`, `telefon`, `eposta`, `hizmet`, `tarih`,
                   TIME_FORMAT(`saat`, \'%H:%i\') AS `saat`, `personel`, `durum`,
                   `hasta_notu`, `sms`, `olusturma`
            FROM `randevular`';

    $parametreler = [];
    if ($kullaniciId !== null) {
        $sql .= ' WHERE `kullanici_id` = :kullanici_id';
        $parametreler[':kullanici_id'] = $kullaniciId;
    }

    $sql .= ' ORDER BY `id` ASC';

    $sorgu = baglanti()->prepare($sql);
    $sorgu->execute($parametreler);

    $sonuc = [];
    foreach ($sorgu->fetchAll() as $satir) {
        $sonuc[] = randevu_satirini_donustur($satir);
    }

    return $sonuc;
}

/**
 * Tek bir randevuyu id değerine göre MySQL'den getirir.
 * Kayıt yoksa veya kullanıcıya ait değilse null döndürür.
 */
function randevu_getir(int $id, ?int $kullaniciId): ?array
{
    $sql = 'SELECT `id`, `kullanici_id`, `ad_soyad`, `telefon`, `eposta`, `hizmet`, `tarih`,
                   TIME_FORMAT(`saat`, \'%H:%i\') AS `saat`, `personel`, `durum`,
                   `hasta_notu`, `sms`, `olusturma`
            FROM `randevular`
            WHERE `id` = :id';

    $parametreler = [':id' => $id];
    if ($kullaniciId !== null) {
        $sql .= ' AND `kullanici_id` = :kullanici_id';
        $parametreler[':kullanici_id'] = $kullaniciId;
    }

    $sql .= ' LIMIT 1';

    $sorgu = baglanti()->prepare($sql);
    $sorgu->execute($parametreler);
    $satir = $sorgu->fetch();

    return $satir ? randevu_satirini_donustur($satir) : null;
}

/**
 * Yeni randevuyu MySQL'e ekler ve oluşan id değerini döndürür.
 * Kayıt oturumdaki kullanıcıya bağlanır.
 */
function randevu_ekle(array $veri, int $kullaniciId): int
{
    $sql = 'INSERT INTO `randevular`
                (`kullanici_id`, `ad_soyad`, `telefon`, `eposta`, `hizmet`, `tarih`, `saat`,
                 `personel`, `durum`, `hasta_notu`, `sms`)
            VALUES
                (:kullanici_id, :ad_soyad, :telefon, :eposta, :hizmet, :tarih, :saat,
                 :personel, :durum, :hasta_notu, :sms)';

    $pdo = baglanti();
    $sorgu = $pdo->prepare($sql);
    $sorgu->execute([
        ':kullanici_id' => $kullaniciId,
        ':ad_soyad'     => (string) ($veri['ad_soyad'] ?? ''),
        ':telefon'      => (string) ($veri['telefon'] ?? ''),
        ':eposta'       => (string) ($veri['eposta'] ?? '') !== '' ? (string) $veri['eposta'] : null,
        ':hizmet'       => (string) ($veri['hizmet'] ?? ''),
        ':tarih'        => (string) ($veri['tarih'] ?? ''),
        ':saat'         => (string) ($veri['saat'] ?? ''),
        ':personel'     => (string) ($veri['personel'] ?? 'farketmez'),
        ':durum'        => 'bekliyor',
        ':hasta_notu'   => (string) ($veri['not'] ?? '') !== '' ? (string) $veri['not'] : null,
        ':sms'          => !empty($veri['sms']) ? 1 : 0,
    ]);

    return (int) $pdo->lastInsertId();
}

/**
 * Mevcut randevuyu id değerine göre günceller.
 * Yalnızca kaydın sahibi veya yönetici (null) güncelleme yapabilir.
 */
function randevu_guncelle(int $id, array $veri, ?int $kullaniciId): bool
{
    $mevcut = randevu_getir($id, $kullaniciId);
    if ($mevcut === null) {
        return false;
    }

    $sql = 'UPDATE `randevular`
            SET `ad_soyad` = :ad_soyad,
                `telefon` = :telefon,
                `eposta` = :eposta,
                `hizmet` = :hizmet,
                `tarih` = :tarih,
                `saat` = :saat,
                `personel` = :personel,
                `hasta_notu` = :hasta_notu,
                `sms` = :sms
            WHERE `id` = :id AND `kullanici_id` = :kullanici_id';

    // Sahiplik yukarıda denetlendi; kaydın sahibi güncellemede değişmez.
    $sorgu = baglanti()->prepare($sql);
    $sorgu->execute([
        ':id'           => $id,
        ':kullanici_id' => $mevcut['kullanici_id'],
        ':ad_soyad'     => (string) ($veri['ad_soyad'] ?? ''),
        ':telefon'      => (string) ($veri['telefon'] ?? ''),
        ':eposta'       => (string) ($veri['eposta'] ?? '') !== '' ? (string) $veri['eposta'] : null,
        ':hizmet'       => (string) ($veri['hizmet'] ?? ''),
        ':tarih'        => (string) ($veri['tarih'] ?? ''),
        ':saat'         => (string) ($veri['saat'] ?? ''),
        ':personel'     => (string) ($veri['personel'] ?? 'farketmez'),
        ':hasta_notu'   => (string) ($veri['not'] ?? '') !== '' ? (string) $veri['not'] : null,
        ':sms'          => !empty($veri['sms']) ? 1 : 0,
    ]);

    return true;
}

/**
 * Randevuyu id değerine göre siler.
 * Yalnızca kaydın sahibi veya yönetici (null) silebilir.
 */
function randevu_sil(int $id, ?int $kullaniciId): bool
{
    $mevcut = randevu_getir($id, $kullaniciId);
    if ($mevcut === null) {
        return false;
    }

    $sorgu = baglanti()->prepare(
        'DELETE FROM `randevular` WHERE `id` = :id AND `kullanici_id` = :kullanici_id'
    );
    $sorgu->execute([':id' => $id, ':kullanici_id' => $mevcut['kullanici_id']]);

    return $sorgu->rowCount() > 0;
}

/**
 * Randevunun durumunu günceller.
 * Yalnızca kaydın sahibi veya yönetici (null) güncelleyebilir.
 */
function randevu_durum_guncelle(int $id, string $yeniDurum, ?int $kullaniciId): bool
{
    if (!isset(durumlar()[$yeniDurum])) {
        return false;
    }

    $mevcut = randevu_getir($id, $kullaniciId);
    if ($mevcut === null) {
        return false;
    }

    $sorgu = baglanti()->prepare(
        'UPDATE `randevular`
         SET `durum` = :durum
         WHERE `id` = :id AND `kullanici_id` = :kullanici_id'
    );
    $sorgu->execute([
        ':durum'        => $yeniDurum,
        ':id'           => $id,
        ':kullanici_id' => $mevcut['kullanici_id'],
    ]);

    return $sorgu->rowCount() > 0;
}

/**
 * Demo verilerini yeniden yükler: tabloyu temizler ve örnek kayıtları ekler.
 * İşlem tek bir transaction içinde yapılır; hata olursa geri alınır.
 * Kayıtlar 1'den başlayan sabit id değerleriyle eklenir; böylece örnek
 * SELECT sorgularındaki id = 3 beklentisi korunur.
 *
 * @return int Eklenen kayıt sayısı.
 */
function randevulari_sifirla(): int
{
    $pdo = baglanti();
    $pdo->beginTransaction();

    try {
        $pdo->exec('DELETE FROM `randevular`');

        $sorgu = $pdo->prepare(
            'INSERT INTO `randevular`
                (`id`, `kullanici_id`, `ad_soyad`, `telefon`, `eposta`, `hizmet`, `tarih`, `saat`,
                 `personel`, `durum`, `hasta_notu`, `sms`)
             VALUES
                (:id, :kullanici_id, :ad_soyad, :telefon, :eposta, :hizmet, :tarih, :saat,
                 :personel, :durum, :hasta_notu, :sms)'
        );

        $sayi = 0;
        foreach (varsayilan_randevular() as $randevu) {
            $sayi++;
            $sorgu->execute([
                ':id'           => (int) ($randevu['id'] ?? $sayi),
                ':kullanici_id' => (int) ($randevu['kullanici_id'] ?? 1),
                ':ad_soyad'   => (string) ($randevu['ad_soyad'] ?? ''),
                ':telefon'    => (string) ($randevu['telefon'] ?? ''),
                ':eposta'     => (string) ($randevu['eposta'] ?? '') !== '' ? (string) $randevu['eposta'] : null,
                ':hizmet'     => (string) ($randevu['hizmet'] ?? ''),
                ':tarih'      => (string) ($randevu['tarih'] ?? ''),
                ':saat'       => (string) ($randevu['saat'] ?? ''),
                ':personel'   => (string) ($randevu['personel'] ?? 'farketmez'),
                ':durum'      => (string) ($randevu['durum'] ?? 'bekliyor'),
                ':hasta_notu' => (string) ($randevu['not'] ?? '') !== '' ? (string) $randevu['not'] : null,
                ':sms'        => 0,
            ]);
        }

        $pdo->commit();

        return $sayi;
    } catch (Throwable $hata) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $hata;
    }
}

/* -------------------------------------------------------------------------
 * Bilgi yardımcıları
 * ---------------------------------------------------------------------- */

function hizmet_bilgisi(string $anahtar): array
{
    $hizmetler = hizmetler();

    return $hizmetler[$anahtar] ?? [
        'ad'       => 'Bilinmeyen poliklinik',
        'kisa'     => 'Poliklinik',
        'sure'     => 20,
        'fiyat'    => 0,
        'aciklama' => '',
        'ikon'     => 'stethoscope',
        'renk'     => 'teal',
    ];
}

function durum_bilgisi(string $anahtar): array
{
    $durumlar = durumlar();

    return $durumlar[$anahtar] ?? [
        'ad'   => 'Bilinmiyor',
        'renk' => 'teal',
        'dot'  => '#0f766e',
        'ikon' => 'alert',
    ];
}

function personel_bilgisi(string $anahtar): array
{
    $personeller = personeller();

    return $personeller[$anahtar] ?? $personeller['farketmez'];
}

/**
 * Doktor unvanına göre ücret artış oranını (%) döndürür.
 * Op. Dr. taban ücret, Doç. Dr. +%25, Prof. Dr. +%50.
 */
function doktor_zam_orani(string $personel): int
{
    $doktor = personel_bilgisi($personel);
    $ad = (string) ($doktor['ad'] ?? '');

    if (str_starts_with($ad, 'Prof. Dr.')) {
        return 50;
    }

    if (str_starts_with($ad, 'Doç. Dr.')) {
        return 25;
    }

    return 0;
}

/**
 * Poliklinik taban ücretine seçilen doktorun unvan farkını uygular.
 */
function doktor_ucreti(string $hizmet, string $personel = 'farketmez'): int
{
    $taban = (int) hizmet_bilgisi($hizmet)['fiyat'];
    $oran = doktor_zam_orani($personel);

    return (int) round($taban * (1 + $oran / 100));
}

/* -------------------------------------------------------------------------
 * Biçimlendirme
 * ---------------------------------------------------------------------- */

function e(mixed $deger): string
{
    return htmlspecialchars((string) $deger, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function para_formatla(mixed $tutar): string
{
    return '₺' . number_format((float) $tutar, 0, ',', '.');
}

function turkce_tarih(string $tarih, bool $uzun = false): string
{
    $zaman = strtotime($tarih);

    if ($zaman === false) {
        return $tarih;
    }

    $aylar = [
        1 => 'Ocak', 2 => 'Şubat', 3 => 'Mart', 4 => 'Nisan',
        5 => 'Mayıs', 6 => 'Haziran', 7 => 'Temmuz', 8 => 'Ağustos',
        9 => 'Eylül', 10 => 'Ekim', 11 => 'Kasım', 12 => 'Aralık',
    ];

    $gunler = ['Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi'];

    $metin = (int) date('j', $zaman) . ' ' . $aylar[(int) date('n', $zaman)] . ' ' . date('Y', $zaman);

    if ($uzun) {
        $metin .= ', ' . $gunler[(int) date('w', $zaman)];
    }

    return $metin;
}

function gun_etiketi(string $tarih): string
{
    $bugun = date('Y-m-d');
    $yarin = date('Y-m-d', strtotime('+1 day'));
    $dun = date('Y-m-d', strtotime('-1 day'));

    if ($tarih === $bugun) {
        return 'Bugün';
    }

    if ($tarih === $yarin) {
        return 'Yarın';
    }

    if ($tarih === $dun) {
        return 'Dün';
    }

    $zaman = strtotime($tarih);
    if ($zaman === false) {
        return $tarih;
    }

    $gunler = ['Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi'];

    return $gunler[(int) date('w', $zaman)];
}

function bas_harfler(string $ad): string
{
    $ad = trim(preg_replace('/\s+/u', ' ', $ad) ?? $ad);
    $parcalar = preg_split('/\s+/u', $ad) ?: [];
    $harfler = '';

    foreach (array_slice($parcalar, 0, 2) as $parca) {
        if ($parca === '') {
            continue;
        }
        $harf = mb_substr($parca, 0, 1, 'UTF-8');
        $harf = strtr($harf, [
            'i' => 'İ', 'ı' => 'I', 'ş' => 'Ş', 'ç' => 'Ç',
            'ğ' => 'Ğ', 'ü' => 'Ü', 'ö' => 'Ö',
        ]);
        $harfler .= mb_strtoupper($harf, 'UTF-8');
    }

    return $harfler !== '' ? $harfler : '?';
}

function avatar_rengi(string $ad): string
{
    $tonlar = ['violet', 'rose', 'amber', 'teal', 'blue', 'coral', 'indigo', 'mint'];
    $ozet = abs((int) crc32(mb_strtolower(trim($ad), 'UTF-8')));

    return $tonlar[$ozet % count($tonlar)];
}

/* -------------------------------------------------------------------------
 * Filtreleme, arama ve sıralama
 * ---------------------------------------------------------------------- */

function mevcut_filtreler(): array
{
    $hizmetler = hizmetler();
    $durumlar = durumlar();

    $q = trim((string) ($_GET['q'] ?? ''));
    if (mb_strlen($q, 'UTF-8') > 80) {
        $q = mb_substr($q, 0, 80, 'UTF-8');
    }

    $hizmet = (string) ($_GET['hizmet'] ?? '');
    if (!isset($hizmetler[$hizmet])) {
        $hizmet = '';
    }

    $durum = (string) ($_GET['durum'] ?? '');
    if (!isset($durumlar[$durum])) {
        $durum = '';
    }

    $tarih = (string) ($_GET['tarih'] ?? '');
    if (!tarih_gecerli_mi($tarih)) {
        $tarih = '';
    }

    // Hesap filtresi yalnızca yönetici ekranında kullanılır.
    $hesap = (string) ($_GET['hesap'] ?? '');
    if (!preg_match('/^[1-9]\d{0,9}$/', $hesap)) {
        $hesap = '';
    }

    $sirala = (string) ($_GET['sirala'] ?? 'akilli');
    // Önceden belirlenmiş sıralama seçenekleri (4. hafta)
    $izinliSiralama = [
        'akilli', 'tarih-artan', 'tarih-azalan',
        'id-artan', 'id-azalan', 'isim', 'yeni',
    ];
    if (!in_array($sirala, $izinliSiralama, true)) {
        $sirala = 'akilli';
    }

    $takvim = (string) ($_GET['takvim'] ?? '');
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $takvim)) {
        $takvim = '';
    }

    return [
        'q'       => $q,
        'hizmet'  => $hizmet,
        'durum'   => $durum,
        'tarih'   => $tarih,
        'hesap'   => $hesap,
        'sirala'  => $sirala,
        'takvim'  => $takvim,
    ];
}

function filtre_aktif_mi(array $filtreler): bool
{
    return $filtreler['q'] !== ''
        || $filtreler['hizmet'] !== ''
        || $filtreler['durum'] !== ''
        || $filtreler['tarih'] !== ''
        || $filtreler['hesap'] !== '';
}

function sorgu_olustur(array $filtreler): string
{
    $parametreler = [];

    foreach (['q', 'hizmet', 'durum', 'tarih', 'hesap'] as $anahtar) {
        if (($filtreler[$anahtar] ?? '') !== '') {
            $parametreler[$anahtar] = $filtreler[$anahtar];
        }
    }

    if (($filtreler['sirala'] ?? 'akilli') !== 'akilli') {
        $parametreler['sirala'] = $filtreler['sirala'];
    }

    if (($filtreler['takvim'] ?? '') !== '') {
        $parametreler['takvim'] = $filtreler['takvim'];
    }

    return http_build_query($parametreler);
}

function filtre_url(array $degisiklikler = [], array $kaldir = []): string
{
    $filtreler = mevcut_filtreler();

    foreach ($kaldir as $anahtar) {
        $filtreler[$anahtar] = '';
    }

    foreach ($degisiklikler as $anahtar => $deger) {
        $filtreler[$anahtar] = $deger;
    }

    $sorgu = sorgu_olustur($filtreler);

    return 'index.php' . ($sorgu !== '' ? '?' . $sorgu : '');
}

function filtrele_ve_sirala(array $randevular, array $filtreler): array
{
    $q = trim((string) ($filtreler['q'] ?? ''));
    $hizmet = (string) ($filtreler['hizmet'] ?? '');
    $durum = (string) ($filtreler['durum'] ?? '');
    $tarih = (string) ($filtreler['tarih'] ?? '');
    $hesap = (string) ($filtreler['hesap'] ?? '');

    $sonuc = [];

    foreach ($randevular as $randevu) {
        if ($hesap !== '' && (string) ($randevu['kullanici_id'] ?? '') !== $hesap) {
            continue;
        }

        if ($hizmet !== '' && (string) ($randevu['hizmet'] ?? '') !== $hizmet) {
            continue;
        }

        if ($durum !== '' && (string) ($randevu['durum'] ?? '') !== $durum) {
            continue;
        }

        if ($tarih !== '' && (string) ($randevu['tarih'] ?? '') !== $tarih) {
            continue;
        }

        if ($q !== '') {
            $hizmetBilgi = hizmet_bilgisi((string) ($randevu['hizmet'] ?? ''));
            $personelBilgi = personel_bilgisi((string) ($randevu['personel'] ?? ''));
            $aranan = implode(' ', [
                (string) ($randevu['ad_soyad'] ?? ''),
                (string) ($randevu['telefon'] ?? ''),
                (string) ($randevu['eposta'] ?? ''),
                $hizmetBilgi['ad'],
                $hizmetBilgi['kisa'],
                $personelBilgi['ad'],
                $personelBilgi['rol'],
            ]);

            if (mb_stripos($aranan, $q, 0, 'UTF-8') === false) {
                continue;
            }
        }

        $sonuc[] = $randevu;
    }

    $sirala = (string) ($filtreler['sirala'] ?? 'akilli');

    usort($sonuc, static function (array $a, array $b) use ($sirala): int {
        $zamanA = strtotime(($a['tarih'] ?? '') . ' ' . ($a['saat'] ?? '00:00')) ?: 0;
        $zamanB = strtotime(($b['tarih'] ?? '') . ' ' . ($b['saat'] ?? '00:00')) ?: 0;

        if ($sirala === 'tarih-artan') {
            return $zamanA <=> $zamanB;
        }

        if ($sirala === 'tarih-azalan') {
            return $zamanB <=> $zamanA;
        }

        if ($sirala === 'id-artan') {
            return ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0));
        }

        if ($sirala === 'id-azalan') {
            return ((int) ($b['id'] ?? 0)) <=> ((int) ($a['id'] ?? 0));
        }

        if ($sirala === 'isim') {
            return strcmp(
                mb_strtolower((string) ($a['ad_soyad'] ?? ''), 'UTF-8'),
                mb_strtolower((string) ($b['ad_soyad'] ?? ''), 'UTF-8')
            );
        }

        if ($sirala === 'yeni') {
            return ((int) ($b['olusturma'] ?? 0)) <=> ((int) ($a['olusturma'] ?? 0));
        }

        // Akıllı sıralama: iptaller en sonda, yaklaşanlar önce.
        $iptalA = ($a['durum'] ?? '') === 'iptal';
        $iptalB = ($b['durum'] ?? '') === 'iptal';

        if ($iptalA !== $iptalB) {
            return $iptalA ? 1 : -1;
        }

        $simdi = time();
        $gelecekA = $zamanA >= $simdi;
        $gelecekB = $zamanB >= $simdi;

        if ($gelecekA !== $gelecekB) {
            return $gelecekA ? -1 : 1;
        }

        return $gelecekA ? ($zamanA <=> $zamanB) : ($zamanB <=> $zamanA);
    });

    return $sonuc;
}

function bugunun_randevulari(array $randevular): array
{
    $bugun = date('Y-m-d');
    $sonuc = [];

    foreach ($randevular as $randevu) {
        if ((string) ($randevu['tarih'] ?? '') === $bugun && ($randevu['durum'] ?? '') !== 'iptal') {
            $sonuc[] = $randevu;
        }
    }

    usort($sonuc, static function (array $a, array $b): int {
        return strcmp((string) ($a['saat'] ?? ''), (string) ($b['saat'] ?? ''));
    });

    return $sonuc;
}

function istatistikler(array $randevular): array
{
    $bugun = date('Y-m-d');
    $simdi = time();

    $durumSayilari = [];
    foreach (array_keys(durumlar()) as $anahtar) {
        $durumSayilari[$anahtar] = 0;
    }

    $toplam = count($randevular);
    $bugunSayisi = 0;
    $bugunOnayli = 0;
    $bekleyen = 0;
    $ciro = 0.0;
    $sonraki = null;
    $enYakin = PHP_INT_MAX;

    foreach ($randevular as $randevu) {
        $durum = (string) ($randevu['durum'] ?? '');
        if (isset($durumSayilari[$durum])) {
            $durumSayilari[$durum]++;
        }

        $tarih = (string) ($randevu['tarih'] ?? '');
        $saat = (string) ($randevu['saat'] ?? '00:00');

        if ($durum === 'bekliyor') {
            $bekleyen++;
        }

        if ($tarih === $bugun && $durum !== 'iptal') {
            $bugunSayisi++;
            if ($durum === 'onaylandi') {
                $bugunOnayli++;
            }
        }

        if ($durum !== 'iptal') {
            $ciro += (float) doktor_ucreti(
                (string) ($randevu['hizmet'] ?? ''),
                (string) ($randevu['personel'] ?? 'farketmez')
            );
        }

        if ($durum === 'bekliyor' || $durum === 'onaylandi') {
            $zaman = strtotime($tarih . ' ' . $saat) ?: 0;
            if ($zaman >= $simdi && $zaman < $enYakin) {
                $enYakin = $zaman;
                $sonraki = $randevu;
            }
        }
    }

    $doluluk = (int) round(min(100, ($bugunSayisi / 12) * 100));

    return [
        'toplam'       => $toplam,
        'bugun'        => $bugunSayisi,
        'bugun_onayli' => $bugunOnayli,
        'bekleyen'     => $bekleyen,
        'ciro'         => $ciro,
        'doluluk'      => $doluluk,
        'durumlar'     => $durumSayilari,
        'sonraki'      => $sonraki,
    ];
}

function takvim_verisi(array $randevular, ?string $ayParam = null, ?string $seciliTarih = null): array
{
    $aylar = [
        1 => 'Ocak', 2 => 'Şubat', 3 => 'Mart', 4 => 'Nisan',
        5 => 'Mayıs', 6 => 'Haziran', 7 => 'Temmuz', 8 => 'Ağustos',
        9 => 'Eylül', 10 => 'Ekim', 11 => 'Kasım', 12 => 'Aralık',
    ];

    $temelZaman = null;

    if ($ayParam !== null && preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $ayParam, $eslesme)) {
        $temelZaman = mktime(0, 0, 0, (int) $eslesme[2], 1, (int) $eslesme[1]);
    } elseif ($seciliTarih !== null && tarih_gecerli_mi($seciliTarih)) {
        $temelZaman = strtotime($seciliTarih);
    }

    if ($temelZaman === null) {
        $temelZaman = time();
    }

    $yil = (int) date('Y', $temelZaman);
    $ay = (int) date('n', $temelZaman);

    $ilkGun = mktime(0, 0, 0, $ay, 1, $yil);
    $gunSayisi = (int) date('t', $ilkGun);
    $baslangicBosluk = (int) date('N', $ilkGun) - 1;
    $hucreSayisi = (int) ceil(($baslangicBosluk + $gunSayisi) / 7) * 7;

    $sayilar = [];
    foreach ($randevular as $randevu) {
        if (($randevu['durum'] ?? '') === 'iptal') {
            continue;
        }
        $tarih = (string) ($randevu['tarih'] ?? '');
        if ($tarih !== '') {
            $sayilar[$tarih] = ($sayilar[$tarih] ?? 0) + 1;
        }
    }

    $haftalar = [];
    $hafta = [];

    for ($i = 0; $i < $hucreSayisi; $i++) {
        $zaman = $ilkGun + ($i - $baslangicBosluk) * 86400;
        $tarih = date('Y-m-d', $zaman);

        $hafta[] = [
            'tarih'   => $tarih,
            'gun'     => (int) date('j', $zaman),
            'ayda'    => (int) date('n', $zaman) === $ay,
            'bugun'   => $tarih === date('Y-m-d'),
            'secili'  => $seciliTarih !== null && $tarih === $seciliTarih,
            'sayi'    => $sayilar[$tarih] ?? 0,
        ];

        if (count($hafta) === 7) {
            $haftalar[] = $hafta;
            $hafta = [];
        }
    }

    if ($hafta !== []) {
        $haftalar[] = $hafta;
    }

    return [
        'yil'       => $yil,
        'ay'        => $ay,
        'etiket'    => $aylar[$ay] . ' ' . $yil,
        'onceki'    => date('Y-m', mktime(0, 0, 0, $ay - 1, 1, $yil)),
        'sonraki'   => date('Y-m', mktime(0, 0, 0, $ay + 1, 1, $yil)),
        'bugun_ay'  => date('Y-m'),
        'haftalar'  => $haftalar,
    ];
}

/* -------------------------------------------------------------------------
 * Doğrulama
 * ---------------------------------------------------------------------- */

function tarih_gecerli_mi(string $tarih): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tarih)) {
        return false;
    }

    $nesne = DateTime::createFromFormat('!Y-m-d', $tarih);

    return $nesne instanceof DateTime && $nesne->format('Y-m-d') === $tarih;
}

/**
 * Hastane pazar günleri kapalıdır.
 */
function hastane_acik_mi(string $tarih): bool
{
    return date('N', strtotime($tarih)) !== '7';
}

/**
 * Randevu formunun açılış tarihi: bugün kapalıysa veya son saat geçtiyse sıradaki açık gün.
 */
function ilk_uygun_gun(): string
{
    $saatler = saat_dilimleri();
    $gun = date('H:i') < end($saatler) ? date('Y-m-d') : date('Y-m-d', strtotime('+1 day'));

    return hastane_acik_mi($gun) ? $gun : date('Y-m-d', strtotime($gun . ' +1 day'));
}

/**
 * "11:30" gibi bir saati gün başından itibaren dakikaya çevirir.
 */
function saat_dakika(string $saat): int
{
    [$sa, $dk] = array_map('intval', explode(':', $saat));

    return $sa * 60 + $dk;
}

/**
 * Seçilen saatin uygun olup olmadığını tüm hesapların randevularına bakarak denetler.
 * - Bir doktorun muayeneleri üst üste gelemez. Süre poliklinikten okunur; örneğin
 *   40 dakikalık psikiyatri muayenesi 11:00'de başlarsa 11:30 da doludur.
 * - "Fark etmez" ile alınan randevular da poliklinikteki bir doktoru doldurur.
 * İptal edilen randevular saati doldurmaz.
 *
 * @return string|null Uygun değilse hata mesajı, uygunsa null.
 */
function randevu_cakismasi(string $hizmet, string $personel, string $tarih, string $saat, int $haricId = 0): ?string
{
    $sorgu = baglanti()->prepare(
        "SELECT `personel`, TIME_FORMAT(`saat`, '%H:%i') AS `saat`
         FROM `randevular`
         WHERE `hizmet` = :hizmet
           AND `tarih` = :tarih
           AND `durum` <> 'iptal'
           AND `id` <> :haric_id"
    );
    $sorgu->execute([
        ':hizmet'   => $hizmet,
        ':tarih'    => $tarih,
        ':haric_id' => $haricId,
    ]);

    $sure = (int) hizmet_bilgisi($hizmet)['sure'];
    $baslangic = saat_dakika($saat);
    $doluDoktorlar = [];
    $doktorsuz = [];

    foreach ($sorgu->fetchAll() as $satir) {
        $dakika = saat_dakika((string) $satir['saat']);
        if (abs($dakika - $baslangic) >= $sure) {
            continue;
        }

        if ($satir['personel'] === 'farketmez') {
            $doktorsuz[] = $dakika;
        } else {
            $doluDoktorlar[(string) $satir['personel']] = true;
        }
    }

    if ($personel !== 'farketmez' && isset($doluDoktorlar[$personel])) {
        return personel_bilgisi($personel)['ad'] . ' bu tarih ve saatte dolu. Başka bir saat veya doktor seçin.';
    }

    // Doktoru belli olmayan randevulardan aynı anda en çok kaçı sürüyor?
    $ayniAnda = 0;
    foreach (array_merge([$baslangic], $doktorsuz) as $an) {
        $ayniAnda = max($ayniAnda, count(array_filter(
            $doktorsuz,
            static fn (int $dakika): bool => $dakika <= $an && $an < $dakika + $sure
        )));
    }

    $bosDoktor = count(poliklinik_doktorlari($hizmet)) - count($doluDoktorlar);
    if ($ayniAnda >= $bosDoktor) {
        return 'Bu poliklinikte seçilen saatte boş doktor kalmadı. Lütfen başka bir saat seçin.';
    }

    return null;
}

/**
 * Form verisini doğrular.
 *
 * @param int $haricId Güncelleme sırasında çakışma kontrolünde yok sayılacak kayıt.
 * @return array{veri: array, hatalar: array<string, string>}
 */
function randevu_dogrula(array $girdi, int $haricId = 0): array
{
    $hizmetler = hizmetler();
    $personeller = personeller();

    $adSoyad = trim((string) ($girdi['ad_soyad'] ?? ''));
    $adSoyad = preg_replace('/\s+/u', ' ', $adSoyad) ?? $adSoyad;

    $telefon = trim((string) ($girdi['telefon'] ?? ''));
    $eposta = trim((string) ($girdi['eposta'] ?? ''));
    $hizmet = trim((string) ($girdi['hizmet'] ?? ''));
    $tarih = trim((string) ($girdi['tarih'] ?? ''));
    $saat = trim((string) ($girdi['saat'] ?? ''));
    $personel = trim((string) ($girdi['personel'] ?? 'farketmez'));
    $not = trim((string) ($girdi['not'] ?? ''));
    $sms = isset($girdi['sms']) && (string) $girdi['sms'] === '1';

    // Telefonu 0XXX XXX XX XX biçimine getir.
    $rakamlar = preg_replace('/\D+/', '', $telefon) ?? '';
    if (strlen($rakamlar) === 12 && str_starts_with($rakamlar, '90')) {
        $rakamlar = '0' . substr($rakamlar, 2);
    } elseif (strlen($rakamlar) === 10 && str_starts_with($rakamlar, '5')) {
        $rakamlar = '0' . $rakamlar;
    }

    if (strlen($rakamlar) === 11) {
        $telefon = substr($rakamlar, 0, 4) . ' ' . substr($rakamlar, 4, 3) . ' '
            . substr($rakamlar, 7, 2) . ' ' . substr($rakamlar, 9, 2);
    }

    if (!isset($personeller[$personel])) {
        $personel = 'farketmez';
    }

    $hatalar = [];

    if ($adSoyad === '') {
        $hatalar['ad_soyad'] = 'Ad soyad alanı zorunludur.';
    } elseif (mb_strlen($adSoyad, 'UTF-8') < 3) {
        $hatalar['ad_soyad'] = 'Ad soyad en az 3 karakter olmalıdır.';
    } elseif (mb_strlen($adSoyad, 'UTF-8') > 80) {
        $hatalar['ad_soyad'] = 'Ad soyad en fazla 80 karakter olabilir.';
    } elseif (!preg_match('/^[\p{L}\s.\'-]+$/u', $adSoyad)) {
        $hatalar['ad_soyad'] = 'Ad soyad yalnızca harf, boşluk ve . \' - karakterlerini içerebilir.';
    }

    if ($telefon === '') {
        $hatalar['telefon'] = 'Telefon numarası zorunludur.';
    } elseif (!preg_match('/^0[2-9]\d{9}$/', $rakamlar)) {
        $hatalar['telefon'] = 'Geçerli bir telefon numarası girin. Örn. 0532 418 72 90.';
    }

    if ($eposta !== '' && !filter_var($eposta, FILTER_VALIDATE_EMAIL)) {
        $hatalar['eposta'] = 'Geçerli bir e-posta adresi girin. Örn. ad@ornek.com.';
    }

    if ($hizmet === '') {
        $hatalar['hizmet'] = 'Lütfen bir poliklinik seçin.';
    } elseif (!isset($hizmetler[$hizmet])) {
        $hatalar['hizmet'] = 'Seçilen poliklinik geçersiz.';
    }

    // Seçilen doktor, poliklinikle uyuşmuyorsa "Fark etmez" olarak sıfırla.
    if ($personel !== 'farketmez' && isset($personeller[$personel])) {
        $doktorHizmet = (string) ($personeller[$personel]['hizmet'] ?? '');
        if ($doktorHizmet !== '' && $doktorHizmet !== $hizmet) {
            $personel = 'farketmez';
        }
    }

    if ($tarih === '') {
        $hatalar['tarih'] = 'Randevu tarihi zorunludur.';
    } elseif (!tarih_gecerli_mi($tarih)) {
        $hatalar['tarih'] = 'Geçerli bir tarih seçin.';
    } elseif ($tarih < date('Y-m-d')) {
        $hatalar['tarih'] = 'Geçmiş bir tarihe randevu oluşturulamaz.';
    } elseif ($tarih > date('Y-m-d', strtotime('+1 year'))) {
        $hatalar['tarih'] = 'Randevu en fazla bir yıl sonrası için oluşturulabilir.';
    } elseif (!hastane_acik_mi($tarih)) {
        $hatalar['tarih'] = 'Hastanemiz pazar günleri kapalıdır. Pazartesi – Cumartesi arasında bir gün seçin.';
    }

    if ($saat === '') {
        $hatalar['saat'] = 'Lütfen bir saat dilimi seçin.';
    } elseif (!in_array($saat, saat_dilimleri(), true)) {
        $hatalar['saat'] = 'Seçilen saat dilimi geçersiz.';
    } elseif ($tarih === date('Y-m-d') && strtotime($tarih . ' ' . $saat) <= time()) {
        $hatalar['saat'] = 'Bugün için geçmiş bir saat seçilemez. Lütfen ileri bir saat seçin.';
    }

    if (mb_strlen($not, 'UTF-8') > 500) {
        $hatalar['not'] = 'Hasta notu en fazla 500 karakter olabilir.';
    }

    if (!isset($hatalar['tarih']) && !isset($hatalar['saat']) && $tarih !== '' && $saat !== '') {
        if (isset($hizmetler[$hizmet])) {
            $cakisma = randevu_cakismasi($hizmet, $personel, $tarih, $saat, $haricId);

            if ($cakisma !== null) {
                $hatalar['saat'] = $cakisma;
            }
        }
    }

    return [
        'veri' => [
            'ad_soyad' => $adSoyad,
            'telefon'  => $telefon,
            'eposta'   => $eposta,
            'hizmet'   => $hizmet,
            'tarih'    => $tarih,
            'saat'     => $saat,
            'personel' => $personel,
            'not'      => $not,
            'sms'      => $sms,
        ],
        'hatalar' => $hatalar,
    ];
}

/* -------------------------------------------------------------------------
 * CSRF, flash ve yönlendirme
 * ---------------------------------------------------------------------- */

function csrf_token(): string
{
    oturum_hazirla();

    if (!isset($_SESSION['csrf']) || !is_string($_SESSION['csrf']) || $_SESSION['csrf'] === '') {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

function csrf_dogrula(mixed $token): bool
{
    oturum_hazirla();

    if (!is_string($token) || $token === '' || empty($_SESSION['csrf'])) {
        return false;
    }

    return hash_equals((string) $_SESSION['csrf'], $token);
}

function flash_ekle(string $tip, string $mesaj): void
{
    oturum_hazirla();

    if (!in_array($tip, ['basari', 'hata', 'bilgi'], true)) {
        $tip = 'bilgi';
    }

    if (!isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        $_SESSION['flash'] = [];
    }

    $_SESSION['flash'][] = ['tip' => $tip, 'mesaj' => $mesaj];
}

/**
 * @return array<int, array{tip: string, mesaj: string}>
 */
function flash_mesajlari(): array
{
    oturum_hazirla();

    $mesajlar = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return is_array($mesajlar) ? $mesajlar : [];
}

function yonlendir(string $url): never
{
    if (!headers_sent()) {
        header('Location: ' . $url, true, 302);
    }

    exit;
}

function guvenli_donus(mixed $deger): string
{
    $deger = trim((string) $deger);

    if ($deger === '' || preg_match('/[\r\n]/', $deger)) {
        return 'index.php';
    }

    if (!preg_match('/^(index|ekle)\.php(\?[^\s]*)?(#[A-Za-z0-9_-]+)?$/', $deger)) {
        return 'index.php';
    }

    if (str_contains($deger, '://') || str_contains($deger, '//')) {
        return 'index.php';
    }

    return $deger;
}
