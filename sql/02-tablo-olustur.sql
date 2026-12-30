-- ===========================================================================
-- Yonca Hastanesi | 02 - TABLO OLUŞTURMA
-- ===========================================================================
-- Ön koşul: 01-veritabani-olustur.sql
-- Tablo yeniden oluşturulacağı için önce DROP TABLE çalıştırılır.
-- ===========================================================================

SET NAMES utf8mb4;
USE `yonca_hastanesi`;

DROP TABLE IF EXISTS `randevular`;

CREATE TABLE `randevular` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ad_soyad`    VARCHAR(80)  NOT NULL,
    `telefon`     VARCHAR(20)  NOT NULL,
    `eposta`      VARCHAR(120) DEFAULT NULL,
    `hizmet`      VARCHAR(50)  NOT NULL COMMENT 'Poliklinik anahtarı (dahiliye, kardiyoloji, ...)',
    `tarih`       DATE         NOT NULL,
    `saat`        TIME         NOT NULL,
    `personel`    VARCHAR(50)  NOT NULL DEFAULT 'farketmez' COMMENT 'Doktor anahtarı',
    `durum`       ENUM('bekliyor', 'onaylandi', 'tamamlandi', 'iptal') NOT NULL DEFAULT 'bekliyor',
    `hasta_notu`  VARCHAR(500) DEFAULT NULL COMMENT 'Uygulamadaki not alanı',
    `sms`         TINYINT(1)   NOT NULL DEFAULT 0,
    `olusturma`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_tarih_saat` (`tarih`, `saat`),
    INDEX `idx_hizmet` (`hizmet`),
    INDEX `idx_durum` (`durum`),
    INDEX `idx_personel` (`personel`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_turkish_ci;

-- Kontrol
SHOW TABLES;
DESCRIBE `randevular`;
