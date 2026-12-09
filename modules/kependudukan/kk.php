<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
Auth::check();

$pageTitle  = 'Kartu Keluarga';
$activePage = 'kk';
$action     = $_GET['action'] ?? 'list';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'tambah' || $action === 'edit') {
        $data = [
            'no_kk'         => sanitize($_POST['no_kk']),
            'kepala_keluarga'=> sanitize($_POST['kepala_keluarga']),
            'alamat'        => sanitize($_POST['alamat']),
            'rt'            => sanitize($_POST['rt']),
            'rw'            => sanitize($_POST['rw']),
            'dusun'         => sanitize($_POST['dusun']),
            'desa'          => sanitize($_POST['desa']),
            'kecamatan'     => sanitize($_POST['kecamatan']),
            'kabupaten'     => sanitize($_POST['kabupaten']),
            'provinsi'      => sanitize($_POST['provinsi']),
            'kode_pos'      => sanitize($_POST['kode_pos']),
            'status_ekonomi'=> sanitize($_POST['status_ekonomi']),
            'tgl_dibuat'    => $_POST['tgl_dibuat'] ?: null,
            'status'        => sanitize($_POST['status']),
        ];
        if (!empty($_POST['koordinat_lat'])) $data['koordinat_lat'] = (float)$_POST['koordinat_lat'];
        if (!empty($_POST['koordinat_lng'])) $data['koordinat_lng'] = (float)$_POST['koordinat_lng'];

        if ($action === 'tambah') {
            $exist = db()->fetchOne("SELECT id FROM kartu_keluarga WHERE no_kk = ?", [$data['no_kk']]);
            if ($exist) { flash('No. KK sudah terdaftar!', 'danger'); }
            else { db()->insert('kartu_keluarga', $data); flash('Kartu Keluarga berhasil ditambahkan!'); }
        } else {
            db()->update('kartu_keluarga', $data, 'id = ?', [(int)$_POST['id']]);
            flash('Kartu Keluarga berhasil diperbarui!');
        }
        redirect(APP_URL . '/modules/kependudukan/kk.php');
    } elseif ($action === 'hapus') {
        db()->delete('kartu_keluarga', 'id = ?', [(int)$_POST['id']]);
        flash('Kartu Keluarga dihapus!', 'warning');
        redirect(APP_URL . '/modules/kependudukan/kk.php');
    }
}

$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 20;
$offset = ($page - 1) * $limit;
$search = sanitize($_GET['q'] ?? '');
$filterDusun = sanitize($_GET['dusun'] ?? '');
$filterEkonomi = sanitize($_GET['ekonomi'] ?? '');

$where  = '1=1';
$params = [];
if ($search)       { $where .= " AND (no_kk LIKE ? OR kepala_keluarga LIKE ? OR alamat LIKE ?)"; $params = array_merge($params, ["%$search%", "%$search%", "%$search%"]); }
if ($filterDusun)  { $where .= " AND dusun = ?"; $params[] = $filterDusun; }
if ($filterEkonomi){ $where .= " AND status_ekonomi = ?"; $params[] = $filterEkonomi; }

$total  = db()->fetchOne("SELECT COUNT(*) c FROM kartu_keluarga WHERE $where", $params)['c'];
$pages  = ceil($total / $limit);

$kkList = db()->fetchAll("SELECT kk.*, (SELECT COUNT(*) FROM penduduk p WHERE p.no_kk=kk.no_kk AND p.status_domisili NOT IN ('meninggal','pindah')) as jml_anggota FROM kartu_keluarga kk WHERE $where ORDER BY kk.dusun, kk.no_kk LIMIT $limit OFFSET $offset", $params);

$dusunList = db()->fetchAll("SELECT DISTINCT dusun FROM kartu_keluarga WHERE dusun IS NOT NULL ORDER BY dusun");
$desa = getDesa();

$editData = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $editData = db()->fetchOne("SELECT * FROM kartu_keluarga WHERE id = ?", [(int)$_GET['id']]);
}
$detailData = null;
$anggotaList = [];
if ($action === 'detail' && isset($_GET['id'])) {
    $detailData  = db()->fetchOne("SELECT * FROM kartu_keluarga WHERE id = ?", [(int)$_GET['id']]);
    if ($detailData) {
        $anggotaList = db()->fetchAll("SELECT *, TIMESTAMPDIFF(YEAR, tgl_lahir, CURDATE()) as usia FROM penduduk WHERE no_kk = ? ORDER BY FIELD(status_hubungan,'Kepala Keluarga','Istri','Anak','Menantu','Cucu','Orang Tua','Mertua','Famili Lain','Lainnya')", [$detailData['no_kk']]);
    }
}

