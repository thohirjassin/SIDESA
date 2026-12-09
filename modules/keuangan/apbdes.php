<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
Auth::check();

$pageTitle  = 'APBDes';
$activePage = 'apbdes';
$action     = $_GET['action'] ?? 'list';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'tambah_apbdes') {
        $data = [
            'tahun'           => (int)$_POST['tahun'],
            'status'          => 'draft',
            'total_pendapatan'=> (float)str_replace('.', '', $_POST['total_pendapatan'] ?? 0),
            'total_belanja'   => (float)str_replace('.', '', $_POST['total_belanja'] ?? 0),
            'no_peraturan'    => sanitize($_POST['no_peraturan']),
            'tgl_penetapan'   => $_POST['tgl_penetapan'],
            'created_by'      => Auth::user()['id'],
        ];
        $id = db()->insert('apbdes', $data);
        flash('APBDes tahun ' . $data['tahun'] . ' berhasil dibuat!');
        redirect(APP_URL . '/modules/keuangan/apbdes.php?action=detail&id=' . $id);
    } elseif ($action === 'tambah_rincian') {
        $apbdes_id = (int)$_POST['apbdes_id'];
        $data = [
            'apbdes_id'      => $apbdes_id,
            'jenis'          => sanitize($_POST['jenis']),
            'kode_rekening'  => sanitize($_POST['kode_rekening']),
            'uraian'         => sanitize($_POST['uraian']),
            'anggaran'       => (float)str_replace(['.', ','], ['', '.'], $_POST['anggaran']),
            'realisasi'      => 0,
        ];
        db()->insert('apbdes_rincian', $data);
        // Update total APBDes
        updateTotalApbdes($apbdes_id);
        flash('Rincian anggaran berhasil ditambahkan!');
        redirect(APP_URL . '/modules/keuangan/apbdes.php?action=detail&id=' . $apbdes_id);
    } elseif ($action === 'update_realisasi') {
        $id = (int)$_POST['id'];
        $realisasi = (float)str_replace(['.', ','], ['', '.'], $_POST['realisasi']);
        $r = db()->fetchOne("SELECT * FROM apbdes_rincian WHERE id = ?", [$id]);
        $pct = $r['anggaran'] > 0 ? ($realisasi / $r['anggaran']) * 100 : 0;
        db()->update('apbdes_rincian', ['realisasi' => $realisasi, 'persentase' => $pct], 'id = ?', [$id]);
        updateTotalApbdes($r['apbdes_id']);
        flash('Realisasi berhasil diperbarui!');
        redirect(APP_URL . '/modules/keuangan/apbdes.php?action=detail&id=' . $r['apbdes_id']);
    } elseif ($action === 'update_status') {
        $id = (int)$_POST['id'];
        db()->update('apbdes', ['status' => sanitize($_POST['status'])], 'id = ?', [$id]);
        flash('Status APBDes berhasil diperbarui!');
        redirect(APP_URL . '/modules/keuangan/apbdes.php?action=detail&id=' . $id);
    }
}

function updateTotalApbdes($apbdes_id) {
    $totals = db()->fetchAll("SELECT jenis, SUM(anggaran) as total FROM apbdes_rincian WHERE apbdes_id = ? GROUP BY jenis", [$apbdes_id]);
    $update = [];
    foreach ($totals as $t) {
        if ($t['jenis'] === 'pendapatan') $update['total_pendapatan'] = $t['total'];
        if ($t['jenis'] === 'belanja')    $update['total_belanja']    = $t['total'];
        if ($t['jenis'] === 'pembiayaan') $update['total_pembiayaan'] = $t['total'];
    }
    if (!empty($update)) db()->update('apbdes', $update, 'id = ?', [$apbdes_id]);
}

$apbdesList = db()->fetchAll("SELECT * FROM apbdes ORDER BY tahun DESC");

$detailApbdes   = null;
$rincianList    = [];
$chartPendapatan = [];
$chartBelanja   = [];

