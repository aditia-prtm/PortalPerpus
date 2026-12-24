<?php
require_once __DIR__ . '/config/database.php';

$pdo = db();
$pageTitle = 'Dashboard';

$totalBuku    = (int) $pdo->query("SELECT COUNT(*) FROM buku")->fetchColumn();
$totalStok    = (int) $pdo->query("SELECT COALESCE(SUM(stok), 0) FROM buku")->fetchColumn();
$totalAnggota = (int) $pdo->query("SELECT COUNT(*) FROM anggota")->fetchColumn();
$aktifCount   = (int) $pdo->query("SELECT COUNT(*) FROM detail_peminjaman WHERE id_pengembalian IS NULL")->fetchColumn();

// Menggunakan Standard View dari database/perpustakaan.sql
$peminjamanAktif = $pdo->query("SELECT * FROM v_peminjaman_aktif ORDER BY tanggal_jatuh_tempo ASC")->fetchAll();
$bukuPopuler     = $pdo->query("SELECT * FROM v_buku_populer ORDER BY total_dipinjam DESC, judul_buku ASC LIMIT 6")->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Dashboard Perpustakaan</h1>
        <p>Ringkasan stok buku, anggota, dan transaksi peminjaman aktif.</p>
    </div>
    <div class="inline-form">
        <a href="peminjaman.php" class="btn btn-primary">+ Peminjaman Baru</a>
        <a href="pengembalian.php" class="btn btn-outline">Proses Pengembalian</a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Judul Buku</div>
        <div class="stat-value"><?= $totalBuku ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Total Stok Tersedia</div>
        <div class="stat-value"><?= $totalStok ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Anggota Terdaftar</div>
        <div class="stat-value"><?= $totalAnggota ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Buku Sedang Dipinjam</div>
        <div class="stat-value"><?= $aktifCount ?></div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-title">
            <span>Peminjaman Aktif (<code>v_peminjaman_aktif</code>)</span>
            <a href="pengembalian.php" class="btn btn-outline btn-sm">Kelola</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Anggota</th>
                        <th>Judul Buku</th>
                        <th>Tgl Pinjam</th>
                        <th>Jatuh Tempo</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$peminjamanAktif): ?>
                    <tr><td colspan="4" class="empty-state">Tidak ada peminjaman aktif.</td></tr>
                <?php else: ?>
                    <?php foreach ($peminjamanAktif as $row): ?>
                        <?php $terlambat = strtotime($row['tanggal_jatuh_tempo']) < strtotime(date('Y-m-d')); ?>
                        <tr>
                            <td>
                                <strong><?= e($row['nama_anggota']) ?></strong><br>
                                <small style="color: var(--muted);"><?= e($row['no_telepon']) ?></small>
                            </td>
                            <td><?= e($row['judul_buku']) ?></td>
                            <td><?= e($row['tanggal_pinjam']) ?></td>
                            <td>
                                <span class="badge <?= $terlambat ? 'badge-danger' : 'badge-info' ?>">
                                    <?= e($row['tanggal_jatuh_tempo']) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-title">
            <span>Buku Terpopuler (<code>v_buku_populer</code>)</span>
            <a href="buku.php" class="btn btn-outline btn-sm">Semua Buku</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Judul Buku</th>
                        <th>Stok</th>
                        <th>Total Dipinjam</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$bukuPopuler): ?>
                    <tr><td colspan="4" class="empty-state">Belum ada data buku.</td></tr>
                <?php else: ?>
                    <?php foreach ($bukuPopuler as $row): ?>
                        <tr>
                            <td><code><?= e($row['kode_buku']) ?></code></td>
                            <td><?= e($row['judul_buku']) ?></td>
                            <td>
                                <span class="badge <?= (int)$row['stok'] > 0 ? 'badge-success' : 'badge-danger' ?>">
                                    <?= (int) $row['stok'] ?>
                                </span>
                            </td>
                            <td><strong><?= (int) $row['total_dipinjam'] ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
