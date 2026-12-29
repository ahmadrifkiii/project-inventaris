<?php
$pageTitle="Transaksi Stok";
require "_header.php";
$msg="";
if($_SERVER["REQUEST_METHOD"]==="POST") {
    $id=(int)($_POST["id_barang"]??0); $jenis=$_POST["jenis_transaksi"]??""; $jumlah=(int)($_POST["jumlah"]??0);
    if($id>0 && $jumlah>0 && in_array($jenis,["Masuk","Keluar"],true)) {
        $conn->begin_transaction();
        try {
            $lock=$conn->prepare("SELECT stok FROM barang WHERE id_barang=? FOR UPDATE"); $lock->bind_param("i",$id); $lock->execute(); $data=$lock->get_result()->fetch_assoc(); $lock->close();
            if(!$data) throw new Exception("Barang tidak ditemukan.");
            if($jenis==="Keluar" && $data["stok"]<$jumlah) throw new Exception("Stok tidak mencukupi.");
            $newStock=$jenis==="Masuk"?(int)$data["stok"]+$jumlah:(int)$data["stok"]-$jumlah;
            $up=$conn->prepare("UPDATE barang SET stok=? WHERE id_barang=?"); $up->bind_param("ii",$newStock,$id); $up->execute(); $up->close();
            $ins=$conn->prepare("INSERT INTO transaksi(id_barang,jenis_transaksi,jumlah) VALUES(?,?,?)"); $ins->bind_param("isi",$id,$jenis,$jumlah); $ins->execute(); $ins->close();
            $conn->commit(); $msg="Transaksi berhasil disimpan dan stok diperbarui.";
        } catch(Exception $e) { $conn->rollback(); $msg=$e->getMessage(); }
    } else $msg="Pilih barang, jenis transaksi, dan jumlah yang valid.";
}
$items=$conn->query("SELECT id_barang,nama_barang,stok FROM barang ORDER BY nama_barang");
$history=$conn->query("SELECT t.*,b.nama_barang FROM transaksi t JOIN barang b ON t.id_barang=b.id_barang ORDER BY t.tanggal DESC,t.id_transaksi DESC");
?>
<?php if($msg): ?><div class="success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<section class="panel"><h3>Catat Transaksi</h3><?php if($items->num_rows===0): ?><p class="muted">Belum ada barang. Tambahkan barang terlebih dahulu.</p><?php else: ?><form method="post" class="form-grid">
<div><label>Barang</label><select name="id_barang" required><option value="">Pilih barang</option><?php while($it=$items->fetch_assoc()): ?><option value="<?= (int)$it["id_barang"] ?>"><?= htmlspecialchars($it["nama_barang"]) ?> (stok: <?= (int)$it["stok"] ?>)</option><?php endwhile; ?></select></div>
<div><label>Jenis transaksi</label><select name="jenis_transaksi" required><option value="Masuk">Barang Masuk</option><option value="Keluar">Barang Keluar</option></select></div>
<div><label>Jumlah</label><input type="number" name="jumlah" min="1" required></div><div class="align-end"><button class="btn" type="submit">Simpan Transaksi</button></div>
</form><?php endif; ?></section>
<section class="panel"><h3>Riwayat Transaksi</h3><div class="table-wrap"><table><thead><tr><th>Tanggal</th><th>Barang</th><th>Jenis</th><th>Jumlah</th></tr></thead><tbody><?php if($history->num_rows): while($r=$history->fetch_assoc()): ?><tr><td><?= htmlspecialchars($r["tanggal"]) ?></td><td><?= htmlspecialchars($r["nama_barang"]) ?></td><td><span class="tag <?= $r["jenis_transaksi"]==="Masuk"?"tag-green":"tag-orange" ?>"><?= htmlspecialchars($r["jenis_transaksi"]) ?></span></td><td><?= (int)$r["jumlah"] ?></td></tr><?php endwhile; else: ?><tr><td colspan="4" class="empty">Belum ada transaksi.</td></tr><?php endif; ?></tbody></table></div></section>
<?php require "_footer.php"; ?>
