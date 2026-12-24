-- =====================================================================
--  DATABASE PERPUSTAKAAN  |  MariaDB 10.2+ / MySQL 8.0.16+
--  Isi: DDL, DML, DQL, View, "Materialized View", Index B-Tree,
--       DCL (keamanan), TCL (transaksi) & Penguncian
--  Jalankan dari atas ke bawah sebagai user root/admin.
-- =====================================================================

-- =====================================================================
-- 1. DDL (Data Definition Language)
-- =====================================================================
CREATE DATABASE IF NOT EXISTS perpustakaan;
USE perpustakaan;

-- 1. Tabel Buku
CREATE TABLE buku (
    kode_buku VARCHAR(20) PRIMARY KEY,
    judul_buku VARCHAR(200) NOT NULL,
    pengarang VARCHAR(120),
    penerbit VARCHAR(120),
    tahun_terbit YEAR,
    stok INT NOT NULL DEFAULT 0,
    CONSTRAINT chk_buku_stok CHECK (stok >= 0)
) ENGINE=InnoDB;

-- 2. Tabel Anggota
CREATE TABLE anggota (
    id_anggota VARCHAR(20) PRIMARY KEY,
    nama_anggota VARCHAR(120) NOT NULL,
    alamat TEXT,
    no_telepon VARCHAR(20),
    email VARCHAR(120),
    tanggal_bergabung DATE
) ENGINE=InnoDB;

-- 3. Tabel Petugas
CREATE TABLE petugas (
    id_petugas VARCHAR(20) PRIMARY KEY,
    nama_petugas VARCHAR(120) NOT NULL,
    username VARCHAR(60) NOT NULL UNIQUE,
    jabatan VARCHAR(60),
    no_telepon VARCHAR(20)
) ENGINE=InnoDB;

