<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
Auth::check();

$pageTitle  = 'Forum Warga';
$activePage = 'forum';
$action     = $_GET['action'] ?? 'list';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'buat_topik') {
        db()->insert('forum_diskusi', [
            'judul'    => sanitize($_POST['judul']),
            'konten'   => sanitize($_POST['konten']),
            'kategori' => sanitize($_POST['kategori']),
            'user_id'  => Auth::user()['id'],
            'status'   => 'aktif',
        ]);
        flash('Topik berhasil dibuat!');
        redirect(APP_URL . '/modules/transparansi/forum.php');
    } elseif ($action === 'komentar') {
        $forum_id  = (int)$_POST['forum_id'];
        $parent_id = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
        db()->insert('forum_komentar', [
            'forum_id'  => $forum_id,
            'user_id'   => Auth::user()['id'],
            'komentar'  => sanitize($_POST['komentar']),
            'parent_id' => $parent_id,
        ]);
        db()->query("UPDATE forum_diskusi SET views = views + 1 WHERE id = ?", [$forum_id]);
        flash('Komentar berhasil ditambahkan!');
        redirect(APP_URL . '/modules/transparansi/forum.php?action=detail&id=' . $forum_id);
    } elseif ($action === 'tutup_topik' && Auth::isAdmin()) {
        db()->update('forum_diskusi', ['status' => 'ditutup'], 'id = ?', [(int)$_POST['id']]);
        flash('Topik ditutup!');
        redirect(APP_URL . '/modules/transparansi/forum.php');
    } elseif ($action === 'hapus_topik' && Auth::isAdmin()) {
        db()->update('forum_diskusi', ['status' => 'dihapus'], 'id = ?', [(int)$_POST['id']]);
        flash('Topik dihapus!', 'warning');
        redirect(APP_URL . '/modules/transparansi/forum.php');
    }
}

$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 15;
$offset = ($page - 1) * $limit;
$search = sanitize($_GET['q'] ?? '');
$filterKat = sanitize($_GET['kat'] ?? '');

$where  = "status != 'dihapus'";
$params = [];
if ($search)    { $where .= " AND (judul LIKE ? OR konten LIKE ?)"; $params = ["%$search%", "%$search%"]; }
if ($filterKat) { $where .= " AND kategori = ?"; $params[] = $filterKat; }

$total  = db()->fetchOne("SELECT COUNT(*) c FROM forum_diskusi WHERE $where", $params)['c'];
$pages  = ceil($total / $limit);
$forumList = db()->fetchAll("SELECT f.*, u.nama_lengkap as pembuat, (SELECT COUNT(*) FROM forum_komentar WHERE forum_id=f.id) as jml_komentar FROM forum_diskusi f LEFT JOIN users u ON f.user_id=u.id WHERE $where ORDER BY f.created_at DESC LIMIT $limit OFFSET $offset", $params);

$kategoriList = db()->fetchAll("SELECT DISTINCT kategori FROM forum_diskusi WHERE kategori IS NOT NULL ORDER BY kategori");

$detailForum = null;
$komentarList = [];
if ($action === 'detail' && isset($_GET['id'])) {
    $detailForum = db()->fetchOne("SELECT f.*, u.nama_lengkap as pembuat FROM forum_diskusi f LEFT JOIN users u ON f.user_id=u.id WHERE f.id = ? AND f.status != 'dihapus'", [(int)$_GET['id']]);
    if ($detailForum) {
        $komentarList = db()->fetchAll("SELECT k.*, u.nama_lengkap as nama_user FROM forum_komentar k LEFT JOIN users u ON k.user_id=u.id WHERE k.forum_id = ? AND k.parent_id IS NULL ORDER BY k.created_at ASC", [(int)$_GET['id']]);
        foreach ($komentarList as &$km) {
            $km['balasan'] = db()->fetchAll("SELECT k.*, u.nama_lengkap as nama_user FROM forum_komentar k LEFT JOIN users u ON k.user_id=u.id WHERE k.parent_id = ? ORDER BY k.created_at ASC", [$km['id']]);
        }
        db()->query("UPDATE forum_diskusi SET views = views + 1 WHERE id = ?", [(int)$_GET['id']]);
    }
}

