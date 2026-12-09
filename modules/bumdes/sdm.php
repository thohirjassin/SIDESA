<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
Auth::check();

$pageTitle  = 'SDM BUMDes';
$activePage = 'sdm_bumdes';
$action     = $_GET['action'] ?? 'list';

$bumdes   = db()->fetchOne("SELECT * FROM bumdes_info WHERE status='aktif' LIMIT 1");
$unitList = db()->fetchAll("SELECT * FROM unit_usaha WHERE bumdes_id=? AND status='aktif' ORDER BY nama", [$bumdes['id'] ?? 0]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'tambah' || $action === 'edit') {
        $foto = uploadFile('foto', 'karyawan');
        $data = [
            'unit_id'  => (int)$_POST['unit_id'],
            'nama'     => sanitize($_POST['nama']),
            'nik'      => sanitize($_POST['nik']),
            'jabatan'  => sanitize($_POST['jabatan']),
            'tgl_masuk'=> $_POST['tgl_masuk'],
            'gaji'     => (float)str_replace(['.', ','], ['', '.'], $_POST['gaji']),
            'status'   => sanitize($_POST['status']),
            'telepon'  => sanitize($_POST['telepon']),
        ];
        if ($foto && !isset($foto['error'])) $data['foto'] = $foto;
        if ($action === 'tambah') {
            db()->insert('karyawan_bumdes', $data);
            flash('Data karyawan berhasil ditambahkan!');
        } else {
            db()->update('karyawan_bumdes', $data, 'id = ?', [(int)$_POST['id']]);
            flash('Data karyawan berhasil diperbarui!');
        }
        redirect(APP_URL . '/modules/bumdes/sdm.php');
    } elseif ($action === 'hapus') {
        db()->delete('karyawan_bumdes', 'id = ?', [(int)$_POST['id']]);
        flash('Data karyawan dihapus!', 'warning');
        redirect(APP_URL . '/modules/bumdes/sdm.php');
    }
}

$filterUnit = (int)($_GET['unit'] ?? 0);
$search = sanitize($_GET['q'] ?? '');
$where  = 'k.status = "aktif"';
$params = [];
if ($filterUnit) { $where .= " AND k.unit_id = ?"; $params[] = $filterUnit; }
if ($search)     { $where .= " AND (k.nama LIKE ? OR k.jabatan LIKE ?)"; $params = array_merge($params, ["%$search%", "%$search%"]); }

$karyawanList = db()->fetchAll("SELECT k.*, u.nama as unit_nama FROM karyawan_bumdes k JOIN unit_usaha u ON k.unit_id=u.id WHERE $where ORDER BY u.nama, k.jabatan", $params);

$totalGaji = array_sum(array_column($karyawanList, 'gaji'));
$totalKaryawan = count($karyawanList);

$editData = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $editData = db()->fetchOne("SELECT * FROM karyawan_bumdes WHERE id = ?", [(int)$_GET['id']]);
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="mb-0"><i class="bi bi-person-badge me-2 text-success"></i>SDM & Karyawan BUMDes</h5>
    <?php if (Auth::isAdmin() || Auth::user()['role'] === 'petugas_bumdes'): ?>
    <a href="?action=tambah" class="btn btn-primary btn-sm">
        <i class="bi bi-person-plus me-1"></i>Tambah Karyawan
    </a>
    <?php endif; ?>
</div>

<?php if ($action === 'list'): ?>
<!-- Stats -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#e8f5ee;color:#1a6b4a"><i class="bi bi-people-fill"></i></div>
            <div class="stat-value"><?= $totalKaryawan ?></div>
            <div class="stat-label">Karyawan Aktif</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#fff8e6;color:#f0a500"><i class="bi bi-cash-coin"></i></div>
            <div class="stat-value"><?= 'Rp ' . number_format($totalGaji/1000000, 1) . 'Jt' ?></div>
            <div class="stat-label">Total Gaji/Bulan</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#dbeafe;color:#0891b2"><i class="bi bi-briefcase-fill"></i></div>
            <div class="stat-value"><?= count($unitList) ?></div>
            <div class="stat-label">Unit Usaha</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#dcfce7;color:#166534"><i class="bi bi-person-check"></i></div>
            <div class="stat-value"><?= $totalKaryawan > 0 ? formatRupiah($totalGaji / $totalKaryawan) : 'Rp 0' ?></div>
            <div class="stat-label">Rata-rata Gaji</div>
        </div>
    </div>
</div>

