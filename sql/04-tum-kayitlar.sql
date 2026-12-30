-- ===========================================================================
-- Yonca Hastanesi | 04 - TÜM KAYITLARI LİSTELEME (SELECT)
-- ===========================================================================
-- Ön koşul: 02 ve 03 numaralı dosyalar çalıştırılmış olmalı.
-- ===========================================================================

SET NAMES utf8mb4;
USE `yonca_hastanesi`;

SELECT
    `id`,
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

-- Kayıt sayısı özeti
SELECT COUNT(*) AS toplam_kayit FROM `randevular`;
