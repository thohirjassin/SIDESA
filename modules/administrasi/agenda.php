<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
Auth::check();

$pageTitle  = 'Agenda Kegiatan';
$activePage = 'agenda';
$action     = $_GET['action'] ?? 'list';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'tambah' || $action === 'edit') {
        $foto = uploadFile('foto', 'agenda');
        $data = [
            'judul'             => sanitize($_POST['judul']),
            'jenis'             => sanitize($_POST['jenis']),
            'deskripsi'         => sanitize($_POST['deskripsi']),
            'tgl_mulai'         => $_POST['tgl_mulai'],
            'tgl_selesai'       => $_POST['tgl_selesai'] ?: null,
            'lokasi'            => sanitize($_POST['lokasi']),
            'penanggung_jawab'  => sanitize($_POST['penanggung_jawab']),
            'peserta'           => sanitize($_POST['peserta']),
            'status'            => sanitize($_POST['status']),
            'created_by'        => Auth::user()['id'],
        ];
        if ($foto && !isset($foto['error'])) $data['foto'] = $foto;
        if ($action === 'tambah') {
            db()->insert('agenda_kegiatan', $data);
            flash('Agenda kegiatan berhasil ditambahkan!');
        } else {
            db()->update('agenda_kegiatan', $data, 'id = ?', [(int)$_POST['id']]);
            flash('Agenda kegiatan berhasil diperbarui!');
        }
        redirect(APP_URL . '/modules/administrasi/agenda.php');
    } elseif ($action === 'hapus') {
        db()->delete('agenda_kegiatan', 'id = ?', [(int)$_POST['id']]);
        flash('Agenda dihapus!', 'warning');
        redirect(APP_URL . '/modules/administrasi/agenda.php');
    } elseif ($action === 'notulensi') {
        $id = (int)$_POST['id'];
        db()->update('agenda_kegiatan', [
            'notulensi' => sanitize($_POST['notulensi']),
            'status'    => 'selesai',
        ], 'id = ?', [$id]);
        flash('Notulensi berhasil disimpan!');
        redirect(APP_URL . '/modules/administrasi/agenda.php');
    }
}

$view = sanitize($_GET['view'] ?? 'list');  // list or calendar
$search = sanitize($_GET['q'] ?? '');
$filterJenis = sanitize($_GET['jenis'] ?? '');
$filterStatus = sanitize($_GET['status'] ?? '');
$bulan = (int)($_GET['bulan'] ?? date('n'));
$tahun = (int)($_GET['tahun'] ?? date('Y'));

$where  = '1=1';
$params = [];
if ($search)      { $where .= " AND judul LIKE ?"; $params[] = "%$search%"; }
if ($filterJenis) { $where .= " AND jenis = ?"; $params[] = $filterJenis; }
if ($filterStatus){ $where .= " AND status = ?"; $params[] = $filterStatus; }

$agendaList = db()->fetchAll("SELECT * FROM agenda_kegiatan WHERE $where ORDER BY tgl_mulai DESC", $params);

// Upcoming
$upcoming = db()->fetchAll("SELECT * FROM agenda_kegiatan WHERE tgl_mulai >= NOW() AND status != 'batal' ORDER BY tgl_mulai ASC LIMIT 5");

// This month
$bulanIni = db()->fetchAll("SELECT * FROM agenda_kegiatan WHERE MONTH(tgl_mulai) = ? AND YEAR(tgl_mulai) = ? ORDER BY tgl_mulai ASC", [date('n'), date('Y')]);

$editData = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $editData = db()->fetchOne("SELECT * FROM agenda_kegiatan WHERE id = ?", [(int)$_GET['id']]);
}
$detailData = null;
if ($action === 'detail' && isset($_GET['id'])) {
    $detailData = db()->fetchOne("SELECT * FROM agenda_kegiatan WHERE id = ?", [(int)$_GET['id']]);
}

$jenisColors = [
    'rapat'        => '#0891b2',
    'musyawarah'   => '#1a6b4a',
    'perayaan'     => '#f59e0b',
    'pelatihan'    => '#8b5cf6',
    'lainnya'      => '#6b7280',
];

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="mb-0"><i class="bi bi-calendar-event me-2 text-success"></i>Agenda Kegiatan Desa</h5>
    <?php if (Auth::isAdmin() || Auth::user()['role'] === 'petugas'): ?>
    <a href="?action=tambah" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-circle me-1"></i>Tambah Agenda
    </a>
    <?php endif; ?>
</div>

<?php if ($action === 'list'): ?>

