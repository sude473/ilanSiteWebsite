<?php
require_once '../includes/config.php';
girisGerekli();
adminGerekli();

$stats = $pdo->query("SELECT
    (SELECT COUNT(*) FROM ilanlar WHERE durum='aktif') as aktif_ilan,
    (SELECT COUNT(*) FROM ilanlar WHERE durum='onay_bekliyor') as bekleyen,
    (SELECT COUNT(*) FROM kullanicilar WHERE rol='kullanici') as toplam_uye,
    (SELECT COUNT(*) FROM ilanlar WHERE DATE(olusturma_tarihi)=CURDATE()) as bugun
")->fetch();

$son_ilanlar = $pdo->query("
    SELECT i.*, k.ad as kat_ad, u.ad_soyad
    FROM ilanlar i JOIN kategoriler k ON i.kategori_id=k.id JOIN kullanicilar u ON i.kullanici_id=u.id
    ORDER BY i.olusturma_tarihi DESC LIMIT 10
")->fetchAll();

$son_uyeler = $pdo->query("SELECT * FROM kullanicilar ORDER BY kayit_tarihi DESC LIMIT 8")->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Paneli - <?= SITE_ADI ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&family=Inter:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="admin-layout">
<aside class="admin-sidebar">
    <div class="admin-logo"><a href="../index.php"><i class="fa fa-bullhorn"></i> <?= SITE_ADI ?></a></div>
    <nav class="admin-nav">
        <div class="admin-nav-section">Ana Menü</div>
        <a href="index.php" class="admin-nav-item active"><i class="fa fa-tachometer-alt"></i> Dashboard</a>
        <a href="ilanlar.php" class="admin-nav-item"><i class="fa fa-list"></i> İlanlar <?php if($stats['bekleyen']): ?><span class="badge" style="margin-left:auto"><?= $stats['bekleyen'] ?></span><?php endif; ?></a>
        <a href="kullanicilar.php" class="admin-nav-item"><i class="fa fa-users"></i> Kullanıcılar</a>
        <a href="kategoriler.php" class="admin-nav-item"><i class="fa fa-th"></i> Kategoriler</a>
        <div class="admin-nav-section">Sistem</div>
        <a href="../index.php" class="admin-nav-item"><i class="fa fa-globe"></i> Siteye Dön</a>
        <a href="../cikis.php" class="admin-nav-item"><i class="fa fa-sign-out-alt"></i> Çıkış</a>
    </nav>
</aside>
<main class="admin-content">
    <div class="admin-topbar">
        <div><h1>Dashboard</h1><p style="font-size:13px;color:var(--text-muted)">Hoş geldiniz, <?= temizle($_SESSION['ad_soyad']) ?>!</p></div>
        <div style="font-size:13px;color:var(--text-muted)"><?= date('d.m.Y H:i') ?></div>
    </div>
    <div class="stat-cards">
        <div class="stat-card">
            <div class="stat-card-info"><h3><?= number_format($stats['aktif_ilan']) ?></h3><p>Aktif İlan</p></div>
            <div class="stat-card-icon stat-icon-red"><i class="fa fa-bullhorn"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-card-info"><h3 style="color:var(--warning)"><?= number_format($stats['bekleyen']) ?></h3><p>Onay Bekliyor</p></div>
            <div class="stat-card-icon stat-icon-yellow"><i class="fa fa-clock"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-card-info"><h3 style="color:var(--info)"><?= number_format($stats['toplam_uye']) ?></h3><p>Kayıtlı Üye</p></div>
            <div class="stat-card-icon stat-icon-blue"><i class="fa fa-users"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-card-info"><h3 style="color:var(--success)"><?= number_format($stats['bugun']) ?></h3><p>Bugün Eklenen</p></div>
            <div class="stat-card-icon stat-icon-green"><i class="fa fa-calendar-day"></i></div>
        </div>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px">
        <div class="admin-table-card">
            <div class="admin-table-header"><h3>Son İlanlar</h3><a href="ilanlar.php" style="font-size:13px;color:var(--primary)">Tümü →</a></div>
            <table class="admin-tablo">
                <thead><tr><th data-sort>Başlık</th><th>Kategori</th><th>Durum</th><th>Tarih</th></tr></thead>
                <tbody>
                <?php foreach ($son_ilanlar as $il): ?>
                <tr>
                    <td style="max-width:180px"><a href="../ilan.php?id=<?= $il['id'] ?>" style="color:var(--primary);overflow:hidden;display:block;text-overflow:ellipsis;white-space:nowrap"><?= temizle($il['baslik']) ?></a></td>
                    <td><?= temizle($il['kat_ad']) ?></td>
                    <td><span class="durum-badge durum-<?= $il['durum'] ?>"><?= $il['durum'] ?></span></td>
                    <td><?= date('d.m', strtotime($il['olusturma_tarihi'])) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="admin-table-card">
            <div class="admin-table-header"><h3>Son Üyeler</h3><a href="kullanicilar.php" style="font-size:13px;color:var(--primary)">Tümü →</a></div>
            <table class="admin-tablo">
                <thead><tr><th>Ad Soyad</th><th>E-posta</th><th>Rol</th><th>Tarih</th></tr></thead>
                <tbody>
                <?php foreach ($son_uyeler as $u): ?>
                <tr>
                    <td><?= temizle($u['ad_soyad']) ?></td>
                    <td style="font-size:12px"><?= temizle($u['email']) ?></td>
                    <td><span class="durum-badge <?= $u['rol']==='admin'?'durum-onay':'durum-aktif' ?>"><?= $u['rol'] ?></span></td>
                    <td><?= date('d.m', strtotime($u['kayit_tarihi'])) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
</div>
<script src="../js/main.js"></script>
</body>
</html>
