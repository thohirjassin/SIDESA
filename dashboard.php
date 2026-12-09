<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
Auth::check();

$pageTitle  = 'Dashboard';
$activePage = 'dashboard';
$desa = getDesa();

// Stats
$totalPenduduk  = db()->fetchOne("SELECT COUNT(*) as c FROM penduduk WHERE status_domisili != 'meninggal'")['c'];
$totalKK        = db()->fetchOne("SELECT COUNT(*) as c FROM kartu_keluarga WHERE status = 'aktif'")['c'];
$suratPending   = db()->fetchOne("SELECT COUNT(*) as c FROM permohonan_surat WHERE status = 'pending'")['c'];
$pengaduanBaru  = db()->fetchOne("SELECT COUNT(*) as c FROM pengaduan WHERE status = 'masuk'")['c'];

$apbdes = db()->fetchOne("SELECT * FROM apbdes WHERE tahun = YEAR(NOW()) ORDER BY id DESC LIMIT 1");
$totalAnggaran  = $apbdes ? $apbdes['total_pendapatan'] : 0;
$realisasiTotal = db()->fetchOne("SELECT SUM(realisasi) as r FROM apbdes_rincian WHERE apbdes_id = ?", [$apbdes['id'] ?? 0])['r'] ?? 0;

$totalProduk   = db()->fetchOne("SELECT COUNT(*) as c FROM produk_bumdes WHERE status = 'tersedia'")['c'];
$totalFasilitas = db()->fetchOne("SELECT COUNT(*) as c FROM fasilitas_desa WHERE status = 'aktif'")['c'];

// Demographics
$byGender   = db()->fetchAll("SELECT jenis_kelamin, COUNT(*) as total FROM penduduk WHERE status_domisili != 'meninggal' GROUP BY jenis_kelamin");
$byAgama    = db()->fetchAll("SELECT agama, COUNT(*) as total FROM penduduk WHERE status_domisili != 'meninggal' GROUP BY agama ORDER BY total DESC LIMIT 5");
$byPendidikan = db()->fetchAll("SELECT pendidikan, COUNT(*) as total FROM penduduk WHERE status_domisili != 'meninggal' AND pendidikan IS NOT NULL GROUP BY pendidikan ORDER BY FIELD(pendidikan,'Tidak Sekolah','SD','SMP','SMA/SMK','D1','D2','D3','S1','S2','S3')");

