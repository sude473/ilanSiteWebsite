<?php
require_once '../includes/config.php';
girisGerekli();
adminGerekli();

// İlan durum değiştir
if (isset($_GET['onay']) && $_GET['onay']) {
    $pdo->prepare("UPDATE ilanlar SET durum='aktif' WHERE id=?")->execute([intval($_GET['onay'])]);
    $_SESSION['basari'] = 'İlan onaylandı.';
    header('Location: ilanlar.php'); exit;
}
if (isset($_GET['pasif']) && $_GET['pasif']) {
    $pdo->prepare("UPDATE ilanlar SET durum='pasif' WHERE id=?")->execute([intval($_GET['pasif'])]);
    $_SESSION['basari'] = 'İlan pasife alındı.';
    header('Location: ilanlar.php'); exit;
}
if (isset($_GET['sil']) && $_GET['sil']) {
    $pdo->prepare("UPDATE ilanlar SET durum='silindi' WHERE id=?")->execute([intval($_GET['sil'])]);
    $_SESSION['basari'] = 'İlan silindi.';
    header('Location: ilanlar.php'); exit;
}
if (isset($_GET['vitrin'])) {
    $id = intval($_GET['vitrin']);
    $cur = $pdo->prepare("SELECT vitrin FROM ilanlar WHERE id=?"); $cur->execute([$id]);
    $v = $cur->fetchColumn();
    $pdo->prepare("UPDATE ilanlar SET vitrin=? WHERE id=?")->execute([$v?0:1, $id]);
    header('Location: ilanlar.php'); exit;
}

$filtre = $_GET['filtre'] ?? 'hepsi';
$arama = trim($_GET['ara'] ?? '');
$sayfa = max(1, intval($_GET['sayfa'] ?? 1));
$limit = 20; $offset = ($sayfa-1)*$limit;

$where = ['1=1'];
$params = [];
if ($filtre !== 'hepsi') { $where[] = "i.durum=?"; $params[] = $filtre; }
if ($arama) { $where[] = "(i.baslik LIKE ? OR u.ad_soyad LIKE ?)"; $params[] = "%$arama%"; $params[] = "%$arama%"; }
$wh = implode(' AND ', $where);

$toplam = $pdo->prepare("SELECT COUNT(*) FROM ilanlar i JOIN kullanicilar u ON i.kullanici_id=u.id WHERE $wh");
$toplam->execute($params);
$toplam = $toplam->fetchColumn();

$ilanlar = $pdo->prepare("SELECT i.*, k.ad as kat_ad, u.ad_soyad FROM ilanlar i JOIN kategoriler k ON i.kategori_id=k.id JOIN kullanicilar u ON i.kullanici_id=u.id WHERE $wh ORDER BY i.olusturma_tarihi DESC LIMIT $limit OFFSET $offset");
$ilanlar->execute($params);
$ilanlar = $ilanlar->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>İlanlar - Admin</title>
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
        <a href="index.php" class="admin-nav-item"><i class="fa fa-tachometer-alt"></i> Dashboard</a>
        <a href="ilanlar.php" class="admin-nav-item active"><i class="fa fa-list"></i> İlanlar</a>
        <a href="kullanicilar.php" class="admin-nav-item"><i class="fa fa-users"></i> Kullanıcılar</a>
        <a href="kategoriler.php" class="admin-nav-item"><i class="fa fa-th"></i> Kategoriler</a>
        <div class="admin-nav-section">Sistem</div>
        <a href="../index.php" class="admin-nav-item"><i class="fa fa-globe"></i> Siteye Dön</a>
        <a href="../cikis.php" class="admin-nav-item"><i class="fa fa-sign-out-alt"></i> Çıkış</a>
    </nav>
