-- Jalankan setelah file sebelumnya (butuh database perpustakaan)
USE perpustakaan;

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