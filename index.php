<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

// Giriş zorunlu değil - misafir kullanıcılar da görebilir

$pageTitle = 'İndirimli Ürünler - Esa Butik';

// Sepete ekleme işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $urunID = (int)$_POST['urun_id'];
    $urunAdi = $_POST['urun_adi'];
    $fiyat = (float)$_POST['fiyat'];
    $gorsel = $_POST['gorsel'] ?? '';
    $beden = $_POST['beden'] ?? '';
    $renk = $_POST['renk'] ?? '';
    $miktar = (int)($_POST['miktar'] ?? 1);
    
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    // Benzersiz key oluştur (ürün + beden + renk kombinasyonu)
    $cartKey = $urunID . '_' . $beden . '_' . $renk;
    
    // Aynı kombinasyon sepette var mı?
    $found = false;
    foreach ($_SESSION['cart'] as &$item) {
        if (isset($item['cart_key']) && $item['cart_key'] == $cartKey) {
            $item['miktar'] += $miktar;
            $found = true;
            break;
        } elseif (!isset($item['cart_key']) && $item['urun_id'] == $urunID) {
            // Eski format (beden/renk yok) - güncelle
            $item['cart_key'] = $cartKey;
            $item['beden'] = $beden;
            $item['renk'] = $renk;
            $item['miktar'] += $miktar;
            $found = true;
            break;
        }
    }
    
    if (!$found) {
        $_SESSION['cart'][] = [
            'cart_key' => $cartKey,
            'urun_id' => $urunID,
            'urun_adi' => $urunAdi,
            'beden' => $beden,
            'renk' => $renk,
            'fiyat' => $fiyat,
            'gorsel' => $gorsel,
            'miktar' => $miktar
        ];
    }
    
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'cartCount' => array_sum(array_column($_SESSION['cart'], 'miktar'))]);
        exit;
    }
}

// İndirimli ürünleri çek (rastgele 8 ürün - 2 sayfa için 4'er ürün)
$sql = "SELECT TOP 8 u.UrunID, u.UrunAdi, u.AlisFiyati, u.SatisFiyati, u.GorselYolu, k.KategoriAdi, b.BedenAdi, r.RenkAdi
        FROM Urunler u
        LEFT JOIN Kategoriler k ON k.KategoriID = u.KategoriID
        LEFT JOIN Bedenler b ON b.BedenID = u.BedenID
        LEFT JOIN Renkler r ON r.RenkID = u.RenkID
        LEFT JOIN Stoklar s ON s.UrunID = u.UrunID
        WHERE u.Aktif = 1 AND ISNULL(s.Miktar, 0) > 0
        ORDER BY NEWID()";
$stmt = db_query($conn, $sql);
$products = db_fetch_all($stmt);

// Tüm bedenler ve renkler
$allBedenler = db_fetch_all(db_query($conn, "SELECT BedenID, BedenAdi FROM Bedenler ORDER BY BedenID"));
$allRenkler = db_fetch_all(db_query($conn, "SELECT RenkID, RenkAdi FROM Renkler ORDER BY RenkAdi"));

// 4'erli gruplara ayır (her slide için)
$slides = array_chunk($products, 4);
$totalSlides = count($slides);

// İndirim oranı hesapla
$discountRates = [20, 25, 30, 35, 40];
$colors = ['#e8b4b8', '#d4a5a5', '#c9ada7', '#b5838d'];

// Dinamik indirim kampanya adları
$kampanyaAdlari = [
    'EFSANE KASIM',
    'MEGA İNDİRİM',
    'SÜPER FIRSAT',
    'BÜYÜK FIRSAT',
    'MEGA FIRSAT',
    'SÜPER İNDİRİM',
    'BÜYÜK İNDİRİM',
    'KAZANÇLI GÜNLER',
    'MEGA KAMPANYA',
    'SÜPER KAMPANYA',
    'BÜYÜK KAMPANYA',
    'ÖZEL FIRSAT',
    'MEGA ÖZEL',
    'SÜPER ÖZEL',
    'BÜYÜK ÖZEL'
];
$seciliKampanya = $kampanyaAdlari[array_rand($kampanyaAdlari)];
?>
<?php include __DIR__ . '/partials/header.php'; ?>

