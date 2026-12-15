<?php
// data_pembimbing.php - Halaman Pengelolaan Data Pembimbing (Client-Side DataTables)
include 'koneksi.php';

// 1. Ambil data pembimbing dan hitung jumlah siswa yang dibimbing
$query_pembimbing = "
    SELECT 
        p.id_pembimbing,
        p.username,
        p.nama_pembimbing,
        p.kontak_pembimbing,
        COUNT(s.id_siswa) AS jumlah_siswa
    FROM 
        pembimbing p
    LEFT JOIN 
        siswa s ON p.id_pembimbing = s.id_pembimbing
    GROUP BY 
        p.id_pembimbing, p.username, p.nama_pembimbing, p.kontak_pembimbing
    ORDER BY 
        p.nama_pembimbing ASC
";

$result = $koneksi->query($query_pembimbing);
$data_pembimbing = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $data_pembimbing[] = $row;
    }
}

// 2. Ambil daftar bulan unik dari absensi_mingguan untuk filter rekap absensi
$bulan_indo = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];
$daftar_bulan_absensi = [];
$query_bulan = "
    SELECT
        DATE_FORMAT(tanggal_monitoring, '%Y-%m') AS periode,
        MONTH(tanggal_monitoring) AS bulan_num,
        YEAR(tanggal_monitoring) AS tahun
    FROM absensi_mingguan
    GROUP BY periode, bulan_num, tahun
    ORDER BY periode DESC
";
$res_bulan = $koneksi->query($query_bulan);
if ($res_bulan) {
    while ($b = $res_bulan->fetch_assoc()) {
        $nama_b = $bulan_indo[(int)$b['bulan_num']] ?? 'Bulan ' . $b['bulan_num'];
        $daftar_bulan_absensi[] = [
            'periode' => $b['periode'],
            'label' => $nama_b . ' ' . $b['tahun']
        ];
    }
}
$koneksi->close();
?>

<div class="card shadow-lg mb-4">
    <div class="card-header bg-warning text-dark d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-bold"><i class="fas fa-chalkboard-teacher me-2"></i> Data Pembimbing Sekolah</h5>
        <span class="badge bg-dark text-white"><?= count($data_pembimbing) ?> Pembimbing</span>
    </div>
    <div class="card-body container-form">

        <!-- Tombol Aksi Atas -->
        <div class="d-flex flex-wrap gap-2 mb-4">
            <button type="button" class="btn btn-primary" data-bs-toggle="modal"
                data-bs-target="#tambahPembimbingModal">
                <i class="fas fa-plus me-2"></i> Tambah Pembimbing Baru
            </button>
            <button type="button" class="btn btn-success text-white" data-bs-toggle="modal"
                data-bs-target="#importPembimbingModal">
                <i class="fas fa-file-excel me-2"></i> Import Excel
            </button>
            <a href="download_akun_pembimbing.php" class="btn btn-outline-success" title="Download daftar akun pembimbing beserta password default dalam format Excel">
                <i class="fas fa-user-shield me-2"></i> Download Akun Pembimbing
            </a>
            <a href="download_rekap_pkl.php" class="btn btn-outline-primary" title="Download rekap siswa per pembimbing dalam format Excel">
                <i class="fas fa-file-download me-2"></i> Rekap Bimbingan PKL
            </a>
            <button type="button" class="btn btn-info text-white" data-bs-toggle="modal"
                data-bs-target="#downloadRekapAbsensiModal" title="Download rekap absensi monitoring pembimbing dalam format Excel">
                <i class="fas fa-file-excel me-2"></i> Download Rekap Absensi
            </button>
        </div>

        <!-- Tabel DataTables -->
        <div class="table-responsive">
            <table id="pembimbingTable" class="table table-hover align-middle" style="width:100%">
                <thead>
                    <tr>
                        <th style="width: 50px;">No.</th>
                        <th>Nama Pembimbing</th>
                        <th style="width: 140px;">Username</th>
                        <th style="width: 150px;">Kontak</th>
                        <th style="width: 160px;" class="text-center">Siswa Bimbingan</th>
                        <th style="width: 160px;" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1;
                    foreach ($data_pembimbing as $p): ?>
                        <tr>
                            <td class="text-center"><?= $no++; ?></td>
                            <td><strong><?= htmlspecialchars($p['nama_pembimbing']); ?></strong></td>
                            <td><span
                                    class="badge bg-light text-dark border"><?= htmlspecialchars($p['username']); ?></span>
                            </td>
                            <td>
                                <?php if (!empty($p['kontak_pembimbing'])): ?>
                                    <?= htmlspecialchars($p['kontak_pembimbing']); ?>
                                <?php else: ?>
                                    <span class="text-muted fst-italic small">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if ($p['jumlah_siswa'] > 0): ?>
                                    <span class="badge bg-success fs-6"><?= $p['jumlah_siswa']; ?> Siswa</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">0 Siswa</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <div class="btn-group" role="group">
                                    <button class="btn btn-sm btn-info text-white btn-absensi-pembimbing"
                                        data-id="<?= $p['id_pembimbing']; ?>"
                                        data-nama="<?= htmlspecialchars($p['nama_pembimbing']); ?>"
                                        title="Lihat Absensi Pembimbing">
                                        <i class="fas fa-calendar-check"></i>
                                    </button>
                                    <button class="btn btn-sm btn-warning text-white btn-edit-pembimbing"
                                        data-id="<?= $p['id_pembimbing']; ?>"
                                        data-nama="<?= htmlspecialchars($p['nama_pembimbing']); ?>"
                                        data-username="<?= htmlspecialchars($p['username']); ?>"
                                        data-kontak="<?= htmlspecialchars($p['kontak_pembimbing']); ?>"
                                        title="Edit Pembimbing">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-secondary text-white btn-reset-password"
                                        data-id="<?= $p['id_pembimbing']; ?>"
                                        data-nama="<?= htmlspecialchars($p['nama_pembimbing']); ?>"
                                        title="Reset Password ke Default">
                                        <i class="fas fa-key"></i>
                                    </button>
                                    <button class="btn btn-sm btn-danger text-white btn-hapus-pembimbing"
                                        data-id="<?= $p['id_pembimbing']; ?>"
                                        data-nama="<?= htmlspecialchars($p['nama_pembimbing']); ?>"
                                        data-siswa="<?= $p['jumlah_siswa']; ?>" title="Hapus Pembimbing">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>

