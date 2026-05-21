<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();
requireRole('Yönetici'); // Sadece yönetici erişebilir

$pageTitle = 'Kullanıcı Ekle - Esa Butik';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kullaniciAdi = trim($_POST['kullanici_adi'] ?? '');
    $adSoyad = trim($_POST['ad_soyad'] ?? '');
    $rolID = (int)($_POST['rol_id'] ?? 0);
    
    // Validasyon
    if (empty($kullaniciAdi) || empty($adSoyad)) {
        $error = 'Lütfen tüm alanları doldurun.';
    } elseif (strlen($kullaniciAdi) < 3) {
        $error = 'Kullanıcı adı en az 3 karakter olmalıdır.';
    } elseif ($rolID <= 0) {
        $error = 'Lütfen bir rol seçin.';
    } else {
        // Rol kontrolü - Yönetici ve Müşteri seçilemez
        $sqlRolKontrol = "SELECT RolAdi FROM Roller WHERE RolID = ?";
        $stmtRolKontrol = db_query($conn, $sqlRolKontrol, [$rolID]);
        $rolBilgi = sqlsrv_fetch_array($stmtRolKontrol, SQLSRV_FETCH_ASSOC);
        sqlsrv_free_stmt($stmtRolKontrol);
        
        if (!$rolBilgi) {
            $error = 'Geçersiz rol seçildi.';
        } else {
            $rolAdi = strtolower($rolBilgi['RolAdi']);
            $rolAdiNormalized = str_replace(['ö', 'ü', 'ş', 'ı', 'ğ', 'ç'], ['o', 'u', 's', 'i', 'g', 'c'], $rolAdi);
            
            if ($rolAdiNormalized === 'yonetici' || $rolAdiNormalized === 'musteri' || $rolAdiNormalized === 'müşteri') {
                $error = 'Yönetici ve Müşteri rolleri seçilemez.';
            } else {
                // Kullanıcı adı kontrolü
                $sqlCheck = "SELECT KullaniciID FROM Kullanicilar WHERE KullaniciAdi = ?";
                $stmtCheck = db_query($conn, $sqlCheck, [$kullaniciAdi]);
                $existing = sqlsrv_fetch_array($stmtCheck, SQLSRV_FETCH_ASSOC);
                sqlsrv_free_stmt($stmtCheck);
                
                if ($existing) {
                    $error = 'Bu kullanıcı adı zaten kullanılıyor.';
                } else {
                    // Varsayılan şifre oluştur (kullanıcı adı + "123")
                    $varsayilanSifre = $kullaniciAdi . '123';
                    
                    // Kullanıcı ekle
                    $sqlInsert = "INSERT INTO Kullanicilar (KullaniciAdi, Sifre, AdSoyad, RolID, Aktif) 
                                  VALUES (?, ?, ?, ?, 1)";
                    $result = db_query($conn, $sqlInsert, [$kullaniciAdi, $varsayilanSifre, $adSoyad, $rolID]);
                    
                    if ($result) {
                        $success = 'Kullanıcı başarıyla eklendi! Varsayılan şifre: <strong>' . htmlspecialchars($varsayilanSifre) . '</strong><br><small>Kullanıcı ilk girişinde şifresini değiştirmelidir.</small>';
                        // Formu temizle
                        $_POST = [];
                    } else {
                        $error = 'Kullanıcı eklenirken bir hata oluştu.';
                    }
                }
            }
        }
    }
}

// Rolleri çek (Sadece Kasiyer ve Depo - Yönetici ve Müşteri hariç)
$sqlRoller = "SELECT RolID, RolAdi FROM Roller 
              WHERE LOWER(RolAdi) NOT IN (LOWER('Müşteri'), LOWER('Musteri'), LOWER('Yönetici'), LOWER('Yonetici'))
              ORDER BY RolID";
$stmtRoller = db_query($conn, $sqlRoller);
$roller = db_fetch_all($stmtRoller);
?>
<?php include __DIR__ . '/partials/header.php'; ?>

<div class="page-container centered">
    <div class="form-card">
        <h2 class="form-title">Kasiyer / Depo Kullanıcısı Ekle</h2>
        <p style="text-align: center; color: #666; font-size: 0.9rem; margin-bottom: 20px;">
            <strong>Yönetici Yetkisi Gereklidir</strong><br>
            Bu sayfadan Kasiyer ve Depo sorumlusu kullanıcıları ekleyebilirsiniz.<br>
            <small>Kullanıcılar varsayılan şifre ile oluşturulur (Kullanıcı Adı + "123"). İlk girişte şifre değiştirilmelidir.</small>
        </p>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label>Ad Soyad *</label>
                    <input type="text" name="ad_soyad" placeholder="Ad ve soyad" 
                           value="<?= htmlspecialchars($_POST['ad_soyad'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Kullanıcı Adı *</label>
                    <input type="text" name="kullanici_adi" placeholder="Kullanıcı adı" 
                           value="<?= htmlspecialchars($_POST['kullanici_adi'] ?? '') ?>" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Rol *</label>
                    <select name="rol_id" required>
                        <option value="">Seçiniz</option>
                        <?php foreach ($roller as $rol): ?>
                            <option value="<?= $rol['RolID'] ?>" <?= ($_POST['rol_id'] ?? '') == $rol['RolID'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($rol['RolAdi']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-actions">
                <a href="dashboard.php" class="btn btn-secondary">İptal</a>
                <button type="submit" class="btn btn-primary">Kullanıcı Ekle</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>

