<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
Auth::check();

$pageTitle  = 'Data Penduduk';
$activePage = 'penduduk';
$action     = $_GET['action'] ?? 'list';
$message    = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'tambah' || $action === 'edit') {
        $data = [
            'nik'                  => sanitize($_POST['nik']),
            'no_kk'                => sanitize($_POST['no_kk']),
            'nama'                 => sanitize($_POST['nama']),
            'tempat_lahir'         => sanitize($_POST['tempat_lahir']),
            'tgl_lahir'            => $_POST['tgl_lahir'],
            'jenis_kelamin'        => $_POST['jenis_kelamin'],
            'agama'                => $_POST['agama'],
            'pendidikan'           => $_POST['pendidikan'],
            'pekerjaan'            => sanitize($_POST['pekerjaan']),
            'status_perkawinan'    => $_POST['status_perkawinan'],
            'status_hubungan'      => $_POST['status_hubungan'],
            'golongan_darah'       => $_POST['golongan_darah'],
            'penyandang_disabilitas' => $_POST['penyandang_disabilitas'],
            'status_domisili'      => $_POST['status_domisili'] ?? 'tetap',
        ];

        $fotoUpload = uploadFile('foto', 'foto');
        if ($fotoUpload && !isset($fotoUpload['error'])) {
            $data['foto'] = $fotoUpload;
        }

        if ($action === 'tambah') {
            // Validate NIK unique
            $exist = db()->fetchOne("SELECT id FROM penduduk WHERE nik = ?", [$data['nik']]);
            if ($exist) {
                $message = '<div class="alert alert-danger">NIK sudah terdaftar!</div>';
            } else {
                db()->insert('penduduk', $data);
                flash('Data penduduk berhasil ditambahkan!');
                redirect(APP_URL . '/modules/kependudukan/penduduk.php');
            }
        } else {
            $id = (int)$_POST['id'];
            db()->update('penduduk', $data, 'id = ?', [$id]);
            flash('Data penduduk berhasil diperbarui!');
            redirect(APP_URL . '/modules/kependudukan/penduduk.php');
        }
    } elseif ($action === 'hapus') {
        $id = (int)$_POST['id'];
        db()->delete('penduduk', 'id = ?', [$id]);
        flash('Data penduduk berhasil dihapus!', 'warning');
        redirect(APP_URL . '/modules/kependudukan/penduduk.php');
    }
}

// Pagination & Filter
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 20;
$offset = ($page - 1) * $limit;
$search = sanitize($_GET['q'] ?? '');
$filterJK    = sanitize($_GET['jk'] ?? '');
$filterDusun = sanitize($_GET['dusun'] ?? '');
$filterStatus = sanitize($_GET['status'] ?? '');

$where  = "p.status_domisili != 'meninggal'";
$params = [];
if ($search) {
    $where .= " AND (p.nama LIKE ? OR p.nik LIKE ? OR p.pekerjaan LIKE ?)";
    $params = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
}
if ($filterJK) {
    $where .= " AND p.jenis_kelamin = ?";
    $params[] = $filterJK;
}
if ($filterDusun) {
    $where .= " AND kk.dusun = ?";
    $params[] = $filterDusun;
}
if ($filterStatus) {
    $where .= " AND p.status_domisili = ?";
    $params[] = $filterStatus;
}

$total  = db()->fetchOne("SELECT COUNT(*) as c FROM penduduk p LEFT JOIN kartu_keluarga kk ON p.no_kk = kk.no_kk WHERE $where", $params)['c'];
$pages  = ceil($total / $limit);

$pendudukList = db()->fetchAll("
    SELECT p.*, kk.dusun, kk.rt, kk.rw, 
           TIMESTAMPDIFF(YEAR, p.tgl_lahir, CURDATE()) as usia
    FROM penduduk p 
    LEFT JOIN kartu_keluarga kk ON p.no_kk = kk.no_kk
    WHERE $where
    ORDER BY p.nama ASC
    LIMIT $limit OFFSET $offset
", $params);

$dusunList = db()->fetchAll("SELECT DISTINCT dusun FROM kartu_keluarga WHERE dusun IS NOT NULL ORDER BY dusun");

// Edit
$editData = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $editData = db()->fetchOne("SELECT * FROM penduduk WHERE id = ?", [(int)$_GET['id']]);
}

// Detail
$detailData = null;
if ($action === 'detail' && isset($_GET['id'])) {
    $detailData = db()->fetchOne("SELECT p.*, kk.alamat, kk.rt, kk.rw, kk.dusun, kk.status_ekonomi, TIMESTAMPDIFF(YEAR, p.tgl_lahir, CURDATE()) as usia FROM penduduk p LEFT JOIN kartu_keluarga kk ON p.no_kk = kk.no_kk WHERE p.id = ?", [(int)$_GET['id']]);
}

