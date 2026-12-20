# Lab10Web
Tugas Post Test Praktikum 10, 11, 12

# Lab10Web - PHP OOP dan Framework Modular

| | |
|---|---|
| **Nama** | Fajar Dwi Santoso |
| **NIM** | 312510141 |
| **Mata Kuliah** | Pemrograman Web |
| **Tugas** | Praktikum 10: PHP OOP dan Framework Modular |

## Deskripsi Project
Aplikasi CRUD **Artikel** dan **Kategori** yang dibangun dengan PHP OOP dan struktur modular. Project ini mencakup:

- Class dan object (`Mobil`, `Mahasiswa`, `Produk`).
- Class library yang dapat digunakan kembali: `Form` (form dinamis) dan `Database` (MySQLi dengan prepared statement).
- Struktur modular: `class/`, `module/`, `template/`, dan `config.php`.
- Front controller (`index.php`) dengan routing whitelist dan halaman 404.
- URL rewrite memakai `.htaccess` sehingga URL tidak memuat `index.php`.

## Kebutuhan Perangkat
- PHP 8.x dan Apache (XAMPP/Laragon) dengan `mod_rewrite` aktif
- MySQL/MariaDB
- Browser dan Visual Studio Code
- Git

## Instalasi
1. Clone atau salin project ke docroot web server dengan nama folder `lab10_php_oop` (XAMPP: `C:\xampp\htdocs\lab10_php_oop`).
   ```
   git clone https://github.com/<username>/Lab10Web.git lab10_php_oop
   ```
2. Jalankan **Apache** dan **MySQL** dari XAMPP/Laragon.
3. Pastikan `AllowOverride All` aktif agar `.htaccess` terbaca.
4. Buka `http://localhost/lab10_php_oop/`.

## Konfigurasi Database
1. Impor `database.sql` melalui phpMyAdmin (tab **Import**) atau lewat terminal:
   ```
   mysql -u root < database.sql
   ```
   Perintah ini membuat database `latihan_oop` dengan tabel `users`, `kategori`, dan `artikel`.
2. Sesuaikan `config.php` bila perlu:
   ```php
   return [
       "host"     => "localhost",
       "username" => "root",
       "password" => "",
       "db_name"  => "latihan_oop",
       "base_url" => "/lab10_php_oop",
   ];
   ```
3. Jika nama folder bukan `lab10_php_oop`, ubah `base_url` di `config.php` dan `RewriteBase` di `.htaccess`.
   
4. Salin project ke docroot dengan nama folder `lab10_php_oop`.
   
5. Jalankan Apache dan MySQL; pastikan `AllowOverride All`.
   
6. Database baru: impor `database.sql`.
    
   Database Praktikum 10 yang sudah ada: jalankan `migrasi_praktikum11.sql`.
7. Sesuaikan `config.php` (`host`, `username`, `password`, `db_name`, `base_url`) dan `RewriteBase` di `.htaccess` bila nama folder berbeda.

## Struktur Folder
```
lab10_php_oop/
├── .htaccess          URL rewrite dan proteksi file sensitif
├── config.php         konfigurasi database dan base_url
├── index.php          front controller / router
├── database.sql       skema dan data awal
├── assets/
│   └── style.css
├── class/             class library
│   ├── Form.php
│   └── Database.php
├── module/
│   ├── artikel/       index, tambah, ubah, hapus, _form
│   └── kategori/      index, tambah, ubah, hapus, _form
├── template/          header, sidebar, footer
├── latihan/           index, mobil, mahasiswa, produk, form_input,
│                      simpan, test_koneksi, form_user
└── docs/
    ├── Jawaban_Pertanyaan_Pemahaman_Praktikum10.docx
    └── screenshots/
```
Folder `class/`, `module/`, dan `template/` memiliki `.htaccess` yang memblokir akses langsung dari browser.

