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
// CEK ID KEGIATAN
// ==========================================

$id = isset($_GET['id'])
    ? (int) $_GET['id']
    : 0;

if ($id <= 0) {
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
        qr_token
    FROM kegiatan
    WHERE id = ?
    LIMIT 1
");

if (!$stmt) {
    header("Location: index.php");
    exit;
}

$stmt->bind_param(
    "i",
    $id
);

$stmt->execute();

$result = $stmt->get_result();

$kegiatan = $result->fetch_assoc();

$stmt->close();

// ==========================================
// CEK KEGIATAN DITEMUKAN
// ==========================================

if (!$kegiatan) {
    header("Location: index.php");
    exit;
}

// ==========================================
// AMBIL QR TOKEN
// ==========================================

$qr_token = trim(
    $kegiatan['qr_token'] ?? ''
);

// ==========================================
// GENERATE TOKEN JIKA BELUM ADA
// ==========================================

if ($qr_token === '') {

    try {

        // ======================================
        // GENERATE TOKEN RANDOM
        // ======================================

        $qr_token = bin2hex(
            random_bytes(32)
        );

    } catch (Exception $e) {

        header(
            "Location: index.php?status=qr-gagal"
        );

        exit;
    }

    // ======================================
    // SIMPAN TOKEN KE DATABASE
    // ======================================

    $update = $conn->prepare("
        UPDATE kegiatan
        SET qr_token = ?
        WHERE id = ?
    ");

    if (!$update) {

        header(
            "Location: index.php?status=qr-gagal"
        );

        exit;
    }

    $update->bind_param(
        "si",
        $qr_token,
        $id
    );

    // ======================================
    // EKSEKUSI UPDATE TOKEN
    // ======================================

    if (!$update->execute()) {

        $update->close();

        header(
            "Location: index.php?status=qr-gagal"
        );

        exit;
    }

    $update->close();
}

// ==========================================
// PASTIKAN TOKEN TERSEDIA
// ==========================================

if ($qr_token === '') {

    header(
        "Location: index.php?status=qr-gagal"
    );

    exit;
}

// ==========================================
// REDIRECT KE HALAMAN QR CODE
// ==========================================
//
// QR Code ditampilkan berdasarkan token:
//
// absensi/qr.php?token=TOKEN
//
// Token kemudian digunakan untuk mengidentifikasi
// kegiatan yang sedang melakukan absensi.
//
// ==========================================

header(
    "Location: ../absensi/qr.php?token="
    . urlencode($qr_token)
);

exit;

?>