$ekonomiColors = ['sangat_miskin'=>'danger','miskin'=>'warning','hampir_miskin'=>'info','menengah'=>'secondary','mampu'=>'success'];

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="mb-0"><i class="bi bi-house-heart me-2 text-success"></i>Data Kartu Keluarga</h5>
    <div>
        <?php if (Auth::isAdmin() || Auth::user()['role'] === 'petugas'): ?>
        <a href="?action=tambah" class="btn btn-primary btn-sm me-2">
            <i class="bi bi-plus-circle me-1"></i>Tambah KK
        </a>
        <?php endif; ?>
        <button onclick="exportTableCSV('tblKK','data-kk')" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-download me-1"></i>Export CSV
        </button>
    </div>
</div>

<?php if ($action === 'list'): ?>
<!-- Stats per status ekonomi -->
<div class="row g-2 mb-4">
    <?php
    $econStats = db()->fetchAll("SELECT status_ekonomi, COUNT(*) c FROM kartu_keluarga WHERE status='aktif' GROUP BY status_ekonomi ORDER BY FIELD(status_ekonomi,'sangat_miskin','miskin','hampir_miskin','menengah','mampu')");
    $totalKK = array_sum(array_column($econStats, 'c'));
    foreach ($econStats as $es):
        $pct = $totalKK > 0 ? ($es['c'] / $totalKK) * 100 : 0;
    ?>
    <div class="col">
        <div class="stat-card text-center py-3">
            <div class="stat-value" style="font-size:22px"><?= $es['c'] ?></div>
            <span class="badge bg-<?= $ekonomiColors[$es['status_ekonomi']] ?? 'secondary' ?> <?= $es['status_ekonomi'] === 'miskin' ? 'text-dark' : '' ?>" style="font-size:11px"><?= ucfirst(str_replace('_',' ',$es['status_ekonomi'])) ?></span>
            <div class="small text-muted mt-1"><?= number_format($pct, 1) ?>%</div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Filter -->
