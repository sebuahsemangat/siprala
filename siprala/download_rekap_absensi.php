<?php
// download_rekap_absensi.php - Download rekap absensi monitoring pembimbing PKL dalam format Excel
session_start();
require_once 'koneksi.php';
require_once 'vendor/autoload.php';

use Shuchkin\SimpleXLSXGen;

if (!isset($_SESSION['admin_id']) && !isset($_SESSION['logged_in_admin'])) {
    die("Akses ditolak. Silakan login terlebih dahulu.");
}

$id_pembimbing = $_GET['id_pembimbing'] ?? 'all';
$bulan = trim($_GET['bulan'] ?? 'all');

$bulan_indo = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

$label_bulan = 'Semua Bulan';
$filter_bulan_valid = false;
if ($bulan !== 'all' && preg_match('/^(\d{4})-(\d{2})$/', $bulan, $m)) {
    $filter_bulan_valid = true;
    $thn = $m[1];
    $bln_num = (int)$m[2];
    $label_bulan = ($bulan_indo[$bln_num] ?? 'Bulan ' . $bln_num) . ' ' . $thn;
}

// ── 1. Ambil daftar pembimbing beserta jumlah total siswa bimbingan ────────
$sql_pembimbing = "
    SELECT
        p.id_pembimbing,
        p.nama_pembimbing,
        p.kontak_pembimbing,
        COUNT(DISTINCT s.id_siswa) AS total_siswa_bimbingan
    FROM pembimbing p
    LEFT JOIN siswa s ON p.id_pembimbing = s.id_pembimbing
";
$params_p = [];
if ($id_pembimbing !== 'all' && is_numeric($id_pembimbing) && (int)$id_pembimbing > 0) {
    $sql_pembimbing .= " WHERE p.id_pembimbing = :id_pembimbing";
    $params_p[':id_pembimbing'] = (int)$id_pembimbing;
}
$sql_pembimbing .= "
    GROUP BY p.id_pembimbing, p.nama_pembimbing, p.kontak_pembimbing
    ORDER BY p.nama_pembimbing ASC
";

$stmt_p = $pdo->prepare($sql_pembimbing);
$stmt_p->execute($params_p);
$list_pembimbing = $stmt_p->fetchAll(PDO::FETCH_ASSOC);

if (empty($list_pembimbing)) {
    die("Data pembimbing tidak ditemukan.");
}

$label_pembimbing = ($id_pembimbing !== 'all' && count($list_pembimbing) === 1)
    ? $list_pembimbing[0]['nama_pembimbing']
    : 'Semua Pembimbing';

// ── 2. Ambil data absensi mingguan sesuai filter ───────────────────────────
$sql_absensi = "
    SELECT
        am.id_pembimbing,
        am.tanggal_monitoring,
        am.minggu_ke,
        am.platform,
        am.platform_lainnya,
        am.catatan,
        tp.nama_tempat
    FROM absensi_mingguan am
    LEFT JOIN tempat_pkl tp ON am.id_tempat = tp.id_tempat
    WHERE 1=1
";
$params_a = [];

if ($id_pembimbing !== 'all' && is_numeric($id_pembimbing) && (int)$id_pembimbing > 0) {
    $sql_absensi .= " AND am.id_pembimbing = :id_pembimbing";
    $params_a[':id_pembimbing'] = (int)$id_pembimbing;
}

if ($filter_bulan_valid) {
    $sql_absensi .= " AND DATE_FORMAT(am.tanggal_monitoring, '%Y-%m') = :bulan";
    $params_a[':bulan'] = $bulan;
}

$sql_absensi .= " ORDER BY am.tanggal_monitoring ASC, am.minggu_ke ASC, am.id_absensi_mingguan ASC";

$stmt_a = $pdo->prepare($sql_absensi);
$stmt_a->execute($params_a);
$all_absensi = $stmt_a->fetchAll(PDO::FETCH_ASSOC);

$absensi_by_pembimbing = [];
foreach ($all_absensi as $row) {
    $absensi_by_pembimbing[(int)$row['id_pembimbing']][] = $row;
}

// ── 3. Fungsi bantu style & sanitasi XML ──────────────────────────────────
function esc(string $teks): string
{
    return htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
}
function s_judul_pembimbing(string $teks): string
{
    return "<style font-size=\"12\" bgcolor=\"#E9ECEF\"><b><middle><left>" . esc($teks) . "</left></middle></b></style>";
}
function s_sub_info(string $teks): string
{
    return "<style font-size=\"10\" bgcolor=\"#F8F9FA\" border=\"thin\"><i><middle><left>" . esc($teks) . "</left></middle></i></style>";
}
function s_header_kolom(string $teks): string
{
    return "<style border=\"thin\" bgcolor=\"#D9E1F2\"><b><middle><center>" . esc($teks) . "</center></middle></b></style>";
}
function s_cell(string $teks, bool $center = false): string
{
    $safe = esc($teks);
    $inner = $center ? "<center>{$safe}</center>" : $safe;
    return "<style border=\"thin\"><middle>{$inner}</middle></style>";
}
function s_kosong(): string
{
    return "<style border=\"none\"></style>";
}

// ── 4. Bangun baris (rows) Excel ──────────────────────────────────────────
$rows = [];
$merges = [];

$tanggal_cetak = date('j') . ' ' . ($bulan_indo[(int)date('n')] ?? '') . ' ' . date('Y');

