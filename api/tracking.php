<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$tiket = sanitize($_GET['tiket'] ?? '');

if (!$tiket) {
    echo json_encode(['found' => false]);
    exit;
}

$data = db()->fetchOne("SELECT no_tiket, judul, status, tgl_masuk, tgl_selesai FROM pengaduan WHERE no_tiket = ? AND publik = 1", [$tiket]);

if ($data) {
    echo json_encode([
        'found'  => true,
        'tiket'  => $data['no_tiket'],
        'judul'  => $data['judul'],
        'status' => ucfirst($data['status']),
        'tgl'    => date('d/m/Y', strtotime($data['tgl_masuk'])),
        'selesai'=> $data['tgl_selesai'] ? date('d/m/Y', strtotime($data['tgl_selesai'])) : null,
    ]);
} else {
    echo json_encode(['found' => false]);
}
