<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $stmt = $conn->prepare("SELECT id_user, username, password, role FROM users WHERE username = ? AND role = 'admin'");
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($admin && password_verify($password, $admin['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $admin['id_user'];
        $_SESSION['username'] = $admin['username'];
        $_SESSION['role'] = 'admin';
        header('Location: dashboard.php'); exit;
    }
    $error = 'Username atau password admin salah.';
}
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Login Admin - InventoryKu</title><link rel="stylesheet" href="../assets/css/style.css"></head><body class="auth-body"><main class="auth-card"><div class="brand-mark">IK</div><h1>Login Admin</h1><p class="muted">Panel administrator InventoryKu</p><?php if($error): ?><div class="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?><form method="post"><label>Username Admin</label><input name="username" required autocomplete="username"><label>Password</label><input type="password" name="password" required autocomplete="current-password"><button class="btn full" type="submit">Masuk Admin</button></form><p class="auth-foot"><a href="../auth/login.php">Login pengguna</a></p></main></body></html>
