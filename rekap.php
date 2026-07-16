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
// MENU SIDEBAR AKTIF
// ==========================================
$currentPage = 'absensi';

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
$stmt = $conn->prepare("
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

if (!$stmt) {
    die("Terjadi kesalahan database: " . $conn->error);
}

$stmt->bind_param(
    "i",
    $kegiatan_id
);

$stmt->execute();

$result = $stmt->get_result();

$kegiatan = $result->fetch_assoc();

$stmt->close();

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

    $dataTotalAnggota =
        $queryTotalAnggota->fetch_assoc();

    $totalAnggota =
        (int) ($dataTotalAnggota['total'] ?? 0);
}

// ==========================================
// HITUNG STATISTIK KEHADIRAN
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
    die(
        "Terjadi kesalahan database: "
        . $conn->error
    );
}

$stmtStatistik->bind_param(
    "i",
    $kegiatan_id
);

$stmtStatistik->execute();

$resultStatistik =
    $stmtStatistik->get_result();

$statistik =
    $resultStatistik->fetch_assoc();

$stmtStatistik->close();

// ==========================================
// DATA STATISTIK
// ==========================================
$totalHadir =
    (int) ($statistik['hadir'] ?? 0);

$totalIzin =
    (int) ($statistik['izin'] ?? 0);

$totalSakit =
    (int) ($statistik['sakit'] ?? 0);

$totalAlpa =
    (int) ($statistik['alpa'] ?? 0);

$totalTercatat =
    (int) ($statistik['total_tercatat'] ?? 0);

// ==========================================
// HITUNG BELUM ABSEN
// ==========================================
$totalBelumAbsen =
    max(
        0,
        $totalAnggota - $totalTercatat
    );

// ==========================================
// PERSENTASE KEHADIRAN
// ==========================================
$persentaseHadir =
    $totalAnggota > 0
    ? round(
        ($totalHadir / $totalAnggota) * 100,
        1
    )
    : 0;

