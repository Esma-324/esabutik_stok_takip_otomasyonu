<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
// Giriş zorunlu değil - misafir kullanıcılar da görebilir

$pageTitle = 'Ürünler - Esa Butik';
$deleteMessage = '';

// Ürün silme işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_product'])) {
    // Sadece Yönetici ve Depo yetkisi olanlar silebilir
    $userRole = strtolower($_SESSION['user']['RolAdi'] ?? '');
    if (in_array($userRole, ['yonetici', 'depo'])) {
        $deleteID = (int)$_POST['delete_id'];
        if ($deleteID > 0) {
            // Önce ilişkili kayıtları sil (foreign key kısıtlamaları)
            sqlsrv_query($conn, "DELETE FROM StokHareketleri WHERE UrunID = ?", [$deleteID]);
            sqlsrv_query($conn, "DELETE FROM Stoklar WHERE UrunID = ?", [$deleteID]);
            sqlsrv_query($conn, "DELETE FROM SatisDetaylari WHERE UrunID = ?", [$deleteID]);
            sqlsrv_query($conn, "DELETE FROM KampanyaUrunleri WHERE UrunID = ?", [$deleteID]);
            
            // Ürünü sil
            $sqlDelete = "DELETE FROM Urunler WHERE UrunID = ?";
            sqlsrv_query($conn, $sqlDelete, [$deleteID]);
            $deleteMessage = 'success';
        }
    } else {
        $deleteMessage = 'yetkisiz';
    }
}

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
    
    // AJAX isteği ise JSON döndür
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'cartCount' => array_sum(array_column($_SESSION['cart'], 'miktar'))]);
        exit;
    }
}

// Kategori filtresi
$kategoriID = isset($_GET['kategori']) ? (int)$_GET['kategori'] : 0;
$yeniSezon = isset($_GET['yeni']) ? true : false;
$arama = isset($_GET['arama']) ? trim($_GET['arama']) : '';
$siralama = isset($_GET['siralama']) ? $_GET['siralama'] : 'yeni';
$fiyatMin = isset($_GET['fiyat_min']) ? (float)$_GET['fiyat_min'] : 0;
$fiyatMax = isset($_GET['fiyat_max']) ? (float)$_GET['fiyat_max'] : 0;
$renkID = isset($_GET['renk']) ? (int)$_GET['renk'] : 0;
$bedenID = isset($_GET['beden']) ? (int)$_GET['beden'] : 0;

// Renkler ve bedenler (filtre için)
$sqlRenkler = "SELECT RenkID, RenkAdi FROM Renkler ORDER BY RenkAdi";
$stmtRenkler = db_query($conn, $sqlRenkler);
$renkler = db_fetch_all($stmtRenkler);

$sqlBedenler = "SELECT BedenID, BedenAdi FROM Bedenler ORDER BY BedenID";
$stmtBedenler = db_query($conn, $sqlBedenler);
$bedenler = db_fetch_all($stmtBedenler);

// Ürünleri çek
$sql = "SELECT u.UrunID, u.Barkod, u.UrunAdi, u.AlisFiyati, u.SatisFiyati, u.KritikStok, u.GorselYolu,
               k.KategoriAdi, b.BedenAdi, r.RenkAdi,
               ISNULL(s.Miktar, 0) AS StokMiktari
        FROM Urunler u
        LEFT JOIN Kategoriler k ON k.KategoriID = u.KategoriID
        LEFT JOIN Bedenler b ON b.BedenID = u.BedenID
        LEFT JOIN Renkler r ON r.RenkID = u.RenkID
        LEFT JOIN Stoklar s ON s.UrunID = u.UrunID
        WHERE u.Aktif = 1";

$params = [];

if ($kategoriID > 0) {
    $sql .= " AND u.KategoriID = ?";
    $params[] = $kategoriID;
}

// Arama filtresi
if (!empty($arama)) {
    $sql .= " AND u.UrunAdi LIKE ?";
    $params[] = "%" . $arama . "%";
}

// Fiyat filtresi
if ($fiyatMin > 0) {
    $sql .= " AND u.SatisFiyati >= ?";
    $params[] = $fiyatMin;
}

