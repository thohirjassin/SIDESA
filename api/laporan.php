<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
Auth::check();

$type = sanitize($_GET['type'] ?? '');
$desa = getDesa();

if ($type === 'cetak_surat' || isset($_GET['id']) && !$type) {
    // Redirect to cetak_surat
    header('Location: ' . APP_URL . '/api/cetak_surat.php?id=' . (int)$_GET['id']);
    exit;
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan <?= ucfirst($type) ?> - <?= sanitize($desa['nama_desa'] ?? '') ?></title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 13px; margin: 20px; }
        h1 { font-size: 16px; text-align: center; }
        h2 { font-size: 14px; text-align: center; border-bottom: 2px solid #000; padding-bottom: 8px; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { border: 1px solid #ccc; padding: 6px 10px; }
        th { background: #f0f0f0; font-weight: bold; text-align: left; }
        .header { display: flex; align-items: center; gap: 16px; margin-bottom: 16px; border-bottom: 3px double #000; padding-bottom: 8px; }
        .header-text h2 { border: none; text-align: left; margin: 0; }
        .kop-desa { font-weight: bold; font-size: 20px; }
        .kop-sub { font-size: 12px; }
        @media print { button { display: none; } }
        .text-right { text-align: right; }
        .progress-bar { height: 8px; background: #eee; border-radius: 4px; }
        .progress-fill { height: 100%; background: #1a6b4a; border-radius: 4px; }
    </style>
</head>
<body>
<!-- KOP SURAT -->
<div class="header">
    <div style="width:80px;height:80px;background:#1a6b4a;border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-size:32px">🏘️</div>
    <div class="header-text">
        <div class="kop-sub">PEMERINTAH KABUPATEN <?= strtoupper(sanitize($desa['kabupaten'] ?? '')) ?></div>
        <div class="kop-sub">KECAMATAN <?= strtoupper(sanitize($desa['kecamatan'] ?? '')) ?></div>
        <div class="kop-desa">DESA <?= strtoupper(sanitize($desa['nama_desa'] ?? '')) ?></div>
        <div class="kop-sub">Alamat: <?= sanitize($desa['alamat'] ?? '') ?> | Telp: <?= sanitize($desa['telepon'] ?? '') ?></div>
    </div>
</div>

<?php if ($type === 'apbdes'): ?>
<?php
$id = (int)($_GET['id'] ?? 0);
$apb = db()->fetchOne("SELECT * FROM apbdes WHERE id = ?", [$id]);
$rincian = $apb ? db()->fetchAll("SELECT * FROM apbdes_rincian WHERE apbdes_id = ? ORDER BY jenis, kode_rekening", [$apb['id']]) : [];
?>
<h2>LAPORAN REALISASI APBDes TAHUN <?= $apb['tahun'] ?? date('Y') ?></h2>
<h1>Desa <?= sanitize($desa['nama_desa'] ?? '') ?> - <?= sanitize($apb['no_peraturan'] ?? '') ?></h1>

<table>
    <tr><th colspan="5" style="background:#1a6b4a;color:white">A. PENDAPATAN DESA</th></tr>
    <tr><th>Kode</th><th>Uraian</th><th class="text-right">Anggaran (Rp)</th><th class="text-right">Realisasi (Rp)</th><th class="text-right">%</th></tr>
    <?php $totalAngPend = 0; $totalRealPend = 0; ?>
    <?php foreach (array_filter($rincian, fn($r) => $r['jenis'] === 'pendapatan') as $r):
        $totalAngPend += $r['anggaran']; $totalRealPend += $r['realisasi'];
        $pct = $r['anggaran'] > 0 ? ($r['realisasi'] / $r['anggaran']) * 100 : 0;
    ?>
    <tr>
        <td><?= sanitize($r['kode_rekening']) ?></td>
        <td><?= sanitize($r['uraian']) ?></td>
        <td class="text-right"><?= number_format($r['anggaran'], 0, ',', '.') ?></td>
        <td class="text-right"><?= number_format($r['realisasi'], 0, ',', '.') ?></td>
        <td class="text-right"><?= number_format($pct, 1) ?>%</td>
    </tr>
    <?php endforeach; ?>
    <tr style="font-weight:bold;background:#f0f8f4">
        <td colspan="2">JUMLAH PENDAPATAN</td>
        <td class="text-right"><?= number_format($totalAngPend, 0, ',', '.') ?></td>
        <td class="text-right"><?= number_format($totalRealPend, 0, ',', '.') ?></td>
        <td class="text-right"><?= $totalAngPend > 0 ? number_format(($totalRealPend/$totalAngPend)*100, 1) : 0 ?>%</td>
    </tr>

    <tr><th colspan="5" style="background:#f0a500;color:white">B. BELANJA DESA</th></tr>
    <tr><th>Kode</th><th>Uraian</th><th class="text-right">Anggaran (Rp)</th><th class="text-right">Realisasi (Rp)</th><th class="text-right">%</th></tr>
    <?php $totalAngBel = 0; $totalRealBel = 0; ?>
    <?php foreach (array_filter($rincian, fn($r) => $r['jenis'] === 'belanja') as $r):
        $totalAngBel += $r['anggaran']; $totalRealBel += $r['realisasi'];
        $pct = $r['anggaran'] > 0 ? ($r['realisasi'] / $r['anggaran']) * 100 : 0;
    ?>
    <tr>
        <td><?= sanitize($r['kode_rekening']) ?></td>
        <td><?= sanitize($r['uraian']) ?></td>
        <td class="text-right"><?= number_format($r['anggaran'], 0, ',', '.') ?></td>
        <td class="text-right"><?= number_format($r['realisasi'], 0, ',', '.') ?></td>
        <td class="text-right"><?= number_format($pct, 1) ?>%</td>
    </tr>
    <?php endforeach; ?>
    <tr style="font-weight:bold;background:#fff8e6">
        <td colspan="2">JUMLAH BELANJA</td>
        <td class="text-right"><?= number_format($totalAngBel, 0, ',', '.') ?></td>
        <td class="text-right"><?= number_format($totalRealBel, 0, ',', '.') ?></td>
        <td class="text-right"><?= $totalAngBel > 0 ? number_format(($totalRealBel/$totalAngBel)*100, 1) : 0 ?>%</td>
    </tr>

    <tr style="font-weight:bold;background:#e8f5ee;font-size:14px">
        <td colspan="2">SURPLUS / DEFISIT</td>
        <td class="text-right"><?= number_format($totalAngPend - $totalAngBel, 0, ',', '.') ?></td>
        <td class="text-right"><?= number_format($totalRealPend - $totalRealBel, 0, ',', '.') ?></td>
        <td></td>
    </tr>
</table>

<div style="margin-top:40px;display:flex;justify-content:space-between">
    <div>
        <p>Mengetahui,</p>
        <p>Kepala Desa <?= sanitize($desa['nama_desa'] ?? '') ?></p>
        <br><br><br>
        <p><strong><?= sanitize($desa['kepala_desa'] ?? '...............') ?></strong></p>
    </div>
    <div style="text-align:center">
        <p><?= sanitize($desa['nama_desa'] ?? '') ?>, <?= date('d F Y') ?></p>
        <p>Bendahara Desa</p>
        <br><br><br>
        <p><strong>.....................................</strong></p>
    </div>
</div>

<?php elseif ($type === 'bumdes'): ?>
<?php
$tahun = (int)($_GET['tahun'] ?? date('Y'));
$bumdes = db()->fetchOne("SELECT * FROM bumdes_info WHERE status='aktif' LIMIT 1");
$unitList = db()->fetchAll("SELECT u.*, COALESCE((SELECT SUM(total) FROM transaksi_bumdes t WHERE t.unit_id=u.id AND t.jenis IN ('penjualan','pendapatan') AND YEAR(t.tgl_transaksi)=?),0) pend, COALESCE((SELECT SUM(total) FROM transaksi_bumdes t WHERE t.unit_id=u.id AND t.jenis IN ('pembelian','pengeluaran') AND YEAR(t.tgl_transaksi)=?),0) peng FROM unit_usaha u WHERE u.bumdes_id=? ORDER BY u.nama", [$tahun, $tahun, $bumdes['id'] ?? 0]);
$totalPend = array_sum(array_column($unitList, 'pend'));
$totalPeng = array_sum(array_column($unitList, 'peng'));
?>
<h2>LAPORAN LABA RUGI BUMDes TAHUN <?= $tahun ?></h2>
<h1><?= sanitize($bumdes['nama'] ?? '') ?></h1>
<table>
    <tr><th>Unit Usaha</th><th>Jenis</th><th class="text-right">Pendapatan</th><th class="text-right">Pengeluaran</th><th class="text-right">Laba/Rugi</th></tr>
    <?php foreach ($unitList as $u):
        $laba = $u['pend'] - $u['peng'];
    ?>
    <tr>
        <td><?= sanitize($u['nama']) ?></td>
        <td><?= ucfirst($u['jenis']) ?></td>
        <td class="text-right"><?= number_format($u['pend'], 0, ',', '.') ?></td>
        <td class="text-right"><?= number_format($u['peng'], 0, ',', '.') ?></td>
        <td class="text-right" style="color:<?= $laba >= 0 ? 'green' : 'red' ?>"><?= number_format($laba, 0, ',', '.') ?></td>
    </tr>
    <?php endforeach; ?>
    <tr style="font-weight:bold;background:#f0f8f4">
        <td colspan="2">TOTAL</td>
        <td class="text-right"><?= number_format($totalPend, 0, ',', '.') ?></td>
        <td class="text-right"><?= number_format($totalPeng, 0, ',', '.') ?></td>
        <td class="text-right" style="color:<?= ($totalPend-$totalPeng) >= 0 ? 'green' : 'red' ?>"><?= number_format($totalPend - $totalPeng, 0, ',', '.') ?></td>
    </tr>
</table>

<?php else: ?>
<h2>LAPORAN SIDESA</h2>
<p class="text-center">Pilih jenis laporan yang valid (apbdes, bumdes)</p>
<?php endif; ?>

<div style="margin-top:20px;text-align:right">
    <button onclick="window.print()" style="padding:8px 24px;background:#1a6b4a;color:white;border:none;border-radius:6px;cursor:pointer">
        🖨️ Cetak
    </button>
</div>
</body>
</html>
