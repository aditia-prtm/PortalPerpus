<?php
define('AUTH_PUBLIC', true);
require_once __DIR__ . '/config/database.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = (string) ($_POST['username'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    if (attemptDemoLogin($username, $password)) {
        header('Location: index.php');
        exit;
    }

    $error = 'Username atau password salah.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — Sistem Perpustakaan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="login-split-page">
    <div class="login-split-layout">
        <!-- Panel Kiri: Gambar Perpustakaan -->
        <section class="login-visual-panel">
            <div class="login-visual-overlay"></div>
            <div class="login-visual-content">
                <div class="login-brand">
                    <div class="login-brand-name">
                        <span class="brand-light">portal</span><span class="brand-bold">PERPUS</span>
                    </div>
                    <div class="login-brand-sub">SISTEM INFORMASI PERPUSTAKAAN</div>
                </div>

                <div class="login-hero">
                    <h2>Kelola koleksi buku lebih baik bersama kami.</h2>
                    <p class="login-hero-sub">
                        Pantau stok buku, data anggota, dan transaksi peminjaman secara terstruktur.
                    </p>
                </div>
            </div>
        </section>

        <!-- Panel Kanan: Form Login -->
        <section class="login-form-panel">
            <div class="login-form-box">
                <div class="login-form-header">
                    <h1>Selamat Datang</h1>
                    <p>Masuk ke akun <span class="accent-text">PortalPerpus</span> Anda</p>
                </div>

                <?php if ($error !== ''): ?>
                    <div class="login-alert-error"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="post" action="login.php" class="login-split-form">
                    <div class="login-field">
                        <label for="username">USERNAME</label>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            value="<?= e($username) ?>"
                            placeholder="Masukkan username"
                            required
                            autofocus
                        >
                    </div>

                    <div class="login-field">
                        <label for="password">PASSWORD</label>
                        <div class="password-input-wrap">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Masukkan kata sandi"
                                required
                            >
                            <button
                                type="button"
                                class="toggle-password"
                                id="togglePassword"
                                aria-label="Tampilkan atau sembunyikan kata sandi"
                            >
                                <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="login-submit-btn">Masuk</button>
                </form>

                <div class="login-divider"></div>

                <div class="login-demo-note">
                    Akun demo: <span class="accent-text"><?= e(DEMO_USERNAME) ?></span> / <span class="accent-text"><?= e(DEMO_PASSWORD) ?></span>
                </div>
            </div>
        </section>
    </div>

    <script>
        const toggleBtn = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        if (toggleBtn && passwordInput) {
            toggleBtn.addEventListener('click', () => {
                const isPassword = passwordInput.type === 'password';
                passwordInput.type = isPassword ? 'text' : 'password';
            });
        }
    </script>
</body>
</html>
