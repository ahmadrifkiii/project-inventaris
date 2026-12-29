<?php
session_start();
require_once "../config/koneksi.php";
$error = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    $stmt = $conn->prepare("SELECT id_user, username, password, role FROM users WHERE username = ? AND role = 'user'");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    if ($user && password_verify($password, $user["password"])) {
        session_regenerate_id(true);
        $_SESSION["user_id"] = $user["id_user"];
        $_SESSION["username"] = $user["username"];
        $_SESSION["role"] = $user["role"];
        header("Location: ../pages/dashboard.php");
        exit;
    }
    $error = "Username atau password salah.";
}
?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Login - InventoryKu</title><link rel="stylesheet" href="../assets/css/style.css"></head>
<body class="auth-body"><main class="auth-card"><div class="brand-mark">IK</div><h1>InventoryKu</h1><p class="muted">Sistem Manajemen Inventaris Barang</p>
<?php if (isset($_GET["registered"])): ?><div class="success">Registrasi berhasil. Silakan login.</div><?php endif; ?>
<?php if ($error): ?><div class="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<form method="post"><label>Username</label><input name="username" required autocomplete="username"><label>Password</label><input type="password" name="password" required autocomplete="current-password"><button class="btn full" type="submit">Login</button></form>
<p class="auth-foot">Belum punya akun? <a href="register.php">Daftar sekarang</a></p><p class="auth-foot"><a href="../admin/login.php">Login khusus Admin</a></p></main></body></html>
