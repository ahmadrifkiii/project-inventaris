# InventoryKu - Sistem Manajemen Inventaris Barang Kantor

Website proyek UAS Pemrograman Web menggunakan HTML5, CSS3, PHP Native, dan MySQL.

## Fitur
- Registrasi, login, dan logout menggunakan PHP Session.
- Password disimpan dengan `password_hash()` dan diperiksa dengan `password_verify()`.
- Dashboard ringkasan inventaris.
- Data barang dan kategori: tambah oleh Admin/User; ubah dan hapus hanya oleh Admin.
- Transaksi stok masuk dan keluar untuk Admin maupun User; stok diperbarui otomatis dalam transaksi database.
- Riwayat transaksi, pencarian barang, dan unggah foto JPG/JPEG/PNG/WEBP maksimal 2 MB.
- Query database menggunakan prepared statements pada input pengguna.
- Hak akses diperiksa di sisi server, bukan hanya menyembunyikan tombol.
- Penghapusan barang yang memiliki riwayat transaksi ditolak dengan pesan yang jelas. Riwayat transaksi tidak dihapus otomatis.
- Penghapusan kategori yang masih digunakan oleh barang ditolak dengan pesan yang jelas.

## Hak akses
| Fitur | Admin | User |
|---|---|---|
| Melihat dashboard, barang, kategori, transaksi | Ya | Ya |
| Menambah barang dan kategori | Ya | Ya |
| Mengubah barang dan kategori | Ya | Tidak |
| Menghapus barang dan kategori | Ya, dengan pemeriksaan relasi | Tidak |
| Menambah transaksi stok | Ya | Ya |
| Mengubah/menghapus transaksi | Tidak tersedia | Tidak tersedia |
| Membuka panel admin | Ya | Tidak |

## Persyaratan
- XAMPP (Apache dan MySQL)
- PHP 7.4+ dengan ekstensi mysqli dan mysqlnd (untuk `get_result()`)
- Browser

## Instalasi pertama kali
1. Ekstrak folder `project-inventaris` ke `C:\xampp\htdocs\`.
2. Jalankan Apache dan MySQL dari XAMPP Control Panel.
3. Buka `http://localhost/phpmyadmin`.
4. Untuk instalasi baru saja, impor `database.sql`.
5. Buka `http://localhost/project-inventaris/`.
6. Klik **Daftar sekarang** untuk membuat akun User.
7. Buat Admin pertama melalui `http://localhost/project-inventaris/admin/setup.php` satu kali.
8. Login Admin di `http://localhost/project-inventaris/admin/login.php` (username `admin`, password `Admin123!` jika akun baru dibuat).
9. Setelah Admin tersedia, hapus file `admin/setup.php`.

## Memperbarui proyek yang sudah berjalan (PENTING)
- **Jangan impor ulang `database.sql` dan jangan menghapus database `db_inventaris`.** Pembaruan kode ini tidak membutuhkan perubahan struktur tabel.
- Ekstrak dan ganti file proyek di `C:\xampp\htdocs\project-inventaris\`.
- Jangan menimpa atau menghapus folder `assets/uploads` agar foto barang yang sudah diunggah tetap ada.
- Akun, password, data barang, kategori, dan transaksi tetap tersimpan di MySQL selama database tidak dihapus.
- Tetap disarankan ekspor/backup database dari phpMyAdmin sebelum pembaruan.

## Konfigurasi database
Pengaturan koneksi berada di `config/koneksi.php`. Bawaan XAMPP: host `localhost`, username `root`, password kosong, database `db_inventaris`.

## Catatan relasi data
Tabel `transaksi` memiliki foreign key ke `barang`. Karena transaksi merupakan riwayat, barang yang sudah pernah ditransaksikan tidak bisa dihapus. Jika barang sudah tidak digunakan, biarkan datanya tetap tersimpan. Kategori yang masih dipakai barang juga tidak bisa dihapus.

## Keamanan
Proyek ini ditujukan untuk pembelajaran lokal. Sebelum dipublikasikan ke internet, tambahkan perlindungan CSRF, pembatasan percobaan login, dan audit keamanan lebih lanjut.

## Akun Demo Admin
Username : admin
Password : admin123

## akun Demo User
Username : rifki
Password : rifki123