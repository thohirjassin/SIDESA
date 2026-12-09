<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
Auth::check();

$pageTitle  = 'Berita & Informasi';
$activePage = 'berita';
$action     = $_GET['action'] ?? 'list';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'tambah' || $action === 'edit') {
        $thumbnail = uploadFile('thumbnail', 'berita', ['jpg','jpeg','png','webp']);
        $data = [
            'judul'       => sanitize($_POST['judul']),
            'slug'        => strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $_POST['judul'])) . '-' . time(),
            'kategori'    => sanitize($_POST['kategori']),
            'konten'      => $_POST['konten'],  // HTML content
            'status'      => sanitize($_POST['status']),
            'penulis_id'  => Auth::user()['id'],
            'tgl_publish' => $_POST['status'] === 'published' ? date('Y-m-d H:i:s') : null,
        ];
        if ($thumbnail && !isset($thumbnail['error'])) $data['thumbnail'] = $thumbnail;
        if ($action === 'tambah') {
            db()->insert('berita_desa', $data);
            flash('Berita/informasi berhasil ditambahkan!');
        } else {
            $id = (int)$_POST['id'];
            db()->update('berita_desa', $data, 'id = ?', [$id]);
            flash('Berita berhasil diperbarui!');
        }
        redirect(APP_URL . '/modules/transparansi/berita.php');
    } elseif ($action === 'hapus') {
        db()->delete('berita_desa', 'id = ?', [(int)$_POST['id']]);
        flash('Berita dihapus!', 'warning');
        redirect(APP_URL . '/modules/transparansi/berita.php');
    }
}

$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 15;
$offset = ($page - 1) * $limit;
$search = sanitize($_GET['q'] ?? '');
$filterKat = sanitize($_GET['kat'] ?? '');

$where  = '1=1';
$params = [];
if ($search) { $where .= " AND judul LIKE ?"; $params[] = "%$search%"; }
if ($filterKat) { $where .= " AND kategori = ?"; $params[] = $filterKat; }

$total  = db()->fetchOne("SELECT COUNT(*) c FROM berita_desa WHERE $where", $params)['c'];
$pages  = ceil($total / $limit);
$beritaList = db()->fetchAll("SELECT b.*, u.nama_lengkap as penulis FROM berita_desa b LEFT JOIN users u ON b.penulis_id=u.id WHERE $where ORDER BY b.created_at DESC LIMIT $limit OFFSET $offset", $params);

