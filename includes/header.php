<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$navItems = [
    'index.php'        => 'Dashboard',
    'buku.php'         => 'Buku',
    'anggota.php'      => 'Anggota',
    'peminjaman.php'   => 'Peminjaman',
    'pengembalian.php' => 'Pengembalian',
    'laporan.php'      => 'Laporan & MV',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Sistem Perpustakaan') ?> — Perpustakaan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="navbar">
    <div class="nav-inner">
        <a href="index.php" class="brand">
            <span class="brand-title"><span class="brand-light">portal</span><span class="brand-bold">PERPUS</span></span>
            <span class="brand-sub">SISTEM INFORMASI PERPUSTAKAAN</span>
        </a>
        <button type="button" class="nav-toggle" id="navToggle" aria-label="Buka menu navigasi" aria-expanded="false">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <line x1="3" y1="12" x2="21" y2="12"></line>
                <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
        </button>
        <div class="nav-collapse" id="navCollapse">
            <nav class="nav-links">
                <?php foreach ($navItems as $file => $label): ?>
                    <a href="<?= $file ?>" class="<?= $currentPage === $file ? 'active' : '' ?>">
                        <?= e($label) ?>
                    </a>
                <?php endforeach; ?>
            </nav>
            <?php if (!empty($_SESSION['logged_in'])): ?>
                <div class="nav-user">
                    <span class="nav-username"><?= e($_SESSION['username'] ?? 'admin') ?></span>
                    <a href="logout.php" class="nav-logout-btn">Logout</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</header>
<script>
    (function () {
        const toggle = document.getElementById('navToggle');
        const collapse = document.getElementById('navCollapse');
        if (toggle && collapse) {
            toggle.addEventListener('click', function () {
                const isOpen = collapse.classList.toggle('open');
                toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            });
        }
    })();
</script>
<main class="container">
<?php if (!empty($flashSuccess)): ?>
    <div class="alert alert-success"><?= e($flashSuccess) ?></div>
<?php endif; ?>
<?php if (!empty($flashError)): ?>
    <div class="alert alert-danger"><?= e($flashError) ?></div>
<?php endif; ?>
