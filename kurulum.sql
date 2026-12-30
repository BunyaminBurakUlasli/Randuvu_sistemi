-- ---------------------------------------------------------------------------
-- Yonca Hastanesi — Veritabanı Kurulumu (1. – 5. Hafta)
-- ---------------------------------------------------------------------------
-- XAMPP > Apache ve MySQL'i başlatın, phpMyAdmin > SQL sekmesinden bu dosyayı
-- içe aktarın. Alternatif olarak:
--   C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 < kurulum.sql
--
-- 5. hafta: `kullanicilar` tablosu, password_hash() ile saklanan iki test
-- hesabı ve her randevunun bir kullanıcıya bağlanmasını sağlayan
-- `kullanici_id` yabancı anahtarı eklendi.
--
-- Test hesapları:
--   1) ayse@yonca.test  / Ayse123!   (id = 1, 6 kayıt)
--   2) mehmet@yonca.test / Mehmet123! (id = 2, 4 kayıt)
-- Bir hesabı yönetici yapmak için:
--   UPDATE kullanicilar SET rol = 'yonetici' WHERE id = 3;
-- Parolalar bcrypt (password_hash) ile hash'lenmiştir; girişte
-- password_verify() kullanılır.
--
-- Kayıt alanları functions.php içindeki varsayilan_randevular() dizisinden
-- alınmıştır. "not" alanı SQL'de ayrılmış kelime olduğu için `hasta_notu`
-- olarak adlandırılmıştır.
-- ---------------------------------------------------------------------------

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `yonca_hastanesi`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_turkish_ci;

USE `yonca_hastanesi`;

DROP TABLE IF EXISTS `randevular`;
DROP TABLE IF EXISTS `kullanicilar`;

-- ---------------------------------------------------------------------------
-- 5. Hafta: Kullanıcı tablosu
-- ---------------------------------------------------------------------------

