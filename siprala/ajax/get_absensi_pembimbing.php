<?php
// ajax/get_absensi_pembimbing.php - Mengambil data absensi mingguan pembimbing untuk modal
session_start();
header('Content-Type: application/json');
include '../koneksi.php';

if (!isset($_SESSION['admin_id']) && !isset($_SESSION['logged_in_admin'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Akses ditolak. Silakan login kembali.']);
    exit;
}

$id_pembimbing = filter_input(INPUT_POST, 'id_pembimbing', FILTER_VALIDATE_INT);
if (!$id_pembimbing) {
    $id_pembimbing = filter_input(INPUT_GET, 'id_pembimbing', FILTER_VALIDATE_INT);
}
$bulan = trim($_POST['bulan'] ?? $_GET['bulan'] ?? 'all');

if (!$id_pembimbing || $id_pembimbing <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'ID Pembimbing tidak valid.']);
    exit;
}

$bulan_indo = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

try {
    // 1. Ambil daftar bulan unik untuk pembimbing ini
    $stmt_months = $pdo->prepare("
        SELECT
            DATE_FORMAT(tanggal_monitoring, '%Y-%m') AS periode,
            MONTH(tanggal_monitoring) AS bulan_num,
            YEAR(tanggal_monitoring) AS tahun
        FROM absensi_mingguan
        WHERE id_pembimbing = ?
        GROUP BY periode, bulan_num, tahun
        ORDER BY periode DESC
    ");
    $stmt_months->execute([$id_pembimbing]);
    $months_raw = $stmt_months->fetchAll(PDO::FETCH_ASSOC);

    $months = [];
    foreach ($months_raw as $m) {
        $nama_bulan = $bulan_indo[(int)$m['bulan_num']] ?? 'Bulan ' . $m['bulan_num'];
        $months[] = [
            'periode' => $m['periode'],
            'label' => $nama_bulan . ' ' . $m['tahun']
        ];
    }

    // 2. Ambil data absensi mingguan pembimbing
    $sql = "
        SELECT
            am.id_absensi_mingguan,
            am.minggu_ke,
            am.tanggal_monitoring,
            am.platform,
            am.platform_lainnya,
            am.catatan,
            am.foto_bukti,
            tp.nama_tempat
        FROM absensi_mingguan am
        LEFT JOIN tempat_pkl tp ON am.id_tempat = tp.id_tempat
        WHERE am.id_pembimbing = :id_pembimbing
    ";
    $params = [':id_pembimbing' => $id_pembimbing];

    if ($bulan !== 'all' && preg_match('/^\d{4}-\d{2}$/', $bulan)) {
        $sql .= " AND DATE_FORMAT(am.tanggal_monitoring, '%Y-%m') = :bulan";
        $params[':bulan'] = $bulan;
    }

    $sql .= " ORDER BY am.tanggal_monitoring DESC, am.minggu_ke DESC, am.id_absensi_mingguan DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $data = [];
    foreach ($rows as $row) {
        $platform_display = $row['platform'];
        if ($row['platform'] === 'Lainnya' && !empty($row['platform_lainnya'])) {
            $platform_display = 'Lainnya (' . $row['platform_lainnya'] . ')';
        }

        $data[] = [
            'id_absensi_mingguan' => (int)$row['id_absensi_mingguan'],
            'tanggal_monitoring' => $row['tanggal_monitoring'],
            'tanggal_display' => date('d-m-Y', strtotime($row['tanggal_monitoring'])),
            'minggu_ke' => (int)$row['minggu_ke'],
            'nama_tempat' => $row['nama_tempat'] ?? '-',
            'platform' => $platform_display,
            'catatan' => $row['catatan'],
            'foto_bukti' => !empty($row['foto_bukti']) ? '../' . ltrim($row['foto_bukti'], '/') : ''
        ];
    }

    echo json_encode([
        'status' => 'success',
        'data' => $data,
        'months' => $months,
        'total' => count($data)
    ]);
} catch (PDOException $e) {
    error_log("Error get_absensi_pembimbing.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Gagal mengambil data absensi pembimbing.']);
}
