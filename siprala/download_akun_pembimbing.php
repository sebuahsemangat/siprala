<?php
// download_akun_pembimbing.php - Download daftar akun login pembimbing beserta password default dalam format Excel
session_start();
require_once 'koneksi.php';
require_once 'vendor/autoload.php';

use Shuchkin\SimpleXLSXGen;

if (!isset($_SESSION['admin_id']) && !isset($_SESSION['logged_in_admin'])) {
    die("Akses ditolak. Silakan login terlebih dahulu.");
}

$sql = "
    SELECT nama_pembimbing, username, kontak_pembimbing, password_status
    FROM pembimbing
    ORDER BY nama_pembimbing ASC
";
$result = $koneksi->query($sql);
if (!$result) {
    die("Query gagal: " . $koneksi->error);
}

$data_pembimbing = [];
while ($row = $result->fetch_assoc()) {
    $data_pembimbing[] = $row;
}
$koneksi->close();

function esc_akun(string $teks): string
{
    return htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
}

function s_header_akun(string $teks): string
{
    return "<style border=\"thin\" bgcolor=\"#D9E1F2\"><b><middle><center>" . esc_akun($teks) . "</center></middle></b></style>";
}

function s_cell_akun(string $teks, bool $center = false): string
{
    $safe = esc_akun($teks);
    $inner = $center ? "<center>{$safe}</center>" : $safe;
    return "<style border=\"thin\"><middle>{$inner}</middle></style>";
}

$bulan_indo = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];
$tanggal_cetak = date('j') . ' ' . ($bulan_indo[(int)date('n')] ?? '') . ' ' . date('Y');

$rows = [];
$merges = ['A1:F1', 'A2:F2'];

$rows[] = [
    "<style font-size=\"14\"><b><middle><center>DAFTAR AKUN PEMBIMBING PKL – SMK INFORMATIKA SUMEDANG</center></middle></b></style>",
    null, null, null, null, null
];
$rows[] = [
    "<style font-size=\"10\"><middle><center>" . esc_akun("Total: " . count($data_pembimbing) . " Pembimbing | Dicetak: {$tanggal_cetak}") . "</center></middle></style>",
    null, null, null, null, null
];
$rows[] = [
    "<style border=\"none\"></style>",
    null, null, null, null, null
];
$merges[] = 'A3:F3';

$rows[] = [
    s_header_akun('No.'),
    s_header_akun('Nama Pembimbing'),
    s_header_akun('Username'),
    s_header_akun('Password Default'),
    s_header_akun('Status Password'),
    s_header_akun('Kontak'),
];

$password_default = 'pklifsu';
$no = 1;

if (empty($data_pembimbing)) {
    $rows[] = [
        s_cell_akun('-', true),
        "<style border=\"thin\"><i>Belum ada data pembimbing</i></style>",
        s_cell_akun(''),
        s_cell_akun(''),
        s_cell_akun(''),
        s_cell_akun('')
    ];
    $merges[] = 'B5:F5';
    $last_row = 6;
} else {
    foreach ($data_pembimbing as $p) {
        $status_pw = ((int)($p['password_status'] ?? 0) === 1)
            ? 'Sudah Diganti'
            : 'Default (Belum Diganti)';
        $kontak = !empty($p['kontak_pembimbing']) ? $p['kontak_pembimbing'] : '-';

        $rows[] = [
            s_cell_akun((string)$no++, true),
            s_cell_akun($p['nama_pembimbing']),
            s_cell_akun($p['username'], true),
            s_cell_akun($password_default, true),
            s_cell_akun($status_pw, true),
            s_cell_akun($kontak, true),
        ];
    }
    $last_row = 4 + count($data_pembimbing) + 1;
}

$rows[] = [
    "<style border=\"none\"></style>",
    null, null, null, null, null
];
$merges[] = "A{$last_row}:F{$last_row}";
$note_row = $last_row + 1;
$rows[] = [
    "<style border=\"none\"><i>* Password default akun pembimbing adalah \"pklifsu\". Jika status password \"Sudah Diganti\", admin dapat meresetnya kembali ke default melalui tombol Reset Password.</i></style>",
    null, null, null, null, null
];
$merges[] = "A{$note_row}:F{$note_row}";

$xlsx = SimpleXLSXGen::fromArray($rows, 'Akun Pembimbing');
$xlsx->setDefaultFont('Times New Roman');

$xlsx->setColWidth(1, 6);   // No.
$xlsx->setColWidth(2, 36);  // Nama Pembimbing
$xlsx->setColWidth(3, 20);  // Username
$xlsx->setColWidth(4, 18);  // Password Default
$xlsx->setColWidth(5, 24);  // Status Password
$xlsx->setColWidth(6, 18);  // Kontak

foreach ($merges as $range) {
    $xlsx->mergeCells($range);
}

$filename = 'Akun_Pembimbing_PKL_' . date('Y-m-d') . '.xlsx';
$xlsx->downloadAs($filename);
exit;
