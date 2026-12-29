<?php
$pageTitle = 'Data Barang';
require __DIR__ . '/_header.php';
$msg = '';
$msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'simpan') {
        $nama = trim($_POST['nama_barang'] ?? '');
        $kategori = (int)($_POST['id_kategori'] ?? 0);
        $stok = max(0, (int)($_POST['stok'] ?? 0));
        $harga = max(0, (float)($_POST['harga'] ?? 0));
        $foto = null;

        if ($nama === '' || $kategori <= 0) {
            $msg = 'Nama barang dan kategori wajib diisi.';
            $msgType = 'error';
        } elseif (!empty($_FILES['foto']['name'])) {
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed, true) || $_FILES['foto']['size'] > 2 * 1024 * 1024 || $_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
                $msg = 'Foto harus JPG, PNG, atau WEBP dan maksimal 2 MB.';
                $msgType = 'error';
            } else {
                $tmp = $_FILES['foto']['tmp_name'];
                $mime = function_exists('mime_content_type') ? mime_content_type($tmp) : '';
                $validMime = ['image/jpeg', 'image/png', 'image/webp'];
                if ($mime && !in_array($mime, $validMime, true)) {
                    $msg = 'Isi file foto tidak sesuai dengan format gambar yang diizinkan.';
                    $msgType = 'error';
                } else {
                    $uploadDir = __DIR__ . '/../assets/uploads';
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                    $foto = bin2hex(random_bytes(12)) . '.' . $ext;
                    if (!move_uploaded_file($tmp, $uploadDir . '/' . $foto)) {
                        $msg = 'Gagal mengunggah foto.';
                        $msgType = 'error';
                        $foto = null;
                    }
                }
            }
        }

        if ($msg === '') {
            try {
                $stmt = $conn->prepare('INSERT INTO barang(id_kategori,nama_barang,stok,harga,foto) VALUES(?,?,?,?,?)');
                $stmt->bind_param('isids', $kategori, $nama, $stok, $harga, $foto);
                $stmt->execute();
                $stmt->close();
                $msg = 'Barang berhasil ditambahkan.';
            } catch (mysqli_sql_exception $e) {
                $msg = 'Gagal menyimpan barang. Pastikan kategori masih tersedia.';
                $msgType = 'error';
                if ($foto && is_file(__DIR__ . '/../assets/uploads/' . $foto)) unlink(__DIR__ . '/../assets/uploads/' . $foto);
            }
        }
    } elseif ($aksi === 'ubah') {
        if (!$isAdmin) { http_response_code(403); exit('Akses ditolak. Hanya admin yang boleh mengubah barang.'); }
        $id = (int)($_POST['id_barang'] ?? 0);
        $nama = trim($_POST['nama_barang'] ?? '');
        $kategori = (int)($_POST['id_kategori'] ?? 0);
        $stok = max(0, (int)($_POST['stok'] ?? 0));
        $harga = max(0, (float)($_POST['harga'] ?? 0));
        if ($id > 0 && $nama !== '' && $kategori > 0) {
            try {
                $stmt = $conn->prepare('UPDATE barang SET id_kategori=?, nama_barang=?, stok=?, harga=? WHERE id_barang=?');
                $stmt->bind_param('isidi', $kategori, $nama, $stok, $harga, $id);
                $stmt->execute();
                $msg = $stmt->affected_rows >= 0 ? 'Data barang berhasil diperbarui.' : 'Tidak ada perubahan data.';
                $stmt->close();
            } catch (mysqli_sql_exception $e) {
                $msg = 'Gagal memperbarui barang. Periksa kategori dan data yang dimasukkan.';
                $msgType = 'error';
            }
        } else { $msg = 'Data barang tidak valid.'; $msgType = 'error'; }
    } elseif ($aksi === 'hapus') {
        if (!$isAdmin) { http_response_code(403); exit('Akses ditolak. Hanya admin yang boleh menghapus barang.'); }
        $id = (int)($_POST['id_barang'] ?? 0);
        if ($id <= 0) {
            $msg = 'ID barang tidak valid.';
            $msgType = 'error';
        } else {
            // Riwayat transaksi harus tetap utuh. Barang yang pernah ditransaksikan tidak boleh dihapus.
            try {
                $check = $conn->prepare('SELECT COUNT(*) AS total FROM transaksi WHERE id_barang=?');
                $check->bind_param('i', $id);
                $check->execute();
                $totalTransaksi = (int)$check->get_result()->fetch_assoc()['total'];
                $check->close();

                if ($totalTransaksi > 0) {
                    $msg = 'Barang tidak bisa dihapus karena memiliki ' . $totalTransaksi . ' riwayat transaksi. Riwayat harus tetap tersimpan. Jika barang sudah tidak digunakan, biarkan datanya tetap ada.';
                    $msgType = 'error';
                } else {
                    $del = $conn->prepare('DELETE FROM barang WHERE id_barang=?');
                    $del->bind_param('i', $id);
                    $del->execute();
                    $deleted = $del->affected_rows;
                    $del->close();
                    if ($deleted > 0) $msg = 'Barang berhasil dihapus.';
                    else { $msg = 'Barang tidak ditemukan atau sudah dihapus.'; $msgType = 'error'; }
                }
            } catch (mysqli_sql_exception $e) {
                // Tetap tangani foreign key bila ada transaksi baru di saat proses hapus.
                $msg = 'Barang tidak dapat dihapus karena masih terhubung dengan data lain. Riwayat transaksi tetap aman.';
                $msgType = 'error';
            }
        }
    }
}

