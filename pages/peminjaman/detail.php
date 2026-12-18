<?php
session_start();

require_once "../../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../../login.php");
    exit;
}

// Mengambil ID peminjaman
$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

if ($id <= 0) {
    header("Location: index.php");
    exit;
}

// Mengambil informasi peminjaman
$stmt = $conn->prepare("
    SELECT
        peminjaman.*,
        peminjam.nama AS nama_peminjam,
        peminjam.nis_nip,
        users.nama_lengkap AS nama_petugas
    FROM peminjaman
    INNER JOIN peminjam
        ON peminjaman.peminjam_id = peminjam.id
    INNER JOIN users
        ON peminjaman.user_id = users.id
    WHERE peminjaman.id = ?
");

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();
$peminjaman = $result->fetch_assoc();

if (!$peminjaman) {
    die("Data peminjaman tidak ditemukan.");
}

$error = "";

// Jika form tambah alat dikirim
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $alat_id = (int) $_POST["alat_id"];
    $jumlah = (int) $_POST["jumlah"];

    if ($alat_id <= 0 || $jumlah < 1) {

        $error = "Alat dan jumlah harus diisi dengan benar.";

    } else {

        $conn->begin_transaction();

        try {
            // Mengunci stok selama detail dan pengurangan stok diproses.
            $stmt = $conn->prepare("
                SELECT jumlah_stok
                FROM alat
                WHERE id = ?
                FOR UPDATE
            ");

            $stmt->bind_param("i", $alat_id);
            $stmt->execute();

            $stokData = $stmt->get_result()->fetch_assoc();

            if (!$stokData) {
                throw new Exception("Alat tidak ditemukan.");
            }

            if ($jumlah > $stokData["jumlah_stok"]) {
                throw new Exception("Jumlah yang dipinjam melebihi stok.");
            }

            // Mengecek apakah alat sudah ada dalam transaksi
            $stmt = $conn->prepare("
                SELECT id, jumlah
                FROM detail_peminjaman
                WHERE peminjaman_id = ?
                AND alat_id = ?
            ");

            $stmt->bind_param("ii", $id, $alat_id);
            $stmt->execute();

            $detailLama = $stmt->get_result()->fetch_assoc();

            if ($detailLama) {
                throw new Exception("Alat tersebut sudah ada dalam transaksi.");
            }

                // Menambahkan detail peminjaman
                $stmt = $conn->prepare("
                    INSERT INTO detail_peminjaman
                    (
                        peminjaman_id,
                        alat_id,
                        jumlah
                    )
                    VALUES (?, ?, ?)
                ");

                $stmt->bind_param(
                    "iii",
                    $id,
                    $alat_id,
                    $jumlah
                );

            if (!$stmt->execute()) {
                throw new Exception("Alat gagal ditambahkan.");
            }

            $stmt = $conn->prepare("
                UPDATE alat
                SET jumlah_stok = jumlah_stok - ?
                WHERE id = ? AND jumlah_stok >= ?
            ");
            $stmt->bind_param("iii", $jumlah, $alat_id, $jumlah);
            $stmt->execute();

            if ($stmt->affected_rows !== 1) {
                throw new Exception("Stok alat tidak mencukupi.");
            }

            $conn->commit();
            header("Location: ../pengembalian/proses.php?id=" . $id);
            exit;
        } catch (Exception $exception) {
            $conn->rollback();
            $error = $exception->getMessage();
        }
    }
}

// Mengambil alat yang masih tersedia
$alat = $conn->query("
    SELECT
        id,
        kode_alat,
        nama_alat,
        jumlah_stok
    FROM alat
    WHERE jumlah_stok > 0
    ORDER BY nama_alat ASC
");

// Mengambil detail alat dalam transaksi
$detail = $conn->prepare("
    SELECT
        detail_peminjaman.id,
        detail_peminjaman.jumlah,
        alat.kode_alat,
        alat.nama_alat,
        alat.gambar_alat
    FROM detail_peminjaman
    INNER JOIN alat
        ON detail_peminjaman.alat_id = alat.id
    WHERE detail_peminjaman.peminjaman_id = ?
    ORDER BY detail_peminjaman.id ASC
");

$detail->bind_param("i", $id);
$detail->execute();

$detailResult = $detail->get_result();
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Detail Peminjaman</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <script src="../../assets/js/script.js" defer></script>
</head>

<body data-role="<?= htmlspecialchars($_SESSION["role"] ?? "") ?>">

<h1>Detail Peminjaman #<?= $peminjaman["id"] ?></h1>

<a href="index.php">← Kembali</a>

<hr>

<h2>Informasi Peminjaman</h2>

<p>
    <b>Peminjam:</b>
    <?= htmlspecialchars($peminjaman["nama_peminjam"]) ?>
</p>

<p>
    <b>NIS/NIP:</b>
    <?= htmlspecialchars($peminjaman["nis_nip"]) ?>
</p>

<p>
    <b>Petugas:</b>
    <?= htmlspecialchars($peminjaman["nama_petugas"]) ?>
</p>

<p>
    <b>Tanggal Pinjam:</b>
    <?= $peminjaman["tanggal_pinjam"] ?>
</p>

<p>
    <b>Rencana Kembali:</b>
    <?= $peminjaman["tanggal_kembali_rencana"] ?>
</p>

<p>
    <b>Status:</b>
    <?= htmlspecialchars($peminjaman["status"]) ?>
</p>

<hr>

<h2>Tambah Alat</h2>

<?php if ($error): ?>

    <p><?= htmlspecialchars($error) ?></p>

<?php endif; ?>

<form method="POST">

    <label>Alat</label><br>

    <select name="alat_id" required>

        <option value="">
            -- Pilih Alat --
        </option>

        <?php while ($data = $alat->fetch_assoc()): ?>

            <option value="<?= $data["id"] ?>">

                <?= htmlspecialchars($data["kode_alat"]) ?>
                -
                <?= htmlspecialchars($data["nama_alat"]) ?>
                (Stok: <?= $data["jumlah_stok"] ?>)

            </option>

        <?php endwhile; ?>

    </select>

    <br><br>

    <label>Jumlah</label><br>

    <input
        type="number"
        name="jumlah"
        min="1"
        value="1"
        required
    >

    <br><br>

    <button type="submit">
        Tambahkan Alat
    </button>

</form>

<hr>

<h2>Daftar Alat yang Dipinjam</h2>

<table border="1" cellpadding="10" cellspacing="0">

    <tr>
        <th>No</th>
        <th>Kode Alat</th>
        <th>Nama Alat</th>
        <th>Jumlah</th>
    </tr>

    <?php
    $no = 1;
    while ($data = $detailResult->fetch_assoc()):
    ?>

    <tr>

        <td><?= $no++ ?></td>

        <td>
            <?= htmlspecialchars($data["kode_alat"]) ?>
        </td>

        <td>
            <?= htmlspecialchars($data["nama_alat"]) ?>
        </td>

        <td>
            <?= $data["jumlah"] ?>
        </td>

    </tr>

    <?php endwhile; ?>

</table>

<br>

<a href="../pengembalian/proses.php?id=<?= $id ?>">
    Selesai Menambahkan Alat
</a>

</body>
</html>