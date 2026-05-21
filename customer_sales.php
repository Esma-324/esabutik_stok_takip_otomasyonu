<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$pageTitle = 'Müşteri Satışları - Esa Butik';
$musteriID = (int)($_GET['id'] ?? 0);

if ($musteriID <= 0) {
    header("Location: customers.php");
    exit;
}

// Müşteri bilgisi (Kullanicilar)
$sqlMusteri = "SELECT KullaniciID, AdSoyad, KullaniciAdi FROM Kullanicilar WHERE KullaniciID = ?";
$stmtMusteri = db_query($conn, $sqlMusteri, [$musteriID]);
$musteri = sqlsrv_fetch_array($stmtMusteri, SQLSRV_FETCH_ASSOC);
sqlsrv_free_stmt($stmtMusteri);

if (!$musteri) {
    header("Location: customers.php");
    exit;
}

// Müşterinin satışlarını çek
$sql = "SELECT s.SatisID, s.SatisTarihi, s.ToplamTutar, s.IndirimTutar, s.NetTutar,
               u.KullaniciAdi AS KasiyerAdi
        FROM Satislar s
        LEFT JOIN Kullanicilar u ON u.KullaniciID = s.KasiyerID
        WHERE s.MusteriID = ?
        ORDER BY s.SatisTarihi DESC";
$stmt = db_query($conn, $sql, [$musteriID]);
$satislar = db_fetch_all($stmt);

// Toplam istatistikler
$sqlToplam = "SELECT COUNT(*) AS ToplamSatis, SUM(NetTutar) AS ToplamTutar
              FROM Satislar WHERE MusteriID = ?";
$stmtToplam = db_query($conn, $sqlToplam, [$musteriID]);
$toplam = sqlsrv_fetch_array($stmtToplam, SQLSRV_FETCH_ASSOC);
sqlsrv_free_stmt($stmtToplam);
?>
<?php include __DIR__ . '/partials/header.php'; ?>

<div class="breadcrumb">
    <a href="dashboard.php">Anasayfa</a> / 
    <a href="customers.php">Müşteriler</a> / 
    <span><?= htmlspecialchars($musteri['AdSoyad']) ?> - Satışlar</span>
</div>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <div>
            <h1 class="page-title"><?= htmlspecialchars($musteri['AdSoyad']) ?> - Satış Geçmişi</h1>
            <p style="color: #666; margin-top: 5px;">
                Kullanıcı: <?= htmlspecialchars($musteri['KullaniciAdi'] ?? '-') ?>
            </p>
        </div>
        <a href="customers.php" class="btn btn-outline">← Müşteri Listesi</a>
    </div>
    
    <div class="dashboard-grid" style="margin-bottom: 30px;">
        <div class="card" style="text-align: center;">
            <div style="font-size: 2rem; margin-bottom: 10px;"><i class="fas fa-chart-bar"></i></div>
            <div style="font-size: 0.85rem; color: #888; margin-bottom: 5px;">Toplam Satış</div>
            <div style="font-size: 1.5rem; font-weight: 600;"><?= (int)($toplam['ToplamSatis'] ?? 0) ?></div>
        </div>
        <div class="card" style="text-align: center;">
            <div style="font-size: 2rem; margin-bottom: 10px;"><i class="fas fa-money-bill-wave"></i></div>
            <div style="font-size: 0.85rem; color: #888; margin-bottom: 5px;">Toplam Tutar</div>
            <div style="font-size: 1.5rem; font-weight: 600;">₺<?= number_format($toplam['ToplamTutar'] ?? 0, 2, ',', '.') ?></div>
        </div>
    </div>
    
    <?php if (empty($satislar)): ?>
        <div class="alert alert-warning">Bu müşteriye ait satış kaydı bulunmuyor.</div>
    <?php else: ?>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Satış No</th>
                        <th>Tarih</th>
                        <th>Kasiyer</th>
                        <th>Toplam</th>
                        <th>İndirim</th>
                        <th>Net Tutar</th>
                        <th>İşlemler</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($satislar as $satis): ?>
                        <tr>
                            <td>#<?= $satis['SatisID'] ?></td>
                            <td><?= date('d.m.Y H:i', strtotime($satis['SatisTarihi']->format('Y-m-d H:i:s'))) ?></td>
                            <td><?= htmlspecialchars($satis['KasiyerAdi'] ?? '-') ?></td>
                            <td>₺<?= number_format($satis['ToplamTutar'], 2, ',', '.') ?></td>
                            <td>₺<?= number_format($satis['IndirimTutar'] ?? 0, 2, ',', '.') ?></td>
                            <td><strong>₺<?= number_format($satis['NetTutar'], 2, ',', '.') ?></strong></td>
                            <td>
                                <a href="sale_detail.php?id=<?= $satis['SatisID'] ?>" class="btn-edit">📄 Detay</a>
                                <a href="invoice.php?id=<?= $satis['SatisID'] ?>" target="_blank" class="btn-edit" style="margin-left: 5px;"><i class="fas fa-print"></i> Yazdır</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>

