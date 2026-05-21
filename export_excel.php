<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$type = $_GET['type'] ?? 'sales';
$baslangic = $_GET['baslangic'] ?? '';
$bitis = $_GET['bitis'] ?? '';

// Excel header
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="' . $type . '_' . date('Y-m-d') . '.xls"');
header('Cache-Control: max-age=0');

echo '<html><head><meta charset="UTF-8"></head><body>';
echo '<table border="1">';

if ($type === 'sales') {
    // Satış raporu
    $sql = "SELECT s.SatisID, s.SatisTarihi, s.ToplamTutar, s.IndirimTutar, s.NetTutar,
                   m.AdSoyad AS MusteriAdi, u.KullaniciAdi AS KasiyerAdi
            FROM Satislar s
            LEFT JOIN Kullanicilar m ON m.KullaniciID = s.MusteriID
            LEFT JOIN Kullanicilar u ON u.KullaniciID = s.KasiyerID
            WHERE 1=1";
    $params = [];
    
    if (!empty($baslangic)) {
        $sql .= " AND CAST(s.SatisTarihi AS DATE) >= ?";
        $params[] = $baslangic;
    }
    if (!empty($bitis)) {
        $sql .= " AND CAST(s.SatisTarihi AS DATE) <= ?";
        $params[] = $bitis;
    }
    
    $sql .= " ORDER BY s.SatisTarihi DESC";
    $stmt = db_query($conn, $sql, $params);
    $data = db_fetch_all($stmt);
    
    echo '<tr><th colspan="7" style="background: #1a1a1a; color: white; padding: 15px; font-size: 16px;">SATIŞ RAPORU</th></tr>';
    echo '<tr><th>Satış No</th><th>Tarih</th><th>Müşteri</th><th>Kasiyer</th><th>Toplam</th><th>İndirim</th><th>Net Tutar</th></tr>';
    
    foreach ($data as $row) {
        echo '<tr>';
        echo '<td>#' . $row['SatisID'] . '</td>';
        echo '<td>' . date('d.m.Y H:i', strtotime($row['SatisTarihi']->format('Y-m-d H:i:s'))) . '</td>';
        echo '<td>' . htmlspecialchars($row['MusteriAdi'] ?? 'Misafir') . '</td>';
        echo '<td>' . htmlspecialchars($row['KasiyerAdi'] ?? '-') . '</td>';
        echo '<td>₺' . number_format($row['ToplamTutar'], 2, ',', '.') . '</td>';
        echo '<td>₺' . number_format($row['IndirimTutar'] ?? 0, 2, ',', '.') . '</td>';
        echo '<td>₺' . number_format($row['NetTutar'], 2, ',', '.') . '</td>';
        echo '</tr>';
    }
    
} elseif ($type === 'stock_movements') {
    // Stok hareket raporu
    $sql = "SELECT sh.HareketTarihi, u.UrunAdi, u.Barkod, ht.HareketTuruAdi, sh.Miktar, k.KullaniciAdi, sh.Aciklama
            FROM StokHareketleri sh
            JOIN Urunler u ON u.UrunID = sh.UrunID
            JOIN HareketTurleri ht ON ht.HareketTuruID = sh.HareketTuruID
            LEFT JOIN Kullanicilar k ON k.KullaniciID = sh.KullaniciID
            WHERE 1=1";
    $params = [];
    
    if (!empty($baslangic)) {
        $sql .= " AND CAST(sh.HareketTarihi AS DATE) >= ?";
        $params[] = $baslangic;
    }
    if (!empty($bitis)) {
        $sql .= " AND CAST(sh.HareketTarihi AS DATE) <= ?";
        $params[] = $bitis;
    }
    
    $sql .= " ORDER BY sh.HareketTarihi DESC";
    $stmt = db_query($conn, $sql, $params);
    $data = db_fetch_all($stmt);
    
    echo '<tr><th colspan="7" style="background: #1a1a1a; color: white; padding: 15px; font-size: 16px;">STOK HAREKET RAPORU</th></tr>';
    echo '<tr><th>Tarih</th><th>Ürün</th><th>Barkod</th><th>Hareket Türü</th><th>Miktar</th><th>Kullanıcı</th><th>Açıklama</th></tr>';
    
    foreach ($data as $row) {
        echo '<tr>';
        echo '<td>' . date('d.m.Y H:i', strtotime($row['HareketTarihi']->format('Y-m-d H:i:s'))) . '</td>';
        echo '<td>' . htmlspecialchars($row['UrunAdi']) . '</td>';
        echo '<td>' . htmlspecialchars($row['Barkod'] ?? '-') . '</td>';
        echo '<td>' . htmlspecialchars($row['HareketTuruAdi']) . '</td>';
        echo '<td>' . $row['Miktar'] . '</td>';
        echo '<td>' . htmlspecialchars($row['KullaniciAdi'] ?? '-') . '</td>';
        echo '<td>' . htmlspecialchars($row['Aciklama'] ?? '-') . '</td>';
        echo '</tr>';
    }
}

echo '</table></body></html>';
exit;
?>

