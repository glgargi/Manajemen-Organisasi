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
// CEK TOKEN
// ==========================================
if (!isset($_GET['token']) || empty($_GET['token'])) {
    die("Token QR tidak ditemukan.");
}

$token = $_GET['token'];

// ==========================================
// AMBIL DATA KEGIATAN BERDASARKAN TOKEN
// ==========================================
$stmt = $conn->prepare("
    SELECT *
    FROM kegiatan
    WHERE qr_token = ?
    LIMIT 1
");

$stmt->bind_param("s", $token);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("QR Code tidak valid atau kegiatan tidak ditemukan.");
}

$kegiatan = $result->fetch_assoc();

// ==========================================
// URL YANG AKAN DIMASUKKAN KE QR CODE
// ==========================================

// Sesuaikan nama folder project kamu jika berbeda.
// Contoh:
// http://localhost:8888/organisasi/absensi/scan.php?token=xxxxx

$baseUrl = "http://192.168.1.53:8888/organisasi-mahasiswa";

$scanUrl =
    $baseUrl .
    "/absensi/scan.php?token=" .
    urlencode($token);

// ==========================================
// QR CODE API
// ==========================================
$qrImage =
    "https://api.qrserver.com/v1/create-qr-code/" .
    "?size=300x300&data=" .
    urlencode($scanUrl);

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
        QR Absensi | Website Manajemen Organisasi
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

<div class="container py-5">

    <div class="row justify-content-center">

        <div class="col-lg-6 col-md-8">

            <div class="card shadow-sm border-0">

                <div class="card-body p-5 text-center">

                    <!-- ICON -->

                    <div class="mb-3">

                        <i
                            class="bi bi-qr-code-scan text-primary"
                            style="font-size: 45px;"
                        ></i>

                    </div>


                    <!-- JUDUL -->

                    <h3 class="fw-bold mb-2">

                        QR Code Absensi

                    </h3>


                    <p class="text-muted mb-4">

                        Scan QR Code untuk melakukan absensi kegiatan.

                    </p>


                    <!-- INFORMASI KEGIATAN -->

                    <div
                        class="bg-light rounded-3 p-3 mb-4 text-start"
                    >

                        <div class="mb-2">

                            <small class="text-muted">
                                Nama Kegiatan
                            </small>

                            <div class="fw-semibold">

                                <?= htmlspecialchars(
                                    $kegiatan['nama_kegiatan']
                                ) ?>

                            </div>

                        </div>


                        <div class="row">

                            <div class="col-md-6 mb-2">

                                <small class="text-muted">
                                    Tanggal
                                </small>

                                <div>

                                    <?= htmlspecialchars(
                                        date(
                                            'd-m-Y',
                                            strtotime(
                                                $kegiatan['tanggal']
                                            )
                                        )
                                    ) ?>

                                </div>

                            </div>


                            <div class="col-md-6 mb-2">

                                <small class="text-muted">
                                    Waktu
                                </small>

                                <div>

                                    <?php
                                    if (!empty($kegiatan['waktu'])) {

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

                        </div>


                        <div>

                            <small class="text-muted">
                                Lokasi
                            </small>

                            <div>

                                <?= htmlspecialchars(
                                    $kegiatan['lokasi']
                                ) ?>

                            </div>

                        </div>

                    </div>


                    <!-- QR CODE -->

                    <div class="mb-4">

                        <img
                            src="<?= htmlspecialchars($qrImage) ?>"
                            alt="QR Code Absensi"
                            class="img-fluid border rounded-3 p-2"
                            style="max-width: 300px;"
                        >

                    </div>


                    <div class="alert alert-info small">

                        <i class="bi bi-info-circle me-1"></i>

                        Anggota dapat melakukan scan QR Code
                        untuk masuk ke halaman absensi.

                    </div>


                    <!-- BUTTON -->

                    <div
                        class="d-flex justify-content-center gap-2"
                    >

                        <a
                            href="../kegiatan/index.php"
                            class="btn btn-outline-secondary"
                        >

                            <i class="bi bi-arrow-left me-1"></i>

                            Kembali

                        </a>


                        <button
                            type="button"
                            class="btn btn-primary"
                            onclick="window.print()"
                        >

                            <i class="bi bi-printer me-1"></i>

                            Cetak QR

                        </button>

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