if ($fiyatMax > 0) {
    $sql .= " AND u.SatisFiyati <= ?";
    $params[] = $fiyatMax;
}

// Renk filtresi
if ($renkID > 0) {
    $sql .= " AND u.RenkID = ?";
    $params[] = $renkID;
}

// Beden filtresi
if ($bedenID > 0) {
    $sql .= " AND u.BedenID = ?";
    $params[] = $bedenID;
}

// Sıralama
switch ($siralama) {
    case 'fiyat-artan':
        $sql .= " ORDER BY u.SatisFiyati ASC";
        break;
    case 'fiyat-azalan':
        $sql .= " ORDER BY u.SatisFiyati DESC";
        break;
    case 'yeni':
    default:
        $sql .= " ORDER BY u.UrunID DESC";
        break;
}

$stmt = db_query($conn, $sql, $params);
$products = db_fetch_all($stmt);

// Kategori adını al
$kategoriAdi = 'TÜM ÜRÜNLER';
if ($kategoriID > 0) {
    $sqlKat = "SELECT KategoriAdi FROM Kategoriler WHERE KategoriID = ?";
    $stmtKat = db_query($conn, $sqlKat, [$kategoriID]);
    $rowKat = sqlsrv_fetch_array($stmtKat, SQLSRV_FETCH_ASSOC);
    if ($rowKat) {
        $kategoriAdi = strtoupper($rowKat['KategoriAdi']);
    }
    sqlsrv_free_stmt($stmtKat);
}
if ($yeniSezon) {
    $kategoriAdi = 'YENİ SEZON';
}
if (!empty($arama)) {
    $kategoriAdi = 'ARAMA SONUÇLARI: "' . htmlspecialchars($arama) . '"';
}
?>
<?php include __DIR__ . '/partials/header.php'; ?>

<?php if ($deleteMessage === 'success'): ?>
    <div class="alert alert-success">Ürün başarıyla silindi.</div>
<?php elseif ($deleteMessage === 'yetkisiz'): ?>
    <div class="alert alert-danger">Bu işlem için yetkiniz yok.</div>
<?php endif; ?>

<div class="breadcrumb">
    <a href="dashboard.php">Anasayfa</a> / <span><?= $kategoriAdi ?></span>
</div>

<div class="filter-bar">
    <div class="filter-left" style="display: flex; gap: 15px; flex-wrap: wrap; align-items: center;">
        <form method="GET" style="display: inline-block;">
            <?php if ($kategoriID > 0): ?>
                <input type="hidden" name="kategori" value="<?= $kategoriID ?>">
            <?php endif; ?>
            <?php if (!empty($arama)): ?>
                <input type="hidden" name="arama" value="<?= htmlspecialchars($arama) ?>">
            <?php endif; ?>
            <select name="siralama" onchange="this.form.submit()" style="padding: 10px 15px; border: 1px solid #ddd; border-radius: 4px; background: white; cursor: pointer;">
                <option value="yeni" <?= $siralama == 'yeni' ? 'selected' : '' ?>>En Yeniler</option>
                <option value="fiyat-artan" <?= $siralama == 'fiyat-artan' ? 'selected' : '' ?>>Fiyat: Düşükten Yükseğe</option>
                <option value="fiyat-azalan" <?= $siralama == 'fiyat-azalan' ? 'selected' : '' ?>>Fiyat: Yüksekten Düşüğe</option>
            </select>
        </form>
        
        <!-- Filtrele Butonu -->
        <button type="button" id="toggleFiltersBtn" class="btn btn-outline" style="display: flex; align-items: center; gap: 8px;">
            <span>🔽</span>
            <span>Filtrele</span>
            <?php if ($fiyatMin > 0 || $fiyatMax > 0 || $renkID > 0 || $bedenID > 0): ?>
                <span class="filter-badge" style="background: #dc3545; color: white; border-radius: 10px; padding: 2px 6px; font-size: 0.75rem; margin-left: 5px;">
                    <?php 
                    $filterCount = 0;
                    if ($fiyatMin > 0 || $fiyatMax > 0) $filterCount++;
                    if ($renkID > 0) $filterCount++;
                    if ($bedenID > 0) $filterCount++;
                    echo $filterCount;
                    ?>
                </span>
            <?php endif; ?>
        </button>
    </div>
    <?php 
    $user = $_SESSION['user'] ?? null;
    $rolAdi = strtolower($user['RolAdi'] ?? '');
    $canAddProduct = in_array($rolAdi, ['yonetici', 'depo']);
    ?>
    <?php if ($canAddProduct): ?>
    <div class="filter-right">
        <a href="product_add.php" class="btn btn-primary btn-small">+ YENİ ÜRÜN EKLE</a>
    </div>
    <?php endif; ?>
