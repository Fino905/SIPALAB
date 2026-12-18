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

// Mengambil data lama
$stmt = $conn->prepare(
    "SELECT * FROM peminjam WHERE id = ?"
);

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();
$data = $result->fetch_assoc();

if (!$data) {
    die("Data peminjam tidak ditemukan.");
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $nis_nip = trim($_POST["nis_nip"]);
    $nama = trim($_POST["nama"]);
    $kelas_jabatan = trim($_POST["kelas_jabatan"]);
    $no_hp = trim($_POST["no_hp"]);

    if (
        $nis_nip == "" ||
        $nama == "" ||
        $kelas_jabatan == ""
    ) {

        $error = "Data wajib diisi dengan benar.";

    } else {

        $stmt = $conn->prepare(
            "UPDATE peminjam SET
                nis_nip = ?,
                nama = ?,
                kelas_jabatan = ?,
                no_hp = ?
             WHERE id = ?"
        );

        $stmt->bind_param(
            "ssssi",
            $nis_nip,
            $nama,
            $kelas_jabatan,
            $no_hp,
            $id
        );

        if ($stmt->execute()) {

            header("Location: index.php");
            exit;

        } else {

            $error = "Data gagal diperbarui.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Edit Peminjam</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <script src="../../assets/js/script.js" defer></script>
</head>

<body>

<h1>Edit Peminjam</h1>

<a href="index.php">← Kembali</a>

<br><br>

<?php if ($error): ?>

    <p><?= htmlspecialchars($error) ?></p>

<?php endif; ?>

<form method="POST">

    <label>NIS/NIP</label><br>

    <input
        type="text"
        name="nis_nip"
        value="<?= htmlspecialchars($data["nis_nip"]) ?>"
        required
    >

    <br><br>

    <label>Nama</label><br>

    <input
        type="text"
        name="nama"
        value="<?= htmlspecialchars($data["nama"]) ?>"
        required
    >

    <br><br>

    <label>Kelas/Jabatan</label><br>

    <input
        type="text"
        name="kelas_jabatan"
        value="<?= htmlspecialchars($data["kelas_jabatan"]) ?>"
        required
    >

    <br><br>

    <label>No. HP</label><br>

    <input
        type="text"
        name="no_hp"
        value="<?= htmlspecialchars($data["no_hp"] ?? "") ?>"
    >

    <br><br>

    <button type="submit">
        Simpan Perubahan
    </button>

</form>

</body>
</html>