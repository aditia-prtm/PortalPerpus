<?php

declare(strict_types=1);

define('DEMO_USERNAME', 'admin');
define('DEMO_PASSWORD', 'admin123');

/**
 * Memulai PHP session jika belum aktif.
 */
function ensureSession(): void
{
    if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
        session_start();
    }
}

/**
 * Mengecek apakah user sudah login.
 */
function isLoggedIn(): bool
{
    ensureSession();
    return !empty($_SESSION['logged_in']);
}

/**
 * Mewajibkan login untuk mengakses halaman.
 */
function requireLogin(): void
{
    if (PHP_SAPI === 'cli' || defined('AUTH_PUBLIC')) {
        return;
    }
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Memproses login demo dengan username dan password khusus.
 */
function attemptDemoLogin(string $username, string $password): bool
{
    if (hash_equals(DEMO_USERNAME, trim($username)) && hash_equals(DEMO_PASSWORD, $password)) {
        ensureSession();
        session_regenerate_id(true);
        $_SESSION['logged_in'] = true;
        $_SESSION['username'] = DEMO_USERNAME;
        return true;
    }
    return false;
}

/**
 * Menghapus sesi login user.
 */
function logoutUser(): void
{
    ensureSession();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}
