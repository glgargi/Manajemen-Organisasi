<?php
session_start();
require_once '../config/database.php';

// ==========================================
// CEK LOGIN
// ==========================================
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

// ==========================================
// CEK ID KEGIATAN
// ==========================================
$kegiatan_id = isset($_GET['kegiatan_id'])
    ? (int) $_GET['kegiatan_id']
    : 0;

if ($kegiatan_id <= 0) {
    die("ID kegiatan tidak valid.");
}

// ==========================================
// AMBIL DATA KEGIATAN
// ==========================================
$stmt = $conn->prepare("
    SELECT
        nama_kegiatan,
        tanggal,
        waktu,
        lokasi
    FROM kegiatan
    WHERE id = ?
    LIMIT 1
");

$stmt->bind_param("i", $kegiatan_id);
$stmt->execute();

$result = $stmt->get_result();
$kegiatan = $result->fetch_assoc();

$stmt->close();

if (!$kegiatan) {
    die("Kegiatan tidak ditemukan.");
}

// ==========================================
// AMBIL DATA REKAP
// ==========================================
$stmt = $conn->prepare("
    SELECT
        anggota.nama_lengkap,
        anggota.npm,
        anggota.jabatan,
        anggota.divisi,
        absensi.status_kehadiran,
        absensi.keterangan,
        absensi.waktu_absen

    FROM anggota

    LEFT JOIN absensi
        ON anggota.id = absensi.anggota_id
        AND absensi.kegiatan_id = ?

    WHERE anggota.status_keanggotaan = 'aktif'

    ORDER BY anggota.nama_lengkap ASC
");

$stmt->bind_param("i", $kegiatan_id);
$stmt->execute();

$query = $stmt->get_result();

// ==========================================
// NAMA FILE
// ==========================================
$namaFile = preg_replace(
    '/[^A-Za-z0-9_\-]/',
    '_',
    $kegiatan['nama_kegiatan']
);

$namaFile =
    "Rekap_Absensi_" .
    $namaFile .
    ".xls";

// ==========================================
// HEADER DOWNLOAD EXCEL
// ==========================================
header("Content-Type: application/vnd.ms-excel");
header(
    "Content-Disposition: attachment; filename=\"$namaFile\""
);
header("Pragma: no-cache");
header("Expires: 0");
?>

<table border="1">

    <tr>
        <th colspan="8">
            REKAP ABSENSI KEGIATAN
        </th>
    </tr>

    <tr>
        <td colspan="2">
            Nama Kegiatan
        </td>

        <td colspan="6">
            <?= htmlspecialchars(
                $kegiatan['nama_kegiatan']
            ) ?>
        </td>
    </tr>

    <tr>
        <td colspan="2">
            Tanggal
        </td>

        <td colspan="6">
            <?= htmlspecialchars(
                $kegiatan['tanggal']
            ) ?>
        </td>
    </tr>

    <tr>
        <td colspan="2">
            Waktu
        </td>

        <td colspan="6">
            <?= htmlspecialchars(
                $kegiatan['waktu']
                ?? '-'
            ) ?>
        </td>
    </tr>

    <tr>
        <td colspan="2">
            Lokasi
        </td>

        <td colspan="6">
            <?= htmlspecialchars(
                $kegiatan['lokasi']
                ?? '-'
            ) ?>
        </td>
    </tr>

</table>

<br>

<table border="1">

    <thead>

        <tr>

            <th>No</th>

            <th>Nama Anggota</th>

            <th>NPM</th>

            <th>Jabatan</th>

            <th>Divisi</th>

            <th>Status Kehadiran</th>

            <th>Waktu Absen</th>

            <th>Keterangan</th>

        </tr>

    </thead>

    <tbody>

    <?php $no = 1; ?>

    <?php while (
        $data = $query->fetch_assoc()
    ): ?>

        <tr>

            <td>
                <?= $no++ ?>
            </td>

            <td>
                <?= htmlspecialchars(
                    $data['nama_lengkap']
                    ?? '-'
                ) ?>
            </td>

            <td>
                <?= htmlspecialchars(
                    $data['npm']
                    ?? '-'
                ) ?>
            </td>

            <td>
                <?= htmlspecialchars(
                    $data['jabatan']
                    ?? '-'
                ) ?>
            </td>

            <td>
                <?= htmlspecialchars(
                    $data['divisi']
                    ?? '-'
                ) ?>
            </td>

            <td>

                <?php

                if (
                    empty(
                        $data['status_kehadiran']
                    )
                ) {

                    echo "Belum Absen";

                } else {

                    echo htmlspecialchars(
                        ucfirst(
                            $data['status_kehadiran']
                        )
                    );

                }

                ?>

            </td>

            <td>
                <?= htmlspecialchars(
                    $data['waktu_absen']
                    ?? '-'
                ) ?>
            </td>

            <td>
                <?= htmlspecialchars(
                    $data['keterangan']
                    ?? '-'
                ) ?>
            </td>

        </tr>

    <?php endwhile; ?>

    </tbody>

</table>

<?php
$stmt->close();
?>