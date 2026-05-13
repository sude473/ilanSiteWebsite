<?php
require_once '../includes/config.php';
girisGerekli();
adminGerekli();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['ekle'])) {
        $ad = trim($_POST['ad'] ?? '');
        $slug = trim($_POST['slug'] ?? strtolower(str_replace(' ', '-', $ad)));
        $ikon = trim($_POST['ikon'] ?? 'fa-tag');
        $ust = intval($_POST['ust_id'] ?? 0) ?: null;
        $sira = intval($_POST['sira'] ?? 0);
        if ($ad && $slug) {
            $pdo->prepare("INSERT INTO kategoriler (ust_id,ad,slug,ikon,sira) VALUES (?,?,?,?,?)")->execute([$ust,$ad,$slug,$ikon,$sira]);
            $_SESSION['basari'] = 'Kategori eklendi.';
        }
    }
    if (isset($_POST['sil'])) {
        $pdo->prepare("DELETE FROM kategoriler WHERE id=?")->execute([intval($_POST['sil'])]);
        $_SESSION['basari'] = 'Kategori silindi.';
    }
    header('Location: kategoriler.php'); exit;
}

$kategoriler = $pdo->query("
    SELECT k.*, u.ad as ust_ad, (SELECT COUNT(*) FROM ilanlar WHERE kategori_id=k.id) as ilan_sayisi
    FROM kategoriler k LEFT JOIN kategoriler u ON k.ust_id=u.id
    ORDER BY k.ust_id IS NULL DESC, k.sira, k.ad
")->fetchAll();
$ust_katlar = $pdo->query("SELECT * FROM kategoriler WHERE ust_id IS NULL ORDER BY sira")->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Kategoriler - Admin</title>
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
        <a href="kullanicilar.php" class="admin-nav-item"><i class="fa fa-users"></i> Kullanıcılar</a>
        <a href="kategoriler.php" class="admin-nav-item active"><i class="fa fa-th"></i> Kategoriler</a>
        <div class="admin-nav-section">Sistem</div>
        <a href="../index.php" class="admin-nav-item"><i class="fa fa-globe"></i> Siteye Dön</a>
        <a href="../cikis.php" class="admin-nav-item"><i class="fa fa-sign-out-alt"></i> Çıkış</a>
    </nav>
</aside>
<main class="admin-content">
    <?php if(isset($_SESSION['basari'])): ?>
    <div class="flash flash-basari" style="border-radius:8px;margin-bottom:16px"><i class="fa fa-check-circle"></i> <?= temizle($_SESSION['basari']) ?></div>
    <?php unset($_SESSION['basari']); endif; ?>

    <div class="admin-topbar"><h1>Kategoriler</h1></div>

    <div style="display:grid;grid-template-columns:1fr 340px;gap:24px;align-items:start">
        <div class="admin-table-card">
            <table class="admin-tablo">
                <thead><tr><th>İkon</th><th data-sort>Kategori Adı</th><th>Üst Kategori</th><th>Slug</th><th>İlan</th><th>Sıra</th><th>İşlem</th></tr></thead>
                <tbody>
                <?php foreach ($kategoriler as $k): ?>
                <tr>
                    <td><i class="fa <?= temizle($k['ikon']) ?>" style="color:var(--primary)"></i></td>
                    <td><?= $k['ust_id'] ? '&nbsp;&nbsp;↳ ' : '' ?><strong><?= temizle($k['ad']) ?></strong></td>
                    <td><?= $k['ust_ad'] ? temizle($k['ust_ad']) : '<span style="color:#ccc">-</span>' ?></td>
                    <td style="font-size:12px;color:var(--text-muted)"><?= temizle($k['slug']) ?></td>
                    <td><?= $k['ilan_sayisi'] ?></td>
                    <td><?= $k['sira'] ?></td>
                    <td>
                        <form method="POST" style="display:inline">
                            <input type="hidden" name="sil" value="<?= $k['id'] ?>">
                            <button type="submit" class="btn-sm btn-del btn-sil-onay"><i class="fa fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Yeni Kategori Ekle -->
        <div style="background:white;border-radius:var(--radius);padding:24px;box-shadow:var(--shadow)">
            <h3 style="font-family:var(--font-main);font-size:16px;font-weight:700;margin-bottom:18px"><i class="fa fa-plus" style="color:var(--primary)"></i> Yeni Kategori</h3>
            <form method="POST">
                <div class="form-group">
                    <label>Kategori Adı *</label>
                    <input type="text" name="ad" placeholder="örn: Vasıta" required>
                </div>
                <div class="form-group">
                    <label>Slug *</label>
                    <input type="text" name="slug" placeholder="ornek-slug">
                </div>
                <div class="form-group">
                    <label>Font Awesome İkon</label>
                    <input type="text" name="ikon" placeholder="fa-car" value="fa-tag">
                </div>
                <div class="form-group">
                    <label>Üst Kategori</label>
                    <select name="ust_id">
                        <option value="">Ana Kategori</option>
                        <?php foreach ($ust_katlar as $uk): ?>
                        <option value="<?= $uk['id'] ?>"><?= temizle($uk['ad']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Sıra</label>
                    <input type="number" name="sira" value="0" min="0">
                </div>
                <button type="submit" name="ekle" value="1" class="btn-kaydet" style="width:100%;text-align:center">
                    <i class="fa fa-plus"></i> Ekle
                </button>
            </form>
        </div>
    </div>
</main>
</div>
<script src="../js/main.js"></script>
</body>
</html>
