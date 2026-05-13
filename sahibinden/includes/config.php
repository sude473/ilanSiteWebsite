<?php
// includes/config.php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'sahibinden-db');
define('SITE_URL', 'http://localhost/sahibinden');
define('SITE_ADI', 'İlanSite');
define('UPLOAD_DIR', __DIR__ . '/../uploads/ilanlar/');
define('MAX_FOTO', 10);

try {
    $pdo = new PDO(
        "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4",
        DB_USER, DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    die('<b>Veritabanı bağlantı hatası:</b> ' . $e->getMessage());
}

session_start();

function girisYapildi() {
    return isset($_SESSION['kullanici_id']);
}

function adminMi() {
    return isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin';
}

function girisGerekli() {
    if (!girisYapildi()) {
        header('Location: ' . SITE_URL . '/giris.php');
        exit;
    }
}

function adminGerekli() {
    if (!adminMi()) {
        header('Location: ' . SITE_URL . '/index.php');
        exit;
    }
}

function temizle($str) {
    return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
}

function paraCevir($sayi, $birim = 'TL') {
    return number_format($sayi, 0, ',', '.') . ' ' . $birim;
}

function zamanFarki($tarih) {
    $fark = time() - strtotime($tarih);
    if ($fark < 60) return $fark . ' saniye önce';
    if ($fark < 3600) return floor($fark/60) . ' dakika önce';
    if ($fark < 86400) return floor($fark/3600) . ' saat önce';
    if ($fark < 2592000) return floor($fark/86400) . ' gün önce';
    return date('d.m.Y', strtotime($tarih));
}

function kategoriGetir($pdo, $id = null) {
    if ($id) {
        $st = $pdo->prepare("SELECT * FROM kategoriler WHERE id = ?");
        $st->execute([$id]);
        return $st->fetch();
    }
    return $pdo->query("SELECT * FROM kategoriler ORDER BY sira, ad")->fetchAll();
}

function ilSehirler($pdo) {
    return $pdo->query("SELECT * FROM sehirler ORDER BY ad")->fetchAll();
}
