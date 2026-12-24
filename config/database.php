<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

// Konfigurasi koneksi database MariaDB / MySQL
// Sesuaikan dengan pengaturan server lokal Anda (XAMPP / Laragon / MySQL).
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'perpustakaan');
define('DB_USER', 'root');       // Atau gunakan 'admin_perpus' (password: Adm!nPerpus2026#)
define('DB_PASS', '');           // Kosongkan jika memakai root bawaan XAMPP/Laragon

/**
 * Mengembalikan instance PDO tunggal untuk koneksi database.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        http_response_code(500);
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Koneksi Database Gagal</title>';
        echo '<style>body{font-family:system-ui,sans-serif;background:#f8fafc;color:#0f172a;padding:2rem;max-width:720px;margin:auto;}';
        echo '.box{background:#fff;border:1px solid #fecaca;border-left:4px solid #dc2626;padding:1.5rem;border-radius:8px;}';
        echo 'code{background:#f1f5f9;padding:2px 6px;border-radius:4px;}</style></head><body>';
        echo '<div class="box"><h2>Koneksi Database Gagal</h2>';
        echo '<p>Tidak dapat terhubung ke database <code>' . htmlspecialchars(DB_NAME) . '</code>.</p>';
        echo '<p><strong>Pesan error:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>';
        echo '<p>Pastikan MySQL/MariaDB sudah berjalan, file <code>database/perpustakaan.sql</code> sudah diimpor, ';
        echo 'dan kredensial di <code>config/database.php</code> sudah sesuai.</p></div></body></html>';
        exit;
    }
}

/**
 * Escape output HTML untuk mencegah XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Format angka menjadi Rupiah.
 */
function rupiah(float|int|string|null $angka): string
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

/**
 * Generate ID berikutnya berdasarkan prefix dan panjang digit, misal PJ005 -> PJ006.
 */
function nextId(PDO $pdo, string $table, string $column, string $prefix, int $pad = 3): string
{
    $stmt = $pdo->query("SELECT {$column} FROM {$table} WHERE {$column} LIKE '{$prefix}%' ORDER BY LENGTH({$column}) DESC, {$column} DESC LIMIT 1");
    $last = $stmt->fetchColumn();
    if (!$last) {
        return $prefix . str_pad('1', $pad, '0', STR_PAD_LEFT);
    }
    $num = (int) substr((string) $last, strlen($prefix));
    return $prefix . str_pad((string) ($num + 1), $pad, '0', STR_PAD_LEFT);
}
