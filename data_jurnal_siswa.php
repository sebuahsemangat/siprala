<?php
session_start();
include 'koneksi.php';
date_default_timezone_set('Asia/Jakarta');
header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || !isset($_SESSION['id_siswa'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Akses ditolak. Silakan login kembali.',
        'data' => []
    ]);
    exit();
}

$id_siswa = (int) $_SESSION['id_siswa'];

try {
    $stmt = $pdo->prepare("
        SELECT id_jurnal, tanggal, uraian_pekerjaan, created_at
        FROM jurnal_siswa
        WHERE id_siswa = ?
        ORDER BY tanggal DESC, id_jurnal DESC
    ");
    $stmt->execute([$id_siswa]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $data = [];
    foreach ($rows as $row) {
        $data[] = [
            'id_jurnal' => (int) $row['id_jurnal'],
            'tanggal' => $row['tanggal'],
            'tanggal_display' => date('d-m-Y', strtotime($row['tanggal'])),
            'uraian_pekerjaan' => $row['uraian_pekerjaan']
        ];
    }

    echo json_encode([
        'success' => true,
        'data' => $data
    ]);
} catch (PDOException $e) {
    error_log("Error data_jurnal_siswa.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Gagal mengambil data jurnal.',
        'data' => []
    ]);
}
