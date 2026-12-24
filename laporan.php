<?php
require_once __DIR__ . '/config/database.php';

$pdo = db();
$pageTitle = 'Laporan & Materialized View';
$flashSuccess = '';
$flashError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'refresh_mv') {
    try {
        $pdo->exec('CALL sp_refresh_mv()');
        $flashSuccess = 'Materialized View (mv_rekap_anggota & mv_ringkasan_harian) berhasil diperbarui.';
    } catch (Throwable $e) {
        $flashError = $e->getMessage();
    }
}

$rekapAnggota    = $pdo->query('SELECT * FROM mv_rekap_anggota ORDER BY total_peminjaman DESC, id_anggota ASC')->fetchAll();
$ringkasanHarian = $pdo->query('SELECT * FROM mv_ringkasan_harian ORDER BY tanggal DESC')->fetchAll();

// Query 3C: Buku yang belum pernah dipinjam
$bukuBelumDipinjam = $pdo->query(
    'SELECT b.kode_buku, b.judul_buku, b.stok
     FROM buku b
     LEFT JOIN detail_peminjaman dp ON b.kode_buku = dp.kode_buku
     WHERE dp.id_detail_peminjaman IS NULL'
)->fetchAll();

// Query 3D: Pengembalian dengan denda di atas rata-rata
$dendaTinggi = $pdo->query(
    'SELECT pg.id_pengembalian, a.nama_anggota, pg.denda
     FROM pengembalian pg
     JOIN peminjaman pm ON pg.id_peminjaman = pm.id_peminjaman
     JOIN anggota a     ON pm.id_anggota = a.id_anggota
     WHERE pg.denda > (SELECT AVG(denda) FROM pengembalian)'
)->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Laporan &amp; Materialized View</h1>
        <p>Data dari <code>mv_rekap_anggota</code>, <code>mv_ringkasan_harian</code>, dan kueri analitik DQL.</p>
    </div>
    <form method="post">
        <input type="hidden" name="action" value="refresh_mv">
        <button type="submit" class="btn btn-primary">Refresh Materialized View (sp_refresh_mv)</button>
    </form>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-title">Rekap Anggota (<code>mv_rekap_anggota</code>)</div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Anggota</th>
                        <th>Transaksi</th>
                        <th>Total Buku</th>
                        <th>Total Denda</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rekapAnggota as $r): ?>
                    <tr>
                        <td><code><?= e($r['id_anggota']) ?></code></td>
                        <td><strong><?= e($r['nama_anggota']) ?></strong></td>
                        <td><?= (int) $r['total_peminjaman'] ?></td>
                        <td><?= (int) $r['total_buku_dipinjam'] ?></td>
                        <td><?= e(rupiah($r['total_denda'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-title">Ringkasan Harian (<code>mv_ringkasan_harian</code>)</div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Jumlah Transaksi</th>
                        <th>Jumlah Anggota</th>
                        <th>Total Buku</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$ringkasanHarian): ?>
                    <tr><td colspan="4" class="empty-state">Belum ada data ringkasan.</td></tr>
                <?php else: ?>
                    <?php foreach ($ringkasanHarian as $h): ?>
                        <tr>
                            <td><?= e($h['tanggal']) ?></td>
                            <td><?= (int) $h['jumlah_transaksi'] ?></td>
                            <td><?= (int) $h['jumlah_anggota'] ?></td>
                            <td><?= (int) $h['total_buku_dipinjam'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-title">Buku Belum Pernah Dipinjam</div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Judul Buku</th>
                        <th>Stok</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$bukuBelumDipinjam): ?>
                    <tr><td colspan="3" class="empty-state">Semua buku pernah dipinjam.</td></tr>
                <?php else: ?>
                    <?php foreach ($bukuBelumDipinjam as $b): ?>
                        <tr>
                            <td><code><?= e($b['kode_buku']) ?></code></td>
                            <td><?= e($b['judul_buku']) ?></td>
                            <td><?= (int) $b['stok'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-title">Denda di Atas Rata-Rata</div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID Pengembalian</th>
                        <th>Anggota</th>
                        <th>Denda</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$dendaTinggi): ?>
                    <tr><td colspan="3" class="empty-state">Tidak ada denda di atas rata-rata.</td></tr>
                <?php else: ?>
                    <?php foreach ($dendaTinggi as $d): ?>
                        <tr>
                            <td><code><?= e($d['id_pengembalian']) ?></code></td>
                            <td><?= e($d['nama_anggota']) ?></td>
                            <td><span class="badge badge-danger"><?= e(rupiah($d['denda'])) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
