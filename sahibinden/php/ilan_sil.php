<?php
// php/ilan_sil.php
require_once '../includes/config.php';
girisGerekli();

$id = intval($_GET['id'] ?? 0);
$ilan = $pdo->prepare("SELECT * FROM ilanlar WHERE id=?");
$ilan->execute([$id]);
$ilan = $ilan->fetch();

if (!$ilan) { header('Location: ../index.php'); exit; }

// Sadece sahibi veya admin silebilir
if ($ilan['kullanici_id'] !== $_SESSION['kullanici_id'] && !adminMi()) {
    header('Location: ../index.php'); exit;
}

$pdo->prepare("UPDATE ilanlar SET durum='silindi' WHERE id=?")->execute([$id]);
$_SESSION['basari'] = 'İlan silindi.';

if (adminMi()) {
    header('Location: ../admin/ilanlar.php');
} else {
    header('Location: ../profil.php');
}
exit;
