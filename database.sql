-- ============================================================
-- SIDESA - Sistem Informasi Desa
-- Database Schema v1.0
-- ============================================================

CREATE DATABASE IF NOT EXISTS sidesa CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sidesa;

-- ============================================================
-- TABEL USERS & AKSES
-- ============================================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    telepon VARCHAR(20),
    role ENUM('super_admin','admin_desa','petugas','warga','petugas_bumdes') DEFAULT 'warga',
    foto VARCHAR(255),
    status ENUM('aktif','nonaktif') DEFAULT 'aktif',
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE role_permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role VARCHAR(50),
    modul VARCHAR(100),
    can_view TINYINT(1) DEFAULT 0,
    can_create TINYINT(1) DEFAULT 0,
    can_edit TINYINT(1) DEFAULT 0,
    can_delete TINYINT(1) DEFAULT 0
);

-- ============================================================
-- MODUL KEPENDUDUKAN
-- ============================================================
CREATE TABLE kartu_keluarga (
    id INT AUTO_INCREMENT PRIMARY KEY,
    no_kk VARCHAR(16) UNIQUE NOT NULL,
    kepala_keluarga VARCHAR(100) NOT NULL,
    alamat TEXT,
    rt VARCHAR(5),
    rw VARCHAR(5),
    dusun VARCHAR(50),
    desa VARCHAR(100),
    kecamatan VARCHAR(100),
    kabupaten VARCHAR(100),
    provinsi VARCHAR(100),
    kode_pos VARCHAR(10),
    status_ekonomi ENUM('sangat_miskin','miskin','hampir_miskin','menengah','mampu') DEFAULT 'menengah',
    koordinat_lat DECIMAL(10,8),
    koordinat_lng DECIMAL(11,8),
    tgl_dibuat DATE,
    status ENUM('aktif','pindah','meninggal') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE penduduk (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nik VARCHAR(16) UNIQUE NOT NULL,
    no_kk VARCHAR(16),
    nama VARCHAR(100) NOT NULL,
    tempat_lahir VARCHAR(100),
    tgl_lahir DATE,
    jenis_kelamin ENUM('L','P'),
    agama ENUM('Islam','Kristen','Katolik','Hindu','Buddha','Konghucu','Lainnya'),
    pendidikan ENUM('Tidak Sekolah','SD','SMP','SMA/SMK','D1','D2','D3','S1','S2','S3'),
    pekerjaan VARCHAR(100),
    status_perkawinan ENUM('Belum Kawin','Kawin','Cerai Hidup','Cerai Mati'),
    status_hubungan ENUM('Kepala Keluarga','Istri','Anak','Menantu','Cucu','Orang Tua','Mertua','Famili Lain','Pembantu','Lainnya'),
    kewarganegaraan ENUM('WNI','WNA') DEFAULT 'WNI',
    golongan_darah ENUM('A','B','AB','O','Tidak Tahu'),
    penyandang_disabilitas ENUM('Tidak','Fisik','Mental','Intelektual','Sensorik') DEFAULT 'Tidak',
    foto VARCHAR(255),
    status_domisili ENUM('tetap','sementara','pindah','meninggal') DEFAULT 'tetap',
    tgl_pindah DATE,
    tgl_meninggal DATE,
    validated_dukcapil TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (no_kk) REFERENCES kartu_keluarga(no_kk)
);

CREATE TABLE mutasi_penduduk (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nik VARCHAR(16),
    jenis_mutasi ENUM('lahir','pindah_masuk','pindah_keluar','meninggal','perkawinan','perceraian'),
    tgl_mutasi DATE,
    keterangan TEXT,
    no_surat VARCHAR(50),
    petugas_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- MODUL ADMINISTRASI
-- ============================================================
CREATE TABLE jenis_surat (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode VARCHAR(20) UNIQUE,
    nama VARCHAR(100),
    template TEXT,
    persyaratan TEXT,
    biaya DECIMAL(10,2) DEFAULT 0,
    masa_berlaku INT COMMENT 'hari',
    status ENUM('aktif','nonaktif') DEFAULT 'aktif'
);

CREATE TABLE permohonan_surat (
    id INT AUTO_INCREMENT PRIMARY KEY,
    no_permohonan VARCHAR(30) UNIQUE,
    jenis_surat_id INT,
    pemohon_nik VARCHAR(16),
    pemohon_nama VARCHAR(100),
    keperluan TEXT,
    status ENUM('pending','diproses','selesai','ditolak') DEFAULT 'pending',
    tgl_permohonan DATETIME DEFAULT CURRENT_TIMESTAMP,
    tgl_selesai DATETIME,
    petugas_id INT,
    catatan TEXT,
    file_surat VARCHAR(255),
    notif_wa TINYINT(1) DEFAULT 0,
    notif_email TINYINT(1) DEFAULT 0,
    FOREIGN KEY (jenis_surat_id) REFERENCES jenis_surat(id)
);

CREATE TABLE arsip_dokumen (
    id INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(200),
    kategori ENUM('peraturan_desa','keputusan','surat_masuk','surat_keluar','laporan','lainnya'),
    no_dokumen VARCHAR(50),
    tgl_dokumen DATE,
    file_path VARCHAR(255),
    deskripsi TEXT,
    pengunggah_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE agenda_kegiatan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(200),
    jenis ENUM('rapat','musyawarah','perayaan','pelatihan','lainnya'),
    deskripsi TEXT,
    tgl_mulai DATETIME,
    tgl_selesai DATETIME,
    lokasi VARCHAR(200),
    penanggung_jawab VARCHAR(100),
    status ENUM('akan_datang','berlangsung','selesai','batal') DEFAULT 'akan_datang',
    peserta TEXT,
    notulensi TEXT,
    foto VARCHAR(255),
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- MODUL KEUANGAN DESA
-- ============================================================
CREATE TABLE apbdes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tahun YEAR NOT NULL,
    status ENUM('draft','disetujui','berjalan','selesai') DEFAULT 'draft',
    total_pendapatan DECIMAL(15,2) DEFAULT 0,
    total_belanja DECIMAL(15,2) DEFAULT 0,
    total_pembiayaan DECIMAL(15,2) DEFAULT 0,
    tgl_penetapan DATE,
    no_peraturan VARCHAR(50),
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE apbdes_rincian (
    id INT AUTO_INCREMENT PRIMARY KEY,
    apbdes_id INT,
    jenis ENUM('pendapatan','belanja','pembiayaan'),
    kode_rekening VARCHAR(20),
    uraian VARCHAR(200),
    anggaran DECIMAL(15,2),
    realisasi DECIMAL(15,2) DEFAULT 0,
    persentase DECIMAL(5,2) DEFAULT 0,
    FOREIGN KEY (apbdes_id) REFERENCES apbdes(id)
);

CREATE TABLE transaksi_keuangan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    apbdes_id INT,
    rincian_id INT,
    jenis ENUM('penerimaan','pengeluaran'),
    tgl_transaksi DATE,
    uraian VARCHAR(200),
    jumlah DECIMAL(15,2),
    no_bukti VARCHAR(50),
    sumber_dana VARCHAR(100),
    bendahara_id INT,
    keterangan TEXT,
    bukti_file VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (apbdes_id) REFERENCES apbdes(id)
);

CREATE TABLE aset_desa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_aset VARCHAR(20),
    nama_aset VARCHAR(200),
    kategori ENUM('tanah','bangunan','peralatan','kendaraan','infrastruktur','lainnya'),
    lokasi VARCHAR(200),
    tgl_perolehan DATE,
    nilai_perolehan DECIMAL(15,2),
    kondisi ENUM('baik','rusak_ringan','rusak_sedang','rusak_berat'),
    keterangan TEXT,
    foto VARCHAR(255),
    koordinat_lat DECIMAL(10,8),
    koordinat_lng DECIMAL(11,8),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- MODUL LAYANAN PUBLIK
-- ============================================================
CREATE TABLE pengaduan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    no_tiket VARCHAR(20) UNIQUE,
    pelapor_nik VARCHAR(16),
    pelapor_nama VARCHAR(100),
    pelapor_hp VARCHAR(20),
    pelapor_email VARCHAR(100),
    kategori ENUM('infrastruktur','keamanan','kebersihan','sosial','administrasi','lainnya'),
    judul VARCHAR(200),
    uraian TEXT,
    lokasi VARCHAR(200),
    koordinat_lat DECIMAL(10,8),
    koordinat_lng DECIMAL(11,8),
    foto VARCHAR(255),
    status ENUM('masuk','diproses','selesai','ditutup') DEFAULT 'masuk',
    prioritas ENUM('rendah','sedang','tinggi','darurat') DEFAULT 'sedang',
    petugas_id INT,
    tgl_masuk DATETIME DEFAULT CURRENT_TIMESTAMP,
    tgl_selesai DATETIME,
    publik TINYINT(1) DEFAULT 1
);

CREATE TABLE tindak_lanjut_pengaduan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pengaduan_id INT,
    petugas_id INT,
    keterangan TEXT,
    status_baru ENUM('masuk','diproses','selesai','ditutup'),
    foto VARCHAR(255),
    tgl_tindak DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pengaduan_id) REFERENCES pengaduan(id)
);

