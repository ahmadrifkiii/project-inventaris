<?php
$pageTitle = "Dashboard";
require "_header.php";
$barang = $conn->query("SELECT COUNT(*) AS total FROM barang")->fetch_assoc()["total"];
$kategori = $conn->query("SELECT COUNT(*) AS total FROM kategori")->fetch_assoc()["total"];
$stok = $conn->query("SELECT COALESCE(SUM(stok),0) AS total FROM barang")->fetch_assoc()["total"];
$transaksi = $conn->query("SELECT COUNT(*) AS total FROM transaksi")->fetch_assoc()["total"];
$recent = $conn->query("SELECT t.*, b.nama_barang FROM transaksi t JOIN barang b ON t.id_barang=b.id_barang ORDER BY t.tanggal DESC, t.id_transaksi DESC LIMIT 5");
?>
<section class="welcome"><div><span class="eyebrow light">RINGKASAN INVENTARIS</span><h1>Selamat datang, <?= htmlspecialchars($_SESSION["username"]) ?>!</h1><p>Kelola data dan pantau persediaan barang dengan lebih mudah.</p></div><div class="welcome-icon">▦</div></section>
<div class="stats-grid">
<div class="stat-card"><span>Total Jenis Barang</span><strong><?= $barang ?></strong><small>Data barang terdaftar</small></div>
<div class="stat-card"><span>Total Kategori</span><strong><?= $kategori ?></strong><small>Kategori barang</small></div>
<div class="stat-card"><span>Total Stok</span><strong><?= $stok ?></strong><small>Unit barang tersedia</small></div>
<div class="stat-card"><span>Total Transaksi</span><strong><?= $transaksi ?></strong><small>Catatan stok masuk/keluar</small></div>
</div>
<section class="panel"><div class="panel-heading"><div><h3>Transaksi Terbaru</h3><p class="muted">Lima catatan transaksi terakhir</p></div><a class="btn btn-light" href="transaksi.php">Lihat semua</a></div>
<div class="table-wrap"><table><thead><tr><th>Tanggal</th><th>Nama Barang</th><th>Jenis</th><th>Jumlah</th></tr></thead><tbody>
<?php if ($recent->num_rows): while($r=$recent->fetch_assoc()): ?><tr><td><?= htmlspecialchars($r["tanggal"]) ?></td><td><?= htmlspecialchars($r["nama_barang"]) ?></td><td><span class="tag <?= $r["jenis_transaksi"]==="Masuk"?"tag-green":"tag-orange" ?>"><?= htmlspecialchars($r["jenis_transaksi"]) ?></span></td><td><?= (int)$r["jumlah"] ?></td></tr><?php endwhile; else: ?><tr><td colspan="4" class="empty">Belum ada transaksi.</td></tr><?php endif; ?>
</tbody></table></div></section>
<?php require "_footer.php"; ?>
