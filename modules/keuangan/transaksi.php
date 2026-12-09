<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
Auth::check();

$pageTitle  = 'Transaksi Keuangan';
$activePage = 'transaksi';
$action     = $_GET['action'] ?? 'list';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'tambah' || $action === 'edit') {
        $bukti = uploadFile('bukti', 'bukti_transaksi', ['jpg','jpeg','png','pdf']);
        $apbdesAktif = db()->fetchOne("SELECT id FROM apbdes WHERE tahun = YEAR(NOW()) AND status != 'draft' ORDER BY id DESC LIMIT 1");
        $data = [
            'apbdes_id'    => !empty($_POST['apbdes_id']) ? (int)$_POST['apbdes_id'] : ($apbdesAktif['id'] ?? null),
            'rincian_id'   => !empty($_POST['rincian_id']) ? (int)$_POST['rincian_id'] : null,
            'jenis'        => sanitize($_POST['jenis']),
            'tgl_transaksi'=> $_POST['tgl_transaksi'],
            'uraian'       => sanitize($_POST['uraian']),
            'jumlah'       => (float)str_replace(['.', ','], ['', '.'], $_POST['jumlah']),
            'no_bukti'     => sanitize($_POST['no_bukti']),
            'sumber_dana'  => sanitize($_POST['sumber_dana']),
            'bendahara_id' => Auth::user()['id'],
            'keterangan'   => sanitize($_POST['keterangan'] ?? ''),
        ];
        if ($bukti && !isset($bukti['error'])) $data['bukti_file'] = $bukti;

        if ($action === 'tambah') {
            db()->insert('transaksi_keuangan', $data);
            // Update realisasi rincian
            if ($data['rincian_id']) updateRealisasiRincian($data['rincian_id']);
            flash('Transaksi berhasil dicatat!');
        } else {
            db()->update('transaksi_keuangan', $data, 'id = ?', [(int)$_POST['id']]);
            if ($data['rincian_id']) updateRealisasiRincian($data['rincian_id']);
            flash('Transaksi berhasil diperbarui!');
        }
        redirect(APP_URL . '/modules/keuangan/transaksi.php');
    } elseif ($action === 'hapus') {
        $trx = db()->fetchOne("SELECT * FROM transaksi_keuangan WHERE id = ?", [(int)$_POST['id']]);
        db()->delete('transaksi_keuangan', 'id = ?', [(int)$_POST['id']]);
        if ($trx && $trx['rincian_id']) updateRealisasiRincian($trx['rincian_id']);
        flash('Transaksi dihapus!', 'warning');
        redirect(APP_URL . '/modules/keuangan/transaksi.php');
    }
}

function updateRealisasiRincian($rincian_id) {
    $total = db()->fetchOne("SELECT COALESCE(SUM(jumlah),0) t FROM transaksi_keuangan WHERE rincian_id = ?", [$rincian_id])['t'];
    $r = db()->fetchOne("SELECT anggaran FROM apbdes_rincian WHERE id = ?", [$rincian_id]);
    $pct = ($r && $r['anggaran'] > 0) ? min(100, ($total / $r['anggaran']) * 100) : 0;
    db()->update('apbdes_rincian', ['realisasi' => $total, 'persentase' => $pct], 'id = ?', [$rincian_id]);
}

$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 25;
$offset = ($page - 1) * $limit;
$search = sanitize($_GET['q'] ?? '');
$filterJenis = sanitize($_GET['jenis'] ?? '');
$filterBulan = (int)($_GET['bulan'] ?? 0);
$filterTahun = (int)($_GET['tahun'] ?? date('Y'));

$where  = 'YEAR(t.tgl_transaksi) = ?';
$params = [$filterTahun];
if ($search)      { $where .= " AND (t.uraian LIKE ? OR t.no_bukti LIKE ?)"; $params = array_merge($params, ["%$search%", "%$search%"]); }
if ($filterJenis) { $where .= " AND t.jenis = ?"; $params[] = $filterJenis; }
if ($filterBulan) { $where .= " AND MONTH(t.tgl_transaksi) = ?"; $params[] = $filterBulan; }

$total = db()->fetchOne("SELECT COUNT(*) c FROM transaksi_keuangan t WHERE $where", $params)['c'];
$pages = ceil($total / $limit);

