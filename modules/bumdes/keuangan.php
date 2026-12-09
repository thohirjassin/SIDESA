<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
Auth::check();

$pageTitle  = 'Keuangan BUMDes';
$activePage = 'bumdes_keuangan';

$bumdes  = db()->fetchOne("SELECT * FROM bumdes_info WHERE status='aktif' LIMIT 1");
$unitList = db()->fetchAll("SELECT * FROM unit_usaha WHERE bumdes_id = ? AND status='aktif' ORDER BY nama", [$bumdes['id'] ?? 0]);

$tahun   = (int)($_GET['tahun'] ?? date('Y'));
$unitId  = (int)($_GET['unit_id'] ?? 0);
$bulan   = (int)($_GET['bulan'] ?? 0);

$action = $_GET['action'] ?? 'laporan';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'tambah_transaksi') {
    db()->insert('transaksi_bumdes', [
        'unit_id'      => (int)$_POST['unit_id'],
        'jenis'        => sanitize($_POST['jenis']),
        'produk_id'    => !empty($_POST['produk_id']) ? (int)$_POST['produk_id'] : null,
        'qty'          => (int)($_POST['qty'] ?? 1),
        'harga_satuan' => (float)str_replace(['.', ','], ['', '.'], $_POST['harga_satuan'] ?? 0),
        'total'        => (float)str_replace(['.', ','], ['', '.'], $_POST['total']),
        'pembeli_nama' => sanitize($_POST['pembeli_nama'] ?? ''),
        'metode_bayar' => sanitize($_POST['metode_bayar'] ?? 'tunai'),
        'status_bayar' => 'lunas',
        'no_transaksi' => 'TRX-' . date('YmdHis'),
        'keterangan'   => sanitize($_POST['keterangan'] ?? ''),
        'petugas_id'   => Auth::user()['id'],
    ]);
    flash('Transaksi berhasil dicatat!');
    redirect(APP_URL . '/modules/bumdes/keuangan.php');
}

// Queries for laba rugi
$whereUnit  = $unitId ? "AND t.unit_id = $unitId" : '';
$whereTahun = "AND YEAR(t.tgl_transaksi) = $tahun";
$whereBulan = $bulan ? "AND MONTH(t.tgl_transaksi) = $bulan" : '';

$pendapatan = db()->fetchOne("SELECT COALESCE(SUM(total),0) t FROM transaksi_bumdes t JOIN unit_usaha u ON t.unit_id=u.id WHERE u.bumdes_id=? AND t.jenis IN ('penjualan','pendapatan') $whereUnit $whereTahun $whereBulan", [$bumdes['id'] ?? 0])['t'];
$pengeluaran = db()->fetchOne("SELECT COALESCE(SUM(total),0) t FROM transaksi_bumdes t JOIN unit_usaha u ON t.unit_id=u.id WHERE u.bumdes_id=? AND t.jenis IN ('pembelian','pengeluaran') $whereUnit $whereTahun $whereBulan", [$bumdes['id'] ?? 0])['t'];
$labaRugi    = $pendapatan - $pengeluaran;

