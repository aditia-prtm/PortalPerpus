<?php
require_once __DIR__ . '/config/database.php';

$pdo = db();
$pageTitle = 'Anggota & Petugas';
$flashSuccess = '';
$flashError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_anggota') {
    try {
        $id      = trim($_POST['id_anggota'] ?? '');
        $nama    = trim($_POST['nama_anggota'] ?? '');
        $alamat  = trim($_POST['alamat'] ?? '');
        $telp    = trim($_POST['no_telepon'] ?? '');
        $email   = trim($_POST['email'] ?? '');
        $tanggal = $_POST['tanggal_bergabung'] ?: date('Y-m-d');

        if ($id === '' || $nama === '') {
            throw new RuntimeException('ID Anggota dan Nama Anggota wajib diisi.');
        }

        $stmt = $pdo->prepare(
            'INSERT INTO anggota (id_anggota, nama_anggota, alamat, no_telepon, email, tanggal_bergabung)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $id,
            $nama,
            $alamat ?: null,
            $telp ?: null,
            $email ?: null,
            $tanggal,
        ]);
        $flashSuccess = "Anggota {$nama} ({$id}) berhasil didaftarkan.";
    } catch (Throwable $e) {
        $flashError = $e->getMessage();
    }
}

$anggotaList = $pdo->query(
    'SELECT a.id_anggota, a.nama_anggota, a.alamat, a.no_telepon, a.email, a.tanggal_bergabung,
            COUNT(DISTINCT pm.id_peminjaman) AS total_peminjaman,
            COALESCE(SUM(dp.jumlah_buku), 0) AS total_buku_dipinjam
     FROM anggota a
     LEFT JOIN peminjaman pm ON a.id_anggota = pm.id_anggota
     LEFT JOIN detail_peminjaman dp ON pm.id_peminjaman = dp.id_peminjaman
     GROUP BY a.id_anggota, a.nama_anggota, a.alamat, a.no_telepon, a.email, a.tanggal_bergabung
     ORDER BY a.id_anggota ASC'
)->fetchAll();

$petugasList = $pdo->query('SELECT * FROM petugas ORDER BY id_petugas ASC')->fetchAll();
$suggestedId = nextId($pdo, 'anggota', 'id_anggota', 'A', 3);

require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Anggota &amp; Petugas</h1>
        <p>Daftar anggota perpustakaan beserta total aktivitas peminjaman.</p>
    </div>
</div>

<div class="card">
    <div class="card-title">Tambah Anggota Baru</div>
    <form method="post" class="form-grid">
        <input type="hidden" name="action" value="create_anggota">
        <div class="form-group">
            <label for="id_anggota">ID Anggota *</label>
            <input id="id_anggota" name="id_anggota" required value="<?= e($suggestedId) ?>">
        </div>
        <div class="form-group">
            <label for="nama_anggota">Nama Lengkap *</label>
            <input id="nama_anggota" name="nama_anggota" required placeholder="Nama anggota">
        </div>
        <div class="form-group">
            <label for="no_telepon">No. Telepon</label>
            <input id="no_telepon" name="no_telepon" placeholder="08xxxxxxxxxx">
        </div>
        <div class="form-group">
            <label for="email">Email (Unik)</label>
            <input id="email" name="email" type="email" placeholder="nama@email.com">
        </div>
        <div class="form-group">
            <label for="tanggal_bergabung">Tanggal Bergabung</label>
            <input id="tanggal_bergabung" name="tanggal_bergabung" type="date" value="<?= date('Y-m-d') ?>">
        </div>
        <div class="form-group">
            <label for="alamat">Alamat</label>
            <input id="alamat" name="alamat" placeholder="Alamat lengkap">
        </div>
        <div class="form-group" style="justify-content: flex-end;">
            <button type="submit" class="btn btn-primary">Daftarkan Anggota</button>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-title">Daftar Anggota (<?= count($anggotaList) ?>)</div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama</th>
                    <th>Kontak</th>
                    <th>Alamat</th>
                    <th>Bergabung</th>
                    <th>Total Pinjam</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($anggotaList as $a): ?>
                <tr>
                    <td><code><?= e($a['id_anggota']) ?></code></td>
                    <td><strong><?= e($a['nama_anggota']) ?></strong></td>
                    <td>
                        <?= e($a['no_telepon'] ?? '-') ?><br>
                        <small style="color: var(--muted);"><?= e($a['email'] ?? '-') ?></small>
                    </td>
                    <td><?= e($a['alamat'] ?? '-') ?></td>
                    <td><?= e($a['tanggal_bergabung'] ?? '-') ?></td>
                    <td>
                        <span class="badge badge-info">
                            <?= (int) $a['total_peminjaman'] ?> transaksi (<?= (int) $a['total_buku_dipinjam'] ?> buku)
                        </span>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-title">Daftar Petugas (<code>petugas</code>)</div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama Petugas</th>
                    <th>Username</th>
                    <th>Jabatan</th>
                    <th>No. Telepon</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($petugasList as $p): ?>
                <tr>
                    <td><code><?= e($p['id_petugas']) ?></code></td>
                    <td><strong><?= e($p['nama_petugas']) ?></strong></td>
                    <td><code><?= e($p['username']) ?></code></td>
                    <td><?= e($p['jabatan'] ?? '-') ?></td>
                    <td><?= e($p['no_telepon'] ?? '-') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