CREATE TABLE notifikasi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    judul VARCHAR(200),
    pesan TEXT,
    jenis ENUM('info','sukses','peringatan','error'),
    referensi_tabel VARCHAR(50),
    referensi_id INT,
    dibaca TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- MODUL BUMDES
-- ============================================================
CREATE TABLE bumdes_info (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(200),
    singkatan VARCHAR(50),
    alamat TEXT,
    telepon VARCHAR(20),
    email VARCHAR(100),
    modal_awal DECIMAL(15,2),
    tgl_berdiri DATE,
    no_peraturan VARCHAR(50),
    visi TEXT,
    misi TEXT,
    logo VARCHAR(255),
    status ENUM('aktif','nonaktif') DEFAULT 'aktif'
);

CREATE TABLE unit_usaha (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bumdes_id INT,
    nama VARCHAR(200),
    jenis ENUM('pertanian','perdagangan','pariwisata','simpan_pinjam','jasa','produksi','lainnya'),
    deskripsi TEXT,
    modal DECIMAL(15,2),
    tgl_berdiri DATE,
    pengelola VARCHAR(100),
    lokasi VARCHAR(200),
    status ENUM('aktif','nonaktif') DEFAULT 'aktif',
    foto VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (bumdes_id) REFERENCES bumdes_info(id)
);

