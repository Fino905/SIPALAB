<?php
session_start();

require_once "../../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../../login.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $nama_kategori = trim($_POST['nama_kategori'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    if ($nama_kategori === '') {

        $error = "Nama kategori wajib diisi.";

    } elseif (strlen($nama_kategori) > 50) {

        $error = "Nama kategori maksimal 50 karakter.";

    } else {

        $stmt = $conn->prepare(
            "INSERT INTO kategori_alat
            (nama_kategori, deskripsi)
            VALUES (?, ?)"
        );

        $stmt->bind_param(
            "ss",
            $nama_kategori,
            $deskripsi
        );

        if ($stmt->execute()) {

            header("Location: index.php");
            exit;

        } else {

            $error = "Kategori gagal ditambahkan.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Tambah Kategori</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <script src="../../assets/js/script.js" defer></script>
</head>

<body>

<h1>Tambah Kategori Alat</h1>

<?php if ($error): ?>

<p><?= htmlspecialchars($error) ?></p>

<?php endif; ?>

<form method="POST">

    <label>Nama Kategori</label><br>

    <input
        type="text"
        name="nama_kategori"
        maxlength="50"
        required
    >

    <br><br>

    <label>Deskripsi</label><br>

    <textarea name="deskripsi"></textarea>

    <br><br>

    <button type="submit">
        Simpan
    </button>

    <a href="index.php">
        Batal
    </a>

</form>

</body>
</html>