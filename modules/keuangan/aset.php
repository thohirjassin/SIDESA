<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
Auth::check();

$pageTitle  = 'Aset Desa';
$activePage = 'aset';
$action     = $_GET['action'] ?? 'list';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'tambah' || $action === 'edit') {
        $foto = uploadFile('foto', 'aset');
        $data = [
            'kode_aset'      => sanitize($_POST['kode_aset']),
            'nama_aset'      => sanitize($_POST['nama_aset']),
            'kategori'       => sanitize($_POST['kategori']),
            'lokasi'         => sanitize($_POST['lokasi']),
            'tgl_perolehan'  => $_POST['tgl_perolehan'] ?: null,
            'nilai_perolehan'=> (float)str_replace(['.', ','], ['', '.'], $_POST['nilai_perolehan']),
            'kondisi'        => sanitize($_POST['kondisi']),
            'keterangan'     => sanitize($_POST['keterangan']),
        ];
        if (!empty($_POST['koordinat_lat'])) $data['koordinat_lat'] = (float)$_POST['koordinat_lat'];
        if (!empty($_POST['koordinat_lng'])) $data['koordinat_lng'] = (float)$_POST['koordinat_lng'];
        if ($foto && !isset($foto['error'])) $data['foto'] = $foto;

        if ($action === 'tambah') {
            db()->insert('aset_desa', $data);
            flash('Aset desa berhasil ditambahkan!');
        } else {
            db()->update('aset_desa', $data, 'id = ?', [(int)$_POST['id']]);
            flash('Aset desa berhasil diperbarui!');
        }
        redirect(APP_URL . '/modules/keuangan/aset.php');
    } elseif ($action === 'hapus') {
        db()->delete('aset_desa', 'id = ?', [(int)$_POST['id']]);
        flash('Aset dihapus!', 'warning');
        redirect(APP_URL . '/modules/keuangan/aset.php');
    }
}

$search = sanitize($_GET['q'] ?? '');
$filterKat = sanitize($_GET['kat'] ?? '');
$filterKondisi = sanitize($_GET['kondisi'] ?? '');

$where  = '1=1';
$params = [];
if ($search)       { $where .= " AND (nama_aset LIKE ? OR kode_aset LIKE ? OR lokasi LIKE ?)"; $params = array_merge($params, ["%$search%", "%$search%", "%$search%"]); }
if ($filterKat)    { $where .= " AND kategori = ?"; $params[] = $filterKat; }
if ($filterKondisi){ $where .= " AND kondisi = ?"; $params[] = $filterKondisi; }

$asetList = db()->fetchAll("SELECT * FROM aset_desa WHERE $where ORDER BY kategori, nama_aset", $params);

// Summary by kategori
$byKategori = db()->fetchAll("SELECT kategori, COUNT(*) jml, SUM(nilai_perolehan) total_nilai FROM aset_desa GROUP BY kategori ORDER BY total_nilai DESC");
$totalNilai = array_sum(array_column($byKategori, 'total_nilai'));

$editData = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $editData = db()->fetchOne("SELECT * FROM aset_desa WHERE id = ?", [(int)$_GET['id']]);
}

$kategoriList = ['tanah','bangunan','peralatan','kendaraan','infrastruktur','lainnya'];
$kondisiColors = ['baik' => 'success', 'rusak_ringan' => 'warning', 'rusak_sedang' => 'orange', 'rusak_berat' => 'danger'];
$katIcons = ['tanah'=>'bi-map','bangunan'=>'bi-building','peralatan'=>'bi-tools','kendaraan'=>'bi-truck','infrastruktur'=>'bi-sign-intersection','lainnya'=>'bi-box'];

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="mb-0"><i class="bi bi-building me-2 text-success"></i>Inventaris & Aset Desa</h5>
    <div class="d-flex gap-2">
        <?php if (Auth::isAdmin()): ?>
        <a href="?action=tambah" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-circle me-1"></i>Tambah Aset
        </a>
        <?php endif; ?>
        <button onclick="exportTableCSV('tblAset','inventaris-aset-desa')" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-download me-1"></i>Export
        </button>
    </div>
</div>

