<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();
requireRole('Yönetici'); // Sadece yönetici erişebilir

$pageTitle = 'Stok Güncelle - Esa Butik';
$message = '';
$messageType = '';

// Stok güncelleme işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_stock'])) {
    $urunID = (int)$_POST['urun_id'];
    $yeniMiktar = (int)$_POST['miktar'];
    $islemTipi = $_POST['islem_tipi']; // 'set' veya 'add'
    
    if ($urunID > 0 && $yeniMiktar >= 0) {
        // Mevcut stok var mı kontrol et
        $sqlCheck = "SELECT Miktar FROM Stoklar WHERE UrunID = ?";
        $stmtCheck = sqlsrv_query($conn, $sqlCheck, [$urunID]);
        $existing = sqlsrv_fetch_array($stmtCheck, SQLSRV_FETCH_ASSOC);
        sqlsrv_free_stmt($stmtCheck);
        
        if ($existing) {
            // Güncelle
            if ($islemTipi === 'add') {
                $sqlUpdate = "UPDATE Stoklar SET Miktar = Miktar + ? WHERE UrunID = ?";
            } else {
                $sqlUpdate = "UPDATE Stoklar SET Miktar = ? WHERE UrunID = ?";
            }
            sqlsrv_query($conn, $sqlUpdate, [$yeniMiktar, $urunID]);
        } else {
            // Yeni kayıt oluştur
            $sqlInsert = "INSERT INTO Stoklar (UrunID, Miktar) VALUES (?, ?)";
            sqlsrv_query($conn, $sqlInsert, [$urunID, $yeniMiktar]);
        }
        
        // Stok hareketi kaydet (GIRIS = 2)
        $sqlHareket = "INSERT INTO StokHareketleri (UrunID, Miktar, HareketTuruID, KullaniciID, Aciklama)
                       VALUES (?, ?, 2, ?, ?)";
        $aciklama = $islemTipi === 'add' ? 'Stok ekleme' : 'Stok güncelleme';
        sqlsrv_query($conn, $sqlHareket, [$urunID, $yeniMiktar, $_SESSION['user']['KullaniciID'], $aciklama]);
        
        $message = 'Stok başarıyla güncellendi!';
        $messageType = 'success';
    } else {
        $message = 'Geçersiz değerler!';
        $messageType = 'danger';
    }
}

// Ürünleri ve stok durumlarını çek
$sql = "SELECT u.UrunID, u.UrunAdi, u.GorselYolu, u.KritikStok, ISNULL(s.Miktar, 0) AS StokMiktari
        FROM Urunler u
        LEFT JOIN Stoklar s ON s.UrunID = u.UrunID
        WHERE u.Aktif = 1
        ORDER BY u.UrunAdi";
$stmt = sqlsrv_query($conn, $sql);
$products = [];
while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $products[] = $row;
}
sqlsrv_free_stmt($stmt);
?>
<?php include __DIR__ . '/partials/header.php'; ?>

<div class="breadcrumb">
    <a href="dashboard.php">Anasayfa</a> / <span>STOK GÜNCELLE</span>
</div>

<div class="container">
    <h1 class="page-title">Stok Yönetimi</h1>
    
    <?php if ($message): ?>
        <div class="alert alert-<?= $messageType ?>"><?= $message ?></div>
    <?php endif; ?>
    
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Görsel</th>
                    <th>Ürün Adı</th>
                    <th>Mevcut Stok</th>
                    <th>Kritik Seviye</th>
                    <th>Durum</th>
                    <th>İşlem</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p): ?>
                    <tr>
                        <td>
                            <div style="width: 60px; height: 80px; background: #f5f5f5; border-radius: 4px; overflow: hidden;">
                                <?php if (!empty($p['GorselYolu'])): ?>
                                    <img src="<?= htmlspecialchars($p['GorselYolu']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                                <?php else: ?>
                                    <div style="display: flex; align-items: center; justify-content: center; height: 100%; font-size: 1.5rem;"><i class="fas fa-tshirt"></i></div>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($p['UrunAdi']) ?></td>
                        <td><strong><?= $p['StokMiktari'] ?></strong></td>
                        <td><?= $p['KritikStok'] ?></td>
                        <td>
                            <?php if ($p['StokMiktari'] == 0): ?>
                                <span class="badge badge-danger">TÜKENDİ</span>
                            <?php elseif ($p['StokMiktari'] <= $p['KritikStok']): ?>
                                <span class="badge badge-warning">KRİTİK</span>
                            <?php else: ?>
                                <span class="badge badge-success">NORMAL</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="POST" style="display: flex; gap: 8px; align-items: center;">
                                <input type="hidden" name="urun_id" value="<?= $p['UrunID'] ?>">
                                <input type="number" name="miktar" min="0" value="10" style="width: 80px; padding: 6px 10px;">
                                <select name="islem_tipi" style="padding: 6px 10px;">
                                    <option value="add">Ekle (+)</option>
                                    <option value="set">Ayarla (=)</option>
                                </select>
                                <button type="submit" name="update_stock" class="btn btn-primary btn-small">Güncelle</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>

