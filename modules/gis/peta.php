<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
Auth::check();

$pageTitle  = 'Peta Desa';
$activePage = 'peta';

$desa = getDesa();
$action = $_GET['action'] ?? 'peta';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'tambah_fasilitas') {
            $foto = uploadFile('foto', 'fasilitas');
            db()->insert('fasilitas_desa', [
                'nama'           => sanitize($_POST['nama']),
                'kategori'       => sanitize($_POST['kategori']),
                'alamat'         => sanitize($_POST['alamat']),
                'koordinat_lat'  => (float)$_POST['lat'],
                'koordinat_lng'  => (float)$_POST['lng'],
                'deskripsi'      => sanitize($_POST['deskripsi']),
                'kondisi'        => sanitize($_POST['kondisi']),
                'foto'           => (!isset($foto['error']) && $foto) ? $foto : null,
            ]);
            flash('Fasilitas berhasil ditambahkan!');
            redirect(APP_URL . '/modules/gis/peta.php');
        } elseif ($_POST['action'] === 'tambah_proyek') {
            db()->insert('proyek_pembangunan', [
                'nama'           => sanitize($_POST['nama']),
                'jenis'          => sanitize($_POST['jenis']),
                'lokasi'         => sanitize($_POST['lokasi']),
                'koordinat_lat'  => (float)$_POST['lat'],
                'koordinat_lng'  => (float)$_POST['lng'],
                'anggaran'       => (float)str_replace(['.', ','], ['', '.'], $_POST['anggaran']),
                'sumber_dana'    => sanitize($_POST['sumber_dana']),
                'tgl_mulai'      => $_POST['tgl_mulai'],
                'tgl_selesai'    => $_POST['tgl_selesai'],
                'pelaksana'      => sanitize($_POST['pelaksana']),
                'progres'        => (int)$_POST['progres'],
                'status'         => sanitize($_POST['status']),
            ]);
            flash('Proyek pembangunan berhasil ditambahkan!');
            redirect(APP_URL . '/modules/gis/peta.php');
        }
    }
}

$fasilitas   = db()->fetchAll("SELECT * FROM fasilitas_desa WHERE status='aktif' ORDER BY kategori");
$proyek      = db()->fetchAll("SELECT * FROM proyek_pembangunan ORDER BY tgl_mulai DESC");
$pendudukGeo = db()->fetchAll("SELECT kk.*, COUNT(p.id) as jml_anggota FROM kartu_keluarga kk LEFT JOIN penduduk p ON kk.no_kk = p.no_kk WHERE kk.koordinat_lat IS NOT NULL GROUP BY kk.id LIMIT 100");

$fasIcons = [
    'pendidikan'    => ['icon' => 'bi-book', 'color' => '#0891b2', 'marker' => 'blue'],
    'kesehatan'     => ['icon' => 'bi-heart-pulse', 'color' => '#dc3545', 'marker' => 'red'],
    'pemerintahan'  => ['icon' => 'bi-building', 'color' => '#1a6b4a', 'marker' => 'green'],
    'ibadah'        => ['icon' => 'bi-moon-stars', 'color' => '#8b5cf6', 'marker' => 'violet'],
    'olahraga'      => ['icon' => 'bi-trophy', 'color' => '#f59e0b', 'marker' => 'gold'],
    'perdagangan'   => ['icon' => 'bi-shop', 'color' => '#f0a500', 'marker' => 'orange'],
    'wisata'        => ['icon' => 'bi-geo-alt', 'color' => '#22c55e', 'marker' => 'lightgreen'],
    'infrastruktur' => ['icon' => 'bi-wrench', 'color' => '#6b7280', 'marker' => 'gray'],
    'lainnya'       => ['icon' => 'bi-pin-map', 'color' => '#374151', 'marker' => 'darkgray'],
];

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="mb-0"><i class="bi bi-map me-2 text-success"></i>Peta Desa <?= sanitize($desa['nama_desa'] ?? '') ?></h5>
    <div>
        <?php if (Auth::isAdmin()): ?>
        <button class="btn btn-outline-success btn-sm me-2" data-bs-toggle="modal" data-bs-target="#modalFasilitas">
            <i class="bi bi-plus me-1"></i>Tambah Fasilitas
        </button>
        <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalProyek">
            <i class="bi bi-plus me-1"></i>Tambah Proyek
        </button>
        <?php endif; ?>
    </div>