<!-- İNDİRİM BANNER -->
<div class="promo-banner">
    <div class="promo-content">
        <div class="promo-title">
            <h1><?= $seciliKampanya ?></h1>
        </div>
        
        <!-- COUNTDOWN -->
        <div class="countdown-compact" style="display: flex; flex-direction: row; justify-content: center; align-items: flex-start; gap: 20px;">
            <div class="countdown-item" style="display: flex; flex-direction: column; align-items: center;">
                <span class="countdown-value" id="hours">00</span>
                <span class="countdown-label">Saat</span>
            </div>
            <div class="countdown-item" style="display: flex; flex-direction: column; align-items: center;">
                <span class="countdown-value" id="minutes">46</span>
                <span class="countdown-label">Dakika</span>
            </div>
            <div class="countdown-item" style="display: flex; flex-direction: column; align-items: center;">
                <span class="countdown-value" id="seconds">05</span>
                <span class="countdown-label">Saniye</span>
            </div>
        </div>
        
        <!-- SLIDER -->
        <div class="slider-container">
            <button class="slider-arrow slider-prev" onclick="changeSlide(-1)"><i class="fas fa-chevron-left"></i></button>
            
            <div class="slider-wrapper" id="sliderWrapper">
                <?php foreach ($slides as $slideIndex => $slideProducts): ?>
                    <div class="slider-slide <?= $slideIndex === 0 ? 'active' : '' ?>" data-slide="<?= $slideIndex ?>">
                        <div class="promo-grid">
                            <?php 
                            $i = 0;
                            foreach ($slideProducts as $p): 
                                $discount = $discountRates[array_rand($discountRates)];
                                $oldPrice = $p['SatisFiyati'] / (1 - $discount/100);
                            ?>
                                <div class="promo-card">
                                    <a href="product_detail.php?id=<?= $p['UrunID'] ?>" class="promo-card-link">
                                        <span class="promo-badge">%<?= $discount ?></span>
                                        <div class="promo-card-image">
                                            <?php if (!empty($p['GorselYolu'])): ?>
                                                <img src="<?= htmlspecialchars($p['GorselYolu']) ?>" alt="<?= htmlspecialchars($p['UrunAdi']) ?>">
                                            <?php else: ?>
                                                <i class="fas fa-tshirt" style="font-size: 3rem; color: #ccc;"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div class="promo-card-info">
                                            <h3><?= htmlspecialchars($p['KategoriAdi'] ?? 'Ürün') ?></h3>
                                            <div class="promo-card-price">
                                                <span class="current-price"><?= number_format($p['SatisFiyati'], 2, ',', '.') ?> TL</span>
                                                <span class="old-price"><?= number_format($oldPrice, 2, ',', '.') ?> TL</span>
                                            </div>
                                            <span class="promo-brand">Esa Butik</span>
                                        </div>
                                    </a>
                                    <button type="button" 
                                            class="promo-add-cart" 
                                            onclick="openSizeModal(<?= $p['UrunID'] ?>, '<?= htmlspecialchars(addslashes($p['UrunAdi'])) ?>', <?= $p['SatisFiyati'] ?>, '<?= htmlspecialchars(addslashes($p['GorselYolu'] ?? '')) ?>', '<?= htmlspecialchars($p['BedenAdi'] ?? '') ?>', '<?= htmlspecialchars($p['RenkAdi'] ?? '') ?>')">
                                        Sepete Ekle
                                    </button>
                                </div>
                            <?php $i++; endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <button class="slider-arrow slider-next" onclick="changeSlide(1)"><i class="fas fa-chevron-right"></i></button>
        </div>
        
        <div style="text-align: center; margin-top: 25px; margin-bottom: 15px;">
            <a href="products.php" class="promo-cta">ALIŞVERİŞE BAŞLA</a>
        </div>
        
        <div class="promo-dots" id="promoDots" style="margin-top: 15px;">
            <?php for ($d = 0; $d < $totalSlides; $d++): ?>
                <span class="<?= $d === 0 ? 'active' : '' ?>" onclick="goToSlide(<?= $d ?>)"></span>
            <?php endfor; ?>
        </div>
    </div>
