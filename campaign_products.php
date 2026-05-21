<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();
requireRole('Yönetici');

$pageTitle = 'Kampanya Ürünleri - Esa Butik';
$kampanyaID = (int)($_GET['id'] ?? 0);

if ($kampanyaID <= 0) {
    header("Location: campaigns.php");
    exit;
}

// Kampanya bilgisi
$sql = "SELECT * FROM Kampanyalar WHERE KampanyaID = ?";
$stmt = db_query($conn, $sql, [$kampanyaID]);
$kampanya = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
sqlsrv_free_stmt($stmt);

if (!$kampanya) {
    header("Location: campaigns.php");
    exit;
}

// Ürün ekleme/çıkarma
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_product'])) {
        $urunID = (int)$_POST['urun_id'];
        if ($urunID > 0) {
            // Zaten ekli mi kontrol et
            $sqlCheck = "SELECT * FROM KampanyaUrunleri WHERE KampanyaID = ? AND UrunID = ?";
            $stmtCheck = db_query($conn, $sqlCheck, [$kampanyaID, $urunID]);
            $existing = sqlsrv_fetch_array($stmtCheck, SQLSRV_FETCH_ASSOC);
            sqlsrv_free_stmt($stmtCheck);
            
            if (!$existing) {
                $sql = "INSERT INTO KampanyaUrunleri (KampanyaID, UrunID) VALUES (?, ?)";
                db_query($conn, $sql, [$kampanyaID, $urunID]);
            }
        }
    } elseif (isset($_POST['remove_product'])) {
        $urunID = (int)$_POST['urun_id'];
        $sql = "DELETE FROM KampanyaUrunleri WHERE KampanyaID = ? AND UrunID = ?";
        db_query($conn, $sql, [$kampanyaID, $urunID]);
    }
}

// Kampanyadaki ürünler
$sqlUrunler = "SELECT u.UrunID, u.UrunAdi, u.SatisFiyati, k.KategoriAdi
               FROM KampanyaUrunleri ku
               JOIN Urunler u ON u.UrunID = ku.UrunID
               LEFT JOIN Kategoriler k ON k.KategoriID = u.KategoriID
               WHERE ku.KampanyaID = ?
               ORDER BY u.UrunAdi";
$stmtUrunler = db_query($conn, $sqlUrunler, [$kampanyaID]);
$kampanyaUrunleri = db_fetch_all($stmtUrunler);

// Tüm ürünler (ekleme için)
$sqlAll = "SELECT u.UrunID, u.UrunAdi, u.SatisFiyati, k.KategoriAdi
           FROM Urunler u
           LEFT JOIN Kategoriler k ON k.KategoriID = u.KategoriID
           WHERE u.Aktif = 1
           AND u.UrunID NOT IN (SELECT UrunID FROM KampanyaUrunleri WHERE KampanyaID = ?)
           ORDER BY u.UrunAdi";
$stmtAll = db_query($conn, $sqlAll, [$kampanyaID]);
$tumUrunler = db_fetch_all($stmtAll);
?>
<?php include __DIR__ . '/partials/header.php'; ?>

<div class="breadcrumb">
    <a href="dashboard.php">Anasayfa</a> / 
    <a href="campaigns.php">Kampanyalar</a> / 
    <span><?= htmlspecialchars($kampanya['KampanyaAdi']) ?></span>
</div>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <div>
            <h1 class="page-title"><?= htmlspecialchars($kampanya['KampanyaAdi']) ?> - Ürünler</h1>
            <p style="color: #666; margin-top: 5px;">
                %<?= number_format($kampanya['IndirimOrani'], 0) ?> İndirim | 
                <?= $kampanya['BaslangicTarihi']->format('d.m.Y') ?> - <?= $kampanya['BitisTarihi']->format('d.m.Y') ?>
            </p>
        </div>
        <a href="campaigns.php" class="btn btn-outline">← Kampanyalar</a>
    </div>
    
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
        <!-- Kampanyadaki Ürünler -->
        <div class="card">
            <h3 style="margin-bottom: 20px; font-size: 1.1rem;">Kampanyadaki Ürünler (<?= count($kampanyaUrunleri) ?>)</h3>
            <?php if (empty($kampanyaUrunleri)): ?>
                <p style="color: #888; text-align: center; padding: 20px;">Henüz ürün eklenmemiş.</p>
            <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Ürün</th>
                                <th>Fiyat</th>
                                <th>İndirimli</th>
                                <th>İşlem</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($kampanyaUrunleri as $urun): ?>
                                <?php $indirimliFiyat = $urun['SatisFiyati'] * (1 - $kampanya['IndirimOrani'] / 100); ?>
                                <tr>
                                    <td><?= htmlspecialchars($urun['UrunAdi']) ?></td>
                                    <td>₺<?= number_format($urun['SatisFiyati'], 2, ',', '.') ?></td>
                                    <td><strong style="color: #dc3545;">₺<?= number_format($indirimliFiyat, 2, ',', '.') ?></strong></td>
                                    <td>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="urun_id" value="<?= $urun['UrunID'] ?>">
                                            <button type="submit" name="remove_product" class="btn-delete" onclick="return confirm('Bu ürünü kampanyadan çıkarmak istediğinize emin misiniz?')">✕</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Ürün Ekle -->
        <div class="card">
            <h3 style="margin-bottom: 20px; font-size: 1.1rem;">Ürün Ekle</h3>
            <?php if (empty($tumUrunler)): ?>
                <p style="color: #888; text-align: center; padding: 20px;">Eklenecek ürün kalmadı.</p>
            <?php else: ?>
                <div style="max-height: 500px; overflow-y: auto;">
                    <table style="width: 100%; font-size: 0.9rem;">
                        <thead>
                            <tr style="background: #f5f5f5;">
                                <th style="padding: 8px; text-align: left;">Ürün</th>
                                <th style="padding: 8px; text-align: center;">Fiyat</th>
                                <th style="padding: 8px; text-align: center;">İşlem</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tumUrunler as $urun): ?>
                                <?php $indirimliFiyat = $urun['SatisFiyati'] * (1 - $kampanya['IndirimOrani'] / 100); ?>
                                <tr style="border-bottom: 1px solid #eee;">
                                    <td style="padding: 8px;">
                                        <div><strong><?= htmlspecialchars($urun['UrunAdi']) ?></strong></div>
                                        <div style="font-size: 0.8rem; color: #666;"><?= htmlspecialchars($urun['KategoriAdi'] ?? '') ?></div>
                                    </td>
                                    <td style="padding: 8px; text-align: center;">
                                        <div>₺<?= number_format($urun['SatisFiyati'], 2, ',', '.') ?></div>
                                        <div style="color: #dc3545; font-weight: 600;">₺<?= number_format($indirimliFiyat, 2, ',', '.') ?></div>
                                    </td>
                                    <td style="padding: 8px; text-align: center;">
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="urun_id" value="<?= $urun['UrunID'] ?>">
                                            <button type="submit" name="add_product" class="btn-edit">+</button>
                                        </form>
                                    </td>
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

