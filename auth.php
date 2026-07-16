<?php

// ==========================================
// MULAI SESSION JIKA BELUM AKTIF
// ==========================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


// ==========================================
// FUNGSI CEK LOGIN
// ==========================================

function requireLogin()
{
    if (!isset($_SESSION['user_id'])) {

        header(
            "Location: ../auth/login.php"
        );

        exit;
    }
}


// ==========================================
// FUNGSI AMBIL ROLE
// ==========================================

function getUserRole()
{
    return strtolower(
        trim(
            $_SESSION['role'] ?? ''
        )
    );
}


// ==========================================
// FUNGSI CEK ADMIN
// ==========================================

function isAdmin()
{
    return getUserRole() === 'admin';
}


// ==========================================
// FUNGSI CEK ANGGOTA
// ==========================================

function isAnggota()
{
    return getUserRole() === 'anggota';
}


// ==========================================
// PROTEKSI KHUSUS ADMIN
// ==========================================

function requireAdmin()
{
    requireLogin();

    if (!isAdmin()) {

        header(
            "Location: ../dashboard/index.php?status=akses-ditolak"
        );

        exit;
    }
}


// ==========================================
// PROTEKSI KHUSUS ANGGOTA
// ==========================================

function requireAnggota()
{
    requireLogin();

    if (!isAnggota()) {

        header(
            "Location: ../dashboard/index.php?status=akses-ditolak"
        );

        exit;
    }
}


// ==========================================
// PROTEKSI BERDASARKAN DAFTAR ROLE
// ==========================================

function requireRole(array $allowedRoles)
{
    requireLogin();

    $role = getUserRole();

    if (
        !in_array(
            $role,
            $allowedRoles,
            true
        )
    ) {

        header(
            "Location: ../dashboard/index.php?status=akses-ditolak"
        );

        exit;
    }
}