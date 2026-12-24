<?php
require_once __DIR__ . '/config/database.php';

$pdo = db();
$pageTitle = 'Data Buku';
$flashSuccess = '';
$flashError = '';

// Handle POST: Tambah / Update Stok / Hapus Buku
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'create') {
            $kode     = trim($_POST['kode_buku'] ?? '');
            $judul    = trim($_POST['judul_buku'] ?? '');
            $pengarang = trim($_POST['pengarang'] ?? '');
            $penerbit  = trim($_POST['penerbit'] ?? '');
            $tahun    = $_POST['tahun_terbit'] !== '' ? (int) $_POST['tahun_terbit'] : null;
            $stok     = max(0, (int) ($_POST['stok'] ?? 0));

            if ($kode === '' || $judul === '') {
                throw new RuntimeException('Kode buku dan judul buku wajib diisi.');
            }

            $stmt = $pdo->prepare(
                'INSERT INTO buku (kode_buku, judul_buku, pengarang, penerbit, tahun_terbit, stok)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$kode, $judul, $pengarang ?: null, $penerbit ?: null, $tahun, $stok]);
            $flashSuccess = "Buku {$kode} berhasil ditambahkan.";
        } elseif ($action === 'update_stok') {
            $kode = trim($_POST['kode_buku'] ?? '');
            $stok = (int) ($_POST['stok'] ?? 0);
            if ($stok < 0) {
                throw new RuntimeException('Stok tidak boleh negatif.');
            }
            $stmt = $pdo->prepare('UPDATE buku SET stok = ? WHERE kode_buku = ?');
            $stmt->execute([$stok, $kode]);
            $flashSuccess = "Stok buku {$kode} diperbarui menjadi {$stok}.";
        } elseif ($action === 'delete') {
            $kode = trim($_POST['kode_buku'] ?? '');
            $stmt = $pdo->prepare('DELETE FROM buku WHERE kode_buku = ?');
            $stmt->execute([$kode]);
            $flashSuccess = "Buku {$kode} berhasil dihapus.";
        }
    } catch (Throwable $e) {
        $flashError = $e->getMessage();
    }
}

$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $stmt = $pdo->prepare(
        'SELECT * FROM buku WHERE judul_buku LIKE ? OR kode_buku LIKE ? ORDER BY kode_buku ASC'
    );
    // Prefix search pada judul_buku memakai index idx_buku_judul
    $stmt->execute([$q . '%', $q . '%']);
    $bukuList = $stmt->fetchAll();
} else {
    $bukuList = $pdo->query('SELECT * FROM buku ORDER BY kode_buku ASC')->fetchAll();
}

$suggestedKode = nextId($pdo, 'buku', 'kode_buku', 'B', 3);

require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1>Katalog &amp; Stok Buku</h1>
        <p>Kelola data buku perpustakaan (<code>buku</code>).</p>
    </div>
    <form method="get" class="inline-form">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari awalan judul / kode...">
        <button type="submit" class="btn btn-primary">Cari</button>
        <?php if ($q !== ''): ?>
            <a href="buku.php" class="btn btn-outline">Reset</a>
        <?php endif; ?>
    </form>
</div>

<div class="card">
    <div class="card-title">Tambah Buku Baru</div>
    <form method="post" class="form-grid">
        <input type="hidden" name="action" value="create">
        <div class="form-group">
            <label for="kode_buku">Kode Buku *</label>
            <input id="kode_buku" name="kode_buku" required value="<?= e($suggestedKode) ?>">
        </div>
        <div class="form-group">
            <label for="judul_buku">Judul Buku *</label>
            <input id="judul_buku" name="judul_buku" required placeholder="Contoh: Basis Data Lanjut">
        </div>
        <div class="form-group">
            <label for="pengarang">Pengarang</label>
            <input id="pengarang" name="pengarang" placeholder="Nama pengarang">
        </div>
        <div class="form-group">
            <label for="penerbit">Penerbit</label>
            <input id="penerbit" name="penerbit" placeholder="Nama penerbit">
        </div>
        <div class="form-group">
            <label for="tahun_terbit">Tahun Terbit</label>
            <input id="tahun_terbit" name="tahun_terbit" type="number" min="1901" max="2155" value="<?= date('Y') ?>">
        </div>
        <div class="form-group">
            <label for="stok">Stok Awal *</label>
            <input id="stok" name="stok" type="number" min="0" required value="3">
        </div>
        <div class="form-group" style="justify-content: flex-end;">
            <button type="submit" class="btn btn-primary">Simpan Buku</button>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-title">Daftar Buku (<?= count($bukuList) ?>)</div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Judul Buku</th>
                    <th>Pengarang</th>
                    <th>Penerbit</th>
                    <th>Tahun</th>
                    <th>Stok</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$bukuList): ?>
                <tr><td colspan="7" class="empty-state">Data buku tidak ditemukan.</td></tr>
            <?php else: ?>
                <?php foreach ($bukuList as $b): ?>
                    <tr>
                        <td><code><?= e($b['kode_buku']) ?></code></td>
                        <td><strong><?= e($b['judul_buku']) ?></strong></td>
                        <td><?= e($b['pengarang'] ?? '-') ?></td>
                        <td><?= e($b['penerbit'] ?? '-') ?></td>
                        <td><?= e((string) ($b['tahun_terbit'] ?? '-')) ?></td>
                        <td>
                            <form method="post" class="inline-form">
                                <input type="hidden" name="action" value="update_stok">
                                <input type="hidden" name="kode_buku" value="<?= e($b['kode_buku']) ?>">
                                <input type="number" name="stok" min="0" value="<?= (int) $b['stok'] ?>" style="width: 72px; padding: 0.3rem 0.5rem;">
                                <button type="submit" class="btn btn-outline btn-sm">Simpan</button>
                            </form>
                        </td>
                        <td>
                            <form method="post" onsubmit="return confirm('Hapus buku <?= e($b['kode_buku']) ?>?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="kode_buku" value="<?= e($b['kode_buku']) ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
