<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Ödeme - Esa Butik';
$user = $_SESSION['user'] ?? null;
$message = '';
$messageType = '';

// Giriş kontrolü
if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = 'payment.php';
    header("Location: register.php?message=Ödeme yapmak için lütfen kayıt olun veya giriş yapın");
    exit;
}

$cart = $_SESSION['cart'] ?? [];

// Sepet boşsa sepet sayfasına yönlendir
if (empty($cart)) {
    header("Location: cart.php?message=Sepetiniz boş!");
    exit;
}

// Toplam tutarı hesapla
$toplamTutar = 0;
foreach ($cart as $item) {
    $toplamTutar += $item['fiyat'] * $item['miktar'];
}

// İndirim sadece yöneticiler için
$indirim = 0;
if (hasRole('Yönetici')) {
    $indirim = (float)($_POST['indirim'] ?? 0);
}

$netTutar = $toplamTutar - $indirim;

// Ödeme işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['process_payment'])) {
    // Kart bilgileri kontrolü (test modu)
    $kartNo = preg_replace('/\s+/', '', $_POST['kart_no'] ?? '');
    $kartAdi = trim($_POST['kart_adi'] ?? '');
    $sonKullanim = trim($_POST['son_kullanim'] ?? '');
    $cvv = trim($_POST['cvv'] ?? '');
    
    // Basit validasyon
    if (empty($kartNo) || strlen($kartNo) < 13 || strlen($kartNo) > 19) {
        $message = 'Geçerli bir kart numarası giriniz!';
        $messageType = 'danger';
    } elseif (empty($kartAdi)) {
        $message = 'Kart üzerindeki isim gereklidir!';
        $messageType = 'danger';
    } elseif (empty($sonKullanim) || !preg_match('/^\d{2}\/\d{2}$/', $sonKullanim)) {
        $message = 'Geçerli bir son kullanım tarihi giriniz! (AA/YY)';
        $messageType = 'danger';
    } elseif (empty($cvv) || strlen($cvv) < 3 || strlen($cvv) > 4) {
        $message = 'Geçerli bir CVV kodu giriniz!';
        $messageType = 'danger';
    } else {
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
            // Satış kaydı oluştur
            $musteriID = null;
            $kasiyerID = null;
            
            if (isset($user['RolAdi'])) {
                $rolAdi = strtolower($user['RolAdi']);
                
                if ($rolAdi === 'müşteri' || $rolAdi === 'musteri') {
                    // Müşteri bilgisi Kullanicilar tablosundan alınır
                    $musteriID = $user['KullaniciID'];
                    $kasiyerID = $user['KullaniciID'];
                } elseif (in_array($rolAdi, ['kasiyer', 'yonetici'])) {
                    $kasiyerID = $user['KullaniciID'];
                }
            }
            
            if (empty($kasiyerID)) {
                $sqlAdmin = "SELECT TOP 1 KullaniciID FROM Kullanicilar WHERE RolID = 1";
                $stmtAdmin = db_query($conn, $sqlAdmin);
                $admin = sqlsrv_fetch_array($stmtAdmin, SQLSRV_FETCH_ASSOC);
                sqlsrv_free_stmt($stmtAdmin);
                $kasiyerID = $admin['KullaniciID'] ?? 1;
            }
            
            // İndirim güncelle
            if (hasRole('Yönetici')) {
                $indirim = (float)($_POST['indirim'] ?? 0);
            }
            $netTutar = $toplamTutar - $indirim;
            
            $sqlSatis = "INSERT INTO Satislar (MusteriID, KasiyerID, ToplamTutar, IndirimTutar)
                         OUTPUT INSERTED.SatisID
                         VALUES (?, ?, ?, ?)";
            $stmtSatis = sqlsrv_query($conn, $sqlSatis, [$musteriID, $kasiyerID, $netTutar, $indirim]);
            
            if ($stmtSatis === false) {
                $errors = sqlsrv_errors();
                $errorMsg = 'Satış kaydı oluşturulamadı!';
                if ($errors) {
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
                    
                    // Stok hareketi
                    $kullaniciIDHareket = $user['KullaniciID'] ?? null;
                    $sqlHareket = "INSERT INTO StokHareketleri (UrunID, Miktar, HareketTuruID, KullaniciID, Aciklama)
                                   VALUES (?, ?, 1, ?, ?)";
                    sqlsrv_query($conn, $sqlHareket, [$item['urun_id'], -$item['miktar'], $kullaniciIDHareket, 'Satış #' . $satisID]);
                }
                
                // Sepeti temizle
                $_SESSION['cart'] = [];
                
                // Başarı bilgilerini session'a kaydet
                $_SESSION['payment_success'] = [
                    'satis_id' => $satisID,
                    'toplam_tutar' => $netTutar,
                    'tarih' => date('d.m.Y H:i')
                ];
                
                // Başarı sayfasına yönlendir
                header("Location: payment_success.php");
                exit;
            }
        }
    }
}
?>
<?php include __DIR__ . '/partials/header.php'; ?>

