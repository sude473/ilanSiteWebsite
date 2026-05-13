<?php
require_once '../includes/config.php';
header('Content-Type: application/json');

if (!girisYapildi()) {
    echo json_encode(['durum' => 'giris_gerekli']);
    exit;
}

$ilan_id = intval($_GET['id'] ?? 0);
if (!$ilan_id) { echo json_encode(['durum' => 'hata']); exit; }

$mevcut = $pdo->prepare("SELECT id FROM favoriler WHERE kullanici_id=? AND ilan_id=?");
$mevcut->execute([$_SESSION['kullanici_id'], $ilan_id]);

if ($mevcut->fetch()) {
    $pdo->prepare("DELETE FROM favoriler WHERE kullanici_id=? AND ilan_id=?")->execute([$_SESSION['kullanici_id'], $ilan_id]);
    echo json_encode(['durum' => 'cikarildi']);
} else {
    $pdo->prepare("INSERT INTO favoriler (kullanici_id, ilan_id) VALUES (?,?)")->execute([$_SESSION['kullanici_id'], $ilan_id]);
    echo json_encode(['durum' => 'eklendi']);
}
