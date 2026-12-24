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