<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
Auth::check();

$pageTitle  = 'Arsip Dokumen';
$activePage = 'arsip';
$action     = $_GET['action'] ?? 'list';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'tambah' || $action === 'edit') {
        $file = uploadFile('file', 'arsip', ['pdf','doc','docx','xls','xlsx','jpg','png']);
        $data = [
            'judul'        => sanitize($_POST['judul']),
            'kategori'     => sanitize($_POST['kategori']),
            'no_dokumen'   => sanitize($_POST['no_dokumen']),
            'tgl_dokumen'  => $_POST['tgl_dokumen'],
            'deskripsi'    => sanitize($_POST['deskripsi']),
            'pengunggah_id'=> Auth::user()['id'],
        ];
        if ($file && !isset($file['error'])) $data['file_path'] = $file;

        if ($action === 'tambah') {
            db()->insert('arsip_dokumen', $data);
            flash('Dokumen berhasil ditambahkan ke arsip!');
        } else {
            $id = (int)$_POST['id'];
            db()->update('arsip_dokumen', $data, 'id = ?', [$id]);
            flash('Dokumen berhasil diperbarui!');
        }
        redirect(APP_URL . '/modules/administrasi/arsip.php');
    } elseif ($action === 'hapus') {
        db()->delete('arsip_dokumen', 'id = ?', [(int)$_POST['id']]);
        flash('Dokumen dihapus dari arsip!', 'warning');
        redirect(APP_URL . '/modules/administrasi/arsip.php');
    }
}

$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 20;
$offset = ($page - 1) * $limit;
$search = sanitize($_GET['q'] ?? '');
$filterKat = sanitize($_GET['kat'] ?? '');

$where  = '1=1';
$params = [];
if ($search)    { $where .= " AND (judul LIKE ? OR no_dokumen LIKE ?)"; $params = array_merge($params, ["%$search%", "%$search%"]); }
if ($filterKat) { $where .= " AND kategori = ?"; $params[] = $filterKat; }

$total = db()->fetchOne("SELECT COUNT(*) c FROM arsip_dokumen WHERE $where", $params)['c'];
$pages = ceil($total / $limit);
$arsipList = db()->fetchAll("SELECT a.*, u.nama_lengkap as pengunggah FROM arsip_dokumen a LEFT JOIN users u ON a.pengunggah_id=u.id WHERE $where ORDER BY a.tgl_dokumen DESC, a.created_at DESC LIMIT $limit OFFSET $offset", $params);

$editData = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $editData = db()->fetchOne("SELECT * FROM arsip_dokumen WHERE id = ?", [(int)$_GET['id']]);
}

$kategoriIcons = [
    'peraturan_desa' => ['bi-file-earmark-ruled', '#1a6b4a'],
    'keputusan'      => ['bi-file-earmark-check', '#0891b2'],
    'surat_masuk'    => ['bi-envelope-arrow-down', '#f59e0b'],
    'surat_keluar'   => ['bi-envelope-arrow-up', '#8b5cf6'],
    'laporan'        => ['bi-file-earmark-bar-graph', '#dc3545'],
    'lainnya'        => ['bi-file-earmark', '#6b7280'],
];

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="mb-0"><i class="bi bi-archive me-2 text-success"></i>Arsip Dokumen Desa</h5>
    <?php if (Auth::isAdmin() || Auth::user()['role'] === 'petugas'): ?>
    <a href="?action=tambah" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-circle me-1"></i>Upload Dokumen
    </a>
    <?php endif; ?>
</div>

<?php if ($action === 'list'): ?>

<!-- Category Stats -->
<div class="row g-3 mb-4">
    <?php foreach ($kategoriIcons as $kat => $info): 
        $cnt = db()->fetchOne("SELECT COUNT(*) c FROM arsip_dokumen WHERE kategori = ?", [$kat])['c'];
        if ($cnt == 0) continue;
    ?>
    <div class="col-6 col-md-2">
        <div class="stat-card text-center py-3 cursor-pointer" onclick="window.location.href='?kat=<?= $kat ?>'">
            <i class="bi <?= $info[0] ?>" style="font-size:24px;color:<?= $info[1] ?>"></i>
            <div class="stat-value mt-1" style="font-size:20px"><?= $cnt ?></div>
            <div class="stat-label" style="font-size:11px"><?= ucfirst(str_replace('_',' ',$kat)) ?></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Filter -->
