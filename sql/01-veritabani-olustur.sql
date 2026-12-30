-- ===========================================================================
-- Yonca Hastanesi | 01 - VERİTABANI OLUŞTURMA
-- ===========================================================================
-- Çalıştırma sırası: 01 -> 02 -> 03 -> 04 / 05
-- phpMyAdmin > SQL sekmesi veya mysql.exe ile çalıştırılabilir.
-- ===========================================================================

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `yonca_hastanesi`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_turkish_ci;

USE `yonca_hastanesi`;

-- Kontrol: aktif veritabanı yonca_hastanesi olmalı
SELECT DATABASE() AS aktif_veritabani;
