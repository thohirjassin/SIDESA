<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
Auth::check();

$pageTitle  = 'Surat Digital';
$activePage = 'surat';
$action     = $_GET['action'] ?? 'list';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'tambah') {
        $data = [
            'no_permohonan'  => generateNoPermohonan(),
            'jenis_surat_id' => (int)$_POST['jenis_surat_id'],
            'pemohon_nik'    => sanitize($_POST['pemohon_nik']),
            'pemohon_nama'   => sanitize($_POST['pemohon_nama']),
            'keperluan'      => sanitize($_POST['keperluan']),
            'status'         => 'pending',
        ];
        db()->insert('permohonan_surat', $data);
        // Notifikasi
        db()->insert('notifikasi', [
            'user_id' => Auth::user()['id'],
            'judul' => 'Permohonan Surat Dibuat',
            'pesan' => 'Permohonan surat ' . $data['no_permohonan'] . ' berhasil diajukan.',
            'jenis' => 'sukses',
        ]);
        flash('Permohonan surat berhasil diajukan! No: ' . $data['no_permohonan']);
        redirect(APP_URL . '/modules/administrasi/surat.php');
    } elseif ($action === 'proses') {
        $id = (int)$_POST['id'];
        $status = sanitize($_POST['status']);
        $catatan = sanitize($_POST['catatan'] ?? '');
        $update = ['status' => $status, 'catatan' => $catatan, 'petugas_id' => Auth::user()['id']];
        if ($status === 'selesai') $update['tgl_selesai'] = date('Y-m-d H:i:s');
        db()->update('permohonan_surat', $update, 'id = ?', [$id]);
        flash('Status surat berhasil diperbarui!');
        redirect(APP_URL . '/modules/administrasi/surat.php');
    }
}

$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 20;
$offset = ($page - 1) * $limit;
$search = sanitize($_GET['q'] ?? '');
$filterStatus = sanitize($_GET['status'] ?? '');

$where  = '1=1';
$params = [];
if ($search) {
    $where .= " AND (ps.pemohon_nama LIKE ? OR ps.no_permohonan LIKE ? OR ps.pemohon_nik LIKE ?)";
    $params = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
}
if ($filterStatus) {
    $where .= " AND ps.status = ?";
    $params[] = $filterStatus;
}
// Warga hanya lihat miliknya
if (Auth::user()['role'] === 'warga') {
    $where .= " AND ps.pemohon_nik IN (SELECT nik FROM penduduk WHERE nik = ?)";
    $params[] = ''; // dalam aplikasi nyata, ambil NIK dari profil user
}

$total = db()->fetchOne("SELECT COUNT(*) as c FROM permohonan_surat ps WHERE $where", $params)['c'];
$pages = ceil($total / $limit);