$transaksiList = db()->fetchAll("
    SELECT t.*, a.tahun as apbdes_tahun, ar.uraian as pos_anggaran, u.nama_lengkap as bendahara
    FROM transaksi_keuangan t
    LEFT JOIN apbdes a ON t.apbdes_id = a.id
    LEFT JOIN apbdes_rincian ar ON t.rincian_id = ar.id
    LEFT JOIN users u ON t.bendahara_id = u.id
    WHERE $where ORDER BY t.tgl_transaksi DESC, t.id DESC
    LIMIT $limit OFFSET $offset
", $params);

// Summary
$totalPenerimaan = db()->fetchOne("SELECT COALESCE(SUM(jumlah),0) t FROM transaksi_keuangan WHERE jenis='penerimaan' AND YEAR(tgl_transaksi)=?", [$filterTahun])['t'];
$totalPengeluaran = db()->fetchOne("SELECT COALESCE(SUM(jumlah),0) t FROM transaksi_keuangan WHERE jenis='pengeluaran' AND YEAR(tgl_transaksi)=?", [$filterTahun])['t'];
$saldo = $totalPenerimaan - $totalPengeluaran;

// APBDes list for form
$apbdesList = db()->fetchAll("SELECT * FROM apbdes ORDER BY tahun DESC");
$rincianAll = db()->fetchAll("SELECT ar.*, a.tahun FROM apbdes_rincian ar JOIN apbdes a ON ar.apbdes_id=a.id ORDER BY a.tahun DESC, ar.jenis, ar.kode_rekening");

$editData = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $editData = db()->fetchOne("SELECT * FROM transaksi_keuangan WHERE id = ?", [(int)$_GET['id']]);
}