</div>

<style>
/* Promo Banner Optimizasyonları */
.promo-banner {
    margin-top: 0;
    border-radius: 0;
}

.promo-content {
    padding: 0 20px;
    width: 100%;
    box-sizing: border-box;
}

.promo-card {
    overflow: hidden;
}

.promo-card-info {
    flex: 1;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 0 2px;
}

.promo-badge {
    z-index: 5;
    font-size: 0.75rem;
    padding: 4px 10px;
}

.promo-card:hover {
    box-shadow: 0 12px 30px rgba(0,0,0,0.18) !important;
}

@media (max-width: 768px) {
    .promo-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 640px) {
    .promo-banner {
        padding: 15px 10px;
    }
    
    .promo-title h1 {
        font-size: 1.5rem;
        margin-bottom: 15px;
    }
    
    .slider-container {
        padding: 0 35px;
    }
    
    .slider-arrow {
        width: 35px;
        height: 35px;
        font-size: 1rem;
    }
}

/* Beden/Renk Seçim Modalı */
.size-modal-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 10000;
    align-items: center;
    justify-content: center;
}

.size-modal-content {
    background: white;
    border-radius: 12px;
    max-width: 500px;
    width: 90%;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 10px 40px rgba(0,0,0,0.3);
}

.size-modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px;
    border-bottom: 1px solid #eee;
}

.size-modal-header h3 {
    margin: 0;
    font-size: 1.2rem;
    color: #1a1a1a;
}

.size-modal-close {
    font-size: 2rem;
    cursor: pointer;
    color: #666;
    line-height: 1;
}

.size-modal-close:hover {
    color: #1a1a1a;
}

.size-modal-body {
    padding: 20px;
}

.size-modal-price {
    font-size: 1.5rem;
    font-weight: 600;
    color: #1a1a1a;
    margin-bottom: 20px;
    text-align: center;
}

