<?php
require_once '../includes/config.php';
girisGerekli();
adminGerekli();

if (isset($_GET['ban'])) {
    $pdo->prepare("UPDATE kullanicilar SET durum='banli' WHERE id!=? AND id=?")->execute([$_SESSION['kullanici_id'], intval($_GET['ban'])]);
    header('Location: kullanicilar.php'); exit;
}
if (isset($_GET['aktif'])) {
    $pdo->prepare("UPDATE kullanicilar SET durum='aktif' WHERE id=?")->execute([intval($_GET['aktif'])]);
    header('Location: kullanicilar.php'); exit;
}
if (isset($_GET['admin_yap'])) {
    $pdo->prepare("UPDATE kullanicilar SET rol='admin' WHERE id=?")->execute([intval($_GET['admin_yap'])]);
    header('Location: kullanicilar.php'); exit;
}

$arama = trim($_GET['ara'] ?? '');
$sayfa = max(1, intval($_GET['sayfa'] ?? 1));
$limit = 20; $offset = ($sayfa-1)*$limit;

$where = ['1=1']; $params = [];
if ($arama) { $where[] = "(ad_soyad LIKE ? OR email LIKE ?)"; $params[] = "%$arama%"; $params[] = "%$arama%"; }
$wh = implode(' AND ', $where);

$toplam = $pdo->prepare("SELECT COUNT(*) FROM kullanicilar WHERE $wh");
$toplam->execute($params);
$toplam = $toplam->fetchColumn();

$uyeler = $pdo->prepare("SELECT u.*, (SELECT COUNT(*) FROM ilanlar WHERE kullanici_id=u.id) as ilan_sayisi FROM kullanicilar u WHERE $wh ORDER BY kayit_tarihi DESC LIMIT $limit OFFSET $offset");
$uyeler->execute($params);
$uyeler = $uyeler->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Kullanıcılar - Admin</title>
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
        <a href="ilanlar.php" class="admin-nav-item"><i class="fa fa-list"></i> İlanlar</a>
        <a href="kullanicilar.php" class="admin-nav-item active"><i class="fa fa-users"></i> Kullanıcılar</a>
        <a href="kategoriler.php" class="admin-nav-item"><i class="fa fa-th"></i> Kategoriler</a>
        <div class="admin-nav-section">Sistem</div>
        <a href="../index.php" class="admin-nav-item"><i class="fa fa-globe"></i> Siteye Dön</a>
        <a href="../cikis.php" class="admin-nav-item"><i class="fa fa-sign-out-alt"></i> Çıkış</a>
    </nav>
</aside>
<main class="admin-content">
    <div class="admin-topbar">
        <h1>Kullanıcılar <span style="font-size:16px;color:var(--text-muted);font-weight:400">(<?= number_format($toplam) ?>)</span></h1>
        <form method="GET">
            <input type="text" name="ara" placeholder="Ad veya e-posta ara..." value="<?= temizle($arama) ?>" style="padding:8px 14px;border:2px solid var(--border);border-radius:8px;outline:none;width:260px">
        </form>
    </div>
    <div class="admin-table-card">
        <table class="admin-tablo">
            <thead><tr><th>#</th><th data-sort>Ad Soyad</th><th>E-posta</th><th>Telefon</th><th>İlan</th><th>Rol</th><th>Durum</th><th>Kayıt</th><th>İşlem</th></tr></thead>
            <tbody>
            <?php foreach ($uyeler as $u): ?>
            <tr>
                <td><?= $u['id'] ?></td>
                <td><?= temizle($u['ad_soyad']) ?></td>
                <td style="font-size:12px"><?= temizle($u['email']) ?></td>
                <td><?= temizle($u['telefon'] ?? '-') ?></td>
                <td><?= $u['ilan_sayisi'] ?></td>
                <td><span class="durum-badge <?= $u['rol']==='admin'?'durum-onay':'durum-aktif' ?>"><?= $u['rol'] ?></span></td>
                <td><span class="durum-badge durum-<?= $u['durum'] ?>"><?= $u['durum'] ?></span></td>
                <td><?= date('d.m.y', strtotime($u['kayit_tarihi'])) ?></td>
                <td style="white-space:nowrap">
                    <?php if ($u['id'] != $_SESSION['kullanici_id']): ?>
                    <?php if ($u['durum'] !== 'banli'): ?>
                    <a href="?ban=<?= $u['id'] ?>" class="btn-sm btn-del btn-sil-onay" title="Banla"><i class="fa fa-ban"></i></a>
                    <?php else: ?>
                    <a href="?aktif=<?= $u['id'] ?>" class="btn-sm btn-ok" title="Aktifleştir"><i class="fa fa-check"></i></a>
                    <?php endif; ?>
                    <?php if ($u['rol'] !== 'admin'): ?>
                    <a href="?admin_yap=<?= $u['id'] ?>" class="btn-sm btn-edit btn-sil-onay" title="Admin Yap"><i class="fa fa-crown"></i></a>
                    <?php endif; ?>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php $tp = ceil($toplam/$limit); if ($tp > 1): ?>
    <div class="pagination" style="justify-content:flex-start;margin-top:20px">
        <?php for ($p=1;$p<=$tp;$p++): ?>
        <a href="?ara=<?= urlencode($arama) ?>&sayfa=<?= $p ?>" class="<?= $p==$sayfa?'current':'' ?>"><?= $p ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</main>
</div>
<script src="../js/main.js"></script>
</body>
</html>