<!-- ========================================== -->
<!-- 1. MODAL TAMBAH PEMBIMBING                -->
<!-- ========================================== -->
<div class="modal fade" id="tambahPembimbingModal" tabindex="-1" aria-labelledby="tambahPembimbingModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="tambahPembimbingModalLabel"><i class="fas fa-user-plus me-2"></i>Tambah
                    Pembimbing Baru</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                    aria-label="Close"></button>
            </div>
            <form id="formTambahPembimbing">
                <div class="modal-body">
                    <div id="alertTambahPembimbing" class="alert d-none"></div>

                    <div class="mb-3">
                        <label for="tambah_nama" class="form-label fw-semibold">Nama Lengkap Pembimbing <span
                                class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="tambah_nama" name="nama_pembimbing"
                            placeholder="Contoh: Drs. H. Ahmad Dahlan, M.Pd." required>
                    </div>

                    <div class="mb-3">
                        <label for="tambah_username" class="form-label fw-semibold">Username <small
                                class="text-muted fw-normal">(Opsional)</small></label>
                        <input type="text" class="form-control" id="tambah_username" name="username"
                            placeholder="Kosongkan jika ingin dibuat otomatis">
                        <div class="form-text">Jika dikosongkan, sistem akan membuatkan username otomatis dari nama.
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="tambah_kontak" class="form-label fw-semibold">No. Handphone / WhatsApp</label>
                        <input type="tel" class="form-control" id="tambah_kontak" name="kontak_pembimbing"
                            placeholder="08xxxxxxxxxx">
                    </div>

                    <div class="mb-3">
                        <label for="tambah_password" class="form-label fw-semibold">Password <small
                                class="text-muted fw-normal">(Opsional)</small></label>
                        <input type="text" class="form-control" id="tambah_password" name="password"
                            placeholder="Default: pklifsu">
                        <div class="form-text">Jika dikosongkan, password default adalah: <strong
                                class="text-primary">pklifsu</strong></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btnSubmitTambah">
                        <span class="spinner-border spinner-border-sm me-1 d-none" id="spinnerTambah"></span>
                        <i class="fas fa-save me-1" id="iconTambah"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- 2. MODAL EDIT PEMBIMBING                  -->
