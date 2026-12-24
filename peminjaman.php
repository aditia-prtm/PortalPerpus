<?php
require_once __DIR__ . '/config/database.php';

$pdo = db();
$pageTitle = 'Transaksi Peminjaman';
$flashSuccess = '';
$flashError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'pinjam') {
    $idPinjam    = trim($_POST['id_peminjaman'] ?? '');
    $idAnggota   = trim($_POST['id_anggota'] ?? '');
    $idPetugas   = trim($_POST['id_petugas'] ?? '');
    $kodeBuku    = trim($_POST['kode_buku'] ?? '');
    $jumlah      = max(1, (int) ($_POST['jumlah_buku'] ?? 1));
    $tglPinjam   = $_POST['tanggal_pinjam'] ?? date('Y-m-d');
    $tglTempo    = $_POST['tanggal_jatuh_tempo'] ?? date('Y-m-d', strtotime('+7 days'));

    try {
        if ($idPinjam === '' || $idAnggota === '' || $idPetugas === '' || $kodeBuku === '') {
            throw new RuntimeException('Semua field peminjaman wajib diisi.');
        }
        if ($tglTempo < $tglPinjam) {
            throw new RuntimeException('Tanggal jatuh tempo tidak boleh sebelum tanggal pinjam.');
        }

        // TCL & Penguncian (sesuai bagian 8A di database/perpustakaan.sql)
        $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $pdo->beginTransaction();

        // X-Lock pada baris buku agar stok aman dari race condition
        $stmtLock = $pdo->prepare('SELECT stok FROM buku WHERE kode_buku = ? FOR UPDATE');
        $stmtLock->execute([$kodeBuku]);
        $stok = $stmtLock->fetchColumn();

        if ($stok === false) {
            throw new RuntimeException("Buku {$kodeBuku} tidak ditemukan.");
        }
        if ((int) $stok < $jumlah) {
            throw new RuntimeException("Stok buku {$kodeBuku} tidak mencukupi (tersedia: {$stok}).");
        }

        $idDetail = nextId($pdo, 'detail_peminjaman', 'id_detail_peminjaman', 'D', 3);

        $stmtPm = $pdo->prepare(
            'INSERT INTO peminjaman (id_peminjaman, id_anggota, id_petugas, tanggal_pinjam, tanggal_jatuh_tempo)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmtPm->execute([$idPinjam, $idAnggota, $idPetugas, $tglPinjam, $tglTempo]);

        $stmtDp = $pdo->prepare(
            'INSERT INTO detail_peminjaman (id_detail_peminjaman, id_peminjaman, kode_buku, id_pengembalian, jumlah_buku)
             VALUES (?, ?, ?, NULL, ?)'
        );
        $stmtDp->execute([$idDetail, $idPinjam, $kodeBuku, $jumlah]);

        $stmtUpd = $pdo->prepare('UPDATE buku SET stok = stok - ? WHERE kode_buku = ? AND stok >= ?');
        $stmtUpd->execute([$jumlah, $kodeBuku, $jumlah]);

        $pdo->commit();
        $flashSuccess = "Peminjaman {$idPinjam} berhasil disimpan (stok buku {$kodeBuku} berkurang {$jumlah}).";
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $flashError = $e->getMessage();
    }
}

$anggotaList = $pdo->query('SELECT id_anggota, nama_anggota FROM anggota ORDER BY nama_anggota ASC')->fetchAll();
$petugasList = $pdo->query('SELECT id_petugas, nama_petugas FROM petugas ORDER BY nama_petugas ASC')->fetchAll();
$bukuList    = $pdo->query('SELECT kode_buku, judul_buku, stok FROM buku ORDER BY judul_buku ASC')->fetchAll();

// Menggunakan Standard View v_detail_peminjaman
$riwayat = $pdo->query('SELECT * FROM v_detail_peminjaman ORDER BY id_peminjaman DESC')->fetchAll();
$suggestedId = nextId($pdo, 'peminjaman', 'id_peminjaman', 'PJ', 3);

require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Transaksi Peminjaman</h1>
        <p>Menggunakan transaksi <code>START TRANSACTION</code> + <code>FOR UPDATE</code> lock pada stok buku.</p>
    </div>
</div>

<div class="card">
    <div class="card-title">Catat Peminjaman Baru</div>
    <form method="post" class="form-grid">
        <input type="hidden" name="action" value="pinjam">
        <div class="form-group">
            <label for="id_peminjaman">ID Peminjaman *</label>
            <input id="id_peminjaman" name="id_peminjaman" required value="<?= e($suggestedId) ?>">
        </div>
        <div class="form-group">
            <label for="id_anggota">Anggota *</label>
            <select id="id_anggota" name="id_anggota" required>
                <option value="">-- Pilih Anggota --</option>
                <?php foreach ($anggotaList as $a): ?>
                    <option value="<?= e($a['id_anggota']) ?>">
                        <?= e($a['id_anggota'] . ' - ' . $a['nama_anggota']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="id_petugas">Petugas *</label>
            <select id="id_petugas" name="id_petugas" required>
                <option value="">-- Pilih Petugas --</option>
                <?php foreach ($petugasList as $p): ?>
                    <option value="<?= e($p['id_petugas']) ?>">
                        <?= e($p['id_petugas'] . ' - ' . $p['nama_petugas']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="kode_buku">Buku *</label>
            <select id="kode_buku" name="kode_buku" required>
                <option value="">-- Pilih Buku --</option>
                <?php foreach ($bukuList as $b): ?>
                    <option value="<?= e($b['kode_buku']) ?>" <?= (int)$b['stok'] <= 0 ? 'disabled' : '' ?>>
                        <?= e($b['kode_buku'] . ' - ' . $b['judul_buku'] . ' (Stok: ' . $b['stok'] . ')') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="jumlah_buku">Jumlah *</label>
            <input id="jumlah_buku" name="jumlah_buku" type="number" min="1" value="1" required>
        </div>
        <div class="form-group">
            <label for="tanggal_pinjam">Tanggal Pinjam *</label>
            <input id="tanggal_pinjam" name="tanggal_pinjam" type="date" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="form-group">
            <label for="tanggal_jatuh_tempo">Jatuh Tempo *</label>
            <input id="tanggal_jatuh_tempo" name="tanggal_jatuh_tempo" type="date" value="<?= date('Y-m-d', strtotime('+7 days')) ?>" required>
        </div>
        <div class="form-group" style="justify-content: flex-end;">
            <button type="submit" class="btn btn-primary">Proses Peminjaman</button>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-title">Riwayat Peminjaman (<code>v_detail_peminjaman</code>)</div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Anggota</th>
                    <th>Petugas</th>
                    <th>Judul Buku</th>
                    <th>Qty</th>
                    <th>Tgl Pinjam</th>
                    <th>Jatuh Tempo</th>
                    <th>Tgl Kembali</th>
                    <th>Denda</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$riwayat): ?>
                <tr><td colspan="9" class="empty-state">Belum ada data peminjaman.</td></tr>
            <?php else: ?>
                <?php foreach ($riwayat as $r): ?>
                    <tr>
                        <td><code><?= e($r['id_peminjaman']) ?></code></td>
                        <td><?= e($r['nama_anggota']) ?></td>
                        <td><?= e($r['nama_petugas']) ?></td>
                        <td><?= e($r['judul_buku']) ?></td>
                        <td><?= (int) $r['jumlah_buku'] ?></td>
                        <td><?= e($r['tanggal_pinjam']) ?></td>
                        <td><?= e($r['tanggal_jatuh_tempo']) ?></td>
                        <td>
                            <?php if ($r['tanggal_kembali']): ?>
                                <span class="badge badge-success"><?= e($r['tanggal_kembali']) ?></span>
                            <?php else: ?>
                                <span class="badge badge-warning">Dipinjam</span>
                            <?php endif; ?>
                        </td>
                        <td><?= $r['denda'] !== null ? e(rupiah($r['denda'])) : '-' ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