.size-modal-form {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.size-modal-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.size-modal-group label {
    font-weight: 500;
    color: #333;
    font-size: 0.95rem;
}

.size-modal-select {
    padding: 12px;
    border: 2px solid #ddd;
    border-radius: 6px;
    font-size: 1rem;
    background: white;
    cursor: pointer;
}

.size-modal-select:focus {
    outline: none;
    border-color: #1a1a1a;
}

.size-modal-quantity {
    display: flex;
    align-items: center;
    gap: 10px;
}

.size-modal-quantity button {
    width: 40px;
    height: 40px;
    border: 2px solid #ddd;
    background: white;
    border-radius: 6px;
    font-size: 1.2rem;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
}

.size-modal-quantity button:hover {
    border-color: #1a1a1a;
    background: #f8f8f8;
}

.size-modal-quantity input {
    flex: 1;
    padding: 12px;
    border: 2px solid #ddd;
    border-radius: 6px;
    text-align: center;
    font-size: 1rem;
}

.size-modal-quantity input:focus {
    outline: none;
    border-color: #1a1a1a;
}

.size-modal-footer {
    display: flex;
    gap: 10px;
    padding: 20px;
    border-top: 1px solid #eee;
}

.size-modal-footer button {
    flex: 1;
    padding: 12px;
    border: none;
    border-radius: 6px;
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
}

.btn-cancel {
    background: #f0f0f0;
    color: #333;
}

.btn-cancel:hover {
    background: #e0e0e0;
}

.btn-add {
    background: #1a1a1a;
    color: white;
}

.btn-add:hover {
    background: #333;
}

/* Bildirim */
.notification {
    position: fixed;
    top: 20px;
    right: 20px;
    background: #4caf50;
    color: white;
    padding: 15px 25px;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    z-index: 10001;
    opacity: 0;
    transform: translateX(100%);
    transition: all 0.3s ease;
}

.notification.show {
    opacity: 1;
    transform: translateX(0);
}

.notification-success {
    background: #4caf50;
}
</style>

<script>
// Slider değişkenleri
let currentSlide = 0;
const totalSlides = <?= $totalSlides ?>;

function changeSlide(direction) {
    currentSlide += direction;
    
    if (currentSlide < 0) {
        currentSlide = totalSlides - 1;
    } else if (currentSlide >= totalSlides) {
        currentSlide = 0;
    }
    
    updateSlider();
}

function goToSlide(index) {
    currentSlide = index;
    updateSlider();
}

function updateSlider() {
    // Tüm slide'ları gizle
    document.querySelectorAll('.slider-slide').forEach((slide, index) => {
        slide.classList.remove('active');
        if (index === currentSlide) {
            slide.classList.add('active');
        }
    });
    
    // Dots güncelle
    document.querySelectorAll('#promoDots span').forEach((dot, index) => {
        dot.classList.remove('active');
        if (index === currentSlide) {
            dot.classList.add('active');
        }
    });
}

// Otomatik kaydırma (5 saniyede bir)
setInterval(() => {
    changeSlide(1);
}, 5000);

// Swipe desteği (mobil için)
let touchStartX = 0;
let touchEndX = 0;

document.querySelector('.slider-container')?.addEventListener('touchstart', e => {
    touchStartX = e.changedTouches[0].screenX;
});

document.querySelector('.slider-container')?.addEventListener('touchend', e => {
    touchEndX = e.changedTouches[0].screenX;
    handleSwipe();
});

function handleSwipe() {
    const diff = touchStartX - touchEndX;
    if (Math.abs(diff) > 50) {
        if (diff > 0) {
            changeSlide(1); // Sola kaydır = sonraki
        } else {
            changeSlide(-1); // Sağa kaydır = önceki
        }
    }
}

// Geri sayım
function updateCountdown() {
    const now = new Date();
    const endOfDay = new Date();
    endOfDay.setHours(23, 59, 59, 999);
    
    const diff = endOfDay - now;
    
    if (diff <= 0) {
        // Gün bitti, yarın için sıfırla
        endOfDay.setDate(endOfDay.getDate() + 1);
        const newDiff = endOfDay - now;
        const hours = Math.floor((newDiff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        const minutes = Math.floor((newDiff % (1000 * 60 * 60)) / (1000 * 60));
        const seconds = Math.floor((newDiff % (1000 * 60)) / 1000);
        
        document.getElementById('hours').textContent = hours.toString().padStart(2, '0');
        document.getElementById('minutes').textContent = minutes.toString().padStart(2, '0');
        document.getElementById('seconds').textContent = seconds.toString().padStart(2, '0');
    } else {
        const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
        const seconds = Math.floor((diff % (1000 * 60)) / 1000);
        
        document.getElementById('hours').textContent = hours.toString().padStart(2, '0');
        document.getElementById('minutes').textContent = minutes.toString().padStart(2, '0');
        document.getElementById('seconds').textContent = seconds.toString().padStart(2, '0');
    }
}

setInterval(updateCountdown, 1000);
updateCountdown();

// Beden/Renk Seçim Modalı
let currentProductData = null;

function openSizeModal(urunID, urunAdi, fiyat, gorsel, defaultBeden, defaultRenk) {
    currentProductData = { urunID, urunAdi, fiyat, gorsel, defaultBeden, defaultRenk };
    
    // Modal içeriğini oluştur
    const modal = document.getElementById('sizeModal');
    if (!modal) {
        createSizeModal();
    }
    
    // Varsayılan değerleri ayarla
    document.getElementById('modalUrunAdi').textContent = urunAdi;
    document.getElementById('modalFiyat').textContent = fiyat.toFixed(2).replace('.', ',') + ' TL';
    
    const bedenSelect = document.getElementById('modalBeden');
    const renkSelect = document.getElementById('modalRenk');
    
    // Varsayılan beden ve renk seç
    if (defaultBeden && bedenSelect) {
        for (let option of bedenSelect.options) {
            if (option.value === defaultBeden) {
                option.selected = true;
                break;
            }
        }
    }
    
    if (defaultRenk && renkSelect) {
        for (let option of renkSelect.options) {
            if (option.value === defaultRenk) {
                option.selected = true;
                break;
            }
        }
    }
    
    document.getElementById('sizeModal').style.display = 'flex';
}

function createSizeModal() {
    const modal = document.createElement('div');
    modal.id = 'sizeModal';
    modal.className = 'size-modal-overlay';
    modal.innerHTML = `
        <div class="size-modal-content">
            <div class="size-modal-header">
                <h3 id="modalUrunAdi">Ürün Adı</h3>
                <span class="size-modal-close" onclick="closeSizeModal()">&times;</span>
            </div>
            <div class="size-modal-body">
                <div class="size-modal-price" id="modalFiyat">0,00 TL</div>
                <div class="size-modal-form">
                    <div class="size-modal-group">
                        <label>Beden</label>
                        <select id="modalBeden" class="size-modal-select">
                            <?php foreach ($allBedenler as $b): ?>
                                <option value="<?= htmlspecialchars($b['BedenAdi']) ?>"><?= htmlspecialchars($b['BedenAdi']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="size-modal-group">
                        <label>Renk</label>
                        <select id="modalRenk" class="size-modal-select">
                            <?php foreach ($allRenkler as $r): ?>
                                <option value="<?= htmlspecialchars($r['RenkAdi']) ?>"><?= htmlspecialchars($r['RenkAdi']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="size-modal-group">
                        <label>Adet</label>
                        <div class="size-modal-quantity">
                            <button type="button" onclick="changeQuantity(-1)">−</button>
                            <input type="number" id="modalMiktar" value="1" min="1">
                            <button type="button" onclick="changeQuantity(1)">+</button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="size-modal-footer">
                <button onclick="closeSizeModal()" class="btn-cancel">İptal</button>
                <button onclick="addToCartFromModal()" class="btn-add">Sepete Ekle</button>
            </div>
        </div>
    `;
    document.body.appendChild(modal);
    
    // Overlay'e tıklayınca kapat
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            closeSizeModal();
        }
    });
}

