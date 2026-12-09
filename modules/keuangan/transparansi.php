<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
Auth::check();

$pageTitle  = 'Transparansi Anggaran';
$activePage = 'transparansi';

$tahun  = (int)($_GET['tahun'] ?? date('Y'));
$apbdes = db()->fetchOne("SELECT * FROM apbdes WHERE tahun = ? ORDER BY id DESC LIMIT 1", [$tahun]);
$rincian = $apbdes ? db()->fetchAll("SELECT * FROM apbdes_rincian WHERE apbdes_id = ? ORDER BY jenis, kode_rekening", [$apbdes['id']]) : [];

// Proyek pembangunan publik
$proyek = db()->fetchAll("SELECT * FROM proyek_pembangunan ORDER BY tgl_mulai DESC");

// Stats anggaran
$totalPend = array_sum(array_column(array_filter($rincian, fn($r) => $r['jenis']==='pendapatan'), 'anggaran'));
$totalBel  = array_sum(array_column(array_filter($rincian, fn($r) => $r['jenis']==='belanja'), 'anggaran'));
$realPend  = array_sum(array_column(array_filter($rincian, fn($r) => $r['jenis']==='pendapatan'), 'realisasi'));
$realBel   = array_sum(array_column(array_filter($rincian, fn($r) => $r['jenis']==='belanja'), 'realisasi'));

$tahunList = db()->fetchAll("SELECT DISTINCT tahun FROM apbdes WHERE status != 'draft' ORDER BY tahun DESC");

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="mb-0"><i class="bi bi-eye me-2 text-success"></i>Transparansi & Keterbukaan Informasi Desa</h5>
    <div class="d-flex gap-2">
        <select class="form-select form-select-sm" onchange="window.location.href='?tahun='+this.value" style="width:auto">
            <?php foreach ($tahunList as $t): ?>
            <option value="<?= $t['tahun'] ?>" <?= $t['tahun'] == $tahun ? 'selected' : '' ?>>Tahun <?= $t['tahun'] ?></option>
            <?php endforeach; ?>
        </select>
        <a href="<?= APP_URL ?>/api/laporan.php?type=apbdes&id=<?= $apbdes['id'] ?? 0 ?>" target="_blank" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-printer me-1"></i>Cetak
        </a>
    </div>
</div>

<!-- Header Info Transparansi -->
<div class="welcome-banner mb-4">
    <div class="row align-items-center">
        <div class="col-md-8">
            <div class="welcome-title"><i class="bi bi-shield-check me-2"></i>APBDes Tahun <?= $tahun ?></div>
            <div class="welcome-sub">
                <?php if ($apbdes): ?>
                <?= sanitize($apbdes['no_peraturan'] ?? '-') ?> · Ditetapkan: <?= formatTanggal($apbdes['tgl_penetapan']) ?>
                <?php else: ?>
                Data APBDes tahun <?= $tahun ?> belum tersedia
                <?php endif; ?>
            </div>
        </div>
        <div class="col-md-4 text-md-end mt-2 mt-md-0">
            <a href="<?= APP_URL ?>/portal.php#transparansi" target="_blank" class="btn btn-light btn-sm">
                <i class="bi bi-globe me-1"></i>Lihat di Portal Publik
            </a>
        </div>
    </div>
</div>

<?php if ($apbdes): ?>
<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="stat-card text-center">
            <div class="stat-icon mx-auto" style="background:#e8f5ee;color:#1a6b4a"><i class="bi bi-arrow-down-circle-fill"></i></div>
            <div class="stat-value"><?= 'Rp ' . number_format($totalPend/1000000, 1) . ' Jt' ?></div>
            <div class="stat-label">Anggaran Pendapatan</div>
            <div class="small text-success mt-1">Terealisasi: <?= formatRupiah($realPend) ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card text-center">
            <div class="stat-icon mx-auto" style="background:#fff8e6;color:#f0a500"><i class="bi bi-arrow-up-circle-fill"></i></div>
            <div class="stat-value"><?= 'Rp ' . number_format($totalBel/1000000, 1) . ' Jt' ?></div>
            <div class="stat-label">Anggaran Belanja</div>
            <div class="small text-warning mt-1">Terealisasi: <?= formatRupiah($realBel) ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card text-center">
            <div class="stat-icon mx-auto" style="background:#dbeafe;color:#0891b2"><i class="bi bi-percent"></i></div>
            <div class="stat-value"><?= $totalPend > 0 ? number_format(($realPend/$totalPend)*100, 1) : 0 ?>%</div>
            <div class="stat-label">Realisasi Pendapatan</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card text-center">
            <div class="stat-icon mx-auto" style="background:#dcfce7;color:#166534"><i class="bi bi-percent"></i></div>
            <div class="stat-value"><?= $totalBel > 0 ? number_format(($realBel/$totalBel)*100, 1) : 0 ?>%</div>
            <div class="stat-label">Realisasi Belanja</div>
        </div>
    </div>
</div>

<!-- Charts -->
<div class="row g-4 mb-4">
    <div class="col-md-7">
        <div class="card">
            <div class="card-header py-3 px-4"><i class="bi bi-bar-chart me-2 text-success"></i>Anggaran vs Realisasi per Pos</div>
            <div class="card-body p-4">
                <canvas id="realChart" height="200"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-5">
        <div class="card">
            <div class="card-header py-3 px-4"><i class="bi bi-pie-chart me-2 text-success"></i>Komposisi Belanja</div>
            <div class="card-body p-4">
                <canvas id="belChart" height="200"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Rincian Anggaran -->
