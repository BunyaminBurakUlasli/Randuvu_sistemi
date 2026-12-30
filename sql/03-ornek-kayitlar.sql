-- ===========================================================================
-- Yonca Hastanesi | 03 - ÖRNEK KAYITLAR (INSERT)
-- ===========================================================================
-- Ön koşul: 02-tablo-olustur.sql
-- Not: Dosya tekrar çalıştırıldığında örnek veriler sıfırlanır.
-- ===========================================================================

SET NAMES utf8mb4;
USE `yonca_hastanesi`;

TRUNCATE TABLE `randevular`;

INSERT INTO `randevular`
    (`ad_soyad`, `telefon`, `eposta`, `hizmet`, `tarih`, `saat`, `personel`, `durum`, `hasta_notu`, `sms`)
VALUES
    ('Elif Yılmaz',  '0532 418 72 90', 'elif.yilmaz@ornek.com',  'dahiliye',    CURDATE(),                          '10:00:00', 'ayse',        'onaylandi',  'Tansiyon ve şeker takibi için kontrol randevusu.', 0),
    ('Mert Kaya',    '0541 226 90 31', 'mert.kaya@ornek.com',    'kardiyoloji', CURDATE(),                          '11:30:00', 'burak',       'bekliyor',   'Efor sırasında çarpıntı şikâyeti var.', 0),
    ('Zeynep Demir', '0555 903 14 27', 'zeynep.demir@ornek.com', 'dermatoloji', CURDATE(),                          '14:00:00', 'onur',        'onaylandi',  'Ciltte kaşıntı ve kuruluk şikâyeti bulunuyor.', 0),
    ('Can Aydın',    '0533 771 08 64', 'can.aydin@ornek.com',    'ortopedi',    CURDATE(),                          '16:30:00', 'selin',       'bekliyor',   'Sol dizde ağrı; merdiven inerken artıyor.', 0),
    ('Selin Arslan', '0507 342 65 18', 'selin.arslan@ornek.com', 'goz',         DATE_ADD(CURDATE(), INTERVAL  1 DAY), '09:30:00', 'emre',        'onaylandi',  'Görme bulanıklığı; gözlük numarası kontrolü yapılacak.', 1),
    ('Burak Şahin',  '0538 610 49 52', 'burak.sahin@ornek.com',  'dis',         DATE_ADD(CURDATE(), INTERVAL  1 DAY), '12:00:00', 'merve',       'bekliyor',   'Diş eti hassasiyeti ve rutin kontrol muayenesi.', 0),
    ('Deniz Koç',    '0546 285 77 03', 'deniz.koc@ornek.com',    'cocuk',       DATE_ADD(CURDATE(), INTERVAL  2 DAY), '15:00:00', 'deniz',       'onaylandi',  'Çocuk hastanın rutin gelişim kontrolü.', 0),
    ('Ece Yıldız',   '0552 114 36 80', 'ece.yildiz@ornek.com',   'kbb',         DATE_ADD(CURDATE(), INTERVAL  3 DAY), '11:00:00', 'ceren',       'bekliyor',   'Tekrarlayan boğaz ağrısı ve burun tıkanıklığı.', 0),
    ('Ahmet Çelik',  '0530 457 91 26', 'ahmet.celik@ornek.com',  'dahiliye',    DATE_ADD(CURDATE(), INTERVAL -1 DAY), '16:00:00', 'ayse',        'tamamlandi', 'Yıllık genel sağlık kontrolü tamamlandı.', 0),
    ('Melis Tunç',   '0544 802 13 59', 'melis.tunc@ornek.com',   'kardiyoloji', DATE_ADD(CURDATE(), INTERVAL -3 DAY), '13:00:00', 'burak',       'iptal',      'Hasta iş programı nedeniyle randevuyu iptal etti.', 0);

-- Kontrol: 10 kayıt eklenmiş olmalı
SELECT COUNT(*) AS kayit_sayisi FROM `randevular`;
