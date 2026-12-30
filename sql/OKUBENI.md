# SQL Kodları — Sınıflandırılmış Dosyalar

`kurulum.sql` dosyası olduğu gibi korunmuştur. Bu klasör, aynı SQL kodlarının
konularına göre ayrı dosyalara bölünmüş hâlidir.

## Çalıştırma sırası

| No | Dosya | Konu |
|---|---|---|
| 01 | `01-veritabani-olustur.sql` | Veritabanı oluşturma |
| 02 | `02-tablo-olustur.sql` | Tablo oluşturma |
| 03 | `03-ornek-kayitlar.sql` | Örnek kayıt ekleme (INSERT) |
| 04 | `04-tum-kayitlar.sql` | Tüm kayıtları listeleme (SELECT) |
| 05 | `05-id-ile-sorgu.sql` | Belirli id ile sorgulama (SELECT ... WHERE) |
| 06 | `06-kayit-guncelle.sql` | Kayıt güncelleme (UPDATE) — isteğe bağlı |
| 07 | `07-kayit-sil.sql` | Kayıt silme (DELETE) — isteğe bağlı |
| 08 | `08-temizlik.sql` | Tablo/veritabanı silme (DROP) — dikkat |

## Notlar

- Dosyalar sırayla çalıştırılmalıdır; 03 ve sonrası için 02 ile oluşturulan tablo gerekir.
- `03-ornek-kayitlar.sql` çalıştırıldığında tablo önce `TRUNCATE` edilir, böylece kayıtlar çoğalmaz.
- `06`, `07` ve `08` numaralı dosyalar mevcut veriyi değiştirir/siler; dikkatli kullanılmalıdır.
- Tüm dosyalar phpMyAdmin > SQL sekmesinden veya `mysql.exe` ile çalıştırılabilir.
- Aynı kodların tek dosyalık sürümü proje kökündeki `kurulum.sql` dosyasındadır.
- Kodların açıklamalı ve sınıflandırılmış Word sürümü: `SQL_Kodlari_Siniflandirilmis.docx`.
