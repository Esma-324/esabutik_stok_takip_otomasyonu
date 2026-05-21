<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$pageTitle = 'Satış Detayı - Esa Butik';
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
<?php include __DIR__ . '/partials/header.php'; ?>

<div class="breadcrumb">
    <a href="dashboard.php">Anasayfa</a> / 
    <a href="sales_history.php">Satış Geçmişi</a> / 
    <span>Satış #<?= $satisID ?></span>
</div>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <h1 class="page-title">Satış Detayı #<?= $satisID ?></h1>
        <div>
            <a href="invoice.php?id=<?= $satisID ?>" target="_blank" class="btn btn-primary"><i class="fas fa-print"></i> Yazdır</a>
            <a href="sales_history.php" class="btn btn-outline" style="margin-left: 5px;">← Geri</a>
        </div>
    </div>
    
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px;">
        <div class="card">
            <h3 style="margin-bottom: 15px; font-size: 1.1rem;">Satış Bilgileri</h3>
            <table style="width: 100%;">
                <tr>
                    <td style="padding: 8px 0; color: #666; width: 40%;">Satış No:</td>
                    <td style="padding: 8px 0;"><strong>#<?= $satisID ?></strong></td>
                </tr>
                <tr>
                    <td style="padding: 8px 0; color: #666;">Tarih:</td>
                    <td style="padding: 8px 0;"><?= date('d.m.Y H:i', strtotime($satis['SatisTarihi']->format('Y-m-d H:i:s'))) ?></td>
                </tr>
                <tr>
                    <td style="padding: 8px 0; color: #666;">Kasiyer:</td>
                    <td style="padding: 8px 0;"><?= htmlspecialchars($satis['KasiyerAdi'] ?? '-') ?></td>
                </tr>
            </table>
        </div>
        
        <div class="card">
            <h3 style="margin-bottom: 15px; font-size: 1.1rem;">Müşteri Bilgileri</h3>
            <table style="width: 100%;">
                <tr>
                    <td style="padding: 8px 0; color: #666; width: 40%;">Müşteri:</td>
                    <td style="padding: 8px 0;"><strong><?= htmlspecialchars($satis['MusteriAdi'] ?? 'Misafir') ?></strong></td>
                </tr>
                <?php if ($satis['Telefon']): ?>
                <tr>
                    <td style="padding: 8px 0; color: #666;">Telefon:</td>
                    <td style="padding: 8px 0;"><?= htmlspecialchars($satis['Telefon']) ?></td>
                </tr>
                <?php endif; ?>
                <?php if ($satis['Eposta']): ?>
                <tr>
                    <td style="padding: 8px 0; color: #666;">E-posta:</td>
                    <td style="padding: 8px 0;"><?= htmlspecialchars($satis['Eposta']) ?></td>
                </tr>
                <?php endif; ?>
            </table>
        </div>
    </div>
    
    <div class="card">
        <h3 style="margin-bottom: 20px; font-size: 1.1rem;">Satılan Ürünler</h3>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Ürün</th>
                        <th>Barkod</th>
                        <th>Miktar</th>
                        <th>Birim Fiyat</th>
                        <th>Ara Toplam</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($detaylar as $detay): ?>
                        <tr>
                            <td><?= htmlspecialchars($detay['UrunAdi']) ?></td>
                            <td><?= htmlspecialchars($detay['Barkod'] ?? '-') ?></td>
                            <td><?= $detay['Miktar'] ?></td>
                            <td>₺<?= number_format($detay['BirimFiyat'], 2, ',', '.') ?></td>
                            <td><strong>₺<?= number_format($detay['AraToplam'], 2, ',', '.') ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="background: #f5f5f5;">
                        <td colspan="4" style="text-align: right; padding: 15px; font-weight: 600;">Ara Toplam:</td>
                        <td style="padding: 15px; font-weight: 600;">₺<?= number_format($satis['ToplamTutar'], 2, ',', '.') ?></td>
                    </tr>
                    <?php if ($satis['IndirimTutar'] > 0): ?>
                    <tr style="background: #f5f5f5;">
                        <td colspan="4" style="text-align: right; padding: 15px; font-weight: 600;">İndirim:</td>
                        <td style="padding: 15px; font-weight: 600; color: #dc3545;">-₺<?= number_format($satis['IndirimTutar'], 2, ',', '.') ?></td>
                    </tr>
                    <?php endif; ?>
                    <tr style="background: #1a1a1a; color: white;">
                        <td colspan="4" style="text-align: right; padding: 15px; font-weight: 600; font-size: 1.1rem;">TOPLAM:</td>
                        <td style="padding: 15px; font-weight: 600; font-size: 1.1rem;">₺<?= number_format($satis['NetTutar'], 2, ',', '.') ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>

