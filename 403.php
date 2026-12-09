<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Akses Ditolak';
require_once __DIR__ . '/includes/header.php';
?>
<div class="text-center py-5">
    <div style="font-size:80px;opacity:.3">🔒</div>
    <h3 class="mt-3 text-danger">Akses Ditolak</h3>
    <p class="text-muted">Anda tidak memiliki izin untuk mengakses halaman ini.</p>
    <a href="<?= APP_URL ?>/dashboard.php" class="btn btn-primary mt-3">
        <i class="bi bi-house me-1"></i>Kembali ke Dashboard
    </a>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
