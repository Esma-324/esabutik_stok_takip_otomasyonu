<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();
requireRole('Yönetici');

$pageTitle = 'Kampanyalar - Esa Butik';

// Kampanyaları çek
$sql = "SELECT k.*, COUNT(ku.UrunID) AS UrunSayisi
        FROM Kampanyalar k
        LEFT JOIN KampanyaUrunleri ku ON ku.KampanyaID = k.KampanyaID
        GROUP BY k.KampanyaID, k.KampanyaAdi, k.BaslangicTarihi, k.BitisTarihi, k.IndirimOrani
        ORDER BY k.BaslangicTarihi DESC";
$stmt = db_query($conn, $sql);
$kampanyalar = db_fetch_all($stmt);
?>
<?php include __DIR__ . '/partials/header.php'; ?>

<div class="breadcrumb">
    <a href="dashboard.php">Anasayfa</a> / <span>KAMPANYALAR</span>
</div>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <h1 class="page-title">Kampanyalar</h1>
        <a href="campaign_add.php" class="btn btn-primary">+ Yeni Kampanya</a>
    </div>
    
    <?php if (empty($kampanyalar)): ?>
        <div class="alert alert-warning">Henüz kampanya oluşturulmamış.</div>
    <?php else: ?>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px;">
            <?php foreach ($kampanyalar as $kampanya): ?>
                <?php
                $baslangic = new DateTime($kampanya['BaslangicTarihi']->format('Y-m-d'));
                $bitis = new DateTime($kampanya['BitisTarihi']->format('Y-m-d'));
                $bugun = new DateTime();
                $aktif = ($bugun >= $baslangic && $bugun <= $bitis);
                ?>
                <div class="card" style="border: 2px solid <?= $aktif ? '#28a745' : '#ddd' ?>;">
                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px;">
                        <h3 style="font-size: 1.2rem; margin: 0;"><?= htmlspecialchars($kampanya['KampanyaAdi']) ?></h3>
                        <span class="badge <?= $aktif ? 'badge-success' : 'badge-warning' ?>">
                            <?= $aktif ? 'Aktif' : 'Pasif' ?>
                        </span>
                    </div>
                    
                    <div style="margin-bottom: 10px;">
                        <strong style="color: #dc3545; font-size: 1.5rem;">%<?= number_format($kampanya['IndirimOrani'], 0) ?></strong> İndirim
                    </div>
                    
                    <div style="font-size: 0.85rem; color: #666; margin-bottom: 10px;">
                        <div><i class="fas fa-calendar-alt"></i> Başlangıç: <?= $baslangic->format('d.m.Y') ?></div>
                        <div><i class="fas fa-calendar-alt"></i> Bitiş: <?= $bitis->format('d.m.Y') ?></div>
                        <div>📦 Ürün Sayısı: <?= (int)$kampanya['UrunSayisi'] ?></div>
                    </div>
                    
                    <div style="margin-top: 15px; display: flex; gap: 5px;">
                        <a href="campaign_edit.php?id=<?= $kampanya['KampanyaID'] ?>" class="btn-edit" style="flex: 1; text-align: center;"><i class="fas fa-edit"></i> Düzenle</a>
                        <a href="campaign_products.php?id=<?= $kampanya['KampanyaID'] ?>" class="btn-edit" style="flex: 1; text-align: center;">📦 Ürünler</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>

