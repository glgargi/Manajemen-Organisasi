<?php

$host = "sql201.infinityfree.com";
$username = "if0_42426684";
$password = "Gilangargi";
$database = "if0_42426684_db_organisasi";
$port = 3306;

$conn = mysqli_connect(
    $host,
    $username,
    $password,
    $database,
    $port
);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");
?>