## Daftar Route
| URL | Fungsi |
|---|---|
| `/lab10_php_oop/` | Beranda (diarahkan ke daftar artikel) |
| `/lab10_php_oop/artikel/index` | Daftar artikel |
| `/lab10_php_oop/artikel/tambah` | Tambah artikel |
| `/lab10_php_oop/artikel/ubah?id=1` | Ubah artikel |
| `/lab10_php_oop/artikel/hapus` | Hapus artikel (hanya POST) |
| `/lab10_php_oop/kategori/index` | Daftar kategori |
| `/lab10_php_oop/kategori/tambah` | Tambah kategori |
| `/lab10_php_oop/kategori/ubah?id=1` | Ubah kategori |
| `/lab10_php_oop/kategori/hapus` | Hapus kategori (hanya POST) |

Route di luar daftar, misalnya `/lab10_php_oop/admin/rahasia`, menghasilkan halaman 404.

Halaman latihan (tanpa routing) dapat dibuka dari `/lab10_php_oop/latihan/`.

## Langkah Pengujian
1. Impor `database.sql`, lalu buka `/lab10_php_oop/latihan/`.
2. Uji class: `mobil.php`, `mahasiswa.php`, dan `produk.php`.
3. Uji form: buka `form_input.php`, kirim data, lalu cek hasilnya di `simpan.php`.
4. Uji database: buka `test_koneksi.php` (koneksi, insert, baca data) dan `form_user.php`.
5. Uji routing: buka `/artikel/index` dan `/artikel/tambah`, lalu `/admin/rahasia` yang harus menampilkan 404.
6. Uji CRUD artikel dan kategori melalui sidebar:
   - tambah data dengan semua field terisi;
   - kirim form kosong dan pastikan pesan error muncul tanpa menghilangkan data yang sudah diisi;
   - isi judul dengan tanda kutip, misalnya `Belajar "PHP" & O'Brien`;
   - ubah data, lalu hapus data dengan konfirmasi.
7. Uji proteksi: `/class/Form.php`, `/config.php`, dan `/database.sql` harus menghasilkan 403.

## Kendala dan Solusi
| Kendala | Solusi |
|---|---|
| `Class not found` / `Cannot redeclare class` | Muat class dengan `require_once __DIR__ . '/class/...'` |
| URL `/artikel/tambah` menghasilkan 404 bawaan Apache | Aktifkan `mod_rewrite`, set `AllowOverride All`, dan cocokkan `RewriteBase` dengan nama folder |
| `PATH_INFO` kosong | Router memiliki cadangan yang membaca `REQUEST_URI` |
| CSS tidak tampil di halaman route | Gunakan `BASE_URL` pada path aset (`<?= BASE_URL ?>/assets/style.css`) |
| Koneksi database gagal | Periksa `config.php`, pastikan MySQL berjalan dan `database.sql` sudah diimpor |
| Input dengan tanda kutip merusak query | Semua operasi database memakai prepared statement |
| Redirect gagal karena sudah ada output | Gunakan output buffering (`ob_start()`) pada front controller |
| MySQL di XAMPP tidak mau Start ("MySQL shutdown unexpectedly") | File data InnoDB rusak setelah XAMPP/komputer mati tidak normal; di `mysql_error.log` muncul "log sequence number is in the future" | Membaca `mysql_error.log` bagian paling bawah, lalu mengganti nama `C:\xampp\mysql\data` menjadi `data_rusak`, menyalin folder `backup` menjadi `data`, dan mengimpor ulang `database.sql` |
| `api/artikel.php` menampilkan Not Found | Alamat atau lokasi file tidak sesuai dengan folder yang dilayani Apache | Mengecek nama dan susunan folder di `htdocs`, membuka file uji `api/tes.php`, dan membaca `apache/logs/error.log` untuk melihat path yang dicari |
| Halaman demo menampilkan "Terjadi kesalahan pada aplikasi" | Database `latihan_oop` belum ada setelah MySQL di-reset | Membaca `error.log` Apache untuk pesan aslinya, lalu mengimpor `database.sql` lewat phpMyAdmin |


## Kendala dan Langkah Debugging

## Catatan Keamanan
- Prepared statement pada seluruh operasi database; nama tabel dan kolom dibatasi whitelist.
- Output di-escape dengan `htmlspecialchars`.
- Router memakai whitelist route; aksi hapus hanya lewat POST.
- File internal (`class/`, `module/`, `template/`, `config.php`, `database.sql`) tidak dapat diakses langsung dari browser.

