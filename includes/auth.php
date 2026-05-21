<?php

function isLoggedIn(): bool
{
    return isset($_SESSION['user']);
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit;
    }
}

function hasRole(string $roleName): bool
{
    if (!isLoggedIn()) {
        return false;
    }
    $userRole = strtolower($_SESSION['user']['RolAdi'] ?? '');
    $checkRole = strtolower($roleName);
    
    // Türkçe karakter normalizasyonu (Yönetici ve Yonetici aynı kabul edilir)
    $userRole = str_replace(['ö', 'ü', 'ş', 'ı', 'ğ', 'ç'], ['o', 'u', 's', 'i', 'g', 'c'], $userRole);
    $checkRole = str_replace(['ö', 'ü', 'ş', 'ı', 'ğ', 'ç'], ['o', 'u', 's', 'i', 'g', 'c'], $checkRole);
    
    return $userRole === $checkRole;
}

function requireRole($roles): void
{
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit;
    }
    $userRole = strtolower($_SESSION['user']['RolAdi'] ?? '');
    
    // Türkçe karakter normalizasyonu
    $userRole = str_replace(['ö', 'ü', 'ş', 'ı', 'ğ', 'ç'], ['o', 'u', 's', 'i', 'g', 'c'], $userRole);
    
    // String veya array kabul et
    if (is_string($roles)) {
        $roles = [$roles];
    }
    
    $rolesLower = array_map(function($role) {
        $normalized = strtolower($role);
        return str_replace(['ö', 'ü', 'ş', 'ı', 'ğ', 'ç'], ['o', 'u', 's', 'i', 'g', 'c'], $normalized);
    }, $roles);
    
    if (!in_array($userRole, $rolesLower, true)) {
        http_response_code(403);
        echo "Bu sayfaya erişim yetkiniz yok.";
        exit;
    }
}

function login($conn, string $username, string $password)
{
    $sql = "SELECT u.KullaniciID, u.KullaniciAdi, u.AdSoyad, u.Sifre, r.RolAdi
            FROM Kullanicilar u
            JOIN Roller r ON r.RolID = u.RolID
            WHERE u.KullaniciAdi = ? AND u.Aktif = 1";
    $stmt = db_query($conn, $sql, [$username]);
    $user = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    sqlsrv_free_stmt($stmt);
    if (!$user) {
        return false;
    }
    // Basitlik için şimdilik düz karşılaştırma (isteğe göre password_hash kullanılabilir)
    if ($user['Sifre'] === $password) {
        unset($user['Sifre']);
        return $user;
    }
    return false;
}


