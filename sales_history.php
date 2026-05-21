<?php
session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$pageTitle = 'Satış Geçmişi - Esa Butik';
$user = $_SESSION['user'];

// Filtreler
$baslangic = $_GET['baslangic'] ?? '';
$bitis = $_GET['bitis'] ?? '';
$musteriID = isset($_GET['musteri']) ? (int)$_GET['musteri'] : 0;

// Kullanıcı rolüne göre filtreleme
$isYonetici = hasRole('Yönetici');
$userMusteriID = null;

// Müşteri rolündeki kullanıcılar kendi KullaniciID'siyle eşleşir
if (!$isYonetici && isset($user['RolAdi'])) {
    $rolAdi = strtolower($user['RolAdi']);
    
    if ($rolAdi === 'müşteri' || $rolAdi === 'musteri') {
        $userMusteriID = $user['KullaniciID'];
    }
}

// Satışları çek
$sql = "SELECT s.SatisID, s.SatisTarihi, s.ToplamTutar, s.IndirimTutar, s.NetTutar,
               m.AdSoyad AS MusteriAdi, u.KullaniciAdi AS KasiyerAdi
        FROM Satislar s
        LEFT JOIN Kullanicilar m ON m.KullaniciID = s.MusteriID
        LEFT JOIN Kullanicilar u ON u.KullaniciID = s.KasiyerID
        WHERE 1=1";
$params = [];

// Yönetici değilse sadece kendi satışlarını göster
if (!$isYonetici) {
    if ($userMusteriID !== null) {
        // Müşteri rolü: MusteriID ile eşleşen satışları göster
        $sql .= " AND s.MusteriID = ?";
        $params[] = $userMusteriID;
    } else {
        // Kasiyer rolü veya diğer: KasiyerID ile eşleşen satışları göster
        $sql .= " AND s.KasiyerID = ?";
        $params[] = $user['KullaniciID'];
    }
}

if (!empty($baslangic)) {
    $sql .= " AND CAST(s.SatisTarihi AS DATE) >= ?";
    $params[] = $baslangic;
}

if (!empty($bitis)) {
    $sql .= " AND CAST(s.SatisTarihi AS DATE) <= ?";
    $params[] = $bitis;
}

// Yöneticiler için müşteri filtresi
if ($isYonetici && $musteriID > 0) {
    $sql .= " AND s.MusteriID = ?";
    $params[] = $musteriID;
}

$sql .= " ORDER BY s.SatisTarihi DESC";

$stmt = db_query($conn, $sql, $params);
$satislar = db_fetch_all($stmt);

// Müşterileri çek (filtre için, müşteri rolündeki Kullanicilar)
$sqlMusteriler = "SELECT k.KullaniciID AS MusteriID, k.AdSoyad AS MusteriAdi
                  FROM Kullanicilar k
                  JOIN Roller r ON r.RolID = k.RolID
                  WHERE LOWER(r.RolAdi) IN (LOWER('Müşteri'), LOWER('Musteri'))
                  ORDER BY k.AdSoyad";
$stmtMusteriler = db_query($conn, $sqlMusteriler);
$musteriler = db_fetch_all($stmtMusteriler);

// Toplam istatistikler
$sqlToplam = "SELECT COUNT(*) AS ToplamSatis, SUM(NetTutar) AS ToplamTutar, SUM(IndirimTutar) AS ToplamIndirim
              FROM Satislar s WHERE 1=1";
$toplamParams = [];

// Yönetici değilse sadece kendi satışlarını göster
if (!$isYonetici) {
    if ($userMusteriID !== null) {
        $sqlToplam .= " AND s.MusteriID = ?";
        $toplamParams[] = $userMusteriID;
    } else {
        $sqlToplam .= " AND s.KasiyerID = ?";
        $toplamParams[] = $user['KullaniciID'];
    }
}

if (!empty($baslangic)) {
    $sqlToplam .= " AND CAST(s.SatisTarihi AS DATE) >= ?";
    $toplamParams[] = $baslangic;
}
if (!empty($bitis)) {
    $sqlToplam .= " AND CAST(s.SatisTarihi AS DATE) <= ?";
    $toplamParams[] = $bitis;
}
// Yöneticiler için müşteri filtresi
if ($isYonetici && $musteriID > 0) {
    $sqlToplam .= " AND s.MusteriID = ?";
    $toplamParams[] = $musteriID;
}
$stmtToplam = db_query($conn, $sqlToplam, $toplamParams);
$toplam = sqlsrv_fetch_array($stmtToplam, SQLSRV_FETCH_ASSOC);
sqlsrv_free_stmt($stmtToplam);
?>
<?php include __DIR__ . '/partials/header.php'; ?>

<div class="breadcrumb">
    <a href="dashboard.php">Anasayfa</a> / <span>SATIŞ GEÇMİŞİ</span>
</div>

