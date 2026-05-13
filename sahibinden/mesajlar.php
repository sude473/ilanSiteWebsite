<?php
require_once 'includes/config.php';
girisGerekli();
$sayfa_baslik = 'Mesajlar';

$ilan_id = intval($_GET['ilan'] ?? 0);
$alici_id = intval($_GET['alici'] ?? 0);

// Yeni mesaj gönder
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mesaj = trim($_POST['mesaj'] ?? '');
    $alici = intval($_POST['alici_id'] ?? 0);
    $ilan = intval($_POST['ilan_id'] ?? 0);
    if ($mesaj && $alici && $alici !== $_SESSION['kullanici_id']) {
        $pdo->prepare("INSERT INTO mesajlar (ilan_id,gonderen_id,alici_id,mesaj) VALUES (?,?,?,?)")
            ->execute([$ilan ?: null, $_SESSION['kullanici_id'], $alici, $mesaj]);
        header('Location: mesajlar.php?ilan='.$ilan.'&alici='.$alici); exit;
    }
}

// Konuşma listesi
$konusmalar = $pdo->prepare("
    SELECT DISTINCT
        CASE WHEN m.gonderen_id=? THEN m.alici_id ELSE m.gonderen_id END as karsi_id,
        u.ad_soyad, u.profil_foto,
        (SELECT mesaj FROM mesajlar WHERE (gonderen_id=? AND alici_id=karsi_id) OR (gonderen_id=karsi_id AND alici_id=?) ORDER BY tarih DESC LIMIT 1) as son_mesaj,
        (SELECT COUNT(*) FROM mesajlar WHERE alici_id=? AND gonderen_id=karsi_id AND okundu=0) as okunmamis
    FROM mesajlar m JOIN kullanicilar u ON u.id = CASE WHEN m.gonderen_id=? THEN m.alici_id ELSE m.gonderen_id END
    WHERE m.gonderen_id=? OR m.alici_id=?
    GROUP BY karsi_id
    ORDER BY (SELECT MAX(tarih) FROM mesajlar WHERE (gonderen_id=? AND alici_id=karsi_id) OR (gonderen_id=karsi_id AND alici_id=?)) DESC
");
$uid = $_SESSION['kullanici_id'];
$konusmalar->execute([$uid,$uid,$uid,$uid,$uid,$uid,$uid,$uid,$uid]);
$konusmalar = $konusmalar->fetchAll();

// Aktif konuşma mesajları
$aktif_mesajlar = [];
$karsi_kisi = null;
if ($alici_id) {
    $pdo->prepare("UPDATE mesajlar SET okundu=1 WHERE alici_id=? AND gonderen_id=?")->execute([$uid, $alici_id]);
    $msgs = $pdo->prepare("SELECT m.*, u.ad_soyad, u.profil_foto FROM mesajlar m JOIN kullanicilar u ON m.gonderen_id=u.id WHERE (m.gonderen_id=? AND m.alici_id=?) OR (m.gonderen_id=? AND m.alici_id=?) ORDER BY m.tarih ASC LIMIT 100");
    $msgs->execute([$uid,$alici_id,$alici_id,$uid]);
    $aktif_mesajlar = $msgs->fetchAll();
    $karsi_kisi_st = $pdo->prepare("SELECT * FROM kullanicilar WHERE id=?");
    $karsi_kisi_st->execute([$alici_id]);
    $karsi_kisi = $karsi_kisi_st->fetch();
}

include 'includes/header.php';
?>
<div class="container" style="padding:28px 20px 60px">
    <h1 style="font-family:var(--font-main);font-size:24px;font-weight:800;margin-bottom:24px"><i class="fa fa-comments" style="color:var(--primary)"></i> Mesajlar</h1>

    <div style="display:grid;grid-template-columns:300px 1fr;gap:20px;height:600px">
        <!-- Konuşma Listesi -->
        <div style="background:white;border-radius:var(--radius);box-shadow:var(--shadow);overflow:hidden;display:flex;flex-direction:column">
            <div style="padding:16px;border-bottom:1px solid var(--border);font-weight:700;font-family:var(--font-main)">Konuşmalar</div>
            <div style="overflow-y:auto;flex:1">
                <?php if ($konusmalar): ?>
                <?php foreach ($konusmalar as $k): ?>
                <a href="mesajlar.php?alici=<?= $k['karsi_id'] ?>" style="display:flex;align-items:center;gap:12px;padding:14px 16px;border-bottom:1px solid #f3f4f6;transition:background .15s;background:<?= $alici_id==$k['karsi_id']?'var(--primary-light)':'' ?>">
                    <div style="width:42px;height:42px;border-radius:50%;background:var(--bg);overflow:hidden;flex-shrink:0;display:flex;align-items:center;justify-content:center;color:#ccc;font-size:20px">
                        <i class="fa fa-user"></i>
                    </div>
                    <div style="flex:1;min-width:0">
                        <div style="font-weight:700;font-size:14px;font-family:var(--font-main)"><?= temizle($k['ad_soyad']) ?></div>
                        <div style="font-size:12px;color:var(--text-muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= temizle(mb_strimwidth($k['son_mesaj']??'',0,40,'...')) ?></div>
                    </div>
                    <?php if ($k['okunmamis']): ?><span class="badge"><?= $k['okunmamis'] ?></span><?php endif; ?>
                </a>
                <?php endforeach; ?>
                <?php else: ?>
                <div style="text-align:center;padding:40px 16px;color:var(--text-muted);font-size:13px">Henüz mesajınız yok</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Mesaj Alanı -->
        <div style="background:white;border-radius:var(--radius);box-shadow:var(--shadow);display:flex;flex-direction:column">
            <?php if ($karsi_kisi): ?>
            <div style="padding:16px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:12px">
                <div style="width:40px;height:40px;border-radius:50%;background:var(--bg);display:flex;align-items:center;justify-content:center;color:#ccc;font-size:18px"><i class="fa fa-user"></i></div>
                <div style="font-weight:700;font-family:var(--font-main)"><?= temizle($karsi_kisi['ad_soyad']) ?></div>
            </div>
            <div style="flex:1;overflow-y:auto;padding:20px;display:flex;flex-direction:column;gap:12px" id="mesajAlani">
                <?php foreach ($aktif_mesajlar as $m): ?>
                <?php $benim = $m['gonderen_id'] == $uid; ?>
                <div style="display:flex;justify-content:<?= $benim?'flex-end':'flex-start' ?>">
                    <div style="max-width:70%;background:<?= $benim?'var(--primary)':'#f3f4f6' ?>;color:<?= $benim?'white':'var(--text)' ?>;padding:10px 14px;border-radius:<?= $benim?'16px 16px 4px 16px':'16px 16px 16px 4px' ?>;font-size:14px;line-height:1.5">
                        <?= nl2br(temizle($m['mesaj'])) ?>
                        <div style="font-size:10px;opacity:.6;margin-top:4px;text-align:right"><?= date('H:i', strtotime($m['tarih'])) ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div style="padding:14px;border-top:1px solid var(--border)">
                <form method="POST" style="display:flex;gap:10px">
                    <input type="hidden" name="alici_id" value="<?= $alici_id ?>">
                    <input type="hidden" name="ilan_id" value="<?= $ilan_id ?>">
                    <input type="text" name="mesaj" placeholder="Mesajınızı yazın..." style="flex:1;padding:10px 14px;border:2px solid var(--border);border-radius:10px;outline:none;font-size:14px" autocomplete="off" required>
                    <button type="submit" style="padding:10px 18px;background:var(--primary);color:white;border:none;border-radius:10px;cursor:pointer;font-size:16px"><i class="fa fa-paper-plane"></i></button>
                </form>
            </div>
            <?php else: ?>
            <div style="flex:1;display:flex;align-items:center;justify-content:center;flex-direction:column;color:var(--text-muted)">
                <i class="fa fa-comments" style="font-size:50px;opacity:.2;margin-bottom:14px"></i>
                <p>Bir konuşma seçin</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>
const alan = document.getElementById('mesajAlani');
if (alan) alan.scrollTop = alan.scrollHeight;
</script>
<?php include 'includes/footer.php'; ?>