<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari judul atau nomor dokumen..." value="<?= $search ?>">
            </div>
            <div class="col-md-3">
                <select name="kat" class="form-select form-select-sm">
                    <option value="">Semua Kategori</option>
                    <?php foreach (array_keys($kategoriIcons) as $k): ?>
                    <option value="<?= $k ?>" <?= $filterKat === $k ? 'selected' : '' ?>><?= ucfirst(str_replace('_',' ',$k)) ?></option>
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

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr><th>#</th><th>Dokumen</th><th>Kategori</th><th>No. Dokumen</th><th>Tgl Dokumen</th><th>Pengunggah</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                <?php foreach ($arsipList as $i => $a):
                    $ext = strtolower(pathinfo($a['file_path'] ?? '', PATHINFO_EXTENSION));
                    $fileIcon = match($ext) {
                        'pdf'  => ['bi-file-earmark-pdf', '#dc3545'],
                        'doc','docx' => ['bi-file-earmark-word', '#0891b2'],
                        'xls','xlsx' => ['bi-file-earmark-excel', '#166534'],
                        'jpg','jpeg','png' => ['bi-file-earmark-image', '#8b5cf6'],
                        default => ['bi-file-earmark', '#6b7280'],
                    };
                    $katInfo = $kategoriIcons[$a['kategori']] ?? ['bi-file-earmark', '#666'];
                ?>
                <tr>
                    <td><?= $offset + $i + 1 ?></td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi <?= $fileIcon[0] ?>" style="font-size:20px;color:<?= $fileIcon[1] ?>"></i>
                            <div>
                                <div class="fw-500 small"><?= sanitize($a['judul']) ?></div>
                                <?php if ($a['deskripsi']): ?>
                                <small class="text-muted"><?= sanitize(substr($a['deskripsi'], 0, 60)) ?>...</small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td>
                        <i class="bi <?= $katInfo[0] ?>" style="color:<?= $katInfo[1] ?>"></i>
                        <span class="small ms-1"><?= ucfirst(str_replace('_',' ',$a['kategori'])) ?></span>
                    </td>
                    <td><small><?= sanitize($a['no_dokumen'] ?? '-') ?></small></td>
                    <td><small><?= formatTanggal($a['tgl_dokumen']) ?></small></td>
                    <td><small><?= sanitize($a['pengunggah'] ?? '-') ?></small></td>
                    <td>
                        <?php if ($a['file_path']): ?>
                        <a href="<?= UPLOAD_URL . $a['file_path'] ?>" target="_blank" class="btn btn-xs btn-outline-success" title="Unduh">
                            <i class="bi bi-download"></i>
                        </a>
                        <?php endif; ?>
                        <?php if (Auth::isAdmin() || Auth::user()['role'] === 'petugas'): ?>
                        <a href="?action=edit&id=<?= $a['id'] ?>" class="btn btn-xs btn-outline-warning"><i class="bi bi-pencil"></i></a>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="action" value="hapus">
                            <input type="hidden" name="id" value="<?= $a['id'] ?>">
                            <button class="btn btn-xs btn-outline-danger" data-confirm="Hapus dokumen ini dari arsip?"><i class="bi bi-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($arsipList)): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">
                    <i class="bi bi-archive fs-2 d-block mb-2 opacity-25"></i>
                    Belum ada dokumen di arsip
                </td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if ($pages > 1): ?>
    <div class="card-footer d-flex justify-content-between py-2">
        <small class="text-muted">Total: <?= $total ?> dokumen</small>
        <nav><ul class="pagination pagination-sm mb-0">
            <?php for ($i = max(1,$page-2); $i <= min($pages,$page+2); $i++): ?>
            <li class="page-item <?= $i===$page?'active':'' ?>">
                <a class="page-link" href="?page=<?= $i ?>&q=<?= urlencode($search) ?>&kat=<?= $filterKat ?>"><?= $i ?></a>
            </li>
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
                <i class="bi bi-file-earmark-plus me-2 text-success"></i>
                <?= $action === 'tambah' ? 'Upload Dokumen Baru' : 'Edit Data Dokumen' ?>
            </div>
            <div class="card-body p-4">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="<?= $action ?>">
                    <?php if ($editData): ?><input type="hidden" name="id" value="<?= $editData['id'] ?>"><?php endif; ?>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Judul Dokumen <span class="text-danger">*</span></label>
                            <input type="text" name="judul" class="form-control" required value="<?= sanitize($editData['judul'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Kategori</label>
                            <select name="kategori" class="form-select">
                                <?php foreach (array_keys($kategoriIcons) as $k): ?>
                                <option value="<?= $k ?>" <?= ($editData['kategori'] ?? '') === $k ? 'selected' : '' ?>><?= ucfirst(str_replace('_',' ',$k)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">No. Dokumen</label>
                            <input type="text" name="no_dokumen" class="form-control" value="<?= sanitize($editData['no_dokumen'] ?? '') ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Tanggal Dokumen</label>
                            <input type="date" name="tgl_dokumen" class="form-control" value="<?= $editData['tgl_dokumen'] ?? date('Y-m-d') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Deskripsi</label>
                            <textarea name="deskripsi" class="form-control" rows="3"><?= sanitize($editData['deskripsi'] ?? '') ?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">File Dokumen (PDF, Word, Excel, Gambar)</label>
                            <input type="file" name="file" class="form-control" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.png">
                            <?php if (!empty($editData['file_path'])): ?>
                            <div class="mt-2">
                                <a href="<?= UPLOAD_URL . $editData['file_path'] ?>" target="_blank" class="btn btn-xs btn-outline-success">
                                    <i class="bi bi-download me-1"></i>File saat ini
                                </a>
                                <small class="text-muted ms-2">Upload baru untuk mengganti</small>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-cloud-upload me-1"></i>Simpan</button>
                        <a href="?" class="btn btn-outline-secondary px-4">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
