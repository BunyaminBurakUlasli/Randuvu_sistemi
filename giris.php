<?php
/**
 * YoncaHastanesi — Kullanıcı giriş ve ilk kayıt ekranı (5. Hafta)
 * Giriş: ad soyad + isteğe bağlı e-posta + parola (password_verify()).
 * Yeni gelenler: ad soyad + isteğe bağlı e-posta + şifre oluşturma (password_hash()).
 */
require_once __DIR__ . '/functions.php';
oturum_hazirla();

if (giris_yapildi_mi()) {
    yonlendir('index.php');
}

$donus = guvenli_donus($_GET['donus'] ?? 'index.php');
$bilgi = ($_GET['cikis'] ?? '') === '1'
    ? 'Oturumunuz kapatıldı. Kayıt sayfalarına erişmek için tekrar giriş yapın.'
    : '';

$girisAdSoyad = '';
$girisEposta = '';
$girisHata = '';
$kayitAdSoyad = '';
$kayitEposta = '';
$kayitHata = '';
$kayitAlanHatalari = [];
// Hangi bölüm açık: 'giris' (hesabı olanlar) veya 'kayit' (ilk kez gelenler).
$sekme = ($_GET['sekme'] ?? '') === 'kayit' ? 'kayit' : 'giris';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $islem = (string) ($_POST['islem'] ?? 'giris');
    $donus = guvenli_donus($_POST['donus'] ?? 'index.php');
    $sekme = $islem === 'kayit' ? 'kayit' : 'giris';

    if (!csrf_dogrula($_POST['csrf'] ?? null)) {
        $hata = 'Oturum doğrulaması başarısız oldu. Lütfen sayfayı yenileyip tekrar deneyin.';
        if ($islem === 'kayit') {
            $kayitHata = $hata;
        } else {
            $girisHata = $hata;
        }
    } elseif ($islem === 'kayit') {
        $kayitAdSoyad = trim((string) ($_POST['ad_soyad'] ?? ''));
        $kayitEposta = trim((string) ($_POST['eposta'] ?? ''));

        try {
            $sonuc = kullanici_kaydet($_POST);
        } catch (PDOException $hata) {
            error_log('Hesap oluşturma hatası: ' . $hata->getMessage());
            // 1048: veritabanında e-posta sütunu hâlâ zorunlu tanımlı.
            $sonuc = ['kullanici' => null, 'hatalar' => (int) ($hata->errorInfo[1] ?? 0) === 1048 && $kayitEposta === ''
                ? ['eposta' => 'Şu an e-posta yazmadan hesap açılamıyor. Lütfen e-posta adresinizi girin.']
                : []];
        }

        if ($sonuc['kullanici'] === null) {
            $kayitAlanHatalari = $sonuc['hatalar'];
            $kayitHata = $kayitAlanHatalari !== []
                ? 'İşaretli alanları düzeltip tekrar deneyin.'
                : 'Hesap şu anda kaydedilemedi. Biraz sonra tekrar deneyin.';
        } else {
            $kullanici = $sonuc['kullanici'];
            giris_yap($kullanici);
            flash_ekle('basari', 'Şifreniz oluşturuldu, hoş geldiniz ' . $kullanici['ad_soyad'] . '. Şimdi ilk randevunuzu alabilirsiniz.');
            yonlendir($donus . '#randevular');
        }
    } else {
        $girisAdSoyad = trim((string) ($_POST['ad_soyad'] ?? ''));
        $girisEposta = trim((string) ($_POST['eposta'] ?? ''));
        $sifre = (string) ($_POST['sifre'] ?? '');

        if ($girisAdSoyad === '' && $girisEposta === '') {
            $girisHata = 'Ad soyadınızı yazın.';
        } elseif ($sifre === '') {
            $girisHata = 'Şifrenizi yazın.';
        } else {
            // Ad soyad ile giriş; e-posta verilirse ek doğrulama olarak kullanılır.
            // Yalnızca e-posta gönderilen eski formlar için geriye dönük uyumluluk korunur.
            $kullanici = $girisAdSoyad !== ''
                ? giris_dogrula_ad_soyad($girisAdSoyad, $sifre, $girisEposta)
                : giris_dogrula($girisEposta, $sifre);

            if ($kullanici === null) {
                $girisHata = 'Ad soyad veya şifre hatalı. İlk kez geliyorsanız önce şifrenizi oluşturun.';
            } else {
                giris_yap($kullanici);
                flash_ekle('basari', 'Hoş geldiniz, ' . $kullanici['ad_soyad'] . '. ' . (yonetici_mi((int) $kullanici['id'])
                    ? 'Bütün hesapların randevuları listeleniyor.'
                    : 'Randevularınız ve onay durumları listeleniyor.'));
                yonlendir($donus . '#randevular');
            }
        }
    }
}

