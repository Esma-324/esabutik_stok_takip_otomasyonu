<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$satisID = (int)($_GET['id'] ?? 0);

if ($satisID <= 0) {
    header("Location: sales_history.php");
    exit;
}

// Satış bilgisi
$sql = "SELECT s.*, 
               m.AdSoyad AS MusteriAdi,
               CAST(NULL AS NVARCHAR(100)) AS Telefon,
               CAST(NULL AS NVARCHAR(100)) AS Eposta,
               CAST(NULL AS NVARCHAR(255)) AS MusteriAdres,
               u.KullaniciAdi AS KasiyerAdi
        FROM Satislar s
        LEFT JOIN Kullanicilar m ON m.KullaniciID = s.MusteriID
        LEFT JOIN Kullanicilar u ON u.KullaniciID = s.KasiyerID
        WHERE s.SatisID = ?";
$stmt = db_query($conn, $sql, [$satisID]);
$satis = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
sqlsrv_free_stmt($stmt);

if (!$satis) {
    header("Location: sales_history.php");
    exit;
}

// Satış detayları
$sqlDetay = "SELECT sd.*, u.UrunAdi, u.Barkod
             FROM SatisDetaylari sd
             JOIN Urunler u ON u.UrunID = sd.UrunID
             WHERE sd.SatisID = ?";
$stmtDetay = db_query($conn, $sqlDetay, [$satisID]);
$detaylar = db_fetch_all($stmtDetay);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fiş #<?= $satisID ?> - Esa Butik</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; padding: 40px; background: #f5f5f5; }
        .invoice { max-width: 800px; margin: 0 auto; background: white; padding: 40px; box-shadow: 0 0 20px rgba(0,0,0,0.1); }
        .header { text-align: center; margin-bottom: 40px; border-bottom: 3px solid #1a1a1a; padding-bottom: 20px; }
        .header h1 { font-size: 2.5rem; font-weight: 700; color: #1a1a1a; margin-bottom: 10px; }
        .header p { color: #666; font-size: 0.9rem; }
        .info { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px; }
        .info-section h3 { font-size: 1rem; color: #666; margin-bottom: 10px; text-transform: uppercase; }
        .info-section p { margin: 5px 0; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f5f5f5; font-weight: 600; }
        .text-right { text-align: right; }
        .total-row { background: #1a1a1a; color: white; font-weight: 600; }
        .footer { text-align: center; margin-top: 40px; padding-top: 20px; border-top: 2px solid #eee; color: #666; font-size: 0.85rem; }
        @media print {
            body { background: white; padding: 0; }
            .invoice { box-shadow: none; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="invoice">
        <div class="header">
            <h1>Esa Butik</h1>
            <p>Satış Fişi</p>
        </div>
        
        <div class="info">
            <div class="info-section">
                <h3>Müşteri Bilgileri</h3>
                <p><strong><?= htmlspecialchars($satis['MusteriAdi'] ?? 'Misafir') ?></strong></p>
                <?php if ($satis['Telefon']): ?>
                    <p>Tel: <?= htmlspecialchars($satis['Telefon']) ?></p>
                <?php endif; ?>
                <?php if ($satis['Eposta']): ?>
                    <p>E-posta: <?= htmlspecialchars($satis['Eposta']) ?></p>
                <?php endif; ?>
            </div>
            
            <div class="info-section">
                <h3>Satış Bilgileri</h3>
                <p>Fiş No: <strong>#<?= $satisID ?></strong></p>
                <p>Tarih: <?= date('d.m.Y H:i', strtotime($satis['SatisTarihi']->format('Y-m-d H:i:s'))) ?></p>
                <p>Kasiyer: <?= htmlspecialchars($satis['KasiyerAdi'] ?? '-') ?></p>
            </div>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>Ürün</th>
                    <th>Barkod</th>
                    <th class="text-right">Miktar</th>
                    <th class="text-right">Birim Fiyat</th>
                    <th class="text-right">Ara Toplam</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($detaylar as $detay): ?>
                    <tr>
                        <td><?= htmlspecialchars($detay['UrunAdi']) ?></td>
                        <td><?= htmlspecialchars($detay['Barkod'] ?? '-') ?></td>
                        <td class="text-right"><?= $detay['Miktar'] ?></td>
                        <td class="text-right">₺<?= number_format($detay['BirimFiyat'], 2, ',', '.') ?></td>
                        <td class="text-right">₺<?= number_format($detay['AraToplam'], 2, ',', '.') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4" class="text-right"><strong>Ara Toplam:</strong></td>
                    <td class="text-right"><strong>₺<?= number_format($satis['ToplamTutar'], 2, ',', '.') ?></strong></td>
                </tr>
                <?php if ($satis['IndirimTutar'] > 0): ?>
                <tr>
                    <td colspan="4" class="text-right"><strong>İndirim:</strong></td>
                    <td class="text-right"><strong style="color: #dc3545;">-₺<?= number_format($satis['IndirimTutar'], 2, ',', '.') ?></strong></td>
                </tr>
                <?php endif; ?>
                <tr class="total-row">
                    <td colspan="4" class="text-right"><strong>TOPLAM:</strong></td>
                    <td class="text-right"><strong>₺<?= number_format($satis['NetTutar'], 2, ',', '.') ?></strong></td>
                </tr>
            </tfoot>
        </table>
        
        <div class="footer">
            <p>Teşekkür ederiz! | Esa Butik</p>
            <p>Bu fiş yasal belgedir.</p>
        </div>
    </div>
    
    <div class="no-print" style="text-align: center; margin-top: 20px;">
        <button onclick="window.print()" style="padding: 12px 30px; background: #1a1a1a; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 1rem;"><i class="fas fa-print"></i> Yazdır</button>
        <a href="sales_history.php" style="display: inline-block; margin-left: 10px; padding: 12px 30px; background: #666; color: white; text-decoration: none; border-radius: 4px;">← Geri</a>
    </div>
</body>
</html>

