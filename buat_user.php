<?php
session_start();

require_once "config/database.php";

require_admin_access();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$error = "";
$success = "";

$defaultUsername = "petugas";
$defaultPassword = "petugas123";
$defaultName = "Petugas SIPALAB";

$seed = $conn->prepare("SELECT id FROM users WHERE username = ?");
$seed->bind_param("s", $defaultUsername);
$seed->execute();

if ($seed->get_result()->num_rows === 0) {
    $defaultHash = password_hash($defaultPassword, PASSWORD_DEFAULT);
    $defaultRole = "petugas";
    $seedInsert = $conn->prepare(
        "INSERT INTO users (username, password, nama_lengkap, role)
        VALUES (?, ?, ?, ?)"
    );
    $seedInsert->bind_param("ssss", $defaultUsername, $defaultHash, $defaultName, $defaultRole);
    $seedInsert->execute();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $nama = trim($_POST["nama_lengkap"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || $nama === "" || strlen($password) < 6) {
        $error = "Username, nama lengkap, dan password minimal 6 karakter wajib diisi.";
    } else {
        $check = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $check->bind_param("s", $username);
        $check->execute();

        if ($check->get_result()->num_rows > 0) {
            $error = "Username sudah digunakan.";
        } else {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $role = "petugas";
            $stmt = $conn->prepare(
                "INSERT INTO users (username, password, nama_lengkap, role)
                VALUES (?, ?, ?, ?)"
            );
            $stmt->bind_param("ssss", $username, $passwordHash, $nama, $role);

            if ($stmt->execute()) {
                $success = "Akun petugas berhasil ditambahkan.";
            } else {
                $error = "Akun petugas gagal ditambahkan.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Petugas - SIPALAB</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/script.js" defer></script>
</head>
<body>

<h1>Tambah Petugas</h1>
<a href="dashboard.php">← Kembali ke dashboard</a>

<?php if ($error): ?>
    <p><?= htmlspecialchars($error) ?></p>
<?php endif; ?>

<?php if ($success): ?>
    <p><?= htmlspecialchars($success) ?></p>
<?php endif; ?>

<form method="POST">
    <label for="nama_lengkap">Nama Lengkap</label><br>
    <input id="nama_lengkap" type="text" name="nama_lengkap" required>

    <br><br>

    <label for="username">Username</label><br>
    <input id="username" type="text" name="username" required>

    <br><br>

    <label for="password">Password</label><br>
    <input id="password" type="password" name="password" minlength="6" required>

    <br><br>

    <button type="submit">Simpan Petugas</button>
</form>

</body>
</html>