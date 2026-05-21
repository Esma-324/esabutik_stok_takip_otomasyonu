<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$pageTitle = 'Tedarikçi Düzenle - Esa Butik';
$error = '';
$success = '';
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tedarikciAdi = trim($_POST['tedarikci_adi'] ?? '');
    $telefon = trim($_POST['telefon'] ?? '');
    $eposta = trim($_POST['eposta'] ?? '');
    $il = trim($_POST['il'] ?? '');
    $ilce = trim($_POST['ilce'] ?? '');
    $adresDetay = trim($_POST['adres_detay'] ?? '');
    
    if (empty($tedarikciAdi)) {
        $error = 'Tedarikçi adı zorunludur.';
    } else {
        $sql = "UPDATE Tedarikciler SET TedarikciAdi = ?, Telefon = ?, Eposta = ?, Il = ?, Ilce = ?, AdresDetay = ? 
                WHERE TedarikciID = ?";
        db_query($conn, $sql, [$tedarikciAdi, $telefon ?: null, $eposta ?: null, $il ?: null, $ilce ?: null, $adresDetay ?: null, $tedarikciID]);
        $success = 'Tedarikçi başarıyla güncellendi!';
        
        // Güncel bilgileri tekrar çek
        $stmt = db_query($conn, "SELECT * FROM Tedarikciler WHERE TedarikciID = ?", [$tedarikciID]);
        $tedarikci = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        sqlsrv_free_stmt($stmt);
    }
}
?>
<?php include __DIR__ . '/partials/header.php'; ?>

<div class="page-container centered">
    <div class="form-card">
        <h2 class="form-title">Tedarikçi Düzenle</h2>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Tedarikçi Adı *</label>
                <input type="text" name="tedarikci_adi" placeholder="Tedarikçi firma adı" 
                       value="<?= htmlspecialchars($tedarikci['TedarikciAdi']) ?>" required>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Telefon</label>
                    <input type="text" name="telefon" placeholder="0212 555 1234" 
                           value="<?= htmlspecialchars($tedarikci['Telefon'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>E-posta</label>
                    <input type="email" name="eposta" placeholder="ornek@email.com" 
                           value="<?= htmlspecialchars($tedarikci['Eposta'] ?? '') ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>İl</label>
                    <input type="text" name="il" placeholder="İstanbul" 
                           value="<?= htmlspecialchars($tedarikci['Il'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>İlçe</label>
                    <input type="text" name="ilce" placeholder="Kadıköy" 
                           value="<?= htmlspecialchars($tedarikci['Ilce'] ?? '') ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label>Adres Detay</label>
                <textarea name="adres_detay" rows="3" placeholder="Mahalle, sokak, bina no..."><?= htmlspecialchars($tedarikci['AdresDetay'] ?? '') ?></textarea>
            </div>
            
            <div class="form-actions">
                <a href="suppliers.php" class="btn btn-secondary">İptal</a>
                <button type="submit" class="btn btn-primary">Güncelle</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>

