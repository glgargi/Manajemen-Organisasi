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
// DATA KEGIATAN
// ==========================================
$stmtKegiatan = $conn->prepare("
    SELECT
        nama_kegiatan,
        tanggal,
        waktu,
        lokasi
    FROM kegiatan
    WHERE id = ?
    LIMIT 1
");

$stmtKegiatan->bind_param(
    "i",
    $kegiatan_id
);

$stmtKegiatan->execute();

$resultKegiatan =
    $stmtKegiatan->get_result();

$kegiatan =
    $resultKegiatan->fetch_assoc();

$stmtKegiatan->close();

if (!$kegiatan) {
    die("Kegiatan tidak ditemukan.");
}

// ==========================================
// DATA REKAP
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

$stmt->bind_param(
    "i",
    $kegiatan_id
);

$stmt->execute();

$query = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>
    Cetak Rekap Absensi
</title>

<style>

body {
    font-family: Arial, sans-serif;
    margin: 40px;
    color: #222;
}

.header {
    text-align: center;
    margin-bottom: 30px;
}

.header h2 {
    margin-bottom: 5px;
}

.header p {
    margin-top: 0;
    color: #555;
}

.info {
    margin-bottom: 25px;
}

.info table {
    border: none;
}

.info td {
    padding: 4px 10px 4px 0;
}

table.data {
    width: 100%;
    border-collapse: collapse;
}

table.data th,
table.data td {
    border: 1px solid #333;
    padding: 8px;
    font-size: 12px;
}

table.data th {
    background: #eee;
}

.text-center {
    text-align: center;
}

.print-button {
    margin-bottom: 25px;
}

button {
    padding: 10px 18px;
    border: none;
    background: #0d6efd;
    color: white;
    border-radius: 5px;
    cursor: pointer;
}

@media print {

    .print-button {
        display: none;
    }

    body {
        margin: 15px;
    }

}

</style>

</head>

<body>


<div class="print-button">

    <button
        onclick="window.print()"
    >
        Cetak / Simpan PDF
    </button>

</div>


<div class="header">

    <h2>
        REKAP ABSENSI KEGIATAN
    </h2>

    <p>
        Sistem Manajemen Organisasi Mahasiswa
    </p>

</div>


<div class="info">

    <table>

        <tr>

            <td>
                <strong>
                    Nama Kegiatan
                </strong>
            </td>

            <td>
                :
            </td>

            <td>
                <?= htmlspecialchars(
                    $kegiatan['nama_kegiatan']
                ) ?>
            </td>

        </tr>


        <tr>

            <td>
                <strong>
                    Tanggal
                </strong>
            </td>

            <td>
                :
            </td>

            <td>

                <?= !empty(
                    $kegiatan['tanggal']
                )
                    ? date(
                        'd-m-Y',
                        strtotime(
                            $kegiatan['tanggal']
                        )
                    )
                    : '-'
                ?>

            </td>

        </tr>


        <tr>

            <td>
                <strong>
                    Waktu
                </strong>
            </td>

            <td>
                :
            </td>

            <td>

                <?= !empty(
                    $kegiatan['waktu']
                )
                    ? date(
                        'H:i',
                        strtotime(
                            $kegiatan['waktu']
                        )
                    )
                    : '-'
                ?>

            </td>

        </tr>


        <tr>

            <td>
                <strong>
                    Lokasi
                </strong>
            </td>

            <td>
                :
            </td>

            <td>
                <?= htmlspecialchars(
                    $kegiatan['lokasi']
                    ?? '-'
                ) ?>
            </td>

        </tr>

    </table>

</div>


<table class="data">

    <thead>

        <tr>

            <th>No</th>

            <th>Nama</th>

            <th>NPM</th>

            <th>Jabatan</th>

            <th>Divisi</th>

            <th>Status</th>

            <th>Waktu Absen</th>

            <th>Keterangan</th>

        </tr>

    </thead>


    <tbody>


    <?php $no = 1; ?>


    <?php while (
        $data =
        $query->fetch_assoc()
    ): ?>


        <tr>

            <td class="text-center">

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


            <td class="text-center">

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


<script>

window.addEventListener(
    'load',
    function () {

        // Halaman siap dicetak.

    }
);

</script>


</body>

</html>

<?php
$stmt->close();
?>