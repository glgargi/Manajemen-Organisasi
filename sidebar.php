<?php

// ==========================================
// PASTIKAN SESSION AKTIF
// ==========================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


// ==========================================
// AMBIL DATA USER
// ==========================================

$sidebarNama = $_SESSION['nama'] ?? 'User';

$sidebarRole = strtolower(
    trim(
        $_SESSION['role'] ?? ''
    )
);

$sidebarAnggotaId = isset(
    $_SESSION['anggota_id']
)
    ? (int) $_SESSION['anggota_id']
    : 0;


// ==========================================
// CEK ROLE
// ==========================================

$isAdmin =
    ($sidebarRole === 'admin');

$isAnggota =
    ($sidebarRole === 'anggota');


// ==========================================
// HALAMAN AKTIF
// ==========================================

$currentPage =
    $currentPage ?? '';

?>

<!-- ========================================= -->
<!-- SIDEBAR -->
<!-- ========================================= -->

<aside class="col-md-2 sidebar p-0">


    <!-- ===================================== -->
    <!-- BRAND -->
    <!-- ===================================== -->

    <div class="sidebar-brand">

        <div
            class="d-flex align-items-center gap-3"
        >

            <div class="sidebar-brand-icon">

                <i
                    class="bi bi-people-fill"
                ></i>

            </div>


            <div>

                <h5 class="mb-0">

                    Organisasi

                </h5>

                <small class="text-white-50">

                    Management System

                </small>

            </div>

        </div>

    </div>


    <!-- ===================================== -->
    <!-- USER INFORMATION -->
    <!-- ===================================== -->

    <div class="sidebar-user">

        <div
            class="d-flex align-items-center gap-3"
        >

            <!-- USER ICON -->

            <div class="sidebar-user-icon">

                <?php if ($isAdmin): ?>

                    <i
                        class="bi bi-person-gear"
                    ></i>

                <?php else: ?>

                    <i
                        class="bi bi-person-fill"
                    ></i>

                <?php endif; ?>

            </div>


            <!-- USER INFO -->

            <div class="sidebar-user-info">

                <div class="sidebar-user-name">

                    <?= htmlspecialchars(
                        $sidebarNama
                    ) ?>

                </div>


                <small
                    class="sidebar-user-role"
                >

                    <?php if ($isAdmin): ?>

                        Administrator

                    <?php elseif ($isAnggota): ?>

                        Anggota

                    <?php else: ?>

                        User

                    <?php endif; ?>

                </small>

            </div>

        </div>

    </div>


    <!-- ===================================== -->
    <!-- MENU -->
    <!-- ===================================== -->

    <nav class="sidebar-menu">


        <!-- ================================= -->
        <!-- DASHBOARD -->
        <!-- ADMIN & ANGGOTA -->
        <!-- ================================= -->

        <a
            href="../dashboard/index.php"
            class="<?= $currentPage === 'dashboard'
                ? 'active'
                : ''
            ?>"
        >

            <i
                class="bi bi-grid-fill"
            ></i>

            <span>

                Dashboard

            </span>

        </a>


        <!-- ================================= -->
        <!-- MENU ADMIN -->
        <!-- ================================= -->

        <?php if ($isAdmin): ?>


            <!-- DATA ANGGOTA -->

            <a
                href="../anggota/index.php"
                class="<?= $currentPage === 'anggota'
                    ? 'active'
                    : ''
                ?>"
            >

                <i
                    class="bi bi-people-fill"
                ></i>

                <span>

                    Data Anggota

                </span>

            </a>


        <?php endif; ?>


        <!-- ================================= -->
        <!-- KEGIATAN -->
        <!-- ADMIN & ANGGOTA -->
        <!-- ================================= -->

        <a
            href="../kegiatan/index.php"
            class="<?= $currentPage === 'kegiatan'
                ? 'active'
                : ''
            ?>"
        >

            <i
                class="bi bi-calendar-event"
            ></i>

            <span>

                Kegiatan

            </span>

        </a>


        <!-- ================================= -->
        <!-- ABSENSI -->
        <!-- ADMIN ONLY -->
        <!-- ================================= -->

        <?php if ($isAdmin): ?>

            <a
                href="../absensi/index.php"
                class="<?= $currentPage === 'absensi'
                    ? 'active'
                    : ''
                ?>"
            >

                <i
                    class="bi bi-qr-code-scan"
                ></i>

                <span>

                    Absensi

                </span>

            </a>

        <?php endif; ?>


        <!-- ================================= -->
        <!-- KAS ORGANISASI -->
        <!-- ADMIN ONLY -->
        <!-- ================================= -->

        <?php if ($isAdmin): ?>

            <a
                href="../kas/index.php"
                class="<?= $currentPage === 'kas'
                    ? 'active'
                    : ''
                ?>"
            >

                <i
                    class="bi bi-wallet2"
                ></i>

                <span>

                    Kas Organisasi

                </span>

            </a>

        <?php endif; ?>


        <!-- ================================= -->
        <!-- PENGUMUMAN -->
        <!-- ADMIN & ANGGOTA -->
        <!-- ================================= -->

        <a
            href="../pengumuman/index.php"
            class="<?= $currentPage === 'pengumuman'
                ? 'active'
                : ''
            ?>"
        >

            <i
                class="bi bi-megaphone"
            ></i>

            <span>

                Pengumuman

            </span>

        </a>


        <!-- ================================= -->
        <!-- DOKUMEN -->
        <!-- ADMIN & ANGGOTA -->
        <!-- ================================= -->

        <a
            href="../dokumen/index.php"
            class="<?= $currentPage === 'dokumen'
                ? 'active'
                : ''
            ?>"
        >

            <i
                class="bi bi-folder2-open"
            ></i>

            <span>

                Dokumen

            </span>

        </a>


        <!-- ================================= -->
        <!-- PEMBATAS -->
        <!-- ================================= -->

        <hr class="sidebar-divider">


        <!-- ================================= -->
        <!-- INFORMASI ROLE -->
        <!-- ================================= -->

        <div
            class="px-3 mb-3"
        >

            <small
                class="text-white-50"
            >

                <?php if ($isAdmin): ?>

                    <i
                        class="bi bi-shield-check me-1"
                    ></i>

                    Akses Administrator

                <?php elseif ($isAnggota): ?>

                    <i
                        class="bi bi-person-check me-1"
                    ></i>

                    Akses Anggota

                <?php endif; ?>

            </small>

        </div>


        <!-- ================================= -->
        <!-- LOGOUT -->
        <!-- ================================= -->

        <a
            href="../auth/logout.php"
            class="sidebar-logout"
        >

            <i
                class="bi bi-box-arrow-left"
            ></i>

            <span>

                Logout

            </span>

        </a>


    </nav>

</aside>