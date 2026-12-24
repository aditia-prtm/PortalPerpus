-- Jalankan setelah file sebelumnya (butuh database perpustakaan)
USE perpustakaan;

-- =====================================================================
-- 6. INDEX B-TREE & OPTIMASI KUERI
--    Catatan: kolom FK (id_anggota, id_petugas, id_peminjaman, kode_buku,
--    id_pengembalian) sudah otomatis diindeks oleh InnoDB.
-- =====================================================================
CREATE INDEX idx_buku_judul            ON buku (judul_buku);
CREATE INDEX idx_buku_tahun            ON buku (tahun_terbit);
CREATE INDEX idx_peminjaman_tgl        ON peminjaman (tanggal_pinjam);
CREATE INDEX idx_peminjaman_anggota_tgl ON peminjaman (id_anggota, tanggal_pinjam);  -- composite
CREATE INDEX idx_pengembalian_tgl      ON pengembalian (tanggal_kembali);

SHOW INDEX FROM peminjaman;

-- BURUK (non-SARGable): fungsi pada kolom terindeks -> Full Table Scan
EXPLAIN SELECT id_peminjaman, id_anggota, tanggal_pinjam
FROM peminjaman
WHERE YEAR(tanggal_pinjam) = 2026;

-- OPTIMAL (SARGable): perbandingan rentang -> memakai B-Tree
EXPLAIN SELECT id_peminjaman, id_anggota, tanggal_pinjam
FROM peminjaman
WHERE tanggal_pinjam >= '2026-01-01'
  AND tanggal_pinjam <  '2027-01-01';

-- EXPLAIN pada JOIN: pastikan kolom `key` terisi & `type` = range/ref (bukan ALL)
EXPLAIN
SELECT pm.id_peminjaman, a.nama_anggota, b.judul_buku
FROM peminjaman pm
JOIN anggota a            ON pm.id_anggota = a.id_anggota
JOIN detail_peminjaman dp ON pm.id_peminjaman = dp.id_peminjaman
JOIN buku b               ON dp.kode_buku = b.kode_buku
WHERE pm.tanggal_pinjam >= '2026-11-01';

-- Pencarian judul dengan prefix (SARGable); LIKE '%kata%' tidak memakai indeks
EXPLAIN SELECT * FROM buku WHERE judul_buku LIKE 'Dasar%';