<?php if ($action === 'list'): ?>
<!-- Summary by Kategori -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon" style="background:#e8f5ee;color:#1a6b4a"><i class="bi bi-building-fill"></i></div>
            <div class="stat-value"><?= count($asetList) ?></div>
            <div class="stat-label">Total Item Aset</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon" style="background:#fff8e6;color:#f0a500"><i class="bi bi-currency-dollar"></i></div>
            <div class="stat-value"><?= 'Rp ' . number_format($totalNilai/1000000, 1) . ' Jt' ?></div>
            <div class="stat-label">Total Nilai Aset</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon" style="background:#dcfce7;color:#166534"><i class="bi bi-check-circle"></i></div>
            <div class="stat-value"><?= db()->fetchOne("SELECT COUNT(*) c FROM aset_desa WHERE kondisi='baik'")['c'] ?></div>
            <div class="stat-label">Aset Kondisi Baik</div>
        </div>
    </div>
</div>

<!-- Kategori Breakdown -->
<div class="row g-3 mb-4">
    <?php foreach ($byKategori as $bk): ?>
    <div class="col-6 col-md-2">
        <div class="stat-card text-center py-3" onclick="window.location.href='?kat=<?= $bk['kategori'] ?>'" style="cursor:pointer">
            <i class="bi <?= $katIcons[$bk['kategori']] ?? 'bi-box' ?>" style="font-size:24px;color:#1a6b4a"></i>
            <div class="stat-value mt-1" style="font-size:20px"><?= $bk['jml'] ?></div>
            <div class="stat-label" style="font-size:11px"><?= ucfirst($bk['kategori']) ?></div>
            <div class="small text-muted mt-1" style="font-size:10px"><?= 'Rp ' . number_format($bk['total_nilai']/1000000, 1) . 'Jt' ?></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Filter -->
<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari nama aset, kode, lokasi..." value="<?= $search ?>">
            </div>
            <div class="col-md-2">
                <select name="kat" class="form-select form-select-sm">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($kategoriList as $k): ?>
                    <option value="<?= $k ?>" <?= $filterKat === $k ? 'selected' : '' ?>><?= ucfirst($k) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="kondisi" class="form-select form-select-sm">
                    <option value="">Semua Kondisi</option>
                    <?php foreach (['baik','rusak_ringan','rusak_sedang','rusak_berat'] as $k): ?>
                    <option value="<?= $k ?>" <?= $filterKondisi === $k ? 'selected' : '' ?>><?= ucfirst(str_replace('_',' ',$k)) ?></option>
                    <?php endforeach; ?>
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

<!-- Table -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 small" id="tblAset">
                <thead>
                    <tr><th>Kode Aset</th><th>Nama Aset</th><th>Kategori</th><th>Lokasi</th><th>Tgl Perolehan</th><th class="text-end">Nilai Perolehan</th><th>Kondisi</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                <?php foreach ($asetList as $a): ?>
                <tr>
                    <td><code><?= sanitize($a['kode_aset'] ?? '-') ?></code></td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <?php if ($a['foto']): ?>
                            <img src="<?= UPLOAD_URL . $a['foto'] ?>" width="36" height="36" class="rounded" style="object-fit:cover;flex-shrink:0">
                            <?php else: ?>
                            <div style="width:36px;height:36px;border-radius:8px;background:#e8f5ee;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                                <i class="bi <?= $katIcons[$a['kategori']] ?? 'bi-box' ?> text-success"></i>
                            </div>
                            <?php endif; ?>
                            <div>
                                <div class="fw-500"><?= sanitize($a['nama_aset']) ?></div>
                                <?php if ($a['keterangan']): ?>
                                <small class="text-muted"><?= sanitize(substr($a['keterangan'],0,40)) ?>...</small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td><span class="badge bg-secondary"><?= ucfirst($a['kategori']) ?></span></td>
                    <td><small><?= sanitize($a['lokasi'] ?? '-') ?></small></td>
                    <td><small><?= formatTanggal($a['tgl_perolehan']) ?></small></td>
                    <td class="text-end fw-500"><?= formatRupiah($a['nilai_perolehan']) ?></td>
                    <td>
                        <span class="badge bg-<?= $kondisiColors[$a['kondisi']] ?? 'secondary' ?>">
                            <?= ucfirst(str_replace('_',' ',$a['kondisi'])) ?>
                        </span>
                    </td>
                    <td>
                        <?php if (Auth::isAdmin()): ?>
                        <a href="?action=edit&id=<?= $a['id'] ?>" class="btn btn-xs btn-outline-warning"><i class="bi bi-pencil"></i></a>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="action" value="hapus">
                            <input type="hidden" name="id" value="<?= $a['id'] ?>">
                            <button class="btn btn-xs btn-outline-danger" data-confirm="Hapus aset ini?"><i class="bi bi-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($asetList)): ?><tr><td colspan="8" class="text-center text-muted py-4">Belum ada data aset</td></tr><?php endif; ?>
                </tbody>
                <tfoot>
                    <tr style="background:#f4f7f5;font-weight:600">
                        <td colspan="5" class="text-end">Total Nilai Aset:</td>
                        <td class="text-end text-success"><?= formatRupiah(array_sum(array_column($asetList, 'nilai_perolehan'))) ?></td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<?php else: ?>
