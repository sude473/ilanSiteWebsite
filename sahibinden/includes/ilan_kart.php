<?php
// includes/ilan_kart.php
// $ilan array'i gerekli
$favori_ids = [];
if (girisYapildi()) {
    static $fav_loaded = false;
    static $favori_ids_cache = [];
    if (!$fav_loaded) {
        $fst = $pdo->prepare("SELECT ilan_id FROM favoriler WHERE kullanici_id=?");
        $fst->execute([$_SESSION['kullanici_id']]);
        $favori_ids_cache = $fst->fetchAll(PDO::FETCH_COLUMN);
        $fav_loaded = true;
    }
    $favori_ids = $favori_ids_cache;
}
$is_fav = in_array($ilan['id'], $favori_ids);
?>
<div class="ilan-card">
    <a href="ilan.php?id=<?= $ilan['id'] ?>">
        <div class="ilan-card-img">
            <?php if ($ilan['kapak_foto']): ?>
                <img src="<?= SITE_URL ?>/uploads/ilanlar/<?= temizle($ilan['kapak_foto']) ?>" alt="<?= temizle($ilan['baslik']) ?>" loading="lazy">
            <?php else: ?>
                <div class="no-img"><i class="fa fa-image"></i></div>
            <?php endif; ?>
            <?php if (!empty($ilan['vitrin'])): ?>
                <span class="ilan-badge vitrin"><i class="fa fa-star"></i> Vitrin</span>
            <?php else: ?>
                <span class="ilan-badge"><?= temizle($ilan['kat_ad']) ?></span>
            <?php endif; ?>
        </div>
    </a>
    <button class="fav-btn <?= $is_fav ? 'active' : '' ?>" data-id="<?= $ilan['id'] ?>" title="Favorilere Ekle">
        <i class="<?= $is_fav ? 'fa' : 'far' ?> fa-heart"></i>
    </button>
    <div class="ilan-card-body">
        <div class="ilan-card-kat"><?= temizle($ilan['kat_ad']) ?></div>
        <a href="ilan.php?id=<?= $ilan['id'] ?>">
            <h3><?= temizle($ilan['baslik']) ?></h3>
        </a>
        <div class="ilan-card-fiyat">
            <?php if ($ilan['fiyat']): ?>
                <?= paraCevir($ilan['fiyat'], $ilan['fiyat_turu']) ?>
                <?php if ($ilan['pazarlik']): ?><small> · Pazarlık</small><?php endif; ?>
            <?php else: ?>
                <span style="color:var(--success)">Ücretsiz</span>
            <?php endif; ?>
        </div>
        <div class="ilan-card-meta">
            <span><i class="fa fa-map-marker-alt"></i> <?= temizle($ilan['konum_il'] ?? 'Belirtilmedi') ?></span>
            <span><i class="fa fa-clock"></i> <?= zamanFarki($ilan['olusturma_tarihi']) ?></span>
        </div>
    </div>
</div>
