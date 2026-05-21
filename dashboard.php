<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

// Sadece Yönetici, Kasiyer ve Depo erişebilir
$user = $_SESSION['user'];
$rolAdi = strtolower($user['RolAdi'] ?? '');

if (!in_array($rolAdi, ['yonetici', 'kasiyer', 'depo'])) {
    // Müşteri ise ana sayfaya yönlendir
    header("Location: index.php");
    exit;
}

$pageTitle = 'Yönetim Paneli - Esa Butik';

// İstatistikler
$sqlBugun = "SELECT COUNT(*) AS SatisSayisi, SUM(NetTutar) AS Ciro
             FROM Satislar
             WHERE CAST(SatisTarihi AS DATE) = CAST(GETDATE() AS DATE)";
$stmtBugun = db_query($conn, $sqlBugun);
$bugun = sqlsrv_fetch_array($stmtBugun, SQLSRV_FETCH_ASSOC);
sqlsrv_free_stmt($stmtBugun);

$sqlAy = "SELECT COUNT(*) AS SatisSayisi, SUM(NetTutar) AS Ciro
          FROM Satislar
          WHERE MONTH(SatisTarihi) = MONTH(GETDATE()) AND YEAR(SatisTarihi) = YEAR(GETDATE())";
$stmtAy = db_query($conn, $sqlAy);
$ay = sqlsrv_fetch_array($stmtAy, SQLSRV_FETCH_ASSOC);
sqlsrv_free_stmt($stmtAy);

$sqlKritik = "SELECT COUNT(*) AS Sayi
              FROM Urunler u
              LEFT JOIN Stoklar s ON s.UrunID = u.UrunID
              WHERE u.Aktif = 1 AND ISNULL(s.Miktar, 0) <= u.KritikStok";
$stmtKritik = db_query($conn, $sqlKritik);
$kritik = sqlsrv_fetch_array($stmtKritik, SQLSRV_FETCH_ASSOC);
sqlsrv_free_stmt($stmtKritik);

// Son satışlar
$sqlSonSatislar = "SELECT TOP 5 s.SatisID, s.SatisTarihi, s.NetTutar, m.AdSoyad AS MusteriAdi
                   FROM Satislar s
                   LEFT JOIN Kullanicilar m ON m.KullaniciID = s.MusteriID
                   ORDER BY s.SatisTarihi DESC";
$stmtSon = db_query($conn, $sqlSonSatislar);
$sonSatislar = db_fetch_all($stmtSon);
?>
<?php include __DIR__ . '/partials/header.php'; ?>

