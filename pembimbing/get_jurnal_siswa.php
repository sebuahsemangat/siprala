<?php
session_start();
include '../koneksi.php';
header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || !isset($_SESSION['id_pembimbing'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Akses ditolak. Silakan login kembali.'
    ]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Method tidak valid.'
    ]);
    exit();
}

$id_pembimbing = (int) $_SESSION['id_pembimbing'];
$id_siswa = filter_input(INPUT_POST, 'id_siswa', FILTER_VALIDATE_INT);

if (!$id_siswa || $id_siswa <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'ID Siswa harus diisi.'
    ]);
    exit();
}

try {
    // Pastikan siswa termasuk bimbingan pembimbing yang login
    $stmt_check = $pdo->prepare("
        SELECT COUNT(*)
        FROM siswa
        WHERE id_siswa = ? AND id_pembimbing = ?
    ");
    $stmt_check->execute([$id_siswa, $id_pembimbing]);

    if ($stmt_check->fetchColumn() == 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Siswa tidak ditemukan dalam daftar bimbingan Anda.'
        ]);
        exit();
    }

    // Informasi siswa
    $stmt_info = $pdo->prepare("
        SELECT s.kontak_siswa, tp.nama_tempat
        FROM siswa s
        LEFT JOIN tempat_pkl tp ON s.id_tempat = tp.id_tempat
        WHERE s.id_siswa = ?
    ");
    $stmt_info->execute([$id_siswa]);
    $info_siswa = $stmt_info->fetch(PDO::FETCH_ASSOC);

    // Data jurnal siswa
    $stmt = $pdo->prepare("
        SELECT id_jurnal, tanggal, uraian_pekerjaan, created_at
        FROM jurnal_siswa
        WHERE id_siswa = ?
        ORDER BY tanggal DESC, id_jurnal DESC
    ");
    $stmt->execute([$id_siswa]);
    $jurnal = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $formatted_data = [];
    foreach ($jurnal as $row) {
        $formatted_data[] = [
            'id_jurnal' => (int) $row['id_jurnal'],
            'tanggal' => $row['tanggal'],
            'tanggal_display' => date('d-m-Y', strtotime($row['tanggal'])),
            'uraian_pekerjaan' => $row['uraian_pekerjaan']
        ];
    }

    echo json_encode([
        'success' => true,
        'data' => $formatted_data,
        'total' => count($formatted_data),
        'info_siswa' => [
            'kontak_siswa' => $info_siswa['kontak_siswa'] ?? null,
            'nama_tempat' => $info_siswa['nama_tempat'] ?? null
        ]
    ]);
} catch (PDOException $e) {
    error_log("Error di get_jurnal_siswa.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Gagal mengambil data jurnal dari database.'
    ]);
}