$suratList = db()->fetchAll("
    SELECT ps.*, js.nama as jenis_nama
    FROM permohonan_surat ps
    LEFT JOIN jenis_surat js ON ps.jenis_surat_id = js.id
    WHERE $where
    ORDER BY ps.tgl_permohonan DESC
    LIMIT $limit OFFSET $offset
", $params);

$jenisSurat = db()->fetchAll("SELECT * FROM jenis_surat WHERE status = 'aktif' ORDER BY nama");

$editData = null;
if ($action === 'proses' && isset($_GET['id'])) {
    $editData = db()->fetchOne("SELECT ps.*, js.nama as jenis_nama FROM permohonan_surat ps LEFT JOIN jenis_surat js ON ps.jenis_surat_id = js.id WHERE ps.id = ?", [(int)$_GET['id']]);
}

// Stats
$statPending  = db()->fetchOne("SELECT COUNT(*) as c FROM permohonan_surat WHERE status = 'pending'")['c'];
$statProses   = db()->fetchOne("SELECT COUNT(*) as c FROM permohonan_surat WHERE status = 'diproses'")['c'];
$statSelesai  = db()->fetchOne("SELECT COUNT(*) as c FROM permohonan_surat WHERE status = 'selesai' AND MONTH(tgl_selesai) = MONTH(NOW())")['c'];

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="mb-0"><i class="bi bi-envelope me-2 text-success"></i>Surat Menyurat Digital</h5>
    <a href="?action=tambah" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-circle me-1"></i>Permohonan Baru
    </a>
</div>

<!-- Stats -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="stat-card text-center">
            <div class="stat-value text-warning"><?= $statPending ?></div>
            <div class="stat-label">Menunggu Proses</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card text-center">
            <div class="stat-value text-info"><?= $statProses ?></div>
            <div class="stat-label">Sedang Diproses</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card text-center">
            <div class="stat-value text-success"><?= $statSelesai ?></div>
            <div class="stat-label">Selesai Bulan Ini</div>
        </div>
    </div>
</div>

<?php if ($action === 'list'): ?>

<!-- Filter -->
<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari nama, no permohonan, NIK..." value="<?= $search ?>">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <option value="pending" <?= $filterStatus === 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="diproses" <?= $filterStatus === 'diproses' ? 'selected' : '' ?>>Diproses</option>
                    <option value="selesai" <?= $filterStatus === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                    <option value="ditolak" <?= $filterStatus === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
            </div>
            <div class="col-md-2">
                <a href="?" class="btn btn-outline-secondary btn-sm w-100">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>No. Permohonan</th>
                        <th>Pemohon</th>
                        <th>Jenis Surat</th>
                        <th>Keperluan</th>
                        <th>Tgl Permohonan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($suratList as $s): ?>
                <tr>
                    <td><code class="small"><?= sanitize($s['no_permohonan']) ?></code></td>
                    <td>
                        <div><?= sanitize($s['pemohon_nama']) ?></div>
                        <small class="text-muted"><?= sanitize($s['pemohon_nik']) ?></small>
                    </td>
                    <td><?= sanitize($s['jenis_nama'] ?? '-') ?></td>
                    <td><small><?= sanitize(substr($s['keperluan'], 0, 50)) ?>...</small></td>
                    <td><small><?= formatTanggal($s['tgl_permohonan']) ?></small></td>
                    <td><?= statusBadge($s['status']) ?></td>
                    <td>
                        <?php if (Auth::isAdmin() || Auth::user()['role'] === 'petugas'): ?>
                        <a href="?action=proses&id=<?= $s['id'] ?>" class="btn btn-xs btn-outline-primary">
                            <i class="bi bi-gear"></i> Proses
                        </a>
                        <?php endif; ?>
                        <?php if ($s['status'] === 'selesai'): ?>
                        <a href="<?= APP_URL ?>/api/cetak_surat.php?id=<?= $s['id'] ?>" target="_blank" class="btn btn-xs btn-outline-success">
                            <i class="bi bi-printer"></i> Cetak
                        </a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($suratList)): ?><tr><td colspan="7" class="text-center text-muted py-4">Belum ada permohonan</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php elseif ($action === 'tambah'): ?>
