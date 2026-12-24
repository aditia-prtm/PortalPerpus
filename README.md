# portalPERPUS — Sistem Informasi Perpustakaan

Aplikasi web manajemen perpustakaan berbasis **PHP (PDO)** dan **MariaDB / MySQL** yang dirancang untuk mengelola katalog buku, data anggota, transaksi peminjaman & pengembalian, serta pelaporan analitik menggunakan **Standard View**, **Materialized View (simulasi + Stored Procedure)**, **Index Optimization**, **DCL**, dan **TCL (Transaction & Locking)**.

---

## Daftar Isi

- [Fitur Utama](#fitur-utama)
- [Tech Stack](#tech-stack)
- [Struktur Proyek](#struktur-proyek)
- [Prasyarat](#prasyarat)
- [Instalasi & Menjalankan Secara Lokal](#instalasi--menjalankan-secara-lokal)
- [Konfigurasi Database](#konfigurasi-database)
- [Akun Demo](#akun-demo)
- [Modul SQL & Basis Data](#modul-sql--basis-data)
- [Catatan Keamanan](#catatan-keamanan)

---

## Fitur Utama

- **Autentikasi Demo (`login.php`, `logout.php`, `includes/auth.php`)**
  - Proteksi halaman berbasis PHP Session dengan tampilan split-screen responsif.
- **Dashboard (`index.php`)**
  - Ringkasan metrik real-time (jumlah judul buku, total stok tersedia, anggota terdaftar, buku sedang dipinjam).
  - Daftar peminjaman aktif (`v_peminjaman_aktif`) dengan indikator keterlambatan dan buku terpopuler (`v_buku_populer`).
- **Manajemen Buku (`buku.php`)**
  - CRUD data katalog buku beserta validasi stok non-negatif.
- **Manajemen Anggota (`anggota.php`)**
  - Pengelolaan data anggota perpustakaan.
- **Transaksi Peminjaman (`peminjaman.php`) & Pengembalian (`pengembalian.php`)**
  - Pencatatan peminjaman, pengembalian, dan kalkulasi denda keterlambatan secara transaksional.
- **Laporan & Materialized View (`laporan.php`)**
  - Menampilkan rekap anggota (`mv_rekap_anggota`), ringkasan harian (`mv_ringkasan_harian`), kueri analitik DQL (buku yang belum pernah dipinjam, denda di atas rata-rata), serta tombol refresh via `CALL sp_refresh_mv()`.

---

## Tech Stack

| Komponen | Teknologi |
| :--- | :--- |
| **Backend** | PHP 8+ (`PDO` dengan prepared statements & `ERRMODE_EXCEPTION`) |
| **Database** | MariaDB / MySQL (`InnoDB`, `utf8mb4`) |
| **Frontend** | HTML5, CSS3 (Responsive Layout, Plus Jakarta Sans), Vanilla JS |
| **Local Server** | PHP Built-in Server / XAMPP / Laragon |

---

## Struktur Proyek

```text
perpustakaan/
├── assets/
│   ├── image/
│   │   └── perpus.jpg
│   └── style.css
├── config/
│   └── database.php
├── database/
│   ├── perpustakaan/
│   │   ├── 01_DDL.sql
│   │   ├── 02_DML.sql
│   │   ├── 03_DQL.sql
│   │   ├── 04_View.sql
│   │   ├── 05_MaterializedView.sql
│   │   ├── 06_IndexOptimasi.sql
│   │   ├── 07_DCL.sql
│   │   └── 08_TCL_Penguncian.sql
│   ├── DOKUMENTASI_QUERY.docx
│   └── perpustakaan_lengkap.sql
├── includes/
│   ├── auth.php
│   ├── footer.php
│   └── header.php
├── .gitignore
├── anggota.php
├── buku.php
├── index.php
├── laporan.php
├── login.php
├── logout.php
├── peminjaman.php
└── pengembalian.php
```

---

## Prasyarat

- **PHP** >= 8.0 dengan ekstensi `pdo_mysql` aktif
- **MariaDB** atau **MySQL** (misalnya melalui XAMPP atau Laragon)
- Web browser modern

---

## Instalasi & Menjalankan Secara Lokal

1. **Clone repository**
   ```bash
   git clone <url-repository-anda>
   cd perpustakaan
   ```

2. **Impor database**
   - Jalankan layanan MySQL/MariaDB.
   - Impor `database/perpustakaan_lengkap.sql` melalui phpMyAdmin, atau lewat CLI:
     ```bash
     mysql -u root -p < database/perpustakaan_lengkap.sql
     ```
   - *(Opsional)* Jika ingin menjalankan secara bertahap per modul, eksekusi file di `database/perpustakaan/` secara berurutan dari `01_DDL.sql` hingga `08_TCL_Penguncian.sql`.

3. **Sesuaikan koneksi database**
   Periksa [config/database.php](config/database.php) dan pastikan konstanta berikut sesuai dengan lingkungan lokal Anda:
   ```php
   define('DB_HOST', '127.0.0.1');
   define('DB_PORT', '3306');
   define('DB_NAME', 'perpustakaan');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```

4. **Jalankan server lokal**
   ```bash
   php -S localhost:8000
   ```
   Atau dengan XAMPP di Windows:
   ```powershell
   C:/xampp/php/php.exe -S localhost:8000
   ```

5. **Buka aplikasi**
   Akses `http://localhost:8000` di browser. Anda akan diarahkan ke halaman login (`login.php`).

---

## Akun Demo

Gunakan kredensial berikut untuk masuk pada mode demo (didefinisikan di [includes/auth.php](includes/auth.php)):

| Field | Nilai |
| :--- | :--- |
| **Username** | `admin` |
| **Password** | `admin123` |

---

## Modul SQL & Basis Data

| File | Cakupan |
| :--- | :--- |
| `01_DDL.sql` | Definisi skema tabel (`buku`, `anggota`, `petugas`, relasi & constraint) |
| `02_DML.sql` | Data awal (seed) untuk pengujian |
| `03_DQL.sql` | Kueri analitik, agregasi, `JOIN`, dan subquery |
| `04_View.sql` | Standard Views (`v_peminjaman_aktif`, `v_buku_populer`, `v_detail_peminjaman`) |
| `05_MaterializedView.sql` | Tabel rekap & prosedur refresh `sp_refresh_mv()` |
| `06_IndexOptimasi.sql` | Optimasi performa kueri dengan indeks |
| `07_DCL.sql` | Manajemen hak akses user database (*least privilege*) |
| `08_TCL_Penguncian.sql` | Transaksi & mekanisme penguncian data (*locking*) |

---

## Catatan Keamanan

- Kredensial pada `includes/auth.php` dan `07_DCL.sql` ditujukan **khusus untuk demo dan praktikum lokal**.
- Sebelum deployment ke lingkungan produksi:
  - Ganti seluruh kredensial database dan akun aplikasi.
  - Gunakan manajemen kredensial berbasis environment variable (`.env`) dan pastikan file tersebut tercantum di `.gitignore`.
  - Aktifkan HTTPS/TLS serta terapkan hashing password (`password_hash()` / `password_verify()`) jika menggunakan tabel pengguna di database.
