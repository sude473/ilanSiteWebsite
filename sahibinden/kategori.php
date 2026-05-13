<?php
require_once 'includes/config.php';

$slug = trim($_GET['slug'] ?? '');
$st = $pdo->prepare("SELECT * FROM kategoriler WHERE slug=?");
$st->execute([$slug]);
$kategori = $st->fetch();
if (!$kategori) { header('Location: index.php'); exit; }

$sayfa_baslik = $kategori['ad'];
$sayfa = max(1, intval($_GET['sayfa'] ?? 1));
$limit = 20; $offset = ($sayfa-1)*$limit;

// Alt kategorileri dahil et
$alt_ids = $pdo->prepare("SELECT id FROM kategoriler WHERE id=? OR ust_id=?");
$alt_ids->execute([$kategori['id'], $kategori['id']]);
$ids = $alt_ids->fetchAll(PDO::FETCH_COLUMN);
$phs = implode(',', array_fill(0, count($ids), '?'));

$toplam = $pdo->prepare("SELECT COUNT(*) FROM ilanlar WHERE kategori_id IN ($phs) AND durum='aktif'");
$toplam->execute($ids);
$toplam = $toplam->fetchColumn();

$ilanlar = $pdo->prepare("
    SELECT i.*, k.ad as kat_ad,
           (SELECT dosya FROM ilan_fotolar WHERE ilan_id=i.id AND kapak=1 LIMIT 1) as kapak_foto
    FROM ilanlar i JOIN kategoriler k ON i.kategori_id=k.id
    WHERE i.kategori_id IN ($phs) AND i.durum='aktif'
    ORDER BY i.vitrin DESC, i.olusturma_tarihi DESC
    LIMIT $limit OFFSET $offset
");
$ilanlar->execute($ids);
$ilanlar = $ilanlar->fetchAll();

// Alt kategoriler
$alt_katlar = $pdo->prepare("SELECT k.*, (SELECT COUNT(*) FROM ilanlar WHERE kategori_id=k.id AND durum='aktif') as ilan_sayisi FROM kategoriler k WHERE k.ust_id=?");
$alt_katlar->execute([$kategori['id']]);
$alt_katlar = $alt_katlar->fetchAll();

include 'includes/header.php';
?>
<div class="container" style="padding:24px 20px 60px">
    <div class="breadcrumb">
        <a href="index.php">Ana Sayfa</a><span>›</span>
        <?php if ($kategori['ust_id']): ?>
        <?php $ust = $pdo->prepare("SELECT * FROM kategoriler WHERE id=?"); $ust->execute([$kategori['ust_id']]); $ust = $ust->fetch(); ?>
        <a href="kategori.php?slug=<?= $ust['slug'] ?>"><?= temizle($ust['ad']) ?></a><span>›</span>
        <?php endif; ?>
        <?= temizle($kategori['ad']) ?>
    </div>

    <div style="display:flex;align-items:center;gap:12px;margin-bottom:24px">
        <div style="width:52px;height:52px;background:var(--primary-light);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:22px;color:var(--primary)">
            <i class="fa <?= $kategori['ikon'] ?>"></i>
        </div>
        <div>
            <h1 style="font-family:var(--font-main);font-size:26px;font-weight:800"><?= temizle($kategori['ad']) ?></h1>
            <p style="font-size:14px;color:var(--text-muted)"><?= number_format($toplam) ?> ilan bulundu</p>
        </div>
    </div>

    <?php if ($alt_katlar): ?>
    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:24px">
        <?php foreach ($alt_katlar as $ak): ?>
        <a href="kategori.php?slug=<?= $ak['slug'] ?>" style="display:flex;align-items:center;gap:6px;padding:7px 16px;background:white;border-radius:20px;font-size:13px;font-weight:600;box-shadow:var(--shadow);transition:all .2s;border:2px solid transparent" onmouseover="this.style.borderColor='var(--primary)'" onmouseout="this.style.borderColor='transparent'">
            <i class="fa <?= $ak['ikon'] ?>" style="color:var(--primary)"></i>
            <?= temizle($ak['ad']) ?>
            <span style="background:var(--bg);padding:2px 7px;border-radius:10px;font-size:11px"><?= $ak['ilan_sayisi'] ?></span>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if ($ilanlar): ?>
    <div class="ilan-grid">
        <?php foreach ($ilanlar as $ilan): ?>
        <?php include 'includes/ilan_kart.php'; ?>
        <?php endforeach; ?>
    </div>
    <?php $tp = ceil($toplam/$limit); if ($tp > 1): ?>
    <div class="pagination">
        <?php for($p=1;$p<=$tp;$p++): ?>
        <a href="?slug=<?= $slug ?>&sayfa=<?= $p ?>" class="<?= $p==$sayfa?'current':'' ?>"><?= $p ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
    <?php else: ?>
    <div style="text-align:center;padding:80px 20px;background:white;border-radius:var(--radius);box-shadow:var(--shadow)">
        <i class="fa fa-search" style="font-size:50px;color:#e5e7eb;margin-bottom:14px;display:block"></i>
        <p style="color:var(--text-muted)">Bu kategoride henüz ilan yok.</p>
    </div>
    <?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>
