<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
Auth::check();

$pageTitle  = 'Tracking Layanan';
$activePage = 'tracking';

$noTiket = sanitize($_GET['tiket'] ?? '');
$noPermohonan = sanitize($_GET['surat'] ?? '');
$hasil = null;
$jenis = null;

if ($noTiket) {
    $hasil = db()->fetchOne("SELECT pg.*, u.nama_lengkap as petugas_nama FROM pengaduan pg LEFT JOIN users u ON pg.petugas_id = u.id WHERE pg.no_tiket = ?", [$noTiket]);
    if ($hasil) {
        $jenis = 'pengaduan';
        $tindakLanjut = db()->fetchAll("SELECT tl.*, u.nama_lengkap as petugas FROM tindak_lanjut_pengaduan tl LEFT JOIN users u ON tl.petugas_id = u.id WHERE tl.pengaduan_id = ? ORDER BY tl.tgl_tindak ASC", [$hasil['id']]);
    }
}
if ($noPermohonan) {
    $hasil = db()->fetchOne("SELECT ps.*, js.nama as jenis_nama, u.nama_lengkap as petugas_nama FROM permohonan_surat ps LEFT JOIN jenis_surat js ON ps.jenis_surat_id = js.id LEFT JOIN users u ON ps.petugas_id = u.id WHERE ps.no_permohonan = ?", [$noPermohonan]);
    if ($hasil) $jenis = 'surat';
}

// Recent layanan for current user
$recentSurat = db()->fetchAll("SELECT ps.*, js.nama as jenis_nama FROM permohonan_surat ps LEFT JOIN jenis_surat js ON ps.jenis_surat_id = js.id ORDER BY ps.tgl_permohonan DESC LIMIT 10");
$recentPengaduan = db()->fetchAll("SELECT * FROM pengaduan ORDER BY tgl_masuk DESC LIMIT 10");

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="mb-0"><i class="bi bi-search me-2 text-success"></i>Tracking Status Layanan</h5>
</div>

<!-- Search Box -->
<div class="card mb-4">
    <div class="card-body p-4">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-500">Cek Status Pengaduan</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-megaphone"></i></span>
                    <input type="text" id="inputTiket" class="form-control" placeholder="No. Tiket (TKT-2025-XXXX)" value="<?= $noTiket ?>">
                    <button class="btn btn-primary" onclick="window.location.href='?tiket='+document.getElementById('inputTiket').value">
                        <i class="bi bi-search me-1"></i>Cari
                    </button>
                </div>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-500">Cek Status Permohonan Surat</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                    <input type="text" id="inputSurat" class="form-control" placeholder="No. Permohonan (SRT-2025-XXXX)" value="<?= $noPermohonan ?>">
                    <button class="btn btn-success" onclick="window.location.href='?surat='+document.getElementById('inputSurat').value">
                        <i class="bi bi-search me-1"></i>Cari
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Hasil Pencarian -->
<?php if ($hasil && $jenis === 'pengaduan'): ?>
<div class="card mb-4 border-success">
    <div class="card-header py-3 px-4 bg-success text-white d-flex justify-content-between">
        <span><i class="bi bi-check-circle me-2"></i>Detail Pengaduan Ditemukan</span>
        <?= statusBadge($hasil['status']) ?>
    </div>
    <div class="card-body p-4">
        <div class="row g-3 mb-4">
            <div class="col-md-3"><div class="small text-muted">No. Tiket</div><code><?= sanitize($hasil['no_tiket']) ?></code></div>
            <div class="col-md-3"><div class="small text-muted">Pelapor</div><div><?= sanitize($hasil['pelapor_nama']) ?></div></div>
            <div class="col-md-3"><div class="small text-muted">Kategori</div><span class="badge bg-secondary"><?= ucfirst($hasil['kategori']) ?></span></div>
            <div class="col-md-3"><div class="small text-muted">Prioritas</div><span class="badge bg-warning text-dark"><?= ucfirst($hasil['prioritas']) ?></span></div>
            <div class="col-12"><div class="small text-muted">Judul</div><div class="fw-500"><?= sanitize($hasil['judul']) ?></div></div>
            <div class="col-12"><div class="small text-muted">Lokasi</div><div><?= sanitize($hasil['lokasi'] ?? '-') ?></div></div>
            <div class="col-md-6"><div class="small text-muted">Tgl Masuk</div><div><?= formatTanggal($hasil['tgl_masuk']) ?></div></div>
            <div class="col-md-6"><div class="small text-muted">Petugas</div><div><?= sanitize($hasil['petugas_nama'] ?? 'Belum ditugaskan') ?></div></div>
        </div>

        <!-- Timeline Progress -->
        <div class="mb-4">
            <div class="fw-500 mb-3">Progres Penanganan</div>
            <?php
            $steps = ['masuk' => 0, 'diproses' => 1, 'selesai' => 2];
            $currentStep = $steps[$hasil['status']] ?? 0;
            $stepLabels = ['Pengaduan Masuk', 'Sedang Diproses', 'Selesai Ditangani'];
            $stepIcons  = ['bi-inbox', 'bi-gear', 'bi-check-circle'];
            ?>
            <div class="d-flex justify-content-between position-relative">
                <div style="position:absolute;top:20px;left:40px;right:40px;height:2px;background:#e8f0e9;z-index:0">
                    <div style="width:<?= ($currentStep / 2) * 100 ?>%;height:100%;background:#1a6b4a;transition:.5s"></div>
                </div>
                <?php foreach ($stepLabels as $si => $sl): ?>
                <div class="text-center position-relative" style="z-index:1">
                    <div style="width:40px;height:40px;border-radius:50%;background:<?= $si <= $currentStep ? '#1a6b4a' : '#e8f0e9' ?>;color:<?= $si <= $currentStep ? '#fff' : '#9ca3af' ?>;display:flex;align-items:center;justify-content:center;margin:0 auto">
                        <i class="bi <?= $stepIcons[$si] ?>"></i>
                    </div>
                    <div style="font-size:12px;margin-top:6px;color:<?= $si <= $currentStep ? '#0f4a32' : '#9ca3af' ?>;font-weight:<?= $si <= $currentStep ? '600' : '400' ?>"><?= $sl ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Riwayat Tindak Lanjut -->
        <?php if (!empty($tindakLanjut)): ?>
        <div class="fw-500 mb-3">Riwayat Tindak Lanjut</div>
        <?php foreach ($tindakLanjut as $tl): ?>
        <div class="d-flex gap-3 mb-3 p-3 rounded" style="background:#f8faf9">
            <div style="width:32px;height:32px;border-radius:50%;background:#e8f5ee;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                <i class="bi bi-person-fill text-success small"></i>
            </div>
            <div>
                <div class="small fw-500"><?= sanitize($tl['petugas'] ?? 'Petugas') ?> <small class="text-muted ms-2"><?= formatTanggal($tl['tgl_tindak']) ?></small></div>
                <div class="small mt-1"><?= nl2br(sanitize($tl['keterangan'])) ?></div>
                <?= statusBadge($tl['status_baru']) ?>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php elseif ($hasil && $jenis === 'surat'): ?>