<!-- Form Tambah/Edit -->
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header py-3 px-4">
                <i class="bi bi-building me-2 text-success"></i>
                <?= $action === 'tambah' ? 'Tambah Data Aset Desa' : 'Edit Data Aset' ?>
            </div>
            <div class="card-body p-4">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="<?= $action ?>">
                    <?php if ($editData): ?><input type="hidden" name="id" value="<?= $editData['id'] ?>"><?php endif; ?>
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Kode Aset</label>
                            <input type="text" name="kode_aset" class="form-control" placeholder="A.001" value="<?= sanitize($editData['kode_aset'] ?? '') ?>">
                        </div>
                        <div class="col-md-9">
                            <label class="form-label">Nama Aset <span class="text-danger">*</span></label>
                            <input type="text" name="nama_aset" class="form-control" required value="<?= sanitize($editData['nama_aset'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Kategori</label>
                            <select name="kategori" class="form-select">
                                <?php foreach ($kategoriList as $k): ?>
                                <option value="<?= $k ?>" <?= ($editData['kategori'] ?? '') === $k ? 'selected' : '' ?>><?= ucfirst($k) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Kondisi</label>
                            <select name="kondisi" class="form-select">
                                <?php foreach (['baik','rusak_ringan','rusak_sedang','rusak_berat'] as $k): ?>
                                <option value="<?= $k ?>" <?= ($editData['kondisi'] ?? 'baik') === $k ? 'selected' : '' ?>><?= ucfirst(str_replace('_',' ',$k)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tanggal Perolehan</label>
                            <input type="date" name="tgl_perolehan" class="form-control" value="<?= $editData['tgl_perolehan'] ?? '' ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Lokasi Aset</label>
                            <input type="text" name="lokasi" class="form-control" value="<?= sanitize($editData['lokasi'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nilai Perolehan (Rp)</label>
                            <input type="number" name="nilai_perolehan" class="form-control" min="0" value="<?= $editData['nilai_perolehan'] ?? '' ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Foto Aset</label>
                            <input type="file" name="foto" class="form-control" accept="image/*" onchange="previewImage(this,'prevFoto')">
                            <?php if (!empty($editData['foto'])): ?>
                            <img src="<?= UPLOAD_URL . $editData['foto'] ?>" id="prevFoto" width="100" class="mt-2 rounded" style="display:block">
                            <?php else: ?>
                            <img id="prevFoto" class="mt-2 rounded" style="display:none;width:100px">
                            <?php endif; ?>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Keterangan</label>
                            <textarea name="keterangan" class="form-control" rows="3"><?= sanitize($editData['keterangan'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Koordinat Latitude</label>
                            <input type="number" name="koordinat_lat" step="any" class="form-control" value="<?= $editData['koordinat_lat'] ?? '' ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Koordinat Longitude</label>
                            <input type="number" name="koordinat_lng" step="any" class="form-control" value="<?= $editData['koordinat_lng'] ?? '' ?>">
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
