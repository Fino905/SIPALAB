<?php
session_start();

require_once "../../config/database.php";

// Mengecek apakah sudah login
if (!isset($_SESSION["user_id"])) {
    header("Location: ../../login.php");
    exit;
}

// Mengambil seluruh data peminjam
$search = trim($_GET["q"] ?? "");
$searchLike = "%{$search}%";
$query = "
    SELECT *
    FROM peminjam
";

if ($search !== "") {
    $query .= " WHERE nis_nip LIKE ? OR nama LIKE ? OR kelas_jabatan LIKE ? OR no_hp LIKE ?";
}

$query .= " ORDER BY id DESC";

if ($search !== "") {
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ssss", $searchLike, $searchLike, $searchLike, $searchLike);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($query);
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Data Peminjam - SIPALAB</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <script src="../../assets/js/script.js" defer></script>
</head>

<body>

<h1>Data Peminjam</h1>

<?php if (!empty($_GET["message"])): ?>
    <p class="action-message action-message-error"><?= htmlspecialchars($_GET["message"]) ?></p>
<?php endif; ?>

<section class="page-stats">
    <article><span>Total peminjam</span><strong><?= $result->num_rows ?></strong><small>Data terdaftar</small></article>
    <article><span>Data aktif</span><strong><?= $result->num_rows ?></strong><small>Siap meminjam</small></article>
    <article><span>Identitas lengkap</span><strong>100%</strong><small>Data tervalidasi</small></article>
    <article><span>Status</span><strong>Aktif</strong><small>Sistem berjalan normal</small></article>
</section>

<form class="page-toolbar" method="GET">
    <input class="toolbar-search" type="search" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Cari nama atau NIS/NIP...">
    <button class="toolbar-filter" type="submit">Cari</button>
    <span class="toolbar-count"><?= $result->num_rows ?> Data</span>
    <a class="toolbar-add" href="tambah.php">+ Tambah peminjam</a>
</form>

<table border="1" cellpadding="10" cellspacing="0">

    <tr>
        <th>ID</th>
        <th>NIS/NIP</th>
        <th>Nama</th>
        <th>Kelas/Jabatan</th>
        <th>No. HP</th>
        <th>Aksi</th>
    </tr>

    <?php if ($result->num_rows === 0): ?>
        <tr class="table-empty-row"><td colspan="6">Peminjam tidak ditemukan.</td></tr>
    <?php endif; ?>

    <?php while ($data = $result->fetch_assoc()): ?>

    <tr>

        <td><?= $data["id"] ?></td>

        <td>
            <?= htmlspecialchars($data["nis_nip"]) ?>
        </td>

        <td>
            <?= htmlspecialchars($data["nama"]) ?>
        </td>

        <td>
            <?= htmlspecialchars($data["kelas_jabatan"]) ?>
        </td>

        <td>
            <?= htmlspecialchars($data["no_hp"] ?? "-") ?>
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