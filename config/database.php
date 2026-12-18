<?php

$host = "localhost";
$user = "root";
$password = "";
$database = "sipalab";

$conn = new mysqli($host, $user, $password, $database);

// Mengecek apakah koneksi berhasil
if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

function require_admin_access(): void
{
    if (($_SESSION["role"] ?? "") === "petugas") {
        header("Location: /SIPALAB/pages/peminjaman/index.php");
        exit;
    }
}

if (($_SESSION["role"] ?? "") === "petugas") {
    $requestPath = parse_url($_SERVER["REQUEST_URI"] ?? "", PHP_URL_PATH) ?? "";
        $isAllowed = str_ends_with($requestPath, "/dashboard.php")
            || (str_contains($requestPath, "/pages/peminjaman/")
        && !str_ends_with($requestPath, "/hapus.php"))
        || str_contains($requestPath, "/pages/pengembalian/")
        || str_ends_with($requestPath, "/logout.php");

    if (!$isAllowed) {
        header("Location: /SIPALAB/pages/peminjaman/index.php");
        exit;
    }
}
?>