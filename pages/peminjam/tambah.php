<?php
session_start();

require_once "../../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../../login.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $nis_nip = trim($_POST['nis_nip'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $kelas_jabatan = trim($_POST['kelas_jabatan'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');

    if ($nis_nip === '' || $nama === '' || $kelas_jabatan === '') {
        $error = "NIS/NIP, nama, dan kelas/jabatan wajib diisi.";

    } elseif (strlen($nis_nip) > 20) {
        $error = "NIS/NIP maksimal 20 karakter.";

    } elseif (strlen($nama) > 100) {
        $error = "Nama maksimal 100 karakter.";

    } elseif (strlen($kelas_jabatan) > 50) {
        $error = "Kelas/jabatan maksimal 50 karakter.";

    } elseif (strlen($no_hp) > 15) {
        $error = "Nomor HP maksimal 15 karakter.";

    } else {

        $stmt = $conn->prepare(
            "INSERT INTO peminjam
            (nis_nip, nama, kelas_jabatan, no_hp)
            VALUES (?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "ssss",
            $nis_nip,
            $nama,
            $kelas_jabatan,
            $no_hp
        );

        if ($stmt->execute()) {

            header("Location: index.php");
            exit;

        } else {

            $error = "Data peminjam gagal ditambahkan.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Tambah Peminjam</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <script src="../../assets/js/script.js" defer></script>
</head>

<body>

<h1>Tambah Peminjam</h1>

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
        maxlength="20"
        placeholder="Contoh: 12345"
        required
    >

    <br><br>

    <label>Nama</label><br>

    <input
        type="text"
        name="nama"
        maxlength="100"
        placeholder="Nama lengkap"
        required
    >

    <br><br>

    <label>Kelas/Jabatan</label><br>

    <input
        type="text"
        name="kelas_jabatan"
        maxlength="50"
        placeholder="Contoh: X PPLG 2"
        required
    >

    <br><br>

    <label>No. HP</label><br>

    <input
        type="text"
        name="no_hp"
        maxlength="15"
        placeholder="Contoh: 08123456789"
    >

    <br><br>

    <button type="submit">
        Simpan
    </button>

</form>

</body>
</html>