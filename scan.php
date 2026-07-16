<?php
session_start();
require_once '../config/database.php';

// ==========================================
// CEK TOKEN QR
// ==========================================
$token = isset($_GET['token'])
    ? trim($_GET['token'])
    : '';

if (empty($token)) {
    die("Token QR tidak ditemukan.");
}

// ==========================================
// AMBIL DATA KEGIATAN BERDASARKAN TOKEN
// ==========================================
$stmt = $conn->prepare("
    SELECT
        id,
        nama_kegiatan,
        deskripsi,
        tanggal,
        waktu,
        lokasi,
        status,
        qr_aktif
    FROM kegiatan
    WHERE qr_token = ?
    LIMIT 1
");

if (!$stmt) {
    die("Terjadi kesalahan database: " . $conn->error);
}

$stmt->bind_param("s", $token);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("QR Code tidak valid atau kegiatan tidak ditemukan.");
}

$kegiatan = $result->fetch_assoc();

$stmt->close();

// ==========================================
// STATUS ABSENSI QR
// ==========================================
$qrAktif = isset($kegiatan['qr_aktif'])
    ? (int) $kegiatan['qr_aktif']
    : 0;

// ==========================================
// AMBIL DATA ANGGOTA AKTIF
// ==========================================
$queryAnggota = $conn->query("
    SELECT
        id,
        nama_lengkap,
        npm
    FROM anggota
    WHERE status_keanggotaan = 'aktif'
    ORDER BY nama_lengkap ASC
");

// ==========================================
// VARIABEL PESAN
// ==========================================
$error = '';

// ==========================================
// PROSES ABSENSI
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ======================================
    // CEK ULANG STATUS ABSENSI
    // ======================================
    //
    // Status dicek ulang langsung ke database.
    // Ini penting jika admin menutup absensi
    // ketika halaman scan masih terbuka.
    //
    // ======================================

    $cekStatus = $conn->prepare("
        SELECT qr_aktif
        FROM kegiatan
        WHERE id = ?
        AND qr_token = ?
        LIMIT 1
    ");

    if (!$cekStatus) {

        $error = "Terjadi kesalahan database.";

    } else {

        $cekStatus->bind_param(
            "is",
            $kegiatan['id'],
            $token
        );

        $cekStatus->execute();

        $hasilStatus = $cekStatus->get_result();
        $statusKegiatan = $hasilStatus->fetch_assoc();

        $cekStatus->close();

        // ==================================
        // JIKA ABSENSI SUDAH DITUTUP
        // ==================================

        if (
            !$statusKegiatan ||
            (int) $statusKegiatan['qr_aktif'] !== 1
        ) {

            $error =
                "Sesi absensi sudah ditutup. "
                . "Kamu tidak dapat melakukan absensi.";

            $qrAktif = 0;

        } else {

            // ==================================
            // AMBIL ID ANGGOTA
            // ==================================

            $anggota_id =
                isset($_POST['anggota_id'])
                ? (int) $_POST['anggota_id']
                : 0;


            // ==================================
            // VALIDASI ANGGOTA
            // ==================================

            if ($anggota_id <= 0) {

                $error =
                    "Silakan pilih nama anggota.";

            } else {

                // ==============================
                // CEK ANGGOTA VALID DAN AKTIF
                // ==============================

                $cekAnggota = $conn->prepare("
                    SELECT
                        id,
                        nama_lengkap
                    FROM anggota
                    WHERE id = ?
                    AND status_keanggotaan = 'aktif'
                    LIMIT 1
                ");

                if (!$cekAnggota) {

                    $error =
                        "Terjadi kesalahan saat memeriksa data anggota.";

                } else {

                    $cekAnggota->bind_param(
                        "i",
                        $anggota_id
                    );

                    $cekAnggota->execute();

                    $hasilAnggota =
                        $cekAnggota->get_result();

                    $dataAnggota =
                        $hasilAnggota->fetch_assoc();

                    $cekAnggota->close();


                    // ==========================
                    // ANGGOTA TIDAK DITEMUKAN
                    // ==========================

                    if (!$dataAnggota) {

                        $error =
                            "Data anggota tidak ditemukan "
                            . "atau status anggota tidak aktif.";

                    } else {

                        // ======================
                        // CEK ABSENSI GANDA
                        // ======================

                        $cekAbsensi =
                            $conn->prepare("
                                SELECT id
                                FROM absensi
                                WHERE kegiatan_id = ?
                                AND anggota_id = ?
                                LIMIT 1
                            ");

                        if (!$cekAbsensi) {

                            $error =
                                "Terjadi kesalahan saat "
                                . "memeriksa data absensi.";

                        } else {

                            $cekAbsensi->bind_param(
                                "ii",
                                $kegiatan['id'],
                                $anggota_id
                            );

                            $cekAbsensi->execute();

                            $hasilAbsensi =
                                $cekAbsensi->get_result();

                            $sudahAbsen =
                                $hasilAbsensi->num_rows > 0;

                            $cekAbsensi->close();


                            // ==================
                            // SUDAH ABSEN
                            // ==================

                            if ($sudahAbsen) {

                                $error =
                                    "Kamu sudah melakukan "
                                    . "absensi untuk kegiatan ini.";

                            } else {

                                // ==============================
                                // CEK STATUS SEKALI LAGI
                                // SEBELUM INSERT
                                // ==============================

                                $cekFinal =
                                    $conn->prepare("
                                        SELECT qr_aktif
                                        FROM kegiatan
                                        WHERE id = ?
                                        LIMIT 1
                                    ");

                                $cekFinal->bind_param(
                                    "i",
                                    $kegiatan['id']
                                );

                                $cekFinal->execute();

                                $hasilFinal =
                                    $cekFinal->get_result();

                                $dataFinal =
                                    $hasilFinal->fetch_assoc();

                                $cekFinal->close();


                                // ==============================
                                // ABSENSI SUDAH DITUTUP
                                // ==============================

                                if (
                                    !$dataFinal ||
                                    (int) $dataFinal['qr_aktif']
                                    !== 1
                                ) {

                                    $error =
                                        "Sesi absensi baru saja "
                                        . "ditutup oleh admin.";

                                    $qrAktif = 0;

                                } else {

                                    // ==========================
                                    // SIMPAN ABSENSI
                                    // ==========================

                                    $status_kehadiran =
                                        'hadir';

                                    $keterangan =
                                        'Absensi melalui QR Code';


                                    $insert =
                                        $conn->prepare("
                                            INSERT INTO absensi
                                            (
                                                kegiatan_id,
                                                anggota_id,
                                                status_kehadiran,
                                                keterangan
                                            )
                                            VALUES (?, ?, ?, ?)
                                        ");


                                    if (!$insert) {

                                        $error =
                                            "Terjadi kesalahan "
                                            . "database: "
                                            . $conn->error;

                                    } else {

                                        $insert->bind_param(
                                            "iiss",
                                            $kegiatan['id'],
                                            $anggota_id,
                                            $status_kehadiran,
                                            $keterangan
                                        );


                                        if ($insert->execute()) {

                                            $insert->close();

                                            header(
                                                "Location: scan.php?token="
                                                . urlencode($token)
                                                . "&status=berhasil"
                                            );

                                            exit;

                                        } else {

                                            $error =
                                                "Absensi gagal disimpan: "
                                                . $insert->error;

                                            $insert->close();

                                        }

                                    }

                                }

                            }

                        }

                    }

                }

            }

        }

    }

}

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
        Absensi <?= htmlspecialchars(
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


    <style>

        body {
            background-color: #f5f7fb;
            min-height: 100vh;
        }


        .attendance-wrapper {

            min-height: 100vh;

            display: flex;

            align-items: center;

            padding: 30px 15px;

        }


        .attendance-card {

            border: none;

            border-radius: 20px;

            overflow: hidden;

        }


        .attendance-header {

            background:
                linear-gradient(
                    135deg,
                    #0d6efd,
                    #6545d8
                );

            color: white;

            padding: 35px;

        }


        .attendance-header.closed {

            background:
                linear-gradient(
                    135deg,
                    #495057,
                    #212529
                );

        }


        .attendance-icon {

            width: 60px;

            height: 60px;

            background-color:
                rgba(255,255,255,0.2);

            border-radius: 15px;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 28px;

        }


        .info-item {

            margin-bottom: 15px;

        }


        .info-label {

            color: #6c757d;

            font-size: 13px;

            margin-bottom: 3px;

        }


        .info-value {

            font-weight: 600;

        }


        .btn-absen {

            padding: 12px;

            font-weight: 600;

        }


        .closed-icon {

            width: 80px;

            height: 80px;

            margin: 0 auto;

            border-radius: 50%;

            background-color: #f1f3f5;

            color: #6c757d;

            display: flex;

            align-items: center;

            justify-content: center;

            font-size: 35px;

        }

    </style>

</head>


<body>


<div class="attendance-wrapper">

    <div class="container">

        <div class="row justify-content-center">

            <div class="col-lg-6 col-md-8">


                <div
                    class="card attendance-card shadow"
                >


                    <!-- ================================= -->
                    <!-- HEADER -->
                    <!-- ================================= -->

                    <div
                        class="attendance-header
                        <?= $qrAktif === 1
                            ? ''
                            : 'closed'
                        ?>"
                    >


                        <div
                            class="attendance-icon mb-3"
                        >


                            <?php if (
                                $qrAktif === 1
                            ): ?>


                                <i
                                    class="bi bi-qr-code-scan"
                                ></i>


                            <?php else: ?>


                                <i
                                    class="bi bi-lock-fill"
                                ></i>


                            <?php endif; ?>


                        </div>


                        <h3 class="fw-bold mb-2">


                            <?php if (
                                $qrAktif === 1
                            ): ?>


                                Absensi Kegiatan


                            <?php else: ?>


                                Absensi Ditutup


                            <?php endif; ?>


                        </h3>


                        <p class="mb-0 opacity-75">


                            <?php if (
                                $qrAktif === 1
                            ): ?>


                                Silakan isi kehadiran kamu.


                            <?php else: ?>


                                Sesi absensi kegiatan
                                sudah tidak tersedia.


                            <?php endif; ?>


                        </p>


                    </div>


                    <!-- ================================= -->
                    <!-- BODY -->
                    <!-- ================================= -->

                    <div class="card-body p-4">


                        <!-- ================================= -->
                        <!-- INFORMASI KEGIATAN -->
                        <!-- ================================= -->

                        <h5 class="fw-bold mb-3">

                            <?= htmlspecialchars(
                                $kegiatan['nama_kegiatan']
                            ) ?>

                        </h5>


                        <div
                            class="bg-light rounded-3 p-3 mb-4"
                        >


                            <!-- TANGGAL -->

                            <div class="info-item">

                                <div class="info-label">

                                    <i
                                        class="bi bi-calendar3 me-1"
                                    ></i>

                                    Tanggal

                                </div>


                                <div class="info-value">

                                    <?php

                                    if (
                                        !empty(
                                            $kegiatan['tanggal']
                                        )
                                    ) {

                                        echo htmlspecialchars(
                                            date(
                                                'd-m-Y',
                                                strtotime(
                                                    $kegiatan['tanggal']
                                                )
                                            )
                                        );

                                    } else {

                                        echo '-';

                                    }

                                    ?>

                                </div>

                            </div>


                            <!-- WAKTU -->

                            <div class="info-item">

                                <div class="info-label">

                                    <i
                                        class="bi bi-clock me-1"
                                    ></i>

                                    Waktu

                                </div>


                                <div class="info-value">

                                    <?php

                                    if (
                                        !empty(
                                            $kegiatan['waktu']
                                        )
                                    ) {

                                        echo htmlspecialchars(
                                            date(
                                                'H:i',
                                                strtotime(
                                                    $kegiatan['waktu']
                                                )
                                            )
                                        );

                                    } else {

                                        echo '-';

                                    }

                                    ?>

                                </div>

                            </div>


                            <!-- LOKASI -->

                            <div class="info-item mb-0">

                                <div class="info-label">

                                    <i
                                        class="bi bi-geo-alt me-1"
                                    ></i>

                                    Lokasi

                                </div>


                                <div class="info-value">

                                    <?= htmlspecialchars(
                                        $kegiatan['lokasi']
                                        ?? '-'
                                    ) ?>

                                </div>

                            </div>


                        </div>


                        <!-- ================================= -->
                        <!-- JIKA ABSENSI AKTIF -->
                        <!-- ================================= -->

                        <?php if (
                            $qrAktif === 1
                        ): ?>


                            <!-- STATUS BERHASIL -->

                            <?php if (
                                isset($_GET['status']) &&
                                $_GET['status']
                                === 'berhasil'
                            ): ?>


                                <div
                                    class="alert alert-success"
                                >

                                    <i
                                        class="bi bi-check-circle-fill me-2"
                                    ></i>

                                    Absensi berhasil dicatat.

                                </div>


                            <?php endif; ?>


                            <!-- ERROR -->

                            <?php if (
                                !empty($error)
                            ): ?>


                                <div
                                    class="alert alert-danger"
                                >

                                    <i
                                        class="bi bi-exclamation-circle-fill me-2"
                                    ></i>

                                    <?= htmlspecialchars(
                                        $error
                                    ) ?>

                                </div>


                            <?php endif; ?>


                            <!-- ================================= -->
                            <!-- FORM ABSENSI -->
                            <!-- ================================= -->

                            <form
                                method="POST"
                                action=""
                            >


                                <div class="mb-4">


                                    <label
                                        for="anggota_id"
                                        class="form-label fw-semibold"
                                    >

                                        Pilih Nama Anggota

                                    </label>


                                    <select
                                        name="anggota_id"
                                        id="anggota_id"
                                        class="form-select"
                                        required
                                    >


                                        <option value="">

                                            -- Pilih Nama --

                                        </option>


                                        <?php if (
                                            $queryAnggota &&
                                            $queryAnggota->num_rows > 0
                                        ): ?>


                                            <?php while (
                                                $anggota =
                                                $queryAnggota->fetch_assoc()
                                            ): ?>


                                                <option
                                                    value="<?= (int) $anggota['id'] ?>"
                                                >

                                                    <?= htmlspecialchars(
                                                        $anggota['nama_lengkap']
                                                    ) ?>


                                                    <?php if (
                                                        !empty(
                                                            $anggota['npm']
                                                        )
                                                    ): ?>


                                                        -
                                                        <?= htmlspecialchars(
                                                            $anggota['npm']
                                                        ) ?>


                                                    <?php endif; ?>


                                                </option>


                                            <?php endwhile; ?>


                                        <?php endif; ?>


                                    </select>


                                    <div
                                        class="form-text"
                                    >

                                        Pilih nama kamu untuk
                                        mencatat kehadiran.

                                    </div>


                                </div>


                                <button
                                    type="submit"
                                    class="btn btn-primary btn-absen w-100"
                                >

                                    <i
                                        class="bi bi-check-circle-fill me-2"
                                    ></i>

                                    Absen Sekarang

                                </button>


                            </form>


                        <!-- ================================= -->
                        <!-- JIKA ABSENSI DITUTUP -->
                        <!-- ================================= -->

                        <?php else: ?>


                            <?php if (
                                !empty($error)
                            ): ?>


                                <div
                                    class="alert alert-warning"
                                >

                                    <i
                                        class="bi bi-exclamation-triangle-fill me-2"
                                    ></i>

                                    <?= htmlspecialchars(
                                        $error
                                    ) ?>

                                </div>


                            <?php endif; ?>


                            <div
                                class="text-center py-3"
                            >


                                <div
                                    class="closed-icon mb-3"
                                >

                                    <i
                                        class="bi bi-lock-fill"
                                    ></i>

                                </div>


                                <h5 class="fw-bold">

                                    Sesi Absensi Sudah Ditutup

                                </h5>


                                <p
                                    class="text-muted mb-0"
                                >

                                    Kamu tidak dapat melakukan
                                    absensi untuk kegiatan ini
                                    karena sesi absensi sudah
                                    ditutup oleh admin.

                                </p>


                            </div>


                        <?php endif; ?>


                    </div>


                </div>


            </div>

        </div>

    </div>

</div>


<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
></script>


</body>

</html>