</div>

<!-- Layer Toggles -->
<div class="card mb-3">
    <div class="card-body py-2 px-4">
        <div class="d-flex gap-3 flex-wrap align-items-center">
            <span class="small fw-500 text-muted">Tampilkan Layer:</span>
            <?php foreach ($fasIcons as $kat => $info): ?>
            <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" id="layer_<?= $kat ?>" checked onchange="toggleLayer('<?= $kat ?>', this.checked)">
                <label class="form-check-label small" for="layer_<?= $kat ?>" style="color:<?= $info['color'] ?>">
                    <i class="bi <?= $info['icon'] ?> me-1"></i><?= ucfirst($kat) ?>
                </label>
            </div>
            <?php endforeach; ?>
            <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" id="layer_proyek" checked onchange="toggleLayer('proyek', this.checked)">
                <label class="form-check-label small" for="layer_proyek" style="color:#dc3545">
                    <i class="bi bi-cone-striped me-1"></i>Proyek
                </label>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Map -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-body p-0">
                <div id="peta-desa" style="height:550px;border-radius:var(--radius)"></div>
            </div>
        </div>
    </div>

    <!-- Fasilitas & Proyek List -->
    <div class="col-md-4">
        <div class="card mb-4" style="max-height:300px;overflow-y:auto">
            <div class="card-header py-2 px-3 sticky-top" style="background:#fff">
                <i class="bi bi-building me-2 text-success"></i>
                <span class="small fw-600">Fasilitas Desa (<?= count($fasilitas) ?>)</span>
            </div>
            <div class="list-group list-group-flush">
                <?php foreach ($fasilitas as $f): ?>
                <button class="list-group-item list-group-item-action py-2 px-3" onclick="focusMap(<?= $f['koordinat_lat'] ?>, <?= $f['koordinat_lng'] ?>)">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi <?= $fasIcons[$f['kategori']]['icon'] ?? 'bi-pin-map' ?>" style="color:<?= $fasIcons[$f['kategori']]['color'] ?? '#666' ?>"></i>
                        <div>
                            <div class="small fw-500"><?= sanitize($f['nama']) ?></div>
                            <small class="text-muted"><?= ucfirst($f['kategori']) ?> · <?= sanitize($f['kondisi']) ?></small>
                        </div>
                    </div>
                </button>
                <?php endforeach; ?>
                <?php if (empty($fasilitas)): ?>
                <div class="list-group-item text-muted small text-center py-3">Belum ada fasilitas</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card" style="max-height:250px;overflow-y:auto">
            <div class="card-header py-2 px-3 sticky-top" style="background:#fff">
                <i class="bi bi-cone-striped me-2 text-danger"></i>
                <span class="small fw-600">Proyek Pembangunan (<?= count($proyek) ?>)</span>
            </div>
            <div class="list-group list-group-flush">
                <?php foreach ($proyek as $p): ?>
                <div class="list-group-item py-2 px-3 <?= $p['koordinat_lat'] ? 'cursor-pointer' : '' ?>" <?= $p['koordinat_lat'] ? "onclick=\"focusMap({$p['koordinat_lat']},{$p['koordinat_lng']})\"" : '' ?>>
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="small fw-500"><?= sanitize($p['nama']) ?></div>
                            <small class="text-muted"><?= formatRupiah($p['anggaran']) ?></small>
                        </div>
                        <div class="text-end">
                            <div class="small fw-600" style="color:<?= $p['progres'] >= 80 ? '#22c55e' : ($p['progres'] >= 50 ? '#f59e0b' : '#dc3545') ?>"><?= $p['progres'] ?>%</div>
                            <small class="badge bg-<?= $p['status']==='selesai'?'success':($p['status']==='berjalan'?'primary':($p['status']==='ditunda'?'danger':'secondary')) ?>"><?= ucfirst($p['status']) ?></small>
                        </div>
                    </div>
                    <div class="progress mt-1" style="height:4px">
                        <div class="progress-bar" style="width:<?= $p['progres'] ?>%;background:<?= $p['progres'] >= 80 ? '#22c55e' : ($p['progres'] >= 50 ? '#f59e0b' : '#dc3545') ?>"></div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php if (empty($proyek)): ?>
                <div class="list-group-item text-muted small text-center py-3">Belum ada proyek</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Statistik GIS -->
