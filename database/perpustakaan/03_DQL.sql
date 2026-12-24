-- Jalankan setelah file sebelumnya (butuh database perpustakaan)
USE perpustakaan;

-- =====================================================================
-- 3. DQL (Data Query Language) - JOIN, Agregasi, Subquery
-- =====================================================================
-- A. Laporan peminjaman lengkap (JOIN 5 tabel)
SELECT pm.id_peminjaman, a.nama_anggota, pt.nama_petugas, b.judul_buku,
       dp.jumlah_buku, pm.tanggal_pinjam, pm.tanggal_jatuh_tempo,
       pg.tanggal_kembali, pg.denda
FROM peminjaman pm
INNER JOIN anggota a            ON pm.id_anggota = a.id_anggota
INNER JOIN petugas pt           ON pm.id_petugas = pt.id_petugas
INNER JOIN detail_peminjaman dp ON pm.id_peminjaman = dp.id_peminjaman
INNER JOIN buku b               ON dp.kode_buku = b.kode_buku
LEFT  JOIN pengembalian pg      ON dp.id_pengembalian = pg.id_pengembalian
ORDER BY pm.id_peminjaman;

-- B. Agregasi: total peminjaman & buku per anggota (termasuk yang belum pernah pinjam)
SELECT a.id_anggota, a.nama_anggota,
       COUNT(DISTINCT pm.id_peminjaman)  AS total_peminjaman,
       COALESCE(SUM(dp.jumlah_buku), 0)  AS total_buku_dipinjam
FROM anggota a
LEFT JOIN peminjaman pm         ON a.id_anggota = pm.id_anggota
LEFT JOIN detail_peminjaman dp  ON pm.id_peminjaman = dp.id_peminjaman
GROUP BY a.id_anggota, a.nama_anggota;

-- C. LEFT JOIN: buku yang belum pernah dipinjam (deteksi data orphan)
SELECT b.kode_buku, b.judul_buku
FROM buku b
LEFT JOIN detail_peminjaman dp ON b.kode_buku = dp.kode_buku
WHERE dp.id_detail_peminjaman IS NULL;

-- D. Subquery: pengembalian dengan denda di atas rata-rata
SELECT pg.id_pengembalian, a.nama_anggota, pg.denda
FROM pengembalian pg
JOIN peminjaman pm ON pg.id_peminjaman = pm.id_peminjaman
JOIN anggota a     ON pm.id_anggota = a.id_anggota
WHERE pg.denda > (SELECT AVG(denda) FROM pengembalian);

-- E. Buku yang masih dipinjam (belum dikembalikan)
SELECT b.judul_buku, a.nama_anggota, pm.tanggal_jatuh_tempo
FROM detail_peminjaman dp
JOIN peminjaman pm ON dp.id_peminjaman = pm.id_peminjaman
JOIN anggota a     ON pm.id_anggota = a.id_anggota
JOIN buku b        ON dp.kode_buku = b.kode_buku
WHERE dp.id_pengembalian IS NULL;

-- F. Pengecekan denda (tarif Rp2.000/hari keterlambatan)
SELECT pg.id_pengembalian, pg.denda AS denda_tercatat,
       GREATEST(DATEDIFF(pg.tanggal_kembali, pm.tanggal_jatuh_tempo), 0) * 2000 AS denda_seharusnya
FROM pengembalian pg
JOIN peminjaman pm ON pg.id_peminjaman = pm.id_peminjaman;