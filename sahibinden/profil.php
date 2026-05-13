<?php
require_once 'includes/config.php';
girisGerekli();
$sayfa_baslik = 'Profilim';

$kullanici = $pdo->prepare("SELECT * FROM kullanicilar WHERE id=?");
$kullanici->execute([$_SESSION['kullanici_id']]);
$kullanici = $kullanici->fetch();

// İlanlarım
$ilanlarim = $pdo->prepare("
    SELECT i.*, k.ad as kat_ad,
           (SELECT dosya FROM ilan_fotolar WHERE ilan_id=i.id AND kapak=1 LIMIT 1) as kapak_foto
    FROM ilanlar i JOIN kategoriler k ON i.kategori_id=k.id
    WHERE i.kullanici_id=? ORDER BY i.olusturma_tarihi DESC
");
$ilanlarim->execute([$_SESSION['kullanici_id']]);
$ilanlarim = $ilanlarim->fetchAll();

// Profil güncelle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['profil_guncelle'])) {
    $ad = trim($_POST['ad'] ?? '');
    $tel = trim($_POST['telefon'] ?? '');
    if ($ad) {
        $pdo->prepare("UPDATE kullanicilar SET ad_soyad=?, telefon=? WHERE id=?")->execute([$ad, $tel, $_SESSION['kullanici_id']]);
        $_SESSION['ad_soyad'] = $ad;
        $_SESSION['basari'] = 'Profil güncellendi.';
        header('Location: profil.php'); exit;
    }
}

include 'includes/header.php';
?>
<div class="container" style="padding:28px 20px 60px">
    <div style="display:grid;grid-template-columns:300px 1fr;gap:24px;align-items:start">
        <!-- Sol Profil -->
        <div>
            <div class="profil-kart" style="text-align:center">
                <img src="<?= SITE_URL ?>/uploads/<?= temizle($kullanici['profil_foto']) ?>" class="profil-avatar" style="width:80px;height:80px;margin-bottom:12px">
                <h2 style="font-family:var(--font-main);font-size:18px;font-weight:800"><?= temizle($kullanici['ad_soyad']) ?></h2>
                <p style="font-size:13px;color:var(--text-muted);margin-bottom:16px"><?= temizle($kullanici['email']) ?></p>
                <?php if ($kullanici['rol'] === 'admin'): ?>
                <div style="background:var(--warning);color:white;display:inline-block;padding:3px 12px;border-radius:20px;font-size:12px;font-weight:700;margin-bottom:16px"><i class="fa fa-crown"></i> Admin</div>
                <?php endif; ?>
                <div style="font-size:13px;color:var(--text-muted);margin-bottom:16px">
                    Üyelik: <?= date('d.m.Y', strtotime($kullanici['kayit_tarihi'])) ?>
                </div>
                <a href="ilan-ver.php" class="btn-ilan-ver" style="display:block;text-align:center;padding:12px">
                    <i class="fa fa-plus"></i> Yeni İlan Ver
                </a>
            </div>

            <!-- Profil Düzenle -->
            <div class="profil-kart" style="margin-top:16px">
                <h4 style="font-family:var(--font-main);font-size:15px;font-weight:700;margin-bottom:16px">Profil Düzenle</h4>
                <form method="POST">
                    <input type="hidden" name="profil_guncelle" value="1">
                    <div class="form-group">
                        <label>Ad Soyad</label>
                        <input type="text" name="ad" value="<?= temizle($kullanici['ad_soyad']) ?>">
                    </div>
                    <div class="form-group">
                        <label>Telefon</label>
                        <input type="tel" name="telefon" value="<?= temizle($kullanici['telefon']) ?>">
                    </div>
                    <button type="submit" class="btn-filtre">Güncelle</button>
                </form>
            </div>
        </div>

        <!-- İlanlarım -->
        <div>
            <h2 style="font-family:var(--font-main);font-size:22px;font-weight:800;margin-bottom:20px">
                İlanlarım <span style="font-size:15px;color:var(--text-muted);font-weight:400">(<?= count($ilanlarim) ?>)</span>
            </h2>
            <?php if ($ilanlarim): ?>
            <div style="display:flex;flex-direction:column;gap:14px">
                <?php foreach ($ilanlarim as $il): ?>
                <div style="background:white;border-radius:var(--radius);padding:16px;box-shadow:var(--shadow);display:flex;gap:16px;align-items:center">
                    <div style="width:80px;height:70px;border-radius:var(--radius-sm);overflow:hidden;flex-shrink:0;background:#f3f4f6">
                        <?php if ($il['kapak_foto']): ?>
                        <img src="<?= SITE_URL ?>/uploads/ilanlar/<?= temizle($il['kapak_foto']) ?>" style="width:100%;height:100%;object-fit:cover" alt="">
                        <?php else: ?>
                        <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#ccc"><i class="fa fa-image fa-lg"></i></div>
                        <?php endif; ?>
                    </div>
                    <div style="flex:1;min-width:0">
                        <a href="ilan.php?id=<?= $il['id'] ?>" style="font-family:var(--font-main);font-weight:700;font-size:15px;display:block;margin-bottom:4px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                            <?= temizle($il['baslik']) ?>
                        </a>
                        <div style="font-size:13px;color:var(--text-muted);display:flex;gap:14px;flex-wrap:wrap">
                            <span><?= temizle($il['kat_ad']) ?></span>
                            <span><i class="fa fa-eye"></i> <?= number_format($il['goruntuleme']) ?></span>
                            <span><?= zamanFarki($il['olusturma_tarihi']) ?></span>
                        </div>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;flex-shrink:0">
                        <span class="durum-badge durum-<?= $il['durum'] ?>"><?= ucfirst(str_replace('_',' ',$il['durum'])) ?></span>
                        <?php if ($il['fiyat']): ?>
                        <strong style="color:var(--primary);font-family:var(--font-main)"><?= paraCevir($il['fiyat'],$il['fiyat_turu']) ?></strong>
                        <?php endif; ?>
                        <a href="ilan-duzenle.php?id=<?= $il['id'] ?>" class="btn-sm btn-edit"><i class="fa fa-edit"></i></a>
                        <a href="php/ilan_sil.php?id=<?= $il['id'] ?>" class="btn-sm btn-del btn-sil-onay"><i class="fa fa-trash"></i></a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div style="text-align:center;padding:60px 20px;background:white;border-radius:var(--radius);box-shadow:var(--shadow)">
                <i class="fa fa-clipboard-list" style="font-size:48px;color:#d1d5db;margin-bottom:14px;display:block"></i>
                <p style="color:var(--text-muted)">Henüz hiç ilanınız yok.</p>
                <a href="ilan-ver.php" class="btn-ilan-ver" style="display:inline-flex;margin-top:16px;align-items:center;gap:6px"><i class="fa fa-plus"></i> İlk İlanını Ver</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
