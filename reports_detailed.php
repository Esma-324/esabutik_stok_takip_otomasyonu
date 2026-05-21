<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$pageTitle = 'Detaylı Raporlar - Esa Butik';

// Filtreler
$baslangic = $_GET['baslangic'] ?? date('Y-m-01'); // Ayın ilk günü
$bitis = $_GET['bitis'] ?? date('Y-m-d'); // Bugün
$kategoriID = isset($_GET['kategori']) ? (int)$_GET['kategori'] : 0;

// Kategorileri çek
$sqlKategoriler = "SELECT KategoriID, KategoriAdi FROM Kategoriler ORDER BY KategoriAdi";
$stmtKategoriler = db_query($conn, $sqlKategoriler);
$kategoriler = db_fetch_all($stmtKategoriler);

// Kategori bazlı satış raporu
$sqlKategori = "SELECT k.KategoriAdi, 
                       COUNT(DISTINCT s.SatisID) AS SatisSayisi,
                       SUM(sd.Miktar) AS ToplamMiktar,
                       SUM(sd.AraToplam) AS ToplamTutar
                FROM SatisDetaylari sd
                JOIN Satislar s ON s.SatisID = sd.SatisID
                JOIN Urunler u ON u.UrunID = sd.UrunID
                LEFT JOIN Kategoriler k ON k.KategoriID = u.KategoriID
                WHERE CAST(s.SatisTarihi AS DATE) >= ? AND CAST(s.SatisTarihi AS DATE) <= ?";
$kategoriParams = [$baslangic, $bitis];

if ($kategoriID > 0) {
    $sqlKategori .= " AND u.KategoriID = ?";
    $kategoriParams[] = $kategoriID;
}

$sqlKategori .= " GROUP BY k.KategoriAdi ORDER BY ToplamTutar DESC";

$stmtKategori = db_query($conn, $sqlKategori, $kategoriParams);
$kategoriRaporu = db_fetch_all($stmtKategori);

// Günlük satış raporu
$sqlGunluk = "SELECT CAST(SatisTarihi AS DATE) AS Tarih,
                     COUNT(*) AS SatisSayisi,
                     SUM(NetTutar) AS ToplamTutar
              FROM Satislar
              WHERE CAST(SatisTarihi AS DATE) >= ? AND CAST(SatisTarihi AS DATE) <= ?
              GROUP BY CAST(SatisTarihi AS DATE)
              ORDER BY Tarih DESC";
$stmtGunluk = db_query($conn, $sqlGunluk, [$baslangic, $bitis]);
$gunlukRapor = db_fetch_all($stmtGunluk);

// Toplam istatistikler
$sqlToplam = "SELECT COUNT(*) AS ToplamSatis,
                     SUM(NetTutar) AS ToplamCiro,
                     SUM(IndirimTutar) AS ToplamIndirim,
                     AVG(NetTutar) AS OrtalamaSepet
              FROM Satislar
              WHERE CAST(SatisTarihi AS DATE) >= ? AND CAST(SatisTarihi AS DATE) <= ?";
$stmtToplam = db_query($conn, $sqlToplam, [$baslangic, $bitis]);
$toplam = sqlsrv_fetch_array($stmtToplam, SQLSRV_FETCH_ASSOC);
sqlsrv_free_stmt($stmtToplam);
?>
<?php include __DIR__ . '/partials/header.php'; ?>

<div class="breadcrumb">
    <a href="dashboard.php">Anasayfa</a> / <span>DETAYLI RAPORLAR</span>
