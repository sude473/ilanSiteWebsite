<?php
require_once 'includes/config.php';
girisGerekli();
$sayfa_baslik = 'Favorilerim';

$favoriler = $pdo->prepare("
    SELECT i.*, k.ad as kat_ad,
           (SELECT dosya FROM ilan_fotolar WHERE ilan_id=i.id AND kapak=1 LIMIT 1) as kapak_foto
    FROM favoriler f
    JOIN ilanlar i ON f.ilan_id=i.id
    JOIN kategoriler k ON i.kategori_id=k.id
    WHERE f.kullanici_id=? AND i.durum='aktif'
    ORDER BY f.tarih DESC
");
$favoriler->execute([$_SESSION['kullanici_id']]);
$favoriler = $favoriler->fetchAll();

include 'includes/header.php';
?>
<div class="container" style="padding:28px 20px 60px">
    <h1 style="font-family:var(--font-main);font-size:26px;font-weight:800;margin-bottom:24px">
        <i class="fa fa-heart" style="color:var(--primary)"></i> Favorilerim
        <span style="font-size:16px;color:var(--text-muted);font-weight:400">(<?= count($favoriler) ?>)</span>
    </h1>
    <?php if ($favoriler): ?>
    <div class="ilan-grid">
        <?php foreach ($favoriler as $ilan): ?>
        <?php include 'includes/ilan_kart.php'; ?>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div style="text-align:center;padding:80px 20px;background:white;border-radius:var(--radius);box-shadow:var(--shadow)">
        <i class="fa fa-heart" style="font-size:60px;color:#f3f4f6;margin-bottom:16px;display:block"></i>
        <h3 style="font-family:var(--font-main);font-size:20px;margin-bottom:8px">Favori İlanınız Yok</h3>
        <p style="color:var(--text-muted)">İlanları favorilere eklemek için kalp ikonuna tıklayın.</p>
        <a href="ara.php" class="btn-ilan-ver" style="display:inline-flex;margin-top:20px;align-items:center;gap:6px"><i class="fa fa-search"></i> İlanlara Göz At</a>
    </div>
    <?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>
