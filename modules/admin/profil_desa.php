<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
Auth::role('super_admin', 'admin_desa');

$pageTitle  = 'Profil Desa';
$activePage = 'profil_desa';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $logo   = uploadFile('logo', 'desa', ['jpg','jpeg','png','svg']);
    $banner = uploadFile('banner', 'desa', ['jpg','jpeg','png']);
    $data = [
        'nama_desa'       => sanitize($_POST['nama_desa']),
        'kode_desa'       => sanitize($_POST['kode_desa']),
        'kecamatan'       => sanitize($_POST['kecamatan']),
        'kabupaten'       => sanitize($_POST['kabupaten']),
        'provinsi'        => sanitize($_POST['provinsi']),
        'kepala_desa'     => sanitize($_POST['kepala_desa']),
        'sekretaris_desa' => sanitize($_POST['sekretaris_desa']),
        'alamat'          => sanitize($_POST['alamat']),
        'telepon'         => sanitize($_POST['telepon']),
        'email'           => sanitize($_POST['email']),
        'website'         => sanitize($_POST['website']),
        'koordinat_lat'   => (float)$_POST['koordinat_lat'],
        'koordinat_lng'   => (float)$_POST['koordinat_lng'],
        'zoom_peta'       => (int)$_POST['zoom_peta'],
        'tahun_berdiri'   => (int)$_POST['tahun_berdiri'],
        'luas_wilayah'    => (float)$_POST['luas_wilayah'],
        'jumlah_dusun'    => (int)$_POST['jumlah_dusun'],
        'about'           => sanitize($_POST['about']),
        'visi'            => sanitize($_POST['visi']),
        'misi'            => sanitize($_POST['misi']),
    ];
    if ($logo   && !isset($logo['error']))   $data['logo']   = $logo;
    if ($banner && !isset($banner['error'])) $data['banner'] = $banner;

    $exist = db()->fetchOne("SELECT id FROM pengaturan_desa LIMIT 1");
    if ($exist) {
        db()->update('pengaturan_desa', $data, 'id = ?', [$exist['id']]);
    } else {
        db()->insert('pengaturan_desa', $data);
    }
    flash('Profil desa berhasil diperbarui!');
    redirect(APP_URL . '/modules/admin/profil_desa.php');
}

$desa = getDesa();
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="mb-0"><i class="bi bi-gear me-2 text-success"></i>Pengaturan Profil Desa</h5>
</div>

