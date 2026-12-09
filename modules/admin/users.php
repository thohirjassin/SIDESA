<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
Auth::role('super_admin', 'admin_desa');

$pageTitle  = 'Manajemen Pengguna';
$activePage = 'users';
$action     = $_GET['action'] ?? 'list';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'tambah' || $action === 'edit') {
        $data = [
            'username'     => sanitize($_POST['username']),
            'nama_lengkap' => sanitize($_POST['nama_lengkap']),
            'email'        => sanitize($_POST['email']),
            'telepon'      => sanitize($_POST['telepon']),
            'role'         => sanitize($_POST['role']),
            'status'       => sanitize($_POST['status']),
        ];
        if (!empty($_POST['password'])) {
            $data['password'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
        }
        if ($action === 'tambah') {
            $exist = db()->fetchOne("SELECT id FROM users WHERE username = ?", [$data['username']]);
            if ($exist) {
                flash('Username sudah digunakan!', 'danger');
            } else {
                if (empty($data['password'])) $data['password'] = password_hash('password', PASSWORD_DEFAULT);
                db()->insert('users', $data);
                flash('Pengguna berhasil ditambahkan! Password default: password');
            }
        } else {
            $id = (int)$_POST['id'];
            if (empty($data['password'])) unset($data['password']);
            db()->update('users', $data, 'id = ?', [$id]);
            flash('Pengguna berhasil diperbarui!');
        }
        redirect(APP_URL . '/modules/admin/users.php');
    } elseif ($action === 'hapus') {
        $id = (int)$_POST['id'];
        if ($id === Auth::user()['id']) {
            flash('Tidak dapat menghapus akun sendiri!', 'danger');
        } else {
            db()->delete('users', 'id = ?', [$id]);
            flash('Pengguna dihapus!', 'warning');
        }
        redirect(APP_URL . '/modules/admin/users.php');
    } elseif ($action === 'reset_password') {
        $id = (int)$_POST['id'];
        db()->update('users', ['password' => password_hash('password', PASSWORD_DEFAULT)], 'id = ?', [$id]);
        flash('Password direset ke "password"!');
        redirect(APP_URL . '/modules/admin/users.php');
    }
}

$userList = db()->fetchAll("SELECT * FROM users ORDER BY role, nama_lengkap");
$editData = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $editData = db()->fetchOne("SELECT * FROM users WHERE id = ?", [(int)$_GET['id']]);
}

$roleLabels = [
    'super_admin'    => ['Superadmin', 'warning'],
    'admin_desa'     => ['Admin Desa', 'primary'],
    'petugas'        => ['Petugas', 'success'],
    'petugas_bumdes' => ['Petugas BUMDes', 'info'],
    'warga'          => ['Warga', 'secondary'],
];

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="mb-0"><i class="bi bi-people-fill me-2 text-success"></i>Manajemen Pengguna</h5>
    <a href="?action=tambah" class="btn btn-primary btn-sm">
        <i class="bi bi-person-plus me-1"></i>Tambah Pengguna
    </a>
</div>

<?php if ($action === 'list'): ?>
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr><th>#</th><th>Pengguna</th><th>Username</th><th>Email</th><th>Telepon</th><th>Role</th><th>Status</th><th>Login Terakhir</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                <?php foreach ($userList as $i => $u): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div style="width:36px;height:36px;border-radius:50%;background:<?= $u['role']==='super_admin'?'#fef3c7':($u['role']==='admin_desa'?'#dbeafe':'#e8f5ee') ?>;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:600">
                                <?= strtoupper(substr($u['nama_lengkap'], 0, 2)) ?>
                            </div>
                            <div>
                                <div class="fw-500 small"><?= sanitize($u['nama_lengkap']) ?></div>
                                <?php if ($u['id'] === Auth::user()['id']): ?>
                                <small class="text-success">(Anda)</small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td><code><?= sanitize($u['username']) ?></code></td>
                    <td><small><?= sanitize($u['email'] ?? '-') ?></small></td>
                    <td><small><?= sanitize($u['telepon'] ?? '-') ?></small></td>
                    <td>
                        <?php $rl = $roleLabels[$u['role']] ?? ['Unknown', 'secondary']; ?>
                        <span class="badge bg-<?= $rl[1] ?> <?= $rl[1] === 'warning' ? 'text-dark' : '' ?>"><?= $rl[0] ?></span>
                    </td>
                    <td><?= statusBadge($u['status']) ?></td>
                    <td><small><?= $u['last_login'] ? formatTanggal($u['last_login']) : 'Belum login' ?></small></td>
                    <td>
                        <a href="?action=edit&id=<?= $u['id'] ?>" class="btn btn-xs btn-outline-warning" title="Edit"><i class="bi bi-pencil"></i></a>
                        <form method="POST" class="d-inline" title="Reset Password">
                            <input type="hidden" name="action" value="reset_password">
                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                            <button class="btn btn-xs btn-outline-info" data-confirm="Reset password <?= sanitize($u['username']) ?> ke 'password'?"><i class="bi bi-key"></i></button>
                        </form>
                        <?php if ($u['id'] !== Auth::user()['id']): ?>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="action" value="hapus">
                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                            <button class="btn btn-xs btn-outline-danger" data-confirm="Hapus pengguna <?= sanitize($u['username']) ?>?"><i class="bi bi-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Role Summary -->
