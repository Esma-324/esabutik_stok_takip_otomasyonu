<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();
requireRole('Yönetici');

$pageTitle = 'Yeni Kampanya - Esa Butik';
$error = '';
$success = '';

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
        $sql = "INSERT INTO Kampanyalar (KampanyaAdi, BaslangicTarihi, BitisTarihi, IndirimOrani) 
                VALUES (?, ?, ?, ?)";
        db_query($conn, $sql, [$kampanyaAdi, $baslangic, $bitis, $indirimOrani]);
        
        // Son eklenen kampanya ID
        $sqlID = "SELECT SCOPE_IDENTITY() AS KampanyaID";
        $stmtID = db_query($conn, $sqlID);
        $row = sqlsrv_fetch_array($stmtID, SQLSRV_FETCH_ASSOC);
        $kampanyaID = $row['KampanyaID'];
        sqlsrv_free_stmt($stmtID);
        
        $success = 'Kampanya başarıyla oluşturuldu!';
        header("Location: campaign_products.php?id=" . $kampanyaID);
        exit;
    }
}
?>
<?php include __DIR__ . '/partials/header.php'; ?>

<div class="page-container centered">
    <div class="form-card">
        <h2 class="form-title">Yeni Kampanya Oluştur</h2>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Kampanya Adı *</label>
                <input type="text" name="kampanya_adi" placeholder="Örn: Yaz İndirimleri" 
                       value="<?= htmlspecialchars($_POST['kampanya_adi'] ?? '') ?>" required>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Başlangıç Tarihi *</label>
                    <input type="date" name="baslangic_tarihi" 
                           value="<?= htmlspecialchars($_POST['baslangic_tarihi'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Bitiş Tarihi *</label>
                    <input type="date" name="bitis_tarihi" 
                           value="<?= htmlspecialchars($_POST['bitis_tarihi'] ?? '') ?>" required>
                </div>
            </div>
            
            <div class="form-group">
                <label>İndirim Oranı (%) *</label>
                <input type="number" name="indirim_orani" min="1" max="100" step="0.01" 
                       placeholder="Örn: 25" value="<?= htmlspecialchars($_POST['indirim_orani'] ?? '') ?>" required>
            </div>
            
            <div class="form-actions">
                <a href="campaigns.php" class="btn btn-secondary">İptal</a>
                <button type="submit" class="btn btn-primary">Kampanya Oluştur</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>

