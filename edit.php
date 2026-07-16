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
// CEK ROLE ADMIN
// ==========================================

$role = strtolower(
    trim(
        $_SESSION['role'] ?? ''
    )
);

if ($role !== 'admin') {
    header("Location: index.php");
    exit;
}

// ==========================================
// MENU SIDEBAR AKTIF
// ==========================================

$currentPage = 'pengumuman';

// ==========================================
// CEK ID PENGUMUMAN
// ==========================================

$id = isset($_GET['id'])
    ? (int) $_GET['id']
    : 0;

if ($id <= 0) {
    header("Location: index.php");
    exit;
}

// ==========================================
// AMBIL DATA PENGUMUMAN
// ==========================================

$stmt = $conn->prepare("
    SELECT
        id,
        judul,
        isi,
        tanggal
    FROM pengumuman
    WHERE id = ?
    LIMIT 1
");

if (!$stmt) {
    die("Terjadi kesalahan pada sistem.");
}

$stmt->bind_param(
    "i",
    $id
);

$stmt->execute();

$result = $stmt->get_result();

$pengumuman = $result->fetch_assoc();

$stmt->close();

// ==========================================
// CEK DATA PENGUMUMAN
// ==========================================

if (!$pengumuman) {
    header("Location: index.php");
    exit;
}

// ==========================================
// VARIABEL FORM
// ==========================================

$error = '';

$judul = $pengumuman['judul'] ?? '';
$isi = $pengumuman['isi'] ?? '';
$tanggal = $pengumuman['tanggal'] ?? '';

// ==========================================
// PROSES UPDATE
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ======================================
    // AMBIL DATA FORM
    // ======================================

    $judul = trim(
        $_POST['judul'] ?? ''
    );

    $isi = trim(
        $_POST['isi'] ?? ''
    );

    $tanggal = trim(
        $_POST['tanggal'] ?? ''
    );

    // ======================================
    // VALIDASI DATA
    // ======================================

    if (
        $judul === '' ||
        $isi === '' ||
        $tanggal === ''
    ) {

        $error =
            "Semua data pengumuman harus diisi.";

    } elseif (
        mb_strlen($judul) > 255
    ) {

        $error =
            "Judul pengumuman terlalu panjang.";

    } else {

        // ==================================
        // VALIDASI FORMAT TANGGAL
        // ==================================

        $tanggalValid =
            DateTime::createFromFormat(
                'Y-m-d',
                $tanggal
            );

        $formatTanggalValid =
            $tanggalValid &&
            $tanggalValid->format('Y-m-d') === $tanggal;

        if (!$formatTanggalValid) {

            $error =
                "Format tanggal tidak valid.";

        } else {

            // ==================================
            // UPDATE DATABASE
            // ==================================

            $update = $conn->prepare("
                UPDATE pengumuman
                SET
                    judul = ?,
                    isi = ?,
                    tanggal = ?
                WHERE id = ?
            ");

            if (!$update) {

                $error =
                    "Terjadi kesalahan pada sistem.";

            } else {

                $update->bind_param(
                    "sssi",
                    $judul,
                    $isi,
                    $tanggal,
                    $id
                );

                // ==============================
                // EKSEKUSI UPDATE
                // ==============================

                if ($update->execute()) {

                    $update->close();

                    header(
                        "Location: index.php?status=edit-berhasil"
                    );

                    exit;

                } else {

                    $error =
                        "Pengumuman gagal diperbarui.";

                }

                $update->close();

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
        Edit Pengumuman | Website Manajemen Organisasi
    </title>


    <!-- ====================================== -->
    <!-- BOOTSTRAP -->
    <!-- ====================================== -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >


    <!-- ====================================== -->
    <!-- BOOTSTRAP ICONS -->
    <!-- ====================================== -->

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >


    <!-- ====================================== -->
    <!-- CSS GLOBAL -->
    <!-- ====================================== -->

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
                class="page-header d-flex justify-content-between align-items-center mb-4"
            >

                <div>

                    <h2 class="fw-bold mb-1">

                        Edit Pengumuman

                    </h2>

                    <p class="text-muted mb-0">

                        Perbarui informasi pengumuman organisasi.

                    </p>

                </div>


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


            <!-- ================================= -->
            <!-- FORM CARD -->
            <!-- ================================= -->

            <div class="card content-card shadow-sm">

                <div class="card-body p-4">


                    <!-- ================================= -->
                    <!-- CARD HEADER -->
                    <!-- ================================= -->

                    <div class="mb-4">

                        <h5 class="fw-bold mb-1">

                            <i
                                class="bi bi-pencil-square me-2 text-warning"
                            ></i>

                            Informasi Pengumuman

                        </h5>


                        <small class="text-muted">

                            Ubah informasi pengumuman
                            yang diperlukan.

                        </small>

                    </div>


                    <!-- ================================= -->
                    <!-- ERROR -->
                    <!-- ================================= -->

                    <?php if (
                        $error !== ''
                    ): ?>

                        <div
                            class="alert alert-danger alert-dismissible fade show"
                            role="alert"
                        >

                            <i
                                class="bi bi-exclamation-circle-fill me-2"
                            ></i>

                            <?= htmlspecialchars(
                                $error
                            ) ?>


                            <button
                                type="button"
                                class="btn-close"
                                data-bs-dismiss="alert"
                                aria-label="Close"
                            ></button>

                        </div>

                    <?php endif; ?>


                    <!-- ================================= -->
                    <!-- FORM -->
                    <!-- ================================= -->

                    <form
                        method="POST"
                        action=""
                    >

                        <div class="row">


                            <!-- ================================= -->
                            <!-- JUDUL -->
                            <!-- ================================= -->

                            <div class="col-md-8 mb-3">

                                <label
                                    for="judul"
                                    class="form-label fw-semibold"
                                >

                                    Judul Pengumuman

                                    <span class="text-danger">
                                        *
                                    </span>

                                </label>


                                <input
                                    type="text"
                                    id="judul"
                                    name="judul"
                                    class="form-control"
                                    placeholder="Masukkan judul pengumuman"
                                    maxlength="255"
                                    value="<?= htmlspecialchars(
                                        $judul
                                    ) ?>"
                                    required
                                    autofocus
                                >

                            </div>


                            <!-- ================================= -->
                            <!-- TANGGAL -->
                            <!-- ================================= -->

                            <div class="col-md-4 mb-3">

                                <label
                                    for="tanggal"
                                    class="form-label fw-semibold"
                                >

                                    Tanggal

                                    <span class="text-danger">
                                        *
                                    </span>

                                </label>


                                <input
                                    type="date"
                                    id="tanggal"
                                    name="tanggal"
                                    class="form-control"
                                    value="<?= htmlspecialchars(
                                        $tanggal
                                    ) ?>"
                                    required
                                >

                            </div>


                            <!-- ================================= -->
                            <!-- ISI PENGUMUMAN -->
                            <!-- ================================= -->

                            <div class="col-12 mb-3">

                                <label
                                    for="isi"
                                    class="form-label fw-semibold"
                                >

                                    Isi Pengumuman

                                    <span class="text-danger">
                                        *
                                    </span>

                                </label>


                                <textarea
                                    id="isi"
                                    name="isi"
                                    class="form-control"
                                    rows="8"
                                    placeholder="Tuliskan isi pengumuman..."
                                    required
                                ><?= htmlspecialchars(
                                    $isi
                                ) ?></textarea>


                                <div class="form-text">

                                    Perbarui informasi pengumuman
                                    dengan jelas agar mudah dipahami anggota.

                                </div>

                            </div>


                        </div>


                        <!-- ================================= -->
                        <!-- BUTTON -->
                        <!-- ================================= -->

                        <div
                            class="d-flex gap-2 mt-3"
                        >

                            <button
                                type="submit"
                                class="btn btn-primary"
                            >

                                <i
                                    class="bi bi-floppy-fill me-1"
                                ></i>

                                Simpan Perubahan

                            </button>


                            <a
                                href="index.php"
                                class="btn btn-outline-secondary"
                            >

                                <i
                                    class="bi bi-x-circle me-1"
                                ></i>

                                Batal

                            </a>

                        </div>


                    </form>


                </div>

            </div>


        </main>


    </div>

</div>


<!-- ========================================== -->
<!-- BOOTSTRAP JAVASCRIPT -->
<!-- ========================================== -->

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
></script>


</body>

</html>