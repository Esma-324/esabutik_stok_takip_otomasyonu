<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

// Sadece Yönetici ve Depo yetkisi
$userRole = strtolower($_SESSION['user']['RolAdi'] ?? '');
if (!in_array($userRole, ['yonetici', 'depo'])) {
    header("Location: products.php");
    exit;
}

$urunID = (int)($_GET['id'] ?? 0);
if ($urunID <= 0) {
    header("Location: products.php");
    exit;
}

$pageTitle = 'Ürün Düzenle - Esa Butik';
$error = '';
$success = '';

// Mevcut ürün bilgilerini çek
$sqlUrun = "SELECT * FROM Urunler WHERE UrunID = ?";
$stmtUrun = db_query($conn, $sqlUrun, [$urunID]);
$urun = sqlsrv_fetch_array($stmtUrun, SQLSRV_FETCH_ASSOC);
sqlsrv_free_stmt($stmtUrun);

if (!$urun) {
    header("Location: products.php");
    exit;
}

// Güncelleme işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $urunAdi = trim($_POST['urun_adi'] ?? '');
    $barkod = trim($_POST['barkod'] ?? '');
    $kategoriID = (int)($_POST['kategori_id'] ?? 0);
    // Tüm bedenleri otomatik olarak seç
    $sqlAllBedenler = "SELECT BedenID FROM Bedenler";
    $stmtAllBedenler = db_query($conn, $sqlAllBedenler);
    $allBedenler = db_fetch_all($stmtAllBedenler);
    $bedenler = array_column($allBedenler, 'BedenID');
    $bedenID = !empty($bedenler) ? (int)$bedenler[0] : 0; // İlk bedeni varsayılan olarak kullan
    $renkID = (int)($_POST['renk_id'] ?? 0);
    $tedarikciID = (int)($_POST['tedarikci_id'] ?? 0);
    $alisFiyati = (float)($_POST['alis_fiyati'] ?? 0);
    $satisFiyati = (float)($_POST['satis_fiyati'] ?? 0);
    $kritikStok = (int)($_POST['kritik_stok'] ?? 0);
    
    if (empty($urunAdi) || $alisFiyati <= 0 || $satisFiyati <= 0) {
        $error = 'Lütfen gerekli alanları doldurun.';
    } else {
        // Barkod kontrolü (başka üründe var mı?)
        if (!empty($barkod)) {
            $sqlCheck = "SELECT UrunID FROM Urunler WHERE Barkod = ? AND UrunID != ?";
            $stmtCheck = db_query($conn, $sqlCheck, [$barkod, $urunID]);
            $existing = sqlsrv_fetch_array($stmtCheck, SQLSRV_FETCH_ASSOC);
            sqlsrv_free_stmt($stmtCheck);
            
            if ($existing) {
                $error = 'Bu barkod başka bir üründe kullanılıyor.';
            }
        }
        
        if (empty($error)) {
            $gorselYolu = $urun['GorselYolu']; // Mevcut görsel
            
            // Yeni görsel yüklendi mi?
            if (isset($_FILES['gorsel']) && $_FILES['gorsel']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = __DIR__ . '/uploads/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                
                $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                $fileType = $_FILES['gorsel']['type'];
                
                if (in_array($fileType, $allowedTypes)) {
                    $extension = pathinfo($_FILES['gorsel']['name'], PATHINFO_EXTENSION);
                    $newFileName = 'urun_' . $urunID . '_' . time() . '.' . $extension;
                    $targetPath = $uploadDir . $newFileName;
                    
                    if (move_uploaded_file($_FILES['gorsel']['tmp_name'], $targetPath)) {
                        // Eski görseli sil
                        if (!empty($urun['GorselYolu']) && file_exists(__DIR__ . '/' . $urun['GorselYolu'])) {
                            unlink(__DIR__ . '/' . $urun['GorselYolu']);
                        }
                        $gorselYolu = 'uploads/' . $newFileName;
                    }
                }
            }
            
            // Ürünü güncelle
            $sqlUpdate = "UPDATE Urunler SET 
                          UrunAdi = ?, 
                          Barkod = ?, 
                          KategoriID = ?, 
                          BedenID = ?, 
                          RenkID = ?, 
                          TedarikciID = ?, 
                          AlisFiyati = ?, 
                          SatisFiyati = ?, 
                          KritikStok = ?,
                          GorselYolu = ?
                          WHERE UrunID = ?";
            
            $params = [
                $urunAdi,
                empty($barkod) ? null : $barkod,
                $kategoriID > 0 ? $kategoriID : null,
                $bedenID > 0 ? $bedenID : null,
                $renkID > 0 ? $renkID : null,
                $tedarikciID > 0 ? $tedarikciID : null,
                $alisFiyati,
                $satisFiyati,
                $kritikStok,
                $gorselYolu,
                $urunID
            ];
            
            $result = db_query($conn, $sqlUpdate, $params);
            
            if ($result) {
                $success = 'Ürün başarıyla güncellendi!';
                
                // Güncel ürün bilgilerini tekrar çek
                $stmtUrun = db_query($conn, "SELECT * FROM Urunler WHERE UrunID = ?", [$urunID]);
                $urun = sqlsrv_fetch_array($stmtUrun, SQLSRV_FETCH_ASSOC);
                sqlsrv_free_stmt($stmtUrun);
            } else {
                $errors = sqlsrv_errors();
                $error = 'Güncelleme sırasında hata oluştu.';
            }
        }
    }
}

