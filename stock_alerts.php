<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();
requireRole('Yönetici'); // Sadece yönetici erişebilir

$pageTitle = 'Kritik Stok Uyarıları - Esa Butik';

$sql = "SELECT u.UrunID, u.Barkod, u.UrunAdi, u.KritikStok,
               k.KategoriAdi,
               ISNULL(s.Miktar, 0) AS StokMiktari
        FROM Urunler u
        LEFT JOIN Kategoriler k ON k.KategoriID = u.KategoriID
        LEFT JOIN Stoklar s ON s.UrunID = u.UrunID
        WHERE u.Aktif = 1 AND ISNULL(s.Miktar, 0) <= u.KritikStok
        ORDER BY s.Miktar ASC";
$stmt = db_query($conn, $sql);
$alerts = db_fetch_all($stmt);
?>
<?php include __DIR__ . '/partials/header.php'; ?>

<div class="breadcrumb">
    <a href="dashboard.php">Anasayfa</a> / <span>KRİTİK STOK UYARILARI</span>
</div>

<div class="container">
    <h1 class="page-title">Kritik Stok Uyarıları</h1>
    
    <?php if (empty($alerts)): ?>
        <div class="alert alert-success">
            Tebrikler! Kritik stok seviyesinin altında ürün bulunmuyor.
        </div>
    <?php else: ?>
        <div class="alert alert-warning">
            <strong><?= count($alerts) ?> ürün</strong> kritik stok seviyesinin altında!
        </div>
        
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Barkod</th>
                        <th>Ürün Adı</th>
                        <th>Kategori</th>
                        <th>Mevcut Stok</th>
                        <th>Kritik Seviye</th>
                        <th>Durum</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($alerts as $a): ?>
                        <tr>
                            <td><?= htmlspecialchars($a['Barkod'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($a['UrunAdi']) ?></td>
                            <td><?= htmlspecialchars($a['KategoriAdi'] ?? '-') ?></td>
                            <td><strong><?= (int)$a['StokMiktari'] ?></strong></td>
                            <td><?= (int)$a['KritikStok'] ?></td>
                            <td>
                                <?php if ($a['StokMiktari'] == 0): ?>
                                    <span class="badge badge-danger">TÜKENDİ</span>
                                <?php else: ?>
                                    <span class="badge badge-warning">KRİTİK</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

</body>
</html>
