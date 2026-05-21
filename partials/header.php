<?php
if (!isset($_SESSION)) {
    session_start();
}
$user = $_SESSION['user'] ?? null;
$cart = $_SESSION['cart'] ?? [];
$cartCount = array_sum(array_column($cart, 'miktar'));

// İkili takımlar kategorilerini çek
$ikiliTakimlarKategorileri = [];
if (!isset($conn)) {
    // Veritabanı bağlantısı yoksa oluştur
    if (file_exists(__DIR__ . '/includes/config.php') && file_exists(__DIR__ . '/includes/db.php')) {
        require_once __DIR__ . '/includes/config.php';
        require_once __DIR__ . '/includes/db.php';
    }
}

if (isset($conn)) {
    try {
        // Tüm kategorileri çek
        $sqlAll = "SELECT KategoriID, KategoriAdi FROM Kategoriler";
        $stmtAll = db_query($conn, $sqlAll);
        $allKategoriler = db_fetch_all($stmtAll);
        
        // İkili takımlar kategorilerini bul (her kategori için sadece en düşük ID'yi kullan)
        $kategoriMap = [
            'Takım' => ['sira' => 1, 'id' => null],
            'Eşofman Takımı' => ['sira' => 2, 'id' => null],
            'Tulum' => ['sira' => 3, 'id' => null]
        ];
        
        foreach ($allKategoriler as $kat) {
            $adi = trim($kat['KategoriAdi']);
            $id = (int)$kat['KategoriID'];
            
            // Eğer bu kategori bizim aradığımız kategorilerden biri ise
            if (isset($kategoriMap[$adi])) {
                // Eğer daha önce bu kategori için bir ID bulunmadıysa veya bu ID daha küçükse
                if ($kategoriMap[$adi]['id'] === null || $id < $kategoriMap[$adi]['id']) {
                    $kategoriMap[$adi]['id'] = $id;
                    $kategoriMap[$adi]['data'] = $kat;
                }
            }
        }
        
        // Map'ten array'e dönüştür ve sırala
        foreach ($kategoriMap as $adi => $info) {
            if (isset($info['data'])) {
                $info['data']['Sira'] = $info['sira'];
                $ikiliTakimlarKategorileri[] = $info['data'];
            }
        }
        
        // Sıraya göre sırala
        usort($ikiliTakimlarKategorileri, function($a, $b) {
            return ($a['Sira'] ?? 99) - ($b['Sira'] ?? 99);
        });
    } catch (Exception $e) {
        // Hata durumunda boş bırak
        error_log("İkili takımlar kategorileri çekilirken hata: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Esa Butik' ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<header class="header">
    <div class="header-top">
        <a href="index.php" class="logo">Esa Butik</a>
        
        <form method="GET" action="products.php" class="search-box">
            <input type="text" name="arama" placeholder="Ürün ara..." value="<?= htmlspecialchars($_GET['arama'] ?? '') ?>">
            <button type="submit"><i class="fas fa-search"></i></button>
        </form>
        
        <div class="header-actions">
            <?php if ($user): ?>
                <a href="dashboard.php" class="header-action">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                        <circle cx="12" cy="7" r="4"/>
                    </svg>
                    <span><?= htmlspecialchars($user['AdSoyad'] ?? $user['KullaniciAdi']) ?></span>
                </a>
                <a href="logout.php" class="header-action">
                    <span>Çıkış</span>
                </a>
            <?php else: ?>
                <a href="login.php" class="header-action">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                        <circle cx="12" cy="7" r="4"/>
                    </svg>
                    <span>Üye Girişi</span>
                </a>
            <?php endif; ?>
            <a href="cart.php" class="header-action cart-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="9" cy="21" r="1"/>
                    <circle cx="20" cy="21" r="1"/>
                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                </svg>
                <span>Sepetim</span>
                <?php if ($cartCount > 0): ?>
                    <span class="cart-badge"><?= $cartCount ?></span>
                <?php endif; ?>
            </a>
        </div>
    </div>
    
    <nav class="nav-menu">
        <ul>
            <li><a href="products.php?yeni=1">YENİ SEZON</a></li>
            <li><a href="reports.php">ÇOK SATANLAR</a></li>
            <li class="has-dropdown">
                <a href="products.php?kategori=5">DIŞ GİYİM</a>
                <div class="dropdown-menu">
                    <a href="products.php?kategori=5">Ceket</a>
                    <a href="products.php?kategori=6">Kaban</a>
                    <a href="products.php?kategori=12">Mont</a>
                    <a href="products.php?kategori=15">Trençkot</a>
                    <a href="products.php?kategori=16">Yağmurluk</a>
                    <a href="products.php?kategori=17">Yelek</a>
                </div>
            </li>
            <li class="has-dropdown">
                <a href="products.php?kategori=2">ÜST GİYİM</a>
                <div class="dropdown-menu">
                    <a href="products.php?kategori=2">Bluz</a>
                    <a href="products.php?kategori=8">Gömlek</a>
                    <a href="products.php?kategori=7">Triko</a>
                    <a href="products.php?kategori=10">T-Shirt</a>
                    <a href="products.php?kategori=13">Kazak</a>
                    <a href="products.php?kategori=14">Sweatshirt</a>
                </div>
            </li>
            <li class="has-dropdown">
                <a href="products.php?kategori=3">ALT GİYİM</a>
                <div class="dropdown-menu">
                    <a href="products.php?kategori=3">Pantolon</a>
                    <a href="products.php?kategori=4">Etek</a>
                    <a href="products.php?kategori=11">Şort</a>
                </div>
            </li>
            <li class="has-dropdown">
                <a href="products.php?kategori=9">İKİLİ TAKIMLAR</a>
                <div class="dropdown-menu">
                    <?php 
                    // Son bir kontrol: Duplicate'leri tekrar temizle
                    $finalKategoriler = [];
                    $finalSeen = [];
                    foreach ($ikiliTakimlarKategorileri as $kat) {
                        $key = (int)$kat['KategoriID'] . '_' . trim($kat['KategoriAdi']);
                        if (!in_array($key, $finalSeen)) {
                            $finalSeen[] = $key;
                            $finalKategoriler[] = $kat;
                        }
                    }
                    
                    if (!empty($finalKategoriler)): ?>
                        <?php foreach ($finalKategoriler as $kat): ?>
                            <a href="products.php?kategori=<?= (int)$kat['KategoriID'] ?>"><?= htmlspecialchars($kat['KategoriAdi']) ?></a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <!-- Fallback: Kategoriler bulunamadı -->
                        <a href="products.php?kategori=9">Takım</a>
                        <a href="products.php?kategori=18">Eşofman Takımı</a>
                        <a href="products.php?kategori=19">Tulum</a>
                    <?php endif; ?>
                </div>
            </li>
            <li><a href="products.php?kategori=1">ELBİSE</a></li>
            <li><a href="index.php" style="color: #e53935;">İNDİRİMLER</a></li>
            <?php if ($user && hasRole('Yönetici')): ?>
            <li><a href="stock_alerts.php">KRİTİK STOK</a></li>
            <li><a href="stock_update.php">STOK GÜNCELLE</a></li>
            <?php endif; ?>
        </ul>
    </nav>
</header>

<main class="main-content">