</aside>
<main class="admin-content">
    <?php if(isset($_SESSION['basari'])): ?>
    <div class="flash flash-basari" style="border-radius:8px;margin-bottom:16px"><i class="fa fa-check-circle"></i> <?= temizle($_SESSION['basari']) ?></div>
    <?php unset($_SESSION['basari']); endif; ?>

    <div class="admin-topbar">
        <h1>İlanlar <span style="font-size:16px;color:var(--text-muted);font-weight:400">(<?= number_format($toplam) ?>)</span></h1>
    </div>

    <!-- Filtreler -->
    <div style="display:flex;gap:12px;margin-bottom:20px;flex-wrap:wrap">
        <?php foreach (['hepsi'=>'Hepsi','aktif'=>'Aktif','onay_bekliyor'=>'Onay Bekliyor','pasif'=>'Pasif','silindi'=>'Silindi'] as $k=>$v): ?>
        <a href="?filtre=<?= $k ?>" style="padding:7px 16px;border-radius:20px;font-size:13px;font-weight:600;background:<?= $filtre===$k ? 'var(--primary)' : 'white' ?>;color:<?= $filtre===$k ? 'white' : 'var(--text-muted)' ?>;box-shadow:var(--shadow)"><?= $v ?></a>
        <?php endforeach; ?>
        <form method="GET" style="margin-left:auto">
            <input type="hidden" name="filtre" value="<?= temizle($filtre) ?>">
            <input type="text" name="ara" placeholder="Başlık veya üye ara..." value="<?= temizle($arama) ?>" style="padding:7px 14px;border:2px solid var(--border);border-radius:8px;font-size:13px;outline:none;width:240px">
        </form>
    </div>

    <div class="admin-table-card">
        <table class="admin-tablo">
            <thead><tr><th>#</th><th data-sort>Başlık</th><th>Kategori</th><th>Üye</th><th>Fiyat</th><th>Durum</th><th>Vitrin</th><th>Görüntü</th><th>Tarih</th><th>İşlem</th></tr></thead>
            <tbody>
            <?php foreach ($ilanlar as $il): ?>
            <tr>
                <td><?= $il['id'] ?></td>
                <td style="max-width:200px"><a href="../ilan.php?id=<?= $il['id'] ?>" target="_blank" style="color:var(--primary);overflow:hidden;display:block;text-overflow:ellipsis;white-space:nowrap"><?= temizle($il['baslik']) ?></a></td>
                <td><?= temizle($il['kat_ad']) ?></td>
                <td><?= temizle($il['ad_soyad']) ?></td>
                <td><?= $il['fiyat'] ? paraCevir($il['fiyat'],$il['fiyat_turu']) : '-' ?></td>
                <td><span class="durum-badge durum-<?= $il['durum'] ?>"><?= $il['durum'] ?></span></td>
                <td><a href="?vitrin=<?= $il['id'] ?>" style="color:<?= $il['vitrin'] ? 'var(--warning)' : '#ccc' ?>"><i class="fa fa-star"></i></a></td>
                <td><?= number_format($il['goruntuleme']) ?></td>
                <td><?= date('d.m.y', strtotime($il['olusturma_tarihi'])) ?></td>
                <td style="white-space:nowrap">
                    <?php if ($il['durum'] === 'onay_bekliyor'): ?>
                    <a href="?onay=<?= $il['id'] ?>" class="btn-sm btn-ok" title="Onayla"><i class="fa fa-check"></i></a>
                    <?php endif; ?>
                    <?php if ($il['durum'] === 'aktif'): ?>
                    <a href="?pasif=<?= $il['id'] ?>" class="btn-sm btn-edit" title="Pasife Al"><i class="fa fa-pause"></i></a>
                    <?php endif; ?>
                    <a href="?sil=<?= $il['id'] ?>" class="btn-sm btn-del btn-sil-onay" title="Sil"><i class="fa fa-trash"></i></a>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Sayfalama -->
    <?php $toplam_sayfa = ceil($toplam/$limit); if ($toplam_sayfa > 1): ?>
    <div class="pagination" style="justify-content:flex-start;margin-top:20px">
        <?php for ($p = 1; $p <= $toplam_sayfa; $p++): ?>
        <a href="?filtre=<?= $filtre ?>&ara=<?= urlencode($arama) ?>&sayfa=<?= $p ?>" class="<?= $p==$sayfa?'current':'' ?>"><?= $p ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</main>
</div>
<script src="../js/main.js"></script>
</body>
</html>
