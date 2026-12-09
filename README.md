# SIDESA - Sistem Informasi Desa v1.0

**Aplikasi web lengkap untuk manajemen pemerintahan desa berbasis PHP, MySQL, Bootstrap 5**

---

## 📋 Fitur Lengkap

### 🏛️ Fitur Utama Sistem Informasi Desa
- **Manajemen Kependudukan** — Data penduduk, KK, mutasi, validasi NIK, statistik demografi
- **Administrasi Desa** — Surat digital (7+ jenis), arsip dokumen, agenda kegiatan, notulensi
- **Keuangan Desa** — APBDes, realisasi anggaran, buku kas, aset desa, laporan transparansi
- **Layanan Publik** — Pengaduan masyarakat, tracking status, tindak lanjut, prioritas

### 🏪 Modul BUMDes
- **Dashboard BUMDes** — Omset, kinerja unit, grafik penjualan tahunan
- **Unit Usaha** — Pertanian, perdagangan, pariwisata, simpan pinjam, dll
- **Marketplace Desa** — Katalog produk, stok, transaksi, QRIS/transfer/e-wallet
- **Laporan Laba Rugi** — Per unit usaha, per periode, export CSV/PDF
- **SDM BUMDes** — Data karyawan, gaji, masa kerja

### 🗺️ GIS & Transparansi
- **Peta Desa Interaktif** — Leaflet.js, layer fasilitas (pendidikan/kesehatan/ibadah/dll), proyek pembangunan
- **Portal Publik** — Berita, pengumuman, transparansi anggaran, tracking pengaduan
- **Forum Warga** — Diskusi online, komentar, balasan, moderasi

### 📊 Analitik & Laporan
- **Statistik Demografi** — Piramida usia, per dusun, pendidikan, pekerjaan, agama, ekonomi
- **Laporan APBDes** — Cetak ke PDF dengan kop surat resmi
- **Laporan BUMDes** — Laba rugi per tahun, per unit

---

## 🚀 Instalasi

### Persyaratan
- PHP >= 8.0
- MySQL >= 5.7 / MariaDB >= 10.3
- Apache/Nginx dengan mod_rewrite
- Ekstensi PHP: PDO, PDO_MySQL, GD, fileinfo, mbstring

### Langkah Instalasi

1. **Extract/Clone ke direktori web**
   ```
   /var/www/html/sidesa/   (Linux)
   C:\xampp\htdocs\sidesa\ (Windows XAMPP)
   ```

2. **Buat database & import SQL**
   ```sql
   CREATE DATABASE sidesa;
   USE sidesa;
   SOURCE database.sql;
   ```
   Atau via phpMyAdmin: Import file `database.sql`

3. **Konfigurasi database** — Edit `config/database.php`:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');       // sesuaikan
   define('DB_PASS', '');           // sesuaikan
   define('DB_NAME', 'sidesa');
   define('APP_URL', 'http://localhost/sidesa');
   ```

4. **Buat direktori uploads**
   ```bash
   mkdir -p uploads/{dokumen,foto,produk,arsip,aset,berita,agenda,fasilitas,pengaduan,tindak_lanjut,karyawan,unit_usaha,bukti_transaksi,desa}
   chmod 755 uploads/ -R
   ```

5. **Akses aplikasi**
   ```
   http://localhost/sidesa/
   ```

---

## 🔑 Akun Default

| Username | Password | Role |
|----------|----------|------|
| `admin`  | `password` | Superadmin |
| `petugas1` | `password` | Petugas |
| `warga1` | `password` | Warga |

> ⚠️ **Segera ganti password default setelah instalasi!**

---

## 📁 Struktur Direktori

```
sidesa/
├── api/                    # API endpoints
│   ├── tracking.php        # Tracking pengaduan (JSON)
│   ├── laporan.php         # Cetak laporan APBDes & BUMDes
│   └── cetak_surat.php     # Cetak surat digital
├── assets/
│   ├── css/style.css       # Stylesheet utama
│   └── js/app.js           # JavaScript utama
├── config/
│   └── database.php        # Konfigurasi & class Database
├── includes/
│   ├── auth.php            # Autentikasi & helper functions
│   ├── header.php          # Layout header + sidebar
│   └── footer.php          # Layout footer
├── modules/
│   ├── kependudukan/       # Penduduk, KK, Statistik
│   ├── administrasi/       # Surat, Arsip, Agenda
│   ├── keuangan/           # APBDes, Transaksi, Aset, Transparansi
│   ├── layanan/            # Pengaduan, Tracking
│   ├── bumdes/             # Dashboard, Unit, Marketplace, Keuangan, SDM
│   ├── gis/                # Peta Desa
│   ├── transparansi/       # Berita, Forum
│   └── admin/              # Profil Desa, Users
├── uploads/                # File uploads
├── database.sql            # Database schema + data awal
├── index.php               # Redirect ke portal
├── login.php               # Halaman login
├── logout.php              # Logout
├── dashboard.php           # Dashboard utama
├── portal.php              # Portal publik (tanpa login)
└── 403.php                 # Halaman akses ditolak
```

---

## 🛡️ Keamanan

- Password di-hash menggunakan `password_hash()` bcrypt
- Input sanitasi dengan `htmlspecialchars()` + `strip_tags()`
- Prepared statements PDO mencegah SQL Injection
- Session-based authentication
- Role-based access control (RBAC)
- File upload validasi ekstensi & ukuran (maks 5MB)

---

## 📖 Role & Akses

| Role | Dashboard | Kependudukan | Surat | Keuangan | Pengaduan | BUMDes | Admin |
|------|-----------|-------------|-------|----------|-----------|--------|-------|
| Superadmin | ✅ | ✅ Full | ✅ Full | ✅ Full | ✅ Full | ✅ Full | ✅ Full |
| Admin Desa | ✅ | ✅ Full | ✅ Full | ✅ Full | ✅ Full | ✅ | ✅ |
| Petugas | ✅ | 👁️ View | ✅ Proses | 👁️ View | ✅ Tindak | 👁️ | ❌ |
| Petugas BUMDes | ✅ | ❌ | ❌ | ❌ | ❌ | ✅ Full | ❌ |
| Warga | ✅ Terbatas | 👁️ Sendiri | ✅ Ajukan | ❌ | ✅ Buat | 👁️ | ❌ |

---

## 🔧 Kustomisasi

### Ganti nama/logo desa
→ Login sebagai admin → Menu **Pengaturan → Profil Desa**

### Tambah jenis surat
→ Akses database → Tabel `jenis_surat` → Tambah record baru

### Integrasi WhatsApp Notifikasi
Tambahkan di `includes/auth.php` fungsi `kirimWA($no, $pesan)` menggunakan API WhatsApp (fonnte, wablas, dll)

### Integrasi Dukcapil
Modifikasi `modules/kependudukan/penduduk.php` — tambahkan API call ke endpoint Dukcapil kabupaten/kota

---

## 📞 Teknologi

- **Backend**: PHP 8.x, PDO MySQL
- **Frontend**: Bootstrap 5.3, Bootstrap Icons 1.11
- **Charts**: Chart.js 4.4
- **Maps**: Leaflet.js 1.9 + OpenStreetMap
- **Font**: Plus Jakarta Sans (Google Fonts)
- **Database**: MySQL 5.7+

---

## 📄 Lisensi

Aplikasi ini dikembangkan untuk keperluan pemerintahan desa di Indonesia.
Bebas digunakan dan dimodifikasi sesuai kebutuhan desa.

---

*SIDESA v1.0 — Sistem Informasi Desa Modern*