CREATE TABLE `kullanicilar` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ad_soyad`    VARCHAR(80)  NOT NULL,
    `eposta`      VARCHAR(120) DEFAULT NULL COMMENT 'İsteğe bağlı giriş e-postası (UNIQUE)',
    `sifre_hash`  VARCHAR(255) NOT NULL COMMENT 'password_hash() çıktısı',
    `rol`         ENUM('kullanici', 'yonetici') NOT NULL DEFAULT 'kullanici' COMMENT 'Yönetici bütün hesapların randevularını yönetir',
    `olusturma`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_eposta` (`eposta`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_turkish_ci;

INSERT INTO `kullanicilar` (`id`, `ad_soyad`, `eposta`, `sifre_hash`) VALUES
    (1, 'Ayşe Yılmaz',  'ayse@yonca.test',   '$2y$10$X8JVi.KPgAc1pkA5UNZTYuWB5Cg/ysfWTGSi5Zh354I/LNVRC3v8a'),
    (2, 'Mehmet Kaya',  'mehmet@yonca.test', '$2y$10$SLRUy7ag55nOnwCUUYqfmOYT2mhgQ8J9xUBU/YPErO8fxYJU2ulCu');

-- ---------------------------------------------------------------------------
-- Randevular tablosu (kayıt sahipliği ile)
-- ---------------------------------------------------------------------------

CREATE TABLE `randevular` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `kullanici_id`  INT UNSIGNED NOT NULL COMMENT 'Kaydın sahibi (kullanicilar.id)',
    `ad_soyad`      VARCHAR(80)  NOT NULL,
    `telefon`       VARCHAR(20)  NOT NULL,
    `eposta`        VARCHAR(120) DEFAULT NULL,
    `hizmet`        VARCHAR(50)  NOT NULL COMMENT 'Poliklinik anahtarı (dahiliye, kardiyoloji, ...)',
    `tarih`         DATE         NOT NULL,
    `saat`          TIME         NOT NULL,
    `personel`      VARCHAR(50)  NOT NULL DEFAULT 'farketmez' COMMENT 'Doktor anahtarı',
    `durum`         ENUM('bekliyor', 'onaylandi', 'tamamlandi', 'iptal') NOT NULL DEFAULT 'bekliyor',
    `hasta_notu`    VARCHAR(500) DEFAULT NULL COMMENT 'Uygulamadaki not alanı',
    `sms`           TINYINT(1)   NOT NULL DEFAULT 0,
    `olusturma`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `fk_randevular_kullanici` (`kullanici_id`),
    INDEX `idx_tarih_saat` (`tarih`, `saat`),
    INDEX `idx_hizmet` (`hizmet`),
    INDEX `idx_durum` (`durum`),
    INDEX `idx_personel` (`personel`),
    CONSTRAINT `fk_randevular_kullanici`
        FOREIGN KEY (`kullanici_id`) REFERENCES `kullanicilar` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_turkish_ci;

-- ---------------------------------------------------------------------------
-- En az üç örnek kayıt (burada uygulamadaki 10 örnek randevunun tamamı)
-- id 1–6 → Ayşe Yılmaz (kullanici_id = 1), id 7–10 → Mehmet Kaya (kullanici_id = 2)
-- id = 3 → Zeynep Demir (1. hafta SELECT örneği korunmuştur)
-- ---------------------------------------------------------------------------

INSERT INTO `randevular`
    (`id`, `kullanici_id`, `ad_soyad`, `telefon`, `eposta`, `hizmet`, `tarih`, `saat`, `personel`, `durum`, `hasta_notu`, `sms`)
VALUES
    (1, 1, 'Elif Yılmaz',  '0532 418 72 90', 'elif.yilmaz@ornek.com',  'dahiliye',    CURDATE(),                          '10:00:00', 'ayse',  'onaylandi',  'Tansiyon ve şeker takibi için kontrol randevusu.', 0),
    (2, 1, 'Mert Kaya',    '0541 226 90 31', 'mert.kaya@ornek.com',    'kardiyoloji', CURDATE(),                          '11:30:00', 'burak', 'bekliyor',   'Efor sırasında çarpıntı şikâyeti var.', 0),
    (3, 1, 'Zeynep Demir', '0555 903 14 27', 'zeynep.demir@ornek.com', 'dermatoloji', CURDATE(),                          '14:00:00', 'onur',  'onaylandi',  'Ciltte kaşıntı ve kuruluk şikâyeti bulunuyor.', 0),
    (4, 1, 'Can Aydın',    '0533 771 08 64', 'can.aydin@ornek.com',    'ortopedi',    CURDATE(),                          '16:30:00', 'selin', 'bekliyor',   'Sol dizde ağrı; merdiven inerken artıyor.', 0),
    (5, 1, 'Selin Arslan', '0507 342 65 18', 'selin.arslan@ornek.com', 'goz',         DATE_ADD(CURDATE(), INTERVAL  1 DAY), '09:30:00', 'emre',  'onaylandi',  'Görme bulanıklığı; gözlük numarası kontrolü yapılacak.', 1),
    (6, 1, 'Ahmet Çelik',  '0530 457 91 26', 'ahmet.celik@ornek.com',  'dahiliye',    DATE_ADD(CURDATE(), INTERVAL -1 DAY), '16:00:00', 'ayse',  'tamamlandi', 'Yıllık genel sağlık kontrolü tamamlandı.', 0),
    (7, 2, 'Burak Şahin',  '0538 610 49 52', 'burak.sahin@ornek.com',  'dis',         DATE_ADD(CURDATE(), INTERVAL  1 DAY), '12:00:00', 'merve', 'bekliyor',   'Diş eti hassasiyeti ve rutin kontrol muayenesi.', 0),
    (8, 2, 'Deniz Koç',    '0546 285 77 03', 'deniz.koc@ornek.com',    'cocuk',       DATE_ADD(CURDATE(), INTERVAL  2 DAY), '15:00:00', 'deniz', 'onaylandi',  'Çocuk hastanın rutin gelişim kontrolü.', 0),
    (9, 2, 'Ece Yıldız',   '0552 114 36 80', 'ece.yildiz@ornek.com',   'kbb',         DATE_ADD(CURDATE(), INTERVAL  3 DAY), '11:00:00', 'ceren', 'bekliyor',   'Tekrarlayan boğaz ağrısı ve burun tıkanıklığı.', 0),
    (10, 2, 'Melis Tunç',  '0544 802 13 59', 'melis.tunc@ornek.com',   'kardiyoloji', DATE_ADD(CURDATE(), INTERVAL -3 DAY), '13:00:00', 'burak', 'iptal',      'Hasta iş programı nedeniyle randevuyu iptal etti.', 0);

-- Hastane pazar günleri kapalı olduğu için pazara denk gelen örnekler kaydırılır.
UPDATE `randevular`
SET `tarih` = IF(`tarih` < CURDATE(), DATE_SUB(`tarih`, INTERVAL 1 DAY), DATE_ADD(`tarih`, INTERVAL 1 DAY))
WHERE DAYOFWEEK(`tarih`) = 1;

-- ---------------------------------------------------------------------------
-- SELECT sorguları: tüm kayıtlar ve belirli bir id değerine sahip kayıt
-- ---------------------------------------------------------------------------

SELECT
    `id`,
    `kullanici_id`,
    `ad_soyad`,
    `telefon`,
    `eposta`,
    `hizmet`,
    `tarih`,
    TIME_FORMAT(`saat`, '%H:%i') AS `saat`,
    `personel`,
    `durum`,
    `hasta_notu`,
    `sms`,
    `olusturma`
FROM `randevular`
ORDER BY `id`;

-- Belirli bir id değerine sahip kaydı listele (örnek: id = 3)
SELECT *
FROM `randevular`
WHERE `id` = 3;

-- Bir kullanıcıya ait kayıtlar (örnek: kullanici_id = 1)
SELECT `id`, `ad_soyad`, `hizmet`, `tarih`, `saat`, `durum`
FROM `randevular`
WHERE `kullanici_id` = 1
ORDER BY `id`;
