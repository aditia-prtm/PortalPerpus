<?php
require_once __DIR__ . '/config/database.php';

$pdo = db();
$pageTitle = 'Transaksi Pengembalian';
$flashSuccess = '';
$flashError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'kembali') {
    $idPinjam   = trim($_POST['id_peminjaman'] ?? '');
    $tglKembali = $_POST['tanggal_kembali'] ?? date('Y-m-d');

    try {
        if ($idPinjam === '') {
            throw new RuntimeException('ID Peminjaman tidak valid.');
        }

        $pdo->beginTransaction();

        // Ambil tanggal jatuh tempo & detail buku yang belum dikembalikan
        $stmtPm = $pdo->prepare('SELECT tanggal_jatuh_tempo FROM peminjaman WHERE id_peminjaman = ? FOR UPDATE');
        $stmtPm->execute([$idPinjam]);
        $tglTempo = $stmtPm->fetchColumn();
        if (!$tglTempo) {
            throw new RuntimeException("Peminjaman {$idPinjam} tidak ditemukan.");
        }

        $stmtDetails = $pdo->prepare(
            'SELECT kode_buku, jumlah_buku FROM detail_peminjaman
             WHERE id_peminjaman = ? AND id_pengembalian IS NULL FOR UPDATE'
        );
        $stmtDetails->execute([$idPinjam]);
        $details = $stmtDetails->fetchAll();

        if (!$details) {
            throw new RuntimeException("Semua buku pada peminjaman {$idPinjam} sudah dikembalikan.");
        }

        // Hitung denda Rp2.000/hari keterlambatan (sesuai query bagian 3F)
        $tsKembali = strtotime($tglKembali);
        $tsTempo   = strtotime($tglTempo);
        $hariTelat = max(0, (int) floor(($tsKembali - $tsTempo) / 86400));
        $denda     = $hariTelat * 2000;
        $status    = $hariTelat > 0 ? 'Terlambat' : 'Tepat Waktu';

        $idKembali = nextId($pdo, 'pengembalian', 'id_pengembalian', 'K', 3);

        $stmtIns = $pdo->prepare(
            'INSERT INTO pengembalian (id_pengembalian, id_peminjaman, tanggal_kembali, denda, status_peminjaman)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmtIns->execute([$idKembali, $idPinjam, $tglKembali, $denda, $status]);

        $stmtUpdDetail = $pdo->prepare(
            'UPDATE detail_peminjaman SET id_pengembalian = ? WHERE id_peminjaman = ? AND id_pengembalian IS NULL'
        );
        $stmtUpdDetail->execute([$idKembali, $idPinjam]);

        $stmtUpdStok = $pdo->prepare('UPDATE buku SET stok = stok + ? WHERE kode_buku = ?');
        foreach ($details as $d) {
            $stmtUpdStok->execute([(int) $d['jumlah_buku'], $d['kode_buku']]);
        }

        $pdo->commit();
        $flashSuccess = "Pengembalian {$idKembali} untuk {$idPinjam} berhasil ({$status}, denda: " . rupiah($denda) . ").";
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $flashError = $e->getMessage();
    }
}

// Daftar peminjaman yang masih aktif (belum dikembalikan)
$aktifList = $pdo->query(
    "SELECT pm.id_peminjaman, a.nama_anggota, pm.tanggal_pinjam, pm.tanggal_jatuh_tempo,
            GROUP_CONCAT(CONCAT(b.judul_buku, ' (', dp.jumlah_buku, ')') SEPARATOR ', ') AS daftar_buku
     FROM peminjaman pm
     JOIN anggota a            ON pm.id_anggota = a.id_anggota
     JOIN detail_peminjaman dp ON pm.id_peminjaman = dp.id_peminjaman
     JOIN buku b               ON dp.kode_buku = b.kode_buku
     WHERE dp.id_pengembalian IS NULL
     GROUP BY pm.id_peminjaman, a.nama_anggota, pm.tanggal_pinjam, pm.tanggal_jatuh_tempo
     ORDER BY pm.tanggal_jatuh_tempo ASC"
)->fetchAll();

$riwayatKembali = $pdo->query(
    'SELECT pg.id_pengembalian, pg.id_peminjaman, a.nama_anggota, pm.tanggal_jatuh_tempo,
            pg.tanggal_kembali, pg.denda, pg.status_peminjaman
     FROM pengembalian pg
     JOIN peminjaman pm ON pg.id_peminjaman = pm.id_peminjaman
     JOIN anggota a     ON pm.id_anggota = a.id_anggota
     ORDER BY pg.id_pengembalian DESC'
)->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Transaksi Pengembalian</h1>
        <p>Tarif denda otomatis: <strong>Rp 2.000 / hari</strong> keterlambatan dari tanggal jatuh tempo.</p>
    </div>
</div>

<div class="card">
    <div class="card-title">Peminjaman Belum Dikembalikan (<?= count($aktifList) ?>)</div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID Pinjam</th>
                    <th>Anggota</th>
                    <th>Buku Dipinjam</th>
                    <th>Tgl Pinjam</th>
                    <th>Jatuh Tempo</th>
                    <th>Proses Kembali</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$aktifList): ?>
                <tr><td colspan="6" class="empty-state">Semua buku sudah dikembalikan.</td></tr>
            <?php else: ?>
                <?php foreach ($aktifList as $row): ?>
                    <?php
                    $hariTelat = max(0, (int) floor((strtotime(date('Y-m-d')) - strtotime($row['tanggal_jatuh_tempo'])) / 86400));
                    ?>
                    <tr>
                        <td><code><?= e($row['id_peminjaman']) ?></code></td>
                        <td><strong><?= e($row['nama_anggota']) ?></strong></td>
                        <td><?= e($row['daftar_buku']) ?></td>
                        <td><?= e($row['tanggal_pinjam']) ?></td>
                        <td>
                            <span class="badge <?= $hariTelat > 0 ? 'badge-danger' : 'badge-info' ?>">
                                <?= e($row['tanggal_jatuh_tempo']) ?>
                                <?= $hariTelat > 0 ? "(Telat {$hariTelat} hr)" : '' ?>
                            </span>
                        </td>
                        <td>
                            <form method="post" class="inline-form">
                                <input type="hidden" name="action" value="kembali">
                                <input type="hidden" name="id_peminjaman" value="<?= e($row['id_peminjaman']) ?>">
                                <input type="date" name="tanggal_kembali" value="<?= date('Y-m-d') ?>" required style="padding: 0.3rem 0.5rem;">
                                <button type="submit" class="btn btn-success btn-sm">Kembalikan</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-title">Riwayat Pengembalian (<code>pengembalian</code>)</div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID Kembali</th>
                    <th>ID Pinjam</th>
                    <th>Anggota</th>
                    <th>Jatuh Tempo</th>
                    <th>Tgl Kembali</th>
                    <th>Status</th>
                    <th>Denda</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$riwayatKembali): ?>
                <tr><td colspan="7" class="empty-state">Belum ada riwayat pengembalian.</td></tr>
            <?php else: ?>
                <?php foreach ($riwayatKembali as $k): ?>
                    <tr>
                        <td><code><?= e($k['id_pengembalian']) ?></code></td>
                        <td><code><?= e($k['id_peminjaman']) ?></code></td>
                        <td><?= e($k['nama_anggota']) ?></td>
                        <td><?= e($k['tanggal_jatuh_tempo']) ?></td>
                        <td><?= e($k['tanggal_kembali']) ?></td>
                        <td>
                            <span class="badge <?= $k['status_peminjaman'] === 'Terlambat' ? 'badge-danger' : 'badge-success' ?>">
                                <?= e($k['status_peminjaman']) ?>
                            </span>
                        </td>
                        <td><?= e(rupiah($k['denda'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
