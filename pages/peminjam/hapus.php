<?php
session_start();

require_once "../../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../../login.php");
    exit;
}

$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

if ($id <= 0) {
    header("Location: index.php");
    exit;
}

// Menghapus data peminjam
$stmt = $conn->prepare(
    "DELETE FROM peminjam WHERE id = ?"
);

$stmt->bind_param("i", $id);

try {
    $stmt->execute();
    $message = "Data peminjam berhasil dihapus.";
} catch (Throwable $error) {
    $message = "Peminjam tidak dapat dihapus karena masih memiliki riwayat peminjaman.";
}

header("Location: index.php?message=" . rawurlencode($message));
exit;
?>