CREATE TABLE produk_bumdes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    unit_id INT,
    nama VARCHAR(200),
    deskripsi TEXT,
    kategori VARCHAR(100),
    harga DECIMAL(12,2),
    stok INT DEFAULT 0,
    satuan VARCHAR(20),
    foto VARCHAR(255),
    status ENUM('tersedia','habis','nonaktif') DEFAULT 'tersedia',
    terjual INT DEFAULT 0,
    rating DECIMAL(3,2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (unit_id) REFERENCES unit_usaha(id)
);

CREATE TABLE transaksi_bumdes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    unit_id INT,
    jenis ENUM('penjualan','pembelian','pengeluaran','pendapatan'),
    produk_id INT,
    qty INT,
    harga_satuan DECIMAL(12,2),
    total DECIMAL(12,2),
    pembeli_nama VARCHAR(100),
    pembeli_hp VARCHAR(20),
    metode_bayar ENUM('tunai','transfer','qris','ewallet') DEFAULT 'tunai',
    status_bayar ENUM('pending','lunas','batal') DEFAULT 'lunas',
    no_transaksi VARCHAR(30),
    keterangan TEXT,
    petugas_id INT,
    tgl_transaksi DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (unit_id) REFERENCES unit_usaha(id)
);

CREATE TABLE karyawan_bumdes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    unit_id INT,
    nama VARCHAR(100),
    nik VARCHAR(16),
    jabatan VARCHAR(100),
    tgl_masuk DATE,
    gaji DECIMAL(10,2),
    status ENUM('aktif','nonaktif') DEFAULT 'aktif',
    telepon VARCHAR(20),
    foto VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- MODUL GIS
