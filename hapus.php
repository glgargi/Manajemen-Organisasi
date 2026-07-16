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
// CEK ID PENGUMUMAN
// ==========================================

$id = isset($_GET['id'])
    ? (int) $_GET['id']
    : 0;

if ($id <= 0) {
    header("Location: index.php?status=hapus-gagal");
    exit;
}

// ==========================================
// CEK DATA PENGUMUMAN
// ==========================================

$stmtCek = $conn->prepare("
    SELECT id
    FROM pengumuman
    WHERE id = ?
    LIMIT 1
");

if (!$stmtCek) {
    header("Location: index.php?status=hapus-gagal");
    exit;
}

$stmtCek->bind_param(
    "i",
    $id
);

$stmtCek->execute();

$resultCek = $stmtCek->get_result();

$pengumuman = $resultCek->fetch_assoc();

$stmtCek->close();

// ==========================================
// JIKA DATA TIDAK DITEMUKAN
// ==========================================

if (!$pengumuman) {
    header("Location: index.php?status=hapus-gagal");
    exit;
}

// ==========================================
// HAPUS PENGUMUMAN
// ==========================================

$stmt = $conn->prepare("
    DELETE FROM pengumuman
    WHERE id = ?
");

if (!$stmt) {
    header("Location: index.php?status=hapus-gagal");
    exit;
}

$stmt->bind_param(
    "i",
    $id
);

// ==========================================
// EKSEKUSI HAPUS
// ==========================================

if ($stmt->execute()) {

    $stmt->close();

    header(
        "Location: index.php?status=hapus-berhasil"
    );

    exit;

}

// ==========================================
// JIKA GAGAL
// ==========================================

$stmt->close();

header(
    "Location: index.php?status=hapus-gagal"
);

exit;

?>