</div>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <h1 class="page-title">Detaylı Raporlar</h1>
        <a href="export_excel.php?type=sales&baslangic=<?= htmlspecialchars($baslangic) ?>&bitis=<?= htmlspecialchars($bitis) ?>" class="btn btn-primary"><i class="fas fa-file-excel"></i> Excel Export</a>
    </div>
    
    <!-- Filtreler -->
    <div class="card" style="margin-bottom: 30px;">
        <form method="GET" style="display: grid; grid-template-columns: 1fr 1fr 1fr auto; gap: 15px; align-items: center;">
            <div class="form-group">
                <label>Başlangıç Tarihi</label>
                <input type="date" name="baslangic" value="<?= htmlspecialchars($baslangic) ?>">
            </div>
            <div class="form-group">
                <label>Bitiş Tarihi</label>
                <input type="date" name="bitis" value="<?= htmlspecialchars($bitis) ?>">
            </div>
            <div class="form-group">
                <label>Kategori</label>
                <select name="kategori">
                    <option value="">Tümü</option>
                    <?php foreach ($kategoriler as $k): ?>
                        <option value="<?= $k['KategoriID'] ?>" <?= $kategoriID == $k['KategoriID'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($k['KategoriAdi']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="display: flex; gap: 10px; align-items: center;">
                <button type="submit" class="btn btn-primary">FİLTRELE</button>
                <a href="reports_detailed.php" class="btn btn-outline">TEMİZLE</a>
            </div>
        </form>
    </div>
    
    <!-- Özet İstatistikler -->
    <div class="dashboard-grid" style="margin-bottom: 30px;">
        <div class="card" style="text-align: center; display: flex; flex-direction: column; justify-content: center; align-items: center;">
            <div style="font-size: 2rem; margin-bottom: 10px;"><i class="fas fa-chart-bar"></i></div>
            <div style="font-size: 0.85rem; color: #888; margin-bottom: 5px;">Toplam Satış</div>
            <div style="font-size: 1.5rem; font-weight: 600;"><?= (int)($toplam['ToplamSatis'] ?? 0) ?></div>
        </div>
        <div class="card" style="text-align: center; display: flex; flex-direction: column; justify-content: center; align-items: center;">
            <div style="font-size: 2rem; margin-bottom: 10px;"><i class="fas fa-money-bill-wave"></i></div>
            <div style="font-size: 0.85rem; color: #888; margin-bottom: 5px;">Toplam Ciro</div>
            <div style="font-size: 1.5rem; font-weight: 600;">₺<?= number_format($toplam['ToplamCiro'] ?? 0, 2, ',', '.') ?></div>
        </div>
        <div class="card" style="text-align: center; display: flex; flex-direction: column; justify-content: center; align-items: center;">
            <div style="font-size: 2rem; margin-bottom: 10px;"><i class="fas fa-gift"></i></div>
            <div style="font-size: 0.85rem; color: #888; margin-bottom: 5px;">Toplam İndirim</div>
            <div style="font-size: 1.5rem; font-weight: 600;">₺<?= number_format($toplam['ToplamIndirim'] ?? 0, 2, ',', '.') ?></div>
        </div>
        <div class="card" style="text-align: center; display: flex; flex-direction: column; justify-content: center; align-items: center;">
            <div style="font-size: 2rem; margin-bottom: 10px;"><i class="fas fa-shopping-cart"></i></div>
            <div style="font-size: 0.85rem; color: #888; margin-bottom: 5px;">Ortalama Sepet</div>
            <div style="font-size: 1.5rem; font-weight: 600;">₺<?= number_format($toplam['OrtalamaSepet'] ?? 0, 2, ',', '.') ?></div>
        </div>
    </div>
    
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px;">
        <!-- Kategori Bazlı Rapor -->
        <div class="card">
            <h3 style="margin-bottom: 20px; font-size: 1.1rem;">Kategori Bazlı Satış</h3>
            <?php if (empty($kategoriRaporu)): ?>
                <p style="color: #888; text-align: center; padding: 20px;">Veri bulunamadı.</p>
            <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Kategori</th>
                                <th>Satış</th>
                                <th>Miktar</th>
                                <th>Tutar</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($kategoriRaporu as $kr): ?>
                                <tr>
                                    <td><?= htmlspecialchars($kr['KategoriAdi'] ?? 'Kategorisiz') ?></td>
                                    <td><?= (int)$kr['SatisSayisi'] ?></td>
                                    <td><?= (int)$kr['ToplamMiktar'] ?></td>
                                    <td><strong>₺<?= number_format($kr['ToplamTutar'], 2, ',', '.') ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Günlük Satış Raporu -->
        <div class="card">
            <h3 style="margin-bottom: 20px; font-size: 1.1rem;">Günlük Satış</h3>
            <?php if (empty($gunlukRapor)): ?>
                <p style="color: #888; text-align: center; padding: 20px;">Veri bulunamadı.</p>
            <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Tarih</th>
                                <th>Satış</th>
                                <th>Tutar</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($gunlukRapor, 0, 10) as $gr): ?>
                                <tr>
                                    <td><?= date('d.m.Y', strtotime($gr['Tarih']->format('Y-m-d'))) ?></td>
                                    <td><?= (int)$gr['SatisSayisi'] ?></td>
                                    <td><strong>₺<?= number_format($gr['ToplamTutar'], 2, ',', '.') ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>

