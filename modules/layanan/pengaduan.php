<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
Auth::check();

$pageTitle  = 'Pengaduan Masyarakat';
$activePage = 'pengaduan';
$action     = $_GET['action'] ?? 'list';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'tambah') {
        $foto = uploadFile('foto', 'pengaduan');
        $data = [
            'no_tiket'      => generateNoTiket(),
            'pelapor_nik'   => sanitize($_POST['pelapor_nik'] ?? ''),
            'pelapor_nama'  => sanitize($_POST['pelapor_nama']),
            'pelapor_hp'    => sanitize($_POST['pelapor_hp']),
            'pelapor_email' => sanitize($_POST['pelapor_email'] ?? ''),
            'kategori'      => sanitize($_POST['kategori']),
            'judul'         => sanitize($_POST['judul']),
            'uraian'        => sanitize($_POST['uraian']),
            'lokasi'        => sanitize($_POST['lokasi']),
            'prioritas'     => 'sedang',
            'status'        => 'masuk',
            'foto'          => (!isset($foto['error']) && $foto) ? $foto : null,
            'publik'        => isset($_POST['publik']) ? 1 : 0,
        ];
        db()->insert('pengaduan', $data);
        flash('Pengaduan berhasil dikirim! Nomor tiket: <strong>' . $data['no_tiket'] . '</strong>');
        redirect(APP_URL . '/modules/layanan/pengaduan.php');
    } elseif ($action === 'tindak') {
        $pengaduan_id = (int)$_POST['pengaduan_id'];
        $foto = uploadFile('foto', 'tindak_lanjut');
        $status_baru = sanitize($_POST['status_baru']);
        db()->insert('tindak_lanjut_pengaduan', [
            'pengaduan_id' => $pengaduan_id,
            'petugas_id'   => Auth::user()['id'],
            'keterangan'   => sanitize($_POST['keterangan']),
            'status_baru'  => $status_baru,
            'foto'         => (!isset($foto['error']) && $foto) ? $foto : null,
        ]);
        $upd = ['status' => $status_baru];
        if ($status_baru === 'selesai') $upd['tgl_selesai'] = date('Y-m-d H:i:s');
        if (isset($_POST['prioritas'])) $upd['prioritas'] = sanitize($_POST['prioritas']);
        if (isset($_POST['petugas_id'])) $upd['petugas_id'] = (int)$_POST['petugas_id'];
        db()->update('pengaduan', $upd, 'id = ?', [$pengaduan_id]);
        flash('Tindak lanjut berhasil disimpan!');
        redirect(APP_URL . '/modules/layanan/pengaduan.php?action=detail&id=' . $pengaduan_id);
    }
}

// Stats
$stats = [
    'masuk'    => db()->fetchOne("SELECT COUNT(*) c FROM pengaduan WHERE status='masuk'")['c'],
    'diproses' => db()->fetchOne("SELECT COUNT(*) c FROM pengaduan WHERE status='diproses'")['c'],
    'selesai'  => db()->fetchOne("SELECT COUNT(*) c FROM pengaduan WHERE status='selesai'")['c'],
    'total'    => db()->fetchOne("SELECT COUNT(*) c FROM pengaduan")['c'],
];

$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 15;
$offset = ($page - 1) * $limit;
$search = sanitize($_GET['q'] ?? '');
$filterStatus   = sanitize($_GET['status'] ?? '');
$filterKategori = sanitize($_GET['kategori'] ?? '');
$filterPrioritas = sanitize($_GET['prioritas'] ?? '');

$where  = '1=1';
$params = [];
if ($search) {
    $where .= " AND (judul LIKE ? OR no_tiket LIKE ? OR pelapor_nama LIKE ?)";
    $params = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
}
if ($filterStatus)   { $where .= " AND status = ?"; $params[] = $filterStatus; }
if ($filterKategori) { $where .= " AND kategori = ?"; $params[] = $filterKategori; }
if ($filterPrioritas){ $where .= " AND prioritas = ?"; $params[] = $filterPrioritas; }

$total = db()->fetchOne("SELECT COUNT(*) c FROM pengaduan WHERE $where", $params)['c'];
$pages = ceil($total / $limit);

