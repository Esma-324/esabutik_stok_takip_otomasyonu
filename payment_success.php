<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Ödeme Başarılı - Esa Butik';
$user = $_SESSION['user'] ?? null;

// Başarı bilgilerini kontrol et
if (!isset($_SESSION['payment_success'])) {
    header("Location: cart.php");
    exit;
}

$successData = $_SESSION['payment_success'];
$satisID = $successData['satis_id'];
$toplamTutar = $successData['toplam_tutar'];
$tarih = $successData['tarih'];

// Session'dan temizle (bir kez gösterildikten sonra)
unset($_SESSION['payment_success']);
?>
<?php include __DIR__ . '/partials/header.php'; ?>

<div class="breadcrumb">
    <a href="dashboard.php">Anasayfa</a> / <span>ÖDEME BAŞARILI</span>
</div>

<div class="container">
    <div class="payment-success-container">
        <div class="payment-success-icon">
            <div class="success-checkmark">
                <svg class="checkmark" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 52 52">
                    <circle class="checkmark-circle" cx="26" cy="26" r="25" fill="none"/>
                    <path class="checkmark-check" fill="none" d="M14.1 27.2l7.1 7.2 16.7-16.8"/>
                </svg>
            </div>
        </div>
        
        <h1 class="payment-success-title">Ödeme Başarıyla Tamamlandı!</h1>
        
        <p class="payment-success-message">
            Siparişiniz başarıyla alındı. En kısa sürede hazırlanacak ve size ulaştırılacaktır.
        </p>
        
        <div class="payment-success-details">
            <div class="success-detail-item">
                <span class="detail-label">Sipariş No:</span>
                <span class="detail-value">#<?= htmlspecialchars($satisID) ?></span>
            </div>
            <div class="success-detail-item">
                <span class="detail-label">Toplam Tutar:</span>
                <span class="detail-value">₺<?= number_format($toplamTutar, 2, ',', '.') ?></span>
            </div>
            <div class="success-detail-item">
                <span class="detail-label">Tarih:</span>
                <span class="detail-value"><?= htmlspecialchars($tarih) ?></span>
            </div>
        </div>
        
        <div class="payment-success-actions">
            <a href="products.php" class="btn btn-outline">
                <i class="fas fa-shopping-bag"></i> Alışverişe Devam Et
            </a>
            <?php if (file_exists(__DIR__ . '/invoice.php')): ?>
                <a href="invoice.php?satis_id=<?= $satisID ?>" class="btn btn-primary">
                    <i class="fas fa-file-invoice"></i> Faturayı Görüntüle
                </a>
            <?php endif; ?>
            <a href="dashboard.php" class="btn btn-primary">
                <i class="fas fa-home"></i> Ana Sayfaya Dön
            </a>
        </div>
    </div>
</div>

<style>
.payment-success-container {
    max-width: 600px;
    margin: 60px auto;
    text-align: center;
    background: #fff;
    border-radius: 12px;
    padding: 50px 40px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
}

.payment-success-icon {
    margin-bottom: 30px;
    display: flex;
    justify-content: center;
    align-items: center;
}

.success-checkmark {
    width: 100px;
    height: 100px;
    margin: 0 auto;
}

.checkmark {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    display: block;
    stroke-width: 3;
    stroke: #4caf50;
    stroke-miterlimit: 10;
    box-shadow: 0 0 0 rgba(76, 175, 80, 0.4);
    animation: scale 0.3s ease-in-out 0.9s both, fill 0.4s ease-in-out 0.4s forwards;
}

.checkmark-circle {
    stroke-dasharray: 166;
    stroke-dashoffset: 166;
    stroke-width: 3;
    stroke-miterlimit: 10;
    stroke: #4caf50;
    fill: none;
    animation: stroke 0.6s cubic-bezier(0.65, 0, 0.45, 1) forwards;
}

.checkmark-check {
    transform-origin: 50% 50%;
    stroke-dasharray: 48;
    stroke-dashoffset: 48;
    stroke: #4caf50;
    stroke-width: 3;
    stroke-linecap: round;
    stroke-linejoin: round;
    animation: stroke 0.3s cubic-bezier(0.65, 0, 0.45, 1) 0.8s forwards;
}

@keyframes stroke {
    100% {
        stroke-dashoffset: 0;
    }
}

@keyframes scale {
    0%, 100% {
        transform: none;
    }
    50% {
        transform: scale3d(1.1, 1.1, 1);
    }
}

@keyframes fill {
    0% {
        box-shadow: 0 0 0 rgba(76, 175, 80, 0.4);
    }
    100% {
        box-shadow: 0 0 0 30px rgba(76, 175, 80, 0);
    }
}

.payment-success-title {
    font-size: 2rem;
    color: #1a1a1a;
    margin-bottom: 15px;
    font-weight: 600;
}

.payment-success-message {
    font-size: 1.1rem;
    color: #666;
    margin-bottom: 40px;
    line-height: 1.6;
}

.payment-success-details {
    background: #f8f8f8;
    border-radius: 8px;
    padding: 25px;
    margin-bottom: 40px;
    text-align: left;
}

.success-detail-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 0;
    border-bottom: 1px solid #eee;
}

.success-detail-item:last-child {
    border-bottom: none;
}

.detail-label {
    font-weight: 500;
    color: #666;
    font-size: 0.95rem;
}

.detail-value {
    font-weight: 600;
    color: #1a1a1a;
    font-size: 1.1rem;
}

.payment-success-actions {
    display: flex;
    gap: 15px;
    justify-content: center;
    flex-wrap: wrap;
}

.payment-success-actions .btn {
    padding: 12px 24px;
    font-size: 1rem;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
}

@media (max-width: 768px) {
    .payment-success-container {
        margin: 30px auto;
        padding: 40px 25px;
    }
    
    .payment-success-title {
        font-size: 1.5rem;
    }
    
    .payment-success-actions {
        flex-direction: column;
    }
    
    .payment-success-actions .btn {
        width: 100%;
        justify-content: center;
    }
}
</style>

<?php include __DIR__ . '/partials/footer.php'; ?>

