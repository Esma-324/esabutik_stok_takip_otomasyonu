<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$pageTitle = 'Yeni Müşteri - Esa Butik';
$error = '';
$success = '';

// Müşteri rolü ID'si
$sqlRol = "SELECT RolID FROM Roller WHERE LOWER(RolAdi) IN (LOWER('Müşteri'), LOWER('Musteri'))";
$stmtRol = db_query($conn, $sqlRol);
$rol = sqlsrv_fetch_array($stmtRol, SQLSRV_FETCH_ASSOC);
sqlsrv_free_stmt($stmtRol);
$musteriRolID = $rol['RolID'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $adSoyad = trim($_POST['ad_soyad'] ?? '');
    $kullaniciAdi = trim($_POST['kullanici_adi'] ?? '');
    $sifre = $_POST['sifre'] ?? '';
    $sifreTekrar = $_POST['sifre_tekrar'] ?? '';
    
    if (empty($adSoyad) || empty($kullaniciAdi) || empty($sifre)) {
        $error = 'Ad Soyad, Kullanıcı Adı ve Şifre zorunludur.';
    } elseif ($sifre !== $sifreTekrar) {
        $error = 'Şifreler eşleşmiyor.';
    } elseif (!$musteriRolID) {
        $error = 'Müşteri rolü bulunamadı. Lütfen yöneticiye bildiriniz.';
    } else {
        // Kullanıcı adı kontrolü
        $sqlCheck = "SELECT KullaniciID FROM Kullanicilar WHERE KullaniciAdi = ?";
        $stmtCheck = db_query($conn, $sqlCheck, [$kullaniciAdi]);
        $existing = sqlsrv_fetch_array($stmtCheck, SQLSRV_FETCH_ASSOC);
        sqlsrv_free_stmt($stmtCheck);

        if ($existing) {
            $error = 'Bu kullanıcı adı zaten kullanılıyor.';
        } else {
            $sqlInsert = "INSERT INTO Kullanicilar (KullaniciAdi, Sifre, AdSoyad, RolID, Aktif)
                          VALUES (?, ?, ?, ?, 1)";
            db_query($conn, $sqlInsert, [$kullaniciAdi, $sifre, $adSoyad, $musteriRolID]);
            $success = 'Müşteri başarıyla eklendi!';
            $_POST = [];
        }
    }
}
?>
<?php include __DIR__ . '/partials/header.php'; ?>

<div class="page-container centered">
    <div class="form-card">
        <h2 class="form-title">Yeni Müşteri Ekle</h2>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($success) ?>
                <br><a href="customers.php" style="color: #155724; font-weight: 600;">Müşteri Listesine Dön →</a>
            </div>
        <?php else: ?>
            <form method="POST">
                <div class="form-group">
                    <label>Ad Soyad *</label>
                    <input type="text" name="ad_soyad" placeholder="Ad ve soyad" 
                           value="<?= htmlspecialchars($_POST['ad_soyad'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label>Kullanıcı Adı *</label>
                    <input type="text" name="kullanici_adi" placeholder="kullanici123" 
                           value="<?= htmlspecialchars($_POST['kullanici_adi'] ?? '') ?>" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Şifre *</label>
                        <input type="password" name="sifre" placeholder="Şifre" required>
                    </div>
                    <div class="form-group">
                        <label>Şifre Tekrar *</label>
                        <input type="password" name="sifre_tekrar" placeholder="Şifre tekrar" required>
                    </div>
                </div>
                
                <div class="form-actions">
                    <a href="customers.php" class="btn btn-secondary">İptal</a>
                    <button type="submit" class="btn btn-primary">Müşteri Ekle</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>

