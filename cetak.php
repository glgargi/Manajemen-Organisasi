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
    header("Location: index.php");
    exit;
}

// ==========================================
// AMBIL DATA KEGIATAN
// ==========================================
$stmtKegiatan = $conn->prepare("
    SELECT
        id,
        nama_kegiatan,
        tanggal,
        waktu,
        lokasi,
        status
    FROM kegiatan
    WHERE id = ?
    LIMIT 1
");

if (!$stmtKegiatan) {
    die("Terjadi kesalahan database: " . $conn->error);
}

$stmtKegiatan->bind_param("i", $kegiatan_id);
$stmtKegiatan->execute();

$resultKegiatan = $stmtKegiatan->get_result();
$kegiatan = $resultKegiatan->fetch_assoc();

$stmtKegiatan->close();

if (!$kegiatan) {
    die("Data kegiatan tidak ditemukan.");
}

// ==========================================
// HITUNG TOTAL ANGGOTA AKTIF
// ==========================================
$queryTotalAnggota = $conn->query("
    SELECT COUNT(*) AS total
    FROM anggota
    WHERE status_keanggotaan = 'aktif'
");

$totalAnggota = 0;

if ($queryTotalAnggota) {
    $dataTotalAnggota = $queryTotalAnggota->fetch_assoc();
    $totalAnggota = (int) ($dataTotalAnggota['total'] ?? 0);
}

// ==========================================
// HITUNG STATISTIK ABSENSI
// ==========================================
$stmtStatistik = $conn->prepare("
    SELECT
        SUM(
            CASE
                WHEN LOWER(status_kehadiran) = 'hadir'
                THEN 1
                ELSE 0
            END
        ) AS hadir,

        SUM(
            CASE
                WHEN LOWER(status_kehadiran) = 'izin'
                THEN 1
                ELSE 0
            END
        ) AS izin,

        SUM(
            CASE
                WHEN LOWER(status_kehadiran) = 'sakit'
                THEN 1
                ELSE 0
            END
        ) AS sakit,

        SUM(
            CASE
                WHEN LOWER(status_kehadiran) IN ('alpa', 'alpha')
                THEN 1
                ELSE 0
            END
        ) AS alpa,

        COUNT(DISTINCT anggota_id) AS total_tercatat

    FROM absensi
    WHERE kegiatan_id = ?
");

if (!$stmtStatistik) {
    die("Terjadi kesalahan database: " . $conn->error);
}

$stmtStatistik->bind_param("i", $kegiatan_id);
$stmtStatistik->execute();

$resultStatistik = $stmtStatistik->get_result();
$statistik = $resultStatistik->fetch_assoc();

$stmtStatistik->close();

// ==========================================
// DATA STATISTIK
// ==========================================
$totalHadir = (int) ($statistik['hadir'] ?? 0);
$totalIzin = (int) ($statistik['izin'] ?? 0);
$totalSakit = (int) ($statistik['sakit'] ?? 0);
$totalAlpa = (int) ($statistik['alpa'] ?? 0);
$totalTercatat = (int) ($statistik['total_tercatat'] ?? 0);

$totalBelumAbsen = max(
    0,
    $totalAnggota - $totalTercatat
);

$persentaseHadir = $totalAnggota > 0
    ? round(($totalHadir / $totalAnggota) * 100, 1)
    : 0;

// ==========================================
// AMBIL DATA REKAP ANGGOTA
// ==========================================
$stmtRekap = $conn->prepare("
    SELECT
        a.id AS anggota_id,
        a.nama_lengkap,
        a.npm,
        a.jabatan,
        a.divisi,

        ab.status_kehadiran,
        ab.keterangan,
        ab.waktu_absen

    FROM anggota a

    LEFT JOIN absensi ab
        ON ab.anggota_id = a.id
        AND ab.kegiatan_id = ?

    WHERE a.status_keanggotaan = 'aktif'

    ORDER BY a.nama_lengkap ASC
");

if (!$stmtRekap) {
    die("Terjadi kesalahan database: " . $conn->error);
}

$stmtRekap->bind_param("i", $kegiatan_id);
$stmtRekap->execute();

$queryRekap = $stmtRekap->get_result();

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
        Rekap Absensi - <?= htmlspecialchars($kegiatan['nama_kegiatan']) ?>
    </title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px;
            font-family: Arial, Helvetica, sans-serif;
            color: #222;
            background-color: #f5f5f5;
        }

        .print-container {
            max-width: 1200px;
            margin: 0 auto;
            background-color: #ffffff;
            padding: 40px;
            border-radius: 10px;
        }

        /* ==========================================
           TOMBOL
        ========================================== */

        .action-buttons {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-bottom: 30px;
        }

        .btn {
            display: inline-block;
            padding: 10px 18px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
            cursor: pointer;
            border: none;
        }

        .btn-back {
            background-color: #6c757d;
            color: white;
        }

        .btn-print {
            background-color: #0d6efd;
            color: white;
        }

        /* ==========================================
           HEADER
        ========================================== */

        .document-header {
            text-align: center;
            padding-bottom: 20px;
            margin-bottom: 25px;
            border-bottom: 3px solid #222;
        }

        .document-header h1 {
            margin: 0 0 8px;
            font-size: 24px;
        }

        .document-header h2 {
            margin: 0;
            font-size: 18px;
            font-weight: normal;
        }

        /* ==========================================
           INFORMASI KEGIATAN
        ========================================== */

        .activity-info {
            margin-bottom: 25px;
        }

        .info-table {
            width: 100%;
            border-collapse: collapse;
        }

        .info-table td {
            padding: 5px 0;
            vertical-align: top;
        }

        .info-label {
            width: 150px;
            font-weight: bold;
        }

        .info-separator {
            width: 20px;
        }

        /* ==========================================
           STATISTIK
        ========================================== */

        .statistics {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 10px;
            margin-bottom: 25px;
        }

        .stat-box {
            border: 1px solid #ccc;
            padding: 12px;
            text-align: center;
            border-radius: 6px;
        }

        .stat-box .label {
            font-size: 12px;
            margin-bottom: 5px;
        }

        .stat-box .number {
            font-size: 22px;
            font-weight: bold;
        }

        /* ==========================================
           TABEL ABSENSI
        ========================================== */

        .attendance-title {
            margin-top: 30px;
            margin-bottom: 10px;
            font-size: 18px;
        }

        .attendance-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }

        .attendance-table th,
        .attendance-table td {
            border: 1px solid #333;
            padding: 8px;
            text-align: left;
            vertical-align: middle;
        }

        .attendance-table th {
            background-color: #eeeeee;
            text-align: center;
        }

        .attendance-table .text-center {
            text-align: center;
        }

        /* ==========================================
           FOOTER
        ========================================== */

        .document-footer {
            margin-top: 30px;
            font-size: 11px;
            color: #666;
        }

        /* ==========================================
           PRINT
        ========================================== */

        @media print {

            @page {
                size: A4 landscape;
                margin: 12mm;
            }

            body {
                background-color: white;
                padding: 0;
            }

            .print-container {
                max-width: none;
                padding: 0;
                border-radius: 0;
            }

            .no-print {
                display: none !important;
            }

            .attendance-table {
                font-size: 10px;
            }

            .attendance-table th,
            .attendance-table td {
                padding: 5px;
            }

            .statistics {
                gap: 5px;
            }

            .stat-box {
                padding: 8px;
            }

            .stat-box .number {
                font-size: 18px;
            }

            tr {
                page-break-inside: avoid;
            }

        }

    </style>

</head>

<body>

<div class="print-container">

    <!-- ==========================================
         TOMBOL AKSI
    ========================================== -->

    <div class="action-buttons no-print">

        <a
            href="rekap.php?kegiatan_id=<?= $kegiatan_id ?>"
            class="btn btn-back"
        >
            ← Kembali
        </a>

        <button
            type="button"
            class="btn btn-print"
            onclick="window.print()"
        >
            Cetak / Simpan PDF
        </button>

    </div>


    <!-- ==========================================
         HEADER DOKUMEN
    ========================================== -->

    <div class="document-header">

        <h1>
            REKAPITULASI ABSENSI
        </h1>

        <h2>
            Sistem Manajemen Organisasi Mahasiswa
        </h2>

    </div>


    <!-- ==========================================
         INFORMASI KEGIATAN
    ========================================== -->

    <div class="activity-info">

        <table class="info-table">

            <tr>

                <td class="info-label">
                    Nama Kegiatan
                </td>

                <td class="info-separator">
                    :
                </td>

                <td>
                    <?= htmlspecialchars(
                        $kegiatan['nama_kegiatan']
                    ) ?>
                </td>

            </tr>


            <tr>

                <td class="info-label">
                    Tanggal
                </td>

                <td class="info-separator">
                    :
                </td>

                <td>

                    <?= !empty($kegiatan['tanggal'])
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

                <td class="info-label">
                    Waktu
                </td>

                <td class="info-separator">
                    :
                </td>

                <td>

                    <?= !empty($kegiatan['waktu'])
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

                <td class="info-label">
                    Lokasi
                </td>

                <td class="info-separator">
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


    <!-- ==========================================
         STATISTIK
    ========================================== -->

    <div class="statistics">


        <div class="stat-box">

            <div class="label">
                Total Anggota
            </div>

            <div class="number">
                <?= $totalAnggota ?>
            </div>

        </div>


        <div class="stat-box">

            <div class="label">
                Hadir
            </div>

            <div class="number">
                <?= $totalHadir ?>
            </div>

        </div>


        <div class="stat-box">

            <div class="label">
                Izin
            </div>

            <div class="number">
                <?= $totalIzin ?>
            </div>

        </div>


        <div class="stat-box">

            <div class="label">
                Sakit
            </div>

            <div class="number">
                <?= $totalSakit ?>
            </div>

        </div>


        <div class="stat-box">

            <div class="label">
                Alpa
            </div>

            <div class="number">
                <?= $totalAlpa ?>
            </div>

        </div>


        <div class="stat-box">

            <div class="label">
                Belum Absen
            </div>

            <div class="number">
                <?= $totalBelumAbsen ?>
            </div>

        </div>


    </div>


    <p>

        <strong>
            Persentase Kehadiran:
        </strong>

        <?= $persentaseHadir ?>%

    </p>


    <!-- ==========================================
         DAFTAR ABSENSI
    ========================================== -->

    <h3 class="attendance-title">
        Daftar Kehadiran Anggota
    </h3>


    <table class="attendance-table">

        <thead>

            <tr>

                <th>
                    No
                </th>

                <th>
                    Nama Anggota
                </th>

                <th>
                    NPM
                </th>

                <th>
                    Jabatan
                </th>

                <th>
                    Divisi
                </th>

                <th>
                    Status
                </th>

                <th>
                    Waktu Absen
                </th>

                <th>
                    Keterangan
                </th>

            </tr>

        </thead>


        <tbody>


        <?php if (
            $queryRekap &&
            $queryRekap->num_rows > 0
        ): ?>


            <?php $no = 1; ?>


            <?php while (
                $rekap =
                $queryRekap->fetch_assoc()
            ): ?>


                <?php

                $statusKehadiran =
                    strtolower(
                        $rekap['status_kehadiran']
                        ?? ''
                    );

                if (
                    $statusKehadiran === ''
                ) {

                    $statusTampil =
                        'Belum Absen';

                } elseif (
                    $statusKehadiran === 'alpha'
                ) {

                    $statusTampil =
                        'Alpa';

                } else {

                    $statusTampil =
                        ucfirst(
                            $statusKehadiran
                        );

                }

                ?>


                <tr>


                    <td class="text-center">

                        <?= $no++ ?>

                    </td>


                    <td>

                        <?= htmlspecialchars(
                            $rekap['nama_lengkap']
                            ?? '-'
                        ) ?>

                    </td>


                    <td>

                        <?= htmlspecialchars(
                            $rekap['npm']
                            ?? '-'
                        ) ?>

                    </td>


                    <td>

                        <?= htmlspecialchars(
                            $rekap['jabatan']
                            ?? '-'
                        ) ?>

                    </td>


                    <td>

                        <?= htmlspecialchars(
                            $rekap['divisi']
                            ?? '-'
                        ) ?>

                    </td>


                    <td class="text-center">

                        <?= htmlspecialchars(
                            $statusTampil
                        ) ?>

                    </td>


                    <td>

                        <?php

                        if (
                            !empty(
                                $rekap['waktu_absen']
                            )
                        ) {

                            echo htmlspecialchars(
                                date(
                                    'd-m-Y H:i',
                                    strtotime(
                                        $rekap[
                                            'waktu_absen'
                                        ]
                                    )
                                )
                            );

                        } else {

                            echo '-';

                        }

                        ?>

                    </td>


                    <td>

                        <?= !empty(
                            $rekap['keterangan']
                        )
                            ? htmlspecialchars(
                                $rekap['keterangan']
                            )
                            : '-'
                        ?>

                    </td>


                </tr>


            <?php endwhile; ?>


        <?php else: ?>


            <tr>

                <td
                    colspan="8"
                    class="text-center"
                >

                    Belum ada data anggota.

                </td>

            </tr>


        <?php endif; ?>


        </tbody>

    </table>


    <!-- ==========================================
         FOOTER
    ========================================== -->

    <div class="document-footer">

        Dokumen dicetak pada:

        <?= date('d-m-Y H:i') ?>

    </div>

</div>


<?php

$stmtRekap->close();

?>

</body>

</html>