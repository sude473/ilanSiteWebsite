<?php
require_once 'includes/config.php';
$sayfa_baslik = 'İlan Ara';

$q = trim($_GET['q'] ?? '');
$kat_id = intval($_GET['kategori'] ?? 0);
$il = trim($_GET['il'] ?? '');
$min = intval($_GET['min'] ?? 0);
$max = intval($_GET['max'] ?? 0);
$siralama = $_GET['siralama'] ?? 'yeni';
$sayfa = max(1, intval($_GET['sayfa'] ?? 1));
$sayfa_basi = 16;

$where = ["i.durum='aktif'"];
$params = [];

if ($q) { $where[] = "i.baslik LIKE ?"; $params[] = "%$q%"; }
if ($kat_id) {
    // Alt kategorileri de dahil et
    $alts = $pdo->prepare("SELECT id FROM kategoriler WHERE id=? OR ust_id=?");
    $alts->execute([$kat_id, $kat_id]);
    $kat_ids = $alts->fetchAll(PDO::FETCH_COLUMN);
    $phs = implode(',', array_fill(0, count($kat_ids), '?'));
    $where[] = "i.kategori_id IN ($phs)";
    $params = array_merge($params, $kat_ids);
}
if ($il) { $where[] = "i.konum_il=?"; $params[] = $il; }
if ($min) { $where[] = "i.fiyat >= ?"; $params[] = $min; }
if ($max) { $where[] = "i.fiyat <= ?"; $params[] = $max; }

$wh = implode(' AND ', $where);
$order = match($siralama) {
    'eski' => 'i.olusturma_tarihi ASC',
    'ucuz' => 'i.fiyat ASC',
    'pahali' => 'i.fiyat DESC',
    default => 'i.vitrin DESC, i.olusturma_tarihi DESC'
};

$count_st = $pdo->prepare("SELECT COUNT(*) FROM ilanlar i WHERE $wh");
$count_st->execute($params);
$toplam = $count_st->fetchColumn();
$toplam_sayfa = ceil($toplam / $sayfa_basi);
$offset = ($sayfa - 1) * $sayfa_basi;

