<?php
require_once 'includes/config.php';
girisGerekli();
$sayfa_baslik = 'İlan Düzenle';

$id = intval($_GET['id'] ?? 0);
$ilan_st = $pdo->prepare("SELECT * FROM ilanlar WHERE id=?");
$ilan_st->execute([$id]);
$ilan = $ilan_st->fetch();

if (!$ilan || ($ilan['kullanici_id'] !== $_SESSION['kullanici_id'] && !adminMi())) {
    header('Location: profil.php'); exit;
}

$sehirler = ilSehirler($pdo);
$kategoriler_all = kategoriGetir($pdo);
$fotolar = $pdo->prepare("SELECT * FROM ilan_fotolar WHERE ilan_id=? ORDER BY kapak DESC, sira");
$fotolar->execute([$id]);
$fotolar = $fotolar->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $baslik = trim($_POST['baslik'] ?? '');
    $kat_id = intval($_POST['kategori_id'] ?? 0);
    $aciklama = trim($_POST['aciklama'] ?? '');
    $fiyat = str_replace(['.',',' ], ['',''], $_POST['fiyat'] ?? '');
    $fiyat_turu = $_POST['fiyat_turu'] ?? 'TL';
    $pazarlik = isset($_POST['pazarlik']) ? 1 : 0;
    $il = trim($_POST['il'] ?? '');
    $ilce = trim($_POST['ilce'] ?? '');
    $ozs = [];
    if (!empty($_POST['oz_key'])) {
        foreach ($_POST['oz_key'] as $i => $k) {
            if (trim($k) && isset($_POST['oz_val'][$i]) && trim($_POST['oz_val'][$i])) {
                $ozs[trim($k)] = trim($_POST['oz_val'][$i]);
            }
        }
    }
    if ($baslik && $kat_id) {
        $pdo->prepare("UPDATE ilanlar SET baslik=?,kategori_id=?,aciklama=?,fiyat=?,fiyat_turu=?,pazarlik=?,konum_il=?,konum_ilce=?,ozellikler=? WHERE id=?")
            ->execute([$baslik,$kat_id,$aciklama,$fiyat?:null,$fiyat_turu,$pazarlik,$il,$ilce,$ozs?json_encode($ozs,JSON_UNESCAPED_UNICODE):null,$id]);
        if (!empty($_FILES['fotolar']['name'][0])) {
            foreach ($_FILES['fotolar']['tmp_name'] as $i => $tmp) {
                if (!$tmp) continue;
                $ext = strtolower(pathinfo($_FILES['fotolar']['name'][$i], PATHINFO_EXTENSION));
                if (!in_array($ext,['jpg','jpeg','png','webp'])) continue;
                $dosya = uniqid('ilan_').'.'.$ext;
                if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR,0777,true);
                if (move_uploaded_file($tmp, UPLOAD_DIR.$dosya)) {
                    $pdo->prepare("INSERT INTO ilan_fotolar (ilan_id,dosya,sira) VALUES (?,?,?)")->execute([$id,$dosya,count($fotolar)+$i]);
                }
            }
        }
        $_SESSION['basari'] = 'İlan güncellendi.';
        header('Location: ilan.php?id='.$id); exit;
    }
}
$ozellikler = $ilan['ozellikler'] ? json_decode($ilan['ozellikler'], true) : [];
include 'includes/header.php';
?>
<div class="container" style="padding:28px 20px 60px;max-width:900px">
    <h1 style="font-family:var(--font-main);font-size:24px;font-weight:800;margin-bottom:24px"><i class="fa fa-edit" style="color:var(--primary)"></i> İlan Düzenle</h1>
    <form method="POST" enctype="multipart/form-data">
        <div class="form-card" style="margin-bottom:24px">
            <div class="form-group"><label>İlan Başlığı *</label><input type="text" name="baslik" value="<?= temizle($ilan['baslik']) ?>" required maxlength="200" data-maxlen="200"></div>
            <div class="form-row">
                <div class="form-group">
                    <label>Kategori *</label>
                    <select name="kategori_id" required>
                        <?php foreach ($kategoriler_all as $k): if (!$k['ust_id']): ?><optgroup label="<?= temizle($k['ad']) ?>"><?php else: ?>
                        <option value="<?= $k['id'] ?>" <?= $ilan['kategori_id']==$k['id']?'selected':'' ?>><?= temizle($k['ad']) ?></option>
                        <?php endif; endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Şehir</label>
                    <select name="il">
                        <option value="">Seçin</option>
                        <?php foreach ($sehirler as $s): ?><option value="<?= $s['ad'] ?>" <?= $ilan['konum_il']==$s['ad']?'selected':'' ?>><?= $s['ad'] ?></option><?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-group"><label>İlçe</label><input type="text" name="ilce" value="<?= temizle($ilan['konum_ilce']) ?>"></div>
            <div class="form-group"><label>Açıklama *</label><textarea name="aciklama" data-maxlen="5000" required><?= temizle($ilan['aciklama']) ?></textarea></div>
        </div>
        <div class="form-card" style="margin-bottom:24px">
            <div class="form-row">
                <div class="form-group"><label>Fiyat</label><input type="text" id="fiyatInput" name="fiyat" value="<?= $ilan['fiyat'] ? number_format($ilan['fiyat'],0,',','.') : '' ?>"></div>
                <div class="form-group"><label>Para Birimi</label><select name="fiyat_turu"><option value="TL" <?= $ilan['fiyat_turu']=='TL'?'selected':'' ?>>TL</option><option value="USD" <?= $ilan['fiyat_turu']=='USD'?'selected':'' ?>>USD</option><option value="EUR" <?= $ilan['fiyat_turu']=='EUR'?'selected':'' ?>>EUR</option></select></div>
            </div>
            <div class="form-group"><label style="display:flex;align-items:center;gap:8px;cursor:pointer;text-transform:none;letter-spacing:0"><input type="checkbox" name="pazarlik" style="width:auto" <?= $ilan['pazarlik']?'checked':'' ?>> Pazarlık payı var</label></div>
        </div>
        <div class="form-card" style="margin-bottom:24px">
            <h3 style="font-family:var(--font-main);font-size:16px;font-weight:700;margin-bottom:18px">Özellikler</h3>
            <div id="ozellikler-container">
                <?php foreach ($ozellikler as $k => $v): ?>
                <div class="ozellik-satir form-row" style="align-items:end;margin-bottom:12px">
                    <div class="form-group" style="margin-bottom:0"><input type="text" name="oz_key[]" value="<?= temizle($k) ?>"></div>
                    <div class="form-group" style="margin-bottom:0;display:flex;gap:8px"><input type="text" name="oz_val[]" value="<?= temizle($v) ?>" style="flex:1"><button type="button" onclick="this.closest('.ozellik-satir').remove()" style="padding:12px 14px;background:#fee2e2;color:#dc2626;border:none;border-radius:8px;cursor:pointer"><i class="fa fa-times"></i></button></div>
                </div>
                <?php endforeach; ?>
            </div>
            <button type="button" id="ozEkle" style="background:var(--primary-light);color:var(--primary);border:2px dashed var(--primary);padding:8px 18px;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer"><i class="fa fa-plus"></i> Özellik Ekle</button>
        </div>
        <div class="form-card" style="margin-bottom:24px">
            <h3 style="font-family:var(--font-main);font-size:16px;font-weight:700;margin-bottom:14px">Mevcut Fotoğraflar</h3>
            <?php if ($fotolar): ?>
            <div class="foto-preview-grid" style="margin-bottom:14px">
                <?php foreach ($fotolar as $f): ?>
                <div class="foto-preview-item">
                    <img src="<?= SITE_URL ?>/uploads/ilanlar/<?= temizle($f['dosya']) ?>" alt="">
                    <?php if ($f['kapak']): ?><span style="position:absolute;bottom:4px;left:4px;background:var(--primary);color:white;font-size:9px;padding:2px 5px;border-radius:4px">Kapak</span><?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <input type="file" id="fotoInput" name="fotolar[]" accept="image/*" multiple style="display:none">
            <div class="upload-alan"><i class="fa fa-cloud-upload-alt"></i><p>Yeni fotoğraf eklemek için tıklayın</p></div>
            <div class="foto-preview-grid" id="fotoPreviewGrid"></div>
        </div>
        <button type="submit" class="btn-kaydet"><i class="fa fa-save"></i> Değişiklikleri Kaydet</button>
    </form>
</div>
<script>
document.getElementById('ozEkle').addEventListener('click', function() {
    const cont = document.getElementById('ozellikler-container');
    const div = document.createElement('div');
    div.className = 'ozellik-satir form-row';
    div.style.cssText = 'align-items:end;margin-bottom:12px';
    div.innerHTML = `<div class="form-group" style="margin-bottom:0"><input type="text" name="oz_key[]" placeholder="Özellik adı"></div><div class="form-group" style="margin-bottom:0;display:flex;gap:8px"><input type="text" name="oz_val[]" placeholder="Değer" style="flex:1"><button type="button" onclick="this.closest('.ozellik-satir').remove()" style="padding:12px 14px;background:#fee2e2;color:#dc2626;border:none;border-radius:8px;cursor:pointer"><i class="fa fa-times"></i></button></div>`;
    cont.appendChild(div);
});
</script>
<?php include 'includes/footer.php'; ?>