$totalTopik    = db()->fetchOne("SELECT COUNT(*) c FROM forum_diskusi WHERE status='aktif'")['c'];
$totalKomentar = db()->fetchOne("SELECT COUNT(*) c FROM forum_komentar")['c'];
$topikAktif    = db()->fetchAll("SELECT f.*, u.nama_lengkap as pembuat, (SELECT COUNT(*) FROM forum_komentar WHERE forum_id=f.id) as jml_komentar FROM forum_diskusi f LEFT JOIN users u ON f.user_id=u.id WHERE f.status='aktif' ORDER BY f.created_at DESC LIMIT 5");

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="mb-0"><i class="bi bi-chat-dots me-2 text-success"></i>Forum Diskusi Warga</h5>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalBuatTopik">
        <i class="bi bi-plus-circle me-1"></i>Buat Topik Baru
    </button>
</div>

<?php if ($action === 'list'): ?>
<!-- Stats -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="stat-card text-center">
            <div class="stat-icon mx-auto" style="background:#e8f5ee;color:#1a6b4a"><i class="bi bi-chat-text-fill"></i></div>
            <div class="stat-value"><?= $totalTopik ?></div>
            <div class="stat-label">Total Topik Aktif</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card text-center">
            <div class="stat-icon mx-auto" style="background:#dbeafe;color:#0891b2"><i class="bi bi-chat-quote-fill"></i></div>
            <div class="stat-value"><?= $totalKomentar ?></div>
            <div class="stat-label">Total Komentar</div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="stat-card">
            <div class="small fw-600 mb-2 text-success"><i class="bi bi-fire me-1"></i>Topik Terbaru</div>
            <?php foreach (array_slice($topikAktif, 0, 3) as $t): ?>
            <div class="d-flex justify-content-between align-items-center mb-1">
                <a href="?action=detail&id=<?= $t['id'] ?>" class="small text-truncate" style="max-width:200px"><?= sanitize($t['judul']) ?></a>
                <small class="text-muted ms-2"><?= $t['jml_komentar'] ?> komentar</small>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Filter -->