// Chart per bulan
$perBulan = db()->fetchAll("
    SELECT MONTH(tgl_transaksi) bulan,
        SUM(CASE WHEN jenis='penerimaan' THEN jumlah ELSE 0 END) penerimaan,
        SUM(CASE WHEN jenis='pengeluaran' THEN jumlah ELSE 0 END) pengeluaran
    FROM transaksi_keuangan WHERE YEAR(tgl_transaksi) = ?
    GROUP BY bulan ORDER BY bulan", [$filterTahun]);

$chartPen = array_fill(0, 12, 0);
$chartKel = array_fill(0, 12, 0);
foreach ($perBulan as $pb) {
    $chartPen[(int)$pb['bulan'] - 1] = (float)$pb['penerimaan'];
    $chartKel[(int)$pb['bulan'] - 1] = (float)$pb['pengeluaran'];
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="mb-0"><i class="bi bi-receipt me-2 text-success"></i>Buku Kas & Transaksi Keuangan Desa</h5>
    <div class="d-flex gap-2">
        <?php if (Auth::isAdmin()): ?>
        <a href="?action=tambah" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-circle me-1"></i>Catat Transaksi
        </a>
        <?php endif; ?>
        <button onclick="exportTableCSV('tblTrx','transaksi-desa-<?= $filterTahun ?>')" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-file-earmark-excel me-1"></i>Export CSV
        </button>
    </div>
</div>

<?php if ($action === 'list'): ?>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon" style="background:#dcfce7;color:#166534"><i class="bi bi-arrow-down-circle-fill"></i></div>
            <div class="stat-value text-success"><?= formatRupiah($totalPenerimaan) ?></div>
            <div class="stat-label">Total Penerimaan <?= $filterTahun ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon" style="background:#fee2e2;color:#991b1b"><i class="bi bi-arrow-up-circle-fill"></i></div>
            <div class="stat-value text-danger"><?= formatRupiah($totalPengeluaran) ?></div>
            <div class="stat-label">Total Pengeluaran <?= $filterTahun ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon" style="background:<?= $saldo >= 0 ? '#e8f5ee' : '#fee2e2' ?>;color:<?= $saldo >= 0 ? '#1a6b4a' : '#991b1b' ?>"><i class="bi bi-wallet2"></i></div>
            <div class="stat-value <?= $saldo >= 0 ? 'text-success' : 'text-danger' ?>"><?= formatRupiah(abs($saldo)) ?></div>
            <div class="stat-label">Saldo <?= $saldo >= 0 ? '(Surplus)' : '(Defisit)' ?></div>
        </div>
    </div>
</div>

<!-- Chart -->
<div class="card mb-4">
    <div class="card-header py-3 px-4">
        <i class="bi bi-bar-chart me-2 text-success"></i>Arus Kas Bulanan <?= $filterTahun ?>
    </div>
    <div class="card-body p-4">
        <canvas id="kasChart" height="80"></canvas>
    </div>
</div>

<!-- Filter -->
<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari uraian, no bukti..." value="<?= $search ?>">
            </div>
            <div class="col-md-2">
                <select name="jenis" class="form-select form-select-sm">
                    <option value="">Semua Jenis</option>
                    <option value="penerimaan" <?= $filterJenis==='penerimaan'?'selected':'' ?>>Penerimaan</option>
                    <option value="pengeluaran" <?= $filterJenis==='pengeluaran'?'selected':'' ?>>Pengeluaran</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="bulan" class="form-select form-select-sm">
                    <option value="0">Semua Bulan</option>
                    <?php $blnNama = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Ags','Sep','Okt','Nov','Des'];
                    foreach ($blnNama as $bi => $bl): ?>
                    <option value="<?= $bi+1 ?>" <?= ($bi+1)==$filterBulan?'selected':'' ?>><?= $bl ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="tahun" class="form-select form-select-sm">
                    <?php for ($y = date('Y'); $y >= 2018; $y--): ?>
                    <option value="<?= $y ?>" <?= $y==$filterTahun?'selected':'' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-1">
                <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
            </div>
            <div class="col-md-2">
                <a href="?" class="btn btn-outline-secondary btn-sm w-100">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Table -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 small" id="tblTrx">
                <thead>
                    <tr><th>Tgl</th><th>No. Bukti</th><th>Uraian</th><th>Pos Anggaran</th><th>Sumber Dana</th><th>Jenis</th><th class="text-end">Jumlah</th><th>Bukti</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                <?php $no = $offset; foreach ($transaksiList as $t): $no++; ?>
                <tr>
                    <td><?= date('d/m/Y', strtotime($t['tgl_transaksi'])) ?></td>
                    <td><code><?= sanitize($t['no_bukti'] ?: '-') ?></code></td>
                    <td><?= sanitize($t['uraian']) ?></td>
                    <td><small class="text-muted"><?= sanitize($t['pos_anggaran'] ?? '-') ?></small></td>
                    <td><small><?= sanitize($t['sumber_dana'] ?? '-') ?></small></td>
                    <td>
                        <span class="badge bg-<?= $t['jenis']==='penerimaan'?'success':'danger' ?>">
                            <?= $t['jenis']==='penerimaan' ? '↓ Masuk' : '↑ Keluar' ?>
                        </span>
                    </td>
                    <td class="text-end fw-500 <?= $t['jenis']==='penerimaan'?'text-success':'text-danger' ?>"><?= formatRupiah($t['jumlah']) ?></td>
                    <td>
                        <?php if ($t['bukti_file']): ?>
                        <a href="<?= UPLOAD_URL . $t['bukti_file'] ?>" target="_blank" class="btn btn-xs btn-outline-info"><i class="bi bi-file-earmark"></i></a>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (Auth::isAdmin()): ?>
                        <a href="?action=edit&id=<?= $t['id'] ?>" class="btn btn-xs btn-outline-warning"><i class="bi bi-pencil"></i></a>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="action" value="hapus">
                            <input type="hidden" name="id" value="<?= $t['id'] ?>">
                            <button class="btn btn-xs btn-outline-danger" data-confirm="Hapus transaksi ini?"><i class="bi bi-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($transaksiList)): ?><tr><td colspan="9" class="text-center text-muted py-4">Belum ada transaksi</td></tr><?php endif; ?>
                </tbody>
                <tfoot>
                    <tr style="background:#f4f7f5;font-weight:600">
                        <td colspan="6" class="text-end">Subtotal Penerimaan:</td>
                        <td class="text-end text-success"><?= formatRupiah(array_sum(array_map(fn($t) => $t['jenis']==='penerimaan' ? $t['jumlah'] : 0, $transaksiList))) ?></td>
                        <td colspan="2"></td>
                    </tr>
                    <tr style="background:#f4f7f5;font-weight:600">
                        <td colspan="6" class="text-end">Subtotal Pengeluaran:</td>
                        <td class="text-end text-danger"><?= formatRupiah(array_sum(array_map(fn($t) => $t['jenis']==='pengeluaran' ? $t['jumlah'] : 0, $transaksiList))) ?></td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    <?php if ($pages > 1): ?>
    <div class="card-footer d-flex justify-content-between py-2">
        <small class="text-muted">Total: <?= number_format($total) ?> transaksi</small>
        <nav><ul class="pagination pagination-sm mb-0">
            <?php for ($i = max(1,$page-2); $i <= min($pages,$page+2); $i++): ?>
            <li class="page-item <?= $i===$page?'active':'' ?>"><a class="page-link" href="?tahun=<?= $filterTahun ?>&page=<?= $i ?>&q=<?= urlencode($search) ?>&jenis=<?= $filterJenis ?>"><?= $i ?></a></li>
            <?php endfor; ?>
        </ul></nav>
    </div>
    <?php endif; ?>
</div>

<?php else: ?>
<!-- Form Tambah/Edit -->
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header py-3 px-4">
                <i class="bi bi-receipt me-2 text-success"></i>
                <?= $action === 'tambah' ? 'Catat Transaksi Baru' : 'Edit Transaksi' ?>
            </div>
            <div class="card-body p-4">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="<?= $action ?>">
                    <?php if ($editData): ?><input type="hidden" name="id" value="<?= $editData['id'] ?>"><?php endif; ?>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Jenis Transaksi <span class="text-danger">*</span></label>
                            <select name="jenis" class="form-select" required>
                                <option value="penerimaan" <?= ($editData['jenis'] ?? '') === 'penerimaan' ? 'selected' : '' ?>>Penerimaan / Pendapatan</option>
                                <option value="pengeluaran" <?= ($editData['jenis'] ?? '') === 'pengeluaran' ? 'selected' : '' ?>>Pengeluaran / Belanja</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tanggal Transaksi <span class="text-danger">*</span></label>
                            <input type="date" name="tgl_transaksi" class="form-control" required value="<?= $editData['tgl_transaksi'] ?? date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">No. Bukti</label>
                            <input type="text" name="no_bukti" class="form-control" placeholder="BKM-001, BKK-001" value="<?= sanitize($editData['no_bukti'] ?? '') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Uraian / Keterangan Transaksi <span class="text-danger">*</span></label>
                            <input type="text" name="uraian" class="form-control" required value="<?= sanitize($editData['uraian'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Jumlah (Rp) <span class="text-danger">*</span></label>
                            <input type="number" name="jumlah" class="form-control" min="0" step="0.01" required value="<?= $editData['jumlah'] ?? '' ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Sumber Dana</label>
                            <input type="text" name="sumber_dana" class="form-control" placeholder="Dana Desa, PADes, ADD, dll" value="<?= sanitize($editData['sumber_dana'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">APBDes</label>
                            <select name="apbdes_id" class="form-select" id="selectApbdes" onchange="loadRincian(this.value)">
                                <option value="">-- Pilih APBDes --</option>
                                <?php foreach ($apbdesList as $a): ?>
                                <option value="<?= $a['id'] ?>" <?= ($editData['apbdes_id'] ?? '') == $a['id'] ? 'selected' : '' ?>>APBDes <?= $a['tahun'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Pos Anggaran</label>
                            <select name="rincian_id" class="form-select" id="selectRincian">
                                <option value="">-- Pilih Pos (opsional) --</option>
                                <?php foreach ($rincianAll as $r): ?>
                                <option value="<?= $r['id'] ?>" data-apbdes="<?= $r['apbdes_id'] ?>" <?= ($editData['rincian_id'] ?? '') == $r['id'] ? 'selected' : '' ?>>
                                    [<?= $r['tahun'] ?>] <?= sanitize($r['kode_rekening']) ?> - <?= sanitize($r['uraian']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Keterangan Tambahan</label>
                            <textarea name="keterangan" class="form-control" rows="2"><?= sanitize($editData['keterangan'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Upload Bukti (Foto/PDF)</label>
                            <input type="file" name="bukti" class="form-control" accept="image/*,.pdf">
                            <?php if (!empty($editData['bukti_file'])): ?>
                            <a href="<?= UPLOAD_URL . $editData['bukti_file'] ?>" target="_blank" class="btn btn-xs btn-outline-success mt-1">
                                <i class="bi bi-file-earmark me-1"></i>Lihat Bukti Saat Ini
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i>Simpan Transaksi</button>
                        <a href="?" class="btn btn-outline-secondary px-4">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php
$cpJson = json_encode($chartPen);
$ckJson = json_encode($chartKel);
$extraScript = "
<script>
new Chart(document.getElementById('kasChart'), {
    type: 'bar',
    data: {
        labels: ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Ags','Sep','Okt','Nov','Des'],
        datasets: [
            {label:'Penerimaan',data:$cpJson,backgroundColor:'rgba(26,107,74,0.8)',borderRadius:4},
            {label:'Pengeluaran',data:$ckJson,backgroundColor:'rgba(220,53,69,0.7)',borderRadius:4}
        ]
    },
    options: {responsive:true,plugins:{legend:{position:'top'}},scales:{y:{beginAtZero:true},x:{grid:{display:false}}}}
});

function loadRincian(apbdesId) {
    var opts = document.querySelectorAll('#selectRincian option[data-apbdes]');
    opts.forEach(function(o) {
        o.style.display = (!apbdesId || o.dataset.apbdes == apbdesId) ? '' : 'none';
    });
}
// Init
loadRincian(document.getElementById('selectApbdes') ? document.getElementById('selectApbdes').value : '');
</script>";
require_once __DIR__ . '/../../includes/footer.php';
?>
