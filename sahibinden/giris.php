<?php
require_once 'includes/config.php';
$sayfa_baslik = 'Giriş Yap';
if (girisYapildi()) { header('Location: index.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $sifre = $_POST['sifre'] ?? '';
    if ($email && $sifre) {
        $st = $pdo->prepare("SELECT * FROM kullanicilar WHERE email=? AND durum='aktif'");
        $st->execute([$email]);
        $kullanici = $st->fetch();
        if ($kullanici && password_verify($sifre, $kullanici['sifre'])) {
            $_SESSION['kullanici_id'] = $kullanici['id'];
            $_SESSION['ad_soyad'] = $kullanici['ad_soyad'];
            $_SESSION['rol'] = $kullanici['rol'];
            $pdo->prepare("UPDATE kullanicilar SET son_giris=NOW() WHERE id=?")->execute([$kullanici['id']]);
            $_SESSION['basari'] = 'Hoş geldiniz, '.temizle($kullanici['ad_soyad']).'!';
            header('Location: ' . ($_GET['yonlendir'] ?? 'index.php'));
            exit;
        } else {
            $hata = 'E-posta veya şifre hatalı.';
        }
    } else {
        $hata = 'Tüm alanları doldurun.';
    }
}

include 'includes/header.php';
?>
<div class="auth-wrap">
    <div class="auth-card">
        <h2><i class="fa fa-sign-in-alt" style="color:var(--primary)"></i> Giriş Yap</h2>
        <p>Hesabınıza giriş yapın</p>
        <?php if (isset($hata)): ?>
        <div class="flash flash-hata" style="border-radius:8px;margin-bottom:20px"><i class="fa fa-exclamation-circle"></i> <?= temizle($hata) ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="form-group">
                <label>E-posta</label>
                <input type="email" name="email" placeholder="ornek@email.com" value="<?= temizle($_POST['email'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Şifre</label>
                <input type="password" name="sifre" placeholder="Şifreniz" required>
            </div>
            <button type="submit" class="btn-kaydet" style="width:100%;text-align:center">Giriş Yap</button>
        </form>
        <div class="auth-footer">
            Hesabınız yok mu? <a href="kayit.php">Kayıt Ol</a>
        </div>
        <div class="auth-footer" style="margin-top:8px">
            <small style="color:var(--text-muted)">Demo: admin@ilansite.com / password</small>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
