<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
Auth::check();

$id   = (int)($_GET['id'] ?? 0);
$data = db()->fetchOne("SELECT ps.*, js.nama as jenis_nama, js.template FROM permohonan_surat ps LEFT JOIN jenis_surat js ON ps.jenis_surat_id = js.id WHERE ps.id = ? AND ps.status = 'selesai'", [$id]);

if (!$data) {
    die('Surat tidak ditemukan atau belum selesai diproses.');
}

$desa      = getDesa();
$penduduk  = db()->fetchOne("SELECT * FROM penduduk WHERE nik = ?", [$data['pemohon_nik']]);
$noSurat   = 'SRT/' . $data['jenis_surat_id'] . '/' . date('Y', strtotime($data['tgl_selesai'] ?? 'now')) . '/' . str_pad($data['id'], 4, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= sanitize($data['jenis_nama']) ?> - <?= sanitize($data['pemohon_nama']) ?></title>
    <style>
        body { font-family: 'Times New Roman', serif; font-size: 13pt; margin: 0; padding: 20px 40px; color: #000; }
        .kop { display: flex; align-items: center; gap: 20px; border-bottom: 4px double #000; padding-bottom: 10px; margin-bottom: 16px; }
        .kop-icon { width: 90px; height: 90px; border: 2px solid #000; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 40px; }
        .kop-text h2 { font-size: 18pt; margin: 0 0 2px; font-weight: bold; text-transform: uppercase; }
        .kop-text h3 { font-size: 15pt; margin: 0 0 2px; text-transform: uppercase; }
        .kop-text p { font-size: 10pt; margin: 0; }
        .judul-surat { text-align: center; margin: 24px 0 8px; }
        .judul-surat h3 { font-size: 14pt; font-weight: bold; text-decoration: underline; text-transform: uppercase; margin: 0; }
        .no-surat { text-align: center; font-size: 12pt; margin-bottom: 24px; }
        .isi p { text-align: justify; margin: 8px 0; line-height: 1.8; }
        .identitas { margin: 16px 40px; }
        .identitas table { width: 100%; }
        .identitas td:first-child { width: 200px; font-weight: normal; }
        .identitas td:nth-child(2) { width: 10px; }
        .ttd { margin-top: 40px; display: flex; justify-content: flex-end; }
        .ttd-box { text-align: center; width: 280px; }
        .ttd-space { height: 80px; }
        @media print { button { display: none !important; } }
        .print-btn { position: fixed; top: 20px; right: 20px; padding: 8px 20px; background: #1a6b4a; color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 13px; }
    </style>
</head>
<body>
<button class="print-btn" onclick="window.print()">🖨️ Cetak Surat</button>

<!-- KOP SURAT -->
<div class="kop">
    <div class="kop-icon">🏘️</div>
    <div class="kop-text">
        <h2>PEMERINTAH DESA <?= strtoupper(sanitize($desa['nama_desa'] ?? '')) ?></h2>
        <h3>KECAMATAN <?= strtoupper(sanitize($desa['kecamatan'] ?? '')) ?></h3>
        <p>Kabupaten <?= sanitize($desa['kabupaten'] ?? '') ?> - Provinsi <?= sanitize($desa['provinsi'] ?? '') ?></p>
        <p>Alamat: <?= sanitize($desa['alamat'] ?? '') ?> | Telp: <?= sanitize($desa['telepon'] ?? '') ?> | Email: <?= sanitize($desa['email'] ?? '') ?></p>
    </div>
</div>

<!-- JUDUL SURAT -->
<div class="judul-surat">
    <h3><?= strtoupper(sanitize($data['jenis_nama'])) ?></h3>
</div>
<div class="no-surat">Nomor: <?= $noSurat ?></div>

<!-- ISI SURAT -->
<div class="isi">
    <p>Yang bertanda tangan di bawah ini, Kepala Desa <?= sanitize($desa['nama_desa'] ?? '') ?> Kecamatan <?= sanitize($desa['kecamatan'] ?? '') ?> Kabupaten <?= sanitize($desa['kabupaten'] ?? '') ?>, dengan ini menerangkan bahwa:</p>

    <div class="identitas">
        <table>
            <tr><td>Nama</td><td>:</td><td><strong><?= sanitize($data['pemohon_nama']) ?></strong></td></tr>
            <tr><td>NIK</td><td>:</td><td><?= sanitize($data['pemohon_nik'] ?? '-') ?></td></tr>
            <?php if ($penduduk): ?>
            <tr><td>Tempat, Tgl Lahir</td><td>:</td><td><?= sanitize($penduduk['tempat_lahir'] ?? '-') ?>, <?= formatTanggal($penduduk['tgl_lahir'] ?? null) ?></td></tr>
            <tr><td>Jenis Kelamin</td><td>:</td><td><?= $penduduk['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></td></tr>
            <tr><td>Agama</td><td>:</td><td><?= sanitize($penduduk['agama'] ?? '-') ?></td></tr>
            <tr><td>Pekerjaan</td><td>:</td><td><?= sanitize($penduduk['pekerjaan'] ?? '-') ?></td></tr>
            <tr><td>Status Perkawinan</td><td>:</td><td><?= sanitize($penduduk['status_perkawinan'] ?? '-') ?></td></tr>
            <?php endif; ?>
            <tr><td>Keperluan</td><td>:</td><td><?= sanitize($data['keperluan']) ?></td></tr>
        </table>
    </div>

    <p>Adalah benar-benar warga Desa <?= sanitize($desa['nama_desa'] ?? '') ?> yang berdomisili di wilayah Desa <?= sanitize($desa['nama_desa'] ?? '') ?> Kecamatan <?= sanitize($desa['kecamatan'] ?? '') ?>.</p>

    <p>Surat keterangan ini dibuat berdasarkan data administrasi kependudukan yang ada, untuk dipergunakan sebagaimana mestinya.</p>

    <p>Demikian surat keterangan ini dibuat dengan sebenar-benarnya untuk dapat dipergunakan seperlunya.</p>
</div>

<!-- TANDA TANGAN -->
<div class="ttd">
    <div class="ttd-box">
        <p><?= sanitize($desa['nama_desa'] ?? '') ?>, <?= formatTanggal(date('Y-m-d')) ?></p>
        <p><strong>KEPALA DESA <?= strtoupper(sanitize($desa['nama_desa'] ?? '')) ?></strong></p>
        <div class="ttd-space"></div>
        <p style="border-top:1px solid #000;padding-top:4px"><strong><?= sanitize($desa['kepala_desa'] ?? '....................') ?></strong></p>
    </div>
</div>

<div style="margin-top:30px;padding:10px;background:#f5f5f5;border:1px solid #ddd;font-size:10pt">
    <strong>Info Dokumen:</strong> Diterbitkan melalui Sistem Informasi Desa (SIDESA) | 
    No. Permohonan: <?= sanitize($data['no_permohonan']) ?> | 
    Tgl Diterbitkan: <?= formatTanggal($data['tgl_selesai'] ?? date('Y-m-d')) ?>
</div>
</body>
</html>
