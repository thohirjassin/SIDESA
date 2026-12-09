<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
Auth::check();

$pageTitle  = 'Marketplace Desa';
$activePage = 'marketplace';
$action     = $_GET['action'] ?? 'list';

$bumdes = db()->fetchOne("SELECT * FROM bumdes_info WHERE status='aktif' LIMIT 1");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'tambah_produk' || $action === 'edit_produk') {
        $foto = uploadFile('foto', 'produk', ['jpg','jpeg','png','webp']);
        $data = [
            'unit_id'    => (int)$_POST['unit_id'],
            'nama'       => sanitize($_POST['nama']),
            'deskripsi'  => sanitize($_POST['deskripsi']),
            'kategori'   => sanitize($_POST['kategori']),
            'harga'      => (float)str_replace(['.', ','], ['', '.'], $_POST['harga']),
            'stok'       => (int)$_POST['stok'],
            'satuan'     => sanitize($_POST['satuan']),
            'status'     => sanitize($_POST['status']),
        ];
        if ($foto && !isset($foto['error'])) $data['foto'] = $foto;
        if ($action === 'tambah_produk') {
            db()->insert('produk_bumdes', $data);
            flash('Produk berhasil ditambahkan!');
        } else {
            $id = (int)$_POST['id'];
            db()->update('produk_bumdes', $data, 'id = ?', [$id]);
            flash('Produk berhasil diperbarui!');
        }
        redirect(APP_URL . '/modules/bumdes/marketplace.php');
    } elseif ($action === 'beli') {
        $produk_id = (int)$_POST['produk_id'];
        $qty       = (int)$_POST['qty'];
        $produk = db()->fetchOne("SELECT * FROM produk_bumdes WHERE id = ? AND status = 'tersedia'", [$produk_id]);
        if ($produk && $produk['stok'] >= $qty) {
            $no_transaksi = 'TRX-' . date('YmdHis') . '-' . rand(100, 999);
            db()->insert('transaksi_bumdes', [
                'unit_id'       => $produk['unit_id'],
                'jenis'         => 'penjualan',
                'produk_id'     => $produk_id,
                'qty'           => $qty,
                'harga_satuan'  => $produk['harga'],
                'total'         => $produk['harga'] * $qty,
                'pembeli_nama'  => sanitize($_POST['pembeli_nama']),
                'pembeli_hp'    => sanitize($_POST['pembeli_hp']),
                'metode_bayar'  => sanitize($_POST['metode_bayar']),
                'status_bayar'  => 'lunas',
                'no_transaksi'  => $no_transaksi,
                'petugas_id'    => Auth::user()['id'],
            ]);
            db()->update('produk_bumdes', [
                'stok'    => $produk['stok'] - $qty,
                'terjual' => $produk['terjual'] + $qty,
            ], 'id = ?', [$produk_id]);
            if ($produk['stok'] - $qty <= 0) {
                db()->update('produk_bumdes', ['status' => 'habis'], 'id = ?', [$produk_id]);
            }
            flash('Transaksi berhasil! No: ' . $no_transaksi);
            redirect(APP_URL . '/modules/bumdes/marketplace.php');
        } else {
            flash('Stok tidak mencukupi atau produk tidak tersedia!', 'danger');
            redirect(APP_URL . '/modules/bumdes/marketplace.php');
        }
    } elseif ($action === 'hapus_produk') {
        db()->delete('produk_bumdes', 'id = ?', [(int)$_POST['id']]);
        flash('Produk dihapus!', 'warning');
        redirect(APP_URL . '/modules/bumdes/marketplace.php');
    }
}

$search   = sanitize($_GET['q'] ?? '');
$filterUnit = (int)($_GET['unit'] ?? 0);
$filterKat = sanitize($_GET['kat'] ?? '');

$where  = "p.status != 'nonaktif'";
$params = [];
if ($search) { $where .= " AND (p.nama LIKE ? OR p.deskripsi LIKE ?)"; $params = ["%$search%", "%$search%"]; }
if ($filterUnit) { $where .= " AND p.unit_id = ?"; $params[] = $filterUnit; }
if ($filterKat) { $where .= " AND p.kategori = ?"; $params[] = $filterKat; }

