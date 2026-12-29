<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../config/koneksi.php';

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$csrf = $_SESSION['csrf_token'];
$pesan = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, $_POST['csrf_token'] ?? '')) {
        $error = 'Permintaan tidak valid. Muat ulang halaman dan coba lagi.';
    } else {
        $aksi = $_POST['aksi'] ?? '';
        if ($aksi === 'tambah') {
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';
            $role = $_POST['role'] ?? 'user';
            if (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username)) $error = 'Username harus 3–50 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.';
            elseif (strlen($password) < 8) $error = 'Password minimal 8 karakter.';
            elseif (!in_array($role, ['admin','user'], true)) $error = 'Role tidak valid.';
            else {
                $stmt = $conn->prepare('INSERT INTO users (username, password, role) VALUES (?, ?, ?)');
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt->bind_param('sss', $username, $hash, $role);
                if ($stmt->execute()) $pesan = 'Akun berhasil ditambahkan.';
                else $error = $stmt->errno === 1062 ? 'Username sudah digunakan.' : 'Akun gagal ditambahkan.';
                $stmt->close();
            }
        } elseif ($aksi === 'edit') {
            $id = (int)($_POST['id_user'] ?? 0);
            $username = trim($_POST['username'] ?? '');
            $role = $_POST['role'] ?? 'user';
            $password = $_POST['password'] ?? '';
            if ($id < 1 || !preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username) || !in_array($role, ['admin','user'], true)) $error = 'Data akun tidak valid.';
            elseif ($id === (int)$_SESSION['user_id'] && $role !== 'admin') $error = 'Role akun admin yang sedang digunakan tidak dapat diturunkan.';
            elseif ($password !== '' && strlen($password) < 8) $error = 'Password baru minimal 8 karakter.';
            else {
                $check = $conn->prepare('SELECT role FROM users WHERE id_user = ?');
                $check->bind_param('i', $id); $check->execute(); $old = $check->get_result()->fetch_assoc(); $check->close();
                if (!$old) $error = 'Akun tidak ditemukan.';
                elseif ($old['role'] === 'admin' && $role === 'user') {
                    $count = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role='admin'")->fetch_assoc()['total'];
                    if ((int)$count <= 1) $error = 'Admin terakhir tidak dapat diubah menjadi User.';
                }
                if ($error === '') {
                    if ($password !== '') {
                        $hash = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $conn->prepare('UPDATE users SET username=?, password=?, role=? WHERE id_user=?');
                        $stmt->bind_param('sssi', $username, $hash, $role, $id);
                    } else {
                        $stmt = $conn->prepare('UPDATE users SET username=?, role=? WHERE id_user=?');
                        $stmt->bind_param('ssi', $username, $role, $id);
                    }
                    if ($stmt->execute()) $pesan = 'Akun berhasil diperbarui.';
                    else $error = $stmt->errno === 1062 ? 'Username sudah digunakan.' : 'Akun gagal diperbarui.';
                    $stmt->close();
                }
            }
        } elseif ($aksi === 'hapus') {
            $id = (int)($_POST['id_user'] ?? 0);
            if ($id < 1) $error = 'Akun tidak valid.';
            elseif ($id === (int)$_SESSION['user_id']) $error = 'Akun yang sedang digunakan tidak dapat dihapus.';
            else {
                $check = $conn->prepare('SELECT role FROM users WHERE id_user=?');
                $check->bind_param('i', $id); $check->execute(); $target = $check->get_result()->fetch_assoc(); $check->close();
                if (!$target) $error = 'Akun tidak ditemukan.';
                elseif ($target['role'] === 'admin' && (int)$conn->query("SELECT COUNT(*) total FROM users WHERE role='admin'")->fetch_assoc()['total'] <= 1) $error = 'Admin terakhir tidak dapat dihapus.';
                else {
                    $stmt = $conn->prepare('DELETE FROM users WHERE id_user=?');
                    $stmt->bind_param('i', $id);
                    if ($stmt->execute()) $pesan = 'Akun berhasil dihapus.'; else $error = 'Akun gagal dihapus.';
                    $stmt->close();
                }
            }
        }
    }
}