<!-- ========================================== -->
<div class="modal fade" id="editPembimbingModal" tabindex="-1" aria-labelledby="editPembimbingModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-warning text-white">
                <h5 class="modal-title" id="editPembimbingModalLabel"><i class="fas fa-edit me-2"></i>Edit Data
                    Pembimbing</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                    aria-label="Close"></button>
            </div>
            <form id="formEditPembimbing">
                <div class="modal-body">
                    <div id="alertEditPembimbing" class="alert d-none"></div>
                    <input type="hidden" id="edit_id_pembimbing" name="id_pembimbing">

                    <div class="mb-3">
                        <label for="edit_nama" class="form-label fw-semibold">Nama Lengkap Pembimbing <span
                                class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="edit_nama" name="nama_pembimbing" required>
                    </div>

                    <div class="mb-3">
                        <label for="edit_username" class="form-label fw-semibold">Username <span
                                class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="edit_username" name="username" required>
                    </div>

                    <div class="mb-3">
                        <label for="edit_kontak" class="form-label fw-semibold">No. Handphone / WhatsApp</label>
                        <input type="tel" class="form-control" id="edit_kontak" name="kontak_pembimbing"
                            placeholder="08xxxxxxxxxx">
                    </div>


                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning text-white" id="btnSubmitEdit">
                        <span class="spinner-border spinner-border-sm me-1 d-none" id="spinnerEdit"></span>
                        <i class="fas fa-save me-1" id="iconEdit"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- 3. MODAL RESET PASSWORD PEMBIMBING        -->