<div class="container">
    <h1 class="page-title">Hoş Geldiniz, <?= htmlspecialchars($user['AdSoyad'] ?? $user['KullaniciAdi']) ?></h1>
    
    <!-- İstatistikler -->
    <div class="dashboard-grid" style="margin-bottom: 30px;">
        <div class="card" style="text-align: center;">
            <div style="font-size: 2rem; margin-bottom: 10px;"><i class="fas fa-calendar-alt"></i></div>
            <div style="font-size: 0.85rem; color: #888; margin-bottom: 5px;">Bugünkü Satış</div>
            <div style="font-size: 1.5rem; font-weight: 600;"><?= (int)($bugun['SatisSayisi'] ?? 0) ?></div>
            <div style="font-size: 0.9rem; color: #666; margin-top: 5px;">₺<?= number_format($bugun['Ciro'] ?? 0, 2, ',', '.') ?></div>
        </div>
        <div class="card" style="text-align: center;">
            <div style="font-size: 2rem; margin-bottom: 10px;"><i class="fas fa-chart-bar"></i></div>
            <div style="font-size: 0.85rem; color: #888; margin-bottom: 5px;">Bu Ay Satış</div>
            <div style="font-size: 1.5rem; font-weight: 600;"><?= (int)($ay['SatisSayisi'] ?? 0) ?></div>
            <div style="font-size: 0.9rem; color: #666; margin-top: 5px;">₺<?= number_format($ay['Ciro'] ?? 0, 2, ',', '.') ?></div>
        </div>
        <div class="card" style="text-align: center;">
            <div style="font-size: 2rem; margin-bottom: 10px;"><i class="fas fa-exclamation-triangle"></i></div>
            <div style="font-size: 0.85rem; color: #888; margin-bottom: 5px;">Kritik Stok</div>
            <div style="font-size: 1.5rem; font-weight: 600; color: <?= ($kritik['Sayi'] ?? 0) > 0 ? '#dc3545' : '#28a745' ?>;">
                <?= (int)($kritik['Sayi'] ?? 0) ?>
            </div>
        </div>
        <div class="card" style="text-align: center;">
            <div style="font-size: 2rem; margin-bottom: 10px;"><i class="fas fa-tshirt"></i></div>
            <div style="font-size: 0.85rem; color: #888; margin-bottom: 5px;">Toplam Ürün</div>
            <?php
            $sqlUrun = "SELECT COUNT(*) AS Sayi FROM Urunler WHERE Aktif = 1";
            $stmtUrun = db_query($conn, $sqlUrun);
            $urun = sqlsrv_fetch_array($stmtUrun, SQLSRV_FETCH_ASSOC);
            sqlsrv_free_stmt($stmtUrun);
            ?>
            <div style="font-size: 1.5rem; font-weight: 600;"><?= (int)($urun['Sayi'] ?? 0) ?></div>
        </div>
    </div>
    
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px; margin-bottom: 30px;">
        <!-- Son Satışlar -->
        <div class="card">
            <h3 style="margin-bottom: 20px; font-size: 1.1rem;">Son Satışlar</h3>
            <?php if (empty($sonSatislar)): ?>
                <p style="color: #888; text-align: center; padding: 20px;">Henüz satış yok.</p>
            <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Satış No</th>
                                <th>Tarih</th>
                                <th>Müşteri</th>
                                <th>Tutar</th>
                                <th>İşlem</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sonSatislar as $satis): ?>
                                <tr>
                                    <td>#<?= $satis['SatisID'] ?></td>
                                    <td><?= date('d.m.Y H:i', strtotime($satis['SatisTarihi']->format('Y-m-d H:i:s'))) ?></td>
                                    <td><?= htmlspecialchars($satis['MusteriAdi'] ?? 'Misafir') ?></td>
                                    <td><strong>₺<?= number_format($satis['NetTutar'], 2, ',', '.') ?></strong></td>
                                    <td>
                                        <a href="sale_detail.php?id=<?= $satis['SatisID'] ?>" class="btn-edit"><i class="fas fa-file-alt"></i></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div style="text-align: center; margin-top: 15px;">
                    <a href="sales_history.php" class="btn btn-outline">Tüm Satışları Gör →</a>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Hızlı Erişim -->
        <div class="card">
            <h3 style="margin-bottom: 20px; font-size: 1.1rem;">Hızlı Erişim</h3>
            <div style="display: flex; flex-direction: column; gap: 10px;">
                <a href="sales_history.php" class="btn btn-outline" style="text-align: left; padding: 12px 15px;"><i class="fas fa-chart-bar"></i> Satış Geçmişi</a>
                <a href="stock_movements.php" class="btn btn-outline" style="text-align: left; padding: 12px 15px;"><i class="fas fa-boxes"></i> Stok Hareketleri</a>
                <a href="returns.php" class="btn btn-outline" style="text-align: left; padding: 12px 15px;"><i class="fas fa-undo"></i> İade İşlemleri</a>
                <a href="customers.php" class="btn btn-outline" style="text-align: left; padding: 12px 15px;"><i class="fas fa-users"></i> Müşteriler</a>
                <a href="suppliers.php" class="btn btn-outline" style="text-align: left; padding: 12px 15px;"><i class="fas fa-building"></i> Tedarikçiler</a>
                <a href="campaigns.php" class="btn btn-outline" style="text-align: left; padding: 12px 15px;"><i class="fas fa-gift"></i> Kampanyalar</a>
                <a href="reports_detailed.php" class="btn btn-outline" style="text-align: left; padding: 12px 15px;"><i class="fas fa-chart-line"></i> Detaylı Raporlar</a>
            </div>
        </div>
    </div>
    
    <!-- Menü Kartları -->
    <div class="dashboard-grid">
        <a href="products.php" class="dashboard-card">
            <div class="icon"><i class="fas fa-tshirt"></i></div>
            <h3>Ürünler</h3>
            <p>Ürünleri ve stokları yönetin</p>
        </a>
        <a href="cart.php" class="dashboard-card">
            <div class="icon"><i class="fas fa-shopping-cart"></i></div>
            <h3>Sepet / Satış</h3>
            <p>Sepetten satış yapın</p>
        </a>
        <a href="stock_alerts.php" class="dashboard-card">
            <div class="icon"><i class="fas fa-exclamation-triangle"></i></div>
            <h3>Kritik Stok</h3>
            <p>Kritik seviyedeki ürünler</p>
        </a>
        <a href="reports.php" class="dashboard-card">
            <div class="icon"><i class="fas fa-chart-bar"></i></div>
            <h3>Raporlar</h3>
            <p>Satış ve stok analizleri</p>
        </a>
        <?php if (hasRole('Yönetici')): ?>
        <a href="user_add.php" class="dashboard-card">
            <div class="icon">👤</div>
            <h3>Kullanıcı Ekle</h3>
            <p>Kasiyer, depo sorumlusu ekle</p>
        </a>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
