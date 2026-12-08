<?php
session_start();
include 'koneksi.php';
date_default_timezone_set('Asia/Jakarta');
header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || !isset($_SESSION['id_siswa'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Akses ditolak. Silakan login kembali.'
    ]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Metode permintaan tidak valid.'
    ]);
    exit();
}

$id_siswa = (int) $_SESSION['id_siswa'];
$tanggal = trim($_POST['tanggal'] ?? '');
$uraian_pekerjaan = trim($_POST['uraian_pekerjaan'] ?? '');

$dateObj = DateTime::createFromFormat('Y-m-d', $tanggal);
if (!$dateObj || $dateObj->format('Y-m-d') !== $tanggal) {
    echo json_encode([
        'success' => false,
        'message' => 'Format tanggal tidak valid.'
    ]);
    exit();
}

if ($uraian_pekerjaan === '') {
    echo json_encode([
        'success' => false,
        'message' => 'Uraian pekerjaan wajib diisi.'
    ]);
    exit();
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO jurnal_siswa (id_siswa, tanggal, uraian_pekerjaan)
        VALUES (?, ?, ?)
    ");
    $stmt->execute([$id_siswa, $tanggal, $uraian_pekerjaan]);

    echo json_encode([
        'success' => true,
        'message' => 'Jurnal kegiatan berhasil disimpan.'
    ]);
} catch (PDOException $e) {
    error_log("Error simpan_jurnal.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Gagal menyimpan jurnal kegiatan ke database.'
    ]);
}
