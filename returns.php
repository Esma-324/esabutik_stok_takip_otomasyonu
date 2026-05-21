<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$pageTitle = 'İade İşlemleri - Esa Butik';
$message = '';
$messageType = '';

// İade işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['return_sale'])) {
    $satisID = (int)$_POST['satis_id'];
    $urunID = (int)$_POST['urun_id'];
    $miktar = (int)$_POST['miktar'];
    $aciklama = trim($_POST['aciklama'] ?? '');
    
    if ($satisID > 0 && $urunID > 0 && $miktar > 0) {
        // Satış detayını kontrol et
        $sqlDetay = "SELECT sd.* FROM SatisDetaylari sd WHERE sd.SatisID = ? AND sd.UrunID = ?";
        $stmtDetay = db_query($conn, $sqlDetay, [$satisID, $urunID]);
        $detay = sqlsrv_fetch_array($stmtDetay, SQLSRV_FETCH_ASSOC);
        sqlsrv_free_stmt($stmtDetay);
        
        if ($detay && $miktar <= $detay['Miktar']) {
            // Stok güncelle (iade = stok artışı)
            $sqlStok = "UPDATE Stoklar SET Miktar = Miktar + ? WHERE UrunID = ?";
            db_query($conn, $sqlStok, [$miktar, $urunID]);
            
            // Stok hareketi kaydet (IADE = 3)
            $sqlHareket = "INSERT INTO StokHareketleri (UrunID, Miktar, HareketTuruID, KullaniciID, Aciklama)
                          VALUES (?, ?, 3, ?, ?)";
            $aciklamaText = $aciklama ?: "İade - Satış #{$satisID}";
            db_query($conn, $sqlHareket, [$urunID, $miktar, $_SESSION['user']['KullaniciID'], $aciklamaText]);
            
            $message = 'İade işlemi başarıyla tamamlandı!';
            $messageType = 'success';
        } else {
            $message = 'Geçersiz iade miktarı!';
            $messageType = 'danger';
        }
    }
}

// İade geçmişi
$sql = "SELECT sh.HareketID, sh.HareketTarihi, sh.Miktar, sh.Aciklama,
               u.UrunAdi, u.Barkod, k.KullaniciAdi
        FROM StokHareketleri sh
        JOIN Urunler u ON u.UrunID = sh.UrunID
        LEFT JOIN Kullanicilar k ON k.KullaniciID = sh.KullaniciID
        WHERE sh.HareketTuruID = 3
        ORDER BY sh.HareketTarihi DESC";
$stmt = db_query($conn, $sql);
$iadeGecmisi = db_fetch_all($stmt);

// Son satışları çek (iade için)
$sqlSatislar = "SELECT TOP 50 s.SatisID, s.SatisTarihi, m.AdSoyad AS MusteriAdi
                FROM Satislar s
                LEFT JOIN Kullanicilar m ON m.KullaniciID = s.MusteriID
                ORDER BY s.SatisTarihi DESC";
$stmtSatislar = db_query($conn, $sqlSatislar);
$satislar = db_fetch_all($stmtSatislar);
?>
<?php include __DIR__ . '/partials/header.php'; ?>

<div class="breadcrumb">
    <a href="dashboard.php">Anasayfa</a> / <span>İADE İŞLEMLERİ</span>
</div>

<div class="container">
    <h1 class="page-title">İade İşlemleri</h1>
    
    <?php if ($message): ?>
        <div class="alert alert-<?= $messageType ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px;">
        <!-- Yeni İade -->
        <div class="card">
            <h3 style="margin-bottom: 20px; font-size: 1.1rem;">Yeni İade</h3>
            <form method="POST">
                <div class="form-group">
                    <label>Satış No *</label>
                    <select name="satis_id" id="satisSelect" required onchange="loadSaleProducts(this.value)">
                        <option value="">Seçiniz</option>
                        <?php foreach ($satislar as $s): ?>
                            <option value="<?= $s['SatisID'] ?>">
                                #<?= $s['SatisID'] ?> - <?= date('d.m.Y', strtotime($s['SatisTarihi']->format('Y-m-d'))) ?> 
                                (<?= htmlspecialchars($s['MusteriAdi'] ?? 'Misafir') ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Ürün *</label>
                    <select name="urun_id" id="urunSelect" required>
                        <option value="">Önce satış seçin</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>İade Miktarı *</label>
                    <input type="number" name="miktar" min="1" value="1" required>
                </div>
                
                <div class="form-group">
                    <label>Açıklama</label>
                    <textarea name="aciklama" rows="3" placeholder="İade nedeni..."></textarea>
                </div>
                
                <button type="submit" name="return_sale" class="btn btn-primary btn-block">İade Et</button>
            </form>
        </div>
        
        <!-- İade Geçmişi -->
        <div class="card">
            <h3 style="margin-bottom: 20px; font-size: 1.1rem;">İade Geçmişi</h3>
            <?php if (empty($iadeGecmisi)): ?>
                <p style="color: #888; text-align: center; padding: 20px;">Henüz iade kaydı yok.</p>
            <?php else: ?>
                <div style="max-height: 500px; overflow-y: auto;">
                    <table style="width: 100%; font-size: 0.9rem;">
                        <thead>
                            <tr style="background: #f5f5f5;">
                                <th style="padding: 8px; text-align: left;">Tarih</th>
                                <th style="padding: 8px; text-align: left;">Ürün</th>
                                <th style="padding: 8px; text-align: center;">Miktar</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($iadeGecmisi, 0, 10) as $iade): ?>
                                <tr style="border-bottom: 1px solid #eee;">
                                    <td style="padding: 8px;"><?= date('d.m.Y H:i', strtotime($iade['HareketTarihi']->format('Y-m-d H:i:s'))) ?></td>
                                    <td style="padding: 8px;"><?= htmlspecialchars($iade['UrunAdi']) ?></td>
                                    <td style="padding: 8px; text-align: center;"><?= $iade['Miktar'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function loadSaleProducts(satisID) {
    if (!satisID) {
        document.getElementById('urunSelect').innerHTML = '<option value="">Önce satış seçin</option>';
        return;
    }
    
    fetch('get_sale_products.php?satis_id=' + satisID)
        .then(res => res.json())
        .then(data => {
            const select = document.getElementById('urunSelect');
            select.innerHTML = '<option value="">Ürün seçin</option>';
            data.forEach(urun => {
                const option = document.createElement('option');
                option.value = urun.UrunID;
                option.textContent = urun.UrunAdi + ' (Miktar: ' + urun.Miktar + ')';
                option.dataset.maxMiktar = urun.Miktar;
                select.appendChild(option);
            });
        });
}

document.getElementById('urunSelect').addEventListener('change', function() {
    const selected = this.options[this.selectedIndex];
    if (selected && selected.dataset.maxMiktar) {
        const miktarInput = document.querySelector('input[name="miktar"]');
        miktarInput.max = selected.dataset.maxMiktar;
    }
});
</script>

<?php include __DIR__ . '/partials/footer.php'; ?>

