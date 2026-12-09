<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= ($pageTitle ?? 'Dashboard') . ' | ' . APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Merriweather:wght@700&display=swap" rel="stylesheet">
    <link href="<?= APP_URL ?>/assets/css/style.css" rel="stylesheet">
    <?= $extraHead ?? '' ?>
</head>
<body>
<?php $desa = getDesa(); $user = Auth::user(); ?>

<!-- Sidebar -->
<nav class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon"><i class="bi bi-geo-alt-fill"></i></div>
        <div class="brand-text">
            <div class="brand-name"><?= APP_NAME ?></div>
            <div class="brand-sub"><?= sanitize($desa['nama_desa'] ?? 'Desa') ?></div>
        </div>
    </div>

    <div class="sidebar-user">
        <div class="user-avatar"><?= strtoupper(substr($user['nama'], 0, 2)) ?></div>
        <div class="user-info">
            <div class="user-name"><?= sanitize($user['nama']) ?></div>
            <div class="user-role badge-role-<?= $user['role'] ?>"><?= ucfirst(str_replace('_', ' ', $user['role'])) ?></div>
        </div>
    </div>

    <div class="sidebar-menu">
        <div class="menu-group">
            <div class="menu-label">Beranda</div>
            <a href="<?= APP_URL ?>/dashboard.php" class="menu-item <?= ($activePage ?? '') === 'dashboard' ? 'active' : '' ?>">
                <i class="bi bi-speedometer2"></i><span>Dashboard</span>
            </a>
            <a href="<?= APP_URL ?>/portal.php" class="menu-item <?= ($activePage ?? '') === 'portal' ? 'active' : '' ?>">
                <i class="bi bi-globe"></i><span>Portal Desa</span>
            </a>
        </div>

        <div class="menu-group">
            <div class="menu-label">Kependudukan</div>
            <a href="<?= APP_URL ?>/modules/kependudukan/penduduk.php" class="menu-item <?= ($activePage ?? '') === 'penduduk' ? 'active' : '' ?>">
                <i class="bi bi-people"></i><span>Data Penduduk</span>
            </a>
            <a href="<?= APP_URL ?>/modules/kependudukan/kk.php" class="menu-item <?= ($activePage ?? '') === 'kk' ? 'active' : '' ?>">
                <i class="bi bi-house-heart"></i><span>Kartu Keluarga</span>
            </a>
            <a href="<?= APP_URL ?>/modules/kependudukan/statistik.php" class="menu-item <?= ($activePage ?? '') === 'statistik_kependudukan' ? 'active' : '' ?>">
                <i class="bi bi-bar-chart"></i><span>Statistik Demografi</span>
            </a>
        </div>

        <div class="menu-group">
            <div class="menu-label">Administrasi</div>
            <a href="<?= APP_URL ?>/modules/administrasi/surat.php" class="menu-item <?= ($activePage ?? '') === 'surat' ? 'active' : '' ?>">
                <i class="bi bi-envelope"></i><span>Surat Digital</span>
            </a>
            <a href="<?= APP_URL ?>/modules/administrasi/arsip.php" class="menu-item <?= ($activePage ?? '') === 'arsip' ? 'active' : '' ?>">
                <i class="bi bi-archive"></i><span>Arsip Dokumen</span>
            </a>
            <a href="<?= APP_URL ?>/modules/administrasi/agenda.php" class="menu-item <?= ($activePage ?? '') === 'agenda' ? 'active' : '' ?>">
                <i class="bi bi-calendar-event"></i><span>Agenda Kegiatan</span>
            </a>
        </div>

        <div class="menu-group">
            <div class="menu-label">Keuangan</div>
            <a href="<?= APP_URL ?>/modules/keuangan/apbdes.php" class="menu-item <?= ($activePage ?? '') === 'apbdes' ? 'active' : '' ?>">
                <i class="bi bi-cash-stack"></i><span>APBDes</span>
            </a>
            <a href="<?= APP_URL ?>/modules/keuangan/transaksi.php" class="menu-item <?= ($activePage ?? '') === 'transaksi' ? 'active' : '' ?>">
                <i class="bi bi-receipt"></i><span>Transaksi</span>
            </a>
            <a href="<?= APP_URL ?>/modules/keuangan/aset.php" class="menu-item <?= ($activePage ?? '') === 'aset' ? 'active' : '' ?>">
                <i class="bi bi-building"></i><span>Aset Desa</span>
            </a>
            <a href="<?= APP_URL ?>/modules/keuangan/transparansi.php" class="menu-item <?= ($activePage ?? '') === 'transparansi' ? 'active' : '' ?>">
                <i class="bi bi-eye"></i><span>Transparansi</span>
            </a>
        </div>

        <div class="menu-group">
            <div class="menu-label">Layanan Publik</div>
            <a href="<?= APP_URL ?>/modules/layanan/pengaduan.php" class="menu-item <?= ($activePage ?? '') === 'pengaduan' ? 'active' : '' ?>">
                <i class="bi bi-megaphone"></i><span>Pengaduan</span>
            </a>
            <a href="<?= APP_URL ?>/modules/layanan/tracking.php" class="menu-item <?= ($activePage ?? '') === 'tracking' ? 'active' : '' ?>">
                <i class="bi bi-search"></i><span>Tracking Layanan</span>
            </a>
        </div>

        <div class="menu-group">
            <div class="menu-label">BUMDes</div>
            <a href="<?= APP_URL ?>/modules/bumdes/dashboard.php" class="menu-item <?= ($activePage ?? '') === 'bumdes' ? 'active' : '' ?>">
                <i class="bi bi-shop"></i><span>Dashboard BUMDes</span>
            </a>
            <a href="<?= APP_URL ?>/modules/bumdes/unit_usaha.php" class="menu-item <?= ($activePage ?? '') === 'unit_usaha' ? 'active' : '' ?>">
                <i class="bi bi-briefcase"></i><span>Unit Usaha</span>
            </a>
            <a href="<?= APP_URL ?>/modules/bumdes/marketplace.php" class="menu-item <?= ($activePage ?? '') === 'marketplace' ? 'active' : '' ?>">
                <i class="bi bi-cart"></i><span>Marketplace</span>
            </a>
            <a href="<?= APP_URL ?>/modules/bumdes/keuangan.php" class="menu-item <?= ($activePage ?? '') === 'bumdes_keuangan' ? 'active' : '' ?>">
                <i class="bi bi-graph-up"></i><span>Keuangan BUMDes</span>
            </a>
            <a href="<?= APP_URL ?>/modules/bumdes/sdm.php" class="menu-item <?= ($activePage ?? '') === 'sdm_bumdes' ? 'active' : '' ?>">
                <i class="bi bi-person-badge"></i><span>SDM BUMDes</span>
            </a>
        </div>

        <div class="menu-group">
            <div class="menu-label">Informasi & GIS</div>
            <a href="<?= APP_URL ?>/modules/gis/peta.php" class="menu-item <?= ($activePage ?? '') === 'peta' ? 'active' : '' ?>">
                <i class="bi bi-map"></i><span>Peta Desa</span>
            </a>
            <a href="<?= APP_URL ?>/modules/transparansi/berita.php" class="menu-item <?= ($activePage ?? '') === 'berita' ? 'active' : '' ?>">
                <i class="bi bi-newspaper"></i><span>Berita & Informasi</span>
            </a>
            <a href="<?= APP_URL ?>/modules/transparansi/forum.php" class="menu-item <?= ($activePage ?? '') === 'forum' ? 'active' : '' ?>">
                <i class="bi bi-chat-dots"></i><span>Forum Warga</span>
            </a>
        </div>

        <?php if (Auth::isAdmin()): ?>
        <div class="menu-group">
            <div class="menu-label">Pengaturan</div>
            <a href="<?= APP_URL ?>/modules/admin/profil_desa.php" class="menu-item <?= ($activePage ?? '') === 'profil_desa' ? 'active' : '' ?>">
                <i class="bi bi-gear"></i><span>Profil Desa</span>
            </a>
            <a href="<?= APP_URL ?>/modules/admin/users.php" class="menu-item <?= ($activePage ?? '') === 'users' ? 'active' : '' ?>">
                <i class="bi bi-people-fill"></i><span>Manajemen Pengguna</span>
            </a>
            <a href="<?= APP_URL ?>/api/laporan.php" class="menu-item">
                <i class="bi bi-file-earmark-text"></i><span>Laporan Otomatis</span>
            </a>
        </div>
        <?php endif; ?>

        <div class="menu-group mt-3">
            <a href="<?= APP_URL ?>/logout.php" class="menu-item text-danger">
                <i class="bi bi-box-arrow-left"></i><span>Keluar</span>
            </a>
        </div>
    </div>
