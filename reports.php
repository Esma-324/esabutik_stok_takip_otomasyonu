<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
// Giriş zorunlu değil - misafir kullanıcılar da çok satanları görebilir

$pageTitle = 'Çok Satanlar - Esa Butik';
$isLoggedIn = isLoggedIn();
$isYonetici = $isLoggedIn && hasRole('Yönetici');

// Sadece yönetici için hassas bilgiler
$bugunCiro = 0;
$ayCiro = 0;
$toplamUrun = 0;
$kritikUrun = 0;

if ($isYonetici) {
    // Bugünkü satış toplamı
    $sqlBugun = "SELECT ISNULL(SUM(NetTutar), 0) AS BugunCiro
                 FROM Satislar
                 WHERE CAST(SatisTarihi AS DATE) = CAST(GETDATE() AS DATE)";
    $stmtB = db_query($conn, $sqlBugun);
    $rowB = sqlsrv_fetch_array($stmtB, SQLSRV_FETCH_ASSOC);
    $bugunCiro = $rowB['BugunCiro'] ?? 0;
    sqlsrv_free_stmt($stmtB);

    // Bu ay satış toplamı
    $sqlAy = "SELECT ISNULL(SUM(NetTutar), 0) AS AyCiro
              FROM Satislar
              WHERE MONTH(SatisTarihi) = MONTH(GETDATE()) AND YEAR(SatisTarihi) = YEAR(GETDATE())";
    $stmtA = db_query($conn, $sqlAy);
    $rowA = sqlsrv_fetch_array($stmtA, SQLSRV_FETCH_ASSOC);
    $ayCiro = $rowA['AyCiro'] ?? 0;
    sqlsrv_free_stmt($stmtA);

    // Toplam ürün sayısı
    $sqlUrun = "SELECT COUNT(*) AS ToplamUrun FROM Urunler WHERE Aktif = 1";
    $stmtU = db_query($conn, $sqlUrun);
    $rowU = sqlsrv_fetch_array($stmtU, SQLSRV_FETCH_ASSOC);
    $toplamUrun = $rowU['ToplamUrun'] ?? 0;
    sqlsrv_free_stmt($stmtU);

    // Kritik stoktaki ürün sayısı
    $sqlKritik = "SELECT COUNT(*) AS KritikUrun
                  FROM Urunler u
                  LEFT JOIN Stoklar s ON s.UrunID = u.UrunID
                  WHERE u.Aktif = 1 AND ISNULL(s.Miktar, 0) <= u.KritikStok";
    $stmtK = db_query($conn, $sqlKritik);
    $rowK = sqlsrv_fetch_array($stmtK, SQLSRV_FETCH_ASSOC);
    $kritikUrun = $rowK['KritikUrun'] ?? 0;
    sqlsrv_free_stmt($stmtK);
}

// En çok satan 10 ürün (ürün görselleri ve detayları ile)
$sqlTop = "SELECT TOP 10 
           u.UrunID, 
           u.UrunAdi, 
           u.GorselYolu, 
           u.SatisFiyati,
           k.KategoriAdi,
           SUM(sd.Miktar) AS ToplamSatis, 
           SUM(sd.Miktar * sd.BirimFiyat) AS ToplamGelir
           FROM SatisDetaylari sd
           JOIN Urunler u ON u.UrunID = sd.UrunID
           LEFT JOIN Kategoriler k ON k.KategoriID = u.KategoriID
           GROUP BY u.UrunID, u.UrunAdi, u.GorselYolu, u.SatisFiyati, k.KategoriAdi
           ORDER BY ToplamSatis DESC";
$stmtT = db_query($conn, $sqlTop);
$topProducts = db_fetch_all($stmtT);
?>
<?php include __DIR__ . '/partials/header.php'; ?>

<div class="breadcrumb">
    <a href="<?= $isLoggedIn ? 'dashboard.php' : 'index.php' ?>">Anasayfa</a> / <span>ÇOK SATANLAR</span>
</div>