<div class="row g-3 mt-2">
    <?php
    $statsByKat = [];
    foreach ($fasilitas as $f) {
        $statsByKat[$f['kategori']] = ($statsByKat[$f['kategori']] ?? 0) + 1;
    }
    ?>
    <?php foreach ($statsByKat as $kat => $jml): ?>
    <div class="col-6 col-md-2">
        <div class="stat-card text-center py-3">
            <i class="bi <?= $fasIcons[$kat]['icon'] ?? 'bi-pin-map' ?>" style="font-size:24px;color:<?= $fasIcons[$kat]['color'] ?? '#666' ?>"></i>
            <div class="stat-value mt-1" style="font-size:20px"><?= $jml ?></div>
            <div class="stat-label"><?= ucfirst($kat) ?></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Modals -->
<div class="modal fade" id="modalFasilitas" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Tambah Fasilitas Desa</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="tambah_fasilitas">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Nama Fasilitas</label>
                            <input type="text" name="nama" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Kategori</label>
                            <select name="kategori" class="form-select">
                                <?php foreach (array_keys($fasIcons) as $k): ?>
                                <option value="<?= $k ?>"><?= ucfirst($k) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Alamat</label>
                            <input type="text" name="alamat" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Latitude</label>
                            <input type="number" name="lat" class="form-control" step="any" value="<?= $desa['koordinat_lat'] ?? -7.5 ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Longitude</label>
                            <input type="number" name="lng" class="form-control" step="any" value="<?= $desa['koordinat_lng'] ?? 110.5 ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Kondisi</label>
                            <select name="kondisi" class="form-select">
                                <option value="baik">Baik</option>
                                <option value="rusak_ringan">Rusak Ringan</option>
                                <option value="rusak_berat">Rusak Berat</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Foto</label>
                            <input type="file" name="foto" class="form-control" accept="image/*">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Deskripsi</label>
                            <textarea name="deskripsi" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 mt-3">Simpan</button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalProyek" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Tambah Proyek Pembangunan</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <form method="POST">
                    <input type="hidden" name="action" value="tambah_proyek">
                    <div class="row g-3">
                        <div class="col-md-8"><label class="form-label">Nama Proyek</label><input type="text" name="nama" class="form-control" required></div>
                        <div class="col-md-4"><label class="form-label">Jenis</label><input type="text" name="jenis" class="form-control" placeholder="Jalan, Irigasi, dll"></div>
                        <div class="col-12"><label class="form-label">Lokasi</label><input type="text" name="lokasi" class="form-control"></div>
                        <div class="col-md-6"><label class="form-label">Latitude</label><input type="number" name="lat" class="form-control" step="any" value="<?= $desa['koordinat_lat'] ?? -7.5 ?>"></div>
                        <div class="col-md-6"><label class="form-label">Longitude</label><input type="number" name="lng" class="form-control" step="any" value="<?= $desa['koordinat_lng'] ?? 110.5 ?>"></div>
                        <div class="col-md-6"><label class="form-label">Anggaran (Rp)</label><input type="number" name="anggaran" class="form-control" min="0"></div>
                        <div class="col-md-6"><label class="form-label">Sumber Dana</label><input type="text" name="sumber_dana" class="form-control" placeholder="Dana Desa, APBD, dll"></div>
                        <div class="col-md-6"><label class="form-label">Tgl Mulai</label><input type="date" name="tgl_mulai" class="form-control"></div>
                        <div class="col-md-6"><label class="form-label">Tgl Selesai</label><input type="date" name="tgl_selesai" class="form-control"></div>
                        <div class="col-md-8"><label class="form-label">Pelaksana</label><input type="text" name="pelaksana" class="form-control"></div>
                        <div class="col-md-4">
                            <label class="form-label">Progres (%)</label>
                            <input type="number" name="progres" class="form-control" min="0" max="100" value="0">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="perencanaan">Perencanaan</option>
                                <option value="berjalan">Berjalan</option>
                                <option value="selesai">Selesai</option>
                                <option value="ditunda">Ditunda</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 mt-3">Simpan</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