// Dropdown verileri
$kategoriler = db_fetch_all(db_query($conn, "SELECT KategoriID, KategoriAdi FROM Kategoriler ORDER BY KategoriAdi"));
$bedenler = db_fetch_all(db_query($conn, "SELECT BedenID, BedenAdi FROM Bedenler ORDER BY BedenID"));
$renkler = db_fetch_all(db_query($conn, "SELECT RenkID, RenkAdi FROM Renkler ORDER BY RenkAdi"));
$tedarikciler = db_fetch_all(db_query($conn, "SELECT TedarikciID, TedarikciAdi FROM Tedarikciler ORDER BY TedarikciAdi"));

// Ürünün mevcut bedenlerini çek (varsa JSON veya virgülle ayrılmış)
// Eğer Bedenler alanı yoksa, mevcut BedenID'yi kullan
$mevcutBedenler = [];
if (!empty($urun['BedenID'])) {
    $mevcutBedenler[] = $urun['BedenID'];
}
?>
<?php include __DIR__ . '/partials/header.php'; ?>

<div class="page-container centered">
    <div class="form-card">
        <h2 class="form-title">Ürün Düzenle</h2>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data">
            <div class="form-row">
                <div class="form-group">
                    <label>Ürün Adı *</label>
                    <input type="text" name="urun_adi" value="<?= htmlspecialchars($urun['UrunAdi']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Barkod</label>
                    <input type="text" name="barkod" value="<?= htmlspecialchars($urun['Barkod'] ?? '') ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Kategori</label>
                    <select name="kategori_id">
                        <option value="">Seçiniz</option>
                        <?php foreach ($kategoriler as $k): ?>
                            <option value="<?= $k['KategoriID'] ?>" <?= $urun['KategoriID'] == $k['KategoriID'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($k['KategoriAdi']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Renk</label>
                    <select name="renk_id">
                        <option value="">Seçiniz</option>
                        <?php foreach ($renkler as $r): ?>
                            <option value="<?= $r['RenkID'] ?>" <?= $urun['RenkID'] == $r['RenkID'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($r['RenkAdi']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label>Tedarikçi</label>
                <select name="tedarikci_id">
                    <option value="">Seçiniz</option>
                    <?php foreach ($tedarikciler as $t): ?>
                        <option value="<?= $t['TedarikciID'] ?>" <?= $urun['TedarikciID'] == $t['TedarikciID'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($t['TedarikciAdi']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Alış Fiyatı (₺) *</label>
                    <input type="number" step="0.01" name="alis_fiyati" value="<?= $urun['AlisFiyati'] ?>" required>
                </div>
                <div class="form-group">
                    <label>Satış Fiyatı (₺) *</label>
                    <input type="number" step="0.01" name="satis_fiyati" value="<?= $urun['SatisFiyati'] ?>" required>
                </div>
            </div>
            
            <div class="form-group">
                <label>Kritik Stok Seviyesi</label>
                <input type="number" name="kritik_stok" value="<?= $urun['KritikStok'] ?>" min="0">
            </div>
            
            <div class="form-group">
                <label>Ürün Görseli</label>
                <input type="file" name="gorsel" accept="image/*" id="gorselInput">
                <small style="color: #888; display: block; margin-top: 5px;">JPG, PNG, GIF veya WEBP - Maksimum 5MB</small>
            </div>
            
            <?php if (!empty($urun['GorselYolu'])): ?>
            <div class="form-group">
                <label>Mevcut Görsel:</label>
                <img src="<?= htmlspecialchars($urun['GorselYolu']) ?>" alt="Ürün Görseli" style="max-width: 150px; max-height: 150px; border-radius: 8px; margin-top: 10px; display: block;">
            </div>
            <?php endif; ?>
            
            <div id="imagePreview" class="image-preview" style="display: none;">
                <label>Yeni Görsel Önizleme:</label>
                <img id="previewImg" src="" alt="Önizleme" style="max-width: 150px; max-height: 150px; border-radius: 8px; margin-top: 10px;">
            </div>
            
            <div class="form-actions">
                <a href="products.php" class="btn btn-secondary">İptal</a>
                <button type="submit" class="btn btn-primary">Güncelle</button>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('gorselInput').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('previewImg').src = e.target.result;
            document.getElementById('imagePreview').style.display = 'block';
        };
        reader.readAsDataURL(file);
    }
});
</script>

<?php include __DIR__ . '/partials/footer.php'; ?>