<div class="row g-3 mt-4">
    <?php foreach ($roleLabels as $role => $info):
        $count = count(array_filter($userList, fn($u) => $u['role'] === $role));
        if ($count === 0) continue;
    ?>
    <div class="col-6 col-md-2">
        <div class="stat-card text-center py-3">
            <div class="stat-value" style="font-size:24px"><?= $count ?></div>
            <div><span class="badge bg-<?= $info[1] ?> <?= $info[1]==='warning'?'text-dark':'' ?>"><?= $info[0] ?></span></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php else: ?>
<!-- Form Tambah/Edit -->
<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card">
            <div class="card-header py-3 px-4">
                <i class="bi bi-person-<?= $action === 'tambah' ? 'plus' : 'gear' ?> me-2 text-success"></i>
                <?= $action === 'tambah' ? 'Tambah Pengguna Baru' : 'Edit Pengguna' ?>
            </div>
            <div class="card-body p-4">
                <form method="POST">
                    <input type="hidden" name="action" value="<?= $action ?>">
                    <?php if ($editData): ?><input type="hidden" name="id" value="<?= $editData['id'] ?>"><?php endif; ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="nama_lengkap" class="form-control" required value="<?= sanitize($editData['nama_lengkap'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Username <span class="text-danger">*</span></label>
                            <input type="text" name="username" class="form-control" required value="<?= sanitize($editData['username'] ?? '') ?>" <?= $action === 'edit' ? 'readonly' : '' ?>>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Password <?= $action === 'edit' ? '(kosongkan jika tidak diubah)' : '' ?></label>
                            <input type="password" name="password" class="form-control" <?= $action === 'tambah' ? '' : '' ?>>
                            <?php if ($action === 'tambah'): ?>
                            <small class="text-muted">Default: password</small>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Role / Jabatan</label>
                            <select name="role" class="form-select">
                                <?php foreach ($roleLabels as $r => $info): ?>
                                <option value="<?= $r ?>" <?= ($editData['role'] ?? 'warga') === $r ? 'selected' : '' ?>><?= $info[0] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" value="<?= sanitize($editData['email'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Telepon</label>
                            <input type="text" name="telepon" class="form-control" value="<?= sanitize($editData['telepon'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="aktif" <?= ($editData['status'] ?? 'aktif') === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                <option value="nonaktif" <?= ($editData['status'] ?? '') === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                            </select>
                        </div>
                    </div>
                    <div class="alert alert-info mt-3 small">
                        <i class="bi bi-info-circle me-1"></i>
                        <strong>Keterangan Role:</strong><br>
                        • <strong>Superadmin</strong>: Akses penuh ke semua fitur<br>
                        • <strong>Admin Desa</strong>: Kelola data desa, kependudukan, keuangan<br>
                        • <strong>Petugas</strong>: Proses surat dan pengaduan<br>
                        • <strong>Petugas BUMDes</strong>: Kelola BUMDes dan marketplace<br>
                        • <strong>Warga</strong>: Lihat data dan buat pengaduan/permohonan
                    </div>
                    <div class="d-flex gap-2 mt-3">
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
