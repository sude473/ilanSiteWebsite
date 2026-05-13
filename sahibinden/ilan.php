<?php
require_once 'includes/config.php';

$id = intval($_GET['id'] ?? 0);
$ilan_st = $pdo->prepare("
    SELECT i.*, k.ad as kat_ad, k.slug as kat_slug,
           u.ad_soyad, u.telefon, u.profil_foto, u.id as satici_id,
           u.kayit_tarihi as satici_kayit
    FROM ilanlar i
    JOIN kategoriler k ON i.kategori_id=k.id
    JOIN kullanicilar u ON i.kullanici_id=u.id
    WHERE i.id=? AND i.durum='aktif'
");
$ilan_st->execute([$id]);
$ilan = $ilan_st->fetch();

if (!$ilan) { header('Location: index.php'); exit; }

// Görüntüleme artır
$pdo->prepare("UPDATE ilanlar SET goruntuleme=goruntuleme+1 WHERE id=?")->execute([$id]);

// Fotoğraflar
$fotolar = $pdo->prepare("SELECT * FROM ilan_fotolar WHERE ilan_id=? ORDER BY kapak DESC, sira");
$fotolar->execute([$id]);
$fotolar = $fotolar->fetchAll();

// Benzer ilanlar
$benzer = $pdo->prepare("
    SELECT i.*, (SELECT dosya FROM ilan_fotolar WHERE ilan_id=i.id AND kapak=1 LIMIT 1) as kapak_foto,
           k.ad as kat_ad
    FROM ilanlar i JOIN kategoriler k ON i.kategori_id=k.id
    WHERE i.kategori_id=? AND i.id!=? AND i.durum='aktif' LIMIT 4
");
$benzer->execute([$ilan['kategori_id'], $id]);
$benzer = $benzer->fetchAll();

$ozellikler = $ilan['ozellikler'] ? json_decode($ilan['ozellikler'], true) : [];
$sayfa_baslik = $ilan['baslik'];

include 'includes/header.php';
?>
<div class="container" style="padding:24px 20px 50px">
    <div class="breadcrumb">
        <a href="index.php">Ana Sayfa</a><span>›</span>
        <a href="kategori.php?slug=<?= $ilan['kat_slug'] ?>"><?= temizle($ilan['kat_ad']) ?></a><span>›</span>
        <?= temizle(mb_strimwidth($ilan['baslik'], 0, 50, '...')) ?>
    </div>

    <div style="display:grid;grid-template-columns:1fr 320px;gap:24px;align-items:start">
        <!-- SOL: İlan Detayı -->
        <div>
            <div class="ilan-detay">
                <!-- Fotoğraf Galerisi -->
                <div class="foto-galeri">
                    <?php if ($fotolar): ?>
                    <div class="foto-ana">
                        <img id="anaFoto" src="<?= SITE_URL ?>/uploads/ilanlar/<?= temizle($fotolar[0]['dosya']) ?>" alt="<?= temizle($ilan['baslik']) ?>">
                    </div>
                    <?php if (count($fotolar) > 1): ?>
                    <div class="foto-thumb-grid">
                        <?php foreach ($fotolar as $i => $f): ?>
                        <div class="foto-thumb <?= $i===0?'active':'' ?>" data-src="<?= SITE_URL ?>/uploads/ilanlar/<?= temizle($f['dosya']) ?>">
                            <img src="<?= SITE_URL ?>/uploads/ilanlar/<?= temizle($f['dosya']) ?>" alt="Foto <?= $i+1 ?>">
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <?php else: ?>
                    <div style="height:300px;background:#f3f4f6;border-radius:var(--radius);display:flex;align-items:center;justify-content:center;color:#ccc;font-size:60px">
                        <i class="fa fa-image"></i>
                    </div>
                    <?php endif; ?>
                </div>

                <h1 class="ilan-detay-baslik"><?= temizle($ilan['baslik']) ?></h1>
                <div class="ilan-detay-meta">
                    <span><i class="fa fa-tag"></i> <?= temizle($ilan['kat_ad']) ?></span>
                    <span><i class="fa fa-map-marker-alt"></i> <?= temizle($ilan['konum_il']) ?><?= $ilan['konum_ilce'] ? ', '.temizle($ilan['konum_ilce']) : '' ?></span>
                    <span><i class="fa fa-eye"></i> <?= number_format($ilan['goruntuleme']) ?> görüntülenme</span>
                    <span><i class="fa fa-clock"></i> <?= zamanFarki($ilan['olusturma_tarihi']) ?></span>
                    <?php if ($ilan['vitrin']): ?>
                    <span style="color:var(--warning)"><i class="fa fa-star"></i> Vitrin İlan</span>
                    <?php endif; ?>
                </div>

                <div class="ilan-detay-fiyat">
                    <?php if ($ilan['fiyat']): ?>
                        <?= paraCevir($ilan['fiyat'], $ilan['fiyat_turu']) ?>
                        <?php if ($ilan['pazarlik']): ?><span style="font-size:16px;color:var(--text-muted);font-weight:400"> · Pazarlık Payı Var</span><?php endif; ?>
                    <?php else: ?>
                        <span style="color:var(--success)">Ücretsiz</span>
                    <?php endif; ?>
                </div>

                <?php if ($ozellikler): ?>
                <h3 style="font-family:var(--font-main);font-size:16px;font-weight:700;margin-bottom:14px">Özellikler</h3>
                <div class="ozellikler-grid" style="margin-bottom:24px">
                    <?php foreach ($ozellikler as $anahtar => $deger): ?>
                    <div class="ozellik-item">
                        <strong><?= temizle($anahtar) ?></strong>
                        <span><?= temizle($deger) ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <h3 style="font-family:var(--font-main);font-size:16px;font-weight:700;margin-bottom:12px">Açıklama</h3>
                <div class="aciklama"><?= temizle($ilan['aciklama']) ?></div>

                <!-- Paylaş -->
                <div style="display:flex;gap:10px;flex-wrap:wrap;padding-top:20px;border-top:1px solid var(--border)">
                    <span style="font-size:13px;color:var(--text-muted);align-self:center">Paylaş:</span>
                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode(SITE_URL.'/ilan.php?id='.$id) ?>" target="_blank" class="btn-sm" style="background:#1877f2;color:white;padding:7px 14px;font-size:13px;border-radius:8px;display:flex;align-items:center;gap:5px"><i class="fab fa-facebook"></i> Facebook</a>
                    <a href="https://twitter.com/intent/tweet?url=<?= urlencode(SITE_URL.'/ilan.php?id='.$id) ?>&text=<?= urlencode($ilan['baslik']) ?>" target="_blank" class="btn-sm" style="background:#1da1f2;color:white;padding:7px 14px;font-size:13px;border-radius:8px;display:flex;align-items:center;gap:5px"><i class="fab fa-twitter"></i> Twitter</a>
                    <a href="https://wa.me/?text=<?= urlencode($ilan['baslik'].' '.SITE_URL.'/ilan.php?id='.$id) ?>" target="_blank" class="btn-sm" style="background:#25d366;color:white;padding:7px 14px;font-size:13px;border-radius:8px;display:flex;align-items:center;gap:5px"><i class="fab fa-whatsapp"></i> WhatsApp</a>
                </div>
            </div>
        </div>

        <!-- SAĞ: Satıcı & İletişim -->
        <div>
            <div class="profil-kart" style="margin-bottom:16px">
                <div style="display:flex;align-items:center;gap:14px;margin-bottom:16px">
                    <img src="<?= SITE_URL ?>/uploads/<?= temizle($ilan['profil_foto']) ?>" alt="Satıcı" class="profil-avatar" style="width:56px;height:56px">
                    <div>
                        <div style="font-family:var(--font-main);font-weight:700;font-size:16px"><?= temizle($ilan['ad_soyad']) ?></div>
                        <div style="font-size:12px;color:var(--text-muted)">Üye: <?= date('M Y', strtotime($ilan['satici_kayit'])) ?></div>
                    </div>
                </div>
                <a href="tel:<?= temizle($ilan['telefon']) ?>" class="btn-ilan-ver" style="display:flex;align-items:center;justify-content:center;gap:8px;width:100%;margin-bottom:10px;font-size:15px;padding:13px">
                    <i class="fa fa-phone"></i> <?= $ilan['telefon'] ? temizle($ilan['telefon']) : 'Telefon Göster' ?>
                </a>
                <?php if (girisYapildi() && $_SESSION['kullanici_id'] != $ilan['satici_id']): ?>
                <a href="mesajlar.php?ilan=<?= $id ?>&alici=<?= $ilan['satici_id'] ?>" class="btn-filtre" style="display:flex;align-items:center;justify-content:center;gap:8px;border-radius:var(--radius-sm)">
                    <i class="fa fa-comment"></i> Mesaj Gönder
                </a>
                <?php elseif (!girisYapildi()): ?>
                <a href="giris.php" class="btn-filtre" style="display:flex;align-items:center;justify-content:center;gap:8px;border-radius:var(--radius-sm)">
                    <i class="fa fa-sign-in-alt"></i> Giriş Yaparak Mesaj At
                </a>
                <?php endif; ?>
            </div>

            <div style="background:white;border-radius:var(--radius);padding:16px;box-shadow:var(--shadow)">
                <h4 style="font-family:var(--font-main);font-size:14px;font-weight:700;margin-bottom:10px">İlan Bilgileri</h4>
                <div style="font-size:13px;color:var(--text-muted)">
                    <div style="display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--border)">
                        <span>İlan No:</span><strong style="color:var(--text)">#<?= $ilan['id'] ?></strong>
                    </div>
                    <div style="display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--border)">
                        <span>Kategori:</span><strong style="color:var(--text)"><?= temizle($ilan['kat_ad']) ?></strong>
                    </div>
                    <div style="display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--border)">
                        <span>Konum:</span><strong style="color:var(--text)"><?= temizle($ilan['konum_il'] ?? '-') ?></strong>
                    </div>
                    <div style="display:flex;justify-content:space-between;padding:7px 0">
                        <span>Görüntüleme:</span><strong style="color:var(--text)"><?= number_format($ilan['goruntuleme']) ?></strong>
                    </div>
                </div>
            </div>

            <?php if (girisYapildi() && $_SESSION['kullanici_id'] == $ilan['satici_id']): ?>
            <div style="margin-top:14px;display:flex;gap:8px">
                <a href="ilan-duzenle.php?id=<?= $id ?>" class="btn-sm btn-edit" style="flex:1;padding:10px;text-align:center;border-radius:8px"><i class="fa fa-edit"></i> Düzenle</a>
                <a href="php/ilan_sil.php?id=<?= $id ?>" class="btn-sm btn-del btn-sil-onay" style="flex:1;padding:10px;text-align:center;border-radius:8px"><i class="fa fa-trash"></i> Sil</a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Benzer İlanlar -->
    <?php if ($benzer): ?>
    <section style="margin-top:40px">
        <h2 class="section-title"><i class="fa fa-layer-group" style="color:var(--primary)"></i> Benzer İlanlar</h2>
        <div class="ilan-grid">
            <?php foreach ($benzer as $ilan): ?>
            <?php include 'includes/ilan_kart.php'; ?>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
