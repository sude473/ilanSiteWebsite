<?php
require_once 'includes/config.php';
$sayfa_baslik = 'Kayıt Ol';
if (girisYapildi()) { header('Location: index.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ad = trim($_POST['ad'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $tel = trim($_POST['telefon'] ?? '');
    $sifre = $_POST['sifre'] ?? '';
    $sifre2 = $_POST['sifre2'] ?? '';

    if (!$ad || !$email || !$sifre) {
        $hata = 'Ad, e-posta ve şifre zorunludur.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $hata = 'Geçerli bir e-posta girin.';
    } elseif (strlen($sifre) < 6) {
        $hata = 'Şifre en az 6 karakter olmalı.';
    } elseif ($sifre !== $sifre2) {
        $hata = 'Şifreler eşleşmiyor.';
    } else {
        $mevcut = $pdo->prepare("SELECT id FROM kullanicilar WHERE email=?");
        $mevcut->execute([$email]);
        if ($mevcut->fetch()) {
            $hata = 'Bu e-posta zaten kayıtlı.';
        } else {
            $hash = password_hash($sifre, PASSWORD_DEFAULT);
            $ins = $pdo->prepare("INSERT INTO kullanicilar (ad_soyad,email,telefon,sifre) VALUES (?,?,?,?)");
            $ins->execute([$ad, $email, $tel, $hash]);
            $yeni_id = $pdo->lastInsertId();
            $_SESSION['kullanici_id'] = $yeni_id;
            $_SESSION['ad_soyad'] = $ad;
            $_SESSION['rol'] = 'kullanici';
            $_SESSION['basari'] = 'Hoş geldiniz! Hesabınız başarıyla oluşturuldu.';
            header('Location: index.php'); exit;
        }
    }
}

include 'includes/header.php';
?>
<div class="auth-wrap">
    <div class="auth-card">
        <h2><i class="fa fa-user-plus" style="color:var(--primary)"></i> Kayıt Ol</h2>
        <p>Ücretsiz hesap oluşturun, ilan verin!</p>
        <?php if (isset($hata)): ?>
        <div class="flash flash-hata" style="border-radius:8px;margin-bottom:20px"><i class="fa fa-exclamation-circle"></i> <?= temizle($hata) ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="form-group">
                <label>Ad Soyad *</label>
                <input type="text" name="ad" placeholder="Adınız Soyadınız" value="<?= temizle($_POST['ad'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>E-posta *</label>
                <input type="email" name="email" placeholder="ornek@email.com" value="<?= temizle($_POST['email'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Telefon</label>
                <input type="tel" name="telefon" placeholder="0555 123 45 67" value="<?= temizle($_POST['telefon'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Şifre * (min 6 karakter)</label>
                <input type="password" name="sifre" placeholder="Şifreniz" required>
            </div>
            <div class="form-group">
                <label>Şifre Tekrar *</label>
                <input type="password" name="sifre2" placeholder="Şifrenizi tekrar girin" required>
            </div>
            <button type="submit" class="btn-kaydet" style="width:100%;text-align:center">Kayıt Ol</button>
        </form>
        <div class="auth-footer">
            Zaten hesabınız var mı? <a href="giris.php">Giriş Yap</a>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