// ==========================================
// AMBIL REKAP SEMUA ANGGOTA AKTIF
// ==========================================
$stmtRekap = $conn->prepare("
    SELECT
        a.id AS anggota_id,
        a.nama_lengkap,
        a.npm,
        a.jabatan,
        a.divisi,

        ab.id AS absensi_id,
        ab.status_kehadiran,
        ab.keterangan,
        ab.waktu_absen

    FROM anggota a

    LEFT JOIN absensi ab
        ON ab.anggota_id = a.id
        AND ab.kegiatan_id = ?

    WHERE a.status_keanggotaan = 'aktif'

    ORDER BY
        a.nama_lengkap ASC
");

if (!$stmtRekap) {
    die(
        "Terjadi kesalahan database: "
        . $conn->error
    );
}

$stmtRekap->bind_param(
    "i",
    $kegiatan_id
);

$stmtRekap->execute();

$queryRekap =
    $stmtRekap->get_result();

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
        Rekap Absensi |
        <?= htmlspecialchars(
            $kegiatan['nama_kegiatan']
        ) ?>
    </title>

    <!-- BOOTSTRAP -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- BOOTSTRAP ICONS -->
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >

    <!-- CSS GLOBAL -->
    <link
        rel="stylesheet"
        href="../assets/css/style.css"
    >

</head>

<body>

<div class="container-fluid">

    <div class="row">

        <!-- ================================= -->
        <!-- SIDEBAR -->
        <!-- ================================= -->

        <?php include '../includes/sidebar.php'; ?>


        <!-- ================================= -->
        <!-- MAIN CONTENT -->
        <!-- ================================= -->

        <main class="col-md-10 main-content">


            <!-- ================================= -->
            <!-- HEADER -->
            <!-- ================================= -->

            <div
                class="page-header d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4"
            >

                <div>

                    <h2 class="fw-bold mb-1">

                        Rekap Absensi

                    </h2>

                    <p class="text-muted mb-0">

                        Rekap kehadiran anggota
                        berdasarkan kegiatan.

                    </p>

                </div>


                <!-- TOMBOL AKSI -->

                <div
                    class="d-flex gap-2 flex-wrap"
                >


                    <!-- EXPORT EXCEL -->

                    <a
                        href="export_excel.php?kegiatan_id=<?= $kegiatan_id ?>"
                        class="btn btn-success"
                    >

                        <i
                            class="bi bi-file-earmark-excel-fill me-1"
                        ></i>

                        Export Excel

                    </a>


                    <!-- CETAK / PDF -->

                    <a
                        href="cetak.php?kegiatan_id=<?= $kegiatan_id ?>"
                        class="btn btn-danger"
                        target="_blank"
                    >

                        <i
                            class="bi bi-file-earmark-pdf-fill me-1"
                        ></i>

                        Cetak / PDF

                    </a>


                    <!-- KEMBALI -->

                    <a
                        href="index.php"
                        class="btn btn-outline-secondary"
                    >

                        <i
                            class="bi bi-arrow-left me-1"
                        ></i>

                        Kembali

                    </a>

                </div>

            </div>


            <!-- ================================= -->
            <!-- INFORMASI KEGIATAN -->
            <!-- ================================= -->

            <div
                class="card content-card shadow-sm mb-4"
            >

                <div class="card-body p-4">

                    <div
                        class="d-flex align-items-start gap-3"
                    >

                        <div
                            class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center"
                            style="
                                width: 50px;
                                height: 50px;
                                min-width: 50px;
                            "
                        >

                            <i
                                class="bi bi-calendar-event-fill fs-5"
                            ></i>

                        </div>


                        <div class="flex-grow-1">

                            <div
                                class="d-flex justify-content-between align-items-start flex-wrap gap-2"
                            >

                                <div>

                                    <h5 class="fw-bold mb-2">

                                        <?= htmlspecialchars(
                                            $kegiatan['nama_kegiatan']
                                        ) ?>

                                    </h5>


                                    <div
                                        class="text-muted small"
                                    >

                                        <!-- TANGGAL -->

                                        <span class="me-3">

                                            <i
                                                class="bi bi-calendar3 me-1"
                                            ></i>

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

                                        </span>


                                        <!-- WAKTU -->

                                        <span class="me-3">

                                            <i
                                                class="bi bi-clock me-1"
                                            ></i>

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

                                        </span>


                                        <!-- LOKASI -->

                                        <span>

                                            <i
                                                class="bi bi-geo-alt me-1"
                                            ></i>

                                            <?= htmlspecialchars(
                                                $kegiatan['lokasi']
                                                ?? '-'
                                            ) ?>

                                        </span>

                                    </div>

                                </div>


                                <!-- STATUS KEGIATAN -->

                                <div>

                                    <?php
                                    $statusKegiatan =
                                        $kegiatan['status']
                                        ?? '';
                                    ?>


                                    <?php if (
                                        $statusKegiatan
                                        === 'akan_datang'
                                    ): ?>

                                        <span
                                            class="badge bg-primary"
                                        >

                                            <i
                                                class="bi bi-clock me-1"
                                            ></i>

                                            Akan Datang

                                        </span>


                                    <?php elseif (
                                        $statusKegiatan
                                        === 'berlangsung'
                                    ): ?>

                                        <span
                                            class="badge bg-warning text-dark"
                                        >

                                            <i
                                                class="bi bi-play-circle me-1"
                                            ></i>

                                            Berlangsung

                                        </span>


                                    <?php elseif (
                                        $statusKegiatan
                                        === 'selesai'
                                    ): ?>

                                        <span
                                            class="badge bg-success"
                                        >

                                            <i
                                                class="bi bi-check-circle me-1"
                                            ></i>

                                            Selesai

                                        </span>


                                    <?php else: ?>

                                        <span
                                            class="badge bg-secondary"
                                        >

                                            -

                                        </span>

                                    <?php endif; ?>

                                </div>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            <!-- ================================= -->
            <!-- STATISTIK ABSENSI -->
            <!-- ================================= -->

            <div class="row g-3 mb-4">


                <!-- TOTAL ANGGOTA -->

                <div class="col-md-6 col-lg-2">

                    <div
                        class="card content-card shadow-sm h-100"
                    >

                        <div class="card-body">

                            <div
                                class="text-muted small mb-2"
                            >

                                <i
                                    class="bi bi-people-fill me-1"
                                ></i>

                                Total Anggota

                            </div>

                            <h3 class="fw-bold mb-0">

                                <?= $totalAnggota ?>

                            </h3>

                        </div>

                    </div>

                </div>


                <!-- HADIR -->

                <div class="col-md-6 col-lg-2">

                    <div
                        class="card content-card shadow-sm h-100"
                    >

                        <div class="card-body">

                            <div
                                class="text-success small mb-2"
                            >

                                <i
                                    class="bi bi-check-circle-fill me-1"
                                ></i>

                                Hadir

                            </div>

                            <h3 class="fw-bold mb-0">

                                <?= $totalHadir ?>

                            </h3>

                        </div>

                    </div>

                </div>


                <!-- IZIN -->

                <div class="col-md-6 col-lg-2">

                    <div
                        class="card content-card shadow-sm h-100"
                    >

                        <div class="card-body">

                            <div
                                class="text-primary small mb-2"
                            >

                                <i
                                    class="bi bi-info-circle-fill me-1"
                                ></i>

                                Izin

                            </div>

                            <h3 class="fw-bold mb-0">

                                <?= $totalIzin ?>

                            </h3>

                        </div>

                    </div>

                </div>


                <!-- SAKIT -->

                <div class="col-md-6 col-lg-2">

                    <div
                        class="card content-card shadow-sm h-100"
                    >

                        <div class="card-body">

                            <div
                                class="text-warning small mb-2"
                            >

                                <i
                                    class="bi bi-heart-pulse-fill me-1"
                                ></i>

                                Sakit

                            </div>

                            <h3 class="fw-bold mb-0">

                                <?= $totalSakit ?>

                            </h3>

                        </div>

                    </div>

                </div>


                <!-- ALPA -->

                <div class="col-md-6 col-lg-2">

                    <div
                        class="card content-card shadow-sm h-100"
                    >

                        <div class="card-body">

                            <div
                                class="text-danger small mb-2"
                            >

                                <i
                                    class="bi bi-x-circle-fill me-1"
                                ></i>

                                Alpa

                            </div>

                            <h3 class="fw-bold mb-0">

                                <?= $totalAlpa ?>

                            </h3>

                        </div>

                    </div>

                </div>


                <!-- BELUM ABSEN -->

                <div class="col-md-6 col-lg-2">

                    <div
                        class="card content-card shadow-sm h-100"
                    >

                        <div class="card-body">

                            <div
                                class="text-secondary small mb-2"
                            >

                                <i
                                    class="bi bi-hourglass-split me-1"
                                ></i>

                                Belum Absen

                            </div>

                            <h3 class="fw-bold mb-0">

                                <?= $totalBelumAbsen ?>

                            </h3>

                        </div>

                    </div>

                </div>

            </div>


            <!-- ================================= -->
            <!-- PERSENTASE KEHADIRAN -->
            <!-- ================================= -->

            <div
                class="card content-card shadow-sm mb-4"
            >

                <div class="card-body p-4">

                    <div
                        class="d-flex justify-content-between align-items-center mb-2"
                    >

                        <div>

                            <h6 class="fw-bold mb-1">

                                Persentase Kehadiran

                            </h6>

                            <small class="text-muted">

                                Persentase anggota dengan
                                status hadir pada kegiatan ini.

                            </small>

                        </div>


                        <div
                            class="fw-bold text-primary fs-5"
                        >

                            <?= $persentaseHadir ?>%

                        </div>

                    </div>


                    <div
                        class="progress mt-3"
                        style="height: 10px;"
                    >

                        <div
                            class="progress-bar"
                            role="progressbar"
                            style="width: <?= min(
                                100,
                                $persentaseHadir
                            ) ?>%;"
                            aria-valuenow="<?= $persentaseHadir ?>"
                            aria-valuemin="0"
                            aria-valuemax="100"
                        ></div>

                    </div>

                </div>

            </div>


            <!-- ================================= -->
            <!-- DAFTAR KEHADIRAN ANGGOTA -->
            <!-- ================================= -->

            <div
                class="card content-card shadow-sm"
            >

                <div class="card-body p-4">


                    <!-- HEADER TABEL -->

                    <div
                        class="d-flex justify-content-between align-items-center mb-4"
                    >

                        <div>

                            <h5 class="fw-bold mb-1">

                                Daftar Kehadiran Anggota

                            </h5>

                            <small class="text-muted">

                                Status kehadiran seluruh
                                anggota aktif organisasi.

                            </small>

                        </div>


                        <span class="badge bg-primary">

                            <?= $totalAnggota ?>

                            Anggota

                        </span>

                    </div>


                    <!-- TABEL -->

                    <div class="table-responsive">

                        <table
                            class="table table-hover align-middle"
                        >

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
                                            $rekap[
                                                'status_kehadiran'
                                            ]
                                            ?? ''
                                        );

                                    ?>


                                    <tr>


                                        <!-- NOMOR -->

                                        <td>

                                            <?= $no++ ?>

                                        </td>


                                        <!-- NAMA -->

                                        <td>

                                            <div
                                                class="d-flex align-items-center gap-2"
                                            >

                                                <div
                                                    class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center"
                                                    style="
                                                        width: 36px;
                                                        height: 36px;
                                                        min-width: 36px;
                                                    "
                                                >

                                                    <i
                                                        class="bi bi-person-fill"
                                                    ></i>

                                                </div>


                                                <span
                                                    class="fw-semibold"
                                                >

                                                    <?= htmlspecialchars(
                                                        $rekap[
                                                            'nama_lengkap'
                                                        ]
                                                        ?? '-'
                                                    ) ?>

                                                </span>

                                            </div>

                                        </td>


                                        <!-- NPM -->

                                        <td>

                                            <?= htmlspecialchars(
                                                $rekap['npm']
                                                ?? '-'
                                            ) ?>

                                        </td>


                                        <!-- JABATAN -->

                                        <td>

                                            <?= htmlspecialchars(
                                                $rekap['jabatan']
                                                ?? '-'
                                            ) ?>

                                        </td>


                                        <!-- DIVISI -->

                                        <td>

                                            <?= htmlspecialchars(
                                                $rekap['divisi']
                                                ?? '-'
                                            ) ?>

                                        </td>


                                        <!-- STATUS KEHADIRAN -->

                                        <td>


                                            <?php if (
                                                $statusKehadiran
                                                === 'hadir'
                                            ): ?>

                                                <span
                                                    class="badge bg-success"
                                                >

                                                    <i
                                                        class="bi bi-check-circle-fill me-1"
                                                    ></i>

                                                    Hadir

                                                </span>


                                            <?php elseif (
                                                $statusKehadiran
                                                === 'izin'
                                            ): ?>

                                                <span
                                                    class="badge bg-primary"
                                                >

                                                    <i
                                                        class="bi bi-info-circle-fill me-1"
                                                    ></i>

                                                    Izin

                                                </span>


                                            <?php elseif (
                                                $statusKehadiran
                                                === 'sakit'
                                            ): ?>

                                                <span
                                                    class="badge bg-warning text-dark"
                                                >

                                                    <i
                                                        class="bi bi-heart-pulse me-1"
                                                    ></i>

                                                    Sakit

                                                </span>


                                            <?php elseif (
                                                $statusKehadiran
                                                === 'alpa' ||
                                                $statusKehadiran
                                                === 'alpha'
                                            ): ?>

                                                <span
                                                    class="badge bg-danger"
                                                >

                                                    <i
                                                        class="bi bi-x-circle-fill me-1"
                                                    ></i>

                                                    Alpa

                                                </span>


                                            <?php else: ?>

                                                <span
                                                    class="badge bg-secondary"
                                                >

                                                    <i
                                                        class="bi bi-hourglass-split me-1"
                                                    ></i>

                                                    Belum Absen

                                                </span>


                                            <?php endif; ?>


                                        </td>


                                        <!-- WAKTU ABSEN -->

                                        <td>

                                            <?php

                                            if (
                                                !empty(
                                                    $rekap[
                                                        'waktu_absen'
                                                    ]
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


                                        <!-- KETERANGAN -->

                                        <td>

                                            <?= !empty(
                                                $rekap['keterangan']
                                            )
                                                ? htmlspecialchars(
                                                    $rekap[
                                                        'keterangan'
                                                    ]
                                                )
                                                : '-'
                                            ?>

                                        </td>


                                    </tr>


                                <?php endwhile; ?>


                            <?php else: ?>


                                <!-- DATA KOSONG -->

                                <tr>

                                    <td
                                        colspan="8"
                                        class="text-center py-5"
                                    >

                                        <div class="text-muted">

                                            <i
                                                class="bi bi-people fs-1"
                                            ></i>


                                            <h6 class="mt-3 mb-1">

                                                Belum ada anggota aktif

                                            </h6>


                                            <p class="small mb-0">

                                                Data anggota aktif
                                                akan ditampilkan di sini.

                                            </p>

                                        </div>

                                    </td>

                                </tr>


                            <?php endif; ?>


                            </tbody>

                        </table>

                    </div>

                </div>

            </div>


        </main>

    </div>

</div>


<!-- ================================= -->
<!-- BOOTSTRAP JAVASCRIPT -->
<!-- ================================= -->

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
></script>


</body>

</html>

<?php

// ==========================================
// TUTUP PREPARED STATEMENT
// ==========================================

$stmtRekap->close();

?>