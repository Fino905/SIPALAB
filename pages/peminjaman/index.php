<?php
session_start();

require_once "../../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../../login.php");
    exit;
}

$error = "";
$search = trim($_GET["q"] ?? "");
$searchLike = "%{$search}%";

// Mengambil data peminjam
$peminjam = $conn->query("
    SELECT id, nis_nip, nama
    FROM peminjam
    ORDER BY nama ASC
");

// Mengambil alat yang masih memiliki stok
$alat = $conn->query("
    SELECT id, kode_alat, nama_alat, jumlah_stok
    FROM alat
    WHERE jumlah_stok > 0
    ORDER BY nama_alat ASC
");

$riwayatQuery = "
    SELECT
        p.id,
        pm.nama AS nama_peminjam,
        p.tanggal_pinjam,
        p.tanggal_kembali_rencana,
        p.tanggal_kembali_aktual,
        p.status
    FROM peminjaman p
    INNER JOIN peminjam pm ON p.peminjam_id = pm.id
";

if ($search !== "") {
    $riwayatQuery .= " WHERE pm.nama LIKE ? OR pm.nis_nip LIKE ? OR p.tanggal_pinjam LIKE ? OR p.tanggal_kembali_rencana LIKE ? OR p.status LIKE ?";
}

$riwayatQuery .= " ORDER BY p.id DESC";

if ($search !== "") {
    $stmt = $conn->prepare($riwayatQuery);
    $stmt->bind_param("sssss", $searchLike, $searchLike, $searchLike, $searchLike, $searchLike);
    $stmt->execute();
    $riwayat = $stmt->get_result();
} else {
    $riwayat = $conn->query($riwayatQuery);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $peminjam_id = (int) $_POST["peminjam_id"];
    $tanggal_pinjam = $_POST["tanggal_pinjam"];
    $tanggal_kembali_rencana = $_POST["tanggal_kembali_rencana"];

    // Memeriksa data wajib
    if (
        $peminjam_id <= 0 ||
        $tanggal_pinjam == "" ||
        $tanggal_kembali_rencana == ""
    ) {

        $error = "Semua data wajib diisi.";

    } elseif ($tanggal_kembali_rencana < $tanggal_pinjam) {

        $error = "Tanggal kembali tidak boleh sebelum tanggal pinjam.";

    } else {

        // Menyimpan transaksi peminjaman
        $stmt = $conn->prepare("
            INSERT INTO peminjaman
            (
                peminjam_id,
                user_id,
                tanggal_pinjam,
                tanggal_kembali_rencana,
                status
            )
            VALUES (?, ?, ?, ?, 'dipinjam')
        ");

        $stmt->bind_param(
            "iiss",
            $peminjam_id,
            $_SESSION["user_id"],
            $tanggal_pinjam,
            $tanggal_kembali_rencana
        );

        if ($stmt->execute()) {

            $peminjaman_id = $conn->insert_id;

            // Untuk sementara masuk ke halaman detail
            header(
                "Location: detail.php?id=" . $peminjaman_id
            );

            exit;

        } else {

            $error = "Transaksi peminjaman gagal disimpan.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Data Peminjaman - SIPALAB</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <script src="../../assets/js/script.js" defer></script>
</head>

<body data-role="<?= htmlspecialchars($_SESSION["role"] ?? "") ?>">

<h1>Data Peminjaman</h1>

<?php if (!empty($_GET["message"])): ?>
    <p class="action-message action-message-error"><?= htmlspecialchars($_GET["message"]) ?></p>
<?php endif; ?>

<h2>Riwayat Peminjaman</h2>

<section class="page-stats">
    <article><span>Total transaksi</span><strong><?= $riwayat->num_rows ?></strong><small>Seluruh riwayat</small></article>
    <article><span>Menunggu kembali</span><strong><?= $riwayat->num_rows ?></strong><small>Perlu dipantau</small></article>
    <article><span>Status layanan</span><strong>Aktif</strong><small>Transaksi tersedia</small></article>
    <article><span>Data terbaru</span><strong>Live</strong><small>Terhubung database</small></article>
</section>

<form class="page-toolbar" method="GET">
    <input class="toolbar-search" type="search" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Cari transaksi...">
    <button class="toolbar-filter" type="submit">Cari</button>
    <span class="toolbar-count"><?= $riwayat->num_rows ?> Data</span>
    <a class="toolbar-add" href="tambah.php">+ Tambah peminjaman</a>
</form>

<table border="1" cellpadding="10" cellspacing="0">
    <tr>
        <th>ID</th>
        <th>Nama Peminjam</th>
        <th>Tanggal Pinjam</th>
        <th>Rencana Kembali</th>
        <th>Status</th>
        <th>Aksi</th>
    </tr>

    <?php if ($riwayat->num_rows === 0): ?>
        <tr class="table-empty-row"><td colspan="6">Transaksi tidak ditemukan.</td></tr>
    <?php endif; ?>

    <?php while ($data = $riwayat->fetch_assoc()): ?>
        <tr>
            <td><?= (int) $data["id"] ?></td>
            <td><?= htmlspecialchars($data["nama_peminjam"]) ?></td>
            <td><?= htmlspecialchars($data["tanggal_pinjam"]) ?></td>
            <td><?= htmlspecialchars($data["tanggal_kembali_rencana"]) ?></td>
            <td><?= htmlspecialchars($data["status"]) ?></td>
            <td>
                <a href="detail.php?id=<?= (int) $data["id"] ?>">Detail</a>
                <?php if ($data["status"] !== "dikembalikan"): ?>
                    | <a href="../pengembalian/proses.php?id=<?= (int) $data["id"] ?>">Kembalikan</a>
                <?php endif; ?>
                | <a href="hapus.php?id=<?= (int) $data["id"] ?>">Hapus</a>
            </td>
        </tr>
    <?php endwhile; ?>
</table>

<br>

<?php if ($error): ?>

    <p><?= htmlspecialchars($error) ?></p>

<?php endif; ?>

<form method="POST">

    <label>Peminjam</label><br>

    <select name="peminjam_id" required>

        <option value="">
            -- Pilih Peminjam --
        </option>

        <?php while ($data = $peminjam->fetch_assoc()): ?>

            <option value="<?= $data["id"] ?>">

                <?= htmlspecialchars($data["nis_nip"]) ?>
                -
                <?= htmlspecialchars($data["nama"]) ?>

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
        Simpan Peminjaman
    </button>

</form>

</body>
</html>