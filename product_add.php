<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();
requireRole(['Yonetici', 'Depo']);

$pageTitle = 'Yeni Ürün Ekle - Esa Butik';
$message = '';
$messageType = '';

// Kategorileri çek
$sqlKat = "SELECT KategoriID, KategoriAdi FROM Kategoriler ORDER BY KategoriAdi";
$stmtK = db_query($conn, $sqlKat);
$kategoriler = db_fetch_all($stmtK);

// Bedenleri çek
$sqlBed = "SELECT BedenID, BedenAdi FROM Bedenler ORDER BY BedenID";
$stmtB = db_query($conn, $sqlBed);
$bedenler = db_fetch_all($stmtB);

// Renkleri çek
$sqlRenk = "SELECT RenkID, RenkAdi FROM Renkler ORDER BY RenkAdi";
$stmtR = db_query($conn, $sqlRenk);
$renkler = db_fetch_all($stmtR);

// Tedarikçileri çek
$sqlTed = "SELECT TedarikciID, TedarikciAdi FROM Tedarikciler ORDER BY TedarikciAdi";
$stmtT = db_query($conn, $sqlTed);
$tedarikciler = db_fetch_all($stmtT);

// Barkod boş geçilirse benzersiz bir kod üret (SQL Server UNIQUE constraint NULL'ü tek sefer kabul ediyor)
function generateUniqueBarcode($conn): string
{
    while (true) {
        $code = 'AUTO-' . date('YmdHis') . '-' . bin2hex(random_bytes(2));
        $stmt = sqlsrv_query($conn, "SELECT 1 FROM Urunler WHERE Barkod = ?", [$code]);
        if ($stmt === false) {
            break; // Sorgu hatası olursa yine bu barkodu kullan
        }
        $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        sqlsrv_free_stmt($stmt);
        if (!$row) {
            return $code;
        }
        // Çakışma olursa tekrar dene
    }
    return $code ?? ('AUTO-' . uniqid());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $barkod = trim($_POST['barkod'] ?? '');
    $urunAdi = trim($_POST['urun_adi'] ?? '');
    $kategoriID = $_POST['kategori_id'] !== '' ? (int)($_POST['kategori_id'] ?? 0) : null;
    // Tüm bedenleri otomatik olarak seç
    $sqlAllBedenler = "SELECT BedenID FROM Bedenler";
    $stmtAllBedenler = db_query($conn, $sqlAllBedenler);
    $allBedenler = db_fetch_all($stmtAllBedenler);
    $bedenler = array_column($allBedenler, 'BedenID');
    $bedenID = !empty($bedenler) ? (int)$bedenler[0] : null; // İlk bedeni varsayılan olarak kullan
    $renkID = $_POST['renk_id'] !== '' ? (int)($_POST['renk_id'] ?? 0) : null;
    $tedarikciID = $_POST['tedarikci_id'] !== '' ? (int)($_POST['tedarikci_id'] ?? 0) : null;

    // Ondalık ayırıcı olarak virgül gelirse nokta ile değiştir
    $alisFiyatiRaw = str_replace(',', '.', $_POST['alis_fiyati'] ?? '0');
    $satisFiyatiRaw = str_replace(',', '.', $_POST['satis_fiyati'] ?? '0');
    $alisFiyati = (float)$alisFiyatiRaw;
    $satisFiyati = (float)$satisFiyatiRaw;
    $kritikStok = (int)($_POST['kritik_stok'] ?? 5);
    $stokMiktari = (int)($_POST['stok_miktari'] ?? 0);
    $gorselYolu = null;

    // Görsel yükleme işlemi
    if (isset($_FILES['gorsel']) && $_FILES['gorsel']['error'] === UPLOAD_ERR_OK) {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $maxSize = 5 * 1024 * 1024; // 5MB
        
        $fileType = $_FILES['gorsel']['type'];
        $fileSize = $_FILES['gorsel']['size'];
        
        if (in_array($fileType, $allowedTypes) && $fileSize <= $maxSize) {
            $extension = pathinfo($_FILES['gorsel']['name'], PATHINFO_EXTENSION);
            $fileName = 'urun_' . time() . '_' . uniqid() . '.' . strtolower($extension);
            $uploadPath = __DIR__ . '/uploads/' . $fileName;
            
            if (move_uploaded_file($_FILES['gorsel']['tmp_name'], $uploadPath)) {
                $gorselYolu = 'uploads/' . $fileName;
            }
        } else {
            $message = 'Görsel formatı (JPG, PNG, GIF, WEBP) veya boyutu (max 5MB) uygun değil.';
            $messageType = 'danger';
        }
    }

    if (empty($message) && $urunAdi && $alisFiyati > 0 && $satisFiyati > 0) {
        // Barkod kontrolü (boşsa otomatik üret)
        $barkodValue = !empty($barkod) ? $barkod : generateUniqueBarcode($conn);
        
        // Barkod varsa, zaten kullanılıyor mu kontrol et
        if ($barkodValue) {
            $sqlCheck = "SELECT UrunID FROM Urunler WHERE Barkod = ?";
            $stmtCheck = sqlsrv_query($conn, $sqlCheck, [$barkodValue]);
            $existing = sqlsrv_fetch_array($stmtCheck, SQLSRV_FETCH_ASSOC);
            sqlsrv_free_stmt($stmtCheck);
            
            if ($existing) {
                $message = 'Bu barkod numarası zaten kullanılıyor!';
                $messageType = 'danger';
            }
        }
        
        if (empty($message)) {
            // Ürün ekle ve ID'yi al (OUTPUT clause ile)
            $sqlInsert = "INSERT INTO Urunler (Barkod, UrunAdi, KategoriID, BedenID, RenkID, TedarikciID, AlisFiyati, SatisFiyati, KritikStok, GorselYolu)
                          OUTPUT INSERTED.UrunID
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmtInsert = sqlsrv_query($conn, $sqlInsert, [$barkodValue, $urunAdi, $kategoriID, $bedenID, $renkID, $tedarikciID, $alisFiyati, $satisFiyati, $kritikStok, $gorselYolu]);
            
            if ($stmtInsert === false) {
                $errors = sqlsrv_errors(SQLSRV_ERR_ERRORS);
                $detail = $errors[0]['message'] ?? '';
                $message = 'Ürün eklenirken bir hata oluştu.' . ($detail ? ' (' . $detail . ')' : '');
                $messageType = 'danger';
            } else {
                // Son eklenen ürün ID'yi al
                $row = sqlsrv_fetch_array($stmtInsert, SQLSRV_FETCH_ASSOC);
                $urunID = $row['UrunID'] ?? null;
                sqlsrv_free_stmt($stmtInsert);

                if ($urunID) {
                    // Stok kaydı oluştur
                    $sqlStok = "INSERT INTO Stoklar (UrunID, Miktar) VALUES (?, ?)";
                    sqlsrv_query($conn, $sqlStok, [$urunID, $stokMiktari]);

                    // Stok hareketi (GIRIS = 2)
                    if ($stokMiktari > 0) {
                        $sqlHareket = "INSERT INTO StokHareketleri (UrunID, Miktar, HareketTuruID, KullaniciID, Aciklama)
                                       VALUES (?, ?, 2, ?, ?)";
                        sqlsrv_query($conn, $sqlHareket, [$urunID, $stokMiktari, $_SESSION['user']['KullaniciID'], 'İlk stok girişi']);
                    }

                    $message = 'Ürün başarıyla eklendi!';
                    $messageType = 'success';
                } else {
                    $message = 'Ürün eklendi ancak stok kaydı oluşturulamadı.';
                    $messageType = 'warning';
                }
            }
        }
    } elseif (empty($message)) {
        $message = 'Lütfen gerekli alanları doldurun.';
        $messageType = 'danger';
    }
}
?>
<?php include __DIR__ . '/partials/header.php'; ?>

