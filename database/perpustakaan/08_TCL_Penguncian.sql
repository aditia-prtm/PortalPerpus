-- Jalankan setelah file sebelumnya (butuh database perpustakaan)
USE perpustakaan;

-- =====================================================================
-- 8. TCL (Transaction Control) & PENGUNCIAN
-- =====================================================================
-- A. Transaksi PEMINJAMAN (COMMIT): semua langkah berhasil atau tidak sama sekali
START TRANSACTION;
    -- X-Lock pada baris buku agar tidak ada peminjam lain yang menyerobot stok
    SELECT stok FROM buku WHERE kode_buku = 'B005' FOR UPDATE;

    INSERT INTO peminjaman VALUES ('PJ005', 'A004', 'P002', '2026-11-30', '2026-12-07');
    INSERT INTO detail_peminjaman VALUES ('D007', 'PJ005', 'B005', NULL, 1);
    UPDATE buku SET stok = stok - 1 WHERE kode_buku = 'B005' AND stok >= 1;
COMMIT;

-- B. Transaksi PENGEMBALIAN buku PJ004 (tepat waktu)
START TRANSACTION;
    INSERT INTO pengembalian VALUES ('K004', 'PJ004', '2026-11-30', 0.00, 'Tepat Waktu');
    UPDATE detail_peminjaman SET id_pengembalian = 'K004' WHERE id_peminjaman = 'PJ004';
    UPDATE buku SET stok = stok + 1 WHERE kode_buku = 'B001';
COMMIT;

-- C. ROLLBACK: batalkan semua perubahan
START TRANSACTION;
    UPDATE buku SET stok = 0 WHERE kode_buku = 'B003';
    SELECT kode_buku, stok FROM buku WHERE kode_buku = 'B003';   -- terlihat 0
ROLLBACK;
SELECT kode_buku, stok FROM buku WHERE kode_buku = 'B003';       -- kembali 6

-- D. SAVEPOINT: rollback sebagian
START TRANSACTION;
    UPDATE buku SET stok = stok - 1 WHERE kode_buku = 'B002';
    SAVEPOINT setelah_b002;
    UPDATE buku SET stok = stok - 1 WHERE kode_buku = 'B004';
    ROLLBACK TO SAVEPOINT setelah_b002;   -- hanya B004 yang dibatalkan
COMMIT;

-- E. Kunci bersama (S-Lock): boleh dibaca transaksi lain, tidak boleh diubah
START TRANSACTION;
    SELECT stok FROM buku WHERE kode_buku = 'B001' LOCK IN SHARE MODE;
COMMIT;

-- F. Level isolasi (mencegah dirty read / non-repeatable read)
SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ;

-- G. Demo konkurensi (buka 2 jendela terminal):
--   Sesi 1: START TRANSACTION;
--           SELECT stok FROM buku WHERE kode_buku='B004' FOR UPDATE;
--   Sesi 2: START TRANSACTION;
--           UPDATE buku SET stok = stok - 1 WHERE kode_buku='B004';  -- MENUNGGU
--   Sesi 1: COMMIT;   -- Sesi 2 baru berjalan

-- Perbarui materialized view setelah ada transaksi baru
CALL sp_refresh_mv();
SELECT * FROM mv_rekap_anggota;