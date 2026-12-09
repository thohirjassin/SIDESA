<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
Auth::check();

$pageTitle  = 'Statistik Demografi';
$activePage = 'statistik_kependudukan';

// Totals
$totalPenduduk  = db()->fetchOne("SELECT COUNT(*) c FROM penduduk WHERE status_domisili NOT IN ('meninggal','pindah')")['c'];
$totalLaki      = db()->fetchOne("SELECT COUNT(*) c FROM penduduk WHERE jenis_kelamin='L' AND status_domisili NOT IN ('meninggal','pindah')")['c'];
$totalPerempuan = db()->fetchOne("SELECT COUNT(*) c FROM penduduk WHERE jenis_kelamin='P' AND status_domisili NOT IN ('meninggal','pindah')")['c'];
$totalKK        = db()->fetchOne("SELECT COUNT(*) c FROM kartu_keluarga WHERE status='aktif'")['c'];
$totalMiskin    = db()->fetchOne("SELECT COUNT(*) c FROM kartu_keluarga WHERE status_ekonomi IN ('sangat_miskin','miskin') AND status='aktif'")['c'];

// Agama
$agama = db()->fetchAll("SELECT agama, COUNT(*) total FROM penduduk WHERE status_domisili NOT IN ('meninggal','pindah') AND agama IS NOT NULL GROUP BY agama ORDER BY total DESC");

// Pendidikan
$pendidikan = db()->fetchAll("SELECT pendidikan, COUNT(*) total FROM penduduk WHERE status_domisili NOT IN ('meninggal','pindah') AND pendidikan IS NOT NULL GROUP BY pendidikan ORDER BY FIELD(pendidikan,'Tidak Sekolah','SD','SMP','SMA/SMK','D1','D2','D3','S1','S2','S3')");

// Pekerjaan (top 10)
$pekerjaan = db()->fetchAll("SELECT pekerjaan, COUNT(*) total FROM penduduk WHERE status_domisili NOT IN ('meninggal','pindah') AND pekerjaan IS NOT NULL AND pekerjaan != '' GROUP BY pekerjaan ORDER BY total DESC LIMIT 10");

// Status perkawinan
$perkawinan = db()->fetchAll("SELECT status_perkawinan, COUNT(*) total FROM penduduk WHERE status_domisili NOT IN ('meninggal','pindah') AND status_perkawinan IS NOT NULL GROUP BY status_perkawinan ORDER BY total DESC");