<div class="breadcrumb">
    <a href="dashboard.php">Anasayfa</a> / <a href="cart.php">Sepetim</a> / <span>ÖDEME</span>
</div>

<div class="container">
    <h1 class="page-title">Ödeme</h1>
    
    <?php if ($message): ?>
        <div class="alert alert-<?= $messageType ?>"><?= $message ?></div>
    <?php endif; ?>
    
    <div class="payment-container">
        <div class="payment-left">
            <div class="payment-summary">
                <h3>Sipariş Özeti</h3>
                <div class="order-items">
                    <?php foreach ($cart as $item): ?>
                        <div class="order-item">
                            <div class="order-item-info">
                                <span class="order-item-name"><?= htmlspecialchars($item['urun_adi']) ?></span>
                                <span class="order-item-qty">x<?= $item['miktar'] ?></span>
                            </div>
                            <span class="order-item-price">₺<?= number_format($item['fiyat'] * $item['miktar'], 2, ',', '.') ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="order-totals">
                    <div class="order-total-row">
                        <span>Ara Toplam</span>
                        <span>₺<?= number_format($toplamTutar, 2, ',', '.') ?></span>
                    </div>
                    <?php if (hasRole('Yönetici')): ?>
                    <div class="order-total-row">
                        <label for="indirimInput">İndirim (₺)</label>
                        <input type="number" name="indirim" id="indirimInput" min="0" step="0.01" value="<?= $indirim ?>" style="width: 120px; padding: 5px;">
                    </div>
                    <?php else: ?>
                    <input type="hidden" name="indirim" id="indirimInput" value="0">
                    <?php endif; ?>
                    <div class="order-total-row total">
                        <span>Toplam</span>
                        <span id="netToplam">₺<?= number_format($netTutar, 2, ',', '.') ?></span>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="payment-right">
            <div class="payment-form-wrapper">
                <h3>Kart Bilgileri</h3>
                
                <!-- Kart Önizleme -->
                <div class="card-preview" id="cardPreview">
                    <div class="card-preview-front">
                        <div class="card-preview-chip"></div>
                        <div class="card-preview-number" id="previewCardNumber">#### #### #### ####</div>
                        <div class="card-preview-info">
                            <div class="card-preview-name" id="previewCardName">KART SAHİBİ</div>
                            <div class="card-preview-expiry" id="previewCardExpiry">MM/YY</div>
                        </div>
                    </div>
                    <div class="card-preview-back">
                        <div class="card-preview-strip"></div>
                        <div class="card-preview-cvv">
                            <span>CVV</span>
                            <span id="previewCardCvv">###</span>
                        </div>
                    </div>
                </div>
                
                <!-- Ödeme Formu -->
                <form method="POST" id="paymentForm" class="payment-form">
                    <div class="form-group">
                        <label>Kart Numarası *</label>
                        <input type="text" 
                               name="kart_no" 
                               id="kartNo" 
                               placeholder="1234 5678 9012 3456" 
                               maxlength="19"
                               required
                               autocomplete="cc-number">
                        <small class="form-help">Test kartı: 4111 1111 1111 1111</small>
                    </div>
                    
                    <div class="form-group">
                        <label>Kart Üzerindeki İsim *</label>
                        <input type="text" 
                               name="kart_adi" 
                               id="kartAdi" 
                               placeholder="AD SOYAD" 
                               required
                               autocomplete="cc-name">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Son Kullanım Tarihi *</label>
                            <input type="text" 
                                   name="son_kullanim" 
                                   id="sonKullanim" 
                                   placeholder="MM/YY" 
                                   maxlength="5"
                                   required
                                   autocomplete="cc-exp">
                        </div>
                        
                        <div class="form-group">
                            <label>CVV *</label>
                            <input type="text" 
                                   name="cvv" 
                                   id="cvv" 
                                   placeholder="123" 
                                   maxlength="4"
                                   required
                                   autocomplete="cc-csc">
                        </div>
                    </div>
                    
                    <input type="hidden" name="indirim" id="hiddenIndirim" value="<?= $indirim ?>">
                    
                    <div class="payment-actions">
                        <a href="cart.php" class="btn btn-outline">Geri Dön</a>
                        <button type="submit" name="process_payment" class="btn btn-primary">
                            <i class="fas fa-lock"></i> Ödemeyi Tamamla
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
.payment-container {
    display: grid;
    grid-template-columns: 1fr 1.2fr;
    gap: 30px;
    margin-top: 30px;
}

