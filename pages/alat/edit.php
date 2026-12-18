<?php
session_start();

require_once "../../config/database.php";

// Mengecek apakah user sudah login
if (!isset($_SESSION["user_id"])) {
    header("Location: ../../login.php");
    exit;
}

// Mengambil ID alat dari URL
$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

if ($id <= 0) {
    header("Location: index.php");
    exit;
}

// Mengambil data alat
$stmt = $conn->prepare(
    "SELECT * FROM alat WHERE id = ?"
);

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();
$data = $result->fetch_assoc();

if (!$data) {
    die("Data alat tidak ditemukan.");
}

// Mengambil data kategori
$kategori = $conn->query(
    "SELECT id, nama_kategori
     FROM kategori_alat
     ORDER BY nama_kategori ASC"
);

$error = "";

// Jika form dikirim
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $kode_alat = trim($_POST["kode_alat"]);
    $nama_alat = trim($_POST["nama_alat"]);
    $kategori_id = (int) $_POST["kategori_id"];
    $kondisi = $_POST["kondisi"];
    $jumlah_stok = (int) $_POST["jumlah_stok"];
    $gambar_alat = trim($_POST["gambar_alat"]);
    $deskripsi = trim($_POST["deskripsi"]);

    // Validasi
    if (
        $kode_alat == "" ||
        $nama_alat == "" ||
        $kategori_id <= 0 ||
        $jumlah_stok < 0
    ) {

        $error = "Data wajib diisi dengan benar.";

    } else {

        // Mengupdate data alat
        $stmt = $conn->prepare(
            "UPDATE alat SET
                kode_alat = ?,
                nama_alat = ?,
                kategori_id = ?,
                kondisi = ?,
                jumlah_stok = ?,
                gambar_alat = ?,
                deskripsi = ?
             WHERE id = ?"
        );

        $stmt->bind_param(
            "ssisissi",
            $kode_alat,
            $nama_alat,
            $kategori_id,
            $kondisi,
            $jumlah_stok,
            $gambar_alat,
            $deskripsi,
            $id
        );

        if ($stmt->execute()) {

            header("Location: index.php");
            exit;

        } else {

            $error = "Data alat gagal diperbarui.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Edit Data Alat</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <script src="../../assets/js/script.js" defer></script>
</head>

<body>

<h1>Edit Data Alat</h1>

<a href="index.php">← Kembali</a>

<br><br>

<?php if ($error): ?>

    <p><?= htmlspecialchars($error) ?></p>

<?php endif; ?>

<form method="POST">

    <label>Kode Alat</label><br>

    <input
        type="text"
        name="kode_alat"
        value="<?= htmlspecialchars($data["kode_alat"]) ?>"
        required
    >

    <br><br>


    <label>Nama Alat</label><br>

    <input
        type="text"
        name="nama_alat"
        value="<?= htmlspecialchars($data["nama_alat"]) ?>"
        required
    >

    <br><br>


    <label>Kategori</label><br>

    <select name="kategori_id" required>

        <option value="">
            -- Pilih Kategori --
        </option>

        <?php while ($kat = $kategori->fetch_assoc()): ?>

            <option
                value="<?= $kat["id"] ?>"
                <?= $kat["id"] == $data["kategori_id"] ? "selected" : "" ?>
            >
                <?= htmlspecialchars($kat["nama_kategori"]) ?>
            </option>

        <?php endwhile; ?>

    </select>

    <br><br>


    <label>Kondisi</label><br>

    <select name="kondisi" required>

        <option
            value="baik"
            <?= $data["kondisi"] == "baik" ? "selected" : "" ?>
        >
            Baik
        </option>

        <option
            value="rusak ringan"
            <?= $data["kondisi"] == "rusak ringan" ? "selected" : "" ?>
        >
            Rusak Ringan
        </option>

        <option
            value="rusak berat"
            <?= $data["kondisi"] == "rusak berat" ? "selected" : "" ?>
        >
            Rusak Berat
        </option>

    </select>

    <br><br>


    <label>Jumlah Stok</label><br>

    <input
        type="number"
        name="jumlah_stok"
        min="0"
        value="<?= $data["jumlah_stok"] ?>"
        required
    >

    <br><br>


    <label>Nama File Gambar</label><br>

    <input
        type="text"
        name="gambar_alat"
        value="<?= htmlspecialchars($data["gambar_alat"] ?? "") ?>"
        placeholder="Contoh: proyektor.png"
    >

    <br><br>


    <label>Deskripsi</label><br>

    <textarea
        name="deskripsi"
        rows="5"
        cols="40"
    ><?= htmlspecialchars($data["deskripsi"] ?? "") ?></textarea>

    <br><br>

    <button type="submit">
        Simpan Perubahan
    </button>

</form>

</body>
</html>