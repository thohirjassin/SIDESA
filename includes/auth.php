<?php
// ============================================================
// SIDESA - Helper Auth & Session
// ============================================================

require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

class Auth {
    public static function login($username, $password) {
        $user = db()->fetchOne("SELECT * FROM users WHERE username = ? AND status = 'aktif'", [$username]);
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['nama']      = $user['nama_lengkap'];
            $_SESSION['role']      = $user['role'];
            $_SESSION['foto']      = $user['foto'];
            db()->query("UPDATE users SET last_login = NOW() WHERE id = ?", [$user['id']]);
            return true;
        }
        return false;
    }

    public static function logout() {
        session_destroy();
        header('Location: ' . APP_URL . '/login.php');
        exit;
    }

    public static function check() {
        if (empty($_SESSION['user_id'])) {
            header('Location: ' . APP_URL . '/login.php');
            exit;
        }
    }

    public static function role(...$roles) {
        self::check();
        if (!in_array($_SESSION['role'], $roles)) {
            header('Location: ' . APP_URL . '/403.php');
            exit;
        }
    }

    public static function isLoggedIn() {
        return !empty($_SESSION['user_id']);
    }

    public static function user() {
        return [
            'id'    => $_SESSION['user_id'] ?? null,
            'nama'  => $_SESSION['nama'] ?? '',
            'role'  => $_SESSION['role'] ?? '',
            'foto'  => $_SESSION['foto'] ?? null,
        ];
    }

    public static function isAdmin() {
        return in_array($_SESSION['role'] ?? '', ['super_admin', 'admin_desa']);
    }

    public static function can($action, $modul) {
        if (self::isAdmin()) return true;
        $p = db()->fetchOne(
            "SELECT * FROM role_permissions WHERE role = ? AND modul = ?",
            [$_SESSION['role'] ?? '', $modul]
        );
        return $p && $p[$action];
    }
}

// Helper functions
function redirect($url) {
    header("Location: $url");
    exit;
}

function flash($msg, $type = 'success') {
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}

function getFlash() {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function sanitize($str) {
    return htmlspecialchars(strip_tags(trim($str)), ENT_QUOTES, 'UTF-8');
}

function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function formatTanggal($date, $format = 'd F Y') {
    if (!$date) return '-';
    $bulan = ['Januari','Februari','Maret','April','Mei','Juni',
              'Juli','Agustus','September','Oktober','November','Desember'];
    $d = date('d', strtotime($date));
    $m = (int)date('m', strtotime($date));
    $y = date('Y', strtotime($date));
    return "$d {$bulan[$m-1]} $y";
}

function generateNoPermohonan() {
    return 'SRT-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

function generateNoTiket() {
    return 'TKT-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

function statusBadge($status) {
    $map = [
        'pending'      => 'warning',
        'diproses'     => 'info',
        'selesai'      => 'success',
        'ditolak'      => 'danger',
        'masuk'        => 'secondary',
        'ditutup'      => 'dark',
        'aktif'        => 'success',
        'nonaktif'     => 'danger',
        'berjalan'     => 'primary',
        'draft'        => 'secondary',
        'published'    => 'success',
    ];
    $label = $map[$status] ?? 'secondary';
    return "<span class='badge bg-{$label}'>" . ucfirst(str_replace('_', ' ', $status)) . "</span>";
}

function uploadFile($fileKey, $folder, $allowedTypes = ['jpg','jpeg','png','pdf']) {
    if (empty($_FILES[$fileKey]['name'])) return null;
    $file = $_FILES[$fileKey];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedTypes)) return ['error' => 'Tipe file tidak diizinkan'];
    if ($file['size'] > 5 * 1024 * 1024) return ['error' => 'Ukuran file max 5MB'];
    $dir = UPLOAD_PATH . $folder . '/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $newName = uniqid() . '_' . time() . '.' . $ext;
    if (move_uploaded_file($file['tmp_name'], $dir . $newName)) {
        return $folder . '/' . $newName;
    }
    return ['error' => 'Gagal upload file'];
}

function getDesa() {
    static $desa = null;
    if (!$desa) $desa = db()->fetchOne("SELECT * FROM pengaturan_desa LIMIT 1");
    return $desa;
}