</div>

<!-- Gelişmiş Filtreler (Başlangıçta Gizli) -->
<div id="advancedFilters" class="filter-panel" style="display: none; margin-top: 20px; margin-bottom: 30px;">
    <div class="card" style="padding: 25px; background: #f8f9fa; border: 1px solid #e0e0e0; border-radius: 8px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 style="margin: 0; font-size: 1.1rem; color: #333;"><i class="fas fa-filter"></i> Gelişmiş Filtreler</h3>
            <button type="button" id="closeFiltersBtn" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #666;">&times;</button>
        </div>
        
        <form method="GET" id="filterForm">
            <?php if ($kategoriID > 0): ?>
                <input type="hidden" name="kategori" value="<?= $kategoriID ?>">
            <?php endif; ?>
            <?php if (!empty($arama)): ?>
                <input type="hidden" name="arama" value="<?= htmlspecialchars($arama) ?>">
            <?php endif; ?>
            <input type="hidden" name="siralama" value="<?= htmlspecialchars($siralama) ?>">
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 20px;">
                <!-- Fiyat Aralığı -->
                <div class="filter-group">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #555; font-size: 0.9rem;">Fiyat Aralığı</label>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <input type="number" name="fiyat_min" placeholder="Min" value="<?= $fiyatMin > 0 ? $fiyatMin : '' ?>" 
                               style="flex: 1; padding: 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 0.95rem;">
                        <span style="color: #666; font-weight: 600;">-</span>
                        <input type="number" name="fiyat_max" placeholder="Max" value="<?= $fiyatMax > 0 ? $fiyatMax : '' ?>" 
                               style="flex: 1; padding: 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 0.95rem;">
                    </div>
                </div>
                
                <!-- Renk Filtresi -->
                <div class="filter-group">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #555; font-size: 0.9rem;">Renk</label>
                    <select name="renk" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 0.95rem; background: white; cursor: pointer;">
                        <option value="">Tüm Renkler</option>
                        <?php foreach ($renkler as $renk): ?>
                            <option value="<?= $renk['RenkID'] ?>" <?= $renkID == $renk['RenkID'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($renk['RenkAdi']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Beden Filtresi -->
                <div class="filter-group">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #555; font-size: 0.9rem;">Beden</label>
                    <select name="beden" style="width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 0.95rem; background: white; cursor: pointer;">
                        <option value="">Tüm Bedenler</option>
                        <?php foreach ($bedenler as $beden): ?>
                            <option value="<?= $beden['BedenID'] ?>" <?= $bedenID == $beden['BedenID'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($beden['BedenAdi']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <!-- Butonlar -->
            <div style="display: flex; gap: 10px; justify-content: flex-end; padding-top: 15px; border-top: 1px solid #e0e0e0;">
                <?php if ($fiyatMin > 0 || $fiyatMax > 0 || $renkID > 0 || $bedenID > 0): ?>
                    <a href="products.php?<?= $kategoriID > 0 ? 'kategori=' . $kategoriID . '&' : '' ?><?= !empty($arama) ? 'arama=' . urlencode($arama) . '&' : '' ?>siralama=<?= $siralama ?>" 
                       class="btn btn-outline" style="padding: 12px 24px;">Temizle</a>
                <?php endif; ?>
                <button type="submit" class="btn btn-primary" style="padding: 12px 24px; font-weight: 600;">Filtrele</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const toggleBtn = document.getElementById('toggleFiltersBtn');
    const closeBtn = document.getElementById('closeFiltersBtn');
    const filterPanel = document.getElementById('advancedFilters');
    const toggleIcon = toggleBtn.querySelector('span:first-child');
    
    // Filtreler aktifse başlangıçta göster
    <?php if ($fiyatMin > 0 || $fiyatMax > 0 || $renkID > 0 || $bedenID > 0): ?>
        filterPanel.style.display = 'block';
        toggleIcon.textContent = '🔼';
    <?php endif; ?>
    
    toggleBtn.addEventListener('click', function() {
        if (filterPanel.style.display === 'none' || filterPanel.style.display === '') {
            filterPanel.style.display = 'block';
            toggleIcon.textContent = '🔼';
            // Yumuşak scroll
            setTimeout(() => {
                filterPanel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }, 100);
        } else {
            filterPanel.style.display = 'none';
            toggleIcon.textContent = '🔽';
        }
    });
    
    closeBtn.addEventListener('click', function() {
        filterPanel.style.display = 'none';
        toggleIcon.textContent = '🔽';
    });
});
</script>

<div class="products-container">
    <div class="products-grid">
        <?php if (empty($products)): ?>
            <p style="grid-column: 1/-1; text-align: center; color: #888; padding: 60px 0;">
                Bu kategoride ürün bulunmuyor.
            </p>
        <?php else: ?>
            <?php foreach ($products as $p): ?>
                <div class="product-card">
                    <a href="product_detail.php?id=<?= $p['UrunID'] ?>" class="product-image-link">
                        <div class="product-image <?= empty($p['GorselYolu']) ? 'placeholder' : '' ?>">
                            <?php if (!empty($p['GorselYolu'])): ?>
                                <img src="<?= htmlspecialchars($p['GorselYolu']) ?>" alt="<?= htmlspecialchars($p['UrunAdi']) ?>">
                            <?php endif; ?>
                            <span class="product-badge new">YENİ</span>
                        </div>
                    </a>
                    <div class="product-info">
                        <a href="product_detail.php?id=<?= $p['UrunID'] ?>" class="product-name-link">
                            <?= htmlspecialchars($p['UrunAdi']) ?>
                        </a>
                        <div class="product-price">₺<?= number_format($p['SatisFiyati'], 2, ',', '.') ?></div>
                        <div class="product-actions">
                            <button type="button" 
                                    class="btn-add-cart" 
                                    onclick="openSizeModal(<?= $p['UrunID'] ?>, '<?= htmlspecialchars(addslashes($p['UrunAdi'])) ?>', <?= $p['SatisFiyati'] ?>, '<?= htmlspecialchars(addslashes($p['GorselYolu'] ?? '')) ?>', '<?= htmlspecialchars($p['BedenAdi'] ?? '') ?>', '<?= htmlspecialchars($p['RenkAdi'] ?? '') ?>')">
                                <i class="fas fa-shopping-cart"></i> Sepete Ekle
                            </button>
                            <?php 
                            $userRole = strtolower($_SESSION['user']['RolAdi'] ?? '');
                            if (in_array($userRole, ['yonetici', 'depo'])): 
                            ?>
                            <a href="product_edit.php?id=<?= $p['UrunID'] ?>" class="btn-edit" title="Ürünü Düzenle"><i class="fas fa-edit"></i></a>
                            <form method="POST" class="delete-form" onsubmit="return confirm('Bu ürünü silmek istediğinize emin misiniz?');">
                                <input type="hidden" name="delete_id" value="<?= $p['UrunID'] ?>">
                                <button type="submit" name="delete_product" class="btn-delete" title="Ürünü Sil">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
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
                            <?php foreach ($bedenler as $b): ?>
                                <option value="<?= htmlspecialchars($b['BedenAdi']) ?>"><?= htmlspecialchars($b['BedenAdi']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="size-modal-group">
                        <label>Renk</label>
                        <select id="modalRenk" class="size-modal-select">
                            <?php foreach ($renkler as $r): ?>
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
    
    fetch('products.php', {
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

<style>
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

</body>
</html>
