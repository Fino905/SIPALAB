<?php
session_start();

require_once "../../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../../login.php");
    exit;
}

$error = "";

$peminjam = $conn->query(
    "SELECT id, nis_nip, nama
    FROM peminjam
    ORDER BY nama ASC"
);

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $peminjam_id = (int) ($_POST['peminjam_id'] ?? 0);
    $tanggal_pinjam = $_POST['tanggal_pinjam'] ?? '';
    $tanggal_kembali_rencana = $_POST['tanggal_kembali_rencana'] ?? '';

    if ($peminjam_id <= 0 || $tanggal_pinjam === '' || $tanggal_kembali_rencana === '') {
        $error = "Peminjam dan kedua tanggal wajib diisi.";

    } elseif ($tanggal_kembali_rencana < $tanggal_pinjam) {
        $error = "Tanggal kembali tidak boleh sebelum tanggal pinjam.";

    } else {

        $stmt = $conn->prepare(
            "INSERT INTO peminjaman
            (peminjam_id, user_id, tanggal_pinjam, tanggal_kembali_rencana, status)
            VALUES (?, ?, ?, ?, 'dipinjam')"
        );

        $stmt->bind_param(
            "iiss",
            $peminjam_id,
            $_SESSION['user_id'],
            $tanggal_pinjam,
            $tanggal_kembali_rencana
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
    <title>Tambah Peminjaman</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <script src="../../assets/js/script.js" defer></script>
</head>

<body data-role="<?= htmlspecialchars($_SESSION["role"] ?? "") ?>">

<h1>Tambah Peminjaman</h1>

<a href="index.php">← Kembali</a>

<br><br>

<?php if ($error): ?>

    <p><?= htmlspecialchars($error) ?></p>

<?php endif; ?>

<form method="POST">

    <label>Peminjam</label><br>

    <select name="peminjam_id" required>
        <option value="">-- Pilih Peminjam --</option>

        <?php while ($data = $peminjam->fetch_assoc()): ?>
            <option value="<?= (int) $data['id'] ?>">
                <?= htmlspecialchars($data['nis_nip']) ?> -
                <?= htmlspecialchars($data['nama']) ?>
            </option>
        <?php endwhile; ?>
    </select>

    <br><br>

    <label>Tanggal Pinjam</label><br>

    <input
        type="date"
        name="tanggal_pinjam"
        required
    >

    <br><br>

    <label>Rencana Tanggal Kembali</label><br>

    <input
        type="date"
        name="tanggal_kembali_rencana"
        required
    >

    <br><br>

    <button type="submit">
        Simpan
    </button>

</form>

</body>
</html>