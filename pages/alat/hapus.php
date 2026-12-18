<?php
session_start();

require_once "../../config/database.php";

// Mengecek login
if (!isset($_SESSION["user_id"])) {
    header("Location: ../../login.php");
    exit;
}

// Mengambil ID dari URL
$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

if ($id <= 0) {
    header("Location: index.php");
    exit;
}

// Menghapus data berdasarkan ID
$stmt = $conn->prepare(
    "DELETE FROM alat WHERE id = ?"
);

$stmt->bind_param("i", $id);

try {
    $stmt->execute();
    $message = "Alat berhasil dihapus.";
} catch (Throwable $error) {
    $message = "Alat tidak dapat dihapus karena masih digunakan dalam data peminjaman.";
}

// Kembali ke halaman data alat
header("Location: index.php?message=" . rawurlencode($message));
exit;
?>