$ilanlar_st = $pdo->prepare("
    SELECT i.*, k.ad as kat_ad,
           (SELECT dosya FROM ilan_fotolar WHERE ilan_id=i.id AND kapak=1 LIMIT 1) as kapak_foto
    FROM ilanlar i JOIN kategoriler k ON i.kategori_id=k.id
    WHERE $wh ORDER BY $order LIMIT $sayfa_basi OFFSET $offset
");
$ilanlar_st->execute($params);
$ilanlar = $ilanlar_st->fetchAll();

$sehirler = ilSehirler($pdo);
$kategoriler_all = kategoriGetir($pdo);

include 'includes/header.php';
?>
<div class="container" style="padding-top:24px;padding-bottom:40px">
    <div class="breadcrumb">
        <a href="index.php">Ana Sayfa</a><span>›</span>
        <?php if ($q): ?><a href="ara.php?q=<?= urlencode($q) ?>">"<?= temizle($q) ?>"</a><?php else: ?>Tüm İlanlar<?php endif; ?>
    </div>

    <div class="page-wrapper">
        <!-- FİLTRE PANEL -->
        <aside class="sidebar">
            <h3><i class="fa fa-filter" style="color:var(--primary)"></i> Filtrele</h3>
            <form method="GET" action="ara.php">
                <?php if ($q): ?><input type="hidden" name="q" value="<?= temizle($q) ?>"><?php endif; ?>
                <div class="filter-group">
                    <label>Kategori</label>
                    <select name="kategori">
                        <option value="">Tüm Kategoriler</option>
                        <?php foreach ($kategoriler_all as $k):
                            if (!$k['ust_id']): ?>
                            <option value="<?= $k['id'] ?>" <?= $kat_id==$k['id']?'selected':'' ?>><?= temizle($k['ad']) ?></option>
                            <?php else: ?>
                            <option value="<?= $k['id'] ?>" <?= $kat_id==$k['id']?'selected':'' ?> style="padding-left:12px">
                                &nbsp;&nbsp;↳ <?= temizle($k['ad']) ?>
                            </option>
                        <?php endif; endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Şehir</label>
                    <select name="il">
                        <option value="">Tüm Şehirler</option>
                        <?php foreach ($sehirler as $s): ?>
                        <option value="<?= $s['ad'] ?>" <?= $il==$s['ad']?'selected':'' ?>><?= $s['ad'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Fiyat Aralığı (TL)</label>
                    <div class="price-range">
                        <input type="number" name="min" placeholder="Min" value="<?= $min ?: '' ?>">
                        <input type="number" name="max" placeholder="Max" value="<?= $max ?: '' ?>">
                    </div>
                </div>
                <button type="submit" class="btn-filtre"><i class="fa fa-search"></i> Filtrele</button>
                <a href="ara.php" style="display:block;text-align:center;margin-top:10px;font-size:13px;color:var(--text-muted)">Filtreleri Temizle</a>
            </form>
        </aside>

        <!-- İLAN LİSTESİ -->
        <div>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px">
                <div>
                    <?php if ($q): ?>
                    <h1 style="font-family:var(--font-main);font-size:20px;font-weight:800">
                        "<span style="color:var(--primary)"><?= temizle($q) ?></span>" için <?= number_format($toplam) ?> sonuç
                    </h1>
                    <?php else: ?>
                    <h1 style="font-family:var(--font-main);font-size:20px;font-weight:800">
                        Toplam <span style="color:var(--primary)"><?= number_format($toplam) ?></span> ilan
                    </h1>
                    <?php endif; ?>
                </div>
                <form method="GET" style="display:flex;align-items:center;gap:8px">
                    <?php foreach ($_GET as $k => $v): if ($k !== 'siralama' && $k !== 'sayfa'): ?>
                    <input type="hidden" name="<?= htmlspecialchars($k) ?>" value="<?= htmlspecialchars($v) ?>">
                    <?php endif; endforeach; ?>
                    <label style="font-size:13px;color:var(--text-muted)">Sırala:</label>
                    <select name="siralama" onchange="this.form.submit()" style="padding:7px 12px;border:2px solid var(--border);border-radius:8px;font-size:13px;outline:none">
                        <option value="yeni" <?= $siralama=='yeni'?'selected':'' ?>>En Yeni</option>
                        <option value="eski" <?= $siralama=='eski'?'selected':'' ?>>En Eski</option>
                        <option value="ucuz" <?= $siralama=='ucuz'?'selected':'' ?>>En Ucuz</option>
                        <option value="pahali" <?= $siralama=='pahali'?'selected':'' ?>>En Pahalı</option>
                    </select>
                </form>
            </div>

            <?php if ($ilanlar): ?>
            <div class="ilan-grid">
                <?php foreach ($ilanlar as $ilan): ?>
                <?php include 'includes/ilan_kart.php'; ?>
                <?php endforeach; ?>
            </div>

            <!-- PAGİNASYON -->
            <?php if ($toplam_sayfa > 1): ?>
            <div class="pagination">
                <?php
                $base_params = $_GET;
                unset($base_params['sayfa']);
                $base_url = 'ara.php?' . http_build_query($base_params) . '&sayfa=';
                if ($sayfa > 1): ?>
                    <a href="<?= $base_url . ($sayfa-1) ?>"><i class="fa fa-chevron-left"></i></a>
                <?php endif;
                for ($p = max(1,$sayfa-2); $p <= min($toplam_sayfa,$sayfa+2); $p++): ?>
                    <?php if ($p == $sayfa): ?>
                        <span class="current"><?= $p ?></span>
                    <?php else: ?>
                        <a href="<?= $base_url . $p ?>"><?= $p ?></a>
                    <?php endif; ?>
                <?php endfor;
                if ($sayfa < $toplam_sayfa): ?>
                    <a href="<?= $base_url . ($sayfa+1) ?>"><i class="fa fa-chevron-right"></i></a>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php else: ?>
            <div style="text-align:center;padding:80px 20px;color:var(--text-muted)">
                <i class="fa fa-search" style="font-size:60px;opacity:.2;margin-bottom:20px;display:block"></i>
                <h3 style="font-family:var(--font-main);font-size:20px;margin-bottom:8px">Sonuç Bulunamadı</h3>
                <p>Arama kriterlerinizi değiştirmeyi deneyin.</p>
                <a href="ara.php" style="display:inline-block;margin-top:16px;color:var(--primary)">Tüm İlanları Gör</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