<!-- Upcoming Events Banner -->
<?php if (!empty($upcoming)): ?>
<div class="card mb-4" style="border-left: 4px solid #1a6b4a">
    <div class="card-body py-3 px-4">
        <div class="small fw-600 text-success mb-2"><i class="bi bi-lightning-fill me-1"></i>Agenda Mendatang</div>
        <div class="d-flex gap-3 flex-wrap">
            <?php foreach ($upcoming as $u): ?>
            <div style="background:#e8f5ee;border-radius:8px;padding:8px 14px;cursor:pointer" onclick="window.location.href='?action=detail&id=<?= $u['id'] ?>'">
                <div class="small fw-600"><?= sanitize($u['judul']) ?></div>
                <div style="font-size:11px;color:#6a8f74">
                    <i class="bi bi-calendar3 me-1"></i><?= formatTanggal($u['tgl_mulai']) ?>
                    &nbsp;·&nbsp;<i class="bi bi-geo-alt me-1"></i><?= sanitize($u['lokasi'] ?? '-') ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Filter -->
<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari judul agenda..." value="<?= $search ?>">
            </div>
            <div class="col-md-2">
                <select name="jenis" class="form-select form-select-sm">
                    <option value="">Semua Jenis</option>
                    <?php foreach (['rapat','musyawarah','perayaan','pelatihan','lainnya'] as $j): ?>
                    <option value="<?= $j ?>" <?= $filterJenis === $j ? 'selected' : '' ?>><?= ucfirst($j) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <?php foreach (['akan_datang','berlangsung','selesai','batal'] as $s): ?>
                    <option value="<?= $s ?>" <?= $filterStatus === $s ? 'selected' : '' ?>><?= ucfirst(str_replace('_',' ',$s)) ?></option>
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

<div class="row g-4">
    <!-- Main List -->
    <div class="col-md-8">
        <?php foreach ($agendaList as $ag):
            $jColor = $jenisColors[$ag['jenis']] ?? '#666';
            $isUpcoming = strtotime($ag['tgl_mulai']) > time();
            $isPast = $ag['status'] === 'selesai';
        ?>
        <div class="card mb-3" style="border-left:4px solid <?= $jColor ?>">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start">
                    <div class="flex-grow-1">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="badge" style="background:<?= $jColor ?>"><?= ucfirst($ag['jenis']) ?></span>
                            <?= statusBadge($ag['status']) ?>
                            <?php if ($isUpcoming && $ag['status'] !== 'batal'): ?>
                            <span class="badge bg-warning text-dark"><i class="bi bi-alarm me-1"></i>Mendatang</span>
                            <?php endif; ?>
                        </div>
                        <h6 class="mb-1 fw-600"><?= sanitize($ag['judul']) ?></h6>
                        <p class="small text-muted mb-2"><?= sanitize(substr($ag['deskripsi'] ?? '', 0, 120)) ?></p>
                        <div class="d-flex gap-3 small text-muted flex-wrap">
                            <span><i class="bi bi-calendar3 me-1"></i><?= formatTanggal($ag['tgl_mulai']) ?></span>
                            <?php if ($ag['tgl_selesai'] && $ag['tgl_selesai'] !== $ag['tgl_mulai']): ?>
                            <span>— <?= formatTanggal($ag['tgl_selesai']) ?></span>
                            <?php endif; ?>
                            <span><i class="bi bi-geo-alt me-1"></i><?= sanitize($ag['lokasi'] ?? '-') ?></span>
                            <span><i class="bi bi-person me-1"></i><?= sanitize($ag['penanggung_jawab'] ?? '-') ?></span>
                        </div>
                    </div>
                    <div class="d-flex flex-column gap-1 ms-3">
                        <a href="?action=detail&id=<?= $ag['id'] ?>" class="btn btn-xs btn-outline-primary">
                            <i class="bi bi-eye"></i>
                        </a>
                        <?php if (Auth::isAdmin() || Auth::user()['role'] === 'petugas'): ?>
                        <a href="?action=edit&id=<?= $ag['id'] ?>" class="btn btn-xs btn-outline-warning">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <form method="POST">
                            <input type="hidden" name="action" value="hapus">
                            <input type="hidden" name="id" value="<?= $ag['id'] ?>">
                            <button class="btn btn-xs btn-outline-danger" data-confirm="Hapus agenda ini?"><i class="bi bi-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php if (empty($agendaList)): ?>
        <div class="text-center py-5 text-muted">
            <i class="bi bi-calendar-x fs-1 d-block mb-3 opacity-25"></i>
            <p>Belum ada agenda kegiatan</p>
        </div>
        <?php endif; ?>
    </div>

    <!-- Mini Calendar & This Month -->
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header py-3 px-4">
                <i class="bi bi-calendar3 me-2 text-success"></i>Kegiatan Bulan Ini
                <span class="float-end small text-muted"><?= date('F Y') ?></span>
            </div>
            <div class="list-group list-group-flush">
                <?php if (empty($bulanIni)): ?>
                <div class="list-group-item text-muted small py-3 text-center">Tidak ada kegiatan bulan ini</div>
                <?php endif; ?>
                <?php foreach ($bulanIni as $b): $jc = $jenisColors[$b['jenis']] ?? '#666'; ?>
                <a href="?action=detail&id=<?= $b['id'] ?>" class="list-group-item list-group-item-action py-2 px-3">
                    <div class="d-flex align-items-center gap-2">
                        <div style="width:36px;height:36px;border-radius:8px;background:<?= $jc ?>20;display:flex;flex-direction:column;align-items:center;justify-content:center;flex-shrink:0">
                            <div style="font-size:14px;font-weight:700;color:<?= $jc ?>"><?= date('d', strtotime($b['tgl_mulai'])) ?></div>
                        </div>
                        <div>
                            <div class="small fw-500"><?= sanitize($b['judul']) ?></div>
                            <small class="text-muted" style="font-size:11px"><?= ucfirst($b['jenis']) ?> · <?= sanitize($b['lokasi'] ?? '-') ?></small>
                        </div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Ringkasan per Jenis -->
        <div class="card">
            <div class="card-header py-3 px-4"><i class="bi bi-pie-chart me-2 text-success"></i>Ringkasan Kegiatan</div>
            <div class="card-body p-3">
                <?php
                $jenisStats = db()->fetchAll("SELECT jenis, COUNT(*) total FROM agenda_kegiatan GROUP BY jenis ORDER BY total DESC");
                foreach ($jenisStats as $js):
                    $jc = $jenisColors[$js['jenis']] ?? '#666';
                    $maxVal = max(array_column($jenisStats, 'total'));
                    $pct = $maxVal > 0 ? ($js['total'] / $maxVal) * 100 : 0;
                ?>
                <div class="mb-2">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="small"><?= ucfirst($js['jenis']) ?></span>
                        <span class="small fw-600"><?= $js['total'] ?></span>
                    </div>
                    <div class="progress" style="height:6px">
                        <div class="progress-bar" style="width:<?= $pct ?>%;background:<?= $jc ?>"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php elseif ($action === 'detail' && $detailData): ?>
