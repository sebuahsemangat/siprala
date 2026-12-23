<?php
// =========================================================================
// validasi_absensi_lib.php
// Logika anti fake GPS + validasi tanggal foto absensi siswa.
// Dipakai oleh proses_absensi.php. Mode TANDAI, bukan tolak:
// pelanggaran dicatat sebagai keterangan terdeteksi untuk pembimbing.
//
// Catatan: data EXIF dikirim browser dari foto ASLI sebelum kompresi
// canvas (kompresi menghapus EXIF, jadi server tidak bisa membacanya
// dari file hasil upload). Data ini bisa dipalsukan siswa yang paham;
// diterima sesuai keputusan mode tandai.
// =========================================================================

/**
 * Parse EXIF DateTimeOriginal "YYYY:MM:DD HH:MM:SS" -> "Y-m-d" atau null.
 * Timezone tidak ada di EXIF; yang dibandingkan hanya tanggalnya.
 */
function parseExifDate($exifDatetime) {
    if (!is_string($exifDatetime)) return null;
    if (!preg_match('/^(\d{4}):(\d{2}):(\d{2})[ T](\d{2}):(\d{2}):(\d{2})/', trim($exifDatetime), $m)) {
        return null;
    }
    if (!checkdate((int)$m[2], (int)$m[3], (int)$m[1])) return null;
    return sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]);
}

/**
 * Tanggal (Y-m-d, Asia/Jakarta) dari timestamp milidetik file.lastModified.
 */
function lastModifiedDate($lastModifiedMs) {
    if (!is_numeric($lastModifiedMs) || (float)$lastModifiedMs <= 0) return null;
    $dt = new DateTime('@' . (int)floor(((float)$lastModifiedMs) / 1000));
    $dt->setTimezone(new DateTimeZone('Asia/Jakarta'));
    return $dt->format('Y-m-d');
}

/** Jarak haversine dalam meter. */
function haversineMeters($lat1, $lon1, $lat2, $lon2) {
    $R = 6371000;
    $phi1 = deg2rad((float)$lat1);
    $phi2 = deg2rad((float)$lat2);
    $dPhi = deg2rad((float)$lat2 - (float)$lat1);
    $dLambda = deg2rad((float)$lon2 - (float)$lon1);
    $a = sin($dPhi / 2) * sin($dPhi / 2)
       + cos($phi1) * cos($phi2) * sin($dLambda / 2) * sin($dLambda / 2);
    return $R * 2 * atan2(sqrt($a), sqrt(1 - $a));
}

function formatTanggalIndo($ymd) {
    $dt = DateTime::createFromFormat('Y-m-d', $ymd);
    return $dt ? $dt->format('d-m-Y') : $ymd;
}

/**
 * Evaluasi tanda pelanggaran. Hanya status Hadir yang diperiksa;
 * Sakit/Izin bebas aturan ketat (surat dokter dari galeri tetap bisa).
 *
 * $in: status, today (Y-m-d), exif_datetime, file_last_modified (ms),
 *      exif_lat, exif_lon, browser_lat, browser_lon
 * Return: array string keterangan terdeteksi (kosong = bersih).
 */
function evaluateAbsensiFlags(array $in) {
    $flags = [];
    if (($in['status'] ?? '') !== 'Hadir') {
        return $flags;
    }
    $today = $in['today'] ?? date('Y-m-d');

    // 1. Tanggal jepretan harus hari ini (dari tanggal, bukan selisih jam).
    $photoDate = parseExifDate($in['exif_datetime'] ?? null);
    $sumberTanggal = 'EXIF';
    if ($photoDate === null) {
        $photoDate = lastModifiedDate($in['file_last_modified'] ?? null);
        $sumberTanggal = 'tanggal file';
    }
    if ($photoDate !== null && $photoDate !== $today) {
        $flags[] = 'Terdeteksi: foto bukan diambil hari ini (tanggal foto '
            . formatTanggalIndo($photoDate) . ', sumber ' . $sumberTanggal . ')';
    }

    // 2. Lokasi EXIF foto vs lokasi GPS browser, toleransi 500 m.
    $exifLat = $in['exif_lat'] ?? null;
    $exifLon = $in['exif_lon'] ?? null;
    $browserLat = $in['browser_lat'] ?? null;
    $browserLon = $in['browser_lon'] ?? null;
    if (is_numeric($exifLat) && is_numeric($exifLon)
        && is_numeric($browserLat) && is_numeric($browserLon)) {
        $distance = haversineMeters($exifLat, $exifLon, $browserLat, $browserLon);
        if ($distance > 500) {
            $flags[] = 'Terdeteksi: lokasi pengambilan foto berjarak '
                . (int)round($distance) . ' m dari lokasi GPS saat absen';
        }
    }

    return $flags;
}

/** Validasi format hash SHA-256 hex dari browser. */
function isValidFotoHash($hash) {
    return is_string($hash) && preg_match('/^[a-f0-9]{64}$/', $hash) === 1;
}

/**
 * Cek kolom hasil migrasi anti-fake sudah ada atau belum.
 * Server harus tetap jalan sebelum migrasi dijalankan.
 */
function absensiAntiFakeColumnsExist(PDO $pdo) {
    static $cache = null;
    if ($cache !== null) return $cache;
    try {
        $cols = $pdo->query("SHOW COLUMNS FROM absensi")->fetchAll(PDO::FETCH_COLUMN);
        $cache = in_array('foto_hash', $cols, true)
              && in_array('keterangan_terdeteksi', $cols, true);
    } catch (PDOException $e) {
        // SQLite (harness tes) tidak punya SHOW COLUMNS.
        try {
            $cols = $pdo->query("PRAGMA table_info(absensi)")->fetchAll(PDO::FETCH_COLUMN, 1);
            $cache = in_array('foto_hash', $cols, true)
                  && in_array('keterangan_terdeteksi', $cols, true);
        } catch (PDOException $e2) {
            $cache = false;
        }
    }
    return $cache;
}

/**
 * Cari absensi sebelumnya dengan hash foto yang sama.
 * Return baris ['id_siswa'=>..., 'tanggal_absensi'=>...] atau null.
 */
function findDuplicateFotoHash(PDO $pdo, $fotoHash) {
    if (!isValidFotoHash($fotoHash)) return null;
    $stmt = $pdo->prepare(
        "SELECT id_siswa, tanggal_absensi FROM absensi
         WHERE foto_hash = ? ORDER BY tanggal_absensi ASC LIMIT 1"
    );
    $stmt->execute([$fotoHash]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/** Keterangan terdeteksi untuk foto duplikat. */
function duplicateFotoFlag(array $dup, $idSiswa) {
    $tanggal = formatTanggalIndo($dup['tanggal_absensi']);
    if ((int)$dup['id_siswa'] === (int)$idSiswa) {
        return 'Terdeteksi: foto yang sama pernah dipakai absensi pada ' . $tanggal;
    }
    return 'Terdeteksi: foto yang sama pernah dipakai siswa lain pada ' . $tanggal;
}
