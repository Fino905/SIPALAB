<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit;
}

require_once "../../config/database.php";

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    die("ID peminjaman tidak valid.");
}

/* Ambil data peminjaman */
$stmt = $conn->prepare("
    SELECT 
        p.id,
        pm.nama AS nama_peminjam,
        p.tanggal_pinjam,
        p.tanggal_kembali_rencana,
        p.status
    FROM peminjaman p
    JOIN peminjam pm ON p.peminjam_id = pm.id
    WHERE p.id = ?
      AND p.status IN ('dipinjam', 'terlambat')
");

$stmt->bind_param("i", $id);
$stmt->execute();

$peminjaman = $stmt->get_result()->fetch_assoc();

if (!$peminjaman) {
    die("Data peminjaman tidak ditemukan atau sudah dikembalikan.");
}


/* Proses pengembalian */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $kondisi = $_POST['kondisi'] ?? [];

    if (empty($kondisi)) {
        die("Kondisi alat harus diisi.");
    }

    try {

        $conn->begin_transaction();

        /* Ambil semua detail alat */
        $stmt = $conn->prepare("
            SELECT id, alat_id, jumlah
            FROM detail_peminjaman
            WHERE peminjaman_id = ?
        ");

        $stmt->bind_param("i", $id);
        $stmt->execute();

        $details = $stmt->get_result();

        while ($detail = $details->fetch_assoc()) {

            $detail_id = $detail['id'];
            $alat_id = $detail['alat_id'];
            $jumlah = $detail['jumlah'];

            if (
                !isset($kondisi[$detail_id]) ||
                !in_array(
                    $kondisi[$detail_id],
                    ['baik', 'rusak ringan', 'rusak berat']
                )
            ) {
                throw new Exception("Kondisi alat belum valid.");
            }

            $kondisi_kembali = $kondisi[$detail_id];

            /* Simpan kondisi alat saat dikembalikan */
            $stmt_update = $conn->prepare("
                UPDATE detail_peminjaman
                SET kondisi_saat_kembali = ?
                WHERE id = ?
            ");

            $stmt_update->bind_param(
                "si",
                $kondisi_kembali,
                $detail_id
            );

            $stmt_update->execute();


            /* Kembalikan stok */
            $stmt_stok = $conn->prepare("
                UPDATE alat
                SET jumlah_stok = jumlah_stok + ?
                WHERE id = ?
            ");

            $stmt_stok->bind_param(
                "ii",
                $jumlah,
                $alat_id
            );

            $stmt_stok->execute();
        }


        /* Ubah status peminjaman */
        $stmt_peminjaman = $conn->prepare("
            UPDATE peminjaman
            SET 
                tanggal_kembali_aktual = CURDATE(),
                status = 'dikembalikan'
            WHERE id = ?
        ");

        $stmt_peminjaman->bind_param("i", $id);
        $stmt_peminjaman->execute();


        $conn->commit();

        header("Location: index.php?success=1");
        exit;

    } catch (Exception $error) {

        $conn->rollback();

        die("Pengembalian gagal: " . $error->getMessage());
    }
}


/* Ambil detail alat */
$stmt = $conn->prepare("
    SELECT 
        dp.id,
        a.kode_alat,
        a.nama_alat,
        dp.jumlah,
        dp.kondisi_saat_kembali
    FROM detail_peminjaman dp
    JOIN alat a ON dp.alat_id = a.id
    WHERE dp.peminjaman_id = ?
");

$stmt->bind_param("i", $id);
$stmt->execute();

$details = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Proses Pengembalian</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <script src="../../assets/js/script.js" defer></script>
</head>

<body data-role="<?= htmlspecialchars($_SESSION["role"] ?? "") ?>">

<h2>Proses Pengembalian Alat</h2>

<p>
    <strong>Peminjam:</strong>
    <?= htmlspecialchars($peminjaman['nama_peminjam']); ?>
</p>

<p>
    <strong>Tanggal Pinjam:</strong>
    <?= $peminjaman['tanggal_pinjam']; ?>
</p>

<p>
    <strong>Rencana Kembali:</strong>
    <?= $peminjaman['tanggal_kembali_rencana']; ?>
</p>

<form method="POST">

<table border="1" cellpadding="10" cellspacing="0">

    <tr>
        <th>Kode Alat</th>
        <th>Nama Alat</th>
        <th>Jumlah</th>
        <th>Kondisi Saat Kembali</th>
    </tr>

    <?php while ($row = $details->fetch_assoc()): ?>

    <tr>

        <td><?= htmlspecialchars($row['kode_alat']); ?></td>

        <td><?= htmlspecialchars($row['nama_alat']); ?></td>

        <td><?= $row['jumlah']; ?></td>

        <td>

            <select name="kondisi[<?= $row['id']; ?>]" required>

                <option value="">-- Pilih Kondisi --</option>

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

        </td>

    </tr>

    <?php endwhile; ?>

</table>

<br>

<button type="submit">
    Simpan Pengembalian
</button>

<a href="index.php">
    Batal
</a>

</form>

</body>
</html>