$rows[] = [
    "<style font-size=\"14\"><b><middle><center>REKAP ABSENSI MONITORING PEMBIMBING PKL – SMK INFORMATIKA SUMEDANG</center></middle></b></style>",
    null, null, null, null, null
];
$rows[] = [
    "<style font-size=\"10\"><middle><center>" . esc("Periode: {$label_bulan} | Pembimbing: {$label_pembimbing} | Dicetak: {$tanggal_cetak}") . "</center></middle></style>",
    null, null, null, null, null
];
$merges[] = 'A1:F1';
$merges[] = 'A2:F2';

$current_row = 3;
$is_first = true;
$grand_total_siswa = 0;
$grand_total_absensi = 0;

foreach ($list_pembimbing as $p) {
    $pid = (int)$p['id_pembimbing'];
    $nama_p = $p['nama_pembimbing'];
    $kontak_p = !empty($p['kontak_pembimbing']) ? $p['kontak_pembimbing'] : '-';
    $total_siswa = (int)$p['total_siswa_bimbingan'];
    $list_a = $absensi_by_pembimbing[$pid] ?? [];
    $total_absensi = count($list_a);

    $grand_total_siswa += $total_siswa;
    $grand_total_absensi += $total_absensi;

    if (!$is_first) {
        $rows[] = [s_kosong(), null, null, null, null, null];
        $merges[] = "A{$current_row}:F{$current_row}";
        $current_row++;
    }
    $is_first = false;

    // Baris Nama Pembimbing
    $rows[] = [
        s_judul_pembimbing("{$nama_p} (Kontak: {$kontak_p})"),
        null, null, null, null, null
    ];
    $merges[] = "A{$current_row}:F{$current_row}";
    $current_row++;

    // Baris Keterangan Total Bimbingan & Total Monitoring
    $rows[] = [
        s_sub_info("Jumlah Total Bimbingan: {$total_siswa} Siswa  |  Total Monitoring ({$label_bulan}): {$total_absensi} Kali"),
        null, null, null, null, null
    ];
    $merges[] = "A{$current_row}:F{$current_row}";
    $current_row++;

    // Header Kolom
    $rows[] = [
        s_header_kolom('No.'),
        s_header_kolom('Tanggal Monitoring'),
        s_header_kolom('Minggu Ke'),
        s_header_kolom('Tempat PKL'),
        s_header_kolom('Platform Monitoring'),
        s_header_kolom('Catatan Perkembangan'),
    ];
    $current_row++;

    if (empty($list_a)) {
        $rows[] = [
            s_cell('-', true),
            "<style border=\"thin\"><i>Belum ada data absensi monitoring pada periode ini</i></style>",
            s_cell('', true),
            s_cell(''),
            s_cell(''),
            s_cell('')
        ];
        $merges[] = "B{$current_row}:F{$current_row}";
        $current_row++;
    } else {
        $no = 1;
        foreach ($list_a as $a) {
            $tgl_ts = strtotime($a['tanggal_monitoring']);
            $tgl_str = $tgl_ts
                ? date('j', $tgl_ts) . ' ' . ($bulan_indo[(int)date('n', $tgl_ts)] ?? '') . ' ' . date('Y', $tgl_ts)
                : $a['tanggal_monitoring'];

            $platform_str = $a['platform'];
            if ($a['platform'] === 'Lainnya' && !empty($a['platform_lainnya'])) {
                $platform_str = 'Lainnya (' . $a['platform_lainnya'] . ')';
            }

            $rows[] = [
                s_cell((string)$no++, true),
                s_cell($tgl_str, true),
                s_cell('Minggu ke-' . $a['minggu_ke'], true),
                s_cell($a['nama_tempat'] ?? '-'),
                s_cell($platform_str),
                s_cell($a['catatan'] ?? '-'),
            ];
            $current_row++;
        }
    }
}

// Ringkasan Total Keseluruhan
$rows[] = [s_kosong(), null, null, null, null, null];
$merges[] = "A{$current_row}:F{$current_row}";
$current_row++;

$rows[] = [
    "<style border=\"thin\" bgcolor=\"#E9ECEF\"><b><middle><left>" . esc("RINGKASAN KESELURUHAN: " . count($list_pembimbing) . " Pembimbing  |  Total Bimbingan: {$grand_total_siswa} Siswa  |  Total Monitoring: {$grand_total_absensi} Kali") . "</left></middle></b></style>",
    null, null, null, null, null
];
$merges[] = "A{$current_row}:F{$current_row}";
$current_row++;

$rows[] = [
    "<style border=\"none\"><i>* Dokumen ini digenerate otomatis oleh Sistem Informasi PKL</i></style>",
    null, null, null, null, null
];
$merges[] = "A{$current_row}:F{$current_row}";

// ── 5. Buat Workbook ──────────────────────────────────────────────────────
$xlsx = SimpleXLSXGen::fromArray($rows, 'Rekap Absensi Pembimbing');
$xlsx->setDefaultFont('Times New Roman');

$xlsx->setColWidth(1, 6);   // No.
$xlsx->setColWidth(2, 20);  // Tanggal Monitoring
$xlsx->setColWidth(3, 14);  // Minggu Ke
$xlsx->setColWidth(4, 32);  // Tempat PKL
$xlsx->setColWidth(5, 24);  // Platform Monitoring
$xlsx->setColWidth(6, 50);  // Catatan Perkembangan

foreach ($merges as $range) {
    $xlsx->mergeCells($range);
}

// ── 6. Download ───────────────────────────────────────────────────────────
$suffix_bulan = $filter_bulan_valid ? $bulan : 'Semua_Bulan';
$filename = 'Rekap_Absensi_Pembimbing_' . $suffix_bulan . '_' . date('Y-m-d') . '.xlsx';
$xlsx->downloadAs($filename);
exit;