// Age groups
$ageGroups = db()->fetchAll("SELECT 
    CASE 
        WHEN TIMESTAMPDIFF(YEAR, tgl_lahir, CURDATE()) < 5 THEN 'Balita (0-4)'
        WHEN TIMESTAMPDIFF(YEAR, tgl_lahir, CURDATE()) < 15 THEN 'Anak (5-14)'
        WHEN TIMESTAMPDIFF(YEAR, tgl_lahir, CURDATE()) < 25 THEN 'Remaja (15-24)'
        WHEN TIMESTAMPDIFF(YEAR, tgl_lahir, CURDATE()) < 45 THEN 'Dewasa (25-44)'
        WHEN TIMESTAMPDIFF(YEAR, tgl_lahir, CURDATE()) < 65 THEN 'Lansia Muda (45-64)'
        ELSE 'Lansia (65+)'
    END as kelompok, COUNT(*) as total
    FROM penduduk WHERE status_domisili != 'meninggal' AND tgl_lahir IS NOT NULL
    GROUP BY kelompok ORDER BY MIN(tgl_lahir) DESC");

// Recent activities
$recentSurat   = db()->fetchAll("SELECT * FROM permohonan_surat ORDER BY tgl_permohonan DESC LIMIT 5");
$recentPengaduan = db()->fetchAll("SELECT * FROM pengaduan ORDER BY tgl_masuk DESC LIMIT 5");
$recentBerita  = db()->fetchAll("SELECT * FROM berita_desa WHERE status='published' ORDER BY tgl_publish DESC LIMIT 4");

require_once __DIR__ . '/includes/header.php';
?>

<!-- Welcome Banner -->
<div class="welcome-banner">
    <div class="row align-items-center">
        <div class="col-md-8">
            <div class="welcome-title">Selamat datang, <?= sanitize(Auth::user()['nama']) ?>!</div>
            <div class="welcome-sub">
                <i class="bi bi-calendar3 me-1"></i><?= date('l, d F Y') ?> &nbsp;|&nbsp;
                <i class="bi bi-geo-alt me-1"></i><?= sanitize($desa['nama_desa']) ?>, <?= sanitize($desa['kecamatan']) ?>
            </div>
        </div>
        <div class="col-md-4 text-md-end mt-3 mt-md-0">
            <a href="<?= APP_URL ?>/modules/layanan/pengaduan.php?action=tambah" class="btn btn-light btn-sm me-2">
                <i class="bi bi-plus-circle me-1"></i>Buat Pengaduan
            </a>
            <a href="<?= APP_URL ?>/modules/administrasi/surat.php?action=tambah" class="btn btn-warning btn-sm">
                <i class="bi bi-envelope-plus me-1"></i>Permohonan Surat
            </a>
        </div>
    </div>
</div>

<!-- Stats Row -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#e8f5ee;color:#1a6b4a;"><i class="bi bi-people-fill"></i></div>
            <div class="stat-value"><?= number_format($totalPenduduk) ?></div>
            <div class="stat-label">Total Penduduk</div>
            <div class="stat-change text-success"><i class="bi bi-arrow-up"></i> <?= $totalKK ?> Kepala Keluarga</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#fff8e6;color:#f0a500;"><i class="bi bi-envelope-fill"></i></div>
            <div class="stat-value"><?= $suratPending ?></div>
            <div class="stat-label">Permohonan Surat</div>
            <div class="stat-change text-warning">Menunggu proses</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#fee2e2;color:#dc3545;"><i class="bi bi-megaphone-fill"></i></div>
            <div class="stat-value"><?= $pengaduanBaru ?></div>
            <div class="stat-label">Pengaduan Baru</div>
            <div class="stat-change text-danger">Perlu tindak lanjut</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#dbeafe;color:#0891b2;"><i class="bi bi-cash-stack"></i></div>
            <div class="stat-value"><?= $totalAnggaran > 0 ? 'Rp ' . number_format($totalAnggaran/1000000, 0) . ' Jt' : '-' ?></div>
            <div class="stat-label">APBDes <?= date('Y') ?></div>
            <div class="stat-change text-info">
                <?= $totalAnggaran > 0 ? number_format(($realisasiTotal / $totalAnggaran) * 100, 1) . '% terealisasi' : 'Belum ditetapkan' ?>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Charts -->
    <div class="col-md-8">
        <div class="row g-4">
            <!-- Demografik by Age -->
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center py-3 px-4">
                        <span><i class="bi bi-bar-chart me-2 text-success"></i>Demografi Penduduk per Kelompok Usia</span>
                        <a href="<?= APP_URL ?>/modules/kependudukan/statistik.php" class="btn btn-sm btn-outline-primary">Lihat Detail</a>
                    </div>
                    <div class="card-body p-4">
                        <canvas id="ageChart" height="80"></canvas>
                    </div>
                </div>
            </div>

            <!-- APBDes Progress -->
            <?php if ($apbdes): ?>
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center py-3 px-4">
                        <span><i class="bi bi-cash-stack me-2 text-success"></i>Realisasi APBDes <?= $apbdes['tahun'] ?></span>
                        <a href="<?= APP_URL ?>/modules/keuangan/apbdes.php" class="btn btn-sm btn-outline-primary">Detail</a>
                    </div>
                    <div class="card-body p-4">
                        <?php
                        $rincianList = db()->fetchAll("SELECT * FROM apbdes_rincian WHERE apbdes_id = ? AND jenis = 'pendapatan'", [$apbdes['id']]);
                        foreach ($rincianList as $r):
                            $pct = $r['anggaran'] > 0 ? min(100, ($r['realisasi'] / $r['anggaran']) * 100) : 0;
                            $colorClass = $pct >= 80 ? 'bg-success' : ($pct >= 50 ? 'bg-warning' : 'bg-danger');
                        ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="small fw-500"><?= sanitize($r['uraian']) ?></span>
                                <span class="small text-muted"><?= number_format($pct, 1) ?>%</span>
                            </div>
                            <div class="progress keuangan-progress">
                                <div class="progress-bar <?= $colorClass ?>" style="width:<?= $pct ?>%"></div>
                            </div>
                            <div class="d-flex justify-content-between mt-1">
                                <small class="text-muted">Realisasi: <?= formatRupiah($r['realisasi']) ?></small>
                                <small class="text-muted">Anggaran: <?= formatRupiah($r['anggaran']) ?></small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right Column -->
    <div class="col-md-4">
        <!-- Gender Pie -->
        <div class="card mb-4">
            <div class="card-header py-3 px-4">
                <i class="bi bi-gender-ambiguous me-2 text-success"></i>Berdasarkan Jenis Kelamin
            </div>
            <div class="card-body p-3">
                <canvas id="genderChart" height="180"></canvas>
            </div>
        </div>

        <!-- Agama Pie -->
        <div class="card mb-4">
            <div class="card-header py-3 px-4">
                <i class="bi bi-moon-stars me-2 text-success"></i>Berdasarkan Agama
            </div>
            <div class="card-body p-3">
                <canvas id="agamaChart" height="180"></canvas>
            </div>
        </div>

        <!-- Quick Links -->
        <div class="card">
            <div class="card-header py-3 px-4">
                <i class="bi bi-lightning me-2 text-success"></i>Akses Cepat
            </div>
            <div class="card-body p-3">
                <div class="row g-2">
                    <div class="col-6">
                        <a href="<?= APP_URL ?>/modules/kependudukan/penduduk.php" class="btn btn-outline-success w-100 btn-sm py-2">
                            <i class="bi bi-person-plus d-block fs-5 mb-1"></i>Penduduk
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="<?= APP_URL ?>/modules/administrasi/surat.php" class="btn btn-outline-warning w-100 btn-sm py-2">
                            <i class="bi bi-envelope-plus d-block fs-5 mb-1"></i>Surat
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="<?= APP_URL ?>/modules/bumdes/marketplace.php" class="btn btn-outline-info w-100 btn-sm py-2">
                            <i class="bi bi-shop d-block fs-5 mb-1"></i>Marketplace
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="<?= APP_URL ?>/modules/gis/peta.php" class="btn btn-outline-danger w-100 btn-sm py-2">
                            <i class="bi bi-map d-block fs-5 mb-1"></i>Peta Desa
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Surat & Pengaduan -->
<div class="row g-4 mt-1">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center py-3 px-4">
                <span><i class="bi bi-envelope me-2 text-success"></i>Permohonan Surat Terbaru</span>
                <a href="<?= APP_URL ?>/modules/administrasi/surat.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>No</th><th>Pemohon</th><th>Jenis</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($recentSurat as $s): ?>
                        <tr>
                            <td><small class="text-muted"><?= sanitize($s['no_permohonan']) ?></small></td>
                            <td><?= sanitize($s['pemohon_nama']) ?></td>
                            <td><small><?= sanitize($s['keperluan'] ?? '-') ?></small></td>
                            <td><?= statusBadge($s['status']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($recentSurat)): ?><tr><td colspan="4" class="text-center text-muted py-3">Belum ada data</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center py-3 px-4">
                <span><i class="bi bi-megaphone me-2 text-success"></i>Pengaduan Terbaru</span>
                <a href="<?= APP_URL ?>/modules/layanan/pengaduan.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Tiket</th><th>Judul</th><th>Prioritas</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($recentPengaduan as $p): ?>
                        <tr>
                            <td><small class="text-muted"><?= sanitize($p['no_tiket']) ?></small></td>
                            <td><small><?= sanitize(substr($p['judul'], 0, 30)) ?>...</small></td>
                            <td><span class="badge bg-<?= $p['prioritas'] === 'darurat' ? 'danger' : ($p['prioritas'] === 'tinggi' ? 'warning text-dark' : ($p['prioritas'] === 'sedang' ? 'info' : 'secondary')) ?>"><?= ucfirst($p['prioritas']) ?></span></td>
                            <td><?= statusBadge($p['status']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($recentPengaduan)): ?><tr><td colspan="4" class="text-center text-muted py-3">Belum ada data</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Berita Terbaru -->
<?php if (!empty($recentBerita)): ?>
<div class="row g-4 mt-1">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center py-3 px-4">
                <span><i class="bi bi-newspaper me-2 text-success"></i>Berita & Informasi Desa</span>
                <a href="<?= APP_URL ?>/modules/transparansi/berita.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                <?php foreach ($recentBerita as $b): ?>
                    <div class="col-md-3">
                        <div class="card border h-100">
                            <div style="height:120px;background:#e8f5ee;display:flex;align-items:center;justify-content:center;border-radius:8px 8px 0 0;">
                                <i class="bi bi-newspaper" style="font-size:36px;color:#1a6b4a;opacity:.5;"></i>
                            </div>
                            <div class="card-body p-3">
                                <span class="badge bg-<?= $b['kategori'] === 'pengumuman' ? 'warning text-dark' : 'success' ?> mb-2"><?= ucfirst($b['kategori']) ?></span>
                                <h6 class="card-title" style="font-size:13px;"><?= sanitize($b['judul']) ?></h6>
                                <small class="text-muted"><?= formatTanggal($b['tgl_publish']) ?></small>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php
$extraScript = '
<script>
// Age Chart
const ageLabels = ' . json_encode(array_column($ageGroups, 'kelompok')) . ';
const ageTotals = ' . json_encode(array_map('intval', array_column($ageGroups, 'total'))) . ';
makeBarChart("ageChart", ageLabels, [{
    label: "Jumlah Penduduk",
    data: ageTotals,
    backgroundColor: ["#1a6b4a","#2d7d5a","#f0a500","#0891b2","#8b5cf6","#ec4899"],
    borderRadius: 6
}]);

// Gender Chart
const genderLabels = ' . json_encode(array_map(fn($g) => $g['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan', $byGender)) . ';
const genderData = ' . json_encode(array_map('intval', array_column($byGender, 'total'))) . ';
makePieChart("genderChart", genderLabels, genderData, ["#1a6b4a","#f0a500"]);

// Agama Chart
const agamaLabels = ' . json_encode(array_column($byAgama, 'agama')) . ';
const agamaData = ' . json_encode(array_map('intval', array_column($byAgama, 'total'))) . ';
makePieChart("agamaChart", agamaLabels, agamaData);
</script>';
require_once __DIR__ . '/includes/footer.php';
?>