-- ============================================================
CREATE TABLE fasilitas_desa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(200),
    kategori ENUM('pendidikan','kesehatan','pemerintahan','ibadah','olahraga','perdagangan','wisata','infrastruktur','lainnya'),
    alamat TEXT,
    koordinat_lat DECIMAL(10,8),
    koordinat_lng DECIMAL(11,8),
    deskripsi TEXT,
    foto VARCHAR(255),
    kondisi ENUM('baik','rusak_ringan','rusak_berat'),
    status ENUM('aktif','nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE proyek_pembangunan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(200),
    jenis VARCHAR(100),
    lokasi VARCHAR(200),
    koordinat_lat DECIMAL(10,8),
    koordinat_lng DECIMAL(11,8),
    anggaran DECIMAL(15,2),
    sumber_dana VARCHAR(100),
    tgl_mulai DATE,
    tgl_selesai DATE,
    pelaksana VARCHAR(200),
    progres INT DEFAULT 0 COMMENT 'persen',
    status ENUM('perencanaan','berjalan','selesai','ditunda') DEFAULT 'perencanaan',
    foto VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- PORTAL INFORMASI & TRANSPARANSI
-- ============================================================
CREATE TABLE berita_desa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(300),
    slug VARCHAR(300),
    kategori ENUM('berita','pengumuman','artikel','galeri') DEFAULT 'berita',
    konten LONGTEXT,
    thumbnail VARCHAR(255),
    penulis_id INT,
    status ENUM('draft','published','archived') DEFAULT 'draft',
    views INT DEFAULT 0,
    tgl_publish DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE forum_diskusi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(300),
    konten TEXT,
    kategori VARCHAR(100),
    user_id INT,
    status ENUM('aktif','ditutup','dihapus') DEFAULT 'aktif',
    views INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE forum_komentar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    forum_id INT,
    user_id INT,
    komentar TEXT,
    parent_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (forum_id) REFERENCES forum_diskusi(id)
);

CREATE TABLE pengaturan_desa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_desa VARCHAR(100),
    kode_desa VARCHAR(20),
    kecamatan VARCHAR(100),
    kabupaten VARCHAR(100),
    provinsi VARCHAR(100),
    kepala_desa VARCHAR(100),
    sekretaris_desa VARCHAR(100),
    alamat VARCHAR(255),
    telepon VARCHAR(20),
    email VARCHAR(100),
    website VARCHAR(100),
    logo VARCHAR(255),
    banner VARCHAR(255),
    koordinat_lat DECIMAL(10,8),
    koordinat_lng DECIMAL(11,8),
    zoom_peta INT DEFAULT 13,
    tahun_berdiri YEAR,
    luas_wilayah DECIMAL(10,2),
    jumlah_dusun INT,
    about TEXT,
    visi TEXT,
    misi TEXT
);

-- ============================================================
-- DATA AWAL / SEED DATA
-- ============================================================
INSERT INTO pengaturan_desa VALUES (
    1, 'Desa Mekar Jaya', 'DS001', 'Kecamatan Indah', 'Kabupaten Sejahtera',
    'Jawa Tengah', 'Budi Santoso, S.E.', 'Siti Rahayu',
    'Jl. Desa Mekar Jaya No. 1', '(0271) 123456', 'mekarjaya@desa.go.id',
    'www.mekarjaya.desa.id', NULL, NULL, -7.5000, 110.5000, 14,
    1985, 450.5, 4, 
    'Desa Mekar Jaya merupakan desa yang terletak di kecamatan Indah dengan potensi pertanian dan pariwisata yang besar.',
    'Mewujudkan Desa Mekar Jaya yang Maju, Mandiri, dan Sejahtera',
    'Meningkatkan kualitas SDM dan tata kelola pemerintahan desa'
);