if ($action === 'detail' && isset($_GET['id'])) {
    $detailApbdes = db()->fetchOne("SELECT * FROM apbdes WHERE id = ?", [(int)$_GET['id']]);
    if ($detailApbdes) {
        $rincianList = db()->fetchAll("SELECT * FROM apbdes_rincian WHERE apbdes_id = ? ORDER BY jenis, kode_rekening", [$detailApbdes['id']]);
        foreach ($rincianList as $r) {
            if ($r['jenis'] === 'pendapatan') $chartPendapatan[] = $r;
            if ($r['jenis'] === 'belanja')    $chartBelanja[] = $r;
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="mb-0"><i class="bi bi-cash-stack me-2 text-success"></i>APBDes (Anggaran Pendapatan & Belanja Desa)</h5>
    <?php if (Auth::isAdmin()): ?>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalBuatApbdes">
        <i class="bi bi-plus-circle me-1"></i>Buat APBDes Baru
    </button>
    <?php endif; ?>
</div>

<?php if ($action === 'list'): ?>
<div class="row g-4">
    <?php foreach ($apbdesList as $apb):
        $realisasiPct = $apb['total_pendapatan'] > 0
            ? min(100, (db()->fetchOne("SELECT SUM(realisasi) as r FROM apbdes_rincian WHERE apbdes_id = ?", [$apb['id']])['r'] ?? 0) / $apb['total_pendapatan'] * 100)
            : 0;
    ?>
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h5 class="mb-0">APBDes Tahun <?= $apb['tahun'] ?></h5>
                        <small class="text-muted"><?= sanitize($apb['no_peraturan'] ?? '-') ?></small>
                    </div>
                    <?= statusBadge($apb['status']) ?>
                </div>
                <div class="row text-center g-2 mb-3">
                    <div class="col-4">
                        <div class="p-2 rounded" style="background:#e8f5ee">
                            <div class="small text-muted">Pendapatan</div>
                            <div class="fw-600 text-success small"><?= 'Rp ' . number_format($apb['total_pendapatan']/1000000, 1) . ' Jt' ?></div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 rounded" style="background:#fff8e6">
                            <div class="small text-muted">Belanja</div>
                            <div class="fw-600 text-warning small"><?= 'Rp ' . number_format($apb['total_belanja']/1000000, 1) . ' Jt' ?></div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 rounded" style="background:#f0f4ff">
                            <div class="small text-muted">Pembiayaan</div>
                            <div class="fw-600 text-primary small"><?= 'Rp ' . number_format($apb['total_pembiayaan']/1000000, 1) . ' Jt' ?></div>
                        </div>
                    </div>
                </div>
                <div class="mb-2">
                    <div class="d-flex justify-content-between small mb-1">
                        <span>Realisasi Keseluruhan</span>
                        <span><?= number_format($realisasiPct, 1) ?>%</span>
                    </div>
                    <div class="progress" style="height:8px">
                        <div class="progress-bar <?= $realisasiPct >= 80 ? 'bg-success' : ($realisasiPct >= 50 ? 'bg-warning' : 'bg-danger') ?>" style="width:<?= $realisasiPct ?>%"></div>
                    </div>
                </div>
                <div class="mt-3">
                    <a href="?action=detail&id=<?= $apb['id'] ?>" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-eye me-1"></i>Lihat Detail
                    </a>
                    <a href="<?= APP_URL ?>/api/laporan.php?type=apbdes&id=<?= $apb['id'] ?>" class="btn btn-outline-secondary btn-sm" target="_blank">
                        <i class="bi bi-printer me-1"></i>Cetak Laporan
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    <?php if (empty($apbdesList)): ?>
    <div class="col-12">
        <div class="text-center py-5 text-muted">
            <i class="bi bi-cash-stack fs-1 d-block mb-3 opacity-25"></i>
            Belum ada data APBDes. Silakan buat APBDes baru.
        </div>
    </div>
    <?php endif; ?>
</div>

<?php elseif ($action === 'detail' && $detailApbdes): ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="?" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
    <div>
        <?php if (Auth::isAdmin()): ?>
        <button class="btn btn-outline-success btn-sm me-2" data-bs-toggle="modal" data-bs-target="#modalRincian">
            <i class="bi bi-plus me-1"></i>Tambah Rincian
        </button>
        <?php endif; ?>
        <a href="<?= APP_URL ?>/api/laporan.php?type=apbdes&id=<?= $detailApbdes['id'] ?>" target="_blank" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-file-earmark-pdf me-1"></i>Cetak
        </a>
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#e8f5ee;color:#1a6b4a"><i class="bi bi-arrow-down-circle"></i></div>
            <div class="stat-value"><?= 'Rp ' . number_format($detailApbdes['total_pendapatan']/1000000, 1) . ' Jt' ?></div>
            <div class="stat-label">Total Pendapatan</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#fff8e6;color:#f0a500"><i class="bi bi-arrow-up-circle"></i></div>
            <div class="stat-value"><?= 'Rp ' . number_format($detailApbdes['total_belanja']/1000000, 1) . ' Jt' ?></div>
            <div class="stat-label">Total Belanja</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#dbeafe;color:#0891b2"><i class="bi bi-bank"></i></div>
            <div class="stat-value"><?= 'Rp ' . number_format(($detailApbdes['total_pendapatan'] - $detailApbdes['total_belanja'])/1000000, 1) . ' Jt' ?></div>
            <div class="stat-label">Surplus / Defisit</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#dcfce7;color:#166534"><i class="bi bi-calendar-check"></i></div>
            <div class="stat-value"><?= $detailApbdes['tahun'] ?></div>
            <div class="stat-label">Tahun Anggaran <?= statusBadge($detailApbdes['status']) ?></div>
        </div>
    </div>
</div>

<!-- Charts -->
<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header py-3 px-4"><i class="bi bi-pie-chart me-2 text-success"></i>Komposisi Pendapatan</div>
            <div class="card-body"><canvas id="chartPendapatan" height="200"></canvas></div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header py-3 px-4"><i class="bi bi-pie-chart me-2 text-warning"></i>Komposisi Belanja</div>
            <div class="card-body"><canvas id="chartBelanja" height="200"></canvas></div>
        </div>
    </div>
</div>

<!-- Tabel Rincian -->
<?php foreach (['pendapatan' => 'Pendapatan', 'belanja' => 'Belanja', 'pembiayaan' => 'Pembiayaan'] as $jenis => $label): ?>
<?php $rows = array_filter($rincianList, fn($r) => $r['jenis'] === $jenis); ?>
<?php if (!empty($rows)): ?>
<div class="card mb-4">
    <div class="card-header py-3 px-4 d-flex justify-content-between">
        <span><i class="bi bi-list-ul me-2 text-success"></i>Rincian <?= $label ?></span>
        <span class="fw-600 text-success"><?= formatRupiah(array_sum(array_column(iterator_to_array((function() use ($rows) { yield from $rows; })()), 'anggaran'))) ?></span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr><th>Kode</th><th>Uraian</th><th class="text-end">Anggaran</th><th class="text-end">Realisasi</th><th>%</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $r):
                    $pct = $r['anggaran'] > 0 ? min(100, ($r['realisasi'] / $r['anggaran']) * 100) : 0;
                    $barColor = $pct >= 80 ? '#22c55e' : ($pct >= 50 ? '#f59e0b' : '#ef4444');
                ?>
                <tr>
                    <td><code class="small"><?= sanitize($r['kode_rekening']) ?></code></td>
                    <td><?= sanitize($r['uraian']) ?></td>
                    <td class="text-end"><?= formatRupiah($r['anggaran']) ?></td>
                    <td class="text-end"><?= formatRupiah($r['realisasi']) ?></td>
                    <td style="min-width:120px">
                        <div class="d-flex align-items-center gap-2">
                            <div class="progress flex-grow-1" style="height:6px">
                                <div class="progress-bar" style="width:<?= $pct ?>%;background:<?= $barColor ?>"></div>
                            </div>
                            <small><?= number_format($pct, 1) ?>%</small>
                        </div>
                    </td>
                    <td>
                        <?php if (Auth::isAdmin()): ?>
                        <button class="btn btn-xs btn-outline-primary" onclick="setRealisasi(<?= $r['id'] ?>, <?= $r['realisasi'] ?>, '<?= addslashes($r['uraian']) ?>')" data-bs-toggle="modal" data-bs-target="#modalRealisasi">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <?php endif; ?>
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

<!-- Update Status -->
<?php if (Auth::isAdmin()): ?>
<div class="card">
    <div class="card-body py-3 px-4">
        <form method="POST" class="d-flex align-items-center gap-3">
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="id" value="<?= $detailApbdes['id'] ?>">
            <label class="form-label mb-0">Status APBDes:</label>
            <select name="status" class="form-select form-select-sm" style="width:auto">
                <?php foreach (['draft','disetujui','berjalan','selesai'] as $st): ?>
                <option value="<?= $st ?>" <?= $detailApbdes['status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Perbarui Status</button>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Modal Tambah Rincian -->
<div class="modal fade" id="modalRincian" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Tambah Rincian Anggaran</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <form method="POST">
                    <input type="hidden" name="action" value="tambah_rincian">
                    <input type="hidden" name="apbdes_id" value="<?= $detailApbdes['id'] ?>">
                    <div class="mb-3">
                        <label class="form-label">Jenis</label>
                        <select name="jenis" class="form-select" required>
                            <option value="pendapatan">Pendapatan</option>
                            <option value="belanja">Belanja</option>
                            <option value="pembiayaan">Pembiayaan</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kode Rekening</label>
                        <input type="text" name="kode_rekening" class="form-control" placeholder="1.1.1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Uraian</label>
                        <input type="text" name="uraian" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Anggaran (Rp)</label>
                        <input type="number" name="anggaran" class="form-control" min="0" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Simpan</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Update Realisasi -->
<div class="modal fade" id="modalRealisasi" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Update Realisasi</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <p class="text-muted small mb-3" id="uraianRealisasi"></p>
                <form method="POST">
                    <input type="hidden" name="action" value="update_realisasi">
                    <input type="hidden" name="id" id="inputRincianId">
                    <div class="mb-3">
                        <label class="form-label">Realisasi (Rp)</label>
                        <input type="number" name="realisasi" id="inputRealisasi" class="form-control" min="0" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Simpan Realisasi</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>

<!-- Modal Buat APBDes Baru -->
<div class="modal fade" id="modalBuatApbdes" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Buat APBDes Baru</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <form method="POST">
                    <input type="hidden" name="action" value="tambah_apbdes">
                    <div class="mb-3">
                        <label class="form-label">Tahun Anggaran</label>
                        <input type="number" name="tahun" class="form-control" value="<?= date('Y') ?>" min="2000" max="2100" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">No. Peraturan Desa</label>
                        <input type="text" name="no_peraturan" class="form-control" placeholder="PERDES No. X/<?= date('Y') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tanggal Penetapan</label>
                        <input type="date" name="tgl_penetapan" class="form-control">
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Buat APBDes</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
$cpData = json_encode(array_column($chartPendapatan, 'uraian'));
$cpVals = json_encode(array_map('floatval', array_column($chartPendapatan, 'anggaran')));
$cbData = json_encode(array_column($chartBelanja, 'uraian'));
$cbVals = json_encode(array_map('floatval', array_column($chartBelanja, 'anggaran')));
$extraScript = "
<script>
function setRealisasi(id, val, uraian) {
    document.getElementById('inputRincianId').value = id;
    document.getElementById('inputRealisasi').value = val;
    document.getElementById('uraianRealisasi').textContent = uraian;
}
" . ($action === 'detail' ? "
makePieChart('chartPendapatan', $cpData, $cpVals, ['#1a6b4a','#2d7d5a','#4a9e7a','#f0a500','#0891b2']);
makePieChart('chartBelanja', $cbData, $cbVals, ['#f0a500','#ef4444','#8b5cf6','#0891b2','#22c55e']);
" : '') . "
</script>";
require_once __DIR__ . '/../../includes/footer.php';
?>