<div class="mb-3">
    <a href="?" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
    <?php if (Auth::isAdmin() || Auth::user()['role'] === 'petugas'): ?>
    <a href="?action=edit&id=<?= $detailData['id'] ?>" class="btn btn-warning btn-sm ms-2">
        <i class="bi bi-pencil me-1"></i>Edit
    </a>
    <?php endif; ?>
</div>
<div class="row g-4">
    <div class="col-md-8">
        <div class="card">
            <?php if ($detailData['foto']): ?>
            <img src="<?= UPLOAD_URL . $detailData['foto'] ?>" class="card-img-top" style="height:250px;object-fit:cover">
            <?php endif; ?>
            <div class="card-body p-4">
                <div class="d-flex gap-2 mb-3">
                    <span class="badge" style="background:<?= $jenisColors[$detailData['jenis']] ?? '#666' ?>"><?= ucfirst($detailData['jenis']) ?></span>
                    <?= statusBadge($detailData['status']) ?>
                </div>
                <h4 class="mb-3"><?= sanitize($detailData['judul']) ?></h4>
                <div class="row g-3 mb-4">
                    <div class="col-md-6"><div class="small text-muted">Tanggal Mulai</div><div><?= formatTanggal($detailData['tgl_mulai']) ?></div></div>
                    <?php if ($detailData['tgl_selesai']): ?>
                    <div class="col-md-6"><div class="small text-muted">Tanggal Selesai</div><div><?= formatTanggal($detailData['tgl_selesai']) ?></div></div>
                    <?php endif; ?>
                    <div class="col-md-6"><div class="small text-muted">Lokasi</div><div><?= sanitize($detailData['lokasi'] ?? '-') ?></div></div>
                    <div class="col-md-6"><div class="small text-muted">Penanggung Jawab</div><div><?= sanitize($detailData['penanggung_jawab'] ?? '-') ?></div></div>
                    <?php if ($detailData['peserta']): ?>
                    <div class="col-12"><div class="small text-muted">Peserta</div><div><?= sanitize($detailData['peserta']) ?></div></div>
                    <?php endif; ?>
                </div>
                <?php if ($detailData['deskripsi']): ?>
                <div class="mb-4">
                    <div class="small text-muted mb-1">Deskripsi</div>
                    <p><?= nl2br(sanitize($detailData['deskripsi'])) ?></p>
                </div>
                <?php endif; ?>
                <!-- Notulensi -->
                <?php if ($detailData['notulensi']): ?>
                <div class="p-3 rounded mb-3" style="background:#e8f5ee">
                    <div class="small fw-600 text-success mb-1"><i class="bi bi-journal-text me-1"></i>Notulensi Kegiatan</div>
                    <p class="small mb-0"><?= nl2br(sanitize($detailData['notulensi'])) ?></p>
                </div>
                <?php endif; ?>
                <?php if ((Auth::isAdmin() || Auth::user()['role'] === 'petugas') && $detailData['status'] === 'selesai' && !$detailData['notulensi']): ?>
                <form method="POST" class="mt-3">
                    <input type="hidden" name="action" value="notulensi">
                    <input type="hidden" name="id" value="<?= $detailData['id'] ?>">
                    <label class="form-label small fw-500">Input Notulensi Kegiatan</label>
                    <textarea name="notulensi" class="form-control form-control-sm mb-2" rows="4" placeholder="Tuliskan ringkasan hasil kegiatan..."></textarea>
                    <button type="submit" class="btn btn-success btn-sm">
                        <i class="bi bi-journal-check me-1"></i>Simpan Notulensi
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-header py-3 px-4"><i class="bi bi-info-circle me-2 text-success"></i>Info Cepat</div>
            <div class="card-body p-3">
                <?php
                $now = time();
                $start = strtotime($detailData['tgl_mulai']);
                $diff = $start - $now;
                $days = abs(round($diff / 86400));
                ?>
                <?php if ($diff > 0): ?>
                <div class="text-center py-2 mb-3 rounded" style="background:#e8f5ee">
                    <div style="font-size:28px;font-weight:700;color:#1a6b4a"><?= $days ?></div>
                    <div class="small text-muted">hari lagi</div>
                </div>
                <?php elseif ($detailData['status'] === 'selesai'): ?>
                <div class="text-center py-2 mb-3 rounded" style="background:#dcfce7">
                    <i class="bi bi-check-circle-fill text-success" style="font-size:28px"></i>
                    <div class="small text-muted mt-1">Kegiatan selesai</div>
                </div>
                <?php endif; ?>
                <table class="table table-sm table-borderless mb-0">
                    <tr><td class="text-muted small">Jenis</td><td><?= ucfirst($detailData['jenis']) ?></td></tr>
                    <tr><td class="text-muted small">Status</td><td><?= statusBadge($detailData['status']) ?></td></tr>
                    <tr><td class="text-muted small">Tgl Input</td><td><small><?= formatTanggal($detailData['created_at'] ?? null) ?></small></td></tr>
                </table>
            </div>
        </div>
    </div>
