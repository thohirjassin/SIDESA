<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
Auth::check();

$pageTitle  = 'Unit Usaha BUMDes';
$activePage = 'unit_usaha';
$action     = $_GET['action'] ?? 'list';

$bumdes = db()->fetchOne("SELECT * FROM bumdes_info WHERE status='aktif' LIMIT 1");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'tambah' || $action === 'edit') {
        $foto = uploadFile('foto', 'unit_usaha');
        $data = [
            'bumdes_id'  => $bumdes['id'] ?? 1,
            'nama'       => sanitize($_POST['nama']),
            'jenis'      => sanitize($_POST['jenis']),
            'deskripsi'  => sanitize($_POST['deskripsi']),
            'modal'      => (float)str_replace(['.', ','], ['', '.'], $_POST['modal']),
            'tgl_berdiri'=> $_POST['tgl_berdiri'],
            'pengelola'  => sanitize($_POST['pengelola']),
            'lokasi'     => sanitize($_POST['lokasi']),
            'status'     => sanitize($_POST['status']),
        ];
        if ($foto && !isset($foto['error'])) $data['foto'] = $foto;
        if ($action === 'tambah') {
            db()->insert('unit_usaha', $data);
            flash('Unit usaha berhasil ditambahkan!');
        } else {
            db()->update('unit_usaha', $data, 'id = ?', [(int)$_POST['id']]);
            flash('Unit usaha berhasil diperbarui!');
        }
        redirect(APP_URL . '/modules/bumdes/unit_usaha.php');
    } elseif ($action === 'hapus') {
        db()->delete('unit_usaha', 'id = ?', [(int)$_POST['id']]);
        flash('Unit usaha dihapus!', 'warning');
        redirect(APP_URL . '/modules/bumdes/unit_usaha.php');
    }
}

