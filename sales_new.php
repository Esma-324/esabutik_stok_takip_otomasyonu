<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$pageTitle = 'Yeni Satış - Esa Butik';
$user = $_SESSION['user'];
$message = '';
$messageType = '';

// Ürünleri çek
$sqlProducts = "SELECT u.UrunID, u.UrunAdi, u.SatisFiyati, ISNULL(s.Miktar, 0) AS StokMiktari
                FROM Urunler u
                LEFT JOIN Stoklar s ON s.UrunID = u.UrunID
                WHERE u.Aktif = 1 AND ISNULL(s.Miktar, 0) > 0
                ORDER BY u.UrunAdi";
$stmtP = db_query($conn, $sqlProducts);
$products = db_fetch_all($stmtP);

// Satış işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $urunID = (int)($_POST['urun_id'] ?? 0);
    $miktar = (int)($_POST['miktar'] ?? 0);
    $indirim = (float)($_POST['indirim'] ?? 0);

    if ($urunID && $miktar > 0) {
        // Ürün bilgisi
        $sqlU = "SELECT u.SatisFiyati, ISNULL(s.Miktar, 0) AS StokMiktari
                 FROM Urunler u
                 LEFT JOIN Stoklar s ON s.UrunID = u.UrunID
                 WHERE u.UrunID = ?";
        $stmtU = db_query($conn, $sqlU, [$urunID]);
        $urun = sqlsrv_fetch_array($stmtU, SQLSRV_FETCH_ASSOC);
        sqlsrv_free_stmt($stmtU);

        if (!$urun || $urun['StokMiktari'] < $miktar) {
            $message = 'Yetersiz stok!';
            $messageType = 'danger';
        } else {
            $birimFiyat = $urun['SatisFiyati'];
            $toplamTutar = $birimFiyat * $miktar;
            $netTutar = $toplamTutar - $indirim;

            // Satış kaydı
            $sqlSatis = "INSERT INTO Satislar (MusteriID, KasiyerID, ToplamTutar, IndirimTutar)
                         VALUES (NULL, ?, ?, ?)";
            db_query($conn, $sqlSatis, [$user['KullaniciID'], $toplamTutar, $indirim]);

            // Son eklenen satış ID
            $sqlID = "SELECT SCOPE_IDENTITY() AS SatisID";
            $stmtID = db_query($conn, $sqlID);
            $row = sqlsrv_fetch_array($stmtID, SQLSRV_FETCH_ASSOC);
            $satisID = $row['SatisID'];
            sqlsrv_free_stmt($stmtID);

            // Satış detayı
            $sqlDetay = "INSERT INTO SatisDetaylari (SatisID, UrunID, Miktar, BirimFiyat)
                         VALUES (?, ?, ?, ?)";
            db_query($conn, $sqlDetay, [$satisID, $urunID, $miktar, $birimFiyat]);

            // Stok güncelle
            $sqlStok = "UPDATE Stoklar SET Miktar = Miktar - ? WHERE UrunID = ?";
            db_query($conn, $sqlStok, [$miktar, $urunID]);

            // Hareket türü ID (SATIS = 1)
            $sqlHareket = "INSERT INTO StokHareketleri (UrunID, Miktar, HareketTuruID, KullaniciID, Aciklama)
                           VALUES (?, ?, 1, ?, ?)";
            db_query($conn, $sqlHareket, [$urunID, -$miktar, $user['KullaniciID'], 'Satış #' . $satisID]);

            $message = 'Satış başarıyla kaydedildi! Toplam: ₺' . number_format($netTutar, 2, ',', '.');
            $messageType = 'success';
            
            // Ürünleri yeniden çek
            $stmtP = db_query($conn, $sqlProducts);
            $products = db_fetch_all($stmtP);
        }
    } else {
        $message = 'Lütfen ürün ve miktar seçin.';
        $messageType = 'danger';
    }
}
?>
<?php include __DIR__ . '/partials/header.php'; ?>

<div class="breadcrumb">
    <a href="dashboard.php">Anasayfa</a> / <span>YENİ SATIŞ</span>
</div>

<div class="container">
    <h1 class="page-title">Yeni Satış Oluştur</h1>
    
    <?php if ($message): ?>
        <div class="alert alert-<?= $messageType ?>"><?= $message ?></div>
    <?php endif; ?>
    
    <div class="card" style="max-width: 500px;">
        <form method="POST">
            <div class="form-group">
                <label>Ürün Seçin</label>
                <select name="urun_id" id="urunSelect" required>
                    <option value="">-- Ürün seçin --</option>
                    <?php foreach ($products as $p): ?>
                        <option value="<?= $p['UrunID'] ?>" 
                                data-fiyat="<?= $p['SatisFiyati'] ?>" 
                                data-stok="<?= $p['StokMiktari'] ?>">
                            <?= htmlspecialchars($p['UrunAdi']) ?> 
                            (Stok: <?= $p['StokMiktari'] ?>) - 
                            ₺<?= number_format($p['SatisFiyati'], 2, ',', '.') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Miktar</label>
                <input type="number" name="miktar" id="miktar" min="1" value="1" required>
            </div>
            <div class="form-group">
                <label>İndirim (₺)</label>
                <input type="number" name="indirim" id="indirim" min="0" step="0.01" value="0">
            </div>
            <div class="form-group">
                <label>Toplam Tutar</label>
                <input type="text" id="toplam" readonly style="background: #f5f5f5; font-weight: 600;">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Satışı Tamamla</button>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const urunSelect = document.getElementById('urunSelect');
    const miktarInput = document.getElementById('miktar');
    const indirimInput = document.getElementById('indirim');
    const toplamInput = document.getElementById('toplam');

    function hesapla() {
        const selected = urunSelect.options[urunSelect.selectedIndex];
        const fiyat = parseFloat(selected.dataset.fiyat) || 0;
        const miktar = parseInt(miktarInput.value) || 0;
        const indirim = parseFloat(indirimInput.value) || 0;
        const toplam = (fiyat * miktar) - indirim;
        toplamInput.value = '₺' + toplam.toFixed(2).replace('.', ',');
    }

    urunSelect.addEventListener('change', hesapla);
    miktarInput.addEventListener('input', hesapla);
    indirimInput.addEventListener('input', hesapla);
});
</script>

</body>
</html>