$edit = null;
if ($isAdmin && isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $conn->prepare('SELECT * FROM barang WHERE id_barang=?');
    $stmt->bind_param('i', $id); $stmt->execute(); $edit = $stmt->get_result()->fetch_assoc(); $stmt->close();
}
$q = trim($_GET['q'] ?? '');
$stmt = $conn->prepare('SELECT b.*, k.nama_kategori FROM barang b JOIN kategori k ON b.id_kategori=k.id_kategori WHERE b.nama_barang LIKE ? OR k.nama_kategori LIKE ? ORDER BY b.id_barang DESC');
$like = '%' . $q . '%'; $stmt->bind_param('ss', $like, $like); $stmt->execute(); $rows = $stmt->get_result();
$cats = $conn->query('SELECT * FROM kategori ORDER BY nama_kategori');
?>
<?php if ($msg): ?><div class="<?= $msgType === 'error' ? 'alert' : 'success' ?>"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<section class="panel"><h3><?= $edit ? 'Ubah Barang' : 'Tambah Barang' ?></h3>
<?php if ($cats->num_rows === 0): ?><p class="muted">Tambahkan kategori terlebih dahulu di menu Kategori.</p><?php else: ?>
<form method="post" enctype="multipart/form-data" class="form-grid">
<input type="hidden" name="aksi" value="<?= $edit ? 'ubah' : 'simpan' ?>">
<?php if ($edit): ?><input type="hidden" name="id_barang" value="<?= (int)$edit['id_barang'] ?>"><?php endif; ?>
<div><label>Nama barang</label><input name="nama_barang" required placeholder="Contoh: Laptop" value="<?= htmlspecialchars($edit['nama_barang'] ?? '') ?>"></div>
<div><label>Kategori</label><select name="id_kategori" required><option value="">Pilih kategori</option><?php while ($c = $cats->fetch_assoc()): ?><option value="<?= (int)$c['id_kategori'] ?>" <?= isset($edit['id_kategori']) && (int)$edit['id_kategori']===(int)$c['id_kategori'] ? 'selected' : '' ?>><?= htmlspecialchars($c['nama_kategori']) ?></option><?php endwhile; ?></select></div>
<div><label><?= $edit ? 'Stok saat ini' : 'Stok awal' ?></label><input type="number" name="stok" min="0" value="<?= (int)($edit['stok'] ?? 0) ?>" required></div>
<div><label>Harga satuan (Rp)</label><input type="number" name="harga" min="0" step="0.01" value="<?= htmlspecialchars((string)($edit['harga'] ?? '0')) ?>" required></div>
<?php if (!$edit): ?><div class="span-two"><label>Foto barang (JPG/PNG/WEBP, maks. 2 MB)</label><input type="file" name="foto" accept=".jpg,.jpeg,.png,.webp"></div><?php endif; ?>
<div class="span-two"><button class="btn" type="submit"><?= $edit ? 'Simpan Perubahan' : '+ Simpan Barang' ?></button><?php if ($edit): ?> <a class="btn btn-light" href="barang.php">Batal</a><?php endif; ?></div>
</form><?php endif; ?></section>
<section class="panel"><div class="panel-heading"><h3>Daftar Barang</h3><form method="get" class="search-form"><input name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Cari nama/kategori..."><button class="btn btn-light">Cari</button></form></div>
<div class="table-wrap"><table><thead><tr><th>Foto</th><th>Nama Barang</th><th>Kategori</th><th>Stok</th><th>Harga</th><th>Aksi</th></tr></thead><tbody>
<?php if ($rows->num_rows): while ($r = $rows->fetch_assoc()): ?><tr><td><?php if ($r['foto']): ?><img class="item-thumb" src="../assets/uploads/<?= htmlspecialchars($r['foto']) ?>" alt="Foto barang"><?php else: ?><span class="no-photo">—</span><?php endif; ?></td><td><?= htmlspecialchars($r['nama_barang']) ?></td><td><?= htmlspecialchars($r['nama_kategori']) ?></td><td><?= (int)$r['stok'] ?></td><td>Rp <?= number_format((float)$r['harga'],0,',','.') ?></td><td><?php if ($isAdmin): ?><a href="barang.php?edit=<?= (int)$r['id_barang'] ?>">Ubah</a> <form method="post" style="display:inline" onsubmit="return confirm('Hapus barang ini? Barang yang memiliki riwayat transaksi tidak dapat dihapus.')"><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id_barang" value="<?= (int)$r['id_barang'] ?>"><button type="submit" class="text-danger" style="border:0;background:none;cursor:pointer">Hapus</button></form><?php else: ?><span class="muted">—</span><?php endif; ?></td></tr><?php endwhile; else: ?><tr><td colspan="6" class="empty">Data barang tidak ditemukan.</td></tr><?php endif; ?>
</tbody></table></div></section>
<?php $stmt->close(); require __DIR__ . '/_footer.php'; ?>
