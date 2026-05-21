<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

header('Content-Type: application/json');

$satisID = (int)($_GET['satis_id'] ?? 0);

if ($satisID <= 0) {
    echo json_encode([]);
    exit;
}

$sql = "SELECT sd.UrunID, sd.Miktar, u.UrunAdi
        FROM SatisDetaylari sd
        JOIN Urunler u ON u.UrunID = sd.UrunID
        WHERE sd.SatisID = ?";
$stmt = db_query($conn, $sql, [$satisID]);
$urunler = db_fetch_all($stmt);

echo json_encode($urunler);
?>

