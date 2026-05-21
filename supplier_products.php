<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$pageTitle = 'Tedarikçi Ürünleri - Esa Butik';
$tedarikciID = (int)($_GET['id'] ?? 0);

if ($tedarikciID <= 0) {
    header("Location: suppliers.php");
    exit;
}

// Tedarikçi bilgisi
$sql = "SELECT * FROM Tedarikciler WHERE TedarikciID = ?";
$stmt = db_query($conn, $sql, [$tedarikciID]);
$tedarikci = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
sqlsrv_free_stmt($stmt);

if (!$tedarikci) {
    header("Location: suppliers.php");
    exit;
}

// Tedarikçinin ürünlerini çek
$sql = "SELECT u.UrunID, u.UrunAdi, u.Barkod, u.AlisFiyati, u.SatisFiyati, k.KategoriAdi,
               ISNULL(s.Miktar, 0) AS StokMiktari
        FROM Urunler u
        LEFT JOIN Kategoriler k ON k.KategoriID = u.KategoriID
        LEFT JOIN Stoklar s ON s.UrunID = u.UrunID
        WHERE u.TedarikciID = ? AND u.Aktif = 1
        ORDER BY u.UrunAdi";
$stmt = db_query($conn, $sql, [$tedarikciID]);
$urunler = db_fetch_all($stmt);
?>
<?php include __DIR__ . '/partials/header.php'; ?>

<div class="breadcrumb">
    <a href="dashboard.php">Anasayfa</a> / 
    <a href="suppliers.php">Tedarikçiler</a> / 
    <span><?= htmlspecialchars($tedarikci['TedarikciAdi']) ?> - Ürünler</span>
</div>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <div>
            <h1 class="page-title"><?= htmlspecialchars($tedarikci['TedarikciAdi']) ?> - Ürünler</h1>
            <p style="color: #666; margin-top: 5px;">
                <?= htmlspecialchars($tedarikci['Telefon'] ?? '') ?> | 
                <?= htmlspecialchars($tedarikci['Eposta'] ?? '') ?>
            </p>
        </div>
        <a href="suppliers.php" class="btn btn-outline">← Tedarikçi Listesi</a>
    </div>
    
    <?php if (empty($urunler)): ?>
        <div class="alert alert-warning">Bu tedarikçiye ait ürün bulunmuyor.</div>
    <?php else: ?>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Ürün Adı</th>
                        <th>Kategori</th>
                        <th>Barkod</th>
                        <th>Alış Fiyatı</th>
                        <th>Satış Fiyatı</th>
                        <th>Stok</th>
                        <th>İşlemler</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($urunler as $urun): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($urun['UrunAdi']) ?></strong></td>
                            <td><?= htmlspecialchars($urun['KategoriAdi'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($urun['Barkod'] ?? '-') ?></td>
                            <td>₺<?= number_format($urun['AlisFiyati'], 2, ',', '.') ?></td>
                            <td>₺<?= number_format($urun['SatisFiyati'], 2, ',', '.') ?></td>
                            <td><?= (int)$urun['StokMiktari'] ?></td>
                            <td>
                                <a href="product_detail.php?id=<?= $urun['UrunID'] ?>" class="btn-edit">📄 Detay</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>

