<?php
$pageTitle = 'Kategori Barang';
require __DIR__ . '/_header.php';
$msg = '';
$msgType = 'success';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Semua perubahan kategori hanya boleh dilakukan oleh Admin.
    if (!$isAdmin) {
        http_response_code(403);
        exit('Akses ditolak. Hanya Admin yang boleh mengelola kategori.');
    }
    $aksi = $_POST['aksi'] ?? 'simpan';
    if ($aksi === 'simpan') {
        $nama = trim($_POST['nama_kategori'] ?? '');
        if ($nama !== '') {
            $stmt = $conn->prepare('INSERT INTO kategori(nama_kategori) VALUES(?)'); $stmt->bind_param('s', $nama);
            try { $stmt->execute(); $msg = 'Kategori berhasil ditambahkan.'; } catch (mysqli_sql_exception $e) { $msg = 'Gagal menambahkan kategori. Nama kategori mungkin sudah digunakan.'; $msgType = 'error'; } $stmt->close();
        } else $msg = 'Nama kategori wajib diisi.';
    } elseif ($aksi === 'ubah') {
        if (!$isAdmin) { http_response_code(403); exit('Akses ditolak. Hanya admin yang boleh mengubah kategori.'); }
        $id = (int)($_POST['id_kategori'] ?? 0); $nama = trim($_POST['nama_kategori'] ?? '');
        if ($id > 0 && $nama !== '') { try { $stmt=$conn->prepare('UPDATE kategori SET nama_kategori=? WHERE id_kategori=?'); $stmt->bind_param('si',$nama,$id); $stmt->execute(); $msg='Kategori berhasil diperbarui.'; $stmt->close(); } catch (mysqli_sql_exception $e) { $msg='Gagal memperbarui kategori. Nama mungkin sudah digunakan.'; $msgType='error'; } } else { $msg='Data kategori tidak valid.'; $msgType='error'; }
    } elseif ($aksi === 'hapus') {
        if (!$isAdmin) { http_response_code(403); exit('Akses ditolak. Hanya admin yang boleh menghapus kategori.'); }
        $id = (int)($_POST['id_kategori'] ?? 0); try { $stmt=$conn->prepare('DELETE FROM kategori WHERE id_kategori=?'); $stmt->bind_param('i',$id); $stmt->execute(); if ($stmt->affected_rows > 0) $msg='Kategori berhasil dihapus.'; else { $msg='Kategori tidak ditemukan.'; $msgType='error'; } $stmt->close(); } catch (mysqli_sql_exception $e) { $msg='Kategori tidak dapat dihapus karena masih digunakan oleh barang. Pindahkan barang ke kategori lain terlebih dahulu.'; $msgType='error'; }
    }
}
$edit = null;
if ($isAdmin && isset($_GET['edit'])) { $id=(int)$_GET['edit']; $stmt=$conn->prepare('SELECT * FROM kategori WHERE id_kategori=?'); $stmt->bind_param('i',$id); $stmt->execute(); $edit=$stmt->get_result()->fetch_assoc(); $stmt->close(); }
$rows = $conn->query('SELECT k.*, COUNT(b.id_barang) AS jumlah_barang FROM kategori k LEFT JOIN barang b ON k.id_kategori=b.id_kategori GROUP BY k.id_kategori ORDER BY k.nama_kategori');
?>
<?php if ($msg): ?><div class="<?= $msgType === 'error' ? 'alert' : 'success' ?>"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<div class="two-column"><?php if ($isAdmin): ?><section class="panel"><h3><?= $edit ? 'Ubah Kategori' : 'Tambah Kategori' ?></h3><form method="post"><input type="hidden" name="aksi" value="<?= $edit ? 'ubah' : 'simpan' ?>"><?php if ($edit): ?><input type="hidden" name="id_kategori" value="<?= (int)$edit['id_kategori'] ?>"><?php endif; ?><label>Nama kategori</label><input name="nama_kategori" required placeholder="Contoh: Elektronik" value="<?= htmlspecialchars($edit['nama_kategori'] ?? '') ?>"><button class="btn" type="submit"><?= $edit ? 'Simpan Perubahan' : '+ Simpan Kategori' ?></button><?php if ($edit): ?> <a class="btn btn-light" href="kategori.php">Batal</a><?php endif; ?></form></section><?php endif; ?>
<section class="panel"><h3>Informasi</h3><p class="muted">Kategori digunakan untuk mengelompokkan barang agar data inventaris lebih teratur. <?php if ($isAdmin): ?>Admin dapat menambah, mengubah, dan menghapus kategori. User hanya dapat melihat daftar kategori dan memilihnya saat menambahkan barang.<?php else: ?>Anda dapat melihat daftar kategori dan memilih kategori yang tersedia saat menambahkan barang. Pengelolaan kategori hanya dapat dilakukan oleh Admin.<?php endif; ?></p></section></div>
<section class="panel"><div class="panel-heading"><h3>Daftar Kategori</h3><span class="muted"><?= $rows->num_rows ?> kategori</span></div><div class="table-wrap"><table><thead><tr><th>No.</th><th>Nama Kategori</th><th>Jumlah Barang</th><?php if ($isAdmin): ?><th>Aksi</th><?php endif; ?></tr></thead><tbody>
<?php $i=1; if ($rows->num_rows): while ($r=$rows->fetch_assoc()): ?><tr><td><?= $i++ ?></td><td><?= htmlspecialchars($r['nama_kategori']) ?></td><td><?= (int)$r['jumlah_barang'] ?></td><?php if ($isAdmin): ?><td><a href="kategori.php?edit=<?= (int)$r['id_kategori'] ?>">Ubah</a> <form method="post" style="display:inline" onsubmit="return confirm('Hapus kategori ini?')"><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id_kategori" value="<?= (int)$r['id_kategori'] ?>"><button type="submit" class="text-danger" style="border:0;background:none;cursor:pointer">Hapus</button></form></td><?php endif; ?></tr><?php endwhile; else: ?><tr><td colspan="<?= $isAdmin ? 4 : 3 ?>" class="empty">Belum ada kategori.</td></tr><?php endif; ?>
</tbody></table></div></section>
<?php require __DIR__ . '/_footer.php'; ?>