function closeSizeModal() {
    document.getElementById('sizeModal').style.display = 'none';
}

function changeQuantity(delta) {
    const input = document.getElementById('modalMiktar');
    const current = parseInt(input.value) || 1;
    const newValue = Math.max(1, current + delta);
    input.value = newValue;
}

function addToCartFromModal() {
    if (!currentProductData) return;
    
    const beden = document.getElementById('modalBeden').value;
    const renk = document.getElementById('modalRenk').value;
    const miktar = parseInt(document.getElementById('modalMiktar').value) || 1;
    
    const formData = new FormData();
    formData.append('add_to_cart', '1');
    formData.append('urun_id', currentProductData.urunID);
    formData.append('urun_adi', currentProductData.urunAdi);
    formData.append('fiyat', currentProductData.fiyat);
    formData.append('gorsel', currentProductData.gorsel);
    formData.append('beden', beden);
    formData.append('renk', renk);
    formData.append('miktar', miktar);
    
    fetch('index.php', {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            closeSizeModal();
            
            // Sepet badge güncelle
            const cartBadge = document.querySelector('.cart-badge');
            if (cartBadge) {
                cartBadge.textContent = data.cartCount;
            } else {
                const cartIcon = document.querySelector('.cart-icon');
                if (cartIcon) {
                    const badge = document.createElement('span');
                    badge.className = 'cart-badge';
                    badge.textContent = data.cartCount;
                    cartIcon.appendChild(badge);
                }
            }
            
            // Başarı mesajı göster
            showNotification('Ürün sepete eklendi!', 'success');
        }
    });
}

function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.className = 'notification notification-' + type;
    notification.textContent = message;
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.classList.add('show');
    }, 10);
    
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => notification.remove(), 300);
    }, 2000);
}
</script>

</body>
</html>
