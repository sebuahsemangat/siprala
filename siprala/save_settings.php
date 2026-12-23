<?php
// save_settings.php - Proses Update Settings via AJAX
header('Content-Type: application/json');

session_start();
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Akses ditolak. Silakan login sebagai admin.']);
    exit;
}

include 'koneksi.php'; // Pastikan koneksi.php tersedia

$response = ['success' => false, 'message' => 'Gagal memperbarui pengaturan.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ambil dan bersihkan data POST
    $id_settings = $_POST['id_settings'] ?? 1; // Default ke ID 1
    $format_nomor_surat = $_POST['format_nomor_surat'] ?? '';
    $nama_sekolah = $_POST['nama_sekolah'] ?? '';
    $tgl_mulai = $_POST['tgl_mulai'] ?? date('Y-m-d');
    $tgl_selesai = $_POST['tgl_selesai'] ?? date('Y-m-d');
    $nama_kepsek = $_POST['nama_kepsek'] ?? '';
    // Normalisasi nomor WA admin ke format internasional (62...)
    $wa_admin = preg_replace('/\D+/', '', $_POST['wa_admin'] ?? '');
    if (strpos($wa_admin, '0') === 0) {
        $wa_admin = '62' . substr($wa_admin, 1);
    }
    if (!preg_match('/^62\d{8,13}$/', $wa_admin)) {
        $response['message'] = 'Nomor WhatsApp admin tidak valid. Gunakan nomor Indonesia yang benar, contoh 082214820486.';
        echo json_encode($response);
        exit;
    }
    
    // Pastikan ID yang diupdate adalah 1 (atau sesuai kebutuhan)
    if ($id_settings != 1) {
        $response['message'] = 'ID Settings tidak valid.';
        echo json_encode($response);
        exit;
    }

    // Query UPDATE
    $sql = "UPDATE settings SET 
                format_nomor_surat = ?,
                nama_sekolah = ?,
                tgl_mulai = ?,
                tgl_selesai = ?,
                nama_kepsek = ?,
                wa_admin = ?
            WHERE id_settings = ?";
            
    $stmt = $koneksi->prepare($sql);
    
    // Bind parameter
    $stmt->bind_param("ssssssi", 
        $format_nomor_surat, 
        $nama_sekolah, 
        $tgl_mulai, 
        $tgl_selesai, 
        $nama_kepsek,
        $wa_admin,
        $id_settings // Bind ID 1
    );

    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = 'Pengaturan berhasil diperbarui!';
    } else {
        $response['message'] = 'Gagal menjalankan query: ' . $stmt->error;
    }

    $stmt->close();
}

$koneksi->close();
echo json_encode($response);
?>