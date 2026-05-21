<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$pageTitle = 'Tedarikçiler - Esa Butik';

// Arama
$arama = isset($_GET['arama']) ? trim($_GET['arama']) : '';

// Tedarikçileri çek
$sql = "SELECT TedarikciID, TedarikciAdi, Telefon, Eposta, Il, Ilce, AdresDetay FROM Tedarikciler WHERE 1=1";
$params = [];

if (!empty($arama)) {
    $sql .= " AND (TedarikciAdi LIKE ? OR Telefon LIKE ? OR Eposta LIKE ?)";
    $aramaParam = "%" . $arama . "%";
    $params = [$aramaParam, $aramaParam, $aramaParam];
}

$sql .= " ORDER BY TedarikciAdi";

$stmt = db_query($conn, $sql, $params);
$tedarikciler = db_fetch_all($stmt);
?>
<?php include __DIR__ . '/partials/header.php'; ?>

<div class="breadcrumb">
    <a href="dashboard.php">Anasayfa</a> / <span>TEDARİKÇİLER</span>
</div>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <h1 class="page-title">Tedarikçiler</h1>
        <a href="supplier_add.php" class="btn btn-primary">+ Yeni Tedarikçi</a>
    </div>
    
    <div class="filter-bar" style="margin-bottom: 20px;">
        <form method="GET" style="display: flex; gap: 10px; flex: 1;">
            <input type="text" name="arama" placeholder="Tedarikçi ara..." value="<?= htmlspecialchars($arama) ?>" 
                   style="flex: 1; padding: 12px; border: 1px solid #ddd; border-radius: 4px;">
            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Ara</button>
            <?php if (!empty($arama)): ?>
                <a href="suppliers.php" class="btn btn-outline">Temizle</a>
            <?php endif; ?>
        </form>
    </div>
    
    <?php if (empty($tedarikciler)): ?>
        <div class="alert alert-warning">Tedarikçi bulunamadı.</div>
    <?php else: ?>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tedarikçi Adı</th>
                        <th>Telefon</th>
                        <th>E-posta</th>
                        <th>Şehir</th>
                        <th>İşlemler</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tedarikciler as $t): ?>
                        <tr>
                            <td><?= $t['TedarikciID'] ?></td>
                            <td><strong><?= htmlspecialchars($t['TedarikciAdi']) ?></strong></td>
                            <td><?= htmlspecialchars($t['Telefon'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($t['Eposta'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($t['Il'] ?? '-') ?></td>
                            <td>
                                <a href="supplier_edit.php?id=<?= $t['TedarikciID'] ?>" class="btn-edit"><i class="fas fa-edit"></i> Düzenle</a>
                                <a href="supplier_products.php?id=<?= $t['TedarikciID'] ?>" class="btn-edit" style="margin-left: 5px;">📦 Ürünler</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>

