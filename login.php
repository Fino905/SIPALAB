<?php
session_start();
require_once "config/database.php";

$error = "";

// Pastikan akun awal tersedia sebelum proses login dijalankan.
$defaultUsername = "petugas";
$defaultPassword = "petugas123";
$defaultName = "Petugas SIPALAB";
$defaultRole = "petugas";
$seed = $conn->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
$seed->bind_param("s", $defaultUsername);
$seed->execute();

if ($seed->get_result()->num_rows === 0) {
    $defaultHash = password_hash($defaultPassword, PASSWORD_DEFAULT);
    $seedInsert = $conn->prepare(
        "INSERT INTO users (username, password, nama_lengkap, role)
        VALUES (?, ?, ?, ?)"
    );
    $seedInsert->bind_param("ssss", $defaultUsername, $defaultHash, $defaultName, $defaultRole);
    $seedInsert->execute();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $username = trim($_POST["username"]);
    $password = $_POST["password"];

    // Mencari username di database
    $stmt = $conn->prepare(
        "SELECT id, username, password, nama_lengkap, role
        FROM users
        WHERE username = ?"
    );

    $stmt->bind_param("s", $username);
    $stmt->execute();

    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    // Memeriksa password
    if ($user && password_verify($password, $user["password"])) {

        // Menyimpan data user ke session
        $_SESSION["user_id"] = $user["id"];
        $_SESSION["username"] = $user["username"];
        $_SESSION["nama_lengkap"] = $user["nama_lengkap"];
        $_SESSION["role"] = $user["role"];

        // Masuk ke dashboard
        header("Location: dashboard.php");
        exit;

    } else {
        $error = "Username atau password salah!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login SIPALAB</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/script.js" defer></script>
</head>
<body class="login-page">

    <main class="login-shell">
        <section class="login-intro">
            <div class="brand-mark"><span class="brand-dot"></span>SIPALAB</div>
            <p class="login-kicker">LABORATORY OPERATIONS</p>
            <h1>Kelola laboratorium dengan lebih terarah.</h1>
            <p class="login-description">Satu ruang kerja untuk inventaris alat, peminjaman, dan pengembalian.</p>
            <div class="login-rule"><span></span><span></span><span></span></div>
        </section>

        <section class="login-card">
            <p class="eyebrow">SELAMAT DATANG KEMBALI</p>
            <h2>Masuk ke SIPALAB</h2>
            <p class="login-card-copy">Gunakan akun petugas untuk melanjutkan.</p>

            <?php if ($error): ?>
                <p class="login-error"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>

            <form method="POST" class="login-form">
                <label for="username">Username</label>
                <input id="username" type="text" name="username" autocomplete="username" required>

                <label for="password">Password</label>
                <input id="password" type="password" name="password" autocomplete="current-password" required>

                <button type="submit">Masuk ke dashboard <span>→</span></button>
            </form>
        </section>
    </main>

</body>
</html>