<?php
// config.php
$host = "localhost";
$user = "aioaomjk_elinktech";
$pass = "VBY.lN.nntH~qHoT";
$db   = "aioaomjk_db_undangan";

// Membuat koneksi
$conn = mysqli_connect($host, $user, $pass, $db);

// Mengatur charset sesuai data hosting Anda
if ($conn) {
    mysqli_set_charset($conn, "utf8mb4");
}

// Cek koneksi
if (!$conn) {
    die("Koneksi Database Gagal: " . mysqli_connect_error());
}
?>