$editId = (int)($_GET['edit'] ?? 0);
$editUser = null;
if ($editId > 0) {
    $stmt = $conn->prepare('SELECT id_user, username, role FROM users WHERE id_user=?');
    $stmt->bind_param('i', $editId); $stmt->execute(); $editUser = $stmt->get_result()->fetch_assoc(); $stmt->close();
}
$daftar = $conn->query('SELECT id_user, username, role, dibuat_pada FROM users ORDER BY dibuat_pada DESC');
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Manajemen Pengguna - InventoryKu</title><link rel="stylesheet" href="../assets/css/style.css"><style>.user-form{max-width:620px}.inline-form{display:inline}.actions{display:flex;gap:8px;align-items:center}.btn-danger{background:#dc4444}.btn-danger:hover{background:#b92f2f}.form-actions{display:flex;gap:9px;margin-top:18px}.form-actions .btn{border:0}.role-admin{background:#eeeaff;color:#6846c5}.role-user{background:#e9f8ef;color:#24834a}</style></head><body><div class="app-shell"><aside class="sidebar"><a class="brand" href="dashboard.php"><span class="brand-mark small">IK</span><span>InventoryKu Admin</span></a><nav><a href="dashboard.php">▦ <span>Dashboard Admin</span></a><a href="pengguna.php">♙ <span>Manajemen Pengguna</span></a><a href="../pages/dashboard.php">□ <span>Kelola Inventaris</span></a><a href="../pages/barang.php">□ <span>Data Barang</span></a><a href="../pages/kategori.php">▤ <span>Kategori</span></a><a href="../pages/transaksi.php">⇄ <span>Transaksi Stok</span></a></nav><div class="side-bottom"><span class="muted">Administrator</span><strong><?= htmlspecialchars($_SESSION['username']) ?></strong><a class="logout-link" href="logout.php">↪ Keluar</a></div></aside><div class="main-area"><header class="topbar"><div><span class="eyebrow">PANEL PENGELOLAAN</span><h2>Manajemen Pengguna</h2></div><div class="user-pill">👑 Admin</div></header><main class="content">
<?php if ($pesan): ?><div class="success"><?= htmlspecialchars($pesan) ?></div><?php endif; ?><?php if ($error): ?><div class="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<section class="panel user-form"><div class="panel-heading"><div><h3><?= $editUser ? 'Edit Akun Pengguna' : 'Tambah Akun Pengguna' ?></h3><p class="muted">Admin dapat membuat akun kantor tanpa registrasi mandiri.</p></div></div>
<form method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>"><input type="hidden" name="aksi" value="<?= $editUser ? 'edit' : 'tambah' ?>"><?php if ($editUser): ?><input type="hidden" name="id_user" value="<?= (int)$editUser['id_user'] ?>"><?php endif; ?>
<label>Username</label><input name="username" required minlength="3" maxlength="50" pattern="[A-Za-z0-9_.-]+" value="<?= htmlspecialchars($editUser['username'] ?? '') ?>" placeholder="Contoh: budi01">
<label>Password <?= $editUser ? '(kosongkan jika tidak ingin mengubah)' : '' ?></label><input type="password" name="password" <?= $editUser ? '' : 'required' ?> minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter">
<label>Hak akses (Role)</label><select name="role"><option value="user" <?= ($editUser['role'] ?? 'user') === 'user' ? 'selected' : '' ?>>User</option><option value="admin" <?= ($editUser['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option></select>
<div class="form-actions"><button class="btn" type="submit"><?= $editUser ? 'Simpan Perubahan' : 'Buat Akun' ?></button><?php if ($editUser): ?><a class="btn btn-light" href="pengguna.php">Batal</a><?php endif; ?></div></form></section>
<section class="panel"><div class="panel-heading"><div><h3>Daftar Akun</h3><p class="muted">Kelola akun yang terdaftar pada sistem InventoryKu.</p></div></div><div class="table-wrap"><table><thead><tr><th>Username</th><th>Role</th><th>Tanggal Dibuat</th><th>Aksi</th></tr></thead><tbody><?php if ($daftar->num_rows === 0): ?><tr><td colspan="4" class="empty">Belum ada akun.</td></tr><?php else: while ($u = $daftar->fetch_assoc()): ?><tr><td><strong><?= htmlspecialchars($u['username']) ?></strong><?= (int)$u['id_user'] === (int)$_SESSION['user_id'] ? ' <small>(Akun Anda)</small>' : '' ?></td><td><span class="tag <?= $u['role'] === 'admin' ? 'role-admin' : 'role-user' ?>"><?= ucfirst($u['role']) ?></span></td><td><?= htmlspecialchars($u['dibuat_pada']) ?></td><td><div class="actions"><a class="btn btn-light" href="pengguna.php?edit=<?= (int)$u['id_user'] ?>">Edit</a><?php if ((int)$u['id_user'] !== (int)$_SESSION['user_id']): ?><form class="inline-form" method="post" onsubmit="return confirm('Yakin ingin menghapus akun ini?')"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>"><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id_user" value="<?= (int)$u['id_user'] ?>"><button class="btn btn-danger" type="submit">Hapus</button></form><?php endif; ?></div></td></tr><?php endwhile; endif; ?></tbody></table></div></section>
</main></div></div></body></html>
