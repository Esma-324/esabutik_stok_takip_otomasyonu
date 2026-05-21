<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
// Giriş zorunlu değil - misafir kullanıcılar da görebilir

$urunID = (int)($_GET['id'] ?? 0);
if ($urunID <= 0) {
    header("Location: products.php");
    exit;
}

// Ürün bilgilerini çek
$sql = "SELECT u.*, k.KategoriAdi, b.BedenAdi, r.RenkAdi, t.TedarikciAdi,
               ISNULL(s.Miktar, 0) AS StokMiktari
        FROM Urunler u
        LEFT JOIN Kategoriler k ON k.KategoriID = u.KategoriID
        LEFT JOIN Bedenler b ON b.BedenID = u.BedenID
        LEFT JOIN Renkler r ON r.RenkID = u.RenkID
        LEFT JOIN Tedarikciler t ON t.TedarikciID = u.TedarikciID
        LEFT JOIN Stoklar s ON s.UrunID = u.UrunID
        WHERE u.UrunID = ? AND u.Aktif = 1";
$stmt = db_query($conn, $sql, [$urunID]);
$urun = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
sqlsrv_free_stmt($stmt);

if (!$urun) {
    header("Location: products.php");
    exit;
}

$pageTitle = $urun['UrunAdi'] . ' - Esa Butik';

// Tüm bedenler ve renkler
$bedenler = db_fetch_all(db_query($conn, "SELECT BedenID, BedenAdi FROM Bedenler ORDER BY BedenID"));
$renkler = db_fetch_all(db_query($conn, "SELECT RenkID, RenkAdi FROM Renkler ORDER BY RenkAdi"));

// Sepete ekleme işlemi
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $miktar = (int)($_POST['miktar'] ?? 1);
    $secilenBeden = $_POST['beden'] ?? $urun['BedenAdi'];
    $secilenRenk = $_POST['renk'] ?? $urun['RenkAdi'];
    
    if ($miktar < 1) $miktar = 1;
    
    // Stok kontrolü
    if ($urun['StokMiktari'] < $miktar) {
        $message = 'Yeterli stok bulunmuyor. Mevcut stok: ' . $urun['StokMiktari'];
        $messageType = 'danger';
    } else {
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        
        // Benzersiz key oluştur (ürün + beden + renk kombinasyonu)
        $cartKey = $urunID . '_' . $secilenBeden . '_' . $secilenRenk;
        
        // Aynı kombinasyon sepette var mı?
        $found = false;
        foreach ($_SESSION['cart'] as &$item) {
            if (isset($item['cart_key']) && $item['cart_key'] == $cartKey) {
                $item['miktar'] += $miktar;
                $found = true;
                break;
            }
        }
        
        if (!$found) {
            $_SESSION['cart'][] = [
                'cart_key' => $cartKey,
                'urun_id' => $urunID,
                'urun_adi' => $urun['UrunAdi'],
                'beden' => $secilenBeden,
                'renk' => $secilenRenk,
                'fiyat' => $urun['SatisFiyati'],
                'gorsel' => $urun['GorselYolu'] ?? '',
                'miktar' => $miktar
            ];
        }
        
        $message = 'Ürün sepete eklendi!';
        $messageType = 'success';
    }
}
?>
<?php include __DIR__ . '/partials/header.php'; ?>

