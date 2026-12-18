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

try {
    $conn->begin_transaction();

    $stmt = $conn->prepare(
        "SELECT alat_id, jumlah
         FROM detail_peminjaman
         WHERE peminjaman_id = ?"
    );
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $details = $stmt->get_result();

    while ($detail = $details->fetch_assoc()) {
        $stmtStok = $conn->prepare(
            "UPDATE alat SET jumlah_stok = jumlah_stok + ? WHERE id = ?"
        );
        $stmtStok->bind_param("ii", $detail["jumlah"], $detail["alat_id"]);
        $stmtStok->execute();
    }

    $stmt = $conn->prepare("DELETE FROM peminjaman WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $conn->commit();
    $message = "Peminjaman berhasil dihapus.";
} catch (Throwable $error) {
    $conn->rollback();
    $message = "Peminjaman tidak dapat dihapus karena masih terkait dengan proses pengembalian.";
}

header("Location: index.php?message=" . rawurlencode($message));
exit;
?>