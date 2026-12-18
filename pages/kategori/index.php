<?php
session_start();

require_once "../../config/database.php";

// Jika belum login, kembali ke halaman login
if (!isset($_SESSION["user_id"])) {
    header("Location: ../../login.php");
    exit;
}

$search = trim($_GET["q"] ?? "");
$searchLike = "%{$search}%";

// Mengambil semua data kategori
$query = "SELECT * FROM kategori_alat";
if ($search !== "") {
    $query .= " WHERE nama_kategori LIKE ? OR deskripsi LIKE ?";
}
$query .= " ORDER BY id DESC";

if ($search !== "") {
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ss", $searchLike, $searchLike);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($query);
}
$message = $_GET["message"] ?? ($_GET["error"] ?? "");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kategori Alat - SIPALAB</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <script src="../../assets/js/script.js" defer></script>
</head>

<body>

<h1>Kategori Alat</h1>

<?php if ($message): ?>
    <p class="action-message action-message-error"><?= htmlspecialchars($message) ?></p>
<?php endif; ?>

<section class="page-stats">
    <article><span>Total kategori</span><strong><?= $result->num_rows ?></strong><small>Kategori terdaftar</small></article>
    <article><span>Data aktif</span><strong><?= $result->num_rows ?></strong><small>Siap digunakan</small></article>
    <article><span>Relasi alat</span><strong>Aktif</strong><small>Terhubung ke inventaris</small></article>
    <article><span>Status</span><strong>Normal</strong><small>Data tersinkronisasi</small></article>
</section>

<form class="page-toolbar" method="GET">
    <input class="toolbar-search" type="search" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Cari kategori...">
    <button class="toolbar-filter" type="submit">Cari</button>
    <span class="toolbar-count"><?= $result->num_rows ?> Data</span>
    <a class="toolbar-add" href="tambah.php">+ Tambah kategori</a>
</form>

<table border="1" cellpadding="10" cellspacing="0">

    <tr>
        <th>ID</th>
        <th>Nama Kategori</th>
        <th>Deskripsi</th>
        <th>Aksi</th>
    </tr>

    <?php if ($result->num_rows === 0): ?>
        <tr class="table-empty-row"><td colspan="4">Kategori tidak ditemukan.</td></tr>
    <?php endif; ?>

    <?php while ($data = $result->fetch_assoc()): ?>

    <tr>

        <td>
            <?= $data["id"] ?>
        </td>

        <td>
            <?= htmlspecialchars($data["nama_kategori"]) ?>
        </td>

        <td>
            <?= htmlspecialchars($data["deskripsi"] ?? "-") ?>
        </td>

        <td>
            <a href="edit.php?id=<?= $data["id"] ?>">
                Edit
            </a>

            |

            <a
                href="hapus.php?id=<?= $data["id"] ?>"
                onclick="return confirm('Yakin ingin menghapus kategori ini?')"
            >
                Hapus
            </a>
        </td>

    </tr>

    <?php endwhile; ?>

</table>

</body>
</html>