$produkList = db()->fetchAll("
    SELECT p.*, u.nama as unit_nama, u.jenis as unit_jenis
    FROM produk_bumdes p
    JOIN unit_usaha u ON p.unit_id = u.id
    WHERE $where
    ORDER BY p.terjual DESC, p.created_at DESC
", $params);

$unitList = db()->fetchAll("SELECT * FROM unit_usaha WHERE bumdes_id = ? AND status='aktif' ORDER BY nama", [$bumdes['id'] ?? 0]);
$kategoriList = db()->fetchAll("SELECT DISTINCT kategori FROM produk_bumdes WHERE kategori IS NOT NULL ORDER BY kategori");

$editProduk = null;
if ($action === 'edit_produk' && isset($_GET['id'])) {
    $editProduk = db()->fetchOne("SELECT * FROM produk_bumdes WHERE id = ?", [(int)$_GET['id']]);
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="mb-0"><i class="bi bi-shop me-2 text-success"></i>Marketplace Produk Desa</h5>
    <?php if (Auth::isAdmin() || Auth::user()['role'] === 'petugas_bumdes'): ?>
    <a href="?action=tambah_produk" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-circle me-1"></i>Tambah Produk
    </a>
    <?php endif; ?>
</div>

<?php if ($action === 'list'): ?>
<!-- Filter -->
<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari produk..." value="<?= $search ?>">
            </div>
            <div class="col-md-3">
                <select name="unit" class="form-select form-select-sm">
                    <option value="">Semua Unit Usaha</option>
                    <?php foreach ($unitList as $u): ?>
                    <option value="<?= $u['id'] ?>" <?= $filterUnit == $u['id'] ? 'selected' : '' ?>><?= sanitize($u['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="kat" class="form-select form-select-sm">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($kategoriList as $k): ?>
                    <option value="<?= sanitize($k['kategori']) ?>" <?= $filterKat === $k['kategori'] ? 'selected' : '' ?>><?= sanitize($k['kategori']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary btn-sm me-2">Filter</button>
                <a href="?" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Products Grid -->
<?php if (empty($produkList)): ?>
<div class="text-center py-5 text-muted">
    <i class="bi bi-shop fs-1 d-block mb-3 opacity-25"></i>
    <p>Belum ada produk yang tersedia</p>
</div>
<?php else: ?>
<div class="row g-4">
    <?php foreach ($produkList as $p): ?>
    <div class="col-6 col-md-3">
        <div class="product-card">
            <?php if ($p['foto']): ?>
            <img src="<?= UPLOAD_URL . $p['foto'] ?>" class="product-img" alt="<?= sanitize($p['nama']) ?>">
            <?php else: ?>
            <div class="product-img d-flex align-items-center justify-content-center" style="background:#e8f5ee">
                <i class="bi bi-box-seam" style="font-size:48px;color:#1a6b4a;opacity:.4"></i>
            </div>
            <?php endif; ?>
            <div class="product-body">
                <div class="product-rating mb-1">
                    <?php for ($s = 1; $s <= 5; $s++): ?>
                    <i class="bi bi-star<?= $s <= round($p['rating']) ? '-fill' : '' ?>"></i>
                    <?php endfor; ?>
                    <span class="text-muted ms-1" style="font-size:11px">(<?= $p['terjual'] ?> terjual)</span>
                </div>
                <div class="product-name"><?= sanitize($p['nama']) ?></div>
                <div class="small text-muted mb-1"><?= sanitize($p['unit_nama']) ?></div>
                <?php if ($p['kategori']): ?>
                <span class="badge bg-secondary" style="font-size:10px"><?= sanitize($p['kategori']) ?></span>
                <?php endif; ?>
                <div class="product-price"><?= formatRupiah($p['harga']) ?></div>
                <div class="product-unit">/ <?= sanitize($p['satuan'] ?? 'pcs') ?></div>
                <div class="mt-2 d-flex gap-1">
                    <span class="badge <?= $p['status']==='tersedia'?'bg-success':($p['status']==='habis'?'bg-danger':'bg-secondary') ?>">
                        <?= $p['status']==='tersedia'?'Stok: '.$p['stok']:ucfirst($p['status']) ?>
                    </span>
                </div>
                <?php if ($p['status'] === 'tersedia'): ?>
                <button class="btn btn-primary btn-sm w-100 mt-2"
                    data-bs-toggle="modal" data-bs-target="#modalBeli"
                    onclick="setProduk(<?= $p['id'] ?>, '<?= addslashes($p['nama']) ?>', <?= $p['harga'] ?>, <?= $p['stok'] ?>)">
                    <i class="bi bi-cart-plus me-1"></i>Beli / Catat Transaksi
                </button>
                <?php endif; ?>
                <?php if (Auth::isAdmin() || Auth::user()['role'] === 'petugas_bumdes'): ?>
                <div class="mt-1 d-flex gap-1">
                    <a href="?action=edit_produk&id=<?= $p['id'] ?>" class="btn btn-xs btn-outline-warning flex-grow-1">Edit</a>
                    <form method="POST" class="flex-grow-1">
                        <input type="hidden" name="action" value="hapus_produk">
                        <input type="hidden" name="id" value="<?= $p['id'] ?>">
                        <button class="btn btn-xs btn-outline-danger w-100" data-confirm="Hapus produk ini?">Hapus</button>
                    </form>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Modal Beli -->
<div class="modal fade" id="modalBeli" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Catat Transaksi Penjualan</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="alert alert-success py-2 mb-3" id="infoProduk"></div>
                <form method="POST" id="formBeli">
                    <input type="hidden" name="action" value="beli">
                    <input type="hidden" name="produk_id" id="inputProdukId">
                    <div class="mb-3">
                        <label class="form-label">Nama Pembeli</label>
                        <input type="text" name="pembeli_nama" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">No. HP Pembeli</label>
                        <input type="text" name="pembeli_hp" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jumlah</label>
                        <input type="number" name="qty" id="inputQty" class="form-control" min="1" value="1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Metode Pembayaran</label>
                        <select name="metode_bayar" class="form-select">
                            <option value="tunai">Tunai</option>
                            <option value="transfer">Transfer Bank</option>
                            <option value="qris">QRIS</option>
                            <option value="ewallet">E-Wallet</option>
                        </select>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-3 p-3 rounded" style="background:#e8f5ee">
                        <span class="fw-500">Total Pembayaran:</span>
                        <span class="fw-700 text-success fs-5" id="totalHarga">Rp 0</span>
                    </div>
                    <button type="submit" class="btn btn-success w-100">
                        <i class="bi bi-check-circle me-1"></i>Konfirmasi Transaksi
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php elseif ($action === 'tambah_produk' || $action === 'edit_produk'): ?>
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header py-3 px-4">
                <i class="bi bi-box-seam me-2 text-success"></i>
                <?= $action === 'tambah_produk' ? 'Tambah Produk Baru' : 'Edit Produk' ?>
            </div>
            <div class="card-body p-4">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="<?= $action ?>">
                    <?php if ($editProduk): ?><input type="hidden" name="id" value="<?= $editProduk['id'] ?>"><?php endif; ?>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Nama Produk <span class="text-danger">*</span></label>
                            <input type="text" name="nama" class="form-control" required value="<?= sanitize($editProduk['nama'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Unit Usaha <span class="text-danger">*</span></label>
                            <select name="unit_id" class="form-select" required>
                                <option value="">-- Pilih --</option>
                                <?php foreach ($unitList as $u): ?>
                                <option value="<?= $u['id'] ?>" <?= ($editProduk['unit_id'] ?? 0) == $u['id'] ? 'selected' : '' ?>><?= sanitize($u['nama']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Deskripsi Produk</label>
                            <textarea name="deskripsi" class="form-control" rows="3"><?= sanitize($editProduk['deskripsi'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Kategori</label>
                            <input type="text" name="kategori" class="form-control" placeholder="Pertanian, Kerajinan, dll" value="<?= sanitize($editProduk['kategori'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Harga (Rp) <span class="text-danger">*</span></label>
                            <input type="number" name="harga" class="form-control" min="0" required value="<?= $editProduk['harga'] ?? '' ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Satuan</label>
                            <input type="text" name="satuan" class="form-control" placeholder="kg, pcs, liter..." value="<?= sanitize($editProduk['satuan'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Stok</label>
                            <input type="number" name="stok" class="form-control" min="0" value="<?= $editProduk['stok'] ?? 0 ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="tersedia" <?= ($editProduk['status'] ?? '') === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
                                <option value="habis" <?= ($editProduk['status'] ?? '') === 'habis' ? 'selected' : '' ?>>Habis</option>
                                <option value="nonaktif" <?= ($editProduk['status'] ?? '') === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Foto Produk</label>
                            <input type="file" name="foto" class="form-control" accept="image/*" onchange="previewImage(this,'prevFoto')">
                            <?php if (!empty($editProduk['foto'])): ?>
                            <img src="<?= UPLOAD_URL . $editProduk['foto'] ?>" id="prevFoto" width="100" class="mt-2 rounded" style="display:block">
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

<?php
$extraScript = '
<script>
var hargaProduk = 0;
function setProduk(id, nama, harga, stok) {
    hargaProduk = harga;
    document.getElementById("inputProdukId").value = id;
    document.getElementById("infoProduk").innerHTML = "<strong>" + nama + "</strong> | Stok: " + stok + " | Harga: Rp " + harga.toLocaleString("id-ID");
    document.getElementById("inputQty").max = stok;
    updateTotal();
}
function updateTotal() {
    var qty = parseInt(document.getElementById("inputQty").value) || 0;
    var total = qty * hargaProduk;
    document.getElementById("totalHarga").textContent = "Rp " + total.toLocaleString("id-ID");
}
document.addEventListener("DOMContentLoaded", function() {
    var qtyInput = document.getElementById("inputQty");
    if (qtyInput) qtyInput.addEventListener("input", updateTotal);
});
</script>';
require_once __DIR__ . '/../../includes/footer.php';
?>
