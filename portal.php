<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

$desa    = getDesa();
$berita  = db()->fetchAll("SELECT * FROM berita_desa WHERE status='published' ORDER BY tgl_publish DESC LIMIT 6");
$pengumuman = db()->fetchAll("SELECT * FROM berita_desa WHERE status='published' AND kategori='pengumuman' ORDER BY tgl_publish DESC LIMIT 3");
$agenda  = db()->fetchAll("SELECT * FROM agenda_kegiatan WHERE tgl_mulai >= NOW() AND status != 'batal' ORDER BY tgl_mulai ASC LIMIT 5");

// Stats publik
$statPenduduk = db()->fetchOne("SELECT COUNT(*) c FROM penduduk WHERE status_domisili NOT IN ('meninggal','pindah')")['c'];
$statKK       = db()->fetchOne("SELECT COUNT(*) c FROM kartu_keluarga WHERE status='aktif'")['c'];
$statFasilitas = db()->fetchOne("SELECT COUNT(*) c FROM fasilitas_desa WHERE status='aktif'")['c'];
$statProduk   = db()->fetchOne("SELECT COUNT(*) c FROM produk_bumdes WHERE status='tersedia'")['c'];

// APBDes transparansi
$apbdes = db()->fetchOne("SELECT * FROM apbdes WHERE tahun = YEAR(NOW()) AND status != 'draft' LIMIT 1");
$rincianApbdes = $apbdes ? db()->fetchAll("SELECT * FROM apbdes_rincian WHERE apbdes_id = ? ORDER BY jenis, kode_rekening", [$apbdes['id']]) : [];

