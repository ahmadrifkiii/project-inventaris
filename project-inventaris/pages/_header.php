<?php
require_once __DIR__ . '/../config/auth_check.php';
require_once __DIR__ . '/../config/koneksi.php';
$pageTitle = $pageTitle ?? 'Dashboard';
$isAdmin = (($_SESSION['role'] ?? '') === 'admin');
?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= htmlspecialchars($pageTitle) ?> - InventoryKu</title><link rel="stylesheet" href="../assets/css/style.css"></head>
<body><div class="app-shell">
<aside class="sidebar"><a class="brand" href="dashboard.php"><span class="brand-mark small">IK</span><span>InventoryKu</span></a>
<nav>
<a href="dashboard.php">▦ <span>Dashboard</span></a>
<a href="barang.php">□ <span>Data Barang</span></a>
<a href="kategori.php">▤ <span>Kategori</span></a>
<a href="transaksi.php">⇄ <span>Transaksi Stok</span></a>
<?php if ($isAdmin): ?><a href="../admin/dashboard.php">♛ <span>Panel Admin</span></a><?php endif; ?>
</nav>
<div class="side-bottom"><span class="muted">Login sebagai <?= $isAdmin ? 'Admin' : 'User' ?></span><strong><?= htmlspecialchars($_SESSION['username']) ?></strong><a class="logout-link" href="../auth/logout.php">↪ Keluar</a></div></aside>
<div class="main-area"><header class="topbar"><div><span class="eyebrow">SISTEM INFORMASI</span><h2><?= htmlspecialchars($pageTitle) ?></h2></div><div class="user-pill"><?= $isAdmin ? '👑 Admin' : '👤 User' ?> · <?= htmlspecialchars($_SESSION['username']) ?></div></header><main class="content">