$unitList = db()->fetchAll("
    SELECT u.*,
        (SELECT COUNT(*) FROM karyawan_bumdes k WHERE k.unit_id=u.id AND k.status='aktif') as jml_karyawan,
        (SELECT COUNT(*) FROM produk_bumdes p WHERE p.unit_id=u.id) as jml_produk,
        (SELECT COALESCE(SUM(total),0) FROM transaksi_bumdes t WHERE t.unit_id=u.id AND t.jenis='penjualan') as total_omset
    FROM unit_usaha u WHERE u.bumdes_id = ?
    ORDER BY u.nama ASC", [$bumdes['id'] ?? 0]);

$editData = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $editData = db()->fetchOne("SELECT * FROM unit_usaha WHERE id = ?", [(int)$_GET['id']]);
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="mb-0"><i class="bi bi-briefcase me-2 text-success"></i>Unit Usaha BUMDes</h5>
    <?php if (Auth::isAdmin() || Auth::user()['role'] === 'petugas_bumdes'): ?>
    <a href="?action=tambah" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-circle me-1"></i>Tambah Unit Usaha
    </a>
    <?php endif; ?>
</div>

<?php if ($action === 'list'): ?>
<div class="row g-4">
    <?php foreach ($unitList as $u): ?>
    <div class="col-md-6 col-lg-4">
        <div class="card h-100">
            <?php if ($u['foto']): ?>
            <img src="<?= UPLOAD_URL . $u['foto'] ?>" class="card-img-top" style="height:160px;object-fit:cover">
            <?php else: ?>
            <div style="height:160px;background:#e8f5ee;display:flex;align-items:center;justify-content:center">
                <i class="bi bi-briefcase" style="font-size:48px;color:#1a6b4a;opacity:.3"></i>
            </div>
            <?php endif; ?>
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <h6 class="mb-0"><?= sanitize($u['nama']) ?></h6>
                    <?= statusBadge($u['status']) ?>
                </div>
                <span class="badge bg-secondary mb-2"><?= ucfirst($u['jenis']) ?></span>
                <p class="small text-muted mb-3"><?= sanitize(substr($u['deskripsi'] ?? '', 0, 100)) ?>...</p>
                <div class="row text-center g-2 mb-3">
                    <div class="col-4">
                        <div class="small text-muted">Karyawan</div>
                        <div class="fw-600 text-primary"><?= $u['jml_karyawan'] ?></div>
                    </div>
                    <div class="col-4">
                        <div class="small text-muted">Produk</div>
                        <div class="fw-600 text-success"><?= $u['jml_produk'] ?></div>
                    </div>
                    <div class="col-4">
                        <div class="small text-muted">Omset</div>
                        <div class="fw-600 text-warning" style="font-size:11px"><?= 'Rp' . number_format($u['total_omset']/1000000, 1) . 'Jt' ?></div>
                    </div>
                </div>
                <div class="small text-muted mb-3">
                    <i class="bi bi-person me-1"></i><?= sanitize($u['pengelola'] ?? '-') ?><br>
                    <i class="bi bi-geo-alt me-1"></i><?= sanitize($u['lokasi'] ?? '-') ?><br>
                    <i class="bi bi-calendar me-1"></i>Berdiri: <?= formatTanggal($u['tgl_berdiri'] ?? null) ?>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?= APP_URL ?>/modules/bumdes/keuangan.php?unit_id=<?= $u['id'] ?>" class="btn btn-xs btn-outline-success flex-grow-1">
                        <i class="bi bi-graph-up me-1"></i>Keuangan
                    </a>
                    <?php if (Auth::isAdmin() || Auth::user()['role'] === 'petugas_bumdes'): ?>
                    <a href="?action=edit&id=<?= $u['id'] ?>" class="btn btn-xs btn-outline-warning">
                        <i class="bi bi-pencil"></i>
                    </a>
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="action" value="hapus">
                        <input type="hidden" name="id" value="<?= $u['id'] ?>">
                        <button class="btn btn-xs btn-outline-danger" data-confirm="Hapus unit usaha ini?"><i class="bi bi-trash"></i></button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    <?php if (empty($unitList)): ?>
    <div class="col-12 text-center py-5 text-muted">
        <i class="bi bi-briefcase fs-1 d-block mb-3 opacity-25"></i>
        <p>Belum ada unit usaha. Tambahkan unit usaha baru.</p>
    </div>
    <?php endif; ?>
</div>

<?php else: ?>
<!-- Form Tambah/Edit -->
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header py-3 px-4">
                <i class="bi bi-briefcase me-2 text-success"></i>
                <?= $action === 'tambah' ? 'Tambah Unit Usaha Baru' : 'Edit Unit Usaha' ?>
            </div>
            <div class="card-body p-4">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="<?= $action ?>">
                    <?php if ($editData): ?><input type="hidden" name="id" value="<?= $editData['id'] ?>"><?php endif; ?>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Nama Unit Usaha <span class="text-danger">*</span></label>
                            <input type="text" name="nama" class="form-control" required value="<?= sanitize($editData['nama'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Jenis Usaha</label>
                            <select name="jenis" class="form-select">
                                <?php foreach (['pertanian','perdagangan','pariwisata','simpan_pinjam','jasa','produksi','lainnya'] as $j): ?>
                                <option value="<?= $j ?>" <?= ($editData['jenis'] ?? '') === $j ? 'selected' : '' ?>><?= ucfirst($j) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Deskripsi</label>
                            <textarea name="deskripsi" class="form-control" rows="3"><?= sanitize($editData['deskripsi'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Modal Awal (Rp)</label>
                            <input type="number" name="modal" class="form-control" min="0" value="<?= $editData['modal'] ?? '' ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tanggal Berdiri</label>
                            <input type="date" name="tgl_berdiri" class="form-control" value="<?= $editData['tgl_berdiri'] ?? '' ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="aktif" <?= ($editData['status'] ?? '') === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                <option value="nonaktif" <?= ($editData['status'] ?? '') === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Pengelola</label>
                            <input type="text" name="pengelola" class="form-control" value="<?= sanitize($editData['pengelola'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Lokasi</label>
                            <input type="text" name="lokasi" class="form-control" value="<?= sanitize($editData['lokasi'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Foto Unit Usaha</label>
                            <input type="file" name="foto" class="form-control" accept="image/*" onchange="previewImage(this,'prevFoto')">
                            <?php if (!empty($editData['foto'])): ?>
                            <img src="<?= UPLOAD_URL . $editData['foto'] ?>" id="prevFoto" width="100" class="mt-2 rounded" style="display:block">
                            <?php else: ?>
                            <img id="prevFoto" class="mt-2 rounded" style="display:none;width:100px">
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
