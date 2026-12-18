<?php
session_start();

require_once "../../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../../login.php");
    exit;
}

$search = trim($_GET["q"] ?? "");
$searchLike = "%{$search}%";
$query = "
    SELECT
        p.id,
        pm.nis_nip,
        pm.nama AS nama_peminjam,
        p.tanggal_pinjam,
        p.tanggal_kembali_rencana,
        CASE
            WHEN p.status = 'dipinjam' AND p.tanggal_kembali_rencana < CURDATE()
                THEN 'terlambat'
            ELSE p.status
        END AS status
    FROM peminjaman p
    INNER JOIN peminjam pm ON p.peminjam_id = pm.id
    WHERE p.status IN ('dipinjam', 'terlambat')
";

if ($search !== "") {
    $query .= " AND (pm.nama LIKE ? OR pm.nis_nip LIKE ? OR p.tanggal_pinjam LIKE ? OR p.tanggal_kembali_rencana LIKE ? OR p.status LIKE ?)";
}

$query .= " ORDER BY p.tanggal_kembali_rencana ASC, p.id ASC";

if ($search !== "") {
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sssss", $searchLike, $searchLike, $searchLike, $searchLike, $searchLike);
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
    <title>Pengembalian Alat - SIPALAB</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <script src="../../assets/js/script.js" defer></script>
</head>
<body data-role="<?= htmlspecialchars($_SESSION["role"] ?? "") ?>">

<h1>Pengembalian Alat</h1>


<section class="page-stats">
    <article><span>Menunggu kembali</span><strong><?= $result->num_rows ?></strong><small>Transaksi aktif</small></article>
    <article><span>Perlu perhatian</span><strong><?= $result->num_rows ?></strong><small>Periksa kondisi alat</small></article>
    <article><span>Proses hari ini</span><strong>0</strong><small>Belum diproses</small></article>
    <article><span>Status layanan</span><strong>Aktif</strong><small>Siap menerima alat</small></article>
</section>

<form class="page-toolbar" method="GET">
    <input class="toolbar-search" type="search" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Cari peminjam...">
    <button class="toolbar-filter" type="submit">Cari</button>
    <span class="toolbar-count"><?= $result->num_rows ?> Data</span>
</form>

<table border="1" cellpadding="10" cellspacing="0">
    <tr>
        <th>ID</th>
        <th>NIS/NIP</th>
        <th>Peminjam</th>
        <th>Tanggal Pinjam</th>
        <th>Rencana Kembali</th>
        <th>Status</th>
        <th>Aksi</th>
    </tr>

    <?php if ($result->num_rows === 0): ?>
        <tr class="table-empty-row"><td colspan="7">Data pengembalian tidak ditemukan.</td></tr>
    <?php endif; ?>

    <?php while ($data = $result->fetch_assoc()): ?>
        <tr>
            <td><?= (int) $data["id"] ?></td>
            <td><?= htmlspecialchars($data["nis_nip"]) ?></td>
            <td><?= htmlspecialchars($data["nama_peminjam"]) ?></td>
            <td><?= htmlspecialchars($data["tanggal_pinjam"]) ?></td>
            <td><?= htmlspecialchars($data["tanggal_kembali_rencana"]) ?></td>
            <td><?= htmlspecialchars($data["status"]) ?></td>
            <td>
                <a href="proses.php?id=<?= (int) $data["id"] ?>">Proses Pengembalian</a>
            </td>
        </tr>
    <?php endwhile; ?>
</table>

</body>
</html>