require_once __DIR__ . '/../../includes/header.php';
?>

<?php if ($action === 'list'): ?>
<!-- Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h5 class="mb-1">Data Kependudukan</h5>
        <small class="text-muted">Total: <strong><?= number_format($total) ?></strong> penduduk aktif</small>
    </div>
    <div>
        <a href="?action=tambah" class="btn btn-primary btn-sm me-2">
            <i class="bi bi-person-plus me-1"></i>Tambah Penduduk
        </a>
        <button onclick="exportTableCSV('tblPenduduk','data-penduduk')" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-download me-1"></i>Export CSV
        </button>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <input type="hidden" name="action" value="list">
            <div class="col-md-4">
                <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari nama, NIK, pekerjaan..." value="<?= $search ?>">
            </div>
            <div class="col-md-2">
                <select name="jk" class="form-select form-select-sm">
                    <option value="">Semua Gender</option>
                    <option value="L" <?= $filterJK === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                    <option value="P" <?= $filterJK === 'P' ? 'selected' : '' ?>>Perempuan</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="dusun" class="form-select form-select-sm">
                    <option value="">Semua Dusun</option>
                    <?php foreach ($dusunList as $d): ?>
                    <option value="<?= $d['dusun'] ?>" <?= $filterDusun === $d['dusun'] ? 'selected' : '' ?>><?= sanitize($d['dusun']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <option value="tetap" <?= $filterStatus === 'tetap' ? 'selected' : '' ?>>Tetap</option>
                    <option value="sementara" <?= $filterStatus === 'sementara' ? 'selected' : '' ?>>Sementara</option>
                    <option value="pindah" <?= $filterStatus === 'pindah' ? 'selected' : '' ?>>Pindah</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">
                    <i class="bi bi-search me-1"></i>Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Table -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover sortable mb-0" id="tblPenduduk">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>NIK</th>
                        <th>Nama</th>
                        <th>L/P</th>
                        <th>Usia</th>
                        <th>Pendidikan</th>
                        <th>Pekerjaan</th>
                        <th>Dusun / RT-RW</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($pendudukList as $i => $p): ?>
                <tr>
                    <td><?= ($offset + $i + 1) ?></td>
                    <td><code><?= sanitize($p['nik']) ?></code></td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <?php if ($p['foto']): ?>
                            <img src="<?= UPLOAD_URL . $p['foto'] ?>" width="32" height="32" class="rounded-circle" style="object-fit:cover">
                            <?php else: ?>
                            <div style="width:32px;height:32px;border-radius:50%;background:<?= $p['jenis_kelamin']==='L'?'#dbeafe':'#fce7f3' ?>;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:600;color:<?= $p['jenis_kelamin']==='L'?'#1e40af':'#9d174d' ?>">
                                <?= strtoupper(substr($p['nama'], 0, 2)) ?>
                            </div>
                            <?php endif; ?>
                            <div>
                                <div class="fw-500 small"><?= sanitize($p['nama']) ?></div>
                                <small class="text-muted"><?= sanitize($p['status_hubungan']) ?></small>
                            </div>
                        </div>
                    </td>
                    <td><span class="badge <?= $p['jenis_kelamin']==='L'?'bg-primary':'bg-pink' ?>"><?= $p['jenis_kelamin']==='L'?'L':'P' ?></span></td>
                    <td><?= $p['usia'] ?? '-' ?></td>
                    <td><small><?= sanitize($p['pendidikan'] ?? '-') ?></small></td>
                    <td><small><?= sanitize($p['pekerjaan'] ?? '-') ?></small></td>
                    <td><small><?= sanitize($p['dusun'] ?? '-') ?> / <?= sanitize($p['rt'] ?? '-') ?>-<?= sanitize($p['rw'] ?? '-') ?></small></td>
                    <td><?= statusBadge($p['status_domisili'] ?? 'tetap') ?></td>
                    <td>
                        <a href="?action=detail&id=<?= $p['id'] ?>" class="btn btn-xs btn-outline-info" title="Detail"><i class="bi bi-eye"></i></a>
                        <?php if (Auth::isAdmin() || Auth::can('can_edit', 'penduduk')): ?>
                        <a href="?action=edit&id=<?= $p['id'] ?>" class="btn btn-xs btn-outline-warning" title="Edit"><i class="bi bi-pencil"></i></a>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                            <input type="hidden" name="action" value="hapus">
                            <button class="btn btn-xs btn-outline-danger" data-confirm="Hapus data <?= sanitize($p['nama']) ?>?" title="Hapus"><i class="bi bi-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($pendudukList)): ?>
                <tr><td colspan="10" class="text-center text-muted py-4">Tidak ada data yang sesuai filter</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if ($pages > 1): ?>
    <div class="card-footer d-flex justify-content-between align-items-center py-3">
        <small class="text-muted">Menampilkan <?= $offset+1 ?>-<?= min($offset+$limit, $total) ?> dari <?= $total ?> data</small>
        <nav>
            <ul class="pagination pagination-sm mb-0">
                <?php for ($i = max(1, $page-2); $i <= min($pages, $page+2); $i++): ?>
                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                    <a class="page-link" href="?action=list&page=<?= $i ?>&q=<?= urlencode($search) ?>&jk=<?= $filterJK ?>&dusun=<?= urlencode($filterDusun) ?>"><?= $i ?></a>
                </li>
                <?php endfor; ?>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>

<?php elseif ($action === 'tambah' || $action === 'edit'): ?>
<!-- Form Tambah/Edit -->
<div class="row justify-content-center">
    <div class="col-md-10">
        <div class="card">
            <div class="card-header py-3 px-4">
                <i class="bi bi-person-<?= $action === 'tambah' ? 'plus' : 'gear' ?> me-2 text-success"></i>
                <?= $action === 'tambah' ? 'Tambah Data Penduduk' : 'Edit Data Penduduk' ?>
            </div>
            <div class="card-body p-4">
                <?= $message ?>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="<?= $action ?>">
                    <?php if ($editData): ?><input type="hidden" name="id" value="<?= $editData['id'] ?>"><?php endif; ?>
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">NIK <span class="text-danger">*</span></label>
                            <input type="text" name="nik" class="form-control" maxlength="16" pattern="\d{16}" required value="<?= sanitize($editData['nik'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">No. KK <span class="text-danger">*</span></label>
                            <input type="text" name="no_kk" class="form-control" maxlength="16" value="<?= sanitize($editData['no_kk'] ?? '') ?>">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="nama" class="form-control" required value="<?= sanitize($editData['nama'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Jenis Kelamin</label>
                            <select name="jenis_kelamin" class="form-select">
                                <option value="L" <?= ($editData['jenis_kelamin'] ?? '') === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                                <option value="P" <?= ($editData['jenis_kelamin'] ?? '') === 'P' ? 'selected' : '' ?>>Perempuan</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tempat Lahir</label>
                            <input type="text" name="tempat_lahir" class="form-control" value="<?= sanitize($editData['tempat_lahir'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tanggal Lahir</label>
                            <input type="date" name="tgl_lahir" class="form-control" value="<?= $editData['tgl_lahir'] ?? '' ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Golongan Darah</label>
                            <select name="golongan_darah" class="form-select">
                                <?php foreach (['A','B','AB','O','Tidak Tahu'] as $gb): ?>
                                <option value="<?= $gb ?>" <?= ($editData['golongan_darah'] ?? '') === $gb ? 'selected' : '' ?>><?= $gb ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Agama</label>
                            <select name="agama" class="form-select">
                                <?php foreach (['Islam','Kristen','Katolik','Hindu','Buddha','Konghucu','Lainnya'] as $ag): ?>
                                <option value="<?= $ag ?>" <?= ($editData['agama'] ?? '') === $ag ? 'selected' : '' ?>><?= $ag ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status Perkawinan</label>
                            <select name="status_perkawinan" class="form-select">
                                <?php foreach (['Belum Kawin','Kawin','Cerai Hidup','Cerai Mati'] as $sp): ?>
                                <option value="<?= $sp ?>" <?= ($editData['status_perkawinan'] ?? '') === $sp ? 'selected' : '' ?>><?= $sp ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Pendidikan</label>
                            <select name="pendidikan" class="form-select">
                                <?php foreach (['Tidak Sekolah','SD','SMP','SMA/SMK','D1','D2','D3','S1','S2','S3'] as $pd): ?>
                                <option value="<?= $pd ?>" <?= ($editData['pendidikan'] ?? '') === $pd ? 'selected' : '' ?>><?= $pd ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Pekerjaan</label>
                            <input type="text" name="pekerjaan" class="form-control" value="<?= sanitize($editData['pekerjaan'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status Hubungan dalam KK</label>
                            <select name="status_hubungan" class="form-select">
                                <?php foreach (['Kepala Keluarga','Istri','Anak','Menantu','Cucu','Orang Tua','Mertua','Famili Lain','Lainnya'] as $sh): ?>
                                <option value="<?= $sh ?>" <?= ($editData['status_hubungan'] ?? '') === $sh ? 'selected' : '' ?>><?= $sh ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Penyandang Disabilitas</label>
                            <select name="penyandang_disabilitas" class="form-select">
                                <?php foreach (['Tidak','Fisik','Mental','Intelektual','Sensorik'] as $ds): ?>
                                <option value="<?= $ds ?>" <?= ($editData['penyandang_disabilitas'] ?? 'Tidak') === $ds ? 'selected' : '' ?>><?= $ds ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status Domisili</label>
                            <select name="status_domisili" class="form-select">
                                <?php foreach (['tetap','sementara','pindah','meninggal'] as $sd): ?>
                                <option value="<?= $sd ?>" <?= ($editData['status_domisili'] ?? 'tetap') === $sd ? 'selected' : '' ?>><?= ucfirst($sd) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Foto KTP</label>
                            <input type="file" name="foto" class="form-control" accept="image/*" onchange="previewImage(this,'fotoPreview')">
                            <?php if (!empty($editData['foto'])): ?>
                            <img src="<?= UPLOAD_URL . $editData['foto'] ?>" id="fotoPreview" width="80" class="mt-2 rounded" style="display:block">
                            <?php else: ?>
                            <img id="fotoPreview" class="mt-2 rounded" style="display:none;width:80px">
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-save me-1"></i><?= $action === 'tambah' ? 'Simpan Data' : 'Perbarui Data' ?>
                        </button>
                        <a href="<?= APP_URL ?>/modules/kependudukan/penduduk.php" class="btn btn-outline-secondary px-4">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php elseif ($action === 'detail' && $detailData): ?>
<!-- Detail Penduduk -->
<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-body text-center p-4">
                <?php if ($detailData['foto']): ?>
                <img src="<?= UPLOAD_URL . $detailData['foto'] ?>" class="rounded-circle mb-3" width="120" height="120" style="object-fit:cover">
                <?php else: ?>
                <div style="width:120px;height:120px;border-radius:50%;background:<?= $detailData['jenis_kelamin']==='L'?'#dbeafe':'#fce7f3' ?>;display:flex;align-items:center;justify-content:center;font-size:40px;font-weight:600;color:<?= $detailData['jenis_kelamin']==='L'?'#1e40af':'#9d174d' ?>;margin:0 auto 16px">
                    <?= strtoupper(substr($detailData['nama'], 0, 2)) ?>
                </div>
                <?php endif; ?>
                <h5 class="mb-0"><?= sanitize($detailData['nama']) ?></h5>
                <p class="text-muted small"><?= sanitize($detailData['pekerjaan'] ?? '-') ?></p>
                <?= statusBadge($detailData['status_domisili'] ?? 'tetap') ?>
                
                <?php if (Auth::isAdmin()): ?>
                <div class="mt-3">
                    <a href="?action=edit&id=<?= $detailData['id'] ?>" class="btn btn-warning btn-sm">
                        <i class="bi bi-pencil me-1"></i>Edit
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card">
            <div class="card-header py-3 px-4">
                <i class="bi bi-person-lines-fill me-2 text-success"></i>Data Kependudukan
            </div>
            <div class="card-body p-4">
                <div class="row">
                    <?php
                    $fields = [
                        'NIK' => $detailData['nik'],
                        'No. KK' => $detailData['no_kk'],
                        'Tempat, Tgl Lahir' => sanitize($detailData['tempat_lahir'] ?? '-') . ', ' . formatTanggal($detailData['tgl_lahir']),
                        'Usia' => ($detailData['usia'] ?? '-') . ' tahun',
                        'Jenis Kelamin' => $detailData['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan',
                        'Agama' => $detailData['agama'],
                        'Pendidikan' => $detailData['pendidikan'] ?? '-',
                        'Pekerjaan' => $detailData['pekerjaan'] ?? '-',
                        'Status Perkawinan' => $detailData['status_perkawinan'] ?? '-',
                        'Status dalam KK' => $detailData['status_hubungan'] ?? '-',
                        'Golongan Darah' => $detailData['golongan_darah'] ?? '-',
                        'Disabilitas' => $detailData['penyandang_disabilitas'] ?? 'Tidak',
                        'Alamat' => sanitize($detailData['alamat'] ?? '-'),
                        'RT/RW' => ($detailData['rt'] ?? '-') . ' / ' . ($detailData['rw'] ?? '-'),
                        'Dusun' => $detailData['dusun'] ?? '-',
                        'Status Ekonomi KK' => ucfirst(str_replace('_', ' ', $detailData['status_ekonomi'] ?? '-')),
                    ];
                    foreach ($fields as $label => $val):
                    ?>
                    <div class="col-md-6 mb-3">
                        <div class="small text-muted"><?= $label ?></div>
                        <div class="fw-500"><?= $val ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="mt-3">
    <a href="<?= APP_URL ?>/modules/kependudukan/penduduk.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Kembali
    </a>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
