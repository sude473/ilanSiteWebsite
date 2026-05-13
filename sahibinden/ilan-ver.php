<?php
require_once 'includes/config.php';
girisGerekli();
$sayfa_baslik = 'İlan Ver';

$sehirler = ilSehirler($pdo);
$kategoriler_all = kategoriGetir($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $baslik = trim($_POST['baslik'] ?? '');
    $kat_id = intval($_POST['kategori_id'] ?? 0);
    $aciklama = trim($_POST['aciklama'] ?? '');
    $fiyat = str_replace(['.',',' ], ['',''], $_POST['fiyat'] ?? '');
    $fiyat_turu = $_POST['fiyat_turu'] ?? 'TL';
    $pazarlik = isset($_POST['pazarlik']) ? 1 : 0;
    $il = trim($_POST['il'] ?? '');
    $ilce = trim($_POST['ilce'] ?? '');

    if (!$baslik || !$kat_id || !$aciklama) {
        $hata = 'Başlık, kategori ve açıklama zorunludur.';
    } else {
        // Özellikler JSON
        $ozs = [];
        if (!empty($_POST['oz_key'])) {
            foreach ($_POST['oz_key'] as $i => $k) {
                if (trim($k) && isset($_POST['oz_val'][$i]) && trim($_POST['oz_val'][$i])) {
                    $ozs[trim($k)] = trim($_POST['oz_val'][$i]);
                }
            }
        }

        $st = $pdo->prepare("INSERT INTO ilanlar (kullanici_id,kategori_id,baslik,aciklama,fiyat,fiyat_turu,pazarlik,konum_il,konum_ilce,ozellikler,bitis_tarihi) VALUES (?,?,?,?,?,?,?,?,?,?,DATE_ADD(NOW(),INTERVAL 30 DAY))");
        $st->execute([$_SESSION['kullanici_id'], $kat_id, $baslik, $aciklama, $fiyat ?: null, $fiyat_turu, $pazarlik, $il, $ilce, $ozs ? json_encode($ozs, JSON_UNESCAPED_UNICODE) : null]);
        $ilan_id = $pdo->lastInsertId();

        // Fotoğraf yükle
        if (!empty($_FILES['fotolar']['name'][0])) {
            $kapak_set = false;
            foreach ($_FILES['fotolar']['tmp_name'] as $i => $tmp) {
                if (!$tmp) continue;
                $ext = strtolower(pathinfo($_FILES['fotolar']['name'][$i], PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg','jpeg','png','webp'])) continue;
                $dosya = uniqid('ilan_') . '.' . $ext;
                $hedef = UPLOAD_DIR . $dosya;
                if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0777, true);
                if (move_uploaded_file($tmp, $hedef)) {
                    $kapak = !$kapak_set ? 1 : 0;
                    $pdo->prepare("INSERT INTO ilan_fotolar (ilan_id,dosya,kapak,sira) VALUES (?,?,?,?)")->execute([$ilan_id, $dosya, $kapak, $i]);
                    $kapak_set = true;
                }
            }
        }

        $_SESSION['basari'] = 'İlanınız başarıyla oluşturuldu. Onay bekliyor.';
        header('Location: profil.php'); exit;
    }
}

include 'includes/header.php';
?>
<div class="container" style="padding:28px 20px 60px;max-width:900px">
    <h1 style="font-family:var(--font-main);font-size:26px;font-weight:800;margin-bottom:6px"><i class="fa fa-plus-circle" style="color:var(--primary)"></i> Yeni İlan Ver</h1>
    <p style="color:var(--text-muted);margin-bottom:28px">Ücretsiz ilan verin, binlerce kişiye ulaşın</p>

    <?php if (isset($hata)): ?>
    <div class="flash flash-hata" style="border-radius:8px;margin-bottom:20px"><i class="fa fa-exclamation-circle"></i> <?= temizle($hata) ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <!-- TEMEL BİLGİLER -->
        <div class="form-card" style="margin-bottom:24px">
            <h3 style="font-family:var(--font-main);font-size:18px;font-weight:800;margin-bottom:22px;padding-bottom:12px;border-bottom:2px solid var(--border)">
                <i class="fa fa-info-circle" style="color:var(--primary)"></i> Temel Bilgiler
            </h3>
            <div class="form-group">
                <label>İlan Başlığı *</label>
                <input type="text" name="baslik" placeholder="Örn: iPhone 14 Pro Max 256GB Siyah" maxlength="200" data-maxlen="200" value="<?= temizle($_POST['baslik'] ?? '') ?>" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Kategori *</label>
                    <select name="kategori_id" required>
                        <option value="">Kategori Seçin</option>
                        <?php foreach ($kategoriler_all as $k):
                            if (!$k['ust_id']): ?>
                            <optgroup label="<?= temizle($k['ad']) ?>">
                            <?php else: ?>
                            <option value="<?= $k['id'] ?>" <?= (!empty($_POST['kategori_id']) && $_POST['kategori_id']==$k['id'])?'selected':'' ?>>
                                <?= temizle($k['ad']) ?>
                            </option>
                        <?php endif; endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Konum (Şehir)</label>
                    <select name="il">
                        <option value="">Şehir Seçin</option>
                        <?php foreach ($sehirler as $s): ?>
                        <option value="<?= $s['ad'] ?>" <?= (!empty($_POST['il']) && $_POST['il']==$s['ad'])?'selected':'' ?>><?= $s['ad'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>İlçe</label>
                <input type="text" name="ilce" placeholder="İlçe adı" value="<?= temizle($_POST['ilce'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Açıklama *</label>
                <textarea name="aciklama" placeholder="Ürününüzü detaylıca açıklayın..." data-maxlen="5000" required><?= temizle($_POST['aciklama'] ?? '') ?></textarea>
            </div>
        </div>

        <!-- FİYAT -->
        <div class="form-card" style="margin-bottom:24px">
            <h3 style="font-family:var(--font-main);font-size:18px;font-weight:800;margin-bottom:22px;padding-bottom:12px;border-bottom:2px solid var(--border)">
                <i class="fa fa-tag" style="color:var(--primary)"></i> Fiyat
            </h3>
            <div class="form-row">
                <div class="form-group">
                    <label>Fiyat (boş bırakın = Ücretsiz)</label>
                    <input type="text" id="fiyatInput" name="fiyat" placeholder="Örn: 15.000" value="<?= temizle($_POST['fiyat'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Para Birimi</label>
                    <select name="fiyat_turu">
                        <option value="TL">TL</option>
                        <option value="USD">USD ($)</option>
                        <option value="EUR">EUR (€)</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;text-transform:none;letter-spacing:0">
                    <input type="checkbox" name="pazarlik" style="width:auto" <?= isset($_POST['pazarlik'])?'checked':'' ?>>
                    Pazarlık payı var
                </label>
            </div>
        </div>

        <!-- ÖZELLİKLER -->
        <div class="form-card" style="margin-bottom:24px">
            <h3 style="font-family:var(--font-main);font-size:18px;font-weight:800;margin-bottom:22px;padding-bottom:12px;border-bottom:2px solid var(--border)">
                <i class="fa fa-list" style="color:var(--primary)"></i> Özellikler <small style="font-size:13px;color:var(--text-muted);font-weight:400">(İsteğe bağlı)</small>
            </h3>
            <div id="ozellikler-container">
                <div class="ozellik-satir form-row" style="align-items:end;margin-bottom:12px">
                    <div class="form-group" style="margin-bottom:0"><input type="text" name="oz_key[]" placeholder="Özellik adı (örn: Marka)"></div>
                    <div class="form-group" style="margin-bottom:0"><input type="text" name="oz_val[]" placeholder="Değer (örn: Apple)"></div>
                </div>
            </div>
            <button type="button" id="ozEkle" style="background:var(--primary-light);color:var(--primary);border:2px dashed var(--primary);padding:8px 18px;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer;margin-top:4px">
                <i class="fa fa-plus"></i> Özellik Ekle
            </button>
        </div>

        <!-- FOTOĞRAFLAR -->
        <div class="form-card" style="margin-bottom:24px">
            <h3 style="font-family:var(--font-main);font-size:18px;font-weight:800;margin-bottom:22px;padding-bottom:12px;border-bottom:2px solid var(--border)">
                <i class="fa fa-images" style="color:var(--primary)"></i> Fotoğraflar
            </h3>
            <input type="file" id="fotoInput" name="fotolar[]" accept="image/*" multiple style="display:none" max="10">
            <div class="upload-alan">
                <i class="fa fa-cloud-upload-alt"></i>
                <p><strong>Tıklayın</strong> veya fotoğrafları buraya sürükleyin</p>
                <p style="font-size:12px;margin-top:6px">JPG, PNG, WebP · Maks 10 fotoğraf · İlk fotoğraf kapak olur</p>
            </div>
            <div class="foto-preview-grid" id="fotoPreviewGrid"></div>
        </div>

        <button type="submit" class="btn-kaydet">
            <i class="fa fa-paper-plane"></i> İlanı Yayınla
        </button>
    </form>
</div>

<script>
document.getElementById('ozEkle').addEventListener('click', function() {
    const cont = document.getElementById('ozellikler-container');
    const div = document.createElement('div');
    div.className = 'ozellik-satir form-row';
    div.style.cssText = 'align-items:end;margin-bottom:12px';
    div.innerHTML = `
        <div class="form-group" style="margin-bottom:0"><input type="text" name="oz_key[]" placeholder="Özellik adı"></div>
        <div class="form-group" style="margin-bottom:0;display:flex;gap:8px">
            <input type="text" name="oz_val[]" placeholder="Değer" style="flex:1">
            <button type="button" onclick="this.closest('.ozellik-satir').remove()" style="padding:12px 14px;background:#fee2e2;color:#dc2626;border:none;border-radius:8px;cursor:pointer"><i class="fa fa-times"></i></button>
        </div>`;
    cont.appendChild(div);
});
</script>

<?php include 'includes/footer.php'; ?>
