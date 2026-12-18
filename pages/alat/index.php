<?php
session_start();

require_once "../../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../../login.php");
    exit;
}

$search = trim($_GET["q"] ?? "");
$searchLike = "%{$search}%";

// Mengambil data alat sekaligus nama kategorinya
$query = "
    SELECT
        alat.*,
        kategori_alat.nama_kategori
    FROM alat
    INNER JOIN kategori_alat
        ON alat.kategori_id = kategori_alat.id
";

if ($search !== "") {
    $query .= " WHERE alat.kode_alat LIKE ? OR alat.nama_alat LIKE ? OR kategori_alat.nama_kategori LIKE ?";
}

$query .= " ORDER BY alat.id DESC";

if ($search !== "") {
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sss", $searchLike, $searchLike, $searchLike);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($query);
}
$ringkasan = $conn->query(
    "SELECT
        COUNT(*) AS total,
        COALESCE(SUM(jumlah_stok), 0) AS stok,
        SUM(kondisi = 'baik') AS baik,
        SUM(kondisi <> 'baik') AS perhatian
     FROM alat"
)->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Data Alat - SIPALAB</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <script src="../../assets/js/script.js" defer></script>
</head>

<body>

<h1>Data Alat Laboratorium</h1>

<?php if (!empty($_GET["message"])): ?>
    <p class="action-message action-message-error"><?= htmlspecialchars($_GET["message"]) ?></p>
<?php endif; ?>

<section class="page-stats">
    <article><span>Total alat</span><strong><?= (int) $ringkasan["total"] ?></strong><small>Inventaris terdaftar</small></article>
    <article><span>Total stok</span><strong><?= (int) $ringkasan["stok"] ?></strong><small>Unit tersedia</small></article>
    <article><span>Kondisi baik</span><strong><?= (int) $ringkasan["baik"] ?></strong><small>Siap digunakan</small></article>
    <article><span>Perlu perhatian</span><strong><?= (int) $ringkasan["perhatian"] ?></strong><small>Perlu pemeriksaan</small></article>
</section>

<form class="page-toolbar" method="GET">
    <input class="toolbar-search" type="search" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Cari alat atau kode...">
    <button class="toolbar-filter" type="submit">Cari</button>
    <span class="toolbar-count"><?= $result->num_rows ?> Data</span>
    <a class="toolbar-add" href="tambah.php">+ Tambah alat</a>
</form>

<table border="1" cellpadding="10" cellspacing="0">

    <tr>
        <th>ID</th>
        <th>Kode Alat</th>
        <th>Nama Alat</th>
        <th>Kategori</th>
        <th>Kondisi</th>
        <th>Stok</th>
        <th>Gambar</th>
        <th>Aksi</th>
    </tr>

    <?php if ($result->num_rows === 0): ?>
        <tr class="table-empty-row"><td colspan="8">Data alat tidak ditemukan.</td></tr>
    <?php endif; ?>

    <?php while ($data = $result->fetch_assoc()): ?>

    <tr>

        <td>
            <?= $data["id"] ?>
        </td>

        <td>
            <?= htmlspecialchars($data["kode_alat"]) ?>
        </td>

        <td>
            <?= htmlspecialchars($data["nama_alat"]) ?>
        </td>

        <td>
            <?= htmlspecialchars($data["nama_kategori"]) ?>
        </td>

        <td>
            <?= htmlspecialchars($data["kondisi"]) ?>
        </td>

        <td>
            <?= $data["jumlah_stok"] ?>
        </td>

        <td>

            <?php
            $nama_gambar = basename(trim((string) ($data["gambar_alat"] ?? "")));
            $path_gambar = __DIR__ . "/../../assets/images/alat/" . $nama_gambar;
            ?>

            <?php if ($nama_gambar !== "" && is_file($path_gambar)): ?>

                <img
                    src="../../assets/images/alat/<?= rawurlencode($nama_gambar) ?>"
                    width="100"
                    height="100"
                    style="object-fit: contain;"
                    alt="<?= htmlspecialchars($data["nama_alat"]) ?>"
                >

            <?php else: ?>

                Gambar tidak ditemukan

            <?php endif; ?>

        </td>

        <td>

            <a href="edit.php?id=<?= $data["id"] ?>">
                Edit
            </a>

            |

            <a
                href="hapus.php?id=<?= $data["id"] ?>"
            >
                Hapus
            </a>

        </td>

    </tr>

    <?php endwhile; ?>

</table>

</body>
</html>