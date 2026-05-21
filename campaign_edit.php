<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();
requireRole('Yönetici');

$pageTitle = 'Kampanya Düzenle - Esa Butik';
$error = '';
$success = '';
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kampanyaAdi = trim($_POST['kampanya_adi'] ?? '');
    $baslangic = $_POST['baslangic_tarihi'] ?? '';
    $bitis = $_POST['bitis_tarihi'] ?? '';
    $indirimOrani = (float)($_POST['indirim_orani'] ?? 0);
    
    if (empty($kampanyaAdi) || empty($baslangic) || empty($bitis)) {
        $error = 'Lütfen tüm alanları doldurun.';
    } elseif ($indirimOrani <= 0 || $indirimOrani > 100) {
        $error = 'İndirim oranı 0-100 arasında olmalıdır.';
    } elseif ($baslangic > $bitis) {
        $error = 'Bitiş tarihi başlangıç tarihinden sonra olmalıdır.';
    } else {
        $sql = "UPDATE Kampanyalar SET KampanyaAdi = ?, BaslangicTarihi = ?, BitisTarihi = ?, IndirimOrani = ? 
                WHERE KampanyaID = ?";
        db_query($conn, $sql, [$kampanyaAdi, $baslangic, $bitis, $indirimOrani, $kampanyaID]);
        $success = 'Kampanya başarıyla güncellendi!';
        
        // Güncel bilgileri tekrar çek
        $stmt = db_query($conn, "SELECT * FROM Kampanyalar WHERE KampanyaID = ?", [$kampanyaID]);
        $kampanya = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        sqlsrv_free_stmt($stmt);
    }
}
?>
<?php include __DIR__ . '/partials/header.php'; ?>

<div class="page-container centered">
    <div class="form-card">
        <h2 class="form-title">Kampanya Düzenle</h2>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Kampanya Adı *</label>
                <input type="text" name="kampanya_adi" placeholder="Örn: Yaz İndirimleri" 
                       value="<?= htmlspecialchars($kampanya['KampanyaAdi']) ?>" required>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Başlangıç Tarihi *</label>
                    <input type="date" name="baslangic_tarihi" 
                           value="<?= $kampanya['BaslangicTarihi']->format('Y-m-d') ?>" required>
                </div>
                <div class="form-group">
                    <label>Bitiş Tarihi *</label>
                    <input type="date" name="bitis_tarihi" 
                           value="<?= $kampanya['BitisTarihi']->format('Y-m-d') ?>" required>
                </div>
            </div>
            
            <div class="form-group">
                <label>İndirim Oranı (%) *</label>
                <input type="number" name="indirim_orani" min="1" max="100" step="0.01" 
                       value="<?= $kampanya['IndirimOrani'] ?>" required>
            </div>
            
            <div class="form-actions">
                <a href="campaigns.php" class="btn btn-secondary">İptal</a>
                <button type="submit" class="btn btn-primary">Güncelle</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>