// Pengaduan publik terbaru
$pengaduanPublik = db()->fetchAll("SELECT * FROM pengaduan WHERE publik=1 ORDER BY tgl_masuk DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Desa - <?= sanitize($desa['nama_desa'] ?? 'Desa') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --primary:#1a6b4a; --primary-dark:#0f4a32; }
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'Plus Jakarta Sans',sans-serif; background:#f8faf9; color:#1a2e22; }
        /* Navbar */
        .portal-nav { background:#0f1c14; padding:12px 0; position:sticky; top:0; z-index:100; }
        .portal-nav .brand { color:#fff; font-size:18px; font-weight:700; text-decoration:none; }
        .portal-nav .brand small { display:block; font-size:11px; color:#7a9e86; font-weight:400; }
        .portal-nav a { color:#a0bfaa; text-decoration:none; font-size:13px; transition:.2s; }
        .portal-nav a:hover { color:#fff; }
        /* Hero */
        .hero { background:linear-gradient(135deg,#0f4a32 0%,#1a6b4a 60%,#2d7d5a 100%); padding:80px 0 60px; color:#fff; }
        .hero h1 { font-size:clamp(28px,5vw,48px); font-weight:800; }
        .hero p { font-size:16px; opacity:.85; }
        .hero-stats { margin-top:48px; }
        .hero-stat { text-align:center; }
        .hero-stat .num { font-size:36px; font-weight:700; }
        .hero-stat .lbl { font-size:13px; opacity:.8; }
        /* Sections */
        section { padding:56px 0; }
        .section-title { font-size:24px; font-weight:700; color:#0f4a32; margin-bottom:8px; }
        .section-sub { color:#6a8f74; font-size:14px; margin-bottom:32px; }
        /* Cards */
        .news-card { background:#fff; border-radius:12px; overflow:hidden; border:1px solid #e8f0e9; transition:.2s; text-decoration:none; color:inherit; display:block; height:100%; }
        .news-card:hover { transform:translateY(-4px); box-shadow:0 8px 24px rgba(0,0,0,.1); color:inherit; }
        .news-img { height:160px; background:#e8f5ee; display:flex; align-items:center; justify-content:center; }
        .news-body { padding:16px; }
        .news-cat { font-size:11px; font-weight:600; padding:3px 10px; border-radius:20px; }
        .news-title { font-size:15px; font-weight:600; color:#0f4a32; margin:8px 0 4px; }
        .news-date { font-size:12px; color:#6a8f74; }
        /* Transparansi */
        .transparan-card { background:#fff; border-radius:12px; border:1px solid #e8f0e9; overflow:hidden; }
        /* Tracking Box */
        .tracking-box { background:#fff; border-radius:16px; padding:32px; border:1px solid #e8f0e9; }
        /* Footer */
        footer { background:#0f1c14; color:#a0bfaa; padding:48px 0 24px; }
        footer h6 { color:#fff; margin-bottom:16px; font-size:14px; }
        footer p, footer a { font-size:13px; line-height:2; }
        footer a { color:#a0bfaa; text-decoration:none; }
        footer a:hover { color:#fff; }
        .footer-bottom { border-top:1px solid rgba(255,255,255,.08); margin-top:32px; padding-top:20px; font-size:12px; }
        /* Pengaduan quick form */
        .quick-form { background:#e8f5ee; border-radius:12px; padding:24px; }
        .anggaran-bar { height:8px; border-radius:4px; background:#e8f0e9; overflow:hidden; }
        .anggaran-fill { height:100%; border-radius:4px; background:#1a6b4a; }
    </style>
</head>
<body>

<!-- Navbar -->
<nav class="portal-nav">
    <div class="container d-flex justify-content-between align-items-center">
        <a href="portal.php" class="brand">
            <div style="display:flex;align-items:center;gap:10px">
                <div style="width:36px;height:36px;border-radius:8px;background:#1a6b4a;display:flex;align-items:center;justify-content:center">
                    <i class="bi bi-geo-alt-fill" style="color:#fff"></i>
                </div>
                <div>
                    <div><?= sanitize($desa['nama_desa'] ?? 'Portal Desa') ?></div>
                    <small><?= sanitize($desa['kecamatan'] ?? '') ?>, <?= sanitize($desa['kabupaten'] ?? '') ?></small>
                </div>
            </div>
        </a>
        <div class="d-none d-md-flex gap-4">
            <a href="#tentang">Tentang</a>
            <a href="#berita">Berita</a>
            <a href="#transparansi">Transparansi</a>
            <a href="#pengaduan">Pengaduan</a>
            <a href="#kontak">Kontak</a>
        </div>
        <a href="<?= APP_URL ?>/login.php" class="btn btn-sm" style="background:#1a6b4a;color:#fff;border-radius:8px">
            <i class="bi bi-box-arrow-in-right me-1"></i>Login
        </a>
    </div>
</nav>

<!-- Hero -->
<div class="hero">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-7">
                <div class="mb-3"><span style="background:rgba(255,255,255,.15);padding:6px 14px;border-radius:20px;font-size:12px">Sistem Informasi Desa</span></div>
                <h1>Selamat Datang di<br><span style="color:#a8d5b5"><?= sanitize($desa['nama_desa'] ?? 'Desa Kami') ?></span></h1>
                <p class="mt-3"><?= sanitize($desa['visi'] ?? 'Desa yang Maju, Mandiri, dan Sejahtera') ?></p>
                <div class="d-flex gap-3 mt-4 flex-wrap">
                    <a href="#pengaduan" class="btn" style="background:#f0a500;color:#fff;border-radius:8px">
                        <i class="bi bi-megaphone me-1"></i>Buat Pengaduan
                    </a>
                    <a href="#transparansi" class="btn btn-outline-light" style="border-radius:8px">
                        <i class="bi bi-eye me-1"></i>Transparansi Anggaran
                    </a>
                </div>
            </div>
            <div class="col-md-5 d-none d-md-block text-end">
                <div style="font-size:120px;opacity:.3">🏘️</div>
            </div>
        </div>
        <div class="hero-stats">
            <div class="row g-3 text-center">
                <div class="col-6 col-md-3">
                    <div class="hero-stat"><div class="num"><?= number_format($statPenduduk) ?></div><div class="lbl"><i class="bi bi-people me-1"></i>Penduduk</div></div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="hero-stat"><div class="num"><?= number_format($statKK) ?></div><div class="lbl"><i class="bi bi-house me-1"></i>Kepala Keluarga</div></div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="hero-stat"><div class="num"><?= $statFasilitas ?></div><div class="lbl"><i class="bi bi-building me-1"></i>Fasilitas Umum</div></div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="hero-stat"><div class="num"><?= $statProduk ?></div><div class="lbl"><i class="bi bi-shop me-1"></i>Produk BUMDes</div></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Pengumuman Ticker -->
<?php if (!empty($pengumuman)): ?>
<div style="background:#f0a500;padding:10px 0">
    <div class="container d-flex align-items-center gap-3">
        <span class="badge bg-dark">📢 Pengumuman</span>
        <div style="overflow:hidden;flex:1">
            <?php foreach ($pengumuman as $p): ?>
            <span class="me-5 small"><?= sanitize($p['judul']) ?></span>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Berita Section -->
<section id="berita">
    <div class="container">
        <div class="section-title">Berita & Informasi Desa</div>
        <div class="section-sub">Kabar terkini dari <?= sanitize($desa['nama_desa'] ?? 'desa') ?></div>
        <div class="row g-4">
            <?php foreach ($berita as $b): ?>
            <div class="col-md-4">
                <a href="#" class="news-card">
                    <div class="news-img">
                        <i class="bi bi-newspaper" style="font-size:48px;color:#1a6b4a;opacity:.3"></i>
                    </div>
                    <div class="news-body">
                        <span class="news-cat <?= $b['kategori']==='pengumuman'?'bg-warning text-dark':'bg-success text-white' ?>"><?= ucfirst($b['kategori']) ?></span>
                        <div class="news-title"><?= sanitize($b['judul']) ?></div>
                        <div class="news-date"><i class="bi bi-calendar3 me-1"></i><?= formatTanggal($b['tgl_publish']) ?></div>
                    </div>
                </a>
            </div>
            <?php endforeach; ?>
            <?php if (empty($berita)): ?>
            <div class="col-12 text-center text-muted py-5">Belum ada berita yang dipublikasikan</div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Agenda -->
<?php if (!empty($agenda)): ?>
<section style="background:#fff;padding:48px 0">
    <div class="container">
        <div class="section-title">Agenda Kegiatan</div>
        <div class="section-sub">Jadwal kegiatan desa mendatang</div>
        <div class="row g-3">
            <?php foreach ($agenda as $a): ?>
            <div class="col-md-6">
                <div style="background:#f8faf9;border-radius:12px;padding:16px;border-left:4px solid #1a6b4a">
                    <div class="d-flex gap-3 align-items-center">
                        <div style="width:50px;height:50px;border-radius:10px;background:#e8f5ee;display:flex;flex-direction:column;align-items:center;justify-content:center;flex-shrink:0">
                            <div style="font-size:16px;font-weight:700;color:#1a6b4a"><?= date('d', strtotime($a['tgl_mulai'])) ?></div>
                            <div style="font-size:10px;color:#6a8f74"><?= date('M', strtotime($a['tgl_mulai'])) ?></div>
                        </div>
                        <div>
                            <div style="font-weight:600;color:#0f4a32"><?= sanitize($a['judul']) ?></div>
                            <small class="text-muted"><i class="bi bi-geo-alt me-1"></i><?= sanitize($a['lokasi'] ?? '') ?> &middot; <?= sanitize($a['jenis']) ?></small>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Transparansi Anggaran -->
<section id="transparansi" style="background:#f8faf9">
    <div class="container">
        <div class="section-title">Transparansi Anggaran</div>
        <div class="section-sub">APBDes Tahun <?= date('Y') ?> — Keterbukaan untuk semua warga</div>
        <?php if ($apbdes): ?>
        <div class="row g-4">
            <div class="col-md-4">
                <div style="background:#e8f5ee;border-radius:16px;padding:28px;text-align:center">
                    <div style="font-size:13px;color:#6a8f74;margin-bottom:4px">Total Pendapatan</div>
                    <div style="font-size:28px;font-weight:700;color:#1a6b4a"><?= 'Rp ' . number_format($apbdes['total_pendapatan']/1000000, 1) . ' Jt' ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div style="background:#fff8e6;border-radius:16px;padding:28px;text-align:center">
                    <div style="font-size:13px;color:#6a8f74;margin-bottom:4px">Total Belanja</div>
                    <div style="font-size:28px;font-weight:700;color:#f0a500"><?= 'Rp ' . number_format($apbdes['total_belanja']/1000000, 1) . ' Jt' ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div style="background:#fff;border-radius:16px;padding:28px;text-align:center;border:1px solid #e8f0e9">
                    <div style="font-size:13px;color:#6a8f74;margin-bottom:4px">Status</div>
                    <div style="font-size:20px;font-weight:700;color:#0f4a32"><?= ucfirst($apbdes['status']) ?></div>
                    <div style="font-size:12px;color:#6a8f74"><?= sanitize($apbdes['no_peraturan'] ?? '') ?></div>
                </div>
            </div>
            <div class="col-12">
                <div class="transparan-card">
                    <div style="padding:16px 20px;border-bottom:1px solid #e8f0e9;font-weight:600;color:#0f4a32">Rincian Anggaran & Realisasi</div>
                    <div style="padding:20px">
                        <?php foreach ($rincianApbdes as $r):
                            $pct = $r['anggaran'] > 0 ? min(100, ($r['realisasi'] / $r['anggaran']) * 100) : 0;
                        ?>
                        <div style="margin-bottom:16px">
                            <div style="display:flex;justify-content:space-between;margin-bottom:4px">
                                <span style="font-size:13px;font-weight:500"><?= sanitize($r['uraian']) ?> <span style="font-size:11px;color:#6a8f74">(<?= ucfirst($r['jenis']) ?>)</span></span>
                                <span style="font-size:12px;color:#6a8f74"><?= number_format($pct, 1) ?>% | <?= formatRupiah($r['realisasi']) ?></span>
                            </div>
                            <div class="anggaran-bar">
                                <div class="anggaran-fill" style="width:<?= $pct ?>%;background:<?= $r['jenis']==='pendapatan'?'#1a6b4a':'#f0a500' ?>"></div>
                            </div>
                            <div style="font-size:11px;color:#9ca3af;margin-top:2px">Anggaran: <?= formatRupiah($r['anggaran']) ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php else: ?>
        <div class="text-center text-muted py-5">APBDes tahun <?= date('Y') ?> belum dipublikasikan</div>
        <?php endif; ?>
    </div>
</section>

<!-- Pengaduan Section -->
<section id="pengaduan" style="background:#fff">
    <div class="container">
        <div class="row g-5">
            <div class="col-md-6">
                <div class="section-title">Buat Pengaduan</div>
                <div class="section-sub">Sampaikan keluhan, saran, atau laporan kepada pemerintah desa</div>
                <div class="quick-form">
                    <form action="<?= APP_URL ?>/modules/layanan/pengaduan.php?action=tambah" method="GET">
                        <div class="mb-3">
                            <label style="font-size:13px;font-weight:500;color:#2d4a35;margin-bottom:4px;display:block">Nama Anda</label>
                            <input type="text" class="form-control" placeholder="Nama lengkap">
                        </div>
                        <div class="mb-3">
                            <label style="font-size:13px;font-weight:500;color:#2d4a35;margin-bottom:4px;display:block">Kategori</label>
                            <select class="form-select">
                                <option>Infrastruktur</option>
                                <option>Kebersihan</option>
                                <option>Keamanan</option>
                                <option>Lainnya</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label style="font-size:13px;font-weight:500;color:#2d4a35;margin-bottom:4px;display:block">Deskripsi</label>
                            <textarea class="form-control" rows="3" placeholder="Deskripsikan pengaduan Anda..."></textarea>
                        </div>
                        <a href="<?= APP_URL ?>/modules/layanan/pengaduan.php?action=tambah" class="btn w-100" style="background:#1a6b4a;color:#fff">
                            <i class="bi bi-send me-1"></i>Lanjutkan Pengaduan
                        </a>
                    </form>
                </div>
            </div>
            <div class="col-md-6">
                <div class="section-title">Pengaduan Terbaru</div>
                <div class="section-sub">Pengaduan yang sedang ditangani</div>
                <?php foreach ($pengaduanPublik as $pg): ?>
                <div style="border:1px solid #e8f0e9;border-radius:10px;padding:14px;margin-bottom:12px;border-left:3px solid <?= $pg['prioritas']==='darurat'?'#dc3545':($pg['prioritas']==='tinggi'?'#f59e0b':'#0891b2') ?>">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px">
                        <span style="font-size:12px;color:#6a8f74"><?= sanitize($pg['no_tiket']) ?></span>
                        <span style="font-size:11px;padding:2px 8px;border-radius:20px;background:<?= $pg['status']==='selesai'?'#dcfce7':($pg['status']==='diproses'?'#dbeafe':'#f1f5f9') ?>;color:<?= $pg['status']==='selesai'?'#166534':($pg['status']==='diproses'?'#1e40af':'#475569') ?>"><?= ucfirst($pg['status']) ?></span>
                    </div>
                    <div style="font-size:14px;font-weight:500;color:#0f4a32"><?= sanitize($pg['judul']) ?></div>
                    <div style="font-size:12px;color:#6a8f74;margin-top:2px"><i class="bi bi-geo-alt me-1"></i><?= sanitize($pg['lokasi'] ?? '-') ?> · <?= formatTanggal($pg['tgl_masuk']) ?></div>
                </div>
                <?php endforeach; ?>
                <?php if (empty($pengaduanPublik)): ?>
                <p class="text-muted small">Belum ada pengaduan publik</p>
                <?php endif; ?>
                <!-- Tracking -->
                <div class="tracking-box mt-3">
                    <div style="font-weight:600;color:#0f4a32;margin-bottom:12px"><i class="bi bi-search me-2 text-success"></i>Cek Status Pengaduan</div>
                    <div class="d-flex gap-2">
                        <input type="text" class="form-control form-control-sm" id="noTiket" placeholder="Masukkan nomor tiket (TKT-XXXX-XXXX)">
                        <button class="btn btn-sm" style="background:#1a6b4a;color:#fff;white-space:nowrap" onclick="cekTiket()">Cek</button>
                    </div>
                    <div id="hasilCek" class="mt-2"></div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Tentang & Kontak -->
<section id="tentang" style="background:#f8faf9">
    <div class="container">
        <div class="row g-5">
            <div class="col-md-6" id="kontak">
                <div class="section-title">Tentang Desa</div>
                <p style="color:#4a6a55;line-height:1.8"><?= nl2br(sanitize($desa['about'] ?? 'Desa yang penuh potensi dan semangat gotong royong.')) ?></p>
                <div style="margin-top:24px">
                    <div style="display:flex;align-items:center;gap:12px;margin-bottom:12px">
                        <div style="width:36px;height:36px;border-radius:50%;background:#e8f5ee;display:flex;align-items:center;justify-content:center"><i class="bi bi-person-fill" style="color:#1a6b4a"></i></div>
                        <div><div style="font-size:12px;color:#6a8f74">Kepala Desa</div><div style="font-weight:600;color:#0f4a32"><?= sanitize($desa['kepala_desa'] ?? '-') ?></div></div>
                    </div>
                    <div style="display:flex;align-items:center;gap:12px;margin-bottom:12px">
                        <div style="width:36px;height:36px;border-radius:50%;background:#e8f5ee;display:flex;align-items:center;justify-content:center"><i class="bi bi-telephone-fill" style="color:#1a6b4a"></i></div>
                        <div><div style="font-size:12px;color:#6a8f74">Telepon</div><div style="font-weight:600;color:#0f4a32"><?= sanitize($desa['telepon'] ?? '-') ?></div></div>
                    </div>
                    <div style="display:flex;align-items:center;gap:12px">
                        <div style="width:36px;height:36px;border-radius:50%;background:#e8f5ee;display:flex;align-items:center;justify-content:center"><i class="bi bi-envelope-fill" style="color:#1a6b4a"></i></div>
                        <div><div style="font-size:12px;color:#6a8f74">Email</div><div style="font-weight:600;color:#0f4a32"><?= sanitize($desa['email'] ?? '-') ?></div></div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="section-title">Produk BUMDes</div>
                <div class="section-sub">Produk unggulan dari desa kami</div>
                <?php
                $produkFeatured = db()->fetchAll("SELECT p.*, u.nama as unit FROM produk_bumdes p JOIN unit_usaha u ON p.unit_id=u.id WHERE p.status='tersedia' ORDER BY p.terjual DESC LIMIT 4");
                ?>
                <div class="row g-2">
                    <?php foreach ($produkFeatured as $pf): ?>
                    <div class="col-6">
                        <div style="background:#fff;border-radius:10px;border:1px solid #e8f0e9;padding:12px">
                            <div style="font-weight:600;font-size:13px;color:#0f4a32"><?= sanitize($pf['nama']) ?></div>
                            <div style="font-size:12px;color:#6a8f74"><?= sanitize($pf['unit']) ?></div>
                            <div style="font-weight:700;color:#1a6b4a;margin-top:4px"><?= formatRupiah($pf['harga']) ?></div>
                            <div style="font-size:11px;color:#9ca3af">Stok: <?= $pf['stok'] ?> <?= sanitize($pf['satuan'] ?? '') ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($produkFeatured)): ?>
                    <div class="col-12 text-muted small text-center py-3">Belum ada produk</div>
                    <?php endif; ?>
                </div>
                <div class="mt-3">
                    <a href="<?= APP_URL ?>/login.php" class="btn btn-sm w-100" style="background:#1a6b4a;color:#fff;border-radius:8px">
                        <i class="bi bi-shop me-1"></i>Lihat Semua Produk di Marketplace
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Footer -->
<footer>
    <div class="container">
        <div class="row g-4">
            <div class="col-md-4">
                <h6><?= sanitize($desa['nama_desa'] ?? 'Desa') ?></h6>
                <p><?= sanitize($desa['alamat'] ?? '') ?></p>
                <p><?= sanitize($desa['kecamatan'] ?? '') ?>, <?= sanitize($desa['kabupaten'] ?? '') ?></p>
                <p><?= sanitize($desa['provinsi'] ?? '') ?></p>
            </div>
            <div class="col-md-2">
                <h6>Menu</h6>
                <a href="#berita" class="d-block">Berita</a>
                <a href="#transparansi" class="d-block">Transparansi</a>
                <a href="#pengaduan" class="d-block">Pengaduan</a>
                <a href="<?= APP_URL ?>/modules/gis/peta.php" class="d-block">Peta Desa</a>
            </div>
            <div class="col-md-3">
                <h6>Layanan</h6>
                <a href="<?= APP_URL ?>/modules/administrasi/surat.php" class="d-block">Permohonan Surat</a>
                <a href="<?= APP_URL ?>/modules/layanan/tracking.php" class="d-block">Tracking Pengaduan</a>
                <a href="<?= APP_URL ?>/modules/bumdes/marketplace.php" class="d-block">Marketplace BUMDes</a>
            </div>
            <div class="col-md-3">
                <h6>Kontak</h6>
                <p><i class="bi bi-telephone me-1"></i><?= sanitize($desa['telepon'] ?? '-') ?></p>
                <p><i class="bi bi-envelope me-1"></i><?= sanitize($desa['email'] ?? '-') ?></p>
                <p><i class="bi bi-globe me-1"></i><?= sanitize($desa['website'] ?? '-') ?></p>
            </div>
        </div>
        <div class="footer-bottom d-flex justify-content-between">
            <span>© <?= date('Y') ?> <?= sanitize($desa['nama_desa'] ?? 'Desa') ?> — SIDESA v1.0</span>
            <a href="<?= APP_URL ?>/login.php">Admin Login</a>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function cekTiket() {
    var no = document.getElementById('noTiket').value.trim();
    if (!no) return;
    fetch('<?= APP_URL ?>/api/tracking.php?tiket=' + encodeURIComponent(no))
        .then(r => r.json())
        .then(function(data) {
            var el = document.getElementById('hasilCek');
            if (data.found) {
                el.innerHTML = '<div style="background:#e8f5ee;border-radius:8px;padding:12px;margin-top:8px"><strong>' + data.judul + '</strong><br><small>Status: <b>' + data.status + '</b> | ' + data.tgl + '</small></div>';
            } else {
                el.innerHTML = '<div style="background:#fee2e2;border-radius:8px;padding:12px;margin-top:8px;color:#991b1b">Nomor tiket tidak ditemukan.</div>';
            }
        }).catch(function() {
            document.getElementById('hasilCek').innerHTML = '<small class="text-muted">Silakan login untuk cek status.</small>';
        });
}
</script>
</body>
</html>