<?php foreach (['pendapatan' => 'Pendapatan', 'belanja' => 'Belanja', 'pembiayaan' => 'Pembiayaan'] as $jenis => $label): ?>
<?php $rows = array_filter($rincian, fn($r) => $r['jenis'] === $jenis); ?>
<?php if (!empty($rows)): ?>
<div class="card mb-4">
    <div class="card-header py-3 px-4">
        <i class="bi bi-list-columns me-2 text-success"></i>Rincian <?= $label ?>
        <span class="float-end small text-muted">
            Total: <?= formatRupiah(array_sum(array_column(iterator_to_array((function() use ($rows) { yield from $rows; })()), 'anggaran'))) ?>
        </span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr><th>Kode Rekening</th><th>Uraian</th><th class="text-end">Anggaran</th><th class="text-end">Realisasi</th><th style="width:160px">Progres</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $r):
                    $pct = $r['anggaran'] > 0 ? min(100, ($r['realisasi'] / $r['anggaran']) * 100) : 0;
                    $barColor = $pct >= 80 ? '#22c55e' : ($pct >= 50 ? '#f59e0b' : '#ef4444');
                ?>
                <tr>
                    <td><code class="small"><?= sanitize($r['kode_rekening']) ?></code></td>
                    <td><?= sanitize($r['uraian']) ?></td>
                    <td class="text-end"><?= formatRupiah($r['anggaran']) ?></td>
                    <td class="text-end fw-500 <?= $r['realisasi'] > $r['anggaran'] ? 'text-warning' : 'text-success' ?>"><?= formatRupiah($r['realisasi']) ?></td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="progress flex-grow-1" style="height:8px">
                                <div class="progress-bar" style="width:<?= $pct ?>%;background:<?= $barColor ?>"></div>
                            </div>
                            <small style="width:36px;text-align:right"><?= number_format($pct, 0) ?>%</small>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>
<?php endforeach; ?>

<?php else: ?>
<div class="text-center py-5 text-muted">
    <i class="bi bi-file-earmark-x fs-1 d-block mb-3 opacity-25"></i>
    <p>Data APBDes tahun <?= $tahun ?> belum tersedia atau masih dalam status draft</p>
</div>
<?php endif; ?>

<!-- Proyek Pembangunan -->
<?php if (!empty($proyek)): ?>
<div class="card mt-2">
    <div class="card-header py-3 px-4">
        <i class="bi bi-building-gear me-2 text-success"></i>Proyek Pembangunan Desa
        <span class="badge bg-success ms-2"><?= count($proyek) ?> proyek</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>Nama Proyek</th><th>Jenis</th><th>Anggaran</th><th>Sumber Dana</th><th>Pelaksana</th><th>Periode</th><th>Progres</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($proyek as $p): 
                    $barColor = $p['progres'] >= 80 ? '#22c55e' : ($p['progres'] >= 50 ? '#f59e0b' : '#ef4444');
                ?>
                <tr>
                    <td class="fw-500"><?= sanitize($p['nama']) ?></td>
                    <td><small><?= sanitize($p['jenis']) ?></small></td>
                    <td><?= formatRupiah($p['anggaran']) ?></td>
                    <td><small><?= sanitize($p['sumber_dana'] ?? '-') ?></small></td>
                    <td><small><?= sanitize($p['pelaksana'] ?? '-') ?></small></td>
                    <td><small><?= formatTanggal($p['tgl_mulai']) ?> — <?= formatTanggal($p['tgl_selesai']) ?></small></td>
                    <td style="min-width:120px">
                        <div class="d-flex align-items-center gap-2">
                            <div class="progress flex-grow-1" style="height:6px">
                                <div class="progress-bar" style="width:<?= $p['progres'] ?>%;background:<?= $barColor ?>"></div>
                            </div>
                            <small><?= $p['progres'] ?>%</small>
                        </div>
                    </td>
                    <td><?= statusBadge($p['status']) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<?php
$rincianPend = array_values(array_filter($rincian, fn($r) => $r['jenis'] === 'pendapatan'));
$rincianBel  = array_values(array_filter($rincian, fn($r) => $r['jenis'] === 'belanja'));
$realLabels  = json_encode(array_column($rincian, 'uraian'));
$anggaranData = json_encode(array_map('floatval', array_column($rincian, 'anggaran')));
$realisasiData = json_encode(array_map('floatval', array_column($rincian, 'realisasi')));
$belLabels   = json_encode(array_column($rincianBel, 'uraian'));
$belData     = json_encode(array_map('floatval', array_column($rincianBel, 'anggaran')));

$extraScript = "
<script>
new Chart(document.getElementById('realChart'), {
    type: 'bar',
    data: {
        labels: $realLabels,
        datasets: [
            {label:'Anggaran',data:$anggaranData,backgroundColor:'rgba(8,145,178,0.7)',borderRadius:4},
            {label:'Realisasi',data:$realisasiData,backgroundColor:'rgba(26,107,74,0.8)',borderRadius:4}
        ]
    },
    options:{responsive:true,plugins:{legend:{position:'top'}},scales:{y:{beginAtZero:true,grid:{color:'#f0f0f0'}},x:{grid:{display:false},ticks:{maxRotation:45}}}}
});
makePieChart('belChart', $belLabels, $belData, ['#1a6b4a','#f0a500','#0891b2','#8b5cf6','#dc3545']);
</script>";
require_once __DIR__ . '/../../includes/footer.php';
?>