<div class="container">
    <h1 class="page-title">Çok Satan Ürünler</h1>
    
    <?php if ($isYonetici): ?>
    <!-- Özet Kartları (Sadece yönetici için) -->
    <div class="dashboard-grid" style="margin-bottom: 40px; gap: 20px;">
        <div class="card" style="text-align: center; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4); transition: transform 0.3s;">
            <div style="font-size: 3rem; margin-bottom: 15px; filter: drop-shadow(0 2px 4px rgba(0,0,0,0.2));"><i class="fas fa-money-bill-wave"></i></div>
            <div style="font-size: 0.9rem; opacity: 0.9; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 1px;">Bugünkü Satış</div>
            <div style="font-size: 2rem; font-weight: 700; text-shadow: 0 2px 4px rgba(0,0,0,0.2);">₺<?= number_format($bugunCiro, 2, ',', '.') ?></div>
        </div>
        <div class="card" style="text-align: center; background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white; border: none; box-shadow: 0 4px 15px rgba(245, 87, 108, 0.4); transition: transform 0.3s;">
            <div style="font-size: 3rem; margin-bottom: 15px; filter: drop-shadow(0 2px 4px rgba(0,0,0,0.2));"><i class="fas fa-calendar-alt"></i></div>
            <div style="font-size: 0.9rem; opacity: 0.9; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 1px;">Bu Ay Satış</div>
            <div style="font-size: 2rem; font-weight: 700; text-shadow: 0 2px 4px rgba(0,0,0,0.2);">₺<?= number_format($ayCiro, 2, ',', '.') ?></div>
        </div>
        <div class="card" style="text-align: center; background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; border: none; box-shadow: 0 4px 15px rgba(79, 172, 254, 0.4); transition: transform 0.3s;">
            <div style="font-size: 3rem; margin-bottom: 15px; filter: drop-shadow(0 2px 4px rgba(0,0,0,0.2));"><i class="fas fa-tshirt"></i></div>
            <div style="font-size: 0.9rem; opacity: 0.9; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 1px;">Toplam Ürün</div>
            <div style="font-size: 2rem; font-weight: 700; text-shadow: 0 2px 4px rgba(0,0,0,0.2);"><?= $toplamUrun ?></div>
        </div>
        <div class="card" style="text-align: center; background: linear-gradient(135deg, <?= $kritikUrun > 0 ? '#fa709a 0%, #fee140 100%' : '#30cfd0 0%, #330867 100%' ?>); color: white; border: none; box-shadow: 0 4px 15px rgba(<?= $kritikUrun > 0 ? '250, 112, 154' : '48, 207, 208' ?>, 0.4); transition: transform 0.3s;">
            <div style="font-size: 3rem; margin-bottom: 15px; filter: drop-shadow(0 2px 4px rgba(0,0,0,0.2));"><i class="fas fa-exclamation-triangle"></i></div>
            <div style="font-size: 0.9rem; opacity: 0.9; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 1px;">Kritik Stok</div>
            <div style="font-size: 2rem; font-weight: 700; text-shadow: 0 2px 4px rgba(0,0,0,0.2);"><?= $kritikUrun ?></div>
        </div>
    </div>
    <style>
        .dashboard-grid .card:hover {
            transform: translateY(-5px) scale(1.02);
        }
    </style>
    <?php endif; ?>
    
    <!-- En Çok Satanlar -->
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 30px; flex-wrap: wrap; gap: 15px;">
        <h2 style="font-size: 1.8rem; margin: 0; font-weight: 700; color: #1a1a1a;">
            <i class="fas fa-fire" style="color: #ff6b35; margin-right: 8px;"></i>En Çok Satan Ürünler
        </h2>
        <div style="font-size: 0.9rem; color: #666;">
            Top <?= count($topProducts) ?> ürün
        </div>
    </div>
    
    <?php if (empty($topProducts)): ?>
        <div class="alert alert-warning" style="text-align: center; padding: 40px;">
            <div style="font-size: 3rem; margin-bottom: 15px;"><i class="fas fa-chart-bar"></i></div>
            <h3>Henüz satış kaydı bulunmuyor</h3>
            <p style="color: #666; margin-top: 10px;">İlk satış yapıldığında burada görünecek.</p>
        </div>
    <?php else: ?>
        <!-- Görsel Kartlar -->
        <div id="cardView">
        <div class="products-grid" style="grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 25px; margin-bottom: 40px;">
            <?php foreach ($topProducts as $i => $tp): 
                $rank = $i + 1;
                $rankColor = '';
                $rankIcon = '';
                if ($rank == 1) {
                    $rankColor = '#FFD700'; // Altın
                    $rankIcon = '<i class="fas fa-trophy"></i>';
                } elseif ($rank == 2) {
                    $rankColor = '#C0C0C0'; // Gümüş
                    $rankIcon = '<i class="fas fa-medal"></i>';
                } elseif ($rank == 3) {
                    $rankColor = '#CD7F32'; // Bronz
                    $rankIcon = '<i class="fas fa-medal"></i>';
                } else {
                    $rankIcon = '#' . $rank;
                }
            ?>
                <div class="product-card" style="position: relative; border: 2px solid <?= $rank <= 3 ? $rankColor : '#e0e0e0' ?>; border-radius: 12px; overflow: hidden; transition: transform 0.3s, box-shadow 0.3s;">
                    <!-- Sıralama Rozeti -->
                    <div style="position: absolute; top: 15px; left: 15px; z-index: 10;">
                        <div style="background: <?= $rank <= 3 ? $rankColor : 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)' ?>; color: white; width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 1.2rem; box-shadow: 0 4px 10px rgba(0,0,0,0.2);">
                            <?= $rankIcon ?>
                        </div>
                    </div>
                    
                    <!-- Ürün Görseli -->
                    <a href="product_detail.php?id=<?= $tp['UrunID'] ?>" class="product-image-link">
                        <div class="product-image" style="height: 280px; background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); position: relative; overflow: hidden;">
                            <?php if (!empty($tp['GorselYolu'])): ?>
                                <img src="<?= htmlspecialchars($tp['GorselYolu']) ?>" 
                                     alt="<?= htmlspecialchars($tp['UrunAdi']) ?>"
                                     style="width: 100%; height: 100%; object-fit: cover; transition: transform 0.3s;">
                            <?php else: ?>
                                <div style="display: flex; align-items: center; justify-content: center; height: 100%; font-size: 4rem; color: #ccc;">
                                    <i class="fas fa-tshirt"></i>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Satış Rozeti -->
                            <div style="position: absolute; bottom: 15px; right: 15px; background: rgba(220, 53, 69, 0.9); color: white; padding: 8px 15px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; backdrop-filter: blur(10px);">
                                <?= (int)$tp['ToplamSatis'] ?> Adet Satıldı
                            </div>
                        </div>
                    </a>
                    
                    <!-- Ürün Bilgileri -->
                    <div class="product-info" style="padding: 20px;">
                        <div style="margin-bottom: 10px;">
                            <span style="font-size: 0.75rem; color: #666; text-transform: uppercase; letter-spacing: 0.5px;">
                                <?= htmlspecialchars($tp['KategoriAdi'] ?? 'Ürün') ?>
                            </span>
                        </div>
                        
                        <a href="product_detail.php?id=<?= $tp['UrunID'] ?>" class="product-name-link" style="text-decoration: none; color: #1a1a1a;">
                            <h3 style="font-size: 1.1rem; font-weight: 600; margin: 0 0 15px 0; line-height: 1.4; min-height: 44px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                <?= htmlspecialchars($tp['UrunAdi']) ?>
                            </h3>
                        </a>
                        
                        <!-- İstatistikler -->
                        <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                <span style="font-size: 0.85rem; color: #666;">Satış Adedi:</span>
                                <span style="font-weight: 700; color: #28a745; font-size: 1.1rem;">
                                    <?= (int)$tp['ToplamSatis'] ?> adet
                                </span>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                <span style="font-size: 0.85rem; color: #666;">Toplam Gelir:</span>
                                <span style="font-weight: 700; color: #007bff; font-size: 1.1rem;">
                                    ₺<?= number_format($tp['ToplamGelir'], 2, ',', '.') ?>
                                </span>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #e0e0e0; padding-top: 8px; margin-top: 8px;">
                                <span style="font-size: 0.85rem; color: #666;">Birim Fiyat:</span>
                                <span style="font-weight: 600; color: #1a1a1a;">
                                    ₺<?= number_format($tp['SatisFiyati'], 2, ',', '.') ?>
                                </span>
                            </div>
                        </div>
                        
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        </div>
        
        <!-- Tablo Görünümü (Mobil için alternatif) -->
        <div style="display: none;" id="tableView">
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Sıra</th>
                            <th>Ürün Adı</th>
                            <th>Kategori</th>
                            <th>Satış Adedi</th>
                            <th>Toplam Gelir</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($topProducts as $i => $tp): ?>
                            <tr>
                                <td>
                                    <strong style="color: <?= $i < 3 ? '#007bff' : '#666' ?>;">
                                        <?= $i + 1 ?>
                                    </strong>
                                </td>
                                <td>
                                    <a href="product_detail.php?id=<?= $tp['UrunID'] ?>" style="color: #007bff; text-decoration: none; font-weight: 600;">
                                        <?= htmlspecialchars($tp['UrunAdi']) ?>
                                    </a>
                                </td>
                                <td><?= htmlspecialchars($tp['KategoriAdi'] ?? '-') ?></td>
                                <td><strong style="color: #28a745;"><?= (int)$tp['ToplamSatis'] ?></strong></td>
                                <td><strong style="color: #007bff;">₺<?= number_format($tp['ToplamGelir'], 2, ',', '.') ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Görünüm Değiştirme Butonu -->
        <div style="text-align: center; margin-top: 30px;">
            <button onclick="toggleView()" class="btn btn-outline" style="padding: 12px 30px; font-size: 0.9rem;">
                <span id="viewToggleText"><i class="fas fa-table"></i> Tablo Görünümü</span>
            </button>
        </div>
    <?php endif; ?>
    
    <style>
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15) !important;
        }
        .product-card:hover .product-image img {
            transform: scale(1.05);
        }
        @media (max-width: 768px) {
            .products-grid {
                grid-template-columns: 1fr !important;
            }
        }
    </style>
    
    <script>
        let isCardView = true;
        function toggleView() {
            const cardView = document.getElementById('cardView');
            const tableView = document.getElementById('tableView');
            const toggleText = document.getElementById('viewToggleText');
            
            if (!cardView || !tableView || !toggleText) {
                console.error('Görünüm elementleri bulunamadı');
                return;
            }
            
            if (isCardView) {
                // Kart görünümünden tablo görünümüne geç
                cardView.style.display = 'none';
                tableView.style.display = 'block';
                toggleText.innerHTML = '<i class="fas fa-th-large"></i> Kart Görünümü';
                isCardView = false;
            } else {
                // Tablo görünümünden kart görünümüne geç
                cardView.style.display = 'block';
                tableView.style.display = 'none';
                toggleText.innerHTML = '<i class="fas fa-table"></i> Tablo Görünümü';
                isCardView = true;
            }
        }
    </script>
</div>

</body>
</html>