.payment-summary {
    background: #fff;
    border-radius: 8px;
    padding: 25px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.payment-summary h3 {
    margin-bottom: 20px;
    font-size: 1.3rem;
    color: #1a1a1a;
}

.order-items {
    margin-bottom: 20px;
    padding-bottom: 20px;
    border-bottom: 1px solid #eee;
}

.order-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
}

.order-item-info {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.order-item-name {
    font-weight: 500;
    color: #333;
}

.order-item-qty {
    font-size: 0.9rem;
    color: #666;
}

.order-item-price {
    font-weight: 600;
    color: #1a1a1a;
}

.order-totals {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.order-total-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.order-total-row.total {
    padding-top: 15px;
    border-top: 2px solid #1a1a1a;
    font-size: 1.2rem;
    font-weight: 700;
}

.payment-form-wrapper {
    background: #fff;
    border-radius: 8px;
    padding: 30px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.payment-form-wrapper h3 {
    margin-bottom: 25px;
    font-size: 1.3rem;
    color: #1a1a1a;
}

/* Kart Önizleme */
.card-preview {
    margin-bottom: 30px;
    position: relative;
    height: 200px;
}

.card-preview-front,
.card-preview-back {
    width: 100%;
    height: 200px;
    border-radius: 12px;
    padding: 25px;
    background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 100%);
    color: #fff;
    position: absolute;
    top: 0;
    left: 0;
    box-shadow: 0 8px 24px rgba(0,0,0,0.15);
    transition: all 0.4s ease;
    display: flex;
    flex-direction: column;
    backface-visibility: hidden;
}

.card-preview-back {
    background: linear-gradient(135deg, #2d2d2d 0%, #1a1a1a 100%);
    opacity: 0;
    transform: rotateY(180deg);
    pointer-events: none;
}

.card-preview.show-back .card-preview-front {
    opacity: 0;
    transform: rotateY(-180deg);
}

.card-preview.show-back .card-preview-back {
    opacity: 1;
    transform: rotateY(0deg);
    pointer-events: auto;
}

.card-preview-chip {
    width: 50px;
    height: 40px;
    background: linear-gradient(135deg, #d4af37 0%, #f4d03f 100%);
    border-radius: 6px;
    margin-bottom: 20px;
    position: relative;
}

.card-preview-chip::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 30px;
    height: 25px;
    background: rgba(0,0,0,0.1);
    border-radius: 4px;
}

.card-preview-number {
    font-size: 1.5rem;
    font-weight: 600;
    letter-spacing: 3px;
    margin-bottom: 25px;
    font-family: 'Courier New', monospace;
}

.card-preview-info {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    margin-top: auto;
}

.card-preview-name {
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 1px;
    max-width: 200px;
    overflow: hidden;
    text-overflow: ellipsis;
}

.card-preview-expiry {
    font-size: 0.9rem;
    letter-spacing: 2px;
}

.card-preview-strip {
    width: 100%;
    height: 40px;
    background: #000;
    margin-top: 20px;
    margin-bottom: 20px;
}

.card-preview-cvv {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #fff;
    color: #000;
    padding: 8px 15px;
    border-radius: 4px;
    font-weight: 600;
    font-size: 0.9rem;
    margin-top: auto;
}

.card-preview-front {
    justify-content: space-between;
}

.card-preview-back {
    justify-content: flex-start;
}

.card-preview-cvv span:last-child {
    font-family: 'Courier New', monospace;
    letter-spacing: 2px;
}

.payment-form {
    margin-top: 30px;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
    color: #333;
}

.form-group input {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #ddd;
    border-radius: 6px;
    font-size: 1rem;
    transition: border-color 0.3s;
}

.form-group input:focus {
    outline: none;
    border-color: #667eea;
}

.form-help {
    display: block;
    margin-top: 5px;
    font-size: 0.85rem;
    color: #666;
}

.payment-actions {
    display: flex;
    gap: 15px;
    margin-top: 30px;
}

.payment-actions .btn {
    flex: 1;
    padding: 14px;
    font-size: 1rem;
    font-weight: 600;
}

@media (max-width: 968px) {
    .payment-container {
        grid-template-columns: 1fr;
    }
    
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .card-preview {
        height: auto;
    }
    
    .card-preview-front,
    .card-preview-back {
        position: relative;
        margin-bottom: 15px;
    }
    
    .card-preview.show-back .card-preview-front {
        display: none;
    }
    
    .card-preview.show-back .card-preview-back {
        display: flex;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const kartNoInput = document.getElementById('kartNo');
    const kartAdiInput = document.getElementById('kartAdi');
    const sonKullanimInput = document.getElementById('sonKullanim');
    const cvvInput = document.getElementById('cvv');
    const indirimInput = document.getElementById('indirimInput');
    const hiddenIndirim = document.getElementById('hiddenIndirim');
    
    const previewCardNumber = document.getElementById('previewCardNumber');
    const previewCardName = document.getElementById('previewCardName');
    const previewCardExpiry = document.getElementById('previewCardExpiry');
    const previewCardCvv = document.getElementById('previewCardCvv');
    
    // Kart numarası formatla ve önizle
    kartNoInput.addEventListener('input', function(e) {
        let value = e.target.value.replace(/\s/g, '').replace(/\D/g, '');
        let formatted = value.match(/.{1,4}/g)?.join(' ') || value;
        if (formatted.length > 19) formatted = formatted.substring(0, 19);
        e.target.value = formatted;
        
        // Önizleme güncelle
        let displayValue = formatted;
        while (displayValue.length < 19) {
            displayValue += ' ####';
        }
        previewCardNumber.textContent = displayValue.substring(0, 19) || '#### #### #### ####';
    });
    
    // Kart adı önizle
    kartAdiInput.addEventListener('input', function(e) {
        let value = e.target.value.toUpperCase() || 'KART SAHİBİ';
        previewCardName.textContent = value.substring(0, 20) || 'KART SAHİBİ';
    });
    
    // Son kullanım tarihi formatla ve önizle
    sonKullanimInput.addEventListener('input', function(e) {
        let value = e.target.value.replace(/\D/g, '');
        if (value.length >= 2) {
            value = value.substring(0, 2) + '/' + value.substring(2, 4);
        }
        e.target.value = value;
        previewCardExpiry.textContent = value || 'MM/YY';
    });
    
    // CVV önizle ve kart çevir
    const cardPreview = document.getElementById('cardPreview');
    
    cvvInput.addEventListener('input', function(e) {
        let value = e.target.value.replace(/\D/g, '').substring(0, 4);
        e.target.value = value;
        previewCardCvv.textContent = value || '###';
    });
    
    // CVV'ye focus olduğunda arka yüzü göster
    cvvInput.addEventListener('focus', function() {
        cardPreview.classList.add('show-back');
    });
    
    // CVV'den blur olduğunda ön yüze dön
    cvvInput.addEventListener('blur', function() {
        cardPreview.classList.remove('show-back');
    });
    
    // İndirim hesapla
    if (indirimInput) {
        indirimInput.addEventListener('input', function() {
            const toplam = <?= $toplamTutar ?>;
            const indirim = parseFloat(this.value) || 0;
            const net = Math.max(0, toplam - indirim);
            document.getElementById('netToplam').textContent = '₺' + net.toFixed(2).replace('.', ',');
            if (hiddenIndirim) {
                hiddenIndirim.value = indirim;
            }
        });
    }
    
    // Form gönderiminde kart numarasını temizle (boşlukları kaldır)
    document.getElementById('paymentForm').addEventListener('submit', function(e) {
        if (kartNoInput) {
            kartNoInput.value = kartNoInput.value.replace(/\s/g, '');
        }
    });
});
</script>

<?php include __DIR__ . '/partials/footer.php'; ?>