INSERT INTO users (username, password, nama_lengkap, email, role, status) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator Desa', 'admin@desa.go.id', 'super_admin', 'aktif'),
('petugas1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Petugas Pelayanan', 'petugas@desa.go.id', 'petugas', 'aktif'),
('warga1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Budi Santoso', 'budi@email.com', 'warga', 'aktif');

INSERT INTO jenis_surat (kode, nama, persyaratan, biaya, masa_berlaku) VALUES
('SKD', 'Surat Keterangan Domisili', 'KTP, KK', 0, 30),
('SKTM', 'Surat Keterangan Tidak Mampu', 'KTP, KK, Surat RT', 0, 90),
('SKU', 'Surat Keterangan Usaha', 'KTP, KK, Foto Usaha', 0, 365),
('SKBM', 'Surat Keterangan Belum Menikah', 'KTP, KK, Surat RT', 0, 30),
('SKK', 'Surat Keterangan Kelahiran', 'Surat Bidan/RS, KK', 0, 0),
('SKP', 'Surat Keterangan Pindah', 'KTP, KK', 0, 0),
('SKCK', 'Surat Pengantar SKCK', 'KTP, KK, Pas Foto', 0, 14);

INSERT INTO bumdes_info (nama, singkatan, alamat, modal_awal, tgl_berdiri, no_peraturan, visi, misi, status) VALUES
('Badan Usaha Milik Desa Mekar Jaya', 'BUMDes Mekar', 'Jl. Desa Mekar Jaya No. 5', 100000000, '2018-01-15', 'PERDES No. 3/2018', 'Menjadi BUMDes terdepan dalam pemberdayaan ekonomi desa', 'Mengelola usaha secara profesional untuk meningkatkan kesejahteraan warga', 'aktif');

INSERT INTO kartu_keluarga (no_kk, kepala_keluarga, alamat, rt, rw, dusun, desa, kecamatan, kabupaten, provinsi, status_ekonomi) VALUES
('3301010101010001', 'Budi Santoso', 'Jl. Melati No. 5', '001', '001', 'Dusun Utara', 'Mekar Jaya', 'Indah', 'Sejahtera', 'Jawa Tengah', 'menengah'),
('3301010101010002', 'Siti Aminah', 'Jl. Mawar No. 10', '001', '001', 'Dusun Utara', 'Mekar Jaya', 'Indah', 'Sejahtera', 'Jawa Tengah', 'miskin'),
('3301010101010003', 'Ahmad Fauzi', 'Jl. Kenanga No. 3', '001', '002', 'Dusun Selatan', 'Mekar Jaya', 'Indah', 'Sejahtera', 'Jawa Tengah', 'mampu');

INSERT INTO penduduk (nik, no_kk, nama, tempat_lahir, tgl_lahir, jenis_kelamin, agama, pendidikan, pekerjaan, status_perkawinan, status_hubungan) VALUES
('3301010101010001', '3301010101010001', 'Budi Santoso', 'Semarang', '1980-05-15', 'L', 'Islam', 'S1', 'PNS', 'Kawin', 'Kepala Keluarga'),
('3301010101010002', '3301010101010001', 'Dewi Santoso', 'Semarang', '1983-08-20', 'P', 'Islam', 'S1', 'Ibu Rumah Tangga', 'Kawin', 'Istri'),
('3301010101010003', '3301010101010001', 'Andi Santoso', 'Semarang', '2005-03-10', 'L', 'Islam', 'SMA/SMK', 'Pelajar', 'Belum Kawin', 'Anak'),
('3301010101010004', '3301010101010002', 'Siti Aminah', 'Klaten', '1975-11-25', 'P', 'Islam', 'SD', 'Petani', 'Cerai Mati', 'Kepala Keluarga'),
('3301010101010005', '3301010101010003', 'Ahmad Fauzi', 'Solo', '1970-07-04', 'L', 'Islam', 'S1', 'Wiraswasta', 'Kawin', 'Kepala Keluarga');