<!-- ========================================== -->
<div class="modal fade" id="resetPasswordModal" tabindex="-1" aria-labelledby="resetPasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header text-white" style="background: linear-gradient(135deg, #6c757d 0%, #495057 100%);">
                <h5 class="modal-title" id="resetPasswordModalLabel">
                    <i class="fas fa-key me-2"></i> Reset Password Pembimbing
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="reset_pw_id_pembimbing">
                <div id="alertResetPassword" class="alert d-none"></div>

                <p class="mb-2">Anda akan mereset password pembimbing berikut:</p>
                <div class="p-3 bg-light rounded border mb-3">
                    <strong class="fs-6" id="reset_pw_nama_pembimbing"></strong>
                </div>
                <div class="alert alert-info d-flex gap-2 align-items-start py-2 mb-0">
                    <i class="fas fa-info-circle flex-shrink-0 mt-1"></i>
                    <div class="small">
                        Password akan dikembalikan ke nilai default: <strong class="text-primary">pklifsu</strong>.<br>
                        Pembimbing dapat menggunakan password ini untuk login kembali.
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-secondary text-white" id="btnConfirmResetPassword" style="background:#495057;">
                    <span class="spinner-border spinner-border-sm me-1 d-none" id="spinnerResetPw"></span>
                    <i class="fas fa-key me-1" id="iconResetPw"></i> Reset Password
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- 4. MODAL IMPORT PEMBIMBING (EXCEL)        -->
<!-- ========================================== -->
<div class="modal fade" id="importPembimbingModal" tabindex="-1" aria-labelledby="importPembimbingModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="importPembimbingModalLabel"><i class="fas fa-file-excel me-2"></i>Import
                    Data Pembimbing</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                    aria-label="Close"></button>
            </div>
            <form id="formImportPembimbing" enctype="multipart/form-data">
                <div class="modal-body">
                    <div id="alertImportPembimbing" class="alert d-none"></div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Pilih File Excel (.xlsx)</label>
                        <input type="file" class="form-control" id="fileExcelPembimbing" name="file_excel"
                            accept=".xlsx" required>
                        <div class="form-text mt-2">
                            Pastikan format kolom sesuai dengan <a href="download_template_pembimbing.php"
                                class="text-success fw-semibold">Template Excel</a>.
                        </div>
                    </div>

                    <div class="alert alert-info small mb-0">
                        <i class="fas fa-info-circle me-1"></i>
                        <strong>Catatan:</strong>
                        <ul class="mb-0 ps-3 mt-1">
                            <li>Username opsional (otomatis dibuat jika kosong).</li>
                            <li>Password default untuk pembimbing baru adalah: <strong>pklifsu</strong></li>
                        </ul>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-success" id="btnSubmitImport">
                        <span class="spinner-border spinner-border-sm me-1 d-none" id="spinnerImport"></span>
                        <i class="fas fa-upload me-1" id="iconImport"></i> Upload & Import
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- 4. MODAL HAPUS PEMBIMBING                 -->
<!-- ========================================== -->
<div class="modal fade" id="hapusPembimbingModal" tabindex="-1" aria-labelledby="hapusPembimbingModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="hapusPembimbingModalLabel"><i
                        class="fas fa-exclamation-triangle me-2"></i>Konfirmasi Hapus</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                    aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="hapus_id_pembimbing">
                <p class="mb-2">Apakah Anda yakin ingin menghapus pembimbing berikut?</p>
                <div class="p-3 bg-light rounded border mb-3">
                    <strong class="text-danger fs-5" id="hapus_nama_pembimbing"></strong>
                </div>
                <div class="alert alert-warning small mb-0" id="hapus_warning_siswa">
                    <i class="fas fa-info-circle me-1"></i>
                    Penugasan pembimbing pada siswa dan tempat PKL terkait akan dinetralkan secara otomatis.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-danger" id="btnConfirmHapus">
                    <span class="spinner-border spinner-border-sm me-1 d-none" id="spinnerHapus"></span>
                    <i class="fas fa-trash me-1" id="iconHapus"></i> Hapus Pembimbing
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- 6. MODAL ABSENSI PEMBIMBING               -->
<!-- ========================================== -->
<div class="modal fade" id="absensiPembimbingModal" tabindex="-1" aria-labelledby="absensiPembimbingModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="absensiPembimbingModalLabel">
                    <i class="fas fa-calendar-check me-2"></i>Absensi Pembimbing: <span id="absensi_nama_pembimbing" class="fw-bold"></span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="absensi_id_pembimbing">
                <div class="row align-items-end mb-3 g-2">
                    <div class="col-md-4">
                        <label for="filter_bulan_absensi" class="form-label fw-semibold mb-1">
                            <i class="fas fa-filter me-1"></i> Filter / Urutkan Berdasarkan Bulan
                        </label>
                        <select class="form-select" id="filter_bulan_absensi">
                            <option value="all">Semua Bulan</option>
                        </select>
                    </div>
                    <div class="col-md-8 text-md-end">
                        <span class="badge bg-primary fs-6" id="total_absensi_badge">0 Data</span>
                    </div>
                </div>

                <div id="absensiPembimbingLoading" class="text-center py-4 d-none">
                    <div class="spinner-border text-info" role="status"></div>
                    <p class="text-muted mt-2 mb-0">Memuat data absensi...</p>
                </div>

                <div id="absensiPembimbingAlert" class="alert d-none"></div>

                <div class="table-responsive">
                    <table id="tableAbsensiPembimbing" class="table table-bordered table-hover align-middle w-100">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 50px;" class="text-center">No.</th>
                                <th style="width: 120px;">Tanggal</th>
                                <th style="width: 110px;" class="text-center">Minggu Ke</th>
                                <th>Tempat PKL</th>
                                <th>Platform</th>
                                <th>Catatan</th>
                                <th style="width: 90px;" class="text-center">Bukti</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyAbsensiPembimbing"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- 7. MODAL DOWNLOAD REKAP ABSENSI EXCEL     -->