// Per bulan chart
$perBulan = db()->fetchAll("
    SELECT MONTH(t.tgl_transaksi) bulan,
        SUM(CASE WHEN t.jenis IN ('penjualan','pendapatan') THEN t.total ELSE 0 END) pendapatan,
        SUM(CASE WHEN t.jenis IN ('pembelian','pengeluaran') THEN t.total ELSE 0 END) pengeluaran
    FROM transaksi_bumdes t
    JOIN unit_usaha u ON t.unit_id = u.id
    WHERE u.bumdes_id = ? $whereUnit AND YEAR(t.tgl_transaksi) = ?
    GROUP BY bulan ORDER BY bulan", [$bumdes['id'] ?? 0, $tahun]);

$chartLabels = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Ags','Sep','Okt','Nov','Des'];
$chartPend   = array_fill(0, 12, 0);
$chartPeng   = array_fill(0, 12, 0);
foreach ($perBulan as $pb) {
    $chartPend[(int)$pb['bulan'] - 1] = (float)$pb['pendapatan'];
    $chartPeng[(int)$pb['bulan'] - 1] = (float)$pb['pengeluaran'];
}

// Per unit
$perUnit = db()->fetchAll("
    SELECT u.nama, u.jenis,
        SUM(CASE WHEN t.jenis IN ('penjualan','pendapatan') THEN t.total ELSE 0 END) pendapatan,
        SUM(CASE WHEN t.jenis IN ('pembelian','pengeluaran') THEN t.total ELSE 0 END) pengeluaran
    FROM unit_usaha u
    LEFT JOIN transaksi_bumdes t ON t.unit_id=u.id AND YEAR(t.tgl_transaksi)=?
    WHERE u.bumdes_id = ?
    GROUP BY u.id ORDER BY pendapatan DESC", [$tahun, $bumdes['id'] ?? 0]);

// Recent transactions
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;
$totalTrx = db()->fetchOne("SELECT COUNT(*) c FROM transaksi_bumdes t JOIN unit_usaha u ON t.unit_id=u.id WHERE u.bumdes_id=? $whereUnit $whereTahun $whereBulan", [$bumdes['id'] ?? 0])['c'];
$transaksiList = db()->fetchAll("
    SELECT t.*, u.nama as unit_nama, p.nama as produk_nama
    FROM transaksi_bumdes t
    JOIN unit_usaha u ON t.unit_id = u.id
    LEFT JOIN produk_bumdes p ON t.produk_id = p.id
    WHERE u.bumdes_id = ? $whereUnit $whereTahun $whereBulan
    ORDER BY t.tgl_transaksi DESC
    LIMIT $limit OFFSET $offset", [$bumdes['id'] ?? 0]);

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="mb-0"><i class="bi bi-graph-up me-2 text-success"></i>Laporan Keuangan BUMDes</h5>
    <div class="d-flex gap-2">
        <?php if (Auth::isAdmin() || Auth::user()['role'] === 'petugas_bumdes'): ?>
        <button class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalTrx">
            <i class="bi bi-plus me-1"></i>Tambah Transaksi
        </button>
        <?php endif; ?>
        <a href="<?= APP_URL ?>/api/laporan.php?type=bumdes&tahun=<?= $tahun ?>" target="_blank" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-file-earmark-pdf me-1"></i>Ekspor PDF
        </a>
        <button onclick="exportTableCSV('tblTrx','transaksi-bumdes-<?= $tahun ?>')" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-file-earmark-excel me-1"></i>CSV
        </button>
    </div>
</div>

<!-- Filter -->
<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-2">
                <select name="tahun" class="form-select form-select-sm">
                    <?php for ($y = date('Y'); $y >= 2018; $y--): ?>
                    <option value="<?= $y ?>" <?= $y == $tahun ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="bulan" class="form-select form-select-sm">
                    <option value="0">Semua Bulan</option>
                    <?php foreach (['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Ags','Sep','Okt','Nov','Des'] as $mi => $ml): ?>
                    <option value="<?= $mi+1 ?>" <?= ($mi+1) == $bulan ? 'selected' : '' ?>><?= $ml ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <select name="unit_id" class="form-select form-select-sm">
                    <option value="0">Semua Unit Usaha</option>
                    <?php foreach ($unitList as $u): ?>
                    <option value="<?= $u['id'] ?>" <?= $u['id'] == $unitId ? 'selected' : '' ?>><?= sanitize($u['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">Terapkan</button>
            </div>
        </form>
    </div>
</div>

<!-- Laba Rugi Summary -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon" style="background:#dcfce7;color:#166534"><i class="bi bi-arrow-down-circle-fill"></i></div>
            <div class="stat-value text-success"><?= formatRupiah($pendapatan) ?></div>
            <div class="stat-label">Total Pendapatan / Omset</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon" style="background:#fee2e2;color:#991b1b"><i class="bi bi-arrow-up-circle-fill"></i></div>
            <div class="stat-value text-danger"><?= formatRupiah($pengeluaran) ?></div>
            <div class="stat-label">Total Pengeluaran</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon" style="background:<?= $labaRugi >= 0 ? '#e8f5ee' : '#fee2e2' ?>;color:<?= $labaRugi >= 0 ? '#1a6b4a' : '#991b1b' ?>">
                <i class="bi bi-<?= $labaRugi >= 0 ? 'graph-up-arrow' : 'graph-down-arrow' ?>"></i>
            </div>
            <div class="stat-value <?= $labaRugi >= 0 ? 'text-success' : 'text-danger' ?>"><?= formatRupiah(abs($labaRugi)) ?></div>
            <div class="stat-label"><?= $labaRugi >= 0 ? 'Laba Bersih' : 'Rugi' ?></div>
        </div>
    </div>
</div>

<!-- Charts -->
<div class="row g-4 mb-4">
    <div class="col-md-7">
        <div class="card">
            <div class="card-header py-3 px-4"><i class="bi bi-bar-chart me-2 text-success"></i>Pendapatan vs Pengeluaran <?= $tahun ?></div>
            <div class="card-body p-4">
                <canvas id="labaChart" height="120"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-5">
        <div class="card">
            <div class="card-header py-3 px-4"><i class="bi bi-briefcase me-2 text-success"></i>Kinerja per Unit Usaha</div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0 small">
                    <thead><tr><th>Unit</th><th class="text-end">Pendapatan</th><th class="text-end">Pengeluaran</th><th class="text-end">Laba</th></tr></thead>
                    <tbody>
                    <?php foreach ($perUnit as $pu):
                        $laba = $pu['pendapatan'] - $pu['pengeluaran'];
                    ?>
                    <tr>
                        <td>
                            <div class="fw-500"><?= sanitize($pu['nama']) ?></div>
                            <span class="badge bg-secondary" style="font-size:9px"><?= ucfirst($pu['jenis']) ?></span>
                        </td>
                        <td class="text-end text-success"><?= 'Rp' . number_format($pu['pendapatan']/1000, 0) . 'K' ?></td>
                        <td class="text-end text-danger"><?= 'Rp' . number_format($pu['pengeluaran']/1000, 0) . 'K' ?></td>
                        <td class="text-end <?= $laba >= 0 ? 'text-success fw-600' : 'text-danger fw-600' ?>"><?= ($laba >= 0 ? '+' : '') . 'Rp' . number_format($laba/1000, 0) . 'K' ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Tabel Transaksi -->
<div class="card">
    <div class="card-header py-3 px-4 d-flex justify-content-between">
        <span><i class="bi bi-receipt me-2 text-success"></i>Riwayat Transaksi (<?= number_format($totalTrx) ?>)</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 small" id="tblTrx">
                <thead><tr><th>No. Transaksi</th><th>Tgl</th><th>Unit</th><th>Produk/Keterangan</th><th>Jenis</th><th>Pembeli</th><th>Metode</th><th class="text-end">Total</th></tr></thead>
                <tbody>
                <?php foreach ($transaksiList as $t): ?>
                <tr>
                    <td><code><?= sanitize($t['no_transaksi']) ?></code></td>
                    <td><?= date('d/m/Y', strtotime($t['tgl_transaksi'])) ?></td>
                    <td><?= sanitize($t['unit_nama']) ?></td>
                    <td><?= sanitize($t['produk_nama'] ?? $t['keterangan'] ?? '-') ?></td>
                    <td><span class="badge bg-<?= $t['jenis']==='penjualan'?'success':($t['jenis']==='pembelian'?'warning text-dark':'secondary') ?>"><?= ucfirst($t['jenis']) ?></span></td>
                    <td><?= sanitize($t['pembeli_nama'] ?? '-') ?></td>
                    <td><span class="badge bg-light text-dark"><?= ucfirst($t['metode_bayar']) ?></span></td>
                    <td class="text-end <?= in_array($t['jenis'],['penjualan','pendapatan'])?'text-success fw-500':'text-danger' ?>"><?= formatRupiah($t['total']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($transaksiList)): ?><tr><td colspan="8" class="text-center text-muted py-4">Belum ada transaksi</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if (ceil($totalTrx / $limit) > 1): ?>
    <div class="card-footer py-2">
        <nav><ul class="pagination pagination-sm justify-content-end mb-0">
            <?php for ($i = 1; $i <= ceil($totalTrx / $limit); $i++): ?>
            <li class="page-item <?= $i === $page ? 'active' : '' ?>"><a class="page-link" href="?tahun=<?= $tahun ?>&unit_id=<?= $unitId ?>&page=<?= $i ?>"><?= $i ?></a></li>
            <?php endfor; ?>
        </ul></nav>
    </div>
    <?php endif; ?>
</div>

<!-- Modal Tambah Transaksi -->
<div class="modal fade" id="modalTrx" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Tambah Transaksi Manual</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <form method="POST">
                    <input type="hidden" name="action" value="tambah_transaksi">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Unit Usaha</label>
                            <select name="unit_id" class="form-select" required>
                                <option value="">-- Pilih Unit --</option>
                                <?php foreach ($unitList as $u): ?>
                                <option value="<?= $u['id'] ?>"><?= sanitize($u['nama']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Jenis Transaksi</label>
                            <select name="jenis" class="form-select">
                                <option value="penjualan">Penjualan</option>
                                <option value="pembelian">Pembelian / HPP</option>
                                <option value="pengeluaran">Pengeluaran Operasional</option>
                                <option value="pendapatan">Pendapatan Lain</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Total (Rp)</label>
                            <input type="number" name="total" class="form-control" min="0" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Metode Pembayaran</label>
                            <select name="metode_bayar" class="form-select">
                                <option value="tunai">Tunai</option>
                                <option value="transfer">Transfer Bank</option>
                                <option value="qris">QRIS</option>
                                <option value="ewallet">E-Wallet</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nama Pembeli/Pihak</label>
                            <input type="text" name="pembeli_nama" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Keterangan</label>
                            <input type="text" name="keterangan" class="form-control">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-success w-100 mt-3">
                        <i class="bi bi-save me-1"></i>Simpan Transaksi
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
$chartPendJson = json_encode($chartPend);
$chartPengJson = json_encode($chartPeng);
$extraScript = "
<script>
new Chart(document.getElementById('labaChart'), {
    type: 'bar',
    data: {
        labels: ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Ags','Sep','Okt','Nov','Des'],
        datasets: [
            {label:'Pendapatan',data:$chartPendJson,backgroundColor:'rgba(26,107,74,0.8)',borderRadius:4},
            {label:'Pengeluaran',data:$chartPengJson,backgroundColor:'rgba(220,53,69,0.7)',borderRadius:4}
        ]
    },
    options: {
        responsive:true,
        plugins:{legend:{position:'top'}},
        scales:{y:{beginAtZero:true,grid:{color:'#f0f0f0'}},x:{grid:{display:false}}}
    }
});
</script>";
require_once __DIR__ . '/../../includes/footer.php';
?>