-- 4. Tabel Peminjaman
CREATE TABLE peminjaman (
    id_peminjaman VARCHAR(20) PRIMARY KEY,
    id_anggota VARCHAR(20) NOT NULL,
    id_petugas VARCHAR(20) NOT NULL,
    tanggal_pinjam DATE NOT NULL,
    tanggal_jatuh_tempo DATE NOT NULL,
    CONSTRAINT chk_peminjaman_tgl CHECK (tanggal_jatuh_tempo >= tanggal_pinjam),
    CONSTRAINT fk_peminjaman_anggota
        FOREIGN KEY (id_anggota) REFERENCES anggota(id_anggota)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_peminjaman_petugas
        FOREIGN KEY (id_petugas) REFERENCES petugas(id_petugas)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 5. Tabel Pengembalian
CREATE TABLE pengembalian (
    id_pengembalian VARCHAR(20) PRIMARY KEY,
    id_peminjaman VARCHAR(20) NOT NULL,
    tanggal_kembali DATE NOT NULL,
    denda DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    status_peminjaman VARCHAR(30),
    CONSTRAINT chk_pengembalian_denda CHECK (denda >= 0),
    CONSTRAINT fk_pengembalian_peminjaman
        FOREIGN KEY (id_peminjaman) REFERENCES peminjaman(id_peminjaman)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 6. Tabel Detail Peminjaman
CREATE TABLE detail_peminjaman (
    id_detail_peminjaman VARCHAR(20) PRIMARY KEY,
    id_peminjaman VARCHAR(20) NOT NULL,
    kode_buku VARCHAR(20) NOT NULL,
    id_pengembalian VARCHAR(20) NULL,
    jumlah_buku INT NOT NULL DEFAULT 1,
    CONSTRAINT chk_detail_jumlah CHECK (jumlah_buku > 0),
    CONSTRAINT fk_detail_peminjaman
        FOREIGN KEY (id_peminjaman) REFERENCES peminjaman(id_peminjaman)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_detail_buku
        FOREIGN KEY (kode_buku) REFERENCES buku(kode_buku)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_detail_pengembalian
        FOREIGN KEY (id_pengembalian) REFERENCES pengembalian(id_pengembalian)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ALTER: email anggota tidak boleh kembar
ALTER TABLE anggota ADD CONSTRAINT uq_anggota_email UNIQUE (email);

-- Cek struktur tabel
DESC buku;
DESC detail_peminjaman;


-- =====================================================================
-- 2. DML (Data Manipulation Language) - Populasi & Perubahan Data
-- =====================================================================
INSERT INTO petugas (id_petugas, nama_petugas, username, jabatan, no_telepon) VALUES
('P001', 'Rina Marlina',   'rina.m',  'Kepala Perpustakaan', '081200000001'),
('P002', 'Budi Santoso',   'budi.s',  'Pustakawan',          '081200000002'),
('P003', 'Sari Wulandari', 'sari.w',  'Staf Administrasi',   '081200000003');

INSERT INTO anggota (id_anggota, nama_anggota, alamat, no_telepon, email, tanggal_bergabung) VALUES
('A001', 'Dewi Lestari',  'Jl. Merdeka No. 1, Palembang',   '085211223344', 'dewi.lestari@gmail.com',  '2026-01-10'),
('A002', 'Ahmad Fauzi',   'Jl. Sudirman No. 22, Palembang', '087799887766', 'ahmad.fauzi@yahoo.com',   '2026-02-15'),
('A003', 'Citra Kirana',  'Jl. Kolonel Atmo No. 5, Palembang', '081344556677', 'citra.kirana@gmail.com', '2026-03-20'),
('A004', 'Rizky Pratama', 'Jl. Veteran No. 9, Palembang',   '082111222333', 'rizky.pratama@gmail.com', '2026-05-02'),
('A005', 'Nadia Putri',   'Jl. Demang Lebar Daun No. 3, Palembang', '085355667788', 'nadia.putri@gmail.com', '2026-08-18');

-- stok = jumlah buku yang tersedia saat ini
INSERT INTO buku (kode_buku, judul_buku, pengarang, penerbit, tahun_terbit, stok) VALUES
('B001', 'Dasar-Dasar Basis Data',        'Andi Wijaya',   'Penerbit Informatika', 2022, 4),
('B002', 'Pemrograman Web dengan PHP',    'Siti Rahma',    'Penerbit Nusantara',   2023, 4),
('B003', 'Algoritma dan Struktur Data',   'Bambang Hadi',  'Penerbit Informatika', 2021, 6),
('B004', 'Jaringan Komputer',             'Dedi Kurniawan','Penerbit Cendekia',    2020, 3),
('B005', 'Kecerdasan Buatan',             'Maya Sari',     'Penerbit Nusantara',   2024, 2),
('B006', 'Sistem Operasi',                'Hendra Gunawan','Penerbit Cendekia',    2019, 4);

INSERT INTO peminjaman (id_peminjaman, id_anggota, id_petugas, tanggal_pinjam, tanggal_jatuh_tempo) VALUES
('PJ001', 'A001', 'P001', '2026-11-02', '2026-11-09'),
('PJ002', 'A002', 'P002', '2026-11-05', '2026-11-12'),
('PJ003', 'A003', 'P001', '2026-11-10', '2026-11-17'),
('PJ004', 'A001', 'P003', '2026-11-25', '2026-12-02');

-- id_pengembalian diisi NULL dulu (buku belum dikembalikan)
INSERT INTO detail_peminjaman (id_detail_peminjaman, id_peminjaman, kode_buku, id_pengembalian, jumlah_buku) VALUES
('D001', 'PJ001', 'B001', NULL, 1),
('D002', 'PJ001', 'B003', NULL, 1),
('D003', 'PJ002', 'B002', NULL, 1),
('D004', 'PJ003', 'B004', NULL, 1),
('D005', 'PJ003', 'B005', NULL, 1),
('D006', 'PJ004', 'B001', NULL, 1);

INSERT INTO pengembalian (id_pengembalian, id_peminjaman, tanggal_kembali, denda, status_peminjaman) VALUES
('K001', 'PJ001', '2026-11-09', 0.00,    'Tepat Waktu'),
('K002', 'PJ002', '2026-11-16', 8000.00, 'Terlambat'),   -- 4 hari x Rp2.000
('K003', 'PJ003', '2026-11-17', 0.00,    'Tepat Waktu');

-- UPDATE: hubungkan detail peminjaman dengan pengembaliannya
UPDATE detail_peminjaman SET id_pengembalian = 'K001' WHERE id_peminjaman = 'PJ001';
UPDATE detail_peminjaman SET id_pengembalian = 'K002' WHERE id_peminjaman = 'PJ002';
UPDATE detail_peminjaman SET id_pengembalian = 'K003' WHERE id_peminjaman = 'PJ003';

-- Contoh INSERT -> UPDATE -> DELETE
INSERT INTO buku (kode_buku, judul_buku, stok) VALUES ('B999', 'Buku Uji Coba', 1);
UPDATE buku SET stok = 10, penerbit = 'Penerbit Uji' WHERE kode_buku = 'B999';
DELETE FROM buku WHERE kode_buku = 'B999';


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


-- =====================================================================
-- 7. DCL (Data Control Language) - KEAMANAN (Least Privilege)
--    GANTI semua password sebelum dipakai sungguhan.
-- =====================================================================
-- a. Administrator database perpustakaan (bukan root)
CREATE USER IF NOT EXISTS 'admin_perpus'@'localhost' IDENTIFIED BY 'Adm!nPerpus2026#';
GRANT ALL PRIVILEGES ON perpustakaan.* TO 'admin_perpus'@'localhost';

-- b. User aplikasi: hanya dari host tertentu, TANPA hak DELETE/DROP/ALTER
CREATE USER IF NOT EXISTS 'app_perpus'@'192.168.1.50' IDENTIFIED BY 'AppPerpus!2026#Kuat';
GRANT SELECT, INSERT, UPDATE ON perpustakaan.* TO 'app_perpus'@'192.168.1.50';
-- Jika server sudah dikonfigurasi TLS, wajibkan koneksi terenkripsi:
-- ALTER USER 'app_perpus'@'192.168.1.50' REQUIRE SSL;

-- c. User pelaporan: hanya boleh membaca VIEW (bukan tabel asli)
CREATE USER IF NOT EXISTS 'laporan_perpus'@'localhost' IDENTIFIED BY 'Laporan!2026#Aman';
GRANT SELECT ON perpustakaan.v_detail_peminjaman TO 'laporan_perpus'@'localhost';
GRANT SELECT ON perpustakaan.v_peminjaman_aktif  TO 'laporan_perpus'@'localhost';
GRANT SELECT ON perpustakaan.v_buku_populer      TO 'laporan_perpus'@'localhost';

-- d. User katalog publik: hak level KOLOM (data pribadi tidak terlihat)
CREATE USER IF NOT EXISTS 'katalog_perpus'@'localhost' IDENTIFIED BY 'Katalog!2026#Aman';
GRANT SELECT (kode_buku, judul_buku, pengarang, penerbit, tahun_terbit, stok)
      ON perpustakaan.buku TO 'katalog_perpus'@'localhost';

FLUSH PRIVILEGES;

-- Cek hak akses
SHOW GRANTS FOR 'app_perpus'@'192.168.1.50';
SHOW GRANTS FOR 'laporan_perpus'@'localhost';

-- REVOKE: cabut hak UPDATE dari user aplikasi (contoh), lalu berikan lagi
REVOKE UPDATE ON perpustakaan.* FROM 'app_perpus'@'192.168.1.50';
GRANT  UPDATE ON perpustakaan.* TO   'app_perpus'@'192.168.1.50';

-- Hapus user (jika tidak dipakai lagi):
-- DROP USER IF EXISTS 'katalog_perpus'@'localhost';

-- Pencegahan SQL Injection di level SQL: Prepared Statement
PREPARE stmt_cari_anggota FROM
    'SELECT id_anggota, nama_anggota FROM anggota WHERE email = ?';
SET @email_input = 'dewi.lestari@gmail.com';
EXECUTE stmt_cari_anggota USING @email_input;
DEALLOCATE PREPARE stmt_cari_anggota;

-- Hardening server (di luar SQL, jalankan di terminal / konfigurasi):
--   sudo mysql_secure_installation
--   my.cnf : bind-address = 127.0.0.1   (akses remote lewat VPN/SSH tunnel)
--   Aktifkan TLS/SSL, update server rutin, backup terenkripsi berkala.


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