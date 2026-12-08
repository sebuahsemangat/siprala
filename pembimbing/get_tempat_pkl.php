<?php
session_start();
include '../koneksi.php';
header('Content-Type: application/json');

if (!isset($_SESSION['id_pembimbing'])) {
    echo json_encode(['success' => false, 'message' => 'Sesi habis']);
    exit;
}

try {
    $id_pembimbing = $_SESSION['id_pembimbing'];
    
    // Ambil tempat PKL yang dibina langsung atau memiliki siswa bimbingan dari pembimbing yg login
    $stmt = $pdo->prepare("
        SELECT DISTINCT tp.id_tempat, tp.nama_tempat
        FROM tempat_pkl tp
        LEFT JOIN siswa s ON tp.id_tempat = s.id_tempat
        WHERE tp.id_pembimbing = ? OR s.id_pembimbing = ?
        ORDER BY tp.nama_tempat ASC
    ");
    $stmt->execute([$id_pembimbing, $id_pembimbing]);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'data' => $data]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>