$fasJson    = json_encode($fasilitas);
$proyekJson = json_encode($proyek);
$desaLat    = $desa['koordinat_lat'] ?? -7.5;
$desaLng    = $desa['koordinat_lng'] ?? 110.5;
$zoom       = $desa['zoom_peta'] ?? 14;

$iconColors = json_encode(array_map(fn($v) => $v['color'], $fasIcons));

$extraHead = '<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">';
$extraScript = '
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
var map = L.map("peta-desa").setView([' . $desaLat . ', ' . $desaLng . '], ' . $zoom . ');
L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
    attribution: "© OpenStreetMap contributors"
}).addTo(map);

var layers = {};
var fasData = ' . $fasJson . ';
var proyekData = ' . $proyekJson . ';
var iconMap = {
    "pendidikan": "🏫", "kesehatan": "🏥", "pemerintahan": "🏛️",
    "ibadah": "🕌", "olahraga": "⚽", "perdagangan": "🏪",
    "wisata": "🌿", "infrastruktur": "🔧", "lainnya": "📍"
};
var colorMap = ' . $iconColors . ';

function makeIcon(kat) {
    return L.divIcon({
        className: "",
        html: "<div style=\"background:" + (colorMap[kat]||"#666") + ";width:32px;height:32px;border-radius:50% 50% 50% 0;transform:rotate(-45deg);display:flex;align-items:center;justify-content:center;border:2px solid white;box-shadow:0 2px 8px rgba(0,0,0,.3)\"><span style=\"transform:rotate(45deg);font-size:14px\">" + (iconMap[kat]||"📍") + "</span></div>",
        iconSize: [32,32], iconAnchor: [16,32], popupAnchor: [0,-32]
    });
}

fasData.forEach(function(f) {
    if (!f.koordinat_lat) return;
    if (!layers[f.kategori]) layers[f.kategori] = L.layerGroup().addTo(map);
    var popup = "<strong>" + f.nama + "</strong><br><small>" + f.alamat + "</small><br><span class=\"badge bg-secondary\">" + f.kondisi + "</span>";
    L.marker([f.koordinat_lat, f.koordinat_lng], {icon: makeIcon(f.kategori)})
        .bindPopup(popup).addTo(layers[f.kategori]);
});

if (!layers["proyek"]) layers["proyek"] = L.layerGroup().addTo(map);
proyekData.forEach(function(p) {
    if (!p.koordinat_lat) return;
    var clr = p.progres >= 80 ? "#22c55e" : p.progres >= 50 ? "#f59e0b" : "#dc3545";
    var icon = L.divIcon({
        className: "",
        html: "<div style=\"background:" + clr + ";width:36px;height:36px;border-radius:8px;display:flex;align-items:center;justify-content:center;border:2px solid white;box-shadow:0 2px 8px rgba(0,0,0,.3);font-size:18px\">🏗️</div>",
        iconSize: [36,36], iconAnchor: [18,18], popupAnchor: [0,-18]
    });
    var popup = "<strong>" + p.nama + "</strong><br><small>" + p.jenis + "</small><br>Progres: <strong>" + p.progres + "%</strong><br>Anggaran: " + Number(p.anggaran).toLocaleString("id-ID");
    L.marker([p.koordinat_lat, p.koordinat_lng], {icon: icon}).bindPopup(popup).addTo(layers["proyek"]);
});

function toggleLayer(name, show) {
    if (!layers[name]) return;
    if (show) map.addLayer(layers[name]);
    else map.removeLayer(layers[name]);
}

function focusMap(lat, lng) {
    map.setView([lat, lng], 16);
}

// Desa center marker
L.circle([' . $desaLat . ', ' . $desaLng . '], {color:"#1a6b4a", fillColor:"#e8f5ee", fillOpacity:.3, radius:500}).addTo(map);
</script>';
require_once __DIR__ . '/../../includes/footer.php';
?>
