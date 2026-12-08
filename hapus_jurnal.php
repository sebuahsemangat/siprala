<?php
session_start();
include 'koneksi.php';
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
$id_jurnal = filter_input(INPUT_POST, 'id_jurnal', FILTER_VALIDATE_INT);

if (!$id_jurnal || $id_jurnal <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'ID jurnal tidak valid.'
    ]);
    exit();
}

try {
    $stmt = $pdo->prepare("
        DELETE FROM jurnal_siswa
        WHERE id_jurnal = ? AND id_siswa = ?
    ");
    $stmt->execute([$id_jurnal, $id_siswa]);

    if ($stmt->rowCount() > 0) {
        echo json_encode([
            'success' => true,
            'message' => 'Data jurnal berhasil dihapus.'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Data jurnal tidak ditemukan atau Anda tidak memiliki akses.'
        ]);
    }
} catch (PDOException $e) {
    error_log("Error hapus_jurnal.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Gagal menghapus data jurnal.'
    ]);
}
