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
</header>
<main class="container">
<?php if (!empty($flashSuccess)): ?>
    <div class="alert alert-success"><?= e($flashSuccess) ?></div>
<?php endif; ?>
<?php if (!empty($flashError)): ?>
    <div class="alert alert-danger"><?= e($flashError) ?></div>
<?php endif; ?>