// Kelompok usia
$ageGroups = db()->fetchAll("SELECT 
    CASE 
        WHEN TIMESTAMPDIFF(YEAR,tgl_lahir,CURDATE()) BETWEEN 0 AND 4   THEN '0-4 (Balita)'
        WHEN TIMESTAMPDIFF(YEAR,tgl_lahir,CURDATE()) BETWEEN 5 AND 9   THEN '5-9 (Anak)'
        WHEN TIMESTAMPDIFF(YEAR,tgl_lahir,CURDATE()) BETWEEN 10 AND 14 THEN '10-14 (Anak)'
        WHEN TIMESTAMPDIFF(YEAR,tgl_lahir,CURDATE()) BETWEEN 15 AND 19 THEN '15-19 (Remaja)'
        WHEN TIMESTAMPDIFF(YEAR,tgl_lahir,CURDATE()) BETWEEN 20 AND 24 THEN '20-24 (Remaja)'
        WHEN TIMESTAMPDIFF(YEAR,tgl_lahir,CURDATE()) BETWEEN 25 AND 29 THEN '25-29 (Dewasa)'
        WHEN TIMESTAMPDIFF(YEAR,tgl_lahir,CURDATE()) BETWEEN 30 AND 34 THEN '30-34 (Dewasa)'
        WHEN TIMESTAMPDIFF(YEAR,tgl_lahir,CURDATE()) BETWEEN 35 AND 39 THEN '35-39 (Dewasa)'
        WHEN TIMESTAMPDIFF(YEAR,tgl_lahir,CURDATE()) BETWEEN 40 AND 44 THEN '40-44 (Dewasa)'
        WHEN TIMESTAMPDIFF(YEAR,tgl_lahir,CURDATE()) BETWEEN 45 AND 49 THEN '45-49 (Lansia Muda)'
        WHEN TIMESTAMPDIFF(YEAR,tgl_lahir,CURDATE()) BETWEEN 50 AND 54 THEN '50-54 (Lansia Muda)'
        WHEN TIMESTAMPDIFF(YEAR,tgl_lahir,CURDATE()) BETWEEN 55 AND 59 THEN '55-59 (Lansia Muda)'
        WHEN TIMESTAMPDIFF(YEAR,tgl_lahir,CURDATE()) BETWEEN 60 AND 64 THEN '60-64 (Lansia)'
        ELSE '65+ (Lansia)'
    END as kelompok,
    COUNT(*) total
    FROM penduduk WHERE status_domisili NOT IN ('meninggal','pindah') AND tgl_lahir IS NOT NULL
    GROUP BY kelompok ORDER BY MIN(tgl_lahir) DESC");

// Per dusun
$perDusun = db()->fetchAll("SELECT kk.dusun, COUNT(p.id) total, SUM(p.jenis_kelamin='L') laki, SUM(p.jenis_kelamin='P') perempuan FROM penduduk p JOIN kartu_keluarga kk ON p.no_kk = kk.no_kk WHERE p.status_domisili NOT IN ('meninggal','pindah') AND kk.dusun IS NOT NULL GROUP BY kk.dusun ORDER BY total DESC");

// Disabilitas
$disabilitas = db()->fetchAll("SELECT penyandang_disabilitas, COUNT(*) total FROM penduduk WHERE status_domisili NOT IN ('meninggal','pindah') AND penyandang_disabilitas != 'Tidak' GROUP BY penyandang_disabilitas");

// Status ekonomi KK
$statusEkonomi = db()->fetchAll("SELECT status_ekonomi, COUNT(*) total FROM kartu_keluarga WHERE status='aktif' GROUP BY status_ekonomi ORDER BY FIELD(status_ekonomi,'sangat_miskin','miskin','hampir_miskin','menengah','mampu')");

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="mb-0"><i class="bi bi-bar-chart me-2 text-success"></i>Statistik Demografi Penduduk</h5>
    <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-printer me-1"></i>Cetak Laporan
    </button>
</div>

<!-- Summary Stats -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-2">
        <div class="stat-card text-center">
            <div style="font-size:28px;font-weight:700;color:#1a6b4a"><?= number_format($totalPenduduk) ?></div>
            <div class="stat-label">Total Penduduk</div>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="stat-card text-center">
            <div style="font-size:28px;font-weight:700;color:#0891b2"><?= number_format($totalLaki) ?></div>
            <div class="stat-label">Laki-laki</div>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="stat-card text-center">
            <div style="font-size:28px;font-weight:700;color:#ec4899"><?= number_format($totalPerempuan) ?></div>
            <div class="stat-label">Perempuan</div>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="stat-card text-center">
            <div style="font-size:28px;font-weight:700;color:#1a6b4a"><?= number_format($totalKK) ?></div>
            <div class="stat-label">Kepala Keluarga</div>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="stat-card text-center">
            <div style="font-size:28px;font-weight:700;color:#f59e0b"><?= number_format($totalMiskin) ?></div>
            <div class="stat-label">KK Miskin/Sangat Miskin</div>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="stat-card text-center">
            <div style="font-size:28px;font-weight:700;color:#8b5cf6"><?= $totalPenduduk > 0 ? number_format($totalLaki/$totalPenduduk*100, 1) : 0 ?>%</div>
            <div class="stat-label">Rasio Laki-laki</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Piramida Usia -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header py-3 px-4"><i class="bi bi-bar-chart-horizontal me-2 text-success"></i>Piramida Penduduk per Kelompok Usia</div>
            <div class="card-body p-4">
                <canvas id="ageChart" height="300"></canvas>
            </div>
        </div>
    </div>

    <!-- Gender Pie -->
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header py-3 px-4"><i class="bi bi-gender-ambiguous me-2 text-success"></i>Jenis Kelamin</div>
            <div class="card-body p-3">
                <canvas id="genderChart" height="200"></canvas>
                <div class="row text-center mt-3">
                    <div class="col-6">
                        <div class="fw-700 text-primary"><?= number_format($totalLaki) ?></div>
                        <div class="small text-muted">Laki-laki</div>
                    </div>
                    <div class="col-6">
                        <div class="fw-700" style="color:#ec4899"><?= number_format($totalPerempuan) ?></div>
                        <div class="small text-muted">Perempuan</div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Agama Pie -->
        <div class="card">
            <div class="card-header py-3 px-4"><i class="bi bi-moon-stars me-2 text-success"></i>Agama</div>
            <div class="card-body p-3">
                <canvas id="agamaChart" height="200"></canvas>
            </div>
        </div>
    </div>

    <!-- Pendidikan Bar -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header py-3 px-4"><i class="bi bi-mortarboard me-2 text-success"></i>Tingkat Pendidikan</div>
            <div class="card-body p-4">
                <canvas id="pendidikanChart" height="200"></canvas>
            </div>
        </div>
    </div>

    <!-- Pekerjaan -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header py-3 px-4"><i class="bi bi-briefcase me-2 text-success"></i>Top 10 Pekerjaan</div>
            <div class="card-body p-4">
                <canvas id="pekerjaanChart" height="200"></canvas>
            </div>
        </div>
    </div>

    <!-- Per Dusun Table -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header py-3 px-4"><i class="bi bi-map me-2 text-success"></i>Distribusi per Dusun</div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Dusun</th><th class="text-center">L</th><th class="text-center">P</th><th class="text-end">Total</th><th>%</th></tr></thead>
                    <tbody>
                    <?php foreach ($perDusun as $d): 
                        $pct = $totalPenduduk > 0 ? ($d['total'] / $totalPenduduk) * 100 : 0;
                    ?>
                    <tr>
                        <td><?= sanitize($d['dusun']) ?></td>
                        <td class="text-center"><?= $d['laki'] ?></td>
                        <td class="text-center"><?= $d['perempuan'] ?></td>
                        <td class="text-end fw-500"><?= number_format($d['total']) ?></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress flex-grow-1" style="height:6px">
                                    <div class="progress-bar bg-success" style="width:<?= $pct ?>%"></div>
                                </div>
                                <small><?= number_format($pct, 1) ?>%</small>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($perDusun)): ?><tr><td colspan="5" class="text-center text-muted py-3">Data tidak tersedia</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Status Ekonomi -->
    <div class="col-md-3">
        <div class="card">
            <div class="card-header py-3 px-4"><i class="bi bi-wallet2 me-2 text-success"></i>Status Ekonomi KK</div>
            <div class="card-body p-3">
                <canvas id="ekonomiChart" height="220"></canvas>
                <table class="table table-sm mt-2 mb-0">
                    <?php foreach ($statusEkonomi as $e):
                        $colorMap = ['sangat_miskin' => '#dc3545', 'miskin' => '#fd7e14', 'hampir_miskin' => '#ffc107', 'menengah' => '#0dcaf0', 'mampu' => '#198754'];
                    ?>
                    <tr>
                        <td><span style="width:10px;height:10px;border-radius:2px;background:<?= $colorMap[$e['status_ekonomi']] ?? '#666' ?>;display:inline-block;margin-right:6px"></span><small><?= ucfirst(str_replace('_', ' ', $e['status_ekonomi'])) ?></small></td>
                        <td class="text-end"><small><?= $e['total'] ?></small></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        </div>
    </div>

    <!-- Perkawinan & Disabilitas -->
    <div class="col-md-3">
        <div class="card mb-4">
            <div class="card-header py-3 px-4"><i class="bi bi-heart me-2 text-success"></i>Status Perkawinan</div>
            <div class="card-body p-3">
                <canvas id="perkawinanChart" height="200"></canvas>
            </div>
        </div>
        <?php if (!empty($disabilitas)): ?>
        <div class="card">
            <div class="card-header py-3 px-4"><i class="bi bi-accessibility me-2 text-success"></i>Penyandang Disabilitas</div>
            <div class="card-body p-3">
                <table class="table table-sm mb-0">
                    <?php foreach ($disabilitas as $d): ?>
                    <tr>
                        <td><small><?= sanitize($d['penyandang_disabilitas']) ?></small></td>
                        <td class="text-end fw-500"><?= $d['total'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php
$ageLabels  = json_encode(array_column($ageGroups, 'kelompok'));
$ageTotals  = json_encode(array_map('intval', array_column($ageGroups, 'total')));
$pdLabels   = json_encode(array_column($pendidikan, 'pendidikan'));
$pdTotals   = json_encode(array_map('intval', array_column($pendidikan, 'total')));
$pkLabels   = json_encode(array_column($pekerjaan, 'pekerjaan'));
$pkTotals   = json_encode(array_map('intval', array_column($pekerjaan, 'total')));
$agamaLbl   = json_encode(array_column($agama, 'agama'));
$agamaTot   = json_encode(array_map('intval', array_column($agama, 'total')));
$pkwLabels  = json_encode(array_column($perkawinan, 'status_perkawinan'));
$pkwTotals  = json_encode(array_map('intval', array_column($perkawinan, 'total')));
$econLabels = json_encode(array_map(fn($e) => ucfirst(str_replace('_',' ',$e['status_ekonomi'])), $statusEkonomi));
$econTotals = json_encode(array_map('intval', array_column($statusEkonomi, 'total')));

$extraScript = "
<script>
makeBarChart('ageChart', $ageLabels, [{label:'Jumlah Penduduk',data:$ageTotals,backgroundColor:'rgba(26,107,74,0.75)',borderRadius:4}]);
makePieChart('genderChart', ['Laki-laki','Perempuan'], [" . $totalLaki . "," . $totalPerempuan . "], ['#0891b2','#ec4899']);
makePieChart('agamaChart', $agamaLbl, $agamaTot);
makeBarChart('pendidikanChart', $pdLabels, [{label:'Jumlah',data:$pdTotals,backgroundColor:'rgba(8,145,178,0.75)',borderRadius:4}]);
makeBarChart('pekerjaanChart', $pkLabels, [{label:'Jumlah',data:$pkTotals,backgroundColor:'rgba(240,165,0,0.75)',borderRadius:4}]);
makePieChart('perkawinanChart', $pkwLabels, $pkwTotals, ['#1a6b4a','#f0a500','#dc3545','#8b5cf6']);
makePieChart('ekonomiChart', $econLabels, $econTotals, ['#dc3545','#fd7e14','#ffc107','#0dcaf0','#198754']);
</script>";
require_once __DIR__ . '/../../includes/footer.php';
?>
