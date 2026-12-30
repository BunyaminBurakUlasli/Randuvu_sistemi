-- ===========================================================================
-- Yonca Hastanesi | 05 - BELİRLİ BİR ID İLE SORGU (SELECT ... WHERE)
-- ===========================================================================
-- Ön koşul: 02 ve 03 numaralı dosyalar çalıştırılmış olmalı.
-- ===========================================================================

SET NAMES utf8mb4;
USE `yonca_hastanesi`;

-- id = 3 olan kaydı getir
SELECT *
FROM `randevular`
WHERE `id` = 3;

-- Farklı bir kaydı denemek için aşağıdaki satırı açabilirsiniz:
-- SELECT * FROM `randevular` WHERE `id` = 1;
