<?php
session_start();

require_once "../../config/database.php";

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
    "DELETE FROM kategori_alat WHERE id = ?"
);

$stmt->bind_param("i", $id);

try {
    $stmt->execute();
    $message = "Kategori berhasil dihapus.";
} catch (Throwable $error) {
    $message = $conn->errno === 1451
        ? "Kategori tidak dapat dihapus karena masih digunakan oleh data alat."
        : "Kategori gagal dihapus. Silakan coba lagi.";
}

// Kembali ke halaman kategori
header("Location: index.php?message=" . rawurlencode($message));
exit;
?>