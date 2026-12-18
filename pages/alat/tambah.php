<?php
session_start();

require_once "../../config/database.php";

// Mengecek apakah user sudah login
if (!isset($_SESSION["user_id"])) {
    header("Location: ../../login.php");
    exit;
}

$error = "";

$folder_gambar = realpath(__DIR__ . "/../../assets/images/alat");
$daftar_gambar = [];

if ($folder_gambar !== false) {
    foreach (scandir($folder_gambar) as $nama_file) {
        $path_gambar = $folder_gambar . DIRECTORY_SEPARATOR . $nama_file;

        if (is_file($path_gambar) && preg_match('/\.(jpg|jpeg|png|webp)$/i', $nama_file)) {
            $daftar_gambar[] = $nama_file;
        }
    }
}

sort($daftar_gambar);

// Mengambil semua kategori untuk dropdown
$kategori = $conn->query(
    "SELECT id, nama_kategori
     FROM kategori_alat
     ORDER BY nama_kategori ASC"
);

// Jika form dikirim
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $kode_alat = trim($_POST['kode_alat'] ?? '');
    $nama_alat = trim($_POST['nama_alat'] ?? '');
    $kategori_id = (int) ($_POST['kategori_id'] ?? 0);
    $kondisi = $_POST['kondisi'] ?? '';
    $jumlah_stok = (int) ($_POST['jumlah_stok'] ?? 0);
    $gambar_alat = trim($_POST['gambar_alat'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    if ($kode_alat === '' || $nama_alat === '') {
        $error = "Kode alat dan nama alat wajib diisi.";

    } elseif ($kategori_id <= 0) {
        $error = "Kategori alat harus dipilih.";

    } elseif (!in_array($kondisi, ['baik', 'rusak ringan', 'rusak berat'], true)) {
        $error = "Kondisi alat tidak valid.";

    } elseif ($jumlah_stok < 0) {
        $error = "Jumlah stok tidak boleh kurang dari 0.";

    } else {

        // Menyimpan data alat
        $stmt = $conn->prepare(
            "INSERT INTO alat
            (
                kode_alat,
                nama_alat,
                kategori_id,
                kondisi,
                jumlah_stok,
                gambar_alat,
                deskripsi
            )
            VALUES (?, ?, ?, ?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "ssisiss",
            $kode_alat,
            $nama_alat,
            $kategori_id,
            $kondisi,
            $jumlah_stok,
            $gambar_alat,
            $deskripsi
        );

        if ($stmt->execute()) {

            header("Location: index.php");
            exit;

        } else {

            $error = "Data alat gagal ditambahkan.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Tambah Data Alat</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <script src="../../assets/js/script.js" defer></script>
</head>

<body>

<h1>Tambah Data Alat</h1>

<a href="index.php">← Kembali</a>

<br><br>

<?php if ($error): ?>

    <p><?= htmlspecialchars($error) ?></p>

<?php endif; ?>

<form method="POST">

    <!-- Kode alat -->
    <label>Kode Alat</label><br>

    <input
        type="text"
        name="kode_alat"
        placeholder="Contoh: ALT-001"
        required
    >

    <br><br>


    <!-- Nama alat -->
    <label>Nama Alat</label><br>

    <input
        type="text"
        name="nama_alat"
        placeholder="Contoh: Proyektor"
        required
    >

    <br><br>


    <!-- Kategori -->
    <label>Kategori</label><br>

    <select name="kategori_id" required>

        <option value="">
            -- Pilih Kategori --
        </option>

        <?php while ($data = $kategori->fetch_assoc()): ?>

            <option value="<?= $data["id"] ?>">
                <?= htmlspecialchars($data["nama_kategori"]) ?>
            </option>

        <?php endwhile; ?>

    </select>

    <br><br>


    <!-- Kondisi -->
    <label>Kondisi</label><br>

    <select name="kondisi" required>

        <option value="baik">
            Baik
        </option>

        <option value="rusak ringan">
            Rusak Ringan
        </option>

        <option value="rusak berat">
            Rusak Berat
        </option>

    </select>

    <br><br>


    <!-- Stok -->
    <label>Jumlah Stok</label><br>

    <input
        type="number"
        name="jumlah_stok"
        min="0"
        required
    >

    <br><br>


    <!-- Gambar -->
    <label>Gambar Alat</label><br>

    <select name="gambar_alat">
        <option value="">-- Tanpa Gambar --</option>

        <?php foreach ($daftar_gambar as $nama_gambar): ?>
            <option value="<?= htmlspecialchars($nama_gambar) ?>">
                <?= htmlspecialchars($nama_gambar) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <small>
        Pilih gambar yang tersedia di assets/images/alat/
    </small>

    <br><br>


    <!-- Deskripsi -->
    <label>Deskripsi</label><br>

    <textarea
        name="deskripsi"
        rows="5"
        cols="40"
        placeholder="Masukkan deskripsi alat"
    ></textarea>

    <br><br>

    <button type="submit">
        Simpan Data
    </button>

</form>

</body>
</html>