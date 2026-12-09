<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
Auth::check();

$pageTitle  = 'Dashboard BUMDes';
$activePage = 'bumdes';

$bumdes = db()->fetchOne("SELECT * FROM bumdes_info WHERE status='aktif' LIMIT 1");

// Stats BUMDes
$totalUnit     = db()->fetchOne("SELECT COUNT(*) c FROM unit_usaha WHERE bumdes_id = ? AND status='aktif'", [$bumdes['id'] ?? 0])['c'];
$totalProduk   = db()->fetchOne("SELECT COUNT(*) c FROM produk_bumdes p JOIN unit_usaha u ON p.unit_id=u.id WHERE u.bumdes_id=? AND p.status='tersedia'", [$bumdes['id'] ?? 0])['c'];
$totalKaryawan = db()->fetchOne("SELECT COUNT(*) c FROM karyawan_bumdes k JOIN unit_usaha u ON k.unit_id=u.id WHERE u.bumdes_id=? AND k.status='aktif'", [$bumdes['id'] ?? 0])['c'];
$omsetBulanIni = db()->fetchOne("SELECT COALESCE(SUM(total),0) as t FROM transaksi_bumdes t JOIN unit_usaha u ON t.unit_id=u.id WHERE u.bumdes_id=? AND t.jenis='penjualan' AND MONTH(t.tgl_transaksi)=MONTH(NOW()) AND YEAR(t.tgl_transaksi)=YEAR(NOW())", [$bumdes['id'] ?? 0])['t'];
$omsetTahunIni = db()->fetchOne("SELECT COALESCE(SUM(total),0) as t FROM transaksi_bumdes t JOIN unit_usaha u ON t.unit_id=u.id WHERE u.bumdes_id=? AND t.jenis='penjualan' AND YEAR(t.tgl_transaksi)=YEAR(NOW())", [$bumdes['id'] ?? 0])['t'];

