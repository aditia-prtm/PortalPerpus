-- Jalankan setelah file sebelumnya (butuh database perpustakaan)
USE perpustakaan;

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