<div class="row g-4">
    <div class="col-md-9">
        <form method="POST" enctype="multipart/form-data">
            <!-- Identitas Desa -->
            <div class="card mb-4">
                <div class="card-header py-3 px-4"><i class="bi bi-building me-2 text-success"></i>Identitas Desa</div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Nama Desa <span class="text-danger">*</span></label>
                            <input type="text" name="nama_desa" class="form-control" required value="<?= sanitize($desa['nama_desa'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Kode Desa</label>
                            <input type="text" name="kode_desa" class="form-control" value="<?= sanitize($desa['kode_desa'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Kecamatan</label>
                            <input type="text" name="kecamatan" class="form-control" value="<?= sanitize($desa['kecamatan'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Kabupaten / Kota</label>
                            <input type="text" name="kabupaten" class="form-control" value="<?= sanitize($desa['kabupaten'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Provinsi</label>
                            <input type="text" name="provinsi" class="form-control" value="<?= sanitize($desa['provinsi'] ?? '') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Alamat Kantor Desa</label>
                            <input type="text" name="alamat" class="form-control" value="<?= sanitize($desa['alamat'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Telepon</label>
                            <input type="text" name="telepon" class="form-control" value="<?= sanitize($desa['telepon'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" value="<?= sanitize($desa['email'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Website</label>
                            <input type="text" name="website" class="form-control" value="<?= sanitize($desa['website'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tahun Berdiri</label>
                            <input type="number" name="tahun_berdiri" class="form-control" value="<?= $desa['tahun_berdiri'] ?? '' ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Luas Wilayah (Ha)</label>
                            <input type="number" name="luas_wilayah" step="0.01" class="form-control" value="<?= $desa['luas_wilayah'] ?? '' ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Jumlah Dusun</label>
                            <input type="number" name="jumlah_dusun" class="form-control" value="<?= $desa['jumlah_dusun'] ?? '' ?>">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pejabat -->
            <div class="card mb-4">
                <div class="card-header py-3 px-4"><i class="bi bi-person-badge me-2 text-success"></i>Pejabat Desa</div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Kepala Desa</label>
                            <input type="text" name="kepala_desa" class="form-control" value="<?= sanitize($desa['kepala_desa'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Sekretaris Desa</label>
                            <input type="text" name="sekretaris_desa" class="form-control" value="<?= sanitize($desa['sekretaris_desa'] ?? '') ?>">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Koordinat GIS -->
            <div class="card mb-4">
                <div class="card-header py-3 px-4"><i class="bi bi-map me-2 text-success"></i>Koordinat & Peta</div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Latitude</label>
                            <input type="number" name="koordinat_lat" step="any" class="form-control" value="<?= $desa['koordinat_lat'] ?? -7.5 ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Longitude</label>
                            <input type="number" name="koordinat_lng" step="any" class="form-control" value="<?= $desa['koordinat_lng'] ?? 110.5 ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Zoom Peta (1-20)</label>
                            <input type="number" name="zoom_peta" class="form-control" min="1" max="20" value="<?= $desa['zoom_peta'] ?? 14 ?>">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Konten Portal -->
            <div class="card mb-4">
                <div class="card-header py-3 px-4"><i class="bi bi-file-text me-2 text-success"></i>Konten Portal Publik</div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Tentang Desa</label>
                            <textarea name="about" class="form-control" rows="4"><?= sanitize($desa['about'] ?? '') ?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Visi Desa</label>
                            <textarea name="visi" class="form-control" rows="3"><?= sanitize($desa['visi'] ?? '') ?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Misi Desa</label>
                            <textarea name="misi" class="form-control" rows="3"><?= sanitize($desa['misi'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Logo & Banner -->
            <div class="card mb-4">
                <div class="card-header py-3 px-4"><i class="bi bi-image me-2 text-success"></i>Logo & Banner Desa</div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Logo Desa (JPG/PNG/SVG)</label>
                            <input type="file" name="logo" class="form-control" accept="image/*" onchange="previewImage(this,'prevLogo')">
                            <?php if (!empty($desa['logo'])): ?>
                            <img src="<?= UPLOAD_URL . $desa['logo'] ?>" id="prevLogo" height="80" class="mt-2 rounded" style="display:block">
                            <?php else: ?>
                            <img id="prevLogo" class="mt-2 rounded" style="display:none;height:80px">
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Banner Portal (JPG/PNG)</label>
                            <input type="file" name="banner" class="form-control" accept="image/*" onchange="previewImage(this,'prevBanner')">
                            <?php if (!empty($desa['banner'])): ?>
                            <img src="<?= UPLOAD_URL . $desa['banner'] ?>" id="prevBanner" style="width:100%;max-height:80px;object-fit:cover;display:block;margin-top:8px;border-radius:8px">
                            <?php else: ?>
                            <img id="prevBanner" style="display:none;width:100%;max-height:80px;object-fit:cover;margin-top:8px;border-radius:8px">
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex gap-3">
                <button type="submit" class="btn btn-primary px-5 py-2">
                    <i class="bi bi-save me-2"></i>Simpan Pengaturan
                </button>
                <a href="<?= APP_URL ?>/portal.php" target="_blank" class="btn btn-outline-success px-4 py-2">
                    <i class="bi bi-globe me-1"></i>Lihat Portal
                </a>
            </div>
        </form>
    </div>

    <!-- Sidebar Info -->
    <div class="col-md-3">
        <div class="card mb-4">
            <div class="card-header py-3 px-4"><i class="bi bi-info-circle me-2 text-success"></i>Info Sistem</div>
            <div class="card-body p-3">
                <table class="table table-sm table-borderless mb-0">
                    <tr><td class="text-muted small">Versi App</td><td class="small fw-600">SIDESA v1.0</td></tr>
                    <tr><td class="text-muted small">PHP</td><td class="small"><?= PHP_VERSION ?></td></tr>
                    <tr><td class="text-muted small">Database</td><td class="small">MySQL</td></tr>
                    <tr><td class="text-muted small">Server</td><td class="small"><?= php_uname('s') ?></td></tr>
                </table>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header py-3 px-4"><i class="bi bi-hdd me-2 text-success"></i>Statistik Database</div>
            <div class="card-body p-3">
                <?php
                $dbStats = [
                    'Penduduk'     => db()->fetchOne("SELECT COUNT(*) c FROM penduduk")['c'],
                    'Kartu Keluarga' => db()->fetchOne("SELECT COUNT(*) c FROM kartu_keluarga")['c'],
                    'Permohonan Surat' => db()->fetchOne("SELECT COUNT(*) c FROM permohonan_surat")['c'],
                    'Pengaduan'    => db()->fetchOne("SELECT COUNT(*) c FROM pengaduan")['c'],
                    'Produk BUMDes' => db()->fetchOne("SELECT COUNT(*) c FROM produk_bumdes")['c'],
                    'Transaksi'    => db()->fetchOne("SELECT COUNT(*) c FROM transaksi_bumdes")['c'],
                    'Pengguna'     => db()->fetchOne("SELECT COUNT(*) c FROM users")['c'],
                    'Berita'       => db()->fetchOne("SELECT COUNT(*) c FROM berita_desa")['c'],
                ];
                ?>
                <table class="table table-sm table-borderless mb-0">
                    <?php foreach ($dbStats as $label => $count): ?>
                    <tr>
                        <td class="text-muted small"><?= $label ?></td>
                        <td class="text-end fw-600 small"><?= number_format($count) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header py-3 px-4"><i class="bi bi-link-45deg me-2 text-success"></i>Tautan Cepat</div>
            <div class="card-body p-3">
                <div class="d-grid gap-2">
                    <a href="<?= APP_URL ?>/portal.php" target="_blank" class="btn btn-outline-success btn-sm">
                        <i class="bi bi-globe me-1"></i>Portal Desa
                    </a>
                    <a href="<?= APP_URL ?>/api/laporan.php?type=apbdes&id=1" target="_blank" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-file-earmark-text me-1"></i>Laporan APBDes
                    </a>
                    <a href="<?= APP_URL ?>/modules/kependudukan/statistik.php" class="btn btn-outline-info btn-sm">
                        <i class="bi bi-bar-chart me-1"></i>Statistik Penduduk
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
