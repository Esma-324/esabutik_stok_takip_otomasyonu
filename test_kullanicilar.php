<?php
// Kullanıcıları kontrol et ve test et
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Kullanıcı Kontrolü';
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; border-bottom: 2px solid #007bff; padding-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #007bff; color: white; }
        tr:hover { background: #f5f5f5; }
        .success { color: #28a745; font-weight: bold; }
        .error { color: #dc3545; font-weight: bold; }
        .info { background: #e7f3ff; padding: 15px; border-radius: 5px; margin: 20px 0; border-left: 4px solid #007bff; }
        .btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin-top: 10px; }
        .btn:hover { background: #0056b3; }
    </style>
</head>
<body>
<div class="container">
    <h1>🔍 Kullanıcı Kontrol Sayfası</h1>
    
    <div class="info">
        <strong>Bu sayfa veritabanındaki kullanıcıları gösterir ve test eder.</strong>
    </div>
    
    <?php
    // Tüm kullanıcıları çek
    $sql = "SELECT u.KullaniciID, u.KullaniciAdi, u.AdSoyad, u.Aktif, r.RolAdi
            FROM Kullanicilar u
            JOIN Roller r ON r.RolID = u.RolID
            ORDER BY r.RolID, u.KullaniciAdi";
    $stmt = db_query($conn, $sql);
    $kullanicilar = db_fetch_all($stmt);
    
    // Gerekli kullanıcıları kontrol et
    $gerekliKullanicilar = [
        ['kullanici_adi' => 'admin', 'rol' => 'Yonetici'],
        ['kullanici_adi' => 'kasiyer', 'rol' => 'Kasiyer'],
        ['kullanici_adi' => 'depo', 'rol' => 'Depo']
    ];
    
    $eksikKullanicilar = [];
    foreach ($gerekliKullanicilar as $gerekli) {
        $var = false;
        foreach ($kullanicilar as $kullanici) {
            if (strtolower($kullanici['KullaniciAdi']) === strtolower($gerekli['kullanici_adi'])) {
                $var = true;
                break;
            }
        }
        if (!$var) {
            $eksikKullanicilar[] = $gerekli;
        }
    }
    ?>
    
    <h2>📊 Mevcut Kullanıcılar (<?= count($kullanicilar) ?>)</h2>
    
    <?php if (empty($kullanicilar)): ?>
        <p class="error">⚠️ Veritabanında hiç kullanıcı yok!</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Kullanıcı Adı</th>
                    <th>Ad Soyad</th>
                    <th>Rol</th>
                    <th>Durum</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($kullanicilar as $k): ?>
                    <tr>
                        <td><?= $k['KullaniciID'] ?></td>
                        <td><strong><?= htmlspecialchars($k['KullaniciAdi']) ?></strong></td>
                        <td><?= htmlspecialchars($k['AdSoyad'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($k['RolAdi']) ?></td>
                        <td>
                            <?php if ($k['Aktif']): ?>
                                <span class="success">✓ Aktif</span>
                            <?php else: ?>
                                <span class="error">✗ Pasif</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    
    <h2>✅ Kontrol Sonuçları</h2>
    
    <?php if (empty($eksikKullanicilar)): ?>
        <p class="success">✓ Tüm gerekli kullanıcılar mevcut!</p>
    <?php else: ?>
        <p class="error">⚠️ Eksik kullanıcılar var:</p>
        <ul>
            <?php foreach ($eksikKullanicilar as $eksik): ?>
                <li><strong><?= htmlspecialchars($eksik['kullanici_adi']) ?></strong> (<?= htmlspecialchars($eksik['rol']) ?>)</li>
            <?php endforeach; ?>
        </ul>
        <div class="info">
            <strong>Çözüm:</strong><br>
            1. SQL Server Management Studio'yu açın<br>
            2. <code>ornek_kullanicilar_ekle.sql</code> dosyasını çalıştırın<br>
            3. Veya aşağıdaki SQL komutunu çalıştırın:
            <pre style="background: #f5f5f5; padding: 10px; border-radius: 5px; margin-top: 10px;">
USE ButikDB;
GO

-- Kasiyer ekle
IF NOT EXISTS (SELECT 1 FROM Kullanicilar WHERE KullaniciAdi = 'kasiyer')
BEGIN
    INSERT INTO Kullanicilar (KullaniciAdi, Sifre, AdSoyad, RolID, Aktif)
    VALUES ('kasiyer', 'kasiyer123', 'Kasiyer Kullanıcı', 2, 1);
END

-- Depo ekle
IF NOT EXISTS (SELECT 1 FROM Kullanicilar WHERE KullaniciAdi = 'depo')
BEGIN
    INSERT INTO Kullanicilar (KullaniciAdi, Sifre, AdSoyad, RolID, Aktif)
    VALUES ('depo', 'depo123', 'Depo Sorumlusu', 3, 1);
END
GO
            </pre>
        </div>
    <?php endif; ?>
    
    <h2>🧪 Test Bilgileri</h2>
    <div class="info">
        <strong>Giriş yapabileceğiniz kullanıcılar:</strong><br><br>
        <?php foreach ($kullanicilar as $k): ?>
            <?php if ($k['Aktif']): ?>
                <strong><?= htmlspecialchars($k['KullaniciAdi']) ?></strong> 
                (<?= htmlspecialchars($k['RolAdi']) ?>)<br>
            <?php endif; ?>
        <?php endforeach; ?>
        <br>
        <strong>Şifreler:</strong><br>
        - admin → admin123<br>
        - kasiyer → kasiyer123<br>
        - depo → depo123<br>
    </div>
    
    <div style="margin-top: 30px; text-align: center;">
        <a href="login.php" class="btn">Giriş Sayfasına Git</a>
        <a href="dashboard.php" class="btn" style="background: #28a745;">Dashboard'a Git</a>
    </div>
</div>
</body>
</html>

