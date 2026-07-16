<?php

require_once '../includes/auth.php';
require_once '../config/database.php';

// ==========================================
// KHUSUS ADMIN
// ==========================================

requireAdmin();


// ==========================================
// CEK ID ANGGOTA
// ==========================================

$anggota_id = isset($_GET['id'])
    ? (int) $_GET['id']
    : 0;


if ($anggota_id <= 0) {

    header(
        "Location: index.php"
    );

    exit;
}


// ==========================================
// AMBIL DATA ANGGOTA
// ==========================================

$stmt = $conn->prepare("
    SELECT
        id,
        nama_lengkap,
        npm,
        jabatan,
        divisi,
        status_keanggotaan
    FROM anggota
    WHERE id = ?
    LIMIT 1
");


if (!$stmt) {

    die(
        "Terjadi kesalahan database: "
        . $conn->error
    );

}


$stmt->bind_param(
    "i",
    $anggota_id
);


$stmt->execute();


$result =
    $stmt->get_result();


$anggota =
    $result->fetch_assoc();


$stmt->close();


// ==========================================
// CEK DATA ANGGOTA
// ==========================================

if (!$anggota) {

    header(
        "Location: index.php"
    );

    exit;
}


// ==========================================
// CEK APAKAH SUDAH PUNYA AKUN
// ==========================================

$stmtAkun = $conn->prepare("
    SELECT
        id,
        email
    FROM users
    WHERE anggota_id = ?
    LIMIT 1
");


if (!$stmtAkun) {

    die(
        "Terjadi kesalahan database: "
        . $conn->error
    );

}


$stmtAkun->bind_param(
    "i",
    $anggota_id
);


$stmtAkun->execute();


$resultAkun =
    $stmtAkun->get_result();


$akun =
    $resultAkun->fetch_assoc();


$stmtAkun->close();


// ==========================================
// VARIABEL
// ==========================================

$error = '';


// ==========================================
// PROSES BUAT AKUN
// ==========================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    !$akun
) {

    $email = trim(
        $_POST['email'] ?? ''
    );


    $password =
        $_POST['password'] ?? '';


    $konfirmasiPassword =
        $_POST['konfirmasi_password'] ?? '';


    // ======================================
    // VALIDASI
    // ======================================

    if (
        $email === '' ||
        $password === '' ||
        $konfirmasiPassword === ''
    ) {

        $error =
            "Semua data akun wajib diisi.";

    } elseif (
        !filter_var(
            $email,
            FILTER_VALIDATE_EMAIL
        )
    ) {

        $error =
            "Format email tidak valid.";

    } elseif (
        strlen($password) < 6
    ) {

        $error =
            "Password minimal 6 karakter.";

    } elseif (
        $password !==
        $konfirmasiPassword
    ) {

        $error =
            "Konfirmasi password tidak sama.";

    } else {


        // ==================================
        // CEK EMAIL SUDAH DIGUNAKAN
        // ==================================

        $cekEmail =
            $conn->prepare("
                SELECT id
                FROM users
                WHERE email = ?
                LIMIT 1
            ");


        if (!$cekEmail) {

            $error =
                "Terjadi kesalahan database.";

        } else {


            $cekEmail->bind_param(
                "s",
                $email
            );


            $cekEmail->execute();


            $hasilEmail =
                $cekEmail->get_result();


            if (
                $hasilEmail->num_rows > 0
            ) {

                $error =
                    "Email sudah digunakan oleh akun lain.";

            } else {


                // ==================================
                // HASH PASSWORD
                // ==================================

                $passwordHash =
                    password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );


                // ==================================
                // DATA USER
                // ==================================

                $nama =
                    $anggota['nama_lengkap'];


                $role =
                    'anggota';


                // ==================================
                // SIMPAN AKUN
                // ==================================

                $insert =
                    $conn->prepare("
                        INSERT INTO users
                        (
                            anggota_id,
                            nama,
                            email,
                            password,
                            role
                        )
                        VALUES (?, ?, ?, ?, ?)
                    ");


                if (!$insert) {

                    $error =
                        "Terjadi kesalahan database: "
                        . $conn->error;

                } else {


                    $insert->bind_param(
                        "issss",
                        $anggota_id,
                        $nama,
                        $email,
                        $passwordHash,
                        $role
                    );


                    if (
                        $insert->execute()
                    ) {

                        $insert->close();

                        header(
                            "Location: index.php?status=akun-berhasil"
                        );

                        exit;

                    } else {

                        $error =
                            "Gagal membuat akun anggota: "
                            . $insert->error;

                    }


                    $insert->close();

                }

            }


            $cekEmail->close();

        }

    }

}


// ==========================================
// MENU SIDEBAR
// ==========================================

$currentPage =
    'anggota';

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
        Buat Akun Anggota | Website Manajemen Organisasi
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

        <?php
        include '../includes/sidebar.php';
        ?>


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

                        Buat Akun Anggota

                    </h2>


                    <p class="text-muted mb-0">

                        Buat akun login untuk anggota organisasi.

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
            <!-- INFORMASI ANGGOTA -->
            <!-- ================================= -->

            <div
                class="card content-card shadow-sm mb-4"
            >


                <div class="card-body p-4">


                    <div
                        class="d-flex align-items-center gap-3"
                    >


                        <div
                            class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center"
                            style="
                                width: 55px;
                                height: 55px;
                                min-width: 55px;
                            "
                        >

                            <i
                                class="bi bi-person-fill fs-4"
                            ></i>

                        </div>


                        <div>


                            <h5 class="fw-bold mb-1">

                                <?= htmlspecialchars(
                                    $anggota['nama_lengkap']
                                ) ?>

                            </h5>


                            <div class="text-muted small">

                                NPM:

                                <?= htmlspecialchars(
                                    $anggota['npm']
                                    ?? '-'
                                ) ?>

                            </div>


                            <div class="text-muted small">

                                <?= htmlspecialchars(
                                    $anggota['jabatan']
                                    ?? '-'
                                ) ?>

                                ·

                                <?= htmlspecialchars(
                                    $anggota['divisi']
                                    ?? '-'
                                ) ?>

                            </div>


                        </div>


                    </div>


                </div>


            </div>


            <!-- ================================= -->
            <!-- JIKA SUDAH PUNYA AKUN -->
            <!-- ================================= -->

            <?php if ($akun): ?>


                <div
                    class="alert alert-success"
                >


                    <div
                        class="d-flex align-items-start gap-3"
                    >


                        <i
                            class="bi bi-check-circle-fill fs-4"
                        ></i>


                        <div>


                            <div class="fw-bold">

                                Anggota ini sudah memiliki akun.

                            </div>


                            <div class="mt-1">

                                Email:

                                <?= htmlspecialchars(
                                    $akun['email']
                                ) ?>

                            </div>


                            <div class="small mt-2">

                                Anggota dapat login menggunakan
                                email tersebut.

                            </div>


                        </div>


                    </div>


                </div>


            <?php else: ?>


                <!-- ================================= -->
                <!-- FORM BUAT AKUN -->
                <!-- ================================= -->

                <div
                    class="card content-card shadow-sm"
                >


                    <div class="card-body p-4">


                        <h5 class="fw-bold mb-1">

                            Informasi Login

                        </h5>


                        <p class="text-muted small mb-4">

                            Tentukan email dan password
                            yang akan digunakan anggota
                            untuk login.

                        </p>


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


                        <form
                            method="POST"
                            action=""
                        >


                            <!-- EMAIL -->

                            <div class="mb-3">


                                <label
                                    for="email"
                                    class="form-label fw-semibold"
                                >

                                    Email Login

                                </label>


                                <input
                                    type="email"
                                    name="email"
                                    id="email"
                                    class="form-control"
                                    placeholder="contoh@email.com"
                                    value="<?= htmlspecialchars(
                                        $_POST['email']
                                        ?? ''
                                    ) ?>"
                                    required
                                >


                            </div>


                            <!-- PASSWORD -->

                            <div class="mb-3">


                                <label
                                    for="password"
                                    class="form-label fw-semibold"
                                >

                                    Password

                                </label>


                                <input
                                    type="password"
                                    name="password"
                                    id="password"
                                    class="form-control"
                                    placeholder="Minimal 6 karakter"
                                    minlength="6"
                                    required
                                >


                            </div>


                            <!-- KONFIRMASI PASSWORD -->

                            <div class="mb-4">


                                <label
                                    for="konfirmasi_password"
                                    class="form-label fw-semibold"
                                >

                                    Konfirmasi Password

                                </label>


                                <input
                                    type="password"
                                    name="konfirmasi_password"
                                    id="konfirmasi_password"
                                    class="form-control"
                                    placeholder="Masukkan kembali password"
                                    minlength="6"
                                    required
                                >


                            </div>


                            <!-- BUTTON -->

                            <div
                                class="d-flex gap-2"
                            >


                                <button
                                    type="submit"
                                    class="btn btn-primary"
                                >

                                    <i
                                        class="bi bi-person-check-fill me-1"
                                    ></i>

                                    Buat Akun Anggota

                                </button>


                                <a
                                    href="index.php"
                                    class="btn btn-outline-secondary"
                                >

                                    Batal

                                </a>


                            </div>


                        </form>


                    </div>


                </div>


            <?php endif; ?>


        </main>


    </div>


</div>


<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
></script>


</body>

</html>