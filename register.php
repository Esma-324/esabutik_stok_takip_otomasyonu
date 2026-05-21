<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

// Zaten giriş yapmışsa ana sayfaya yönlendir
if (isLoggedIn()) {
    header("Location: index.php");
    exit;
}

$error = '';
$success = '';

// URL'den mesaj al
if (isset($_GET['message'])) {
    $error = $_GET['message'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kullaniciAdi = trim($_POST['kullanici_adi'] ?? '');
    $adSoyad = trim($_POST['ad_soyad'] ?? '');
    $sifre = $_POST['sifre'] ?? '';
    $sifreTekrar = $_POST['sifre_tekrar'] ?? '';
    // Sadece müşteri olarak kayıt olunabilir
    // Müşteri rolünü bul
    $sqlMusteriRol = "SELECT RolID FROM Roller WHERE LOWER(RolAdi) = LOWER('Müşteri') OR LOWER(RolAdi) = LOWER('Musteri')";
    $stmtMusteriRol = db_query($conn, $sqlMusteriRol);
    $musteriRol = sqlsrv_fetch_array($stmtMusteriRol, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($stmtMusteriRol);
    
    $rolID = null;
    // Müşteri rolü yoksa hata ver
    if (!$musteriRol) {
        $error = 'Sistem hatası: Müşteri rolü bulunamadı. Lütfen yönetici ile iletişime geçin.';
    } else {
        $rolID = $musteriRol['RolID'];
    }
    
    // Validasyon
    if (empty($kullaniciAdi) || empty($adSoyad) || empty($sifre)) {
        $error = 'Lütfen tüm alanları doldurun.';
    } elseif (strlen($kullaniciAdi) < 3) {
        $error = 'Kullanıcı adı en az 3 karakter olmalıdır.';
    } elseif (strlen($sifre) < 4) {
        $error = 'Şifre en az 4 karakter olmalıdır.';
    } elseif ($sifre !== $sifreTekrar) {
        $error = 'Şifreler eşleşmiyor.';
    } elseif (empty($rolID)) {
        // RolID yoksa (müşteri rolü bulunamadıysa) hata zaten yukarıda ayarlandı
        // Burada ek bir işlem yapmaya gerek yok
    } else {
        // Kullanıcı adı kontrolü
        $sqlCheck = "SELECT KullaniciID FROM Kullanicilar WHERE KullaniciAdi = ?";
        $stmtCheck = db_query($conn, $sqlCheck, [$kullaniciAdi]);
        $existing = sqlsrv_fetch_array($stmtCheck, SQLSRV_FETCH_ASSOC);
        sqlsrv_free_stmt($stmtCheck);
        
        if ($existing) {
            $error = 'Bu kullanıcı adı zaten kullanılıyor.';
        } else {
            // Kayıt işlemi (müşteri rolü Kullanicilar tablosunda tutulur)
            $sqlInsert = "INSERT INTO Kullanicilar (KullaniciAdi, Sifre, AdSoyad, RolID, Aktif) 
                          VALUES (?, ?, ?, ?, 1)";
            db_query($conn, $sqlInsert, [$kullaniciAdi, $sifre, $adSoyad, $rolID]);
            
            $success = 'Kayıt başarılı! Şimdi giriş yapabilirsiniz.';
        }
    }
}

// Sadece müşteri rolünü göster
$sqlMusteriRol = "SELECT RolID, RolAdi FROM Roller WHERE LOWER(RolAdi) = LOWER('Müşteri') OR LOWER(RolAdi) = LOWER('Musteri')";
$stmtMusteriRol = db_query($conn, $sqlMusteriRol);
$musteriRol = sqlsrv_fetch_array($stmtMusteriRol, SQLSRV_FETCH_ASSOC);
sqlsrv_free_stmt($stmtMusteriRol);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kayıt Ol - Esa Butik</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="auth-page">

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-logo">
            <span>Esa Butik</span>
        </div>
        <h2 class="auth-title">Yeni Hesap Oluştur</h2>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($success) ?>
                <br><a href="login.php" style="color: #155724; font-weight: 600;">Giriş Yap →</a>
            </div>
        <?php else: ?>
            <form method="POST">
                <div class="form-group">
                    <label>Ad Soyad</label>
                    <input type="text" name="ad_soyad" placeholder="Adınız ve soyadınız" 
                           value="<?= htmlspecialchars($_POST['ad_soyad'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Kullanıcı Adı</label>
                    <input type="text" name="kullanici_adi" placeholder="Kullanıcı adınız" 
                           value="<?= htmlspecialchars($_POST['kullanici_adi'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Şifre</label>
                    <input type="password" name="sifre" placeholder="Şifreniz (en az 4 karakter)" required>
                </div>
                <div class="form-group">
                    <label>Şifre Tekrar</label>
                    <input type="password" name="sifre_tekrar" placeholder="Şifrenizi tekrar girin" required>
                </div>
                <?php if ($musteriRol): ?>
                    <input type="hidden" name="rol_id" value="<?= $musteriRol['RolID'] ?>">
                <?php endif; ?>
                <button type="submit" class="btn btn-primary btn-block">Kayıt Ol</button>
            </form>
        <?php endif; ?>
        
        <div style="text-align: center; margin-top: 20px; font-size: 0.9rem; color: #666;">
            Zaten hesabınız var mı? <a href="login.php" style="color: #1a1a1a; font-weight: 500;">Giriş Yap</a>
        </div>
    </div>
</div>

</body>
</html>

