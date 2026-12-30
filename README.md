# Yonca Hastanesi — Hastane Randevu Yönetim Sistemi

Hastaların kendi hesaplarıyla randevu aldığı, yöneticinin bu talepleri onayladığı PHP + MySQL tabanlı randevu sistemi. Framework ve hazır kütüphane kullanılmadan, düz PHP ile yazılmıştır..

![Yönetici paneli: onay bekleyen randevu uyarısı ve bütün randevular](ekran-goruntuleri/23-yonetici-onay.png)

| | |
|---|---|
| **Ders** | İnternet Programcılığı I (PHP) |
| **Çalışma biçimi** | Bireysel |
| **Hazırlayan** | Bünyamin Burak Ulaşlı |
| **Öğrenci no** | 254309049 |
| **Teknoloji** | PHP 8, MySQL / MariaDB (PDO), HTML5, CSS3, JavaScript |
| **Ortam** | XAMPP (PHP 8.2.12, MariaDB 10.4.32) |

## İçindekiler

1. [Özellikler](#1-özellikler)
2. [Randevu akışı ve yetkiler](#2-randevu-akışı-ve-yetkiler)
3. [Ekran görüntüleri](#3-ekran-görüntüleri)
4. [Kurulum](#4-kurulum)
5. [Kullanım](#5-kullanım)
6. [Randevu kuralları](#6-randevu-kuralları)
7. [Proje yapısı](#7-proje-yapısı)
8. [Veritabanı](#8-veritabanı)
9. [Güvenlik](#9-güvenlik)
10. [Testler](#10-testler)
11. [Ders gereksinimleri](#11-ders-gereksinimleri)
12. [Bilinen sınırlar](#12-bilinen-sınırlar)
13. [Yapay zekâ kullanım açıklaması](#13-yapay-zekâ-kullanım-açıklaması)
14. [Teslim kontrol listesi](#14-teslim-kontrol-listesi)

---

## 1. Özellikler

**Hasta**

- Ad soyad ve şifreyle hesap açar. E-posta isteğe bağlıdır.
- Kendi adına randevu alır; poliklinik, doktor, gün ve saati seçer.
- Randevusunun onay durumunu izler, değiştirir veya iptal eder.

**Yönetici**

- Bütün hesapların randevularını tek listede görür, hesaba göre süzer.
- Bekleyen talepler için uyarı alır; randevuları onaylar, tamamlar, düzenler, iptal eder veya siler.
- Toplam randevu, günlük doluluk ve tahmini gelir göstergelerini izler.

**Genel**

- 14 poliklinik ve 42 doktor (her poliklinikte bir Op. Dr., bir Doç. Dr., bir Prof. Dr.)
- Muayene süresini dikkate alan doktor çakışma kontrolü
- Kelimeyle arama; poliklinik, durum ve tarih filtreleri; yedi sıralama seçeneği
- Aylık takvim, durum grafiği ve form doldurulurken güncellenen randevu özeti
- Açık ve koyu tema; seçim tarayıcıda hatırlanır
- Telefon ve tablet uyumlu görünüm, yazdırma düzeni
- Klavye odağı, `aria-*` etiketleri ve `prefers-reduced-motion` desteği

---

## 2. Randevu akışı ve yetkiler

```mermaid
stateDiagram-v2
    [*] --> Bekliyor: Randevu alınır
    Bekliyor --> Onaylandı: Yönetici onaylar
    Onaylandı --> Bekliyor: Hasta gün, saat, doktor veya polikliniği değiştirir
    Onaylandı --> Tamamlandı: Yönetici tamamlar
    Bekliyor --> İptal: Hasta veya yönetici iptal eder
    Onaylandı --> İptal: Hasta veya yönetici iptal eder
```

Hasta ve yönetici aynı kaydı görür. Yönetici onayladığında, hasta sayfasını yenileyince randevusu “Onaylandı” olarak görünür.

| İşlem | Hasta | Yönetici |
|---|---|---|
| Randevu alma | Yalnızca kendi adına | Herkes için |
| Listeleme | Yalnızca kendi kayıtları | Bütün hesaplar |
| Onaylama ve tamamlama | — | ✓ |
| Düzenleme | Saati geçmemiş, bekleyen veya onaylı kendi randevusu | ✓ |
| İptal | Saati geçmemiş, bekleyen veya onaylı kendi randevusu | Bekleyen ve onaylı randevular |
| Silme | — | ✓ |
| Örnek verileri sıfırlama | — | ✓ |

Yetkiler `functions.php` içindeki `randevu_izinleri()` fonksiyonunda tanımlıdır. Hem düğmelerin görünürlüğü hem de sunucudaki denetim bu fonksiyonu kullanır.

---

## 3. Ekran görüntüleri

| Giriş | Hasta paneli |
|---|---|
| ![Giriş ekranı](ekran-goruntuleri/19-giris-ekrani.png) | ![Hastanın kendi randevuları ve onay durumları](ekran-goruntuleri/20-hasta-paneli.png) |

| Randevu formu | Pazar günü kontrolü |
|---|---|
| ![Randevu formu ve canlı özet](ekran-goruntuleri/21-randevu-formu.png) | ![Pazar seçilince saatlerin kapanması](ekran-goruntuleri/22-pazar-kapali.png) |

| Koyu tema | Telefon |
|---|---|
| ![Koyu temada yönetici ana sayfası](ekran-goruntuleri/24-koyu-tema.png) | <img src="ekran-goruntuleri/25-mobil.png" alt="Telefonda randevu listesi" width="260"> |

Görüntülerdeki kişiler ve telefon numaraları örnektir. `01`–`18` numaralı dosyalar projenin önceki haftalarına aittir.

---

## 4. Kurulum

### Gereksinimler

- XAMPP: Apache, MySQL/MariaDB ve PHP 8.0 veya üzeri
- `pdo_mysql` ve `mbstring` eklentileri (XAMPP'ta açık gelir)
- Güncel bir tarayıcı

### Adımlar

1. Projeyi `htdocs` klasörüne indirin. ZIP olarak indirdiyseniz klasörün adını `Randuvu_sistemi` yapın.

   ```powershell
   cd C:\xampp\htdocs
   git clone https://github.com/BunyaminBurakUlasli/Randuvu_sistemi.git
   ```

2. XAMPP Control Panel'den **Apache** ve **MySQL**'i başlatın.

3. Veritabanını kurun. `http://localhost/phpmyadmin` adresinde **İçe Aktar** sekmesinden `kurulum.sql` dosyasını seçin veya komut satırını kullanın:

   ```powershell
   cmd /c '"C:\xampp\mysql\bin\mysql.exe" -u root --default-character-set=utf8mb4 < "C:\xampp\htdocs\Randuvu_sistemi\kurulum.sql"'
   ```

   > **Dikkat:** `kurulum.sql`, `kullanicilar` ve `randevular` tablolarını silip baştan oluşturur. Kullanılan bir sistemde yeniden çalıştırırsanız bütün hesaplar ve randevular silinir.

4. `http://localhost/Randuvu_sistemi/` adresini açın.

### Yönetici hesabı oluşturma

Kurulumla gelen hesapların ikisi de hastadır, hazır yönetici hesabı yoktur.

1. Giriş ekranında **İlk kez geliyorum** bölümünden bir hesap açın.
2. phpMyAdmin'in SQL sekmesinde bu hesabı yönetici yapın:

   ```sql
   UPDATE yonca_hastanesi.kullanicilar
   SET rol = 'yonetici'
   WHERE ad_soyad = 'Ad Soyadınız';
   ```

3. Sayfayı yenileyin. Yeniden giriş yapmak gerekmez, çünkü rol her istekte veritabanından okunur.

### Örnek hasta hesapları

| Ad soyad | E-posta | Şifre | Randevu |
|---|---|---|---|
| Ayşe Yılmaz | `ayse@yonca.test` | `Ayse123!` | 6 |
| Mehmet Kaya | `mehmet@yonca.test` | `Mehmet123!` | 4 |

Bu bilgiler giriş ekranındaki “Test hesapları” bölümünde de yazar. Sistemi gerçek kullanıma açmadan önce hesapları ve bu bölümü kaldırın.

### Bağlantı ayarları

Varsayılan ayarlar XAMPP'a göredir: `127.0.0.1:3306`, kullanıcı `root`, boş şifre. Farklı bir sunucu için `baglanti.php` içindeki `YONCA_DB_*` sabitlerini değiştirin. Gerçek bir sunucunun şifresini herkese açık bir depoya yüklemeyin.

---

## 5. Kullanım

**Hasta olarak randevu alma**

1. Hesabınıza girin ve **Randevu oluştur** düğmesine basın.
2. Telefonunuzu kontrol edin, polikliniği seçin.
3. Gün, saat ve isterseniz doktor seçin. “Fark etmez” derseniz o poliklinikteki boş bir doktor yeterlidir.
4. Sağdaki özeti kontrol edip formu gönderin. Randevu listenize “Bekliyor” olarak düşer.

**Yönetici olarak onaylama**

1. Listenin üstündeki uyarıdan **Bekleyenleri göster** düğmesine basın.
2. Satırdaki ✓ simgesiyle onaylayın.
3. Aynı satırdan randevunun ayrıntısını açabilir, düzenleyebilir, iptal edebilir veya silebilirsiniz.

**Arama ve filtreleme**

- Arama kutusu hasta adı, telefon, e-posta, poliklinik ve doktor adında arar.
- Filtreler birlikte çalışır ve adres çubuğunda saklanır. Seçili filtreler tek tek kaldırılabilir.
- Takvimde bir güne tıklamak o günün randevularını listeler.
- Sıralama seçenekleri: akıllı, tarih (artan/azalan), id (artan/azalan), isim ve en yeni.

---

## 6. Randevu kuralları

| Konu | Kural |
|---|---|
| Çalışma günleri | Pazartesi – Cumartesi. Pazar günü seçilince saatler kapanır, sunucu da kaydı reddeder. |
| Saatler | 08:30 – 17:30 arasında 30 dakikalık başlangıç saatleri |
| Tarih aralığı | Bugünden itibaren en fazla bir yıl; geçmiş gün ve saat seçilemez |
| Doktor çakışması | Bir doktorun muayeneleri üst üste gelemez. Kontrol bütün hesaplardaki randevulara bakar. |
| Muayene süresi | Süre poliklinikten okunur. Psikiyatri 40 dakikadır; 11:00'de randevusu olan doktora 10:30 ve 11:30 için randevu verilmez. |
| “Fark etmez” | Doktoru seçilmemiş randevular da kapasiteden düşer. Boş doktor kalmadıysa saat dolu sayılır. |
| Hasta çakışması | Hasta, kendi randevularıyla üst üste gelen ikinci bir randevu alamaz. |
| İptal | İptal edilen randevunun saati başka hastalara açılır. |
| Ad soyad | 3–80 karakter; harf, boşluk, nokta, kesme işareti ve tire |
| Telefon | Zorunlu, 11 haneli, `0` ile başlar |
| Hasta notu | En fazla 500 karakter |

### Poliklinikler ve ücretler

| Poliklinik | Süre | Taban ücret | | Poliklinik | Süre | Taban ücret |
|---|---|---|---|---|---|---|
| Dahiliye | 20 dk | ₺450 | | KBB | 20 dk | ₺500 |
| Kardiyoloji | 25 dk | ₺650 | | Nöroloji | 25 dk | ₺600 |
| Ortopedi | 25 dk | ₺600 | | Üroloji | 20 dk | ₺550 |
| Göz | 20 dk | ₺500 | | Kadın Doğum | 25 dk | ₺650 |
| Diş | 30 dk | ₺550 | | Fizik Tedavi | 30 dk | ₺600 |
| Dermatoloji | 20 dk | ₺500 | | Göğüs | 20 dk | ₺550 |
| Çocuk Sağlığı | 20 dk | ₺450 | | Psikiyatri | 40 dk | ₺700 |

Op. Dr. ve “Fark etmez” seçiminde taban ücret geçerlidir. Doç. Dr. için %25, Prof. Dr. için %50 eklenir.

---

## 7. Proje yapısı

```text
Randuvu_sistemi/
├── giris.php          Giriş ve hesap açma
├── cikis.php          Oturumu kapatma
├── index.php          Hasta ve yönetici paneli: liste, filtre, takvim, istatistik
├── ekle.php           Yeni randevu formu
├── duzenle.php        Randevu düzenleme
├── durum.php          Onaylama, tamamlama, iptal
├── sil.php            Silme (yalnızca yönetici)
├── sifirla.php        Örnek verileri geri yükleme (yalnızca yönetici)
├── functions.php      Oturum, yetki, doğrulama, sorgu ve biçimlendirme fonksiyonları
├── baglanti.php       PDO bağlantısı
├── kurulum.sql        Veritabanı şeması ve örnek veriler
├── includes/
│   ├── header.php     Sayfa başı, üst menü, bildirimler
│   ├── footer.php     Alt bilgi ve açılır pencereler
│   └── icons.php      SVG simgeler
├── assets/
│   ├── css/style.css  Genel stiller, açık ve koyu tema değişkenleri
│   ├── css/giris.css  Giriş ekranı stilleri
│   ├── js/app.js      Menü, açılır pencere, tema ve form etkileşimleri
│   └── img/favicon.svg
├── sql/               1. hafta SQL alıştırmaları
├── raporlar/          Haftalık çalışma raporları (Word)
└── ekran-goruntuleri/
```

`sql/` klasörü 1. haftanın konu konu ayrılmış alıştırmalarıdır ve hesap tablosunu içermez. **Kurulum için yalnızca `kurulum.sql` dosyasını kullanın.**

### Öne çıkan fonksiyonlar

| Fonksiyon | Görevi |
|---|---|
| `randevu_dogrula()` | Form alanlarını ve randevu kurallarını denetler |
| `randevu_cakismasi()` | Muayene süresine göre doktor ve poliklinik doluluğunu denetler |
| `randevu_izinleri()` | Role ve duruma göre izin verilen işlemleri belirler |
| `kayit_kapsami()` | Sorguların tek hesapla mı, bütün hesaplarla mı çalışacağını belirler |
| `filtrele_ve_sirala()` | Arama, filtre ve sıralamayı uygular |
| `istatistikler()` | Panel göstergelerini hesaplar |

---

## 8. Veritabanı

Veritabanı adı `yonca_hastanesi`, karakter kümesi `utf8mb4_turkish_ci`.

```mermaid
erDiagram
    kullanicilar ||--o{ randevular : "sahibidir"
    kullanicilar {
        int id PK
        varchar ad_soyad
        varchar eposta UK "boş olabilir"
        varchar sifre_hash
        enum rol "kullanici, yonetici"
        datetime olusturma
    }
    randevular {
        int id PK
        int kullanici_id FK
        varchar ad_soyad
        varchar telefon
        varchar eposta "boş olabilir"
        varchar hizmet "poliklinik anahtarı"
        date tarih
        time saat
        varchar personel "doktor anahtarı"
        enum durum "bekliyor, onaylandi, tamamlandi, iptal"
        varchar hasta_notu "boş olabilir"
        tinyint sms
        datetime olusturma
    }
```

- `rol` alanındaki `kullanici` değeri hasta hesabını gösterir.
- Bir hesap silinirse randevuları da silinir (`ON DELETE CASCADE`).
- Poliklinik ve doktor bilgileri veritabanında değil, `functions.php` içindeki `hizmetler()` ve `personeller()` dizilerinde tutulur.

---

## 9. Güvenlik

- **Şifreler** `password_hash()` ile özetlenir, `password_verify()` ile doğrulanır.
- **SQL enjeksiyonu:** Kullanıcıdan gelen değerler PDO hazırlanan sorgularıyla, parametre olarak gönderilir.
- **XSS:** Kullanıcı metinleri `htmlspecialchars()` kullanan `e()` fonksiyonuyla basılır.
- **CSRF:** Formla yapılan bütün yazma işlemleri oturuma özel anahtarla doğrulanır ve yalnızca `POST` kabul eder.
- **Yetki:** Kayıt sahipliği ve rol sunucuda denetlenir. Hesap açarken gönderilen `rol` değeri dikkate alınmaz.
- **Oturum:** Girişte oturum kimliği yenilenir. Çerez `HttpOnly` ve `SameSite=Lax` olarak ayarlanır, HTTPS'te `Secure` eklenir.
- **Yönlendirme:** Dönüş adresi yalnızca `index.php` ve `ekle.php` olabilir.

---

## 10. Testler

Güncel sürüm, temiz bir veritabanında HTTP istekleriyle çalışan 55 otomatik kontrolden geçirildi ve hepsi başarılı oldu. Testler PHP 8.3 ve MariaDB 10.11 ile, projenin bir kopyasında yapıldı. Test betiği bu depoda yer almaz.

| Alan | Denenen durumlar |
|---|---|
| Hesap | E-postasız kayıt, yanlış şifre, kısa veya eşleşmeyen şifre, aynı adla ikinci kayıt, girişsiz erişim, çıkış |
| Onay akışı | Hasta talebi “Bekliyor” olur, yönetici onayı iki tarafta görünür, saat değişince yeniden onay gerekir, not değişince onay korunur |
| Yetki | Hasta onaylayamaz, silemez, başkasının kaydına dokunamaz, başkası adına randevu alamaz, veri sıfırlayamaz |
| Çakışma | Aynı doktor ve saat (farklı hesaplardan), 40 dakikalık psikiyatri muayenesi, “Fark etmez” kapasitesi, iptal edilen saatin açılması |
| Doğrulama | Boş form, geçersiz telefon ve e-posta, pazar günü, geçmiş tarih, bir yıldan uzak tarih |
| Güvenlik | Geçersiz CSRF anahtarı, `GET` ile silme, betik ve SQL enjeksiyonu denemeleri |
| Liste | Arama, durum filtresi, birlikte filtreleme, sıralama, boş sonuç |

Ayrıca hasta ve yönetici akışı tarayıcıda baştan sona denendi, koyu temada yazıların kontrastı WCAG AA ölçütüyle ölçüldü.

---

## 11. Ders gereksinimleri

| Gereksinim | Karşılığı |
|---|---|
| Kayıtların PHP ile listelenmesi | `index.php`, `foreach` ile tablo satırları |
| POST ile kayıt ekleme | `ekle.php` |
| Kayıt düzenleme | `duzenle.php`, PDO `UPDATE` |
| Kayıt silme | `sil.php`, `POST` + CSRF |
| Sunucu tarafında doğrulama | `randevu_dogrula()` |
| Arama, filtreleme ve sıralama | `mevcut_filtreler()`, `filtrele_ve_sirala()` |
| Özet bilgiler | `istatistikler()` |
| Güvenli çıktı | `e()` / `htmlspecialchars()` |
| PDO ile MySQL | `baglanti.php`, hazırlanan sorgular |
| Kullanıcı girişi ve oturum | `giris.php`, `cikis.php`, `$_SESSION` |
| Kayıt sahipliği ve rol | `kullanici_id`, `rol`, `kayit_kapsami()`, `randevu_izinleri()` |

### Gelişim süreci

| Aşama | Kazanım | Rapor |
|---|---|---|
| İlk sürüm (Kasım) | Oturumda tutulan kayıtlarla listeleme, ekleme, silme ve filtreleme | — |
| 1. hafta | Tablo tasarımı, örnek kayıtlar ve SELECT sorguları | [03.12.2026](raporlar/1.Hafta_03.12.2026.docx), [SQL kodları](raporlar/SQL_Kodlari_Siniflandirilmis.docx) |
| 2. hafta | PDO bağlantısı, veritabanından listeleme ve ekleme | [10.12.2026](raporlar/2.Hafta_10.12.2026.docx) |
| 3. hafta | Kayıt düzenleme ve silme | [16.12.2026](raporlar/3.Hafta_16.12.2026.docx) |
| 4. hafta | Arama, filtreleme ve sıralama | [24.12.2026](raporlar/4.Hafta_24.12.2026.docx) |
| 5. hafta | Giriş, oturum ve kayıt sahipliği | [29.12.2026](raporlar/5.Hafta_29.12.2026.docx) |
| Güncel sürüm | Hesap açma, hasta ve yönetici rolleri, onay akışı, süreye göre çakışma kontrolü, pazar kapalı kuralı, koyu tema | — |

---

## 12. Bilinen sınırlar

- Şifre değiştirme ve şifre sıfırlama ekranı yoktur.
- Aynı ad soyada sahip iki kişi ayrı hesap açamaz.
- Yönetici atama yalnızca veritabanından yapılır.
- SMS tercihi kaydedilir ama mesaj gönderilmez.
- Resmî tatiller tanımlı değildir, yalnızca pazar günleri kapalıdır.
- Son randevu 17:30'da başlar; muayene bu saatten sonra biter.
- Yönetici, günü gelmemiş bir randevuyu da “Tamamlandı” olarak işaretleyebilir.
- Aramada `ı` ve `I` harfleri eşleşmez; “ışık” araması “Işık” soyadını bulmaz.
- Art arda hatalı giriş denemelerine sınır konmamıştır.

---

## 13. Yapay zekâ kullanım açıklaması

Bu bölüm, ödev duyurusundaki “Kural 4 — Yapay zekâ kullanımını belirtmelisiniz” maddesi gereğince hazırlanmıştır.

### Kullanılan araçlar

- **OpenCode** masaüstü uygulamasındaki kodlama ajanı: ilk beş haftada PHP, HTML, CSS ve JavaScript kodunun üretilmesi, düzenlenmesi ve test edilmesi.
- **Gemini:** konu ve özellik listesi için fikir alma, hata mesajları ve metin taslakları.
- **Claude (Anthropic):** güncel sürümdeki giriş ekranı, hesap açma, hasta ve yönetici rolleri, onay akışı, çakışma ve pazar günü kontrolleri, koyu tema, testler, ekran görüntüleri ve bu README.

### Kullanım amaçları

- Sayfaların, ortak dosyaların ve yardımcı fonksiyonların yazılması
- Doğrulama kurallarının ve hata mesajlarının oluşturulması
- Arayüz tasarımı ve mobil uyum
- Hata ayıklama, yetki ve güvenlik denetimleri, test senaryoları

<details>
<summary>İlk sürüm için kullanılan örnek istem</summary>

```text
İnternet Programcılığı I dersi için PHP tabanlı bir randevu kayıt ve takip sistemi
hazırlıyorum. Konu: hastane poliklinik randevuları.

Şu zorunlu özellikleri karşılamalı:
- PHP + HTML + CSS, XAMPP ile çalışacak, MySQL kullanmayacak.
- Kayıtlar PHP dizilerinde ve $_SESSION içinde tutulacak.
- Ana sayfada randevular foreach ile listelenecek; her kayıtta en az dört alan olacak.
- Yeni kayıt formu POST ile çalışacak; boş ve hatalı alanlar PHP tarafında
  doğrulanıp açıklayıcı hata mesajı gösterilecek.
- Kayıt silme POST ile yapılacak.
- Poliklinik ve duruma göre filtreleme, toplam kayıt ve durum sayaçları olacak.
- Tüm kullanıcı metinleri htmlspecialchars() ile basılacak.
- En az iki anlamlı kullanıcı tanımlı fonksiyon yazılacak.

Tasarım açık temalı, teal–mavi sağlık paletli ve mobil uyumlu olsun; koyu tema
istemiyorum. HTML, CSS ve PHP ayrı dosyalarda dursun. Önce dosya yapısını ve
fonksiyonları planla, sonra kodu üret.
```

İlk sürüm verileri oturumda tutuyordu. 2. haftada MySQL'e geçildi, güncel sürümde koyu tema eklendi.

</details>

### Öğrencinin katkısı

- Proje konusunu, poliklinik, doktor ve durum listesini belirledim.
- Zorunlu alanlara ve iş kurallarına karar verdim.
- Uygulamayı XAMPP üzerinde çalıştırıp formu, filtreleri, silme ve durum güncelleme akışlarını test ettim.
- Renk paletini, sayfa düzenini ve mobil görünümü kontrol edip geri bildirim verdim.
- Giriş ekranının yenilenmesini, e-postanın isteğe bağlı olmasını ve koyu temanın düzeltilmesini istedim.
- Yönetici ve hasta rollerinin eklenmesini istedim; yönetici yetkilerine ve randevuların yönetici onayından geçmesine karar verdim.
- Ortaya çıkan kodları inceleyerek fonksiyonların ve oturum yapısının nasıl çalıştığını öğrendim.

---

## 14. Teslim kontrol listesi

- [x] Kaynak dosyalar, `kurulum.sql` ve README hazır
- [x] Kayıtlar MySQL'den listeleniyor; ekleme, düzenleme ve silme PDO hazırlanan sorgularıyla yapılıyor
- [x] Boş ve hatalı girişler sunucuda denetleniyor, açıklayıcı mesaj gösteriliyor
- [x] Arama, filtreleme ve sıralama birlikte çalışıyor
- [x] Şifreler özetlenerek saklanıyor, giriş ve çıkış oturumla yönetiliyor
- [x] Hasta yalnızca kendi kayıtlarına erişiyor, onay yetkisi yöneticide
- [x] `kurulum.sql` temiz bir veritabanında denendi
- [x] Haftalık raporlar ve ekran görüntüleri depoda
- [x] Yapay zekâ kullanımı ve öğrenci katkısı belirtildi