<div class="card mb-4 border-success">
    <div class="card-header py-3 px-4 bg-success text-white d-flex justify-content-between">
        <span><i class="bi bi-envelope me-2"></i>Detail Permohonan Surat</span>
        <?= statusBadge($hasil['status']) ?>
    </div>
    <div class="card-body p-4">
        <div class="row g-3">
            <div class="col-md-4"><div class="small text-muted">No. Permohonan</div><code><?= sanitize($hasil['no_permohonan']) ?></code></div>
            <div class="col-md-4"><div class="small text-muted">Jenis Surat</div><div class="fw-500"><?= sanitize($hasil['jenis_nama'] ?? '-') ?></div></div>
            <div class="col-md-4"><div class="small text-muted">Pemohon</div><div><?= sanitize($hasil['pemohon_nama']) ?></div></div>
            <div class="col-md-4"><div class="small text-muted">Tgl Permohonan</div><div><?= formatTanggal($hasil['tgl_permohonan']) ?></div></div>
            <div class="col-md-4"><div class="small text-muted">Petugas</div><div><?= sanitize($hasil['petugas_nama'] ?? 'Belum ditugaskan') ?></div></div>
            <div class="col-md-4"><div class="small text-muted">Tgl Selesai</div><div><?= $hasil['tgl_selesai'] ? formatTanggal($hasil['tgl_selesai']) : '-' ?></div></div>
            <?php if ($hasil['catatan']): ?>
            <div class="col-12"><div class="small text-muted">Catatan Petugas</div><div><?= sanitize($hasil['catatan']) ?></div></div>
            <?php endif; ?>
        </div>
        <?php if ($hasil['status'] === 'selesai'): ?>
        <div class="mt-3">
            <a href="<?= APP_URL ?>/api/cetak_surat.php?id=<?= $hasil['id'] ?>" class="btn btn-success" target="_blank">
                <i class="bi bi-printer me-1"></i>Cetak Surat
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php elseif ($noTiket || $noPermohonan): ?>
<div class="alert alert-warning">
    <i class="bi bi-exclamation-triangle me-2"></i>Data tidak ditemukan. Periksa kembali nomor tiket/permohonan Anda.
</div>
<?php endif; ?>

<!-- Tabel Layanan Terbaru -->
<div class="row g-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header py-3 px-4"><i class="bi bi-envelope me-2 text-success"></i>Permohonan Surat Terbaru</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 small">
                        <thead><tr><th>No. Permohonan</th><th>Pemohon</th><th>Jenis</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($recentSurat as $s): ?>
                        <tr style="cursor:pointer" onclick="window.location.href='?surat=<?= urlencode($s['no_permohonan']) ?>'">
                            <td><code><?= sanitize($s['no_permohonan']) ?></code></td>
                            <td><?= sanitize($s['pemohon_nama']) ?></td>
                            <td><?= sanitize($s['jenis_nama'] ?? '-') ?></td>
                            <td><?= statusBadge($s['status']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($recentSurat)): ?><tr><td colspan="4" class="text-center text-muted py-3">Belum ada data</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header py-3 px-4"><i class="bi bi-megaphone me-2 text-success"></i>Pengaduan Terbaru</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 small">
                        <thead><tr><th>No. Tiket</th><th>Judul</th><th>Prioritas</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($recentPengaduan as $pg): ?>
                        <tr style="cursor:pointer" onclick="window.location.href='?tiket=<?= urlencode($pg['no_tiket']) ?>'">
                            <td><code><?= sanitize($pg['no_tiket']) ?></code></td>
                            <td><?= sanitize(substr($pg['judul'], 0, 25)) ?>...</td>
                            <td><span class="badge bg-<?= $pg['prioritas']==='darurat'?'danger':($pg['prioritas']==='tinggi'?'warning text-dark':'info') ?>"><?= ucfirst($pg['prioritas']) ?></span></td>
                            <td><?= statusBadge($pg['status']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($recentPengaduan)): ?><tr><td colspan="4" class="text-center text-muted py-3">Belum ada data</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