<div class="breadcrumb">
    <a href="dashboard.php">Anasayfa</a> / <a href="products.php">Ürünler</a> / <span>YENİ ÜRÜN EKLE</span>
</div>

<div class="page-container centered">
    <div class="form-card">
        <h2 class="form-title">Yeni Ürün Ekle</h2>
        
        <?php if ($message): ?>
            <div class="alert alert-<?= $messageType ?>"><?= $message ?></div>
        <?php endif; ?>
        <form method="POST" enctype="multipart/form-data">
            <!-- Görsel Yükleme -->
            <div class="form-group">
                <label>Ürün Görseli</label>
                <div class="image-upload-container">
                    <div class="image-preview" id="imagePreview">
                        <span class="preview-icon">📷</span>
                        <span class="preview-text">Görsel seçmek için tıklayın</span>
                    </div>
                    <input type="file" name="gorsel" id="gorselInput" accept="image/jpeg,image/png,image/gif,image/webp" style="display: none;">
                </div>
                <small style="color: #888; display: block; margin-top: 8px;">JPG, PNG, GIF veya WEBP - Maksimum 5MB</small>
            </div>
            
            <div class="form-group">
                <label>Barkod</label>
                <input type="text" name="barkod" placeholder="Barkod numarası (opsiyonel)">
            </div>
            <div class="form-group">
                <label>Ürün Adı *</label>
                <input type="text" name="urun_adi" placeholder="Ürün adı" required>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="form-group">
                    <label>Kategori</label>
                    <select name="kategori_id">
                        <option value="">Seçiniz</option>
                        <?php foreach ($kategoriler as $k): ?>
                            <option value="<?= $k['KategoriID'] ?>"><?= htmlspecialchars($k['KategoriAdi']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Renk</label>
                    <select name="renk_id">
                        <option value="">Seçiniz</option>
                        <?php foreach ($renkler as $r): ?>
                            <option value="<?= $r['RenkID'] ?>"><?= htmlspecialchars($r['RenkAdi']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Tedarikçi</label>
                <select name="tedarikci_id">
                    <option value="">Seçiniz</option>
                    <?php foreach ($tedarikciler as $t): ?>
                        <option value="<?= $t['TedarikciID'] ?>"><?= htmlspecialchars($t['TedarikciAdi']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="form-group">
                    <label>Alış Fiyatı (₺) *</label>
                    <input type="number" name="alis_fiyati" step="0.01" min="0" placeholder="0.00" required>
                </div>
                <div class="form-group">
                    <label>Satış Fiyatı (₺) *</label>
                    <input type="number" name="satis_fiyati" step="0.01" min="0" placeholder="0.00" required>
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="form-group">
                    <label>Kritik Stok Seviyesi</label>
                    <input type="number" name="kritik_stok" min="0" value="5">
                </div>
                <div class="form-group">
                    <label>Başlangıç Stok Miktarı</label>
                    <input type="number" name="stok_miktari" min="0" value="0">
                </div>
            </div>
            <div class="form-actions">
                <a href="products.php" class="btn btn-secondary">İptal</a>
                <button type="submit" class="btn btn-primary">Ürünü Kaydet</button>
            </div>
        </form>
    </div>
</div>

<script>
// Görsel önizleme
const imagePreview = document.getElementById('imagePreview');
const gorselInput = document.getElementById('gorselInput');

imagePreview.addEventListener('click', () => {
    gorselInput.click();
});

gorselInput.addEventListener('change', function() {
    const file = this.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            imagePreview.innerHTML = `<img src="${e.target.result}" alt="Önizleme">`;
            imagePreview.classList.add('has-image');
        }
        reader.readAsDataURL(file);
    }
});

// Sürükle bırak
imagePreview.addEventListener('dragover', (e) => {
    e.preventDefault();
    imagePreview.classList.add('dragover');
});

imagePreview.addEventListener('dragleave', () => {
    imagePreview.classList.remove('dragover');
});


imagePreview.addEventListener('drop', (e) => {
    e.preventDefault();
    imagePreview.classList.remove('dragover');
    const file = e.dataTransfer.files[0];
    if (file && file.type.startsWith('image/')) {
        gorselInput.files = e.dataTransfer.files;
        const reader = new FileReader();
        reader.onload = function(ev) {
            imagePreview.innerHTML = `<img src="${ev.target.result}" alt="Önizleme">`;
            imagePreview.classList.add('has-image');
        }
        reader.readAsDataURL(file);
    }
});
</script>

</body>
</html>
