<?php
session_start();

require_once '../config/database.php';


// ==========================================
// JIKA SUDAH LOGIN
// ==========================================

if (isset($_SESSION['user_id'])) {

    header("Location: ../dashboard/index.php");
    exit;

}


// ==========================================
// VARIABEL
// ==========================================

$error = '';


// ==========================================
// PROSES LOGIN
// ==========================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['login'])
) {

    // ======================================
    // AMBIL INPUT
    // ======================================

    $email = trim(
        $_POST['email'] ?? ''
    );

    $password =
        $_POST['password'] ?? '';


    // ======================================
    // VALIDASI INPUT
    // ======================================

    if (
        $email === '' ||
        $password === ''
    ) {

        $error =
            "Email dan password wajib diisi.";

    } elseif (
        !filter_var(
            $email,
            FILTER_VALIDATE_EMAIL
        )
    ) {

        $error =
            "Format email tidak valid.";

    } else {


        // ==================================
        // AMBIL DATA USER
        // ==================================

        $stmt = $conn->prepare("
            SELECT
                id,
                anggota_id,
                nama,
                email,
                password,
                role
            FROM users
            WHERE email = ?
            LIMIT 1
        ");


        if (!$stmt) {

            $error =
                "Terjadi kesalahan pada sistem.";

        } else {


            $stmt->bind_param(
                "s",
                $email
            );


            $stmt->execute();


            $result =
                $stmt->get_result();


            // ==================================
            // CEK USER
            // ==================================

            if (
                $result->num_rows === 1
            ) {

                $user =
                    $result->fetch_assoc();


                // ==================================
                // CEK PASSWORD
                // ==================================

                if (
                    password_verify(
                        $password,
                        $user['password']
                    )
                ) {


                    // ==================================
                    // NORMALISASI ROLE
                    // ==================================

                    $role =
                        strtolower(
                            trim(
                                $user['role']
                            )
                        );


                    // ==================================
                    // CEK ROLE YANG DIIZINKAN
                    // ==================================

                    $allowedRoles = [
                        'admin',
                        'anggota'
                    ];


                    if (
                        !in_array(
                            $role,
                            $allowedRoles,
                            true
                        )
                    ) {

                        $error =
                            "Role akun tidak valid.";

                    } else {


                        // ==================================
                        // VALIDASI AKUN ANGGOTA
                        // ==================================
                        // Jika role anggota, akun harus
                        // terhubung dengan tabel anggota.
                        // Admin boleh memiliki anggota_id NULL.

                        if (
                            $role === 'anggota' &&
                            empty($user['anggota_id'])
                        ) {

                            $error =
                                "Akun anggota belum terhubung dengan data anggota.";

                        } else {


                            // ==================================
                            // REGENERATE SESSION ID
                            // ==================================

                            session_regenerate_id(
                                true
                            );


                            // ==================================
                            // SIMPAN DATA KE SESSION
                            // ==================================

                            $_SESSION['user_id'] =
                                (int) $user['id'];


                            // ID anggota digunakan untuk
                            // mengambil data pribadi anggota

                            $_SESSION['anggota_id'] =
                                !empty($user['anggota_id'])
                                    ? (int) $user['anggota_id']
                                    : null;


                            $_SESSION['nama'] =
                                $user['nama'];


                            $_SESSION['email'] =
                                $user['email'];


                            $_SESSION['role'] =
                                $role;


                            // ==================================
                            // REDIRECT KE DASHBOARD
                            // ==================================

                            header(
                                "Location: ../dashboard/index.php"
                            );

                            exit;

                        }

                    }

                } else {


                    // ==================================
                    // PASSWORD SALAH
                    // ==================================

                    $error =
                        "Email atau password salah.";

                }

            } else {


                // ==================================
                // USER TIDAK DITEMUKAN
                // ==================================

                $error =
                    "Email atau password salah.";

            }


            $stmt->close();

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
        Login | Website Manajemen Organisasi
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
    <!-- CSS LOGIN -->
    <!-- ====================================== -->

    <link
        rel="stylesheet"
        href="../assets/css/login.css"
    >


</head>


<body>


<div class="login-page">


    <div class="container">


        <div
            class="row justify-content-center align-items-center min-vh-100"
        >


            <div
                class="col-xl-4 col-lg-5 col-md-7 col-sm-9"
            >


                <!-- ================================= -->
                <!-- LOGIN CARD -->
                <!-- ================================= -->

                <div class="login-card">


                    <!-- ================================= -->
                    <!-- HEADER -->
                    <!-- ================================= -->

                    <div class="login-header">


                        <div class="login-logo">

                            <i
                                class="bi bi-people-fill"
                            ></i>

                        </div>


                        <h2 class="login-title">

                            Selamat Datang

                        </h2>


                        <p class="login-subtitle">

                            Website Manajemen
                            Organisasi Mahasiswa

                        </p>


                    </div>


                    <!-- ================================= -->
                    <!-- FORM AREA -->
                    <!-- ================================= -->

                    <div class="login-body">


                        <!-- ================================= -->
                        <!-- PESAN ERROR -->
                        <!-- ================================= -->

                        <?php if (
                            !empty($error)
                        ): ?>


                            <div
                                class="alert alert-danger d-flex align-items-center"
                                role="alert"
                            >


                                <i
                                    class="bi bi-exclamation-circle-fill me-2"
                                ></i>


                                <div>

                                    <?= htmlspecialchars(
                                        $error
                                    ) ?>

                                </div>


                            </div>


                        <?php endif; ?>


                        <!-- ================================= -->
                        <!-- FORM LOGIN -->
                        <!-- ================================= -->

                        <form
                            method="POST"
                            action=""
                        >


                            <!-- ================================= -->
                            <!-- EMAIL -->
                            <!-- ================================= -->

                            <div class="mb-3">


                                <label
                                    for="email"
                                    class="form-label"
                                >

                                    Email

                                </label>


                                <div class="input-group">


                                    <span
                                        class="input-group-text"
                                    >

                                        <i
                                            class="bi bi-envelope"
                                        ></i>

                                    </span>


                                    <input
                                        type="email"
                                        class="form-control"
                                        id="email"
                                        name="email"
                                        placeholder="Masukkan email"
                                        value="<?= htmlspecialchars(
                                            $_POST['email']
                                            ?? ''
                                        ) ?>"
                                        autocomplete="email"
                                        required
                                    >


                                </div>


                            </div>


                            <!-- ================================= -->
                            <!-- PASSWORD -->
                            <!-- ================================= -->

                            <div class="mb-4">


                                <label
                                    for="password"
                                    class="form-label"
                                >

                                    Password

                                </label>


                                <div class="input-group">


                                    <span
                                        class="input-group-text"
                                    >

                                        <i
                                            class="bi bi-lock"
                                        ></i>

                                    </span>


                                    <input
                                        type="password"
                                        class="form-control"
                                        id="password"
                                        name="password"
                                        placeholder="Masukkan password"
                                        autocomplete="current-password"
                                        required
                                    >


                                </div>


                            </div>


                            <!-- ================================= -->
                            <!-- BUTTON LOGIN -->
                            <!-- ================================= -->

                            <button
                                type="submit"
                                name="login"
                                class="btn btn-primary login-button w-100"
                            >


                                <i
                                    class="bi bi-box-arrow-in-right me-2"
                                ></i>


                                Login


                            </button>


                        </form>


                    </div>


                    <!-- ================================= -->
                    <!-- FOOTER -->
                    <!-- ================================= -->

                    <div class="login-footer">


                        <i
                            class="bi bi-shield-check me-1"
                        ></i>


                        Sistem Manajemen Organisasi


                    </div>


                </div>


            </div>


        </div>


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