<!-- ========================================== -->
<div class="modal fade" id="downloadRekapAbsensiModal" tabindex="-1" aria-labelledby="downloadRekapAbsensiModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="downloadRekapAbsensiModalLabel">
                    <i class="fas fa-file-excel me-2"></i>Download Rekap Absensi Pembimbing
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="download_rekap_absensi.php" method="GET" target="_blank">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="rekap_id_pembimbing" class="form-label fw-semibold">Pilih Pembimbing</label>
                        <select class="form-select" id="rekap_id_pembimbing" name="id_pembimbing">
                            <option value="all" selected>-- Semua Pembimbing --</option>
                            <?php foreach ($data_pembimbing as $p): ?>
                                <option value="<?= $p['id_pembimbing']; ?>">
                                    <?= htmlspecialchars($p['nama_pembimbing']); ?> (<?= (int)$p['jumlah_siswa']; ?> Siswa Bimbingan)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="rekap_bulan_absensi" class="form-label fw-semibold">Pilih Bulan</label>
                        <select class="form-select" id="rekap_bulan_absensi" name="bulan">
                            <option value="all" selected>-- Semua Bulan --</option>
                            <?php foreach ($daftar_bulan_absensi as $b): ?>
                                <option value="<?= htmlspecialchars($b['periode']); ?>">
                                    <?= htmlspecialchars($b['label']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="alert alert-info small mb-0">
                        <i class="fas fa-info-circle me-1"></i>
                        File Excel (.xlsx) akan menyertakan keterangan jumlah total siswa bimbingan dan rincian absensi monitoring setiap pembimbing.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success text-white">
                        <i class="fas fa-download me-2"></i>Download Excel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Script Interaktif DataTables & AJAX -->
<script>
    $(document).ready(function () {
        // 1. Inisialisasi DataTables
        var table = $('#pembimbingTable').DataTable({
            "order": [[1, 'asc']], // Urutkan berdasarkan Nama Pembimbing
            "columnDefs": [
                {
                    "orderable": false,
                    "searchable": false,
                    "targets": [0, 5] // No dan Aksi
                },
                {
                    "className": "text-center",
                    "targets": [0, 4, 5]
                }
            ],
            "language": {
                "url": "//cdn.datatables.net/plug-ins/1.13.6/i18n/id.json"
            },
            dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>B<"row"<"col-sm-12"tr>><"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
            buttons: [{
                extend: 'excelHtml5',
                text: '<i class="fas fa-file-excel me-2"></i> Export ke Excel',
                titleAttr: 'Export Data Pembimbing ke Excel',
                className: 'btn btn-success',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4] // Export semua kolom kecuali Aksi
                },
                title: 'Data Pembimbing PKL SMK Informatika Sumedang',
                filename: 'Data_Pembimbing_PKL_' + new Date().toISOString().slice(0, 10)
            }],
            "pageLength": 10,
            "lengthMenu": [
                [10, 25, 50, -1],
                [10, 25, 50, "Semua"]
            ],
            "responsive": true
        });

        // 2. Submit Form Tambah Pembimbing
        $('#formTambahPembimbing').on('submit', function (e) {
            e.preventDefault();
            var alertBox = $('#alertTambahPembimbing');
            var btn = $('#btnSubmitTambah');
            var spinner = $('#spinnerTambah');
            var icon = $('#iconTambah');

            btn.prop('disabled', true);
            spinner.removeClass('d-none');
            icon.addClass('d-none');
            alertBox.addClass('d-none').removeClass('alert-success alert-danger');

            $.ajax({
                url: 'ajax/tambah_pembimbing.php',
                type: 'POST',
                data: $(this).serialize(),
                dataType: 'json',
                success: function (res) {
                    if (res.status === 'success') {
                        alertBox.addClass('alert-success').html('<i class="fas fa-check-circle me-1"></i> ' + res.message).removeClass('d-none');
                        setTimeout(function () {
                            $('#tambahPembimbingModal').modal('hide');
                            $('#formTambahPembimbing')[0].reset();
                            alertBox.addClass('d-none');
                            loadContent('data_pembimbing.php');
                        }, 1200);
                    } else {
                        alertBox.addClass('alert-danger').html('<i class="fas fa-times-circle me-1"></i> ' + res.message).removeClass('d-none');
                    }
                },
                error: function (xhr) {
                    var msg = 'Terjadi kesalahan pada server.';
                    try {
                        var r = JSON.parse(xhr.responseText);
                        if (r.message) msg = r.message;
                    } catch (e) { }
                    alertBox.addClass('alert-danger').html('<i class="fas fa-times-circle me-1"></i> ' + msg).removeClass('d-none');
                },
                complete: function () {
                    btn.prop('disabled', false);
                    spinner.addClass('d-none');
                    icon.removeClass('d-none');
                }
            });
        });

        // 3. Trigger Modal Edit
        $('#pembimbingTable').on('click', '.btn-edit-pembimbing', function () {
            var id = $(this).data('id');
            var nama = $(this).data('nama');
            var username = $(this).data('username');
            var kontak = $(this).data('kontak');

            $('#edit_id_pembimbing').val(id);
            $('#edit_nama').val(nama);
            $('#edit_username').val(username);
            $('#edit_kontak').val(kontak);
            $('#alertEditPembimbing').addClass('d-none');

            $('#editPembimbingModal').modal('show');
        });

        // 4. Submit Form Edit Pembimbing
        $('#formEditPembimbing').on('submit', function (e) {
            e.preventDefault();
            var alertBox = $('#alertEditPembimbing');
            var btn = $('#btnSubmitEdit');
            var spinner = $('#spinnerEdit');
            var icon = $('#iconEdit');

            btn.prop('disabled', true);
            spinner.removeClass('d-none');
            icon.addClass('d-none');
            alertBox.addClass('d-none').removeClass('alert-success alert-danger');

            $.ajax({
                url: 'ajax/edit_pembimbing.php',
                type: 'POST',
                data: $(this).serialize(),
                dataType: 'json',
                success: function (res) {
                    if (res.status === 'success') {
                        alertBox.addClass('alert-success').html('<i class="fas fa-check-circle me-1"></i> ' + res.message).removeClass('d-none');
                        setTimeout(function () {
                            $('#editPembimbingModal').modal('hide');
                            alertBox.addClass('d-none');
                            loadContent('data_pembimbing.php');
                        }, 1200);
                    } else {
                        alertBox.addClass('alert-danger').html('<i class="fas fa-times-circle me-1"></i> ' + res.message).removeClass('d-none');
                    }
                },
                error: function (xhr) {
                    var msg = 'Terjadi kesalahan pada server.';
                    try {
                        var r = JSON.parse(xhr.responseText);
                        if (r.message) msg = r.message;
                    } catch (e) { }
                    alertBox.addClass('alert-danger').html('<i class="fas fa-times-circle me-1"></i> ' + msg).removeClass('d-none');
                },
                complete: function () {
                    btn.prop('disabled', false);
                    spinner.addClass('d-none');
                    icon.removeClass('d-none');
                }
            });
        });

        // 5. Trigger Modal Reset Password
        $('#pembimbingTable').on('click', '.btn-reset-password', function () {
            var id   = $(this).data('id');
            var nama = $(this).data('nama');

            $('#reset_pw_id_pembimbing').val(id);
            $('#reset_pw_nama_pembimbing').text(nama);
            $('#alertResetPassword').addClass('d-none').removeClass('alert-success alert-danger').html('');

            $('#resetPasswordModal').modal('show');
        });

        // Eksekusi Reset Password
        $('#btnConfirmResetPassword').on('click', function () {
            var id      = $('#reset_pw_id_pembimbing').val();
            var btn     = $(this);
            var spinner = $('#spinnerResetPw');
            var icon    = $('#iconResetPw');
            var alertBox = $('#alertResetPassword');

            btn.prop('disabled', true);
            spinner.removeClass('d-none');
            icon.addClass('d-none');
            alertBox.addClass('d-none').removeClass('alert-success alert-danger');

            $.ajax({
                url: 'ajax/reset_password_pembimbing.php',
                type: 'POST',
                data: { id_pembimbing: id },
                dataType: 'json',
                success: function (res) {
                    if (res.status === 'success') {
                        alertBox.addClass('alert-success').html('<i class="fas fa-check-circle me-1"></i> ' + res.message).removeClass('d-none');
                        setTimeout(function () {
                            $('#resetPasswordModal').modal('hide');
                        }, 1500);
                    } else {
                        alertBox.addClass('alert-danger').html('<i class="fas fa-times-circle me-1"></i> ' + res.message).removeClass('d-none');
                    }
                },
                error: function (xhr) {
                    var msg = 'Terjadi kesalahan pada server.';
                    try { var r = JSON.parse(xhr.responseText); if (r.message) msg = r.message; } catch (e) { }
                    alertBox.addClass('alert-danger').html('<i class="fas fa-times-circle me-1"></i> ' + msg).removeClass('d-none');
                },
                complete: function () {
                    btn.prop('disabled', false);
                    spinner.addClass('d-none');
                    icon.removeClass('d-none');
                }
            });
        });

        // 6. Trigger Modal Hapus
        $('#pembimbingTable').on('click', '.btn-hapus-pembimbing', function () {
            var id = $(this).data('id');
            var nama = $(this).data('nama');
            var siswa = $(this).data('siswa');

            $('#hapus_id_pembimbing').val(id);
            $('#hapus_nama_pembimbing').text(nama);
            if (siswa > 0) {
                $('#hapus_warning_siswa').html('<i class="fas fa-exclamation-triangle me-1"></i> <strong>Perhatian:</strong> Pembimbing ini saat ini membimbing <strong>' + siswa + ' siswa</strong>. Menghapus pembimbing akan mengosongkan pembimbing pada siswa-siswa tersebut.');
            } else {
                $('#hapus_warning_siswa').html('<i class="fas fa-info-circle me-1"></i> Pembimbing ini belum memiliki siswa bimbingan.');
            }

            $('#hapusPembimbingModal').modal('show');
        });

        // 6. Eksekusi Hapus Pembimbing
        $('#btnConfirmHapus').on('click', function () {
            var id = $('#hapus_id_pembimbing').val();
            var btn = $(this);
            var spinner = $('#spinnerHapus');
            var icon = $('#iconHapus');

            btn.prop('disabled', true);
            spinner.removeClass('d-none');
            icon.addClass('d-none');

            $.ajax({
                url: 'ajax/hapus_pembimbing.php',
                type: 'POST',
                data: { id_pembimbing: id },
                dataType: 'json',
                success: function (res) {
                    if (res.status === 'success') {
                        $('#hapusPembimbingModal').modal('hide');
                        loadContent('data_pembimbing.php');
                    } else {
                        alert('Gagal menghapus: ' + res.message);
                    }
                },
                error: function (xhr) {
                    var msg = 'Terjadi kesalahan saat menghapus data.';
                    try {
                        var r = JSON.parse(xhr.responseText);
                        if (r.message) msg = r.message;
                    } catch (e) { }
                    alert(msg);
                },
                complete: function () {
                    btn.prop('disabled', false);
                    spinner.addClass('d-none');
                    icon.removeClass('d-none');
                }
            });
        });

        // 7. Submit Form Import Pembimbing (Excel)
        $('#formImportPembimbing').on('submit', function (e) {
            e.preventDefault();
            var fileInput = $('#fileExcelPembimbing')[0];
            var alertBox = $('#alertImportPembimbing');
            var btn = $('#btnSubmitImport');
            var spinner = $('#spinnerImport');
            var icon = $('#iconImport');

            if (!fileInput.files.length) {
                alertBox.addClass('alert-danger').html('Silakan pilih file Excel (.xlsx) terlebih dahulu.').removeClass('d-none');
                return;
            }

            var formData = new FormData();
            formData.append('file_excel', fileInput.files[0]);

            btn.prop('disabled', true);
            spinner.removeClass('d-none');
            icon.addClass('d-none');
            alertBox.addClass('d-none').removeClass('alert-success alert-danger');

            $.ajax({
                url: 'ajax/import_pembimbing.php',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function (res) {
                    if (res.status === 'success') {
                        alertBox.addClass('alert-success').html('<i class="fas fa-check-circle me-1"></i> ' + res.message).removeClass('d-none');
                        setTimeout(function () {
                            $('#importPembimbingModal').modal('hide');
                            $('#formImportPembimbing')[0].reset();
                            alertBox.addClass('d-none');
                            loadContent('data_pembimbing.php');
                        }, 2000);
                    } else {
                        alertBox.addClass('alert-danger').html('<i class="fas fa-times-circle me-1"></i> ' + res.message).removeClass('d-none');
                    }
                },
                error: function (xhr) {
                    var msg = 'Terjadi kesalahan saat mengunggah berkas.';
                    try {
                        var r = JSON.parse(xhr.responseText);
                        if (r.message) msg = r.message;
                    } catch (e) { }
                    alertBox.addClass('alert-danger').html('<i class="fas fa-times-circle me-1"></i> ' + msg).removeClass('d-none');
                },
                complete: function () {
                    btn.prop('disabled', false);
                    spinner.addClass('d-none');
                    icon.removeClass('d-none');
                }
            });
        });

        // 8. Lihat Absensi Pembimbing + Filter Bulan
        function escapeHtmlAbsensi(text) {
            if (!text) return '';
            return String(text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function loadAbsensiPembimbing(idPembimbing, bulan, populateMonths) {
            var loading = $('#absensiPembimbingLoading');
            var alertBox = $('#absensiPembimbingAlert');
            var tbody = $('#tbodyAbsensiPembimbing');

            loading.removeClass('d-none');
            alertBox.addClass('d-none').removeClass('alert-danger alert-warning').html('');
            tbody.empty();

            $.ajax({
                url: 'ajax/get_absensi_pembimbing.php',
                type: 'POST',
                dataType: 'json',
                data: {
                    id_pembimbing: idPembimbing,
                    bulan: bulan || 'all'
                },
                success: function (res) {
                    if (res.status !== 'success') {
                        alertBox.addClass('alert-danger').text(res.message || 'Gagal memuat data.').removeClass('d-none');
                        $('#total_absensi_badge').text('0 Data');
                        return;
                    }

                    if (populateMonths) {
                        var selectBulan = $('#filter_bulan_absensi');
                        selectBulan.empty().append('<option value="all">Semua Bulan</option>');
                        if (res.months && res.months.length > 0) {
                            res.months.forEach(function (m) {
                                selectBulan.append('<option value="' + escapeHtmlAbsensi(m.periode) + '">' + escapeHtmlAbsensi(m.label) + '</option>');
                            });
                        }
                    }

                    $('#total_absensi_badge').text(res.total + ' Data');

                    if (!res.data || res.data.length === 0) {
                        tbody.append('<tr><td colspan="7" class="text-center text-muted py-4">Belum ada data absensi monitoring untuk filter yang dipilih.</td></tr>');
                        return;
                    }

                    res.data.forEach(function (row, idx) {
                        var buktiBtn = row.foto_bukti
                            ? '<a href="' + escapeHtmlAbsensi(row.foto_bukti) + '" target="_blank" class="btn btn-sm btn-secondary"><i class="fas fa-image"></i></a>'
                            : '<span class="text-muted">-</span>';

                        tbody.append(
                            '<tr>' +
                                '<td class="text-center">' + (idx + 1) + '</td>' +
                                '<td>' + escapeHtmlAbsensi(row.tanggal_display) + '</td>' +
                                '<td class="text-center"><span class="badge bg-info text-white">Minggu ke-' + row.minggu_ke + '</span></td>' +
                                '<td>' + escapeHtmlAbsensi(row.nama_tempat) + '</td>' +
                                '<td>' + escapeHtmlAbsensi(row.platform) + '</td>' +
                                '<td style="white-space: pre-wrap;">' + escapeHtmlAbsensi(row.catatan) + '</td>' +
                                '<td class="text-center">' + buktiBtn + '</td>' +
                            '</tr>'
                        );
                    });
                },
                error: function (xhr) {
                    var msg = 'Terjadi kesalahan saat memuat data absensi pembimbing.';
                    try {
                        var r = JSON.parse(xhr.responseText);
                        if (r.message) msg = r.message;
                    } catch (e) {
                        if (xhr.status) msg += ' (HTTP ' + xhr.status + ')';
                    }
                    alertBox.addClass('alert-danger').text(msg).removeClass('d-none');
                    $('#total_absensi_badge').text('0 Data');
                },
                complete: function () {
                    loading.addClass('d-none');
                }
            });
        }

        $('#pembimbingTable').on('click', '.btn-absensi-pembimbing', function () {
            var id = $(this).data('id');
            var nama = $(this).data('nama');

            $('#absensi_id_pembimbing').val(id);
            $('#absensi_nama_pembimbing').text(nama);
            $('#absensiPembimbingModal').modal('show');

            loadAbsensiPembimbing(id, 'all', true);
        });

        $('#filter_bulan_absensi').on('change', function () {
            var id = $('#absensi_id_pembimbing').val();
            var bulan = $(this).val();
            if (id) {
                loadAbsensiPembimbing(id, bulan, false);
            }
        });

        // Lepas fokus sebelum modal tertutup agar tidak muncul peringatan
        // "Blocked aria-hidden on an element because its descendant retained focus"
        document.querySelectorAll('.modal').forEach(function (modal) {
            modal.addEventListener('hide.bs.modal', function () {
                if (document.activeElement) {
                    document.activeElement.blur();
                }
            });
        });
    });
</script>