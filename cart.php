<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
// Giriş zorunlu değil - misafir kullanıcılar da sepeti görebilir

$pageTitle = 'Sepetim - Esa Butik';
$user = $_SESSION['user'] ?? null;
$message = '';
$messageType = '';

// Sepet işlemleri
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Miktarı güncelle
    if (isset($_POST['update_quantity'])) {
        $urunID = (int)$_POST['urun_id'];
        $newQty = (int)$_POST['quantity'];
        
        foreach ($_SESSION['cart'] as $key => &$item) {
            if ($item['urun_id'] == $urunID) {
                if ($newQty <= 0) {
                    unset($_SESSION['cart'][$key]);
                    $_SESSION['cart'] = array_values($_SESSION['cart']);
                } else {
                    $item['miktar'] = $newQty;
                }
                break;
            }
        }
    }
    
    // Ürünü sepetten kaldır
    if (isset($_POST['remove_item'])) {
        $urunID = (int)$_POST['urun_id'];
        foreach ($_SESSION['cart'] as $key => $item) {
            if ($item['urun_id'] == $urunID) {
                unset($_SESSION['cart'][$key]);
                $_SESSION['cart'] = array_values($_SESSION['cart']);
                break;
            }
        }
    }
    
    // Sepeti boşalt
    if (isset($_POST['clear_cart'])) {
        $_SESSION['cart'] = [];
    }
    
    // Satışı tamamla
    if (isset($_POST['complete_sale'])) {
        // Satış için giriş zorunlu
        if (!isLoggedIn()) {
            $_SESSION['redirect_after_login'] = 'cart.php';
            header("Location: register.php?message=Satış yapmak için lütfen kayıt olun veya giriş yapın");
            exit;
        }
        
        $cart = $_SESSION['cart'] ?? [];
        
        if (empty($cart)) {
            $message = 'Sepetiniz boş!';
            $messageType = 'danger';
        } else {
            $toplamTutar = 0;
            foreach ($cart as $item) {
                $toplamTutar += $item['fiyat'] * $item['miktar'];
            }
            
            // İndirim sadece yöneticiler için
            $indirim = 0;
            if (hasRole('Yönetici')) {
                $indirim = (float)($_POST['indirim'] ?? 0);
            }
            
            // Stok kontrolü
            $stokHatasi = false;
            foreach ($cart as $item) {
                $sqlStok = "SELECT ISNULL(s.Miktar, 0) AS StokMiktari FROM Stoklar s WHERE s.UrunID = ?";
                $stmtStok = db_query($conn, $sqlStok, [$item['urun_id']]);
                $rowStok = sqlsrv_fetch_array($stmtStok, SQLSRV_FETCH_ASSOC);
                sqlsrv_free_stmt($stmtStok);
                
                if (!$rowStok || $rowStok['StokMiktari'] < $item['miktar']) {
                    $message = $item['urun_adi'] . ' için yeterli stok yok!';
                    $messageType = 'danger';
                    $stokHatasi = true;
                    break;
                }
            }
            
            if (!$stokHatasi) {
                // Satış kaydı oluştur (OUTPUT ile ID al)
                // Müşteri ID'si: Eğer kullanıcı müşteri rolündeyse KullaniciID, değilse NULL
                $musteriID = null;
                $kasiyerID = null;
                
                if (isset($user['RolAdi'])) {
                    $rolAdi = strtolower($user['RolAdi']);
                    
                    if ($rolAdi === 'müşteri' || $rolAdi === 'musteri') {
                        // Müşteri kaydı artık Kullanicilar tablosunda tutuluyor
                        $musteriID = $user['KullaniciID'];
                        $kasiyerID = $user['KullaniciID']; // Müşteri kendi kasiyeri olarak kaydedilir
                    } elseif (in_array($rolAdi, ['kasiyer', 'yonetici'])) {
                        // Kasiyer veya yönetici satış yapıyorsa
                        $kasiyerID = $user['KullaniciID'];
                        // MusteriID NULL kalır (misafir satış)
                    }
                }
                
                // Eğer hala kasiyerID yoksa, sistem kullanıcısını kullan (admin)
                if (empty($kasiyerID)) {
                    $sqlAdmin = "SELECT TOP 1 KullaniciID FROM Kullanicilar WHERE RolID = 1"; // Yönetici rolü
                    $stmtAdmin = db_query($conn, $sqlAdmin);
                    $admin = sqlsrv_fetch_array($stmtAdmin, SQLSRV_FETCH_ASSOC);
                    sqlsrv_free_stmt($stmtAdmin);
                    $kasiyerID = $admin['KullaniciID'] ?? 1; // Varsayılan: 1
                }
                
                $sqlSatis = "INSERT INTO Satislar (MusteriID, KasiyerID, ToplamTutar, IndirimTutar)
                             OUTPUT INSERTED.SatisID
                             VALUES (?, ?, ?, ?)";
                $stmtSatis = sqlsrv_query($conn, $sqlSatis, [$musteriID, $kasiyerID, $toplamTutar, $indirim]);
                
                if ($stmtSatis === false) {
                    $errors = sqlsrv_errors();
                    $errorMsg = 'Satış kaydı oluşturulamadı!';
                    if ($errors) {
                        // Geliştirme ortamında detaylı hata göster
                        $errorMsg .= ' Hata: ' . $errors[0]['message'];
                    }
                    $message = $errorMsg;
                    $messageType = 'danger';
                } else {
                    $row = sqlsrv_fetch_array($stmtSatis, SQLSRV_FETCH_ASSOC);
                    $satisID = $row['SatisID'] ?? null;
                    sqlsrv_free_stmt($stmtSatis);
                }
                
                if (!empty($satisID)) {
                    // Her ürün için detay ve stok güncelle
                    foreach ($cart as $item) {
                        // Satış detayı
                        $sqlDetay = "INSERT INTO SatisDetaylari (SatisID, UrunID, Miktar, BirimFiyat)
                                     VALUES (?, ?, ?, ?)";
                        sqlsrv_query($conn, $sqlDetay, [$satisID, $item['urun_id'], $item['miktar'], $item['fiyat']]);
                        
                        // Stok düş
                        $sqlStokUpdate = "UPDATE Stoklar SET Miktar = Miktar - ? WHERE UrunID = ?";
                        sqlsrv_query($conn, $sqlStokUpdate, [$item['miktar'], $item['urun_id']]);
                        
                        // Stok hareketi (SATIS = 1)
                        $kullaniciIDHareket = $user['KullaniciID'] ?? null;
                        $sqlHareket = "INSERT INTO StokHareketleri (UrunID, Miktar, HareketTuruID, KullaniciID, Aciklama)
                                       VALUES (?, ?, 1, ?, ?)";
                        sqlsrv_query($conn, $sqlHareket, [$item['urun_id'], -$item['miktar'], $kullaniciIDHareket, 'Satış #' . $satisID]);
                    }
                    
                    // Sepeti temizle
                    $_SESSION['cart'] = [];
                    
                    $netTutar = $toplamTutar - $indirim;
                    $message = 'Satış başarıyla tamamlandı! Fiş No: #' . $satisID . ' - Toplam: ₺' . number_format($netTutar, 2, ',', '.');
                    $messageType = 'success';
                }
            }
        }
    }
}