<!-- Filter -->
<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari nama atau jabatan..." value="<?= $search ?>">
            </div>
            <div class="col-md-4">
                <select name="unit" class="form-select form-select-sm">
                    <option value="0">Semua Unit Usaha</option>
                    <?php foreach ($unitList as $u): ?>
                    <option value="<?= $u['id'] ?>" <?= $filterUnit == $u['id'] ? 'selected' : '' ?>><?= sanitize($u['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
            </div>
        </form>
    </div>
</div>

<!-- Karyawan per Unit -->
<?php
$grouped = [];
foreach ($karyawanList as $k) {
    $grouped[$k['unit_nama']][] = $k;
}
?>
<?php foreach ($grouped as $unitNama => $karyawanGroup): ?>
<div class="card mb-4">
    <div class="card-header py-3 px-4 d-flex justify-content-between">
        <span><i class="bi bi-briefcase me-2 text-success"></i><?= sanitize($unitNama) ?></span>
        <span class="badge bg-success"><?= count($karyawanGroup) ?> karyawan | <?= formatRupiah(array_sum(array_column($karyawanGroup, 'gaji'))) ?>/bln</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>Karyawan</th><th>NIK</th><th>Jabatan</th><th>Tgl Masuk</th><th>Masa Kerja</th><th class="text-end">Gaji</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($karyawanGroup as $k):
                    $masaKerja = $k['tgl_masuk'] ? floor((time() - strtotime($k['tgl_masuk'])) / (365.25 * 24 * 3600)) : 0;
                ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <?php if ($k['foto']): ?>
                            <img src="<?= UPLOAD_URL . $k['foto'] ?>" width="36" height="36" class="rounded-circle" style="object-fit:cover">
                            <?php else: ?>
                            <div style="width:36px;height:36px;border-radius:50%;background:#e8f5ee;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:600;color:#1a6b4a"><?= strtoupper(substr($k['nama'],0,2)) ?></div>
                            <?php endif; ?>
                            <div>
                                <div class="fw-500 small"><?= sanitize($k['nama']) ?></div>
                                <small class="text-muted"><?= sanitize($k['telepon'] ?? '-') ?></small>
                            </div>
                        </div>
                    </td>
                    <td><small><?= sanitize($k['nik'] ?? '-') ?></small></td>
                    <td><span class="badge bg-secondary"><?= sanitize($k['jabatan']) ?></span></td>
                    <td><small><?= formatTanggal($k['tgl_masuk']) ?></small></td>
                    <td><small><?= $masaKerja ?> tahun</small></td>
                    <td class="text-end fw-500"><?= formatRupiah($k['gaji']) ?></td>
                    <td>
                        <?php if (Auth::isAdmin() || Auth::user()['role'] === 'petugas_bumdes'): ?>
                        <a href="?action=edit&id=<?= $k['id'] ?>" class="btn btn-xs btn-outline-warning"><i class="bi bi-pencil"></i></a>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="action" value="hapus">
                            <input type="hidden" name="id" value="<?= $k['id'] ?>">
                            <button class="btn btn-xs btn-outline-danger" data-confirm="Hapus data karyawan ini?"><i class="bi bi-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endforeach; ?>

<?php if (empty($karyawanList)): ?>
<div class="text-center py-5 text-muted">
    <i class="bi bi-person-x fs-1 d-block mb-3 opacity-25"></i>
    <p>Belum ada data karyawan BUMDes</p>
</div>
<?php endif; ?>

<?php else: ?>
<!-- Form Tambah/Edit -->
<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card">
            <div class="card-header py-3 px-4">
                <i class="bi bi-person-badge me-2 text-success"></i>
                <?= $action === 'tambah' ? 'Tambah Data Karyawan' : 'Edit Data Karyawan' ?>
            </div>
            <div class="card-body p-4">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="<?= $action ?>">
                    <?php if ($editData): ?><input type="hidden" name="id" value="<?= $editData['id'] ?>"><?php endif; ?>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="nama" class="form-control" required value="<?= sanitize($editData['nama'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">NIK</label>
                            <input type="text" name="nik" class="form-control" maxlength="16" value="<?= sanitize($editData['nik'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Unit Usaha <span class="text-danger">*</span></label>
                            <select name="unit_id" class="form-select" required>
                                <option value="">-- Pilih Unit --</option>
                                <?php foreach ($unitList as $u): ?>
                                <option value="<?= $u['id'] ?>" <?= ($editData['unit_id'] ?? 0) == $u['id'] ? 'selected' : '' ?>><?= sanitize($u['nama']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Jabatan <span class="text-danger">*</span></label>
                            <input type="text" name="jabatan" class="form-control" required value="<?= sanitize($editData['jabatan'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tanggal Masuk</label>
                            <input type="date" name="tgl_masuk" class="form-control" value="<?= $editData['tgl_masuk'] ?? date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Gaji / Insentif (Rp)</label>
                            <input type="number" name="gaji" class="form-control" min="0" value="<?= $editData['gaji'] ?? '' ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">No. Telepon</label>
                            <input type="text" name="telepon" class="form-control" value="<?= sanitize($editData['telepon'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="aktif"    <?= ($editData['status'] ?? 'aktif') === 'aktif'    ? 'selected' : '' ?>>Aktif</option>
                                <option value="nonaktif" <?= ($editData['status'] ?? '')       === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Foto</label>
                            <input type="file" name="foto" class="form-control" accept="image/*" onchange="previewImage(this,'prevFoto')">
                            <?php if (!empty($editData['foto'])): ?>
                            <img src="<?= UPLOAD_URL . $editData['foto'] ?>" id="prevFoto" width="80" class="mt-2 rounded-circle" style="display:block;height:80px;object-fit:cover">
                            <?php else: ?>
                            <img id="prevFoto" class="mt-2 rounded-circle" style="display:none;width:80px;height:80px;object-fit:cover">
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i>Simpan</button>
                        <a href="?" class="btn btn-outline-secondary px-4">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
