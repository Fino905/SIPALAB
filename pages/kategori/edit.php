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

// Mengambil data kategori berdasarkan ID
$stmt = $conn->prepare(
    "SELECT * FROM kategori_alat WHERE id = ?"
);

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();
$data = $result->fetch_assoc();

if (!$data) {
    die("Data kategori tidak ditemukan.");
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $nama = trim($_POST["nama_kategori"]);
    $deskripsi = trim($_POST["deskripsi"]);

    if ($nama == "") {

        $error = "Nama kategori wajib diisi.";

    } else {

        $stmt = $conn->prepare(
            "UPDATE kategori_alat
             SET nama_kategori = ?, deskripsi = ?
             WHERE id = ?"
        );

        $stmt->bind_param(
            "ssi",
            $nama,
            $deskripsi,
            $id
        );

        if ($stmt->execute()) {

            header("Location: index.php");
            exit;

        } else {

            $error = "Data kategori gagal diperbarui.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Edit Kategori</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <script src="../../assets/js/script.js" defer></script>
</head>

<body>

<h1>Edit Kategori Alat</h1>

<?php if ($error): ?>
    <p><?= htmlspecialchars($error) ?></p>
<?php endif; ?>

<form method="POST">

    <label>Nama Kategori</label><br>

    <input
        type="text"
        name="nama_kategori"
        value="<?= htmlspecialchars($data["nama_kategori"]) ?>"
        required
    >

    <br><br>

    <label>Deskripsi</label><br>

    <textarea name="deskripsi"><?= htmlspecialchars($data["deskripsi"] ?? "") ?></textarea>

    <br><br>

    <button type="submit">
        Simpan Perubahan
    </button>

    <a href="index.php">
        Batal
    </a>

</form>

</body>
</html>