<?php
session_start();
require_once "config/database.php";

// Jika belum login, kembali ke halaman login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Mengambil jumlah data dari database
$jumlahAlat = $conn->query(
    "SELECT COUNT(*) AS total FROM alat"
)->fetch_assoc()["total"];

$jumlahPeminjam = $conn->query(
    "SELECT COUNT(*) AS total FROM peminjam"
)->fetch_assoc()["total"];

$jumlahPeminjaman = $conn->query(
    "SELECT COUNT(*) AS total FROM peminjaman"
)->fetch_assoc()["total"];

$sedangDipinjam = $conn->query(
    "SELECT COUNT(*) AS total
     FROM peminjaman
     WHERE status = 'dipinjam'"
)->fetch_assoc()["total"];

$statusGrafik = $conn->query(
    "SELECT status, COUNT(*) AS total
     FROM peminjaman
     GROUP BY status
     ORDER BY status"
);

$kategoriGrafik = $conn->query(
    "SELECT kategori_alat.nama_kategori, COALESCE(SUM(alat.jumlah_stok), 0) AS total
     FROM kategori_alat
     LEFT JOIN alat ON alat.kategori_id = kategori_alat.id
     GROUP BY kategori_alat.id, kategori_alat.nama_kategori
     ORDER BY kategori_alat.nama_kategori"
);

$statusLabels = [];
$statusValues = [];
while ($data = $statusGrafik->fetch_assoc()) {
    $statusLabels[] = $data["status"];
    $statusValues[] = (int) $data["total"];
}