$editData = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $editData = db()->fetchOne("SELECT * FROM berita_desa WHERE id = ?", [(int)$_GET['id']]);
}
$viewData = null;
if ($action === 'view' && isset($_GET['id'])) {
    $viewData = db()->fetchOne("SELECT b.*, u.nama_lengkap as penulis FROM berita_desa b LEFT JOIN users u ON b.penulis_id=u.id WHERE b.id = ?", [(int)$_GET['id']]);
    if ($viewData) db()->query("UPDATE berita_desa SET views = views + 1 WHERE id = ?", [(int)$_GET['id']]);
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="mb-0"><i class="bi bi-newspaper me-2 text-success"></i>Berita & Informasi Desa</h5>
    <?php if (Auth::isAdmin() || Auth::user()['role'] === 'petugas'): ?>
    <a href="?action=tambah" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-circle me-1"></i>Tulis Berita
    </a>
    <?php endif; ?>
</div>

<?php if ($action === 'list'): ?>
<!-- Filter -->
<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari judul berita..." value="<?= $search ?>">
            </div>
            <div class="col-md-3">
                <select name="kat" class="form-select form-select-sm">
                    <option value="">Semua Kategori</option>
                    <?php foreach (['berita','pengumuman','artikel','galeri'] as $k): ?>
                    <option value="<?= $k ?>" <?= $filterKat === $k ? 'selected' : '' ?>><?= ucfirst($k) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead><tr><th>#</th><th>Judul</th><th>Kategori</th><th>Penulis</th><th>Status</th><th>Views</th><th>Tgl</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($beritaList as $i => $b): ?>
                <tr>
                    <td><?= $offset + $i + 1 ?></td>
                    <td>
                        <div class="fw-500"><?= sanitize($b['judul']) ?></div>
                        <?php if ($b['thumbnail']): ?>
                        <small class="text-muted"><i class="bi bi-image me-1"></i>Punya thumbnail</small>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge bg-<?= $b['kategori']==='pengumuman'?'warning text-dark':($b['kategori']==='berita'?'success':'secondary') ?>"><?= ucfirst($b['kategori']) ?></span></td>
                    <td><small><?= sanitize($b['penulis'] ?? '-') ?></small></td>
                    <td><?= statusBadge($b['status']) ?></td>
                    <td><?= number_format($b['views']) ?></td>
                    <td><small><?= formatTanggal($b['tgl_publish'] ?? $b['created_at']) ?></small></td>
                    <td>
                        <a href="?action=view&id=<?= $b['id'] ?>" class="btn btn-xs btn-outline-info"><i class="bi bi-eye"></i></a>
                        <?php if (Auth::isAdmin() || Auth::user()['role'] === 'petugas'): ?>
                        <a href="?action=edit&id=<?= $b['id'] ?>" class="btn btn-xs btn-outline-warning"><i class="bi bi-pencil"></i></a>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="action" value="hapus">
                            <input type="hidden" name="id" value="<?= $b['id'] ?>">
                            <button class="btn btn-xs btn-outline-danger" data-confirm="Hapus berita ini?"><i class="bi bi-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($beritaList)): ?><tr><td colspan="8" class="text-center text-muted py-4">Belum ada konten</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php elseif ($action === 'view' && $viewData): ?>
<div class="row justify-content-center">
    <div class="col-md-9">
        <div class="mb-3">
            <a href="?" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
            <?php if (Auth::isAdmin()): ?>
            <a href="?action=edit&id=<?= $viewData['id'] ?>" class="btn btn-warning btn-sm ms-2"><i class="bi bi-pencil me-1"></i>Edit</a>
            <?php endif; ?>
        </div>
        <div class="card">
            <?php if ($viewData['thumbnail']): ?>
            <img src="<?= UPLOAD_URL . $viewData['thumbnail'] ?>" class="card-img-top" style="height:300px;object-fit:cover">
            <?php endif; ?>
            <div class="card-body p-4 p-md-5">
                <div class="d-flex gap-2 mb-3">
                    <span class="badge bg-<?= $viewData['kategori']==='pengumuman'?'warning text-dark':'success' ?>"><?= ucfirst($viewData['kategori']) ?></span>
                    <?= statusBadge($viewData['status']) ?>
                </div>
                <h2 style="font-size:28px;font-weight:700;color:#0f4a32"><?= sanitize($viewData['judul']) ?></h2>
                <div class="d-flex gap-3 text-muted small mb-4 mt-2">
                    <span><i class="bi bi-person me-1"></i><?= sanitize($viewData['penulis'] ?? 'Admin') ?></span>
                    <span><i class="bi bi-calendar3 me-1"></i><?= formatTanggal($viewData['tgl_publish'] ?? $viewData['created_at']) ?></span>
                    <span><i class="bi bi-eye me-1"></i><?= number_format($viewData['views']) ?> dilihat</span>
                </div>
                <div style="line-height:1.9;color:#374151"><?= $viewData['konten'] ?></div>
            </div>
        </div>
    </div>
</div>

<?php elseif ($action === 'tambah' || $action === 'edit'): ?>
<div class="row justify-content-center">
    <div class="col-md-10">
        <div class="card">
            <div class="card-header py-3 px-4">
                <i class="bi bi-pencil-square me-2 text-success"></i>
                <?= $action === 'tambah' ? 'Tulis Konten Baru' : 'Edit Konten' ?>
            </div>
            <div class="card-body p-4">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="<?= $action ?>">
                    <?php if ($editData): ?><input type="hidden" name="id" value="<?= $editData['id'] ?>"><?php endif; ?>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Judul <span class="text-danger">*</span></label>
                            <input type="text" name="judul" class="form-control" required value="<?= sanitize($editData['judul'] ?? '') ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Kategori</label>
                            <select name="kategori" class="form-select">
                                <?php foreach (['berita','pengumuman','artikel','galeri'] as $k): ?>
                                <option value="<?= $k ?>" <?= ($editData['kategori'] ?? '') === $k ? 'selected' : '' ?>><?= ucfirst($k) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="draft" <?= ($editData['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option>
                                <option value="published" <?= ($editData['status'] ?? '') === 'published' ? 'selected' : '' ?>>Published</option>
                                <option value="archived" <?= ($editData['status'] ?? '') === 'archived' ? 'selected' : '' ?>>Archived</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Konten / Isi</label>
                            <textarea name="konten" class="form-control" rows="12" id="kontenEditor"><?= htmlspecialchars($editData['konten'] ?? '') ?></textarea>
                            <small class="text-muted">Mendukung HTML dasar (p, h2, h3, ul, li, strong, em, a)</small>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Thumbnail</label>
                            <input type="file" name="thumbnail" class="form-control" accept="image/*" onchange="previewImage(this,'prevThumb')">
                            <?php if (!empty($editData['thumbnail'])): ?>
                            <img src="<?= UPLOAD_URL . $editData['thumbnail'] ?>" id="prevThumb" width="150" class="mt-2 rounded" style="display:block">
                            <?php else: ?>
                            <img id="prevThumb" class="mt-2 rounded" style="display:none;width:150px">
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
