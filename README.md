# PPDB SMK PGRI 2 Ponorogo

Aplikasi penerimaan peserta didik baru menggunakan PHP Native, MySQLi, Bootstrap 5, dan JavaScript Vanilla.

## Persyaratan

- XAMPP dengan Apache dan MySQL/MariaDB aktif
- PHP 8 atau lebih baru
- Database `db_ppdb`
- Tabel `pendaftaran` sesuai struktur aplikasi

## Struktur

- `index.php` - halaman utama
- `formulir.php` - formulir dan modal konfirmasi
- `proses_pendaftaran.php` - validasi dan penyimpanan
- `hasil.php` - hasil pendaftaran berbasis session
- `logout.php` - pengakhiran session
- `config/koneksi.php` - koneksi MySQLi
- `assets/css/style.css` - desain responsif
- `assets/js/script.js` - validasi, preview, animasi ringan, navbar, dan cetak bukti
- `database/db_ppdb.sql` - referensi struktur tabel
- `admin/` - portal administrasi, verifikasi pendaftar, laporan, dan pengelolaan akun
- `database/admin_migration.sql` - migrasi aditif untuk status pendaftaran dan tabel audit admin

## Antarmuka

- Homepage menampilkan program keahlian, alur pendaftaran, dan tautan informasi sekolah.
- Tautan kecil **Login Admin** tersedia di footer publik dan membuka portal admin tanpa mengubah tombol utama pendaftaran.
- Formulir dibagi menjadi data pribadi, kontak/sekolah, dan pilihan jurusan, dengan preview serta modal konfirmasi.
- Halaman hasil menampilkan nomor pendaftaran dan menyediakan tombol cetak dengan tata letak khusus untuk print.
- Bootstrap, Bootstrap Icons, dan font Plus Jakarta Sans dimuat dari CDN; koneksi internet diperlukan agar aset tersebut tersedia.
- Portal admin menggunakan CSS khusus, Bootstrap Icons, Plus Jakarta Sans, dan Chart.js pada dashboard. Aset CDN memerlukan koneksi internet.

## Instalasi

1. Pastikan folder proyek berada di `C:\xampp\htdocs\db_ppdb`.
2. Aktifkan Apache dan MySQL pada XAMPP Control Panel.
3. Buat database `db_ppdb` jika belum tersedia.
4. Pastikan tabel `pendaftaran` sesuai struktur yang diberikan di `database/db_ppdb.sql`.
5. Konfigurasi database pada `config/koneksi.php` menggunakan `root` dan password kosong.
6. Buka `http://localhost/db_ppdb/index.php`.

## Menyiapkan Portal Admin

1. Pastikan database `db_ppdb` dan tabel `pendaftaran` yang sudah ada tersedia. Jangan hapus atau buat ulang tabel pendaftaran.
2. Buat cadangan database sebelum perubahan skema.
3. Jalankan `database/admin_migration.sql` melalui phpMyAdmin atau MySQL CLI dengan database `db_ppdb` dipilih. Migrasi ini menambahkan kolom status dan catatan verifikasi, indeks, serta tabel admin dan audit; kolom lama dan baris pendaftaran tidak dihapus.
4. Dari PowerShell atau Command Prompt, buat superadmin pertama dengan:

   ```text
   C:\xampp\php\php.exe C:\xampp\htdocs\db_ppdb\admin\create_superadmin.php
   ```

   Isi nama dan username ketika diminta. Password awal acak yang dibuat akan tampil satu kali di terminal; simpan dengan aman lalu ubah setelah login.
5. Buka `http://localhost/db_ppdb/admin/login.php` dan masuk dengan kredensial tersebut.
6. Tambahkan akun admin lain melalui **Manajemen Admin**. Halaman tersebut hanya tersedia untuk superadmin.

Portal admin menyediakan dashboard dengan statistik real-time dan grafik, pencarian/filter/paginasi pendaftar, edit dan penghapusan melalui POST+CSRF, perubahan status beserta riwayat, laporan cetak/CSV, catatan aktivitas, dan pengaturan akun. Superadmin dapat membuat, mengubah role, mereset password, dan menonaktifkan akun admin; halaman pengelolaan akun dibatasi di backend untuk role superadmin.

## Pengujian

- Buka halaman utama dan navigasi formulir.
- Isi sembilan data wajib.
- Periksa preview nama, indikator NISN, dan perubahan informasi jurusan.
- Tekan konfirmasi untuk membuka modal.
- Tekan Setuju dan Kirim untuk menyimpan data.
- Duplikasi NISN akan ditolak oleh validasi aplikasi dan constraint UNIQUE database.
- Setelah menjalankan migrasi, login sebagai superadmin dan uji pengelolaan data menggunakan pendaftaran uji yang memang boleh diubah atau dihapus.
- Uji perubahan status, batas percobaan login, akses admin nonaktif, filter laporan, dan unduhan CSV. Jangan menguji fitur hapus terhadap data pendaftar yang perlu dipertahankan.
