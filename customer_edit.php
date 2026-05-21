<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$pageTitle = 'Müşteri Düzenle - Esa Butik';
$error = '';
$success = '';
$musteriID = (int)($_GET['id'] ?? 0);

if ($musteriID <= 0) {
    header("Location: customers.php");
    exit;
}

// Müşteri bilgilerini çek (Kullanicilar üzerinden)
$sql = "SELECT KullaniciID, AdSoyad, KullaniciAdi FROM Kullanicilar WHERE KullaniciID = ?";
$stmt = db_query($conn, $sql, [$musteriID]);
$musteri = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
sqlsrv_free_stmt($stmt);

if (!$musteri) {
    header("Location: customers.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $adSoyad = trim($_POST['ad_soyad'] ?? '');
    $kullaniciAdi = trim($_POST['kullanici_adi'] ?? '');
    $sifre = $_POST['sifre'] ?? '';
    $sifreTekrar = $_POST['sifre_tekrar'] ?? '';
    
    if (empty($adSoyad) || empty($kullaniciAdi)) {
        $error = 'Ad Soyad ve Kullanıcı Adı zorunludur.';
    } elseif (!empty($sifre) && $sifre !== $sifreTekrar) {
        $error = 'Şifreler eşleşmiyor.';
    } else {
        // Kullanıcı adı başka biri tarafından kullanılıyor mu?
        $sqlCheck = "SELECT KullaniciID FROM Kullanicilar WHERE KullaniciAdi = ? AND KullaniciID <> ?";
        $stmtCheck = db_query($conn, $sqlCheck, [$kullaniciAdi, $musteriID]);
        $existing = sqlsrv_fetch_array($stmtCheck, SQLSRV_FETCH_ASSOC);
        sqlsrv_free_stmt($stmtCheck);

        if ($existing) {
            $error = 'Bu kullanıcı adı başka bir kayıt tarafından kullanılıyor.';
        } else {
            if (!empty($sifre)) {
                $sqlUpdate = "UPDATE Kullanicilar SET AdSoyad = ?, KullaniciAdi = ?, Sifre = ? WHERE KullaniciID = ?";
                db_query($conn, $sqlUpdate, [$adSoyad, $kullaniciAdi, $sifre, $musteriID]);
            } else {
                $sqlUpdate = "UPDATE Kullanicilar SET AdSoyad = ?, KullaniciAdi = ? WHERE KullaniciID = ?";
                db_query($conn, $sqlUpdate, [$adSoyad, $kullaniciAdi, $musteriID]);
            }
            $success = 'Müşteri başarıyla güncellendi!';
            
            // Güncel bilgileri tekrar çek
            $stmt = db_query($conn, "SELECT KullaniciID, AdSoyad, KullaniciAdi FROM Kullanicilar WHERE KullaniciID = ?", [$musteriID]);
            $musteri = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
            sqlsrv_free_stmt($stmt);
        }
    }
}
?>
<?php include __DIR__ . '/partials/header.php'; ?>

<div class="page-container centered">
    <div class="form-card">
        <h2 class="form-title">Müşteri Düzenle</h2>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Ad Soyad *</label>
                <input type="text" name="ad_soyad" placeholder="Ad ve soyad" 
                       value="<?= htmlspecialchars($musteri['AdSoyad']) ?>" required>
            </div>

            <div class="form-group">
                <label>Kullanıcı Adı *</label>
                <input type="text" name="kullanici_adi" placeholder="kullanici123" 
                       value="<?= htmlspecialchars($musteri['KullaniciAdi']) ?>" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Şifre (değiştirmek istemezseniz boş bırakın)</label>
                    <input type="password" name="sifre" placeholder="Yeni şifre">
                </div>
                <div class="form-group">
                    <label>Şifre Tekrar</label>
                    <input type="password" name="sifre_tekrar" placeholder="Yeni şifre tekrar">
                </div>
            </div>
            
            <div class="form-actions">
                <a href="customers.php" class="btn btn-secondary">İptal</a>
                <button type="submit" class="btn btn-primary">Güncelle</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>

