<?php
// includes/header.php
$kategoriler_menu = $pdo->query("SELECT * FROM kategoriler WHERE ust_id IS NULL ORDER BY sira")->fetchAll();
$okunmamis_mesaj = 0;
if (girisYapildi()) {
    $st = $pdo->prepare("SELECT COUNT(*) FROM mesajlar WHERE alici_id=? AND okundu=0");
    $st->execute([$_SESSION['kullanici_id']]);
    $okunmamis_mesaj = $st->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($sayfa_baslik) ? temizle($sayfa_baslik).' - ' : '' ?><?= SITE_ADI ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= SITE_URL ?>/css/style.css">
</head>
<body>

<!-- Üst bilgi çubuğu -->
<div class="topbar">
    <div class="container">
        <div class="topbar-left">
            <span><i class="fa fa-phone"></i> 0850 123 45 67</span>
            <span><i class="fa fa-envelope"></i> destek@ilansite.com</span>
        </div>
        <div class="topbar-right">
            <?php if (girisYapildi()): ?>
                <a href="<?= SITE_URL ?>/profil.php"><i class="fa fa-user"></i> <?= temizle($_SESSION['ad_soyad']) ?></a>
                <a href="<?= SITE_URL ?>/mesajlar.php">
                    <i class="fa fa-envelope"></i>
                    <?php if ($okunmamis_mesaj > 0): ?>
                        <span class="badge"><?= $okunmamis_mesaj ?></span>
                    <?php endif; ?>
                </a>
                <?php if (adminMi()): ?>
                    <a href="<?= SITE_URL ?>/admin/index.php" class="admin-link"><i class="fa fa-cog"></i> Admin</a>
                <?php endif; ?>
                <a href="<?= SITE_URL ?>/cikis.php"><i class="fa fa-sign-out-alt"></i> Çıkış</a>
            <?php else: ?>
                <a href="<?= SITE_URL ?>/giris.php"><i class="fa fa-sign-in-alt"></i> Giriş Yap</a>
                <a href="<?= SITE_URL ?>/kayit.php"><i class="fa fa-user-plus"></i> Kayıt Ol</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Ana Navbar -->
<nav class="navbar">
    <div class="container nav-inner">
        <a href="<?= SITE_URL ?>/index.php" class="logo">
            <i class="fa fa-bullhorn"></i>
            <span><?= SITE_ADI ?></span>
        </a>

        <div class="search-bar">
            <form action="<?= SITE_URL ?>/ara.php" method="GET">
                <input type="text" name="q" placeholder="Ne arıyorsunuz?" value="<?= isset($_GET['q']) ? temizle($_GET['q']) : '' ?>">
                <select name="kategori">
                    <option value="">Tüm Kategoriler</option>
                    <?php foreach ($kategoriler_menu as $k): ?>
                        <option value="<?= $k['id'] ?>" <?= isset($_GET['kategori']) && $_GET['kategori'] == $k['id'] ? 'selected' : '' ?>><?= temizle($k['ad']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit"><i class="fa fa-search"></i></button>
            </form>
        </div>

        <div class="nav-actions">
            <a href="<?= SITE_URL ?>/favoriler.php" class="btn-fav"><i class="fa fa-heart"></i></a>
            <a href="<?= SITE_URL ?>/ilan-ver.php" class="btn-ilan-ver"><i class="fa fa-plus"></i> İlan Ver</a>
        </div>

        <button class="hamburger" id="hamburger"><i class="fa fa-bars"></i></button>
    </div>

    <!-- Kategori menüsü -->
    <div class="cat-menu-bar">
        <div class="container">
            <ul class="cat-menu" id="catMenu">
                <?php foreach ($kategoriler_menu as $k): ?>
                <li class="has-sub">
                    <a href="<?= SITE_URL ?>/kategori.php?slug=<?= $k['slug'] ?>">
                        <i class="fa <?= $k['ikon'] ?>"></i> <?= temizle($k['ad']) ?>
                    </a>
                    <?php
                    $altkats = $pdo->prepare("SELECT * FROM kategoriler WHERE ust_id=? ORDER BY ad");
                    $altkats->execute([$k['id']]);
                    $alts = $altkats->fetchAll();
                    if ($alts): ?>
                    <ul class="submenu">
                        <?php foreach ($alts as $alt): ?>
                        <li><a href="<?= SITE_URL ?>/kategori.php?slug=<?= $alt['slug'] ?>"><i class="fa <?= $alt['ikon'] ?>"></i> <?= temizle($alt['ad']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- Flash mesajları -->
<?php if (isset($_SESSION['basari'])): ?>
<div class="flash flash-basari"><i class="fa fa-check-circle"></i> <?= temizle($_SESSION['basari']) ?></div>
<?php unset($_SESSION['basari']); endif; ?>
<?php if (isset($_SESSION['hata'])): ?>
<div class="flash flash-hata"><i class="fa fa-exclamation-circle"></i> <?= temizle($_SESSION['hata']) ?></div>
<?php unset($_SESSION['hata']); endif; ?>