$cart = $_SESSION['cart'] ?? [];
$toplamTutar = 0;
foreach ($cart as $item) {
    $toplamTutar += $item['fiyat'] * $item['miktar'];
}
?>
<?php include __DIR__ . '/partials/header.php'; ?>

<div class="breadcrumb">
    <a href="dashboard.php">Anasayfa</a> / <span>SEPETİM</span>
</div>

<div class="container">
    <h1 class="page-title">Sepetim</h1>
    
    <?php if ($message): ?>
        <div class="alert alert-<?= $messageType ?>"><?= $message ?></div>
    <?php endif; ?>
    
    <?php if (!isLoggedIn()): ?>
        <div class="alert alert-warning">
            <strong><i class="fas fa-exclamation-triangle"></i> Satış yapmak için kayıt olmanız gerekiyor!</strong>
            <p style="margin: 10px 0 0 0;">Sepetinizdeki ürünleri satın almak için lütfen <a href="register.php" style="color: #856404; font-weight: 600; text-decoration: underline;">kayıt olun</a> veya <a href="login.php" style="color: #856404; font-weight: 600; text-decoration: underline;">giriş yapın</a>.</p>
        </div>
    <?php endif; ?>
    
    <?php if (empty($cart)): ?>
        <div class="cart-empty">
            <div class="cart-empty-icon"><i class="fas fa-shopping-cart"></i></div>
            <h3>Sepetiniz Boş</h3>
            <p>Alışverişe başlamak için ürünleri inceleyin.</p>
            <a href="products.php" class="btn btn-primary" style="margin-top: 20px;">Ürünlere Git</a>
        </div>
    <?php else: ?>
        <div class="cart-container">
            <div class="cart-items">
                <?php foreach ($cart as $item): ?>
                    <div class="cart-item">
                        <div class="cart-item-image">
                            <?php if (!empty($item['gorsel'])): ?>
                                <img src="<?= htmlspecialchars($item['gorsel']) ?>" alt="<?= htmlspecialchars($item['urun_adi']) ?>">
                            <?php else: ?>
                                <i class="fas fa-tshirt" style="font-size: 2rem; color: #ccc;"></i>
                            <?php endif; ?>
                        </div>
                        <div class="cart-item-info">
                            <div class="cart-item-name"><?= htmlspecialchars($item['urun_adi']) ?></div>
                            <div class="cart-item-price">₺<?= number_format($item['fiyat'], 2, ',', '.') ?></div>
                            <div class="cart-item-quantity">
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="urun_id" value="<?= $item['urun_id'] ?>">
                                    <input type="hidden" name="quantity" value="<?= $item['miktar'] - 1 ?>">
                                    <button type="submit" name="update_quantity">−</button>
                                </form>
                                <span><?= $item['miktar'] ?></span>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="urun_id" value="<?= $item['urun_id'] ?>">
                                    <input type="hidden" name="quantity" value="<?= $item['miktar'] + 1 ?>">
                                    <button type="submit" name="update_quantity">+</button>
                                </form>
                            </div>
                        </div>
                        <div style="text-align: right;">
                            <div style="font-weight: 600; margin-bottom: 10px;">
                                ₺<?= number_format($item['fiyat'] * $item['miktar'], 2, ',', '.') ?>
                            </div>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="urun_id" value="<?= $item['urun_id'] ?>">
                                <button type="submit" name="remove_item" class="cart-item-remove" title="Kaldır">✕</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="cart-summary">
                <h3>Sipariş Özeti</h3>
                <div class="cart-summary-row">
                    <span>Ara Toplam</span>
                    <span>₺<?= number_format($toplamTutar, 2, ',', '.') ?></span>
                </div>
                <form method="POST" id="checkoutForm">
                    <?php if (isLoggedIn() && hasRole('Yönetici')): ?>
                    <div class="form-group" style="margin-top: 15px;">
                        <label>İndirim (₺)</label>
                        <input type="number" name="indirim" id="indirimInput" min="0" step="0.01" value="0" style="padding: 8px 12px;">
                    </div>
                    <?php else: ?>
                    <input type="hidden" name="indirim" value="0">
                    <?php endif; ?>
                    <div class="cart-summary-row total">
                        <span>Toplam</span>
                        <span id="netToplam">₺<?= number_format($toplamTutar, 2, ',', '.') ?></span>
                    </div>
                    <?php if (isLoggedIn()): ?>
                        <a href="payment.php" class="btn btn-primary btn-block" style="margin-top: 20px; text-align: center; text-decoration: none; display: block;">
                            Ödemeye Geç
                        </a>
                    <?php else: ?>
                        <a href="register.php" class="btn btn-primary btn-block" style="margin-top: 20px; text-align: center; text-decoration: none; display: block;">
                            Satış İçin Kayıt Ol / Giriş Yap
                        </a>
                    <?php endif; ?>
                </form>
                <form method="POST" style="margin-top: 10px;">
                    <button type="submit" name="clear_cart" class="btn btn-outline btn-block">
                        Sepeti Boşalt
                    </button>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
// İndirim input sadece yöneticiler için
const indirimInput = document.getElementById('indirimInput');
if (indirimInput) {
    indirimInput.addEventListener('input', function() {
        const toplam = <?= $toplamTutar ?>;
        const indirim = parseFloat(this.value) || 0;
        const net = toplam - indirim;
        document.getElementById('netToplam').textContent = '₺' + net.toFixed(2).replace('.', ',');
    });
}
</script>

</body>
</html>

