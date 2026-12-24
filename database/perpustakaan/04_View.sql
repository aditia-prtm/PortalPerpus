-- Jalankan setelah file sebelumnya (butuh database perpustakaan)
USE perpustakaan;

-- =====================================================================
-- 4. STANDARD VIEW
-- =====================================================================
CREATE VIEW v_detail_peminjaman AS
SELECT pm.id_peminjaman, a.nama_anggota, pt.nama_petugas, b.judul_buku,
       dp.jumlah_buku, pm.tanggal_pinjam, pm.tanggal_jatuh_tempo,
       pg.tanggal_kembali, pg.denda
FROM peminjaman pm
JOIN anggota a            ON pm.id_anggota = a.id_anggota
JOIN petugas pt           ON pm.id_petugas = pt.id_petugas
JOIN detail_peminjaman dp ON pm.id_peminjaman = dp.id_peminjaman
JOIN buku b               ON dp.kode_buku = b.kode_buku
LEFT JOIN pengembalian pg ON dp.id_pengembalian = pg.id_pengembalian;

-- View buku yang sedang dipinjam
CREATE VIEW v_peminjaman_aktif AS
SELECT a.nama_anggota, a.no_telepon, b.judul_buku, pm.tanggal_pinjam, pm.tanggal_jatuh_tempo
FROM detail_peminjaman dp
JOIN peminjaman pm ON dp.id_peminjaman = pm.id_peminjaman
JOIN anggota a     ON pm.id_anggota = a.id_anggota
JOIN buku b        ON dp.kode_buku = b.kode_buku
WHERE dp.id_pengembalian IS NULL;

-- View performa buku (termasuk yang belum pernah dipinjam)
CREATE VIEW v_buku_populer AS
SELECT b.kode_buku, b.judul_buku, b.stok,
       COALESCE(SUM(dp.jumlah_buku), 0) AS total_dipinjam
FROM buku b
LEFT JOIN detail_peminjaman dp ON b.kode_buku = dp.kode_buku
GROUP BY b.kode_buku, b.judul_buku, b.stok;

SELECT * FROM v_detail_peminjaman;
SELECT * FROM v_peminjaman_aktif;
SELECT * FROM v_buku_populer ORDER BY total_dipinjam DESC;