<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari No. KK, kepala keluarga, alamat..." value="<?= $search ?>">
            </div>
            <div class="col-md-2">
                <select name="dusun" class="form-select form-select-sm">
                    <option value="">Semua Dusun</option>
                    <?php foreach ($dusunList as $d): ?>
                    <option value="<?= sanitize($d['dusun']) ?>" <?= $filterDusun === $d['dusun'] ? 'selected' : '' ?>><?= sanitize($d['dusun']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="ekonomi" class="form-select form-select-sm">
                    <option value="">Semua Status Ekonomi</option>
                    <?php foreach (array_keys($ekonomiColors) as $k): ?>
                    <option value="<?= $k ?>" <?= $filterEkonomi === $k ? 'selected' : '' ?>><?= ucfirst(str_replace('_',' ',$k)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
            </div>
        </form>
    </div>
</div>

<!-- Table -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="tblKK">
                <thead>
                    <tr><th>No. KK</th><th>Kepala Keluarga</th><th>Alamat</th><th>RT/RW</th><th>Dusun</th><th>Anggota</th><th>Status Ekonomi</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                <?php foreach ($kkList as $kk): ?>
                <tr>
                    <td><code class="small"><?= sanitize($kk['no_kk']) ?></code></td>
                    <td class="fw-500"><?= sanitize($kk['kepala_keluarga']) ?></td>
                    <td><small><?= sanitize($kk['alamat']) ?></small></td>
                    <td><?= sanitize($kk['rt']) ?>/<?= sanitize($kk['rw']) ?></td>
                    <td><?= sanitize($kk['dusun']) ?></td>
                    <td><span class="badge bg-primary"><?= $kk['jml_anggota'] ?> jiwa</span></td>
                    <td><span class="badge bg-<?= $ekonomiColors[$kk['status_ekonomi']] ?? 'secondary' ?> <?= $kk['status_ekonomi'] === 'miskin' ? 'text-dark' : '' ?>"><?= ucfirst(str_replace('_',' ',$kk['status_ekonomi'])) ?></span></td>
                    <td><?= statusBadge($kk['status']) ?></td>
                    <td>
                        <a href="?action=detail&id=<?= $kk['id'] ?>" class="btn btn-xs btn-outline-info"><i class="bi bi-eye"></i></a>
                        <?php if (Auth::isAdmin() || Auth::user()['role'] === 'petugas'): ?>
                        <a href="?action=edit&id=<?= $kk['id'] ?>" class="btn btn-xs btn-outline-warning"><i class="bi bi-pencil"></i></a>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="action" value="hapus">
                            <input type="hidden" name="id" value="<?= $kk['id'] ?>">
                            <button class="btn btn-xs btn-outline-danger" data-confirm="Hapus data KK ini?"><i class="bi bi-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($kkList)): ?><tr><td colspan="9" class="text-center text-muted py-4">Tidak ada data</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if ($pages > 1): ?>
    <div class="card-footer d-flex justify-content-between py-2">
        <small class="text-muted">Total: <?= number_format($total) ?> KK</small>
        <nav><ul class="pagination pagination-sm mb-0">
            <?php for ($i = max(1,$page-2); $i <= min($pages,$page+2); $i++): ?>
            <li class="page-item <?= $i===$page?'active':'' ?>"><a class="page-link" href="?page=<?= $i ?>&q=<?= urlencode($search) ?>&dusun=<?= urlencode($filterDusun) ?>&ekonomi=<?= $filterEkonomi ?>"><?= $i ?></a></li>
            <?php endfor; ?>
        </ul></nav>
    </div>
    <?php endif; ?>
</div>

<?php elseif ($action === 'detail' && $detailData): ?>
<div class="mb-3 d-flex gap-2">
    <a href="?" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
    <?php if (Auth::isAdmin()): ?>
    <a href="?action=edit&id=<?= $detailData['id'] ?>" class="btn btn-warning btn-sm"><i class="bi bi-pencil me-1"></i>Edit</a>
    <?php endif; ?>
</div>
<div class="row g-4">
    <div class="col-md-5">
        <div class="card">
            <div class="card-header py-3 px-4"><i class="bi bi-house-heart me-2 text-success"></i>Data Kartu Keluarga</div>
            <div class="card-body p-4">
                <div class="text-center mb-4">
                    <div style="width:80px;height:80px;border-radius:50%;background:#e8f5ee;display:flex;align-items:center;justify-content:center;font-size:32px;margin:0 auto 12px">🏠</div>
                    <div class="fw-700"><?= sanitize($detailData['kepala_keluarga']) ?></div>
                    <div class="small text-muted">Kepala Keluarga</div>
                    <span class="badge bg-<?= $ekonomiColors[$detailData['status_ekonomi']] ?? 'secondary' ?> mt-2"><?= ucfirst(str_replace('_',' ',$detailData['status_ekonomi'])) ?></span>
                </div>
                <table class="table table-sm table-borderless">
                    <tr><td class="text-muted small">No. KK</td><td><code><?= sanitize($detailData['no_kk']) ?></code></td></tr>
                    <tr><td class="text-muted small">Alamat</td><td><?= sanitize($detailData['alamat']) ?></td></tr>
                    <tr><td class="text-muted small">RT / RW</td><td><?= sanitize($detailData['rt']) ?> / <?= sanitize($detailData['rw']) ?></td></tr>
                    <tr><td class="text-muted small">Dusun</td><td><?= sanitize($detailData['dusun']) ?></td></tr>
                    <tr><td class="text-muted small">Desa</td><td><?= sanitize($detailData['desa']) ?></td></tr>
                    <tr><td class="text-muted small">Kecamatan</td><td><?= sanitize($detailData['kecamatan']) ?></td></tr>
                    <tr><td class="text-muted small">Kabupaten</td><td><?= sanitize($detailData['kabupaten']) ?></td></tr>
                    <tr><td class="text-muted small">Provinsi</td><td><?= sanitize($detailData['provinsi']) ?></td></tr>
                    <tr><td class="text-muted small">Jumlah Anggota</td><td><strong><?= count($anggotaList) ?> jiwa</strong></td></tr>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="card">
            <div class="card-header py-3 px-4 d-flex justify-content-between">
                <span><i class="bi bi-people me-2 text-success"></i>Anggota Keluarga (<?= count($anggotaList) ?>)</span>
                <?php if (Auth::isAdmin()): ?>
                <a href="<?= APP_URL ?>/modules/kependudukan/penduduk.php?action=tambah" class="btn btn-xs btn-outline-success">
                    <i class="bi bi-person-plus me-1"></i>Tambah Anggota
                </a>
                <?php endif; ?>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead><tr><th>NIK</th><th>Nama</th><th>Hub. Keluarga</th><th>Tgl Lahir</th><th>Usia</th><th>Pekerjaan</th></tr></thead>
                    <tbody>
                    <?php foreach ($anggotaList as $a): ?>
                    <tr>
                        <td><small><code><?= sanitize($a['nik']) ?></code></small></td>
                        <td>
                            <a href="<?= APP_URL ?>/modules/kependudukan/penduduk.php?action=detail&id=<?= $a['id'] ?>" class="text-decoration-none fw-500 small"><?= sanitize($a['nama']) ?></a>
                        </td>
                        <td><span class="badge bg-secondary" style="font-size:10px"><?= sanitize($a['status_hubungan']) ?></span></td>
                        <td><small><?= formatTanggal($a['tgl_lahir']) ?></small></td>
                        <td><small><?= $a['usia'] ?> thn</small></td>
                        <td><small><?= sanitize($a['pekerjaan'] ?? '-') ?></small></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($anggotaList)): ?><tr><td colspan="6" class="text-center text-muted py-3">Belum ada anggota terdaftar</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php elseif ($action === 'tambah' || $action === 'edit'): ?>
<div class="row justify-content-center">
    <div class="col-md-9">
        <div class="card">
            <div class="card-header py-3 px-4">
                <i class="bi bi-house-heart me-2 text-success"></i>
                <?= $action === 'tambah' ? 'Tambah Data Kartu Keluarga' : 'Edit Data Kartu Keluarga' ?>
            </div>
            <div class="card-body p-4">
                <form method="POST">
                    <input type="hidden" name="action" value="<?= $action ?>">
                    <?php if ($editData): ?><input type="hidden" name="id" value="<?= $editData['id'] ?>"><?php endif; ?>
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label">No. KK (16 digit) <span class="text-danger">*</span></label>
                            <input type="text" name="no_kk" class="form-control" maxlength="16" pattern="\d{16}" required value="<?= sanitize($editData['no_kk'] ?? '') ?>" <?= $action === 'edit' ? 'readonly' : '' ?>>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label">Kepala Keluarga <span class="text-danger">*</span></label>
                            <input type="text" name="kepala_keluarga" class="form-control" required value="<?= sanitize($editData['kepala_keluarga'] ?? '') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Alamat Lengkap</label>
                            <textarea name="alamat" class="form-control" rows="2"><?= sanitize($editData['alamat'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-2"><label class="form-label">RT</label><input type="text" name="rt" class="form-control" maxlength="5" value="<?= sanitize($editData['rt'] ?? '') ?>"></div>
                        <div class="col-md-2"><label class="form-label">RW</label><input type="text" name="rw" class="form-control" maxlength="5" value="<?= sanitize($editData['rw'] ?? '') ?>"></div>
                        <div class="col-md-4"><label class="form-label">Dusun</label><input type="text" name="dusun" class="form-control" value="<?= sanitize($editData['dusun'] ?? '') ?>"></div>
                        <div class="col-md-4"><label class="form-label">Kode Pos</label><input type="text" name="kode_pos" class="form-control" maxlength="10" value="<?= sanitize($editData['kode_pos'] ?? '') ?>"></div>
                        <div class="col-md-4"><label class="form-label">Desa</label><input type="text" name="desa" class="form-control" value="<?= sanitize($editData['desa'] ?? $desa['nama_desa'] ?? '') ?>"></div>
                        <div class="col-md-4"><label class="form-label">Kecamatan</label><input type="text" name="kecamatan" class="form-control" value="<?= sanitize($editData['kecamatan'] ?? $desa['kecamatan'] ?? '') ?>"></div>
                        <div class="col-md-4"><label class="form-label">Kabupaten</label><input type="text" name="kabupaten" class="form-control" value="<?= sanitize($editData['kabupaten'] ?? $desa['kabupaten'] ?? '') ?>"></div>
                        <div class="col-md-4"><label class="form-label">Provinsi</label><input type="text" name="provinsi" class="form-control" value="<?= sanitize($editData['provinsi'] ?? $desa['provinsi'] ?? '') ?>"></div>
                        <div class="col-md-4">
                            <label class="form-label">Status Ekonomi</label>
                            <select name="status_ekonomi" class="form-select">
                                <?php foreach (array_keys($ekonomiColors) as $e): ?>
                                <option value="<?= $e ?>" <?= ($editData['status_ekonomi'] ?? 'menengah') === $e ? 'selected' : '' ?>><?= ucfirst(str_replace('_',' ',$e)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status KK</label>
                            <select name="status" class="form-select">
                                <option value="aktif"    <?= ($editData['status'] ?? 'aktif') === 'aktif'    ? 'selected' : '' ?>>Aktif</option>
                                <option value="pindah"   <?= ($editData['status'] ?? '') === 'pindah'   ? 'selected' : '' ?>>Pindah</option>
                                <option value="meninggal"<?= ($editData['status'] ?? '') === 'meninggal' ? 'selected' : '' ?>>Meninggal</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tgl Dibuat</label>
                            <input type="date" name="tgl_dibuat" class="form-control" value="<?= $editData['tgl_dibuat'] ?? date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Koordinat Lat (GPS)</label>
                            <input type="number" name="koordinat_lat" step="any" class="form-control" placeholder="-7.5" value="<?= $editData['koordinat_lat'] ?? '' ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Koordinat Lng (GPS)</label>
                            <input type="number" name="koordinat_lng" step="any" class="form-control" placeholder="110.5" value="<?= $editData['koordinat_lng'] ?? '' ?>">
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