<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari topik diskusi..." value="<?= $search ?>">
            </div>
            <div class="col-md-3">
                <select name="kat" class="form-select form-select-sm">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($kategoriList as $k): ?>
                    <option value="<?= sanitize($k['kategori']) ?>" <?= $filterKat === $k['kategori'] ? 'selected' : '' ?>><?= sanitize($k['kategori']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
            </div>
        </form>
    </div>
</div>

<!-- Forum List -->
<?php foreach ($forumList as $f): ?>
<div class="card mb-2">
    <div class="card-body py-3 px-4">
        <div class="d-flex gap-3 align-items-start">
            <div style="width:44px;height:44px;border-radius:50%;background:#e8f5ee;display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:600;color:#1a6b4a;flex-shrink:0">
                <?= strtoupper(substr($f['pembuat'] ?? '?', 0, 2)) ?>
            </div>
            <div class="flex-grow-1">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <a href="?action=detail&id=<?= $f['id'] ?>" class="fw-600 text-decoration-none" style="color:#0f4a32">
                            <?= sanitize($f['judul']) ?>
                        </a>
                        <?php if ($f['kategori']): ?>
                        <span class="badge bg-secondary ms-2" style="font-size:10px"><?= sanitize($f['kategori']) ?></span>
                        <?php endif; ?>
                        <?php if ($f['status'] === 'ditutup'): ?>
                        <span class="badge bg-danger ms-1" style="font-size:10px">Ditutup</span>
                        <?php endif; ?>
                    </div>
                    <div class="d-flex gap-2 text-muted small">
                        <span><i class="bi bi-chat me-1"></i><?= $f['jml_komentar'] ?></span>
                        <span><i class="bi bi-eye me-1"></i><?= $f['views'] ?></span>
                    </div>
                </div>
                <p class="small text-muted mb-1 mt-1"><?= sanitize(substr($f['konten'], 0, 150)) ?>...</p>
                <div class="small text-muted">
                    <i class="bi bi-person me-1"></i><?= sanitize($f['pembuat'] ?? 'Anonim') ?>
                    &nbsp;·&nbsp;
                    <i class="bi bi-clock me-1"></i><?= formatTanggal($f['created_at']) ?>
                </div>
            </div>
            <?php if (Auth::isAdmin()): ?>
            <div class="d-flex flex-column gap-1">
                <?php if ($f['status'] === 'aktif'): ?>
                <form method="POST">
                    <input type="hidden" name="action" value="tutup_topik">
                    <input type="hidden" name="id" value="<?= $f['id'] ?>">
                    <button class="btn btn-xs btn-outline-warning" title="Tutup topik"><i class="bi bi-lock"></i></button>
                </form>
                <?php endif; ?>
                <form method="POST">
                    <input type="hidden" name="action" value="hapus_topik">
                    <input type="hidden" name="id" value="<?= $f['id'] ?>">
                    <button class="btn btn-xs btn-outline-danger" data-confirm="Hapus topik ini?" title="Hapus"><i class="bi bi-trash"></i></button>
                </form>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endforeach; ?>
<?php if (empty($forumList)): ?>
<div class="text-center py-5 text-muted">
    <i class="bi bi-chat-x fs-1 d-block mb-3 opacity-25"></i>
    <p>Belum ada topik diskusi. Mulailah diskusi pertama!</p>
</div>
<?php endif; ?>

<?php elseif ($action === 'detail' && $detailForum): ?>
<div class="mb-3">
    <a href="?" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
</div>
<div class="row g-4">
    <div class="col-md-9">
        <!-- Topik Utama -->
        <div class="card mb-4">
            <div class="card-body p-4">
                <div class="d-flex gap-3">
                    <div style="width:48px;height:48px;border-radius:50%;background:#e8f5ee;display:flex;align-items:center;justify-content:center;font-size:16px;font-weight:600;color:#1a6b4a;flex-shrink:0">
                        <?= strtoupper(substr($detailForum['pembuat'] ?? '?', 0, 2)) ?>
                    </div>
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between align-items-start">
                            <h5 class="mb-1"><?= sanitize($detailForum['judul']) ?></h5>
                            <?php if ($detailForum['status'] === 'ditutup'): ?>
                            <span class="badge bg-danger">Ditutup</span>
                            <?php endif; ?>
                        </div>
                        <div class="small text-muted mb-3">
                            <i class="bi bi-person me-1"></i><?= sanitize($detailForum['pembuat']) ?>
                            &nbsp;·&nbsp;<i class="bi bi-clock me-1"></i><?= formatTanggal($detailForum['created_at']) ?>
                            &nbsp;·&nbsp;<i class="bi bi-eye me-1"></i><?= $detailForum['views'] ?> dilihat
                            <?php if ($detailForum['kategori']): ?>
                            &nbsp;·&nbsp;<span class="badge bg-secondary"><?= sanitize($detailForum['kategori']) ?></span>
                            <?php endif; ?>
                        </div>
                        <p style="line-height:1.8"><?= nl2br(sanitize($detailForum['konten'])) ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Komentar -->
        <h6 class="mb-3"><i class="bi bi-chat-left me-2 text-success"></i><?= count($komentarList) ?> Komentar</h6>
        <?php foreach ($komentarList as $km): ?>
        <div class="card mb-2">
            <div class="card-body py-3 px-4">
                <div class="d-flex gap-2 mb-2">
                    <div style="width:36px;height:36px;border-radius:50%;background:#f0f4ff;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:600;color:#0891b2;flex-shrink:0">
                        <?= strtoupper(substr($km['nama_user'] ?? '?', 0, 2)) ?>
                    </div>
                    <div class="flex-grow-1">
                        <div class="small fw-500"><?= sanitize($km['nama_user'] ?? 'Pengguna') ?></div>
                        <div class="small text-muted"><?= formatTanggal($km['created_at']) ?></div>
                    </div>
                    <button class="btn btn-xs btn-outline-secondary" onclick="setBalas(<?= $km['id'] ?>, '<?= addslashes($km['nama_user']) ?>')" data-bs-toggle="modal" data-bs-target="#modalKomentar">
                        <i class="bi bi-reply me-1"></i>Balas
                    </button>
                </div>
                <p class="small mb-0 ms-5"><?= nl2br(sanitize($km['komentar'])) ?></p>

                <!-- Balasan -->
                <?php foreach ($km['balasan'] as $b): ?>
                <div class="ms-5 mt-2 p-2 rounded" style="background:#f8faf9;border-left:3px solid #e8f0e9">
                    <div class="d-flex gap-2 align-items-center mb-1">
                        <div style="width:28px;height:28px;border-radius:50%;background:#e8f5ee;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:600;color:#1a6b4a">
                            <?= strtoupper(substr($b['nama_user'] ?? '?', 0, 2)) ?>
                        </div>
                        <span class="small fw-500"><?= sanitize($b['nama_user'] ?? 'Pengguna') ?></span>
                        <span class="small text-muted"><?= formatTanggal($b['created_at']) ?></span>
                    </div>
                    <p class="small mb-0 ms-4"><?= nl2br(sanitize($b['komentar'])) ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>

        <!-- Form Komentar Baru -->
        <?php if ($detailForum['status'] === 'aktif'): ?>
        <div class="card mt-3">
            <div class="card-header py-3 px-4"><i class="bi bi-chat-plus me-2 text-success"></i>Tambah Komentar</div>
            <div class="card-body p-4">
                <form method="POST">
                    <input type="hidden" name="action" value="komentar">
                    <input type="hidden" name="forum_id" value="<?= $detailForum['id'] ?>">
                    <textarea name="komentar" class="form-control mb-3" rows="3" placeholder="Tulis komentar Anda..." required></textarea>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-send me-1"></i>Kirim Komentar
                    </button>
                </form>
            </div>
        </div>
        <?php else: ?>
        <div class="alert alert-warning"><i class="bi bi-lock me-1"></i>Topik ini sudah ditutup.</div>
        <?php endif; ?>
    </div>

    <div class="col-md-3">
        <div class="card">
            <div class="card-header py-3 px-4"><i class="bi bi-info-circle me-2 text-success"></i>Info Topik</div>
            <div class="card-body p-3">
                <table class="table table-sm table-borderless mb-0">
                    <tr><td class="text-muted small">Pembuat</td><td class="small"><?= sanitize($detailForum['pembuat']) ?></td></tr>
                    <tr><td class="text-muted small">Tgl Dibuat</td><td class="small"><?= formatTanggal($detailForum['created_at']) ?></td></tr>
                    <tr><td class="text-muted small">Komentar</td><td class="small"><?= count($komentarList) ?></td></tr>
                    <tr><td class="text-muted small">Dilihat</td><td class="small"><?= $detailForum['views'] ?> kali</td></tr>
                    <tr><td class="text-muted small">Status</td><td><?= statusBadge($detailForum['status']) ?></td></tr>
                </table>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Modal Buat Topik -->
<div class="modal fade" id="modalBuatTopik" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Buat Topik Diskusi Baru</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <form method="POST">
                    <input type="hidden" name="action" value="buat_topik">
                    <div class="mb-3">
                        <label class="form-label">Judul Topik <span class="text-danger">*</span></label>
                        <input type="text" name="judul" class="form-control" required placeholder="Apa yang ingin Anda diskusikan?">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kategori</label>
                        <input type="text" name="kategori" class="form-control" placeholder="Infrastruktur, Sosial, Pertanian, dll">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Isi Diskusi <span class="text-danger">*</span></label>
                        <textarea name="konten" class="form-control" rows="5" required placeholder="Jelaskan topik diskusi Anda secara detail..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-send me-1"></i>Buat Topik
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Balas Komentar -->
<div class="modal fade" id="modalKomentar" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Balas Komentar</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <p class="small text-muted" id="infoBalas"></p>
                <form method="POST">
                    <input type="hidden" name="action" value="komentar">
                    <input type="hidden" name="forum_id" value="<?= $detailForum['id'] ?? 0 ?>">
                    <input type="hidden" name="parent_id" id="parentIdInput">
                    <textarea name="komentar" class="form-control mb-3" rows="3" required placeholder="Tulis balasan..."></textarea>
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-send me-1"></i>Kirim Balasan</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
$extraScript = '
<script>
function setBalas(parentId, namaUser) {
    document.getElementById("parentIdInput").value = parentId;
    document.getElementById("infoBalas").textContent = "Membalas komentar dari: " + namaUser;
}
</script>';
require_once __DIR__ . '/../../includes/footer.php';
?>