INSERT INTO berita_desa (judul, slug, kategori, konten, penulis_id, status, tgl_publish) VALUES
('Musyawarah Perencanaan Pembangunan Desa 2025', 'musrenbang-desa-2025', 'berita', '<p>Desa Mekar Jaya telah melaksanakan Musyawarah Perencanaan Pembangunan (Musrenbang) Desa Tahun 2025 pada tanggal 15 Januari 2025. Kegiatan ini dihadiri oleh seluruh perangkat desa, tokoh masyarakat, dan perwakilan warga.</p>', 1, 'published', NOW()),
('Pengumuman: Pendaftaran Program Bantuan Sosial', 'pengumuman-bansos-2025', 'pengumuman', '<p>Kepada seluruh warga Desa Mekar Jaya, dibuka pendaftaran Program Bantuan Sosial Tahun 2025. Persyaratan: KTP, KK, dan Surat Keterangan Tidak Mampu dari RT/RW.</p>', 1, 'published', NOW());

INSERT INTO fasilitas_desa (nama, kategori, alamat, koordinat_lat, koordinat_lng, kondisi, status) VALUES
('Balai Desa Mekar Jaya', 'pemerintahan', 'Jl. Desa Mekar Jaya No. 1', -7.5000, 110.5000, 'baik', 'aktif'),
('SD Negeri Mekar Jaya 1', 'pendidikan', 'Jl. Pendidikan No. 5', -7.4990, 110.5010, 'baik', 'aktif'),
('Puskesmas Pembantu', 'kesehatan', 'Jl. Kesehatan No. 2', -7.5010, 110.4990, 'baik', 'aktif'),
('Masjid Al-Ikhlas', 'ibadah', 'Jl. Masjid No. 1', -7.4995, 110.5005, 'baik', 'aktif'),
('Lapangan Desa', 'olahraga', 'Jl. Olahraga No. 1', -7.5020, 110.5020, 'baik', 'aktif');

INSERT INTO apbdes (tahun, status, total_pendapatan, total_belanja, tgl_penetapan, no_peraturan, created_by) VALUES
(2025, 'berjalan', 1500000000, 1450000000, '2024-12-31', 'PERDES No. 1/2025', 1);

INSERT INTO apbdes_rincian (apbdes_id, jenis, kode_rekening, uraian, anggaran, realisasi) VALUES
(1, 'pendapatan', '1.1.1', 'Pendapatan Asli Desa', 150000000, 75000000),
(1, 'pendapatan', '1.2.1', 'Dana Desa', 800000000, 400000000),
(1, 'pendapatan', '1.2.2', 'Alokasi Dana Desa', 350000000, 175000000),
(1, 'pendapatan', '1.2.3', 'Bagi Hasil Pajak', 150000000, 60000000),
(1, 'pendapatan', '1.2.4', 'Bantuan Keuangan', 50000000, 0),
(1, 'belanja', '2.1.1', 'Belanja Pegawai', 200000000, 100000000),
(1, 'belanja', '2.2.1', 'Belanja Barang & Jasa', 400000000, 180000000),
(1, 'belanja', '2.3.1', 'Belanja Modal Infrastruktur', 600000000, 250000000),
(1, 'belanja', '2.4.1', 'Belanja Pemberdayaan Masyarakat', 250000000, 100000000);

INSERT INTO pengaduan (no_tiket, pelapor_nik, pelapor_nama, pelapor_hp, kategori, judul, uraian, lokasi, status, prioritas) VALUES
('TKT-2025-001', '3301010101010001', 'Budi Santoso', '081234567890', 'infrastruktur', 'Jalan Rusak di RT 001', 'Jalan di RT 001 banyak lubang dan berbahaya bagi pengguna jalan, terutama di malam hari.', 'Jl. Melati RT 001', 'masuk', 'tinggi'),
('TKT-2025-002', '3301010101010004', 'Siti Aminah', '081234567891', 'kebersihan', 'Sampah Menumpuk di Depan Pasar', 'Sampah di depan pasar sudah menumpuk selama 3 hari dan menimbulkan bau tidak sedap.', 'Area Pasar Desa', 'diproses', 'sedang');