$pengaduanList = db()->fetchAll("
    SELECT pg.*, u.nama_lengkap as petugas_nama
    FROM pengaduan pg
    LEFT JOIN users u ON pg.petugas_id = u.id
    WHERE $where
    ORDER BY 
        FIELD(pg.prioritas,'darurat','tinggi','sedang','rendah'),
        pg.tgl_masuk DESC
    LIMIT $limit OFFSET $offset
", $params);

$petugas = db()->fetchAll("SELECT id, nama_lengkap FROM users WHERE role IN ('petugas','admin_desa','super_admin') AND status='aktif'");

$detailData = null;
$tindakLanjutList = [];
if ($action === 'detail' && isset($_GET['id'])) {
    $detailData = db()->fetchOne("SELECT pg.*, u.nama_lengkap as petugas_nama FROM pengaduan pg LEFT JOIN users u ON pg.petugas_id = u.id WHERE pg.id = ?", [(int)$_GET['id']]);
    if ($detailData) {
        $tindakLanjutList = db()->fetchAll("SELECT tl.*, u.nama_lengkap as petugas FROM tindak_lanjut_pengaduan tl LEFT JOIN users u ON tl.petugas_id = u.id WHERE tl.pengaduan_id = ? ORDER BY tl.tgl_tindak ASC", [(int)$_GET['id']]);
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="mb-0"><i class="bi bi-megaphone me-2 text-success"></i>Pengaduan Masyarakat</h5>
    <a href="?action=tambah" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-circle me-1"></i>Buat Pengaduan
    </a>
</div>

<!-- Stats -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card text-center"><div class="stat-value text-secondary"><?= $stats['masuk'] ?></div><div class="stat-label">Masuk</div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card text-center"><div class="stat-value text-info"><?= $stats['diproses'] ?></div><div class="stat-label">Diproses</div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card text-center"><div class="stat-value text-success"><?= $stats['selesai'] ?></div><div class="stat-label">Selesai</div></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card text-center"><div class="stat-value text-primary"><?= $stats['total'] ?></div><div class="stat-label">Total</div></div>
    </div>
</div>

<?php if ($action === 'list'): ?>
<!-- Filter -->
<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari judul, tiket, nama..." value="<?= $search ?>">
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <?php foreach (['masuk','diproses','selesai','ditutup'] as $st): ?>
                    <option value="<?= $st ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="kategori" class="form-select form-select-sm">
                    <option value="">Semua Kategori</option>
                    <?php foreach (['infrastruktur','keamanan','kebersihan','sosial','administrasi','lainnya'] as $k): ?>
                    <option value="<?= $k ?>" <?= $filterKategori === $k ? 'selected' : '' ?>><?= ucfirst($k) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="prioritas" class="form-select form-select-sm">
                    <option value="">Semua Prioritas</option>
                    <?php foreach (['darurat','tinggi','sedang','rendah'] as $p): ?>
                    <option value="<?= $p ?>" <?= $filterPrioritas === $p ? 'selected' : '' ?>><?= ucfirst($p) ?></option>
                    <?php endforeach; ?>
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

<!-- List -->
<?php foreach ($pengaduanList as $pg): ?>
<div class="pengaduan-card prioritas-<?= $pg['prioritas'] ?>">
    <div class="d-flex justify-content-between align-items-start">
        <div class="flex-grow-1">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="tiket-no"><?= sanitize($pg['no_tiket']) ?></span>
                <span class="badge bg-<?= $pg['kategori'] === 'infrastruktur' ? 'secondary' : ($pg['kategori'] === 'keamanan' ? 'danger' : 'info') ?>">
                    <?= ucfirst($pg['kategori']) ?>
                </span>
                <span class="badge bg-<?= $pg['prioritas'] === 'darurat' ? 'danger' : ($pg['prioritas'] === 'tinggi' ? 'warning text-dark' : ($pg['prioritas'] === 'sedang' ? 'info' : 'secondary')) ?>">
                    <?= ucfirst($pg['prioritas']) ?>
                </span>
            </div>
            <h6 class="mb-1"><?= sanitize($pg['judul']) ?></h6>
            <p class="small text-muted mb-2"><?= sanitize(substr($pg['uraian'], 0, 150)) ?>...</p>
            <div class="d-flex gap-3 small text-muted">
                <span><i class="bi bi-person me-1"></i><?= sanitize($pg['pelapor_nama']) ?></span>
                <span><i class="bi bi-geo-alt me-1"></i><?= sanitize($pg['lokasi']) ?></span>
                <span><i class="bi bi-clock me-1"></i><?= formatTanggal($pg['tgl_masuk']) ?></span>
                <?php if ($pg['petugas_nama']): ?>
                <span><i class="bi bi-person-badge me-1"></i><?= sanitize($pg['petugas_nama']) ?></span>
                <?php endif; ?>
            </div>
        </div>
        <div class="text-end ms-3">
            <?= statusBadge($pg['status']) ?>
            <div class="mt-2">
                <a href="?action=detail&id=<?= $pg['id'] ?>" class="btn btn-xs btn-outline-primary">
                    <i class="bi bi-eye me-1"></i>Detail
                </a>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<?php if (empty($pengaduanList)): ?>
<div class="text-center py-5 text-muted">
    <i class="bi bi-megaphone fs-1 d-block mb-3 opacity-25"></i>
    Belum ada pengaduan yang sesuai filter
</div>
<?php endif; ?>

<!-- Pagination -->
<?php if ($pages > 1): ?>
<nav class="mt-4"><ul class="pagination justify-content-center">
<?php for ($i = 1; $i <= $pages; $i++): ?>
<li class="page-item <?= $i === $page ? 'active' : '' ?>">
    <a class="page-link" href="?page=<?= $i ?>&q=<?= urlencode($search) ?>&status=<?= $filterStatus ?>"><?= $i ?></a>
</li>
<?php endfor; ?>
</ul></nav>
<?php endif; ?>

<?php elseif ($action === 'tambah'): ?>
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header py-3 px-4"><i class="bi bi-megaphone me-2 text-success"></i>Form Pengaduan Masyarakat</div>
            <div class="card-body p-4">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="tambah">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Nama Pelapor <span class="text-danger">*</span></label>
                            <input type="text" name="pelapor_nama" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">No. HP / WhatsApp</label>
                            <input type="text" name="pelapor_hp" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">NIK (Opsional)</label>
                            <input type="text" name="pelapor_nik" class="form-control" maxlength="16">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email (Opsional)</label>
                            <input type="email" name="pelapor_email" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Kategori Pengaduan <span class="text-danger">*</span></label>
                            <select name="kategori" class="form-select" required>
                                <?php foreach (['infrastruktur' => 'Infrastruktur', 'keamanan' => 'Keamanan & Ketertiban', 'kebersihan' => 'Kebersihan & Lingkungan', 'sosial' => 'Sosial & Kesejahteraan', 'administrasi' => 'Pelayanan Administrasi', 'lainnya' => 'Lainnya'] as $k => $v): ?>
                                <option value="<?= $k ?>"><?= $v ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Lokasi Kejadian</label>
                            <input type="text" name="lokasi" class="form-control" placeholder="RT/RW, nama jalan, dll">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Judul Pengaduan <span class="text-danger">*</span></label>
                            <input type="text" name="judul" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Uraian / Deskripsi <span class="text-danger">*</span></label>
                            <textarea name="uraian" class="form-control" rows="5" required placeholder="Jelaskan secara detail permasalahan yang ingin dilaporkan..."></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Foto Pendukung</label>
                            <input type="file" name="foto" class="form-control" accept="image/*" onchange="previewImage(this,'prevFoto')">
                            <img id="prevFoto" style="display:none;width:100px;margin-top:8px" class="rounded">
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="publik" id="cbPublik" checked>
                                <label class="form-check-label" for="cbPublik">Tampilkan di portal publik</label>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-send me-1"></i>Kirim Pengaduan</button>
                        <a href="?" class="btn btn-outline-secondary px-4">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php elseif ($action === 'detail' && $detailData): ?>
<div class="mb-3">
    <a href="?" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
</div>
<div class="row g-4">
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header py-3 px-4 d-flex justify-content-between align-items-center">
                <span><i class="bi bi-megaphone me-2 text-success"></i><?= sanitize($detailData['judul']) ?></span>
                <?= statusBadge($detailData['status']) ?>
            </div>
            <div class="card-body p-4">
                <div class="row g-3 mb-3">
                    <div class="col-md-3">
                        <div class="small text-muted">No. Tiket</div>
                        <code><?= sanitize($detailData['no_tiket']) ?></code>
                    </div>
                    <div class="col-md-3">
                        <div class="small text-muted">Kategori</div>
                        <span class="badge bg-secondary"><?= ucfirst($detailData['kategori']) ?></span>
                    </div>
                    <div class="col-md-3">
                        <div class="small text-muted">Prioritas</div>
                        <span class="badge bg-<?= $detailData['prioritas'] === 'darurat' ? 'danger' : ($detailData['prioritas'] === 'tinggi' ? 'warning text-dark' : 'info') ?>"><?= ucfirst($detailData['prioritas']) ?></span>
                    </div>
                    <div class="col-md-3">
                        <div class="small text-muted">Tanggal</div>
                        <div class="small"><?= formatTanggal($detailData['tgl_masuk']) ?></div>
                    </div>
                </div>
                <div class="mb-3">
                    <div class="small text-muted mb-1">Uraian</div>
                    <p><?= nl2br(sanitize($detailData['uraian'])) ?></p>
                </div>
                <?php if ($detailData['foto']): ?>
                <img src="<?= UPLOAD_URL . $detailData['foto'] ?>" class="img-thumbnail" style="max-width:300px">
                <?php endif; ?>
            </div>
        </div>

        <!-- Timeline Tindak Lanjut -->
        <div class="card">
            <div class="card-header py-3 px-4"><i class="bi bi-clock-history me-2 text-success"></i>Riwayat Tindak Lanjut</div>
            <div class="card-body p-4">
                <?php if (empty($tindakLanjutList)): ?>
                <p class="text-muted small text-center py-2">Belum ada tindak lanjut</p>
                <?php else: ?>
                <div class="timeline">
                    <?php foreach ($tindakLanjutList as $tl): ?>
                    <div class="d-flex gap-3 mb-4">
                        <div style="width:36px;height:36px;border-radius:50%;background:#e8f5ee;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                            <i class="bi bi-person-fill text-success small"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between">
                                <strong class="small"><?= sanitize($tl['petugas'] ?? 'Petugas') ?></strong>
                                <small class="text-muted"><?= formatTanggal($tl['tgl_tindak']) ?></small>
                            </div>
                            <div class="small mt-1"><?= nl2br(sanitize($tl['keterangan'])) ?></div>
                            <?= statusBadge($tl['status_baru']) ?>
                            <?php if ($tl['foto']): ?>
                            <img src="<?= UPLOAD_URL . $tl['foto'] ?>" class="img-thumbnail mt-2" style="max-width:150px">
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <!-- Info Pelapor -->
        <div class="card mb-4">
            <div class="card-header py-3 px-4"><i class="bi bi-person me-2 text-success"></i>Info Pelapor</div>
            <div class="card-body p-3">
                <table class="table table-sm table-borderless mb-0">
                    <tr><td class="text-muted small">Nama</td><td><?= sanitize($detailData['pelapor_nama']) ?></td></tr>
                    <tr><td class="text-muted small">HP</td><td><?= sanitize($detailData['pelapor_hp'] ?? '-') ?></td></tr>
                    <tr><td class="text-muted small">Email</td><td><?= sanitize($detailData['pelapor_email'] ?? '-') ?></td></tr>
                    <tr><td class="text-muted small">NIK</td><td><?= sanitize($detailData['pelapor_nik'] ?? '-') ?></td></tr>
                    <tr><td class="text-muted small">Lokasi</td><td><?= sanitize($detailData['lokasi'] ?? '-') ?></td></tr>
                </table>
            </div>
        </div>

        <!-- Petugas Penanganan -->
        <?php if (Auth::isAdmin() || Auth::user()['role'] === 'petugas'): ?>
        <div class="card">
            <div class="card-header py-3 px-4"><i class="bi bi-person-badge me-2 text-success"></i>Tambah Tindak Lanjut</div>
            <div class="card-body p-3">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="tindak">
                    <input type="hidden" name="pengaduan_id" value="<?= $detailData['id'] ?>">
                    <div class="mb-3">
                        <label class="form-label small">Update Status</label>
                        <select name="status_baru" class="form-select form-select-sm">
                            <option value="masuk">Masuk</option>
                            <option value="diproses">Diproses</option>
                            <option value="selesai">Selesai</option>
                            <option value="ditutup">Ditutup</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Prioritas</label>
                        <select name="prioritas" class="form-select form-select-sm">
                            <option value="rendah">Rendah</option>
                            <option value="sedang" selected>Sedang</option>
                            <option value="tinggi">Tinggi</option>
                            <option value="darurat">Darurat</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Assign Petugas</label>
                        <select name="petugas_id" class="form-select form-select-sm">
                            <option value="">-- Pilih --</option>
                            <?php foreach ($petugas as $pt): ?>
                            <option value="<?= $pt['id'] ?>" <?= $detailData['petugas_id'] == $pt['id'] ? 'selected' : '' ?>><?= sanitize($pt['nama_lengkap']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Keterangan</label>
                        <textarea name="keterangan" class="form-control form-control-sm" rows="3" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small">Foto Dokumentasi</label>
                        <input type="file" name="foto" class="form-control form-control-sm" accept="image/*">
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100">
                        <i class="bi bi-send me-1"></i>Simpan Tindak Lanjut
                    </button>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
