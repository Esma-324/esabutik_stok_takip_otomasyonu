<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$pageTitle = 'Stok Hareket Geçmişi - Esa Butik';

// Filtreler
$baslangic = $_GET['baslangic'] ?? '';
$bitis = $_GET['bitis'] ?? '';
$urunID = isset($_GET['urun']) ? (int)$_GET['urun'] : 0;
$hareketTuru = isset($_GET['tur']) ? (int)$_GET['tur'] : 0;

// Stok hareketlerini çek
$sql = "SELECT sh.HareketID, sh.HareketTarihi, sh.Miktar, sh.Aciklama,
               u.UrunAdi, u.Barkod, ht.HareketTuruAdi, k.KullaniciAdi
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

if ($urunID > 0) {
    $sql .= " AND sh.UrunID = ?";
    $params[] = $urunID;
}

if ($hareketTuru > 0) {
    $sql .= " AND sh.HareketTuruID = ?";
    $params[] = $hareketTuru;
}

$sql .= " ORDER BY sh.HareketTarihi DESC";

$stmt = db_query($conn, $sql, $params);
$hareketler = db_fetch_all($stmt);

// Ürünleri çek (filtre için)
$sqlUrunler = "SELECT UrunID, UrunAdi FROM Urunler WHERE Aktif = 1 ORDER BY UrunAdi";
$stmtUrunler = db_query($conn, $sqlUrunler);
$urunler = db_fetch_all($stmtUrunler);

// Hareket türleri
$sqlTurler = "SELECT HareketTuruID, HareketTuruAdi FROM HareketTurleri ORDER BY HareketTuruID";
$stmtTurler = db_query($conn, $sqlTurler);
$turler = db_fetch_all($stmtTurler);
?>
<?php include __DIR__ . '/partials/header.php'; ?>

<div class="breadcrumb">
    <a href="dashboard.php">Anasayfa</a> / <span>STOK HAREKET GEÇMİŞİ</span>
</div>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <h1 class="page-title">Stok Hareket Geçmişi</h1>
        <a href="export_excel.php?type=stock_movements&baslangic=<?= htmlspecialchars($baslangic) ?>&bitis=<?= htmlspecialchars($bitis) ?>" class="btn btn-primary">📥 Excel Export</a>
    </div>
    
    <!-- Filtreler -->
    <div class="card" style="margin-bottom: 30px;">
        <form method="GET" style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr auto; gap: 15px; align-items: end;">
            <div class="form-group">
                <label>Başlangıç Tarihi</label>
                <input type="date" name="baslangic" value="<?= htmlspecialchars($baslangic) ?>">
            </div>
            <div class="form-group">
                <label>Bitiş Tarihi</label>
                <input type="date" name="bitis" value="<?= htmlspecialchars($bitis) ?>">
            </div>
            <div class="form-group">
                <label>Ürün</label>
                <select name="urun">
                    <option value="">Tümü</option>
                    <?php foreach ($urunler as $u): ?>
                        <option value="<?= $u['UrunID'] ?>" <?= $urunID == $u['UrunID'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($u['UrunAdi']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Hareket Türü</label>
                <select name="tur">
                    <option value="">Tümü</option>
                    <?php foreach ($turler as $t): ?>
                        <option value="<?= $t['HareketTuruID'] ?>" <?= $hareketTuru == $t['HareketTuruID'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($t['HareketTuruAdi']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <button type="submit" class="btn btn-primary">Filtrele</button>
                <a href="stock_movements.php" class="btn btn-outline" style="margin-left: 5px;">Temizle</a>
            </div>
        </form>
    </div>
    
    <?php if (empty($hareketler)): ?>
        <div class="alert alert-warning">Seçilen kriterlere uygun hareket bulunamadı.</div>
    <?php else: ?>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Tarih</th>
                        <th>Ürün</th>
                        <th>Barkod</th>
                        <th>Hareket Türü</th>
                        <th>Miktar</th>
                        <th>Kullanıcı</th>
                        <th>Açıklama</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($hareketler as $h): ?>
                        <tr>
                            <td><?= date('d.m.Y H:i', strtotime($h['HareketTarihi']->format('Y-m-d H:i:s'))) ?></td>
                            <td><?= htmlspecialchars($h['UrunAdi']) ?></td>
                            <td><?= htmlspecialchars($h['Barkod'] ?? '-') ?></td>
                            <td>
                                <span class="badge <?= $h['HareketTuruID'] == 1 ? 'badge-danger' : ($h['HareketTuruID'] == 2 ? 'badge-success' : 'badge-warning') ?>">
                                    <?= htmlspecialchars($h['HareketTuruAdi']) ?>
                                </span>
                            </td>
                            <td style="font-weight: 600; color: <?= $h['Miktar'] < 0 ? '#dc3545' : '#28a745' ?>;">
                                <?= $h['Miktar'] > 0 ? '+' : '' ?><?= $h['Miktar'] ?>
                            </td>
                            <td><?= htmlspecialchars($h['KullaniciAdi'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($h['Aciklama'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>