$sayfa_baslik = 'Giriş yap — Yonca Hastanesi Randevu Yönetimi';
$meta_aciklama = 'Ad soyadınız ve şifrenizle giriş yapın; ilk kez geliyorsanız şifrenizi oluşturun.';
$aktif_sayfa = 'giris';
$cta_goster = false;

$sekmeUrl = static fn (string $ad): string => 'giris.php?' . http_build_query(['sekme' => $ad, 'donus' => $donus]);

require __DIR__ . '/includes/header.php';
?>
<link rel="stylesheet" href="assets/css/giris.css?v=<?= (int) @filemtime(__DIR__ . '/assets/css/giris.css') ?>">

<section class="giris">
    <div class="shell">
        <div class="giris-kart">
            <div class="giris-tanitim">
                <svg class="giris-yonca" viewBox="0 0 200 200" aria-hidden="true">
                    <defs>
                        <path id="yoncaYaprak" d="M100 96C74 80 54 60 60 36c5-19 31-21 40-2 9-19 35-17 40 2 6 24-14 44-40 60Z"/>
                    </defs>
                    <use href="#yoncaYaprak"/>
                    <use href="#yoncaYaprak" transform="rotate(90 100 100)"/>
                    <use href="#yoncaYaprak" transform="rotate(180 100 100)"/>
                    <use href="#yoncaYaprak" transform="rotate(270 100 100)"/>
                </svg>
                <div class="giris-tanitim__metin">
                    <h1>Randevularınız sizi bekliyor</h1>
                    <p>Poliklinik, doktor ve saat seçip randevu alın. Onaylandığında buradan görürsünüz.</p>
                </div>
            </div>

            <div class="giris-alan">
                <nav class="giris-sekmeler" aria-label="Giriş seçenekleri">
                    <a href="<?= e($sekmeUrl('giris')) ?>" data-sekme="giris" <?= $sekme === 'giris' ? 'aria-current="true"' : '' ?>>Oturum aç</a>
                    <a href="<?= e($sekmeUrl('kayit')) ?>" data-sekme="kayit" <?= $sekme === 'kayit' ? 'aria-current="true"' : '' ?>>İlk kez geliyorum</a>
                </nav>

                <!-- Hesabı olanlar -->
                <div data-bolum="giris" <?= $sekme === 'giris' ? '' : 'hidden' ?>>
                    <h2>Oturum aç</h2>
                    <p class="giris-aciklama">Ad soyadınızı ve şifrenizi yazın.</p>

                    <?php if ($bilgi !== ''): ?>
                        <div class="alert alert--success" role="status">
                            <svg class="icon" aria-hidden="true"><use href="#icon-check-circle"></use></svg>
                            <div><strong>Çıkış yapıldı</strong><p>Randevularınıza dönmek için tekrar giriş yapın.</p></div>
                        </div>
                    <?php endif; ?>

                    <?php if ($girisHata !== ''): ?>
                        <div class="alert alert--danger" role="alert">
                            <svg class="icon" aria-hidden="true"><use href="#icon-alert"></use></svg>
                            <div><strong>Giriş yapılamadı</strong><p><?= e($girisHata) ?></p></div>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="giris.php" class="giris-form">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="islem" value="giris">
                        <input type="hidden" name="donus" value="<?= e($donus) ?>">

                        <div class="field">
                            <label for="girisAdSoyad">Kullanıcı adı soyadı</label>
                            <div class="input-wrap">
                                <svg class="icon" aria-hidden="true"><use href="#icon-user"></use></svg>
                                <input type="text" id="girisAdSoyad" name="ad_soyad" autocomplete="name" maxlength="80"
                                       value="<?= e($girisAdSoyad) ?>" placeholder="Adınız ve soyadınız" required>
                            </div>
                        </div>

                        <div class="field">
                            <label for="girisEposta">E-posta <span class="giris-istege">isteğe bağlı</span></label>
                            <div class="input-wrap">
                                <svg class="icon" aria-hidden="true"><use href="#icon-mail"></use></svg>
                                <input type="email" id="girisEposta" name="eposta" autocomplete="email" maxlength="120"
                                       value="<?= e($girisEposta) ?>" placeholder="ornek@eposta.com">
                            </div>
                        </div>

                        <div class="field">
                            <label for="girisSifre">Şifre</label>
                            <div class="input-wrap giris-sifre">
                                <svg class="icon" aria-hidden="true"><use href="#icon-shield"></use></svg>
                                <input type="password" id="girisSifre" name="sifre" autocomplete="current-password"
                                       placeholder="Şifreniz" required>
                                <button type="button" data-sifre-goster="girisSifre" hidden>Göster</button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn--primary">Giriş yap</button>
                    </form>

                    <p class="giris-gecis">Şifreniz yok mu? <a href="<?= e($sekmeUrl('kayit')) ?>" data-sekme="kayit">Şifrenizi oluşturun</a></p>
                </div>

                <!-- İlk kez gelenler -->
                <div data-bolum="kayit" <?= $sekme === 'kayit' ? '' : 'hidden' ?>>
                    <h2>Şifrenizi oluşturun</h2>
                    <p class="giris-aciklama">Hasta hesabınız bu ad soyad ve şifreyle açılır. Randevularınız bu ada alınır.</p>

                    <?php if ($kayitHata !== ''): ?>
                        <div class="alert alert--danger" role="alert">
                            <svg class="icon" aria-hidden="true"><use href="#icon-alert"></use></svg>
                            <div><strong>Şifre oluşturulamadı</strong><p><?= e($kayitHata) ?></p></div>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="giris.php" class="giris-form">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="islem" value="kayit">
                        <input type="hidden" name="donus" value="<?= e($donus) ?>">

                        <div class="field">
                            <label for="kayitAdSoyad">Kullanıcı adı soyadı</label>
                            <div class="input-wrap">
                                <svg class="icon" aria-hidden="true"><use href="#icon-user"></use></svg>
                                <input type="text" id="kayitAdSoyad" name="ad_soyad" autocomplete="name" minlength="3" maxlength="80"
                                       value="<?= e($kayitAdSoyad) ?>" placeholder="Adınız ve soyadınız" required
                                       <?= isset($kayitAlanHatalari['ad_soyad']) ? 'class="is-invalid" aria-invalid="true" aria-describedby="kayitAdSoyadHata"' : '' ?>>
                            </div>
                            <?php if (isset($kayitAlanHatalari['ad_soyad'])): ?>
                                <p class="field-error" id="kayitAdSoyadHata"><?= e($kayitAlanHatalari['ad_soyad']) ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="field">
                            <label for="kayitEposta">E-posta <span class="giris-istege">isteğe bağlı</span></label>
                            <div class="input-wrap">
                                <svg class="icon" aria-hidden="true"><use href="#icon-mail"></use></svg>
                                <input type="email" id="kayitEposta" name="eposta" autocomplete="email" maxlength="120"
                                       value="<?= e($kayitEposta) ?>" placeholder="ornek@eposta.com"
                                       <?= isset($kayitAlanHatalari['eposta']) ? 'class="is-invalid" aria-invalid="true" aria-describedby="kayitEpostaHata"' : '' ?>>
                            </div>
                            <?php if (isset($kayitAlanHatalari['eposta'])): ?>
                                <p class="field-error" id="kayitEpostaHata"><?= e($kayitAlanHatalari['eposta']) ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="giris-ikili">
                            <div class="field">
                                <label for="kayitSifre">Yeni şifre</label>
                                <div class="input-wrap giris-sifre">
                                    <svg class="icon" aria-hidden="true"><use href="#icon-shield"></use></svg>
                                    <input type="password" id="kayitSifre" name="sifre" autocomplete="new-password" minlength="8" maxlength="72"
                                           placeholder="En az 8 karakter" required
                                           <?= isset($kayitAlanHatalari['sifre']) ? 'class="is-invalid" aria-invalid="true" aria-describedby="kayitSifreHata"' : '' ?>>
                                    <button type="button" data-sifre-goster="kayitSifre" hidden>Göster</button>
                                </div>
                                <?php if (isset($kayitAlanHatalari['sifre'])): ?>
                                    <p class="field-error" id="kayitSifreHata"><?= e($kayitAlanHatalari['sifre']) ?></p>
                                <?php endif; ?>
                            </div>

                            <div class="field">
                                <label for="kayitSifreTekrar">Yeni şifre (tekrar)</label>
                                <div class="input-wrap giris-sifre">
                                    <svg class="icon" aria-hidden="true"><use href="#icon-shield"></use></svg>
                                    <input type="password" id="kayitSifreTekrar" name="sifre_tekrar" autocomplete="new-password" maxlength="72"
                                           placeholder="Aynı şifre" required
                                           <?= isset($kayitAlanHatalari['sifre_tekrar']) ? 'class="is-invalid" aria-invalid="true" aria-describedby="kayitSifreTekrarHata"' : '' ?>>
                                    <button type="button" data-sifre-goster="kayitSifreTekrar" hidden>Göster</button>
                                </div>
                                <?php if (isset($kayitAlanHatalari['sifre_tekrar'])): ?>
                                    <p class="field-error" id="kayitSifreTekrarHata"><?= e($kayitAlanHatalari['sifre_tekrar']) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <button type="submit" class="btn btn--primary">Şifreyi oluştur ve giriş yap</button>
                    </form>

                    <p class="giris-gecis">Şifreniz var mı? <a href="<?= e($sekmeUrl('giris')) ?>" data-sekme="giris">Oturum açın</a></p>
                </div>
            </div>
        </div>

        <details class="giris-test">
            <summary>Test hesapları</summary>
            <ul>
                <li><strong>Ayşe Yılmaz</strong> <span>Şifre: <code>Ayse123!</code>, 6 randevu</span></li>
                <li><strong>Mehmet Kaya</strong> <span>Şifre: <code>Mehmet123!</code>, 4 randevu</span></li>
            </ul>
        </details>
    </div>
