-- Jalankan setelah file sebelumnya (butuh database perpustakaan)
USE perpustakaan;

-- =====================================================================
-- 5. MATERIALIZED VIEW
--    MariaDB/MySQL tidak punya CREATE MATERIALIZED VIEW (hanya PostgreSQL).
--    Cara setara: simpan hasil query ke tabel fisik + prosedur refresh.
-- =====================================================================
CREATE TABLE mv_rekap_anggota AS
SELECT a.id_anggota, a.nama_anggota,
       COUNT(DISTINCT pm.id_peminjaman) AS total_peminjaman,
       COALESCE(SUM(dp.jumlah_buku), 0) AS total_buku_dipinjam,
       (SELECT COALESCE(SUM(pg.denda), 0)
          FROM pengembalian pg
          JOIN peminjaman p2 ON pg.id_peminjaman = p2.id_peminjaman
         WHERE p2.id_anggota = a.id_anggota) AS total_denda
FROM anggota a
LEFT JOIN peminjaman pm        ON a.id_anggota = pm.id_anggota
LEFT JOIN detail_peminjaman dp ON pm.id_peminjaman = dp.id_peminjaman
GROUP BY a.id_anggota, a.nama_anggota;
ALTER TABLE mv_rekap_anggota ADD PRIMARY KEY (id_anggota);

CREATE TABLE mv_ringkasan_harian AS
SELECT pm.tanggal_pinjam AS tanggal,
       COUNT(DISTINCT pm.id_peminjaman) AS jumlah_transaksi,
       COUNT(DISTINCT pm.id_anggota)    AS jumlah_anggota,
       SUM(dp.jumlah_buku)              AS total_buku_dipinjam
FROM peminjaman pm
JOIN detail_peminjaman dp ON pm.id_peminjaman = dp.id_peminjaman
GROUP BY pm.tanggal_pinjam;
ALTER TABLE mv_ringkasan_harian ADD PRIMARY KEY (tanggal);

-- Prosedur REFRESH (setara REFRESH MATERIALIZED VIEW)
DELIMITER $$
CREATE PROCEDURE sp_refresh_mv()
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;
    DELETE FROM mv_rekap_anggota;
    INSERT INTO mv_rekap_anggota
    SELECT a.id_anggota, a.nama_anggota,
           COUNT(DISTINCT pm.id_peminjaman),
           COALESCE(SUM(dp.jumlah_buku), 0),
           (SELECT COALESCE(SUM(pg.denda), 0)
              FROM pengembalian pg
              JOIN peminjaman p2 ON pg.id_peminjaman = p2.id_peminjaman
             WHERE p2.id_anggota = a.id_anggota)
    FROM anggota a
    LEFT JOIN peminjaman pm        ON a.id_anggota = pm.id_anggota
    LEFT JOIN detail_peminjaman dp ON pm.id_peminjaman = dp.id_peminjaman
    GROUP BY a.id_anggota, a.nama_anggota;

    DELETE FROM mv_ringkasan_harian;
    INSERT INTO mv_ringkasan_harian
    SELECT pm.tanggal_pinjam, COUNT(DISTINCT pm.id_peminjaman),
           COUNT(DISTINCT pm.id_anggota), SUM(dp.jumlah_buku)
    FROM peminjaman pm
    JOIN detail_peminjaman dp ON pm.id_peminjaman = dp.id_peminjaman
    GROUP BY pm.tanggal_pinjam;
    COMMIT;
END$$
DELIMITER ;

CALL sp_refresh_mv();
SELECT * FROM mv_rekap_anggota;
SELECT * FROM mv_ringkasan_harian;

-- (Opsional) refresh otomatis tiap hari:
-- SET GLOBAL event_scheduler = ON;
-- CREATE EVENT ev_refresh_mv ON SCHEDULE EVERY 1 DAY DO CALL sp_refresh_mv();