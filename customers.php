<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$pageTitle = 'Müşteriler - Esa Butik';

// Arama
$arama = isset($_GET['arama']) ? trim($_GET['arama']) : '';

// Roller tablosundan müşteri rolü
$sqlRol = "SELECT RolID FROM Roller WHERE LOWER(RolAdi) IN (LOWER('Müşteri'), LOWER('Musteri'))";
$stmtRol = db_query($conn, $sqlRol);
$rol = sqlsrv_fetch_array($stmtRol, SQLSRV_FETCH_ASSOC);
sqlsrv_free_stmt($stmtRol);
$musteriRolID = $rol['RolID'] ?? null;

// Müşterileri Kullanicilar üzerinden çek
$sql = "SELECT k.KullaniciID AS MusteriID, k.AdSoyad AS MusteriAdi, k.KullaniciAdi
        FROM Kullanicilar k
        WHERE 1=1";
$params = [];

if ($musteriRolID) {
    $sql .= " AND k.RolID = ?";
    $params[] = $musteriRolID;
}

if (!empty($arama)) {
    $sql .= " AND (k.AdSoyad LIKE ? OR k.KullaniciAdi LIKE ?)";
    $aramaParam = "%" . $arama . "%";
    $params[] = $aramaParam;
    $params[] = $aramaParam;
}

$sql .= " ORDER BY k.AdSoyad";

$stmt = db_query($conn, $sql, $params);
$musteriler = db_fetch_all($stmt);
?>
<?php include __DIR__ . '/partials/header.php'; ?>

<div class="breadcrumb">
    <a href="dashboard.php">Anasayfa</a> / <span>MÜŞTERİLER</span>
</div>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <h1 class="page-title">Müşteriler</h1>
        <a href="customer_add.php" class="btn btn-primary">+ Yeni Müşteri</a>
    </div>
    
    <div class="filter-bar" style="margin-bottom: 20px;">
        <form method="GET" style="display: flex; gap: 10px; flex: 1;">
            <input type="text" name="arama" placeholder="Müşteri ara..." value="<?= htmlspecialchars($arama) ?>" 
                   style="flex: 1; padding: 12px; border: 1px solid #ddd; border-radius: 4px;">
            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Ara</button>
            <?php if (!empty($arama)): ?>
                <a href="customers.php" class="btn btn-outline">Temizle</a>
            <?php endif; ?>
        </form>
    </div>
    
    <?php if (empty($musteriler)): ?>
        <div class="alert alert-warning">Müşteri bulunamadı.</div>
    <?php else: ?>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Müşteri Adı</th>
                        <th>Kullanıcı Adı</th>
                        <th>İşlemler</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($musteriler as $m): ?>
                        <tr>
                            <td><?= $m['MusteriID'] ?></td>
                            <td><strong><?= htmlspecialchars($m['MusteriAdi']) ?></strong></td>
                            <td><?= htmlspecialchars($m['KullaniciAdi'] ?? '-') ?></td>
                            <td>
                                <a href="customer_edit.php?id=<?= $m['MusteriID'] ?>" class="btn-edit"><i class="fas fa-edit"></i> Düzenle</a>
                                <a href="customer_sales.php?id=<?= $m['MusteriID'] ?>" class="btn-edit" style="margin-left: 5px;"><i class="fas fa-chart-bar"></i> Satışlar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>

