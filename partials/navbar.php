<?php
if (!isset($_SESSION)) {
    session_start();
}
$user = $_SESSION['user'] ?? null;
?>
<header class="navbar">
    <div class="navbar-left">
        <span class="navbar-brand">Esa Butik</span>
        <nav>
            <?php if ($user): ?>
                <?php 
                $rolAdi = strtolower($user['RolAdi'] ?? '');
                $isMusteri = ($rolAdi === 'müşteri' || $rolAdi === 'musteri');
                ?>
                
                <?php if ($isMusteri): ?>
                    <!-- Müşteri Menüsü -->
                    <a href="index.php">Ana Sayfa</a>
                    <a href="products.php">Ürünler</a>
                    <a href="cart.php">Sepetim</a>
                    <a href="sales_history.php">Siparişlerim</a>
                <?php else: ?>
                    <!-- Yönetici/Kasiyer/Depo Menüsü -->
                    <a href="dashboard.php">Ana Sayfa</a>
                    <a href="products.php">Ürünler</a>
                    <a href="sales_new.php">Satış</a>
                    <a href="sales_history.php">Satış Geçmişi</a>
                    <a href="customers.php">Müşteriler</a>
                    <a href="stock_alerts.php">Kritik Stok</a>
                    <a href="stock_movements.php">Stok Hareketleri</a>
                    <a href="reports_detailed.php">Raporlar</a>
                    <?php if ($rolAdi === 'yonetici'): ?>
                        <a href="campaigns.php">Kampanyalar</a>
                        <a href="suppliers.php">Tedarikçiler</a>
                        <a href="user_add.php">Kullanıcı Ekle</a>
                    <?php endif; ?>
                    <?php if (in_array($rolAdi, ['yonetici', 'depo'])): ?>
                        <!-- Yönetici ve Depo için ek menüler -->
                    <?php endif; ?>
                <?php endif; ?>
            <?php else: ?>
                <!-- Misafir Menüsü -->
                <a href="index.php">Ana Sayfa</a>
                <a href="products.php">Ürünler</a>
                <a href="cart.php">Sepetim</a>
            <?php endif; ?>
        </nav>
    </div>
    <div class="navbar-right">
        <?php if ($user): ?>
            <span class="badge"><?= htmlspecialchars($user['RolAdi']) ?></span>
            <span><?= htmlspecialchars($user['AdSoyad'] ?? $user['KullaniciAdi']) ?></span>
            <a href="logout.php" class="btn btn-small">Çıkış</a>
        <?php else: ?>
            <a href="login.php" class="btn btn-small">Giriş</a>
            <a href="register.php" class="btn btn-small" style="margin-left: 10px;">Kayıt Ol</a>
        <?php endif; ?>
    </div>
</header>