<div class="breadcrumb">
    <a href="dashboard.php">Anasayfa</a> / 
    <a href="products.php">Ürünler</a> / 
    <span><?= htmlspecialchars($urun['UrunAdi']) ?></span>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?>" style="max-width: 1200px; margin: 20px auto;">
        <?= htmlspecialchars($message) ?>
        <?php if ($messageType === 'success'): ?>
            <a href="cart.php" style="margin-left: 15px; color: inherit; font-weight: 600;">Sepete Git →</a>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="product-detail-container">
    <div class="product-detail-image">
        <?php if (!empty($urun['GorselYolu'])): ?>
            <img src="<?= htmlspecialchars($urun['GorselYolu']) ?>" alt="<?= htmlspecialchars($urun['UrunAdi']) ?>">
        <?php else: ?>
            <div class="no-image">
                <span>📷</span>
                <p>Görsel Yok</p>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="product-detail-info">
        <h1 class="product-detail-title"><?= htmlspecialchars($urun['UrunAdi']) ?></h1>
        
        <?php if ($urun['KategoriAdi']): ?>
            <div class="product-detail-category"><?= htmlspecialchars($urun['KategoriAdi']) ?></div>
        <?php endif; ?>
        
        <div class="product-detail-price">₺<?= number_format($urun['SatisFiyati'], 2, ',', '.') ?></div>
        
        <div class="product-detail-stock <?= $urun['StokMiktari'] > 0 ? 'in-stock' : 'out-of-stock' ?>">
            <?php if ($urun['StokMiktari'] > 0): ?>
                <span class="stock-badge available">✓ Stokta (<?= $urun['StokMiktari'] ?> adet)</span>
            <?php else: ?>
                <span class="stock-badge unavailable">✗ Stokta Yok</span>
            <?php endif; ?>
        </div>
        
        <?php if ($urun['StokMiktari'] > 0): ?>
        <form method="POST" class="product-detail-form">
            <div class="form-row-inline">
                <div class="form-group-inline">
                    <label>Beden</label>
                    <select name="beden" class="select-beden">
                        <?php foreach ($bedenler as $b): ?>
                            <option value="<?= htmlspecialchars($b['BedenAdi']) ?>" 
                                    <?= $urun['BedenAdi'] == $b['BedenAdi'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($b['BedenAdi']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group-inline">
                    <label>Renk</label>
                    <select name="renk" class="select-renk">
                        <?php foreach ($renkler as $r): ?>
                            <option value="<?= htmlspecialchars($r['RenkAdi']) ?>"
                                    <?= $urun['RenkAdi'] == $r['RenkAdi'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($r['RenkAdi']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group-inline">
                    <label>Adet</label>
                    <div class="quantity-selector">
                        <button type="button" class="qty-btn minus">−</button>
                        <input type="number" name="miktar" value="1" min="1" max="<?= $urun['StokMiktari'] ?>" class="qty-input">
                        <button type="button" class="qty-btn plus">+</button>
                    </div>
                </div>
            </div>
            
            <button type="submit" name="add_to_cart" class="btn-add-to-cart-large">
                <i class="fas fa-shopping-cart"></i> Sepete Ekle
            </button>
        </form>
        <?php endif; ?>
        
        <div class="product-detail-specs">
            <h3>Ürün Bilgileri</h3>
            <table class="specs-table">
                <?php if ($urun['Barkod']): ?>
                <tr>
                    <td>Barkod</td>
                    <td><?= htmlspecialchars($urun['Barkod']) ?></td>
                </tr>
                <?php endif; ?>
                <?php if ($urun['KategoriAdi']): ?>
                <tr>
                    <td>Kategori</td>
                    <td><?= htmlspecialchars($urun['KategoriAdi']) ?></td>
                </tr>
                <?php endif; ?>
                <?php if ($urun['BedenAdi']): ?>
                <tr>
                    <td>Varsayılan Beden</td>
                    <td><?= htmlspecialchars($urun['BedenAdi']) ?></td>
                </tr>
                <?php endif; ?>
                <?php if ($urun['RenkAdi']): ?>
                <tr>
                    <td>Varsayılan Renk</td>
                    <td><?= htmlspecialchars($urun['RenkAdi']) ?></td>
                </tr>
                <?php endif; ?>
                <?php if ($urun['TedarikciAdi']): ?>
                <tr>
                    <td>Tedarikçi</td>
                    <td><?= htmlspecialchars($urun['TedarikciAdi']) ?></td>
                </tr>
                <?php endif; ?>
            </table>
        </div>
    </div>
</div>

<script>
// Adet seçici
document.querySelectorAll('.qty-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const input = this.parentElement.querySelector('.qty-input');
        let value = parseInt(input.value) || 1;
        const max = parseInt(input.max) || 999;
        
        if (this.classList.contains('minus')) {
            if (value > 1) input.value = value - 1;
        } else {
            if (value < max) input.value = value + 1;
        }
    });
});
</script>

<?php include __DIR__ . '/partials/footer.php'; ?>

