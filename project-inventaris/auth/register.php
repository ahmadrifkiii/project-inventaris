<?php
session_start();
require_once "../config/koneksi.php";
$error = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    if ($username === "" || strlen($password) < 6) {
        $error = "Username wajib diisi dan password minimal 6 karakter.";
    } else {
        $check = $conn->prepare("SELECT id_user FROM users WHERE username = ?");
        $check->bind_param("s", $username);
        $check->execute();
        $exists = $check->get_result()->num_rows > 0;
        $check->close();
        if ($exists) {
            $error = "Username sudah digunakan.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'user')");
            $stmt->bind_param("ss", $username, $hash);
            if ($stmt->execute()) {
                header("Location: login.php?registered=1");
                exit;
            }
            $error = "Pendaftaran gagal. Silakan coba lagi.";
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Daftar - InventoryKu</title><link rel="stylesheet" href="../assets/css/style.css"></head>
<body class="auth-body"><main class="auth-card"><div class="brand-mark">IK</div><h1>Buat Akun</h1><p class="muted">Daftar untuk menggunakan InventoryKu.</p>
<?php if ($error): ?><div class="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<form method="post"><label>Username</label><input name="username" required maxlength="50" autocomplete="username"><label>Password</label><input type="password" name="password" required minlength="6" autocomplete="new-password"><button class="btn full" type="submit">Daftar</button></form>
<p class="auth-foot">Sudah punya akun? <a href="login.php">Login</a></p></main></body></html>