<!-- Form Permohonan -->
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header py-3 px-4">
                <i class="bi bi-envelope-plus me-2 text-success"></i>Permohonan Surat Baru
            </div>
            <div class="card-body p-4">
                <form method="POST">
                    <input type="hidden" name="action" value="tambah">
                    <div class="mb-3">
                        <label class="form-label">Jenis Surat <span class="text-danger">*</span></label>
                        <select name="jenis_surat_id" class="form-select" required>
                            <option value="">-- Pilih Jenis Surat --</option>
                            <?php foreach ($jenisSurat as $js): ?>
                            <option value="<?= $js['id'] ?>"><?= sanitize($js['nama']) ?> (<?= sanitize($js['kode']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">NIK Pemohon <span class="text-danger">*</span></label>
                            <input type="text" name="pemohon_nik" class="form-control" maxlength="16" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nama Pemohon <span class="text-danger">*</span></label>
                            <input type="text" name="pemohon_nama" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Keperluan / Keterangan</label>
                            <textarea name="keperluan" class="form-control" rows="3" placeholder="Jelaskan keperluan pengajuan surat..."></textarea>
                        </div>
                    </div>
                    <div class="alert alert-info mt-3 small">
                        <i class="bi bi-info-circle me-1"></i>
                        Setelah permohonan diajukan, Anda dapat memantau status melalui menu <strong>Tracking Layanan</strong>.
                        Notifikasi akan dikirim melalui sistem ketika surat sudah siap.
                    </div>
                    <div class="d-flex gap-2 mt-3">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-send me-1"></i>Ajukan Permohonan
                        </button>
                        <a href="?" class="btn btn-outline-secondary px-4">Batal</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Jenis Surat Info -->
        <div class="card mt-4">
            <div class="card-header py-3 px-4">
                <i class="bi bi-list-ul me-2 text-success"></i>Daftar Jenis Surat & Persyaratan
            </div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead><tr><th>Kode</th><th>Nama Surat</th><th>Persyaratan</th><th>Masa Berlaku</th></tr></thead>
                    <tbody>
                    <?php foreach ($jenisSurat as $js): ?>
                    <tr>
                        <td><span class="badge bg-secondary"><?= sanitize($js['kode']) ?></span></td>
                        <td><?= sanitize($js['nama']) ?></td>
                        <td><small><?= sanitize($js['persyaratan']) ?></small></td>
                        <td><small><?= $js['masa_berlaku'] > 0 ? $js['masa_berlaku'] . ' hari' : 'Seumur hidup' ?></small></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php elseif ($action === 'proses' && $editData): ?>
<!-- Form Proses Surat -->
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header py-3 px-4">
                <i class="bi bi-gear me-2 text-success"></i>Proses Permohonan Surat
            </div>
            <div class="card-body p-4">
                <div class="row mb-4">
                    <div class="col-md-6">
                        <table class="table table-sm table-borderless">
                            <tr><td class="text-muted small">No. Permohonan</td><td><code><?= sanitize($editData['no_permohonan']) ?></code></td></tr>
                            <tr><td class="text-muted small">Pemohon</td><td><?= sanitize($editData['pemohon_nama']) ?></td></tr>
                            <tr><td class="text-muted small">NIK</td><td><?= sanitize($editData['pemohon_nik']) ?></td></tr>
                            <tr><td class="text-muted small">Jenis Surat</td><td><?= sanitize($editData['jenis_nama']) ?></td></tr>
                            <tr><td class="text-muted small">Keperluan</td><td><?= sanitize($editData['keperluan']) ?></td></tr>
                            <tr><td class="text-muted small">Tgl Permohonan</td><td><?= formatTanggal($editData['tgl_permohonan']) ?></td></tr>
                        </table>
                    </div>
                    <div class="col-md-6 text-end">
                        <div class="mb-2">Status Saat Ini:</div>
                        <?= statusBadge($editData['status']) ?>
                    </div>
                </div>
                <hr>
                <form method="POST">
                    <input type="hidden" name="action" value="proses">
                    <input type="hidden" name="id" value="<?= $editData['id'] ?>">
                    <div class="mb-3">
                        <label class="form-label">Update Status</label>
                        <select name="status" class="form-select">
                            <option value="pending" <?= $editData['status']==='pending'?'selected':'' ?>>Pending</option>
                            <option value="diproses" <?= $editData['status']==='diproses'?'selected':'' ?>>Diproses</option>
                            <option value="selesai" <?= $editData['status']==='selesai'?'selected':'' ?>>Selesai</option>
                            <option value="ditolak" <?= $editData['status']==='ditolak'?'selected':'' ?>>Ditolak</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Catatan Petugas</label>
                        <textarea name="catatan" class="form-control" rows="3"><?= sanitize($editData['catatan'] ?? '') ?></textarea>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-save me-1"></i>Simpan
                        </button>
                        <a href="?" class="btn btn-outline-secondary px-4">Kembali</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