</div>

<?php elseif ($action === 'tambah' || $action === 'edit'): ?>
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header py-3 px-4">
                <i class="bi bi-calendar-plus me-2 text-success"></i>
                <?= $action === 'tambah' ? 'Tambah Agenda Kegiatan' : 'Edit Agenda Kegiatan' ?>
            </div>
            <div class="card-body p-4">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="<?= $action ?>">
                    <?php if ($editData): ?><input type="hidden" name="id" value="<?= $editData['id'] ?>"><?php endif; ?>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Judul Kegiatan <span class="text-danger">*</span></label>
                            <input type="text" name="judul" class="form-control" required value="<?= sanitize($editData['judul'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Jenis Kegiatan</label>
                            <select name="jenis" class="form-select">
                                <?php foreach (['rapat','musyawarah','perayaan','pelatihan','lainnya'] as $j): ?>
                                <option value="<?= $j ?>" <?= ($editData['jenis'] ?? '') === $j ? 'selected' : '' ?>><?= ucfirst($j) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Deskripsi</label>
                            <textarea name="deskripsi" class="form-control" rows="3"><?= sanitize($editData['deskripsi'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Tanggal & Waktu Mulai <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="tgl_mulai" class="form-control" required value="<?= $editData ? date('Y-m-d\TH:i', strtotime($editData['tgl_mulai'])) : '' ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Tanggal & Waktu Selesai</label>
                            <input type="datetime-local" name="tgl_selesai" class="form-control" value="<?= $editData && $editData['tgl_selesai'] ? date('Y-m-d\TH:i', strtotime($editData['tgl_selesai'])) : '' ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Lokasi</label>
                            <input type="text" name="lokasi" class="form-control" placeholder="Balai Desa, dll" value="<?= sanitize($editData['lokasi'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Penanggung Jawab</label>
                            <input type="text" name="penanggung_jawab" class="form-control" value="<?= sanitize($editData['penanggung_jawab'] ?? '') ?>">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Peserta / Undangan</label>
                            <input type="text" name="peserta" class="form-control" placeholder="Seluruh warga, Perangkat desa, dll" value="<?= sanitize($editData['peserta'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <?php foreach (['akan_datang','berlangsung','selesai','batal'] as $s): ?>
                                <option value="<?= $s ?>" <?= ($editData['status'] ?? 'akan_datang') === $s ? 'selected' : '' ?>><?= ucfirst(str_replace('_',' ',$s)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Foto Kegiatan</label>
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
