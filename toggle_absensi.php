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
// AMBIL STATUS QR KEGIATAN
// ==========================================

$stmt = $conn->prepare("
    SELECT
        id,
        qr_aktif
    FROM kegiatan
    WHERE id = ?
    LIMIT 1
");

if (!$stmt) {

    header(
        "Location: index.php?status=absensi-gagal"
    );

    exit;
}

// ==========================================
// BIND PARAMETER
// ==========================================

$stmt->bind_param(
    "i",
    $id
);

// ==========================================
// EKSEKUSI QUERY
// ==========================================

if (!$stmt->execute()) {

    $stmt->close();

    header(
        "Location: index.php?status=absensi-gagal"
    );

    exit;
}

$result = $stmt->get_result();

$kegiatan = $result->fetch_assoc();

$stmt->close();

// ==========================================
// CEK KEGIATAN DITEMUKAN
// ==========================================

if (!$kegiatan) {

    header(
        "Location: index.php?status=absensi-gagal"
    );

    exit;
}

// ==========================================
// AMBIL STATUS ABSENSI SAAT INI
// ==========================================

$statusSekarang =
    (int) (
        $kegiatan['qr_aktif']
        ?? 0
    );

// ==========================================
// TENTUKAN STATUS BARU
// ==========================================
//
// qr_aktif = 0
// Absensi ditutup
//
// qr_aktif = 1
// Absensi dibuka
//
// ==========================================

$statusBaru =
    $statusSekarang === 1
    ? 0
    : 1;

// ==========================================
// UPDATE STATUS ABSENSI
// ==========================================

$update = $conn->prepare("
    UPDATE kegiatan
    SET qr_aktif = ?
    WHERE id = ?
");

if (!$update) {

    header(
        "Location: index.php?status=absensi-gagal"
    );

    exit;
}

// ==========================================
// BIND PARAMETER
// ==========================================

$update->bind_param(
    "ii",
    $statusBaru,
    $id
);

// ==========================================
// EKSEKUSI UPDATE
// ==========================================

if (!$update->execute()) {

    $update->close();

    header(
        "Location: index.php?status=absensi-gagal"
    );

    exit;
}

$update->close();

// ==========================================
// TENTUKAN PESAN STATUS
// ==========================================

$statusPesan =
    $statusBaru === 1
    ? 'absensi-dibuka'
    : 'absensi-ditutup';

// ==========================================
// REDIRECT KE HALAMAN KEGIATAN
// ==========================================

header(
    "Location: index.php?status="
    . urlencode($statusPesan)
);

exit;

?>