</section>

<script>
(function () {
    var bolumler = document.querySelectorAll('[data-bolum]');

    // Sekmeler: sayfa yenilenmeden geçiş; JavaScript kapalıysa bağlantılar normal çalışır.
    document.querySelectorAll('a[data-sekme]').forEach(function (baglanti) {
        baglanti.addEventListener('click', function (olay) {
            if (olay.ctrlKey || olay.metaKey || olay.shiftKey) { return; }
            olay.preventDefault();
            var hedef = baglanti.dataset.sekme;

            bolumler.forEach(function (bolum) { bolum.hidden = bolum.dataset.bolum !== hedef; });
            document.querySelectorAll('.giris-sekmeler a').forEach(function (sekme) {
                if (sekme.dataset.sekme === hedef) { sekme.setAttribute('aria-current', 'true'); }
                else { sekme.removeAttribute('aria-current'); }
            });

            // Yazılmış ad soyad ve e-posta diğer forma taşınır.
            var kaynak = hedef === 'kayit' ? 'giris' : 'kayit';
            ['AdSoyad', 'Eposta'].forEach(function (alan) {
                var yeni = document.getElementById(hedef + alan);
                if (yeni.value === '') { yeni.value = document.getElementById(kaynak + alan).value; }
            });
            document.getElementById(hedef + 'AdSoyad').focus();
        });
    });

    document.querySelectorAll('[data-sifre-goster]').forEach(function (dugme) {
        var girdi = document.getElementById(dugme.dataset.sifreGoster);
        dugme.hidden = false;
        dugme.setAttribute('aria-label', 'Şifreyi göster');
        dugme.addEventListener('click', function () {
            var goster = girdi.type === 'password';
            girdi.type = goster ? 'text' : 'password';
            dugme.textContent = goster ? 'Gizle' : 'Göster';
            dugme.setAttribute('aria-label', goster ? 'Şifreyi gizle' : 'Şifreyi göster');
        });
    });
})();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
