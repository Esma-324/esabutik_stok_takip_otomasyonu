<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$pageTitle = 'Yeni Tedarikçi - Esa Butik';
$error = '';
$success = '';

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
        $sql = "INSERT INTO Tedarikciler (TedarikciAdi, Telefon, Eposta, Il, Ilce, AdresDetay) 
                VALUES (?, ?, ?, ?, ?, ?)";
        db_query($conn, $sql, [$tedarikciAdi, $telefon ?: null, $eposta ?: null, $il ?: null, $ilce ?: null, $adresDetay ?: null]);
        $success = 'Tedarikçi başarıyla eklendi!';
        $_POST = [];
    }
}
?>
<?php include __DIR__ . '/partials/header.php'; ?>

<div class="page-container centered">
    <div class="form-card">
        <h2 class="form-title">Yeni Tedarikçi Ekle</h2>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($success) ?>
                <br><a href="suppliers.php" style="color: #155724; font-weight: 600;">Tedarikçi Listesine Dön →</a>
            </div>
        <?php else: ?>
            <form method="POST">
                <div class="form-group">
                    <label>Tedarikçi Adı *</label>
                    <input type="text" name="tedarikci_adi" placeholder="Tedarikçi firma adı" 
                           value="<?= htmlspecialchars($_POST['tedarikci_adi'] ?? '') ?>" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Telefon</label>
                        <input type="text" name="telefon" placeholder="0212 555 1234" 
                               value="<?= htmlspecialchars($_POST['telefon'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>E-posta</label>
                        <input type="email" name="eposta" placeholder="ornek@email.com" 
                               value="<?= htmlspecialchars($_POST['eposta'] ?? '') ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>İl</label>
                        <input type="text" name="il" placeholder="İstanbul" 
                               value="<?= htmlspecialchars($_POST['il'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>İlçe</label>
                        <input type="text" name="ilce" placeholder="Kadıköy" 
                               value="<?= htmlspecialchars($_POST['ilce'] ?? '') ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Adres Detay</label>
                    <textarea name="adres_detay" rows="3" placeholder="Mahalle, sokak, bina no..."><?= htmlspecialchars($_POST['adres_detay'] ?? '') ?></textarea>
                </div>
                
                <div class="form-actions">
                    <a href="suppliers.php" class="btn btn-secondary">İptal</a>
                    <button type="submit" class="btn btn-primary">Tedarikçi Ekle</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>

