-- ===========================================================================
-- Yonca Hastanesi | 07 - KAYIT SİLME (DELETE)  [isteğe bağlı]
-- ===========================================================================
-- Örnek: id = 10 olan randevuyu siler.
-- DİKKAT: Silinen kayıt geri alınamaz.
-- ===========================================================================

SET NAMES utf8mb4;
USE `yonca_hastanesi`;

DELETE FROM `randevular`
WHERE `id` = 10;

-- Kalan kayıt sayısını kontrol et
SELECT COUNT(*) AS kalan_kayit FROM `randevular`;