$kategoriLabels = [];
$kategoriValues = [];
while ($data = $kategoriGrafik->fetch_assoc()) {
    $kategoriLabels[] = $data["nama_kategori"];
    $kategoriValues[] = (int) $data["total"];
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard SIPALAB</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body data-role="<?= htmlspecialchars($_SESSION["role"] ?? "") ?>">

    <div class="app-shell">
        <aside class="sidebar">
            <div class="brand-mark"><span class="brand-dot"></span>SIPALAB</div>
            <p class="sidebar-caption">LABORATORY OPERATIONS</p>

            <nav class="sidebar-nav" aria-label="Navigasi dashboard">
                <a class="nav-item active" href="dashboard.php"><span class="nav-icon">▦</span>Dashboard</a>

                <?php if (($_SESSION["role"] ?? "") !== "petugas"): ?>
                        <p class="nav-section">DATA UTAMA</p>
                        <a class="nav-item" href="pages/kategori/index.php"><span class="nav-icon">◈</span>Kategori alat</a>
                        <a class="nav-item" href="pages/alat/index.php"><span class="nav-icon">▣</span>Data alat</a>
                        <a class="nav-item" href="pages/peminjam/index.php"><span class="nav-icon">♙</span>Peminjam</a>
                    <?php endif; ?>

                <p class="nav-section">TRANSAKSI</p>
                <a class="nav-item" href="pages/peminjaman/index.php"><span class="nav-icon">↗</span>Peminjaman</a>
                <a class="nav-item" href="pages/pengembalian/index.php"><span class="nav-icon">↙</span>Pengembalian</a>
            </nav>

            <div class="sidebar-bottom">
                <div class="user-mini">
                    <span class="avatar"><?= strtoupper(substr($_SESSION["nama_lengkap"], 0, 1)) ?></span>
                    <span><strong><?= htmlspecialchars($_SESSION["nama_lengkap"]) ?></strong><small><?= htmlspecialchars($_SESSION["role"]) ?></small></span>
                </div>
                <a class="logout-link" href="logout.php">↪ Keluar</a>
            </div>
        </aside>

        <main class="dashboard-main">
            <header class="topbar">
                <div>
                    <p class="eyebrow">OVERVIEW / SIPALAB</p>
                    <h1>Dashboard</h1>
                </div>
                <div class="topbar-actions">
                    <span class="date-chip">◷ <?= date("d M Y") ?></span>
                    <?php if (($_SESSION["role"] ?? "") !== "petugas"): ?>
                        <a class="primary-button" href="pages/alat/tambah.php">+ Tambah alat</a>
                    <?php else: ?>
                        <a class="primary-button" href="pages/peminjaman/index.php">+ Tambah peminjaman</a>
                    <?php endif; ?>
                </div>
            </header>

            <section class="dashboard-hero">
                <div class="hero-copy">
                    <p class="eyebrow">SIPALAB / LABORATORY SPACE</p>
                    <h2>Organize your<br><strong>lab journey.</strong></h2>
                    <p>Kelola alat, peminjaman, dan pengembalian dalam satu ruang kerja yang lebih teratur.</p>
                    <a class="hero-link" href="pages/alat/index.php">Lihat inventaris <span>→</span></a>
                </div>
                <div class="hero-visual">
                    <span class="hero-orbit orbit-one"></span>
                    <span class="hero-orbit orbit-two"></span>
                    <img src="assets/images/logo.png" alt="Aset alat laboratorium">
                </div>
            </section>

            <section class="metric-grid" aria-label="Ringkasan data">
                <article class="metric-card">
                    <div class="metric-label"><span class="metric-icon green">▣</span>Total alat</div>
                    <strong><?= number_format((int) $jumlahAlat) ?></strong>
                    <span class="metric-note positive">● Inventaris terdaftar</span>
                </article>
                <article class="metric-card">
                    <div class="metric-label"><span class="metric-icon blue">♙</span>Total peminjam</div>
                    <strong><?= number_format((int) $jumlahPeminjam) ?></strong>
                    <span class="metric-note positive">● Data aktif</span>
                </article>
                <article class="metric-card">
                    <div class="metric-label"><span class="metric-icon amber">↗</span>Total transaksi</div>
                    <strong><?= number_format((int) $jumlahPeminjaman) ?></strong>
                    <span class="metric-note">● Seluruh riwayat</span>
                </article>
                <article class="metric-card">
                    <div class="metric-label"><span class="metric-icon coral">◌</span>Sedang dipinjam</div>
                    <strong><?= number_format((int) $sedangDipinjam) ?></strong>
                    <span class="metric-note warning">● Perlu dipantau</span>
                </article>
            </section>

            <section class="content-grid">
                <article class="panel chart-panel python-chart-panel">
                    <div class="panel-heading">
                        <div><p class="eyebrow"></p><h2>Aktivitas peminjaman</h2></div>
                        <span class="legend"><i class="legend-dot green-bg"></i> Grafik utama</span>
                    </div>
                    <img class="python-chart" src="assets/images/grafik/status_peminjaman.png" alt="Grafik status peminjaman dari Python">
                </article>

                <article class="panel python-chart-panel">
                    <div class="panel-heading"><div><p class="eyebrow"></p><h2>Alat per kategori</h2></div><span class="legend">Output Python</span></div>
                    <img class="python-chart" src="assets/images/grafik/alat_per_kategori.png" alt="Grafik alat berdasarkan kategori dari Python">
                </article>
            </section>

            <section class="panel js-analytics-panel">
                <div class="panel-heading">
                    <div><p class="eyebrow"></p><h2>Grafik jumlah alat</h2></div>
                    <span class="legend"><i class="legend-dot green-bg"></i> Data live</span>
                </div>
                <div class="js-chart-grid">
                        <div class="chart-wrap"><canvas id="quantityChart" aria-label="Diagram interaktif jumlah barang berdasarkan kategori"></canvas></div>
                    <div class="chart-wrap"><canvas id="statusChart" aria-label="Diagram interaktif status peminjaman"></canvas></div>
                </div>
            </section>

            <section class="bottom-grid">
                <article class="panel quick-panel">
                    <div class="panel-heading"><div><p class="eyebrow">AKSES CEPAT</p><h2>Kelola sistem</h2></div></div>
                    <div class="quick-links">
                        <a href="pages/alat/index.php"><span>▣</span><b>Inventaris alat</b><small>Lihat dan kelola stok</small></a>
                        <a href="pages/peminjaman/index.php"><span>↗</span><b>Transaksi baru</b><small>Catat peminjaman</small></a>
                        <a href="pages/pengembalian/index.php"><span>↙</span><b>Pengembalian</b><small>Periksa alat kembali</small></a>
                    </div>
                </article>
                <article class="panel status-panel">
                    <div class="panel-heading"><div><p class="eyebrow">KETERANGAN</p><h2>Status sistem</h2></div><span class="status-live">● Aktif</span></div>
                    <p class="status-copy">SIPALAB siap membantu pencatatan inventaris dan transaksi laboratorium.</p>
                    <div class="status-line"><span>Sinkronisasi data</span><strong>Normal</strong></div>
                    <div class="status-line"><span>Petugas aktif</span><strong><?= htmlspecialchars($_SESSION["nama_lengkap"]) ?></strong></div>
                </article>
            </section>
        </main>
    </div>

    <script>
        window.sipalabCharts = {
            status: {
                labels: <?= json_encode($statusLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
                values: <?= json_encode($statusValues) ?>
            },
            kategori: {
                labels: <?= json_encode($kategoriLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
                values: <?= json_encode($kategoriValues) ?>
            }
        };
    </script>
    <script src="assets/js/script.js"></script>

</body>

</html>