<div class="container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <h1 class="page-title">Satış Geçmişi</h1>
        <a href="export_excel.php?type=sales&baslangic=<?= htmlspecialchars($baslangic) ?>&bitis=<?= htmlspecialchars($bitis) ?>" class="btn btn-primary"><i class="fas fa-file-excel"></i> Excel Export</a>
    </div>
    
    <!-- Filtreler -->
    <div class="card" style="margin-bottom: 30px;">
        <form method="GET" style="display: grid; grid-template-columns: 1fr 1fr <?= $isYonetici ? '1fr' : '' ?> auto; gap: 15px; align-items: center;">
            <div class="form-group">
                <label>Başlangıç Tarihi</label>
                <input type="date" name="baslangic" value="<?= htmlspecialchars($baslangic) ?>">
            </div>
            <div class="form-group">
                <label>Bitiş Tarihi</label>
                <input type="date" name="bitis" value="<?= htmlspecialchars($bitis) ?>">
            </div>
            <?php if ($isYonetici): ?>
            <div class="form-group">
                <label>Müşteri</label>
                <select name="musteri">
                    <option value="">Tümü</option>
                    <?php foreach ($musteriler as $m): ?>
                        <option value="<?= $m['MusteriID'] ?>" <?= $musteriID == $m['MusteriID'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($m['MusteriAdi']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <div style="display: flex; gap: 10px; align-items: center;">
                <button type="submit" class="btn btn-primary">FİLTRELE</button>
                <a href="sales_history.php" class="btn btn-outline">TEMİZLE</a>
            </div>
        </form>
    </div>
    
    <!-- Özet -->
    <div class="dashboard-grid" style="margin-bottom: 30px;">
        <div class="card" style="text-align: center; display: flex; flex-direction: column; justify-content: center; align-items: center;">
            <div style="font-size: 2rem; margin-bottom: 10px;"><i class="fas fa-chart-bar"></i></div>
            <div style="font-size: 0.85rem; color: #888; margin-bottom: 5px;">Toplam Satış</div>
            <div style="font-size: 1.5rem; font-weight: 600;"><?= (int)($toplam['ToplamSatis'] ?? 0) ?></div>
        </div>
        <div class="card" style="text-align: center; display: flex; flex-direction: column; justify-content: center; align-items: center;">
            <div style="font-size: 2rem; margin-bottom: 10px;"><i class="fas fa-money-bill-wave"></i></div>
            <div style="font-size: 0.85rem; color: #888; margin-bottom: 5px;">Toplam Tutar</div>
            <div style="font-size: 1.5rem; font-weight: 600;">₺<?= number_format($toplam['ToplamTutar'] ?? 0, 2, ',', '.') ?></div>
        </div>
        <div class="card" style="text-align: center; display: flex; flex-direction: column; justify-content: center; align-items: center;">
            <div style="font-size: 2rem; margin-bottom: 10px;"><i class="fas fa-gift"></i></div>
            <div style="font-size: 0.85rem; color: #888; margin-bottom: 5px;">Toplam İndirim</div>
            <div style="font-size: 1.5rem; font-weight: 600;">₺<?= number_format($toplam['ToplamIndirim'] ?? 0, 2, ',', '.') ?></div>
        </div>
    </div>
    
    <?php if (empty($satislar)): ?>
        <div class="alert alert-warning">Seçilen kriterlere uygun satış bulunamadı.</div>
    <?php else: ?>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Satış No</th>
                        <th>Tarih</th>
                        <th>Müşteri</th>
                        <th>Kasiyer</th>
                        <th>Toplam</th>
                        <th>İndirim</th>
                        <th>Net Tutar</th>
                        <th>İşlemler</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($satislar as $satis): ?>
                        <tr>
                            <td><strong>#<?= $satis['SatisID'] ?></strong></td>
                            <td><?= date('d.m.Y H:i', strtotime($satis['SatisTarihi']->format('Y-m-d H:i:s'))) ?></td>
                            <td><?= htmlspecialchars($satis['MusteriAdi'] ?? 'Misafir') ?></td>
                            <td><?= htmlspecialchars($satis['KasiyerAdi'] ?? '-') ?></td>
                            <td>₺<?= number_format($satis['ToplamTutar'], 2, ',', '.') ?></td>
                            <td>₺<?= number_format($satis['IndirimTutar'] ?? 0, 2, ',', '.') ?></td>
                            <td><strong>₺<?= number_format($satis['NetTutar'], 2, ',', '.') ?></strong></td>
                            <td>
                                <a href="sale_detail.php?id=<?= $satis['SatisID'] ?>" class="btn-edit"><i class="fas fa-file-alt"></i> Detay</a>
                                <a href="invoice.php?id=<?= $satis['SatisID'] ?>" target="_blank" class="btn-edit" style="margin-left: 5px;"><i class="fas fa-print"></i> Yazdır</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>

