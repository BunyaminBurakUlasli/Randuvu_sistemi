-- ===========================================================================
-- Yonca Hastanesi | 06 - KAYIT GÜNCELLEME (UPDATE)  [isteğe bağlı]
-- ===========================================================================
-- Örnek: id = 2 olan randevunun durumunu "onaylandi" yapar.
-- DİKKAT: Bu sorgu mevcut veriyi değiştirir.
-- ===========================================================================

SET NAMES utf8mb4;
USE `yonca_hastanesi`;

UPDATE `randevular`
SET `durum` = 'onaylandi'
WHERE `id` = 2;

-- Güncellenen kaydı kontrol et
SELECT `id`, `ad_soyad`, `durum`
FROM `randevular`
WHERE `id` = 2;
