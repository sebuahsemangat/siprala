<?php
session_start();
include 'koneksi.php';

// 1. Pengamanan (Cek Login)
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    $_SESSION['login_error'] = 'Anda harus login untuk mengakses halaman ini.';
    header('Location: index.php');
    exit();
}

// Ambil data siswa dari session
$id_siswa = $_SESSION['id_siswa'] ?? 0;
$nama_siswa = $_SESSION['nama_siswa'] ?? 'Siswa';
$kelas_siswa = $_SESSION['kelas_siswa'] ?? '';
$password_status = $_SESSION['password_status'] ?? '1';

// 2. Validasi Password Status
if ($password_status == 0) {
    header('Location: ganti_password.php');
    exit();
}

// 3. Ambil data lengkap siswa termasuk tempat PKL dan pembimbing
try {
    $stmt = $pdo->prepare("
        SELECT 
            s.nama_siswa,
            s.kelas,
            s.kontak_siswa,
            tp.nama_tempat,
            p.nama_pembimbing,
            p.kontak_pembimbing
        FROM 
            siswa s
        LEFT JOIN 
            tempat_pkl tp ON s.id_tempat = tp.id_tempat
        LEFT JOIN 
            pembimbing p ON s.id_pembimbing = p.id_pembimbing
        WHERE 
            s.id_siswa = ?
    ");
    $stmt->execute([$id_siswa]);
    $data_siswa = $stmt->fetch(PDO::FETCH_ASSOC);

    // Set default jika data tidak ditemukan
    $nama_tempat = $data_siswa['nama_tempat'] ?? 'Belum ditentukan';
    $nama_pembimbing = $data_siswa['nama_pembimbing'] ?? 'Belum ditentukan';
    $kontak_pembimbing = $data_siswa['kontak_pembimbing'] ?? '-';
    $kontak_siswa = $data_siswa['kontak_siswa'] ?? '-';
} catch (PDOException $e) {
    error_log("Error mengambil data siswa: " . $e->getMessage());
    $nama_tempat = 'Error';
    $nama_pembimbing = 'Error';
    $kontak_pembimbing = '-';
    $kontak_siswa = '-';
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absensi Harian Siswa PKL - SMK Informatika Sumedang</title>
    <link rel="shortcut icon" href="img/logo_ifsu.ico" type="image/x-icon">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/responsive/2.2.9/css/responsive.dataTables.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        html,
        body {
            height: 100%;
            background-color: #f5f7fa;
        }

        body {
            display: flex;
            flex-direction: column;
        }

        /* Navbar Modern */
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
            padding: 1rem 0;
        }

        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            letter-spacing: -0.5px;
        }

        .main-content {
            flex-grow: 1;
            margin-top: 30px;
            margin-bottom: 30px;
        }

        /* Profile Card */
        .profile-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 16px;
            padding: 24px;
            color: white;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
            margin-bottom: 24px;
            border: none;
        }

        .profile-header {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }

        .profile-avatar {
            width: 70px;
            height: 70px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            margin-right: 20px;
            backdrop-filter: blur(10px);
            border: 3px solid rgba(255, 255, 255, 0.3);
        }

        .profile-info h4 {
            margin: 0;
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .profile-info p {
            margin: 0;
            font-size: 14px;
            opacity: 0.9;
        }

        .profile-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
        }

        .profile-item {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            padding: 14px 16px;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .profile-item-label {
            font-size: 12px;
            opacity: 0.85;
            margin-bottom: 4px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }

        .profile-item-value {
            font-size: 15px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .profile-item-value i {
            opacity: 0.8;
        }

        /* Cards */
        .card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
            margin-bottom: 24px;
            overflow: hidden;
        }

        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 20px 24px;
        }

        .card-header h4 {
            margin: 0;
            font-size: 20px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-body {
            padding: 24px;
        }

        /* Form Styling */
        .form-label {
            font-weight: 600;
            color: #4a5568;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-control,
        .form-select {
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            padding: 12px 16px;
            font-size: 15px;
            transition: all 0.3s ease;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
            outline: none;
        }

        .form-control[readonly] {
            background-color: #f7fafc;
            cursor: not-allowed;
        }

        textarea.form-control {
            resize: vertical;
            min-height: 100px;
        }

        /* Keterangan Field - Hidden by default */
        #keteranganWrapper {
            display: none;
            animation: slideDown 0.3s ease-out;
        }

        #keteranganWrapper.show {
            display: block;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Button Styling */
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
            padding: 14px 24px;
            font-weight: 600;
            letter-spacing: 0.3px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }

        .btn-primary:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .btn-warning {
            background: #f59e0b;
            border: none;
            border-radius: 8px;
            padding: 8px 16px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-warning:hover {
            background: #d97706;
            transform: translateY(-1px);
        }

        /* Alert Styling */
        .alert {
            border-radius: 10px;
            border: none;
            padding: 14px 18px;
            font-size: 14px;
        }

        /* Status Indicators */
        .status-indicator {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }

        .status-success {
            background: #d1fae5;
            color: #065f46;
        }

        .status-warning {
            background: #fef3c7;
            color: #92400e;
        }

        .status-info {
            background: #dbeafe;
            color: #1e40af;
        }

        /* DataTables Styling */
        .table {
            font-size: 14px;
        }

        .table thead th {
            background-color: #f7fafc;
            color: #4a5568;
            font-weight: 600;
            border: none;
            padding: 12px;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .table tbody td {
            padding: 12px;
            vertical-align: middle;
        }

        /* Student Navigation Tabs */
        .student-nav-tabs {
            background: #ffffff;
            padding: 8px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 24px;
            display: flex;
            gap: 8px;
        }

        .student-nav-tabs .nav-link {
            flex: 1;
            text-align: center;
            border-radius: 8px;
            font-weight: 600;
            color: #4a5568;
            padding: 12px 16px;
            transition: all 0.25s ease;
        }

        .student-nav-tabs .nav-link:hover {
            background-color: #f0f4ff;
            color: #667eea;
        }

        .student-nav-tabs .nav-link.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.35);
        }

        .uraian-text {
            white-space: pre-wrap;
            word-break: break-word;
            min-width: 220px;
        }

        /* Footer */
        .footer {
            background: linear-gradient(135deg, #2d3748 0%, #1a202c 100%);
            color: white;
            padding: 20px 0;
            text-align: center;
            margin-top: auto;
            font-size: 14px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .profile-header {
                flex-direction: column;
                text-align: center;
            }

            .profile-avatar {
                margin-right: 0;
                margin-bottom: 15px;
            }

            .profile-details {
                grid-template-columns: 1fr;
            }

            .navbar-text {
                font-size: 13px;
            }
        }
    </style>
</head>

<body>

    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-clipboard-check me-2"></i>Absensi PKL
            </a>
            <div class="d-flex align-items-center">
                <a href="logout.php" class="btn btn-warning btn-sm">
                    <i class="fas fa-sign-out-alt me-1"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container main-content">

        <!-- Profile Card -->
        <div class="card profile-card">
            <div class="profile-header">
                <div class="profile-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <div class="profile-info">
                    <h4><?= htmlspecialchars($nama_siswa) ?></h4>
                    <p><i class="fas fa-graduation-cap me-2"></i><?= htmlspecialchars($kelas_siswa) ?></p>
                </div>
            </div>

            <div class="profile-details">
                <div class="profile-item">
                    <div class="profile-item-label">
                        <i class="fas fa-building me-1"></i> Tempat PKL
                    </div>
                    <div class="profile-item-value">
                        <?= htmlspecialchars($nama_tempat) ?>
                    </div>
                </div>

                <div class="profile-item">
                    <div class="profile-item-label">
                        <i class="fas fa-user-tie me-1"></i> Pembimbing
                    </div>
                    <div class="profile-item-value">
                        <?= htmlspecialchars($nama_pembimbing) ?>
                    </div>
                </div>

                <div class="profile-item">
                    <div class="profile-item-label">
                        <i class="fas fa-phone me-1"></i> Kontak Pembimbing
                    </div>
                    <div class="profile-item-value">
                        <?php if ($kontak_pembimbing != '-'): ?>
                            <a href="tel:<?= htmlspecialchars($kontak_pembimbing) ?>" class="text-white text-decoration-none">
                                <?= htmlspecialchars($kontak_pembimbing) ?>
                            </a>
                        <?php else: ?>
                            <?= htmlspecialchars($kontak_pembimbing) ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Menu Tab Siswa -->
        <ul class="nav nav-pills student-nav-tabs" id="studentTabs" role="tablist">
            <li class="nav-item flex-fill" role="presentation">
                <button class="nav-link active w-100" id="absensi-tab" data-bs-toggle="pill" data-bs-target="#tab-absensi" type="button" role="tab" aria-controls="tab-absensi" aria-selected="true">
                    <i class="fas fa-calendar-check me-2"></i>Absensi Harian
                </button>
            </li>
            <li class="nav-item flex-fill" role="presentation">
                <button class="nav-link w-100" id="jurnal-tab" data-bs-toggle="pill" data-bs-target="#tab-jurnal" type="button" role="tab" aria-controls="tab-jurnal" aria-selected="false">
                    <i class="fas fa-book-open me-2"></i>Jurnal Kegiatan
                </button>
            </li>
        </ul>

        <div class="tab-content" id="studentTabsContent">
            <div class="tab-pane fade show active" id="tab-absensi" role="tabpanel" aria-labelledby="absensi-tab">
                <!-- Form Absensi -->
        <div class="card">
            <div class="card-header text-white">
                <h4>
                    <i class="fas fa-calendar-check"></i>
                    Form Absensi Harian
                </h4>
            </div>
            <div class="card-body">
                <form id="formAbsensi" method="POST" enctype="multipart/form-data">

                    <div class="mb-3">
                        <label for="jam_masuk" class="form-label">
                            <i class="fas fa-clock me-2"></i>Jam Masuk
                        </label>
                        <input type="text" class="form-control" id="jam_masuk" name="jam_masuk" readonly placeholder="Sedang mengambil waktu...">
                    </div>

                    <div class="mb-3">
                        <label for="status" class="form-label">
                            <i class="fas fa-list-check me-2"></i>Status Kehadiran
                        </label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="Hadir">Hadir</option>
                            <option value="Sakit">Sakit</option>
                            <option value="Izin">Izin</option>
                        </select>
                    </div>

                    <!-- Keterangan Field (Conditional) -->
                    <div class="mb-3" id="keteranganWrapper">
                        <label for="keterangan" class="form-label">
                            <i class="fas fa-comment-dots me-2"></i>Keterangan <span class="text-danger">*</span>
                        </label>
                        <textarea class="form-control" id="keterangan" name="keterangan" rows="3" placeholder="Jelaskan alasan sakit/izin Anda..."></textarea>
                        <div class="form-text">Wajib diisi jika status Sakit atau Izin</div>
                    </div>

                    <input type="hidden" id="lokasi_masuk" name="lokasi_masuk">

                    <!-- Status GPS -->
                    <div class="mb-3">
                        <div id="statusGPS"></div>
                    </div>

                    <div class="mb-3">
                        <label for="foto_bukti" class="form-label">
                            <i class="fas fa-camera me-2"></i>Foto Bukti (Selfie/Aktivitas)
                        </label>
                        <input class="form-control" type="file" id="foto_bukti" name="foto_bukti_original" accept="image/*" required>

                        <div class="mt-2">
                            <div class="form-text text-muted" id="kompresiInfo">Pilih foto untuk melihat status kompresi.</div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100" id="submitButton" disabled>
                        <i class="fas fa-paper-plane me-2"></i>
                        Absen Sekarang (Tunggu Kompresi & Lokasi)
                    </button>

                    <div class="mt-3" id="responseMessage"></div>
                </form>
            </div>
        </div>

        <!-- Riwayat Absensi -->
        <div class="card">
            <div class="card-header text-white">
                <h4>
                    <i class="fas fa-history"></i>
                    Riwayat Absensi Saya
                </h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="dataAbsensiSiswa" class="table table-hover dt-responsive nowrap" style="width:100%">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Jam Masuk</th>
                                <th>Status</th>
                                <th>Keterangan</th>
                                <th>Lokasi</th>
                                <th>Bukti Foto</th>
                                <th>Terdeteksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
            </div>

            <div class="tab-pane fade" id="tab-jurnal" role="tabpanel" aria-labelledby="jurnal-tab">
                <!-- Form Input Jurnal -->
                <div class="card">
                    <div class="card-header text-white">
                        <h4>
                            <i class="fas fa-pen-to-square"></i>
                            Input Jurnal Pekerjaan
                        </h4>
                    </div>
                    <div class="card-body">
                        <form id="formJurnal" method="POST">
                            <div class="mb-3">
                                <label for="tanggal_jurnal" class="form-label">
                                    <i class="fas fa-calendar-day me-2"></i>Tanggal <span class="text-danger">*</span>
                                </label>
                                <input type="date" class="form-control" id="tanggal_jurnal" name="tanggal" value="<?= date('Y-m-d') ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="uraian_pekerjaan" class="form-label">
                                    <i class="fas fa-tasks me-2"></i>Uraian Pekerjaan <span class="text-danger">*</span>
                                </label>
                                <textarea class="form-control" id="uraian_pekerjaan" name="uraian_pekerjaan" rows="4" placeholder="Tuliskan uraian pekerjaan atau kegiatan PKL yang dilakukan..." required></textarea>
                                <div class="form-text text-muted">
                                    <i class="fas fa-info-circle me-1"></i>Data jurnal yang sudah disimpan tidak dapat diedit, namun dapat dihapus jika terdapat kesalahan.
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary w-100" id="submitJurnalButton">
                                <i class="fas fa-save me-2"></i>Simpan Jurnal
                            </button>

                            <div class="mt-3" id="jurnalResponseMessage"></div>
                        </form>
                    </div>
                </div>

                <!-- Riwayat Jurnal -->
                <div class="card">
                    <div class="card-header text-white">
                        <h4>
                            <i class="fas fa-book"></i>
                            Riwayat Jurnal Saya
                        </h4>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="dataJurnalSiswa" class="table table-hover" style="width:100%">
                                <thead>
                                    <tr>
                                        <th style="width: 130px;">Tanggal</th>
                                        <th>Uraian Pekerjaan</th>
                                        <th style="width: 100px;" class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <footer class="footer">
        <i class="fas fa-copyright me-1"></i> <?= date('Y') ?> SMK Informatika Sumedang. All rights reserved.
        <p>Developed by Tefa Ifsu</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/responsive/2.2.9/js/dataTables.responsive.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/exif-js"></script>

    <script>
        let compressedFile = null;
        let dataTableAbsensi;
        let locationObtained = false;
        // Data anti-fake dari foto ASLI (sebelum kompresi menghapus EXIF)
        let fotoExif = { lat: null, lon: null, datetime: null };
        let fotoHash = null;
        let fotoLastModified = null;

        // =================================================================
        // 1. FUNGSI GPS (GEOLOCATION)
        // =================================================================
        function showPosition(position) {
            const latitude = position.coords.latitude;
            const longitude = position.coords.longitude;
            const accuracy = position.coords.accuracy;

            // Akurasi GPS terlalu rendah: minta cari tempat terbuka.
            // Akurasi tidak dikirim/dicatat ke server (keputusan tuan Apep).
            if (accuracy > 150) {
                $('#statusGPS').html('<div class="status-indicator status-warning"><i class="fas fa-exclamation-triangle"></i>Akurasi GPS rendah (' + Math.round(accuracy) + 'm). Cari tempat terbuka.</div>');
                locationObtained = false;
                $('#submitButton').prop('disabled', true).html('<i class="fas fa-satellite-dish me-2"></i>Akurasi Lokasi Rendah');
                return;
            }

            // Anti fake GPS: akurasi persis 0/1 m tidak wajar untuk GPS asli.
            if (accuracy === 0 || accuracy === 1) {
                $('#statusGPS').html('<div class="status-indicator status-warning"><i class="fas fa-user-shield"></i>Aktivitas mencurigakan terdeteksi (Accuracy check).</div>');
                $('#responseMessage').html('<div class="alert alert-danger"><i class="fas fa-user-shield me-2"></i><strong>Peringatan Keamanan!</strong><br>Aplikasi mendeteksi penggunaan Fake GPS. Mohon gunakan GPS asli perangkat Anda.</div>');
                locationObtained = false;
                $('#submitButton').prop('disabled', true).html('<i class="fas fa-ban me-2"></i>Fake GPS Terdeteksi');
                return;
            }

            $('#lokasi_masuk').val(latitude + "," + longitude);
            locationObtained = true;

            if (compressedFile) {
                $('#submitButton').prop('disabled', false).html('<i class="fas fa-paper-plane me-2"></i>Absen Sekarang');
            } else {
                $('#submitButton').html('<i class="fas fa-camera me-2"></i>Pilih Foto Absensi');
            }

            $('#statusGPS').html('<div class="status-indicator status-success"><i class="fas fa-check-circle"></i>Lokasi GPS Akurat (' + Math.round(accuracy) + 'm)</div>');
        }

        function showError(error) {
            let errorMsg = "Gagal mengambil lokasi. ";
            switch (error.code) {
                case error.PERMISSION_DENIED:
                    errorMsg += "Izin lokasi ditolak.";
                    break;
                case error.POSITION_UNAVAILABLE:
                    errorMsg += "Lokasi tidak tersedia.";
                    break;
                case error.TIMEOUT:
                    errorMsg += "Waktu habis.";
                    break;
                case error.UNKNOWN_ERROR:
                    errorMsg += "Error tidak diketahui.";
                    break;
            }

            $('#statusGPS').html('<div class="status-indicator status-warning"><i class="fas fa-exclamation-triangle"></i>' + errorMsg + '</div>');
            $('#responseMessage').html('<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i>Absensi memerlukan akses lokasi GPS.</div>');
            $('#submitButton').prop('disabled', true).html('<i class="fas fa-ban me-2"></i>Perlu Akses Lokasi');
        }

        function getLocation() {
            $('#submitButton').prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Mencari Lokasi GPS...');
            $('#statusGPS').html('<div class="status-indicator status-info"><i class="fas fa-satellite-dish"></i>Mengambil lokasi GPS...</div>');

            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(showPosition, showError, {
                    enableHighAccuracy: true,
                    timeout: 8000,
                    maximumAge: 0
                });
            } else {
                $('#statusGPS').html('<div class="status-indicator status-warning"><i class="fas fa-times-circle"></i>Browser tidak mendukung GPS</div>');
                $('#responseMessage').html('<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i>Browser tidak mendukung geolocation.</div>');
            }
        }


        // === ANTI-FAKE HELPERS START ===
        // Konversi koordinat EXIF (derajat, menit, detik) ke desimal.
        function exifGpsToDecimal(coord, ref) {
            if (!coord || coord.length < 3) return null;
            const dec = Number(coord[0]) + Number(coord[1]) / 60 + Number(coord[2]) / 3600;
            if (!isFinite(dec)) return null;
            return (ref === 'S' || ref === 'W') ? -dec : dec;
        }

        // Parse EXIF DateTimeOriginal "YYYY:MM:DD HH:MM:SS" -> "YYYY-MM-DD".
        function parseExifDate(exifDatetime) {
            if (!exifDatetime) return null;
            const m = String(exifDatetime).trim().match(/^(\d{4}):(\d{2}):(\d{2})[ T](\d{2}):(\d{2}):(\d{2})/);
            if (!m) return null;
            const y = +m[1], mo = +m[2], d = +m[3];
            const dt = new Date(Date.UTC(y, mo - 1, d));
            if (dt.getUTCFullYear() !== y || dt.getUTCMonth() !== mo - 1 || dt.getUTCDate() !== d) return null;
            return m[1] + '-' + m[2] + '-' + m[3];
        }

        // Tanggal hari ini format YYYY-MM-DD menurut jam perangkat siswa.
        function todayLocalYmd(now) {
            const d = now || new Date();
            const p = n => String(n).padStart(2, '0');
            return d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate());
        }

        // Jarak haversine dalam meter.
        function getDistanceMeters(lat1, lon1, lat2, lon2) {
            const R = 6371000;
            const phi1 = lat1 * Math.PI / 180, phi2 = lat2 * Math.PI / 180;
            const dPhi = (lat2 - lat1) * Math.PI / 180;
            const dLambda = (lon2 - lon1) * Math.PI / 180;
            const a = Math.sin(dPhi / 2) * Math.sin(dPhi / 2)
                + Math.cos(phi1) * Math.cos(phi2) * Math.sin(dLambda / 2) * Math.sin(dLambda / 2);
            return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        }
        // === ANTI-FAKE HELPERS END ===

        // Baca EXIF foto asli (GPS + waktu jepret). Resolve selalu, null bila tidak ada.
        function readFotoExif(file) {
            return new Promise(resolve => {
                const kosong = { lat: null, lon: null, datetime: null };
                if (typeof EXIF === 'undefined') return resolve(kosong);
                try {
                    EXIF.getData(file, function() {
                        resolve({
                            lat: exifGpsToDecimal(EXIF.getTag(this, 'GPSLatitude'), EXIF.getTag(this, 'GPSLatitudeRef') || 'N'),
                            lon: exifGpsToDecimal(EXIF.getTag(this, 'GPSLongitude'), EXIF.getTag(this, 'GPSLongitudeRef') || 'E'),
                            datetime: EXIF.getTag(this, 'DateTimeOriginal') || EXIF.getTag(this, 'DateTime') || null
                        });
                    });
                } catch (e) { resolve(kosong); }
            });
        }

        // SHA-256 foto asli untuk deteksi foto yang sama dipakai berulang.
        // Butuh secure context (HTTPS/localhost); bila tidak tersedia, null.
        function hashFotoAsli(file) {
            if (!window.crypto || !crypto.subtle) return Promise.resolve(null);
            return file.arrayBuffer()
                .then(buf => crypto.subtle.digest('SHA-256', buf))
                .then(digest => Array.from(new Uint8Array(digest))
                    .map(b => b.toString(16).padStart(2, '0')).join(''))
                .catch(() => null);
        }

        // Peringatan dini (tidak memblokir): server yang memutuskan tanda.
        function peringatanFoto() {
            if ($('#status').val() !== 'Hadir') return '';
            const tglFoto = parseExifDate(fotoExif.datetime)
                || (fotoLastModified ? todayLocalYmd(new Date(fotoLastModified)) : null);
            if (tglFoto && tglFoto !== todayLocalYmd()) {
                return 'Foto ini tampaknya bukan diambil hari ini. Absensi tetap bisa dikirim, tetapi akan diberi catatan verifikasi untuk pembimbing.';
            }
            const loc = $('#lokasi_masuk').val().split(',');
            if (fotoExif.lat !== null && fotoExif.lon !== null && loc.length === 2 && loc[0]) {
                const jarak = getDistanceMeters(fotoExif.lat, fotoExif.lon, parseFloat(loc[0]), parseFloat(loc[1]));
                if (jarak > 500) {
                    return 'Lokasi pengambilan foto berjarak ' + Math.round(jarak) + ' m dari lokasi GPS Anda. Absensi tetap bisa dikirim, tetapi akan diberi catatan verifikasi untuk pembimbing.';
                }
            }
            return '';
        }

        // =================================================================
        // 2. FUNGSI KOMPRESI GAMBAR
        // =================================================================
        function compressImage(file) {
            return new Promise((resolve, reject) => {
                const reader = new FileReader();
                reader.readAsDataURL(file);

                reader.onload = event => {
                    const img = new Image();
                    img.src = event.target.result;
                    img.onload = () => {
                        const canvas = document.createElement('canvas');
                        const MAX_SIZE = 1024;
                        let width = img.width;
                        let height = img.height;

                        if (width > height) {
                            if (width > MAX_SIZE) {
                                height *= MAX_SIZE / width;
                                width = MAX_SIZE;
                            }
                        } else {
                            if (height > MAX_SIZE) {
                                width *= MAX_SIZE / height;
                                height = MAX_SIZE;
                            }
                        }

                        canvas.width = width;
                        canvas.height = height;

                        const ctx = canvas.getContext('2d');
                        ctx.drawImage(img, 0, 0, width, height);

                        // Watermark tanggal-jam-koordinat saat absen.
                        const now = new Date();
                        const p2 = n => String(n).padStart(2, '0');
                        const tglJam = p2(now.getDate()) + '-' + p2(now.getMonth() + 1) + '-' + now.getFullYear()
                            + ' ' + p2(now.getHours()) + ':' + p2(now.getMinutes()) + ':' + p2(now.getSeconds());
                        const koordinat = $('#lokasi_masuk').val() || '-';
                        const fontSize = Math.max(14, Math.round(width * 0.028));
                        const barHeight = fontSize * 2.6;
                        ctx.fillStyle = 'rgba(0,0,0,0.55)';
                        ctx.fillRect(0, height - barHeight, width, barHeight);
                        ctx.fillStyle = '#ffffff';
                        ctx.font = 'bold ' + fontSize + 'px sans-serif';
                        ctx.fillText(tglJam, 12, height - barHeight + fontSize * 1.15);
                        ctx.font = fontSize + 'px sans-serif';
                        ctx.fillText(koordinat, 12, height - fontSize * 0.45);

                        canvas.toBlob(blob => {
                            resolve(blob);
                        }, 'image/jpeg', 0.7);
                    };
                    img.onerror = reject;
                };
                reader.onerror = reject;
            });
        }

        // =================================================================
        // 3. FUNGSI TOGGLE KETERANGAN
        // =================================================================
        function toggleKeterangan() {
            const status = $('#status').val();
            const keteranganWrapper = $('#keteranganWrapper');
            const keteranganField = $('#keterangan');

            if (status === 'Sakit' || status === 'Izin') {
                keteranganWrapper.addClass('show');
                keteranganField.prop('required', true);
            } else {
                keteranganWrapper.removeClass('show');
                keteranganField.prop('required', false);
                keteranganField.val(''); // Clear value when hidden
            }
        }

        // =================================================================
        // 4. FUNGSI DATA TABLES
        // =================================================================
        function loadAbsensiData() {
            if (dataTableAbsensi) {
                dataTableAbsensi.destroy();
            }

            dataTableAbsensi = $('#dataAbsensiSiswa').DataTable({
                responsive: true,
                processing: true,
                serverSide: true,
                ajax: {
                    url: 'data_absensi_siswa.php',
                    type: 'POST'
                },
                columns: [
                    { data: 'tanggal_absensi' },
                    { data: 'jam_masuk' },
                    { data: 'status' },
                    { data: 'keterangan' },
                    { data: 'lokasi_masuk' },
                    { data: 'foto_bukti' },
                    { data: 'keterangan_terdeteksi', defaultContent: '' }
                ],
                columnDefs: [
                    {
                        targets: 3,
                        render: function(data, type, row) {
                            if (type === 'display') {
                                if (data && data.trim() !== '') {
                                    return '<span class="text-muted">' + data + '</span>';
                                }
                                return '<span class="text-muted fst-italic">-</span>';
                            }
                            return data;
                        }
                    },
                    {
                        targets: 4,
                        render: function(data, type, row) {
                            if (type === 'display' && data && data.includes(',')) {
                                return `<a href="https://www.google.com/maps/search/?api=1&query=${data}" target="_blank" class="btn btn-sm btn-info text-white"><i class="fas fa-map-marker-alt me-1"></i>Lihat Peta</a>`;
                            }
                            return data;
                        }
                    },
                    {
                        targets: 5,
                        render: function(data, type, row) {
                            if (type === 'display' && data) {
                                return `<button type="button" class="btn btn-sm btn-secondary" onclick="window.open('${data}', '_blank')"><i class="fas fa-image me-1"></i>Lihat Foto</button>`;
                            }
                            return '-';
                        }
                    }
                ],
                order: [[0, 'desc']],
                "language": {
                    "url": "//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json"
                }
            });
        }

        // =================================================================
        // 5. FUNGSI JURNAL KEGIATAN SISWA
        // =================================================================
        let dataTableJurnal;

        function escapeHtml(text) {
            if (!text) return '';
            return String(text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function loadJurnalData() {
            if ($.fn.DataTable.isDataTable('#dataJurnalSiswa')) {
                dataTableJurnal.ajax.reload(null, false);
                return;
            }

            dataTableJurnal = $('#dataJurnalSiswa').DataTable({
                responsive: true,
                ajax: {
                    url: 'data_jurnal_siswa.php',
                    type: 'GET',
                    dataSrc: 'data'
                },
                columns: [
                    {
                        data: 'tanggal',
                        render: function(data, type, row) {
                            return type === 'display' ? escapeHtml(row.tanggal_display) : data;
                        }
                    },
                    {
                        data: 'uraian_pekerjaan',
                        render: function(data, type) {
                            if (type === 'display') {
                                return '<div class="uraian-text">' + escapeHtml(data) + '</div>';
                            }
                            return data;
                        }
                    },
                    {
                        data: 'id_jurnal',
                        orderable: false,
                        searchable: false,
                        className: 'text-center',
                        render: function(data) {
                            return `<button type="button" class="btn btn-sm btn-danger btn-hapus-jurnal" data-id="${data}" title="Hapus Jurnal"><i class="fas fa-trash-alt me-1"></i>Hapus</button>`;
                        }
                    }
                ],
                order: [[0, 'desc']],
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json'
                }
            });
        }

        // =================================================================
        // MAIN READY FUNCTION
        // =================================================================
        $(document).ready(function() {
            loadAbsensiData();
            loadJurnalData();
            getLocation();

            // Adjust DataTables saat berpindah tab
            $('button[data-bs-toggle="pill"]').on('shown.bs.tab', function(e) {
                if (e.target.id === 'jurnal-tab' && dataTableJurnal) {
                    dataTableJurnal.columns.adjust().responsive.recalc();
                } else if (e.target.id === 'absensi-tab' && dataTableAbsensi) {
                    dataTableAbsensi.columns.adjust().responsive.recalc();
                }
            });

            // Submit Form Jurnal
            $('#formJurnal').on('submit', function(e) {
                e.preventDefault();

                const tanggal = $('#tanggal_jurnal').val().trim();
                const uraian = $('#uraian_pekerjaan').val().trim();

                if (!tanggal || !uraian) {
                    $('#jurnalResponseMessage').html('<div class="alert alert-warning"><i class="fas fa-exclamation-triangle me-2"></i>Tanggal dan uraian pekerjaan wajib diisi.</div>');
                    return;
                }

                const btn = $('#submitJurnalButton');
                $.ajax({
                    url: 'simpan_jurnal.php',
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        tanggal: tanggal,
                        uraian_pekerjaan: uraian
                    },
                    beforeSend: function() {
                        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Menyimpan...');
                        $('#jurnalResponseMessage').html('');
                    },
                    success: function(res) {
                        if (res.success) {
                            $('#jurnalResponseMessage').html(`<div class="alert alert-success"><i class="fas fa-check-circle me-2"></i>${escapeHtml(res.message)}</div>`);
                            $('#uraian_pekerjaan').val('');
                            if (dataTableJurnal) {
                                dataTableJurnal.ajax.reload(null, false);
                            }
                        } else {
                            $('#jurnalResponseMessage').html(`<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i>${escapeHtml(res.message)}</div>`);
                        }
                    },
                    error: function(xhr, status, error) {
                        $('#jurnalResponseMessage').html(`<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i>Gagal menyimpan jurnal: ${escapeHtml(error)}</div>`);
                    },
                    complete: function() {
                        btn.prop('disabled', false).html('<i class="fas fa-save me-2"></i>Simpan Jurnal');
                    }
                });
            });

            // Hapus Jurnal (tanpa fitur edit)
            $('#dataJurnalSiswa').on('click', '.btn-hapus-jurnal', function() {
                const idJurnal = $(this).data('id');
                if (!idJurnal) return;

                if (!confirm('Apakah Anda yakin ingin menghapus data jurnal ini? Data yang sudah dihapus tidak dapat dikembalikan.')) {
                    return;
                }

                const btn = $(this);
                $.ajax({
                    url: 'hapus_jurnal.php',
                    type: 'POST',
                    dataType: 'json',
                    data: { id_jurnal: idJurnal },
                    beforeSend: function() {
                        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
                    },
                    success: function(res) {
                        if (res.success) {
                            $('#jurnalResponseMessage').html(`<div class="alert alert-success"><i class="fas fa-check-circle me-2"></i>${escapeHtml(res.message)}</div>`);
                            if (dataTableJurnal) {
                                dataTableJurnal.ajax.reload(null, false);
                            }
                        } else {
                            $('#jurnalResponseMessage').html(`<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i>${escapeHtml(res.message)}</div>`);
                            btn.prop('disabled', false).html('<i class="fas fa-trash-alt me-1"></i>Hapus');
                        }
                    },
                    error: function(xhr, status, error) {
                        $('#jurnalResponseMessage').html(`<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i>Gagal menghapus jurnal: ${escapeHtml(error)}</div>`);
                        btn.prop('disabled', false).html('<i class="fas fa-trash-alt me-1"></i>Hapus');
                    }
                });
            });

            // Update time display
            function updateTimeDisplay() {
                const now = new Date();
                const timeString = now.toLocaleTimeString('id-ID', {
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit'
                });
                $('#jam_masuk').val(timeString);
            }
            updateTimeDisplay();

            // Toggle keterangan field based on status
            $('#status').on('change', toggleKeterangan);
            toggleKeterangan(); // Initial check

            // Handle file upload
            $('#foto_bukti').on('change', function(e) {
                const file = e.target.files[0];
                const submitButton = $('#submitButton');

                if (!file) {
                    compressedFile = null;
                    fotoExif = { lat: null, lon: null, datetime: null };
                    fotoHash = null;
                    fotoLastModified = null;
                    submitButton.prop('disabled', true).html('<i class="fas fa-camera me-2"></i>Pilih Foto Absensi');
                    $('#kompresiInfo').html('Pilih foto untuk melihat status kompresi.');
                    $('#responseMessage').html('');
                    return;
                }

                // =============================================================
                // ANTI-FAKE: baca EXIF + hash foto ASLI sebelum kompresi.
                // Mode tandai: foto lama/jauh TIDAK ditolak di sini, server
                // yang memberi keterangan terdeteksi untuk pembimbing.
                // =============================================================
                fotoLastModified = file.lastModified;
                fotoExif = { lat: null, lon: null, datetime: null };
                fotoHash = null;

                submitButton.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Mengompresi Gambar...');
                $('#kompresiInfo').html('<span class="text-warning"><i class="fas fa-cog fa-spin me-2"></i>Sedang memproses dan mengompresi gambar...</span>');
                $('#responseMessage').html('');

                Promise.all([readFotoExif(file), hashFotoAsli(file), compressImage(file)])
                .then(([exif, hash, compressedBlob]) => {
                    fotoExif = exif;
                    fotoHash = hash;
                    compressedFile = new File([compressedBlob], "absensi_compressed.jpg", {
                        type: 'image/jpeg',
                        lastModified: fotoLastModified
                    });

                    const originalSize = (file.size / 1024).toFixed(1);
                    const compressedSize = (compressedFile.size / 1024).toFixed(1);

                    $('#kompresiInfo').html(`<span class="text-success"><i class="fas fa-check-circle me-2"></i><strong>Kompresi berhasil!</strong> Ukuran asli: ${originalSize} KB → Terkompresi: <strong>${compressedSize} KB</strong></span>`);

                    const peringatan = peringatanFoto();
                    if (peringatan) {
                        $('#responseMessage').html(`<div class="alert alert-warning"><i class="fas fa-exclamation-triangle me-2"></i>${peringatan}</div>`);
                    }

                    if (locationObtained && $('#lokasi_masuk').val()) {
                        submitButton.prop('disabled', false).html('<i class="fas fa-paper-plane me-2"></i>Absen Sekarang');
                    } else {
                        submitButton.html('<i class="fas fa-hourglass-half me-2"></i>Menunggu Lokasi...');
                    }

                }).catch(error => {
                    $('#kompresiInfo').html('<span class="text-danger"><i class="fas fa-exclamation-circle me-2"></i>Gagal kompresi. Coba lagi atau gunakan file lain.</span>');
                    compressedFile = null;
                    submitButton.prop('disabled', true).html('<i class="fas fa-times me-2"></i>Gagal Kompresi');
                });
            });

            // Form submission
            $('#formAbsensi').on('submit', function(e) {
                e.preventDefault();

                if (!$('#lokasi_masuk').val() || !compressedFile) {
                    $('#responseMessage').html('<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i>Mohon tunggu proses pengambilan lokasi dan kompresi foto selesai.</div>');
                    return;
                }

                // Validate keterangan if required
                const status = $('#status').val();
                const keterangan = $('#keterangan').val().trim();
                if ((status === 'Sakit' || status === 'Izin') && keterangan === '') {
                    $('#responseMessage').html('<div class="alert alert-warning"><i class="fas fa-exclamation-triangle me-2"></i>Keterangan wajib diisi untuk status Sakit atau Izin.</div>');
                    $('#keterangan').focus();
                    return;
                }

                const formData = new FormData(this);
                formData.delete('foto_bukti_original');
                formData.append('foto_bukti', compressedFile);
                // EXIF foto asli + hash; server yang memutuskan tanda.
                if (fotoExif.lat !== null) formData.append('exif_lat', fotoExif.lat);
                if (fotoExif.lon !== null) formData.append('exif_lon', fotoExif.lon);
                if (fotoExif.datetime) formData.append('exif_datetime', fotoExif.datetime);
                if (fotoLastModified) formData.append('file_last_modified', fotoLastModified);
                if (fotoHash) formData.append('foto_hash', fotoHash);

                $.ajax({
                    url: 'proses_absensi.php',
                    type: 'POST',
                    data: formData,
                    contentType: false,
                    processData: false,
                    beforeSend: function() {
                        $('#responseMessage').html('<div class="alert alert-info"><i class="fas fa-spinner fa-spin me-2"></i>Memproses absensi... Mohon tunggu.</div>');
                        $('#submitButton').prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Memproses...');
                    },
                    success: function(response) {
                        $('#responseMessage').html(response);

                        $('#formAbsensi')[0].reset();
                        compressedFile = null;
                        fotoExif = { lat: null, lon: null, datetime: null };
                        fotoHash = null;
                        fotoLastModified = null;
                        $('#kompresiInfo').html('Pilih foto untuk melihat status kompresi.');
                        toggleKeterangan(); // Reset keterangan visibility

                        if (response.includes('berhasil')) {
                            $('#submitButton').prop('disabled', true).html('<i class="fas fa-camera me-2"></i>Pilih Foto untuk Absen Lagi');
                        } else {
                            if (locationObtained && $('#lokasi_masuk').val()) {
                                $('#submitButton').prop('disabled', false).html('<i class="fas fa-camera me-2"></i>Pilih Foto Absensi');
                            } else {
                                $('#submitButton').prop('disabled', true).html('<i class="fas fa-camera me-2"></i>Pilih Foto Absensi');
                            }
                        }

                        dataTableAbsensi.ajax.reload(null, false);
                    },
                    error: function(xhr, status, error) {
                        $('#responseMessage').html('<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i>Gagal memproses absensi: ' + error + '</div>');

                        if (locationObtained && compressedFile) {
                            $('#submitButton').prop('disabled', false).html('<i class="fas fa-paper-plane me-2"></i>Absen Sekarang');
                        } else {
                            $('#submitButton').prop('disabled', true).html('<i class="fas fa-camera me-2"></i>Pilih Foto Absensi');
                        }
                    }
                });
            });
        });
    </script>
</body>

</html>