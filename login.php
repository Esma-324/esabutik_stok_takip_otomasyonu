<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $user = login($conn, $username, $password);
        if ($user) {
            $_SESSION['user'] = $user;
            
            // Rolüne göre yönlendirme
            $rolAdi = strtolower($user['RolAdi'] ?? '');
            
            if (in_array($rolAdi, ['yonetici', 'kasiyer', 'depo'])) {
                // Yönetici, Kasiyer ve Depo → Dashboard'a git
                header("Location: dashboard.php");
            } else {
                // Müşteri → Ana sayfaya git
                header("Location: index.php");
            }
            exit;
        } else {
            $error = 'Kullanıcı adı veya şifre hatalı.';
        }
    } else {
        $error = 'Lütfen tüm alanları doldurun.';
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş Yap - Esa Butik</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="auth-page">

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-logo">
            <span>Esa Butik</span>
        </div>
        <h2 class="auth-title">Giriş Yap</h2>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Kullanıcı Adı</label>
                <input type="text" name="username" placeholder="Kullanıcı adınız" required>
            </div>
            <div class="form-group">
                <label>Şifre</label>
                <input type="password" name="password" placeholder="Şifreniz" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Giriş Yap</button>
        </form>
        
        <div style="text-align: center; margin-top: 20px; font-size: 0.9rem; color: #666;">
            Hesabınız yok mu? <a href="register.php" style="color: #1a1a1a; font-weight: 500;">Kayıt Ol</a>
        </div>
    </div>
</div>

</body>
</html>