$unitList = db()->fetchAll("
    SELECT u.*,
        COALESCE((SELECT SUM(total) FROM transaksi_bumdes t WHERE t.unit_id=u.id AND t.jenis='penjualan' AND YEAR(t.tgl_transaksi)=YEAR(NOW())),0) as omset_tahun,
        COALESCE((SELECT SUM(total) FROM transaksi_bumdes t WHERE t.unit_id=u.id AND t.jenis='penjualan' AND MONTH(t.tgl_transaksi)=MONTH(NOW())),0) as omset_bulan,
        (SELECT COUNT(*) FROM karyawan_bumdes k WHERE k.unit_id=u.id AND k.status='aktif') as jml_karyawan,
        (SELECT COUNT(*) FROM produk_bumdes p WHERE p.unit_id=u.id AND p.status='tersedia') as jml_produk
    FROM unit_usaha u WHERE u.bumdes_id = ? ORDER BY omset_tahun DESC", [$bumdes['id'] ?? 0]);

// Grafik omset per bulan (tahun ini)
$omsetPerBulan = db()->fetchAll("
    SELECT MONTH(t.tgl_transaksi) as bulan, COALESCE(SUM(t.total),0) as total
    FROM transaksi_bumdes t
    JOIN unit_usaha u ON t.unit_id = u.id
    WHERE u.bumdes_id = ? AND t.jenis = 'penjualan' AND YEAR(t.tgl_transaksi) = YEAR(NOW())
    GROUP BY bulan ORDER BY bulan", [$bumdes['id'] ?? 0]);

$bulanLabels = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Ags','Sep','Okt','Nov','Des'];
$omsetData = array_fill(0, 12, 0);
foreach ($omsetPerBulan as $o) {
    $omsetData[(int)$o['bulan'] - 1] = (float)$o['total'];
}

// Produk terlaris
$produkLaris = db()->fetchAll("
    SELECT p.nama, p.terjual, p.harga, u.nama as unit_nama
    FROM produk_bumdes p
    JOIN unit_usaha u ON p.unit_id = u.id
    WHERE u.bumdes_id = ? ORDER BY p.terjual DESC LIMIT 5", [$bumdes['id'] ?? 0]);

// Transaksi terbaru
$transaksiTerbaru = db()->fetchAll("
    SELECT t.*, p.nama as produk_nama, u.nama as unit_nama
    FROM transaksi_bumdes t
    LEFT JOIN produk_bumdes p ON t.produk_id = p.id
    JOIN unit_usaha u ON t.unit_id = u.id
    WHERE u.bumdes_id = ?
    ORDER BY t.tgl_transaksi DESC LIMIT 8", [$bumdes['id'] ?? 0]);

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h5 class="mb-1"><?= sanitize($bumdes['nama'] ?? 'BUMDes') ?></h5>
        <small class="text-muted"><i class="bi bi-calendar3 me-1"></i>Berdiri <?= formatTanggal($bumdes['tgl_berdiri'] ?? null) ?> &nbsp;|&nbsp; <i class="bi bi-file-text me-1"></i><?= sanitize($bumdes['no_peraturan'] ?? '-') ?></small>
    </div>
    <div>
        <a href="<?= APP_URL ?>/modules/bumdes/unit_usaha.php" class="btn btn-outline-success btn-sm me-2">
            <i class="bi bi-briefcase me-1"></i>Unit Usaha
        </a>
        <a href="<?= APP_URL ?>/modules/bumdes/marketplace.php" class="btn btn-primary btn-sm">
            <i class="bi bi-shop me-1"></i>Marketplace
        </a>
    </div>
</div>

<!-- Stats -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#e8f5ee;color:#1a6b4a"><i class="bi bi-briefcase-fill"></i></div>
            <div class="stat-value"><?= $totalUnit ?></div>
            <div class="stat-label">Unit Usaha Aktif</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#fff8e6;color:#f0a500"><i class="bi bi-box-seam-fill"></i></div>
            <div class="stat-value"><?= $totalProduk ?></div>
            <div class="stat-label">Produk Tersedia</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#dbeafe;color:#0891b2"><i class="bi bi-people-fill"></i></div>
            <div class="stat-value"><?= $totalKaryawan ?></div>
            <div class="stat-label">Total Karyawan</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#dcfce7;color:#166534"><i class="bi bi-currency-dollar"></i></div>
            <div class="stat-value"><?= 'Rp ' . number_format($omsetBulanIni/1000000, 1) . ' Jt' ?></div>
            <div class="stat-label">Omset Bulan Ini</div>
            <div class="stat-change text-muted small">Total Tahun: <?= 'Rp ' . number_format($omsetTahunIni/1000000, 1) . ' Jt' ?></div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Omset Chart -->
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header py-3 px-4 d-flex justify-content-between">
                <span><i class="bi bi-graph-up me-2 text-success"></i>Grafik Omset Penjualan <?= date('Y') ?></span>
                <a href="<?= APP_URL ?>/modules/bumdes/keuangan.php" class="btn btn-sm btn-outline-primary">Laporan Lengkap</a>
            </div>
            <div class="card-body p-4">
                <canvas id="omsetChart" height="100"></canvas>
            </div>
        </div>

        <!-- Unit Usaha -->
        <div class="card">
            <div class="card-header py-3 px-4 d-flex justify-content-between">
                <span><i class="bi bi-briefcase me-2 text-success"></i>Kinerja Unit Usaha</span>
                <a href="<?= APP_URL ?>/modules/bumdes/unit_usaha.php" class="btn btn-sm btn-outline-success">Kelola</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Unit Usaha</th><th>Jenis</th><th class="text-end">Omset Bulan</th><th class="text-end">Omset Tahun</th><th>Karyawan</th><th>Produk</th></tr></thead>
                        <tbody>
                        <?php foreach ($unitList as $u): ?>
                        <tr>
                            <td>
                                <div class="fw-500"><?= sanitize($u['nama']) ?></div>
                                <small class="text-muted"><?= sanitize($u['lokasi'] ?? '') ?></small>
                            </td>
                            <td><span class="badge bg-secondary"><?= ucfirst($u['jenis']) ?></span></td>
                            <td class="text-end"><?= formatRupiah($u['omset_bulan']) ?></td>
                            <td class="text-end fw-500 text-success"><?= formatRupiah($u['omset_tahun']) ?></td>
                            <td><?= $u['jml_karyawan'] ?> orang</td>
                            <td><?= $u['jml_produk'] ?> produk</td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($unitList)): ?><tr><td colspan="6" class="text-center text-muted py-4">Belum ada unit usaha</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="col-md-4">
        <!-- Modal info BUMDes -->
        <div class="card mb-4">
            <div class="card-header py-3 px-4"><i class="bi bi-info-circle me-2 text-success"></i>Profil BUMDes</div>
            <div class="card-body p-3">
                <table class="table table-sm table-borderless mb-0">
                    <tr><td class="text-muted small">Modal Awal</td><td class="fw-500"><?= formatRupiah($bumdes['modal_awal'] ?? 0) ?></td></tr>
                    <tr><td class="text-muted small">Pengelola</td><td><?= sanitize($bumdes['nama'] ?? '-') ?></td></tr>
                </table>
                <div class="mt-2 small text-muted"><?= sanitize($bumdes['visi'] ?? '') ?></div>
            </div>
        </div>

        <!-- Produk Terlaris -->
        <div class="card mb-4">
            <div class="card-header py-3 px-4 d-flex justify-content-between">
                <span><i class="bi bi-trophy me-2 text-success"></i>Produk Terlaris</span>
                <a href="<?= APP_URL ?>/modules/bumdes/marketplace.php" class="btn btn-xs btn-outline-primary">Marketplace</a>
            </div>
            <div class="card-body p-3">
                <?php if (empty($produkLaris)): ?>
                <p class="text-muted small text-center">Belum ada data</p>
                <?php endif; ?>
                <?php foreach ($produkLaris as $i => $p): ?>
                <div class="d-flex align-items-center gap-2 mb-3 <?= $i < count($produkLaris)-1 ? 'pb-3 border-bottom' : '' ?>">
                    <div style="width:28px;height:28px;border-radius:50%;background:#e8f5ee;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;color:#1a6b4a;flex-shrink:0"><?= $i+1 ?></div>
                    <div class="flex-grow-1">
                        <div class="small fw-500"><?= sanitize($p['nama']) ?></div>
                        <div class="small text-muted"><?= sanitize($p['unit_nama']) ?></div>
                    </div>
                    <div class="text-end">
                        <div class="small fw-600 text-success"><?= number_format($p['terjual']) ?> terjual</div>
                        <div class="small text-muted"><?= formatRupiah($p['harga']) ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Transaksi Terbaru -->
        <div class="card">
            <div class="card-header py-3 px-4"><i class="bi bi-receipt me-2 text-success"></i>Transaksi Terbaru</div>
            <div class="card-body p-3">
                <?php foreach ($transaksiTerbaru as $t): ?>
                <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                    <div>
                        <div class="small fw-500"><?= sanitize($t['produk_nama'] ?? $t['unit_nama']) ?></div>
                        <small class="text-muted"><?= sanitize($t['pembeli_nama'] ?? 'Anonim') ?> · <?= date('d/m', strtotime($t['tgl_transaksi'])) ?></small>
                    </div>
                    <div class="text-end">
                        <div class="small fw-600 text-success"><?= formatRupiah($t['total']) ?></div>
                        <small class="badge bg-<?= $t['jenis']==='penjualan'?'success':'secondary' ?>"><?= ucfirst($t['jenis']) ?></small>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php if (empty($transaksiTerbaru)): ?>
                <p class="text-muted small text-center">Belum ada transaksi</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
$omsetJson = json_encode($omsetData);
$extraScript = "
<script>
makeLineChart('omsetChart',
    ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Ags','Sep','Okt','Nov','Des'],
    [{
        label: 'Omset Penjualan (Rp)',
        data: $omsetJson,
        borderColor: '#1a6b4a',
        backgroundColor: 'rgba(26,107,74,0.1)',
        fill: true
    }]
);
</script>";
require_once __DIR__ . '/../../includes/footer.php';
?>