</nav>

<!-- Main Content -->
<div class="main-content" id="main-content">
    <!-- Top Bar -->
    <div class="topbar">
        <button class="btn btn-icon" id="toggleSidebar">
            <i class="bi bi-list"></i>
        </button>
        <div class="topbar-title"><?= $pageTitle ?? 'Dashboard' ?></div>
        <div class="topbar-right">
            <div class="topbar-search d-none d-md-flex">
                <i class="bi bi-search"></i>
                <input type="text" placeholder="Cari...">
            </div>
            <div class="notif-wrapper position-relative">
                <button class="btn btn-icon" id="notifBtn">
                    <i class="bi bi-bell"></i>
                    <?php
                    $notifCount = db()->fetchOne("SELECT COUNT(*) as c FROM notifikasi WHERE user_id = ? AND dibaca = 0", [Auth::user()['id']]);
                    if ($notifCount['c'] > 0):
                    ?><span class="notif-badge"><?= $notifCount['c'] ?></span><?php endif; ?>
                </button>
            </div>
            <div class="user-topbar">
                <div class="user-avatar-sm"><?= strtoupper(substr($user['nama'], 0, 2)) ?></div>
            </div>
        </div>
    </div>

    <!-- Flash Message -->
    <?php $flash = getFlash(); if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : $flash['type'] ?> alert-dismissible fade show mx-4 mt-3" role="alert">
        <?= sanitize($flash['msg']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="page-content">
