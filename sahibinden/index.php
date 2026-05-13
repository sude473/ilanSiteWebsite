<?php
require_once 'includes/config.php';
$sayfa_baslik = 'Ana Sayfa';

// Son ilanlar
$son_ilanlar = $pdo->query("
    SELECT i.*, k.ad as kat_ad, u.ad_soyad,
           (SELECT dosya FROM ilan_fotolar WHERE ilan_id=i.id AND kapak=1 LIMIT 1) as kapak_foto
    FROM ilanlar i
    JOIN kategoriler k ON i.kategori_id = k.id
    JOIN kullanicilar u ON i.kullanici_id = u.id
    WHERE i.durum='aktif'
    ORDER BY i.olusturma_tarihi DESC LIMIT 12
")->fetchAll();

// Vitrin ilanları
$vitrin = $pdo->query("
    SELECT i.*, k.ad as kat_ad,
           (SELECT dosya FROM ilan_fotolar WHERE ilan_id=i.id AND kapak=1 LIMIT 1) as kapak_foto
    FROM ilanlar i JOIN kategoriler k ON i.kategori_id=k.id
    WHERE i.durum='aktif' AND i.vitrin=1 ORDER BY RAND() LIMIT 4
")->fetchAll();

// Kategoriler ile ilan sayısı
$kat_sayilar = $pdo->query("
    SELECT k.*, COUNT(i.id) as ilan_sayisi
    FROM kategoriler k
    LEFT JOIN ilanlar i ON k.id=i.kategori_id AND i.durum='aktif'
    WHERE k.ust_id IS NULL
    GROUP BY k.id ORDER BY k.sira
")->fetchAll();

// Toplam istatistikler
$stats = $pdo->query("SELECT
    (SELECT COUNT(*) FROM ilanlar WHERE durum='aktif') as toplam_ilan,
    (SELECT COUNT(*) FROM kullanicilar) as toplam_uye,
    (SELECT COUNT(*) FROM ilanlar WHERE DATE(olusturma_tarihi)=CURDATE()) as bugun_ilan
")->fetch();

include 'includes/header.php';
?>

<!-- HERO -->
<section class="hero">
    <div class="container hero-content">
        <h1>Türkiye'nin En Büyük<br><span>Ücretsiz İlan Platformu</span></h1>
        <p>Milyonlarca ilan arasından aradığını bul ya da kolayca ilan ver</p>
        <div class="hero-stats">
            <div class="hero-stat">
                <strong><?= number_format($stats['toplam_ilan']) ?>+</strong>
                <span>Aktif İlan</span>
            </div>
            <div class="hero-stat">
                <strong><?= number_format($stats['toplam_uye']) ?>+</strong>
                <span>Kayıtlı Üye</span>
            </div>
            <div class="hero-stat">
                <strong><?= number_format($stats['bugun_ilan']) ?>+</strong>
                <span>Bugün Eklendi</span>
            </div>
        </div>
    </div>
</section>

<!-- KATEGORİLER -->
<section class="section">
    <div class="container">
        <h2 class="section-title"><i class="fa fa-th" style="color:var(--primary)"></i> Tüm Kategoriler</h2>
        <div class="kat-grid">
            <?php foreach ($kat_sayilar as $k): ?>
            <a href="kategori.php?slug=<?= $k['slug'] ?>" class="kat-card">
                <i class="fa <?= $k['ikon'] ?>"></i>
                <h3><?= temizle($k['ad']) ?></h3>
                <span><?= number_format($k['ilan_sayisi']) ?> ilan</span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php if ($vitrin): ?>
<!-- VİTRİN İLANLAR -->
<section class="section" style="background:linear-gradient(135deg,#fff8f6,#fff);padding:50px 0">
    <div class="container">
        <h2 class="section-title"><i class="fa fa-star" style="color:var(--warning)"></i> <span>Öne Çıkan</span> İlanlar</h2>
        <div class="ilan-grid">
            <?php foreach ($vitrin as $ilan): ?>
            <?php include 'includes/ilan_kart.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- SON İLANLAR -->
<section class="section">
    <div class="container">
        <h2 class="section-title"><i class="fa fa-clock" style="color:var(--primary)"></i> <span>Son</span> İlanlar</h2>
        <div class="ilan-grid">
            <?php foreach ($son_ilanlar as $ilan): ?>
            <?php include 'includes/ilan_kart.php'; ?>
            <?php endforeach; ?>
        </div>
        <div style="text-align:center;margin-top:32px">
            <a href="ara.php" class="btn-ilan-ver" style="display:inline-flex;align-items:center;gap:8px;font-size:15px;padding:14px 32px">
                <i class="fa fa-th-list"></i> Tüm İlanları Gör
            </a>
        </div>
    </div>
</section>

<!-- NEDEN BİZ -->
<section class="section" style="background:var(--dark);color:white;padding:60px 0">
    <div class="container">
        <h2 style="font-family:var(--font-main);font-size:28px;font-weight:800;text-align:center;margin-bottom:40px">Neden <span style="color:var(--accent)">İlanSite?</span></h2>
        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:30px">
            <?php
            $ozellikler = [
                ['fa-bolt','Hızlı İlan','Saniyeler içinde ilan ver, binlerce kişiye ulaş'],
                ['fa-shield-alt','Güvenli Alışveriş','Doğrulanmış satıcılar ve güvenli ödeme sistemi'],
                ['fa-mobile-alt','Mobil Uyumlu','Her cihazdan kolayca erişim sağla'],
                ['fa-tags','Tamamen Ücretsiz','Temel özellikler herkes için ücretsiz'],
            ];
            foreach ($ozellikler as [$ico, $baslik, $acik]): ?>
            <div style="text-align:center;padding:24px 16px">
                <div style="width:64px;height:64px;background:rgba(255,140,66,0.15);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;font-size:26px;color:var(--accent)">
                    <i class="fa <?= $ico ?>"></i>
                </div>
                <h3 style="font-family:var(--font-main);font-size:16px;font-weight:700;margin-bottom:8px"><?= $baslik ?></h3>
                <p style="font-size:13px;color:rgba(255,255,255,0.6);line-height:1.6"><?= $acik ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
