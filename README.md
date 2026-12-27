# Lab10Web
Tugas Post Test Praktikum 10, 11, 12

# Lab10Web - PHP OOP, Modular, Autentikasi, REST API, dan Pengujian (Praktikum 10-13)

| | |
|---|---|
| **Nama** | Fajar Dwi Santoso |
| **NIM** | 312510141 |
| **Mata Kuliah** | Pemrograman Web |
| **Tugas** | Praktikum 10: PHP OOP dan Framework Modular |

Aplikasi CRUD Artikel dan Kategori berbasis class library (`Form`, `Database`, `Auth`), struktur modular, front controller, routing whitelist, autentikasi session, dan REST API JSON dengan frontend Fetch (AJAX).

## Kebutuhan Perangkat
- PHP 8.x (ekstensi mysqli + mysqlnd) dan Apache (XAMPP/Laragon) dengan `mod_rewrite` aktif
- MySQL/MariaDB, browser modern (Chrome/Edge/Firefox), Visual Studio Code

## Instalasi
1. Ekstrak ZIP, salin folder `lab10_php_oop` ke docroot (XAMPP: `C:\xampp\htdocs\lab10_php_oop`).
2. Jalankan **Apache** dan **MySQL** di XAMPP Control Panel; pastikan `AllowOverride All`.
3. Database baru: impor `database.sql` lewat phpMyAdmin (database `latihan_oop`).
   Database Praktikum 10 yang sudah ada: jalankan `migrasi_praktikum11.sql`. Praktikum 12 tidak mengubah skema.
4. Sesuaikan `config.php` (`host`, `username`, `password`, `db_name`, `base_url`) dan `RewriteBase` di `.htaccess` bila nama folder bukan `lab10_php_oop`.
5. Buka `http://localhost/lab10_php_oop/` dan daftarkan akun di `/auth/register`.

## Struktur Folder
```
lab10_php_oop/
├── .htaccess
├── config.php
├── index.php            front controller, routing, proteksi akses, token CSRF
├── database.sql / migrasi_praktikum11.sql
├── data_uji.sql / hapus_data_uji.sql   [P13] 119 data uji (judul [UJI])
├── api/
│   ├── artikel.php        [P12] endpoint REST API (JSON)
│   └── artikel-list.php   [P13] pagination dan pencarian
├── assets/
│   ├── style.css
│   └── js/artikel-api.js  [P12] Fetch: GET, POST, PUT, DELETE
│   └── js/artikel-list.js [P13] daftar artikel: pagination, pencarian, debounce
├── class/               Form.php, Database.php, Auth.php
├── module/
│   ├── artikel/  kategori/        CRUD (api-demo.php = halaman demo API)
│   ├── auth/  dashboard/  profil/  admin/
├── template/            header, sidebar, footer
└── latihan/             latihan Praktikum 10
```

## Daftar Route Halaman
| Route | Akses | Fungsi |
|---|---|---|
| `/artikel/index` | Publik | Daftar artikel dengan pagination dan pencarian AJAX (P13) |
| `/artikel/semua` | Publik | Daftar tanpa pagination (pembanding audit performa) |
| `/kategori/index` | Publik | Daftar kategori |
| `/artikel/api-demo` | Publik (kirim data butuh login) | Demo Fetch ke API |
| `/artikel/tambah`, `ubah`, `hapus`; `/kategori/tambah`, `ubah`, `hapus` | Login | CRUD |
| `/auth/register`, `/auth/login`, `/auth/logout` | Publik | Autentikasi |
| `/dashboard/index`, `/profil/index` | Login | Dashboard dan profil |
| `/admin/kelola` | Role `admin` | Daftar pengguna |

## REST API Artikel
Endpoint: `http://localhost/lab10_php_oop/api/artikel.php` (respons `application/json; charset=utf-8`).

| Method | URL | Akses | Sukses | Error |
|---|---|---|---|---|
| GET | `/api/artikel.php` | Publik | 200 daftar artikel | 500 |
| GET | `/api/artikel.php?id=5` | Publik | 200 satu artikel | 400, 404 |
| POST | `/api/artikel.php` | Login + CSRF | 201 + data baru | 400, 401, 403 |
| PUT | `/api/artikel.php?id=5` | Login + CSRF | 200 (ganti seluruh data) | 400, 401, 403, 404 |
| PATCH | `/api/artikel.php?id=5` | Login + CSRF | 200 (ubah sebagian) | 400, 401, 403, 404 |
| DELETE | `/api/artikel.php?id=5` | Login + CSRF | 200 | 400, 401, 403, 404 |
| Lainnya | - | - | - | 405 |

**Request body (POST/PUT/PATCH)**, `Content-Type: application/json`:
```json
{"judul": "Belajar API", "isi": "Isi artikel", "id_kategori": 1, "status": "publish", "tag": ["PHP", "Web"]}
```
`judul` dan `isi` wajib (POST/PUT). `id_kategori` (id kategori yang ada atau `null`), `status` (`draft`/`publish`, default `draft`), dan `tag` (array dari PHP, MySQL, OOP, Web) opsional. PATCH hanya memvalidasi field yang dikirim.

**Response sukses**: `{"success": true, "data": ...}` atau `{"success": true, "message": "...", "id": 1, "data": {...}}`.
**Response gagal**: `{"success": false, "message": "...", "errors": {"judul": "Judul wajib diisi."}}`.

**Autentikasi**: memakai cookie session hasil login. Request yang mengubah data wajib menyertakan header `X-CSRF-Token` (token tersedia di `data-csrf` pada elemen `#daftar-artikel` di halaman `/artikel/api-demo`). Tanpa login: 401 (JSON, bukan redirect). Token salah: 403.

## Langkah Pengujian
1. Buka `/api/artikel.php` (JSON), lalu `/artikel/api-demo` (data tampil tanpa reload).
2. Tanpa login, kirim form di halaman demo: harus gagal dengan pesan login (401).
3. Login, tambah artikel lewat form demo (201), ubah (PUT), hapus (DELETE); cek tabel `artikel` di phpMyAdmin.
4. Kirim judul dan isi kosong (400), isi judul dengan `<script>` (tampil sebagai teks).
5. Pantau tab Network di DevTools (F12): URL, method, status, payload, dan response.

## Catatan Keamanan
Prepared statement di semua query, validasi di server, status HTTP tepat, detail exception hanya ke log, `display_errors` dimatikan di endpoint, output DOM memakai `textContent`, session cookie `HttpOnly` + `SameSite=Lax`, token CSRF (`hash_equals`) untuk method yang mengubah data, dan password/hash tidak pernah dikirim di respons.

## Pagination dan Pencarian AJAX (Praktikum 13)
Endpoint: `GET /api/artikel-list.php` (publik, JSON).

| Parameter | Keterangan |
|---|---|
| `q` | Kata kunci pada judul (maks. 100 karakter). `%` dan `_` diperlakukan sebagai teks biasa |
| `page` | Nomor halaman. Kosong/tidak valid dianggap 1, melebihi batas disesuaikan ke halaman terakhir |
| `per_page` | `5`, `10` (default), atau `20`. Nilai lain: 400 |
| `urut` | `terbaru` (default) atau `terlama`. Nilai lain: 400 |

Contoh: `/api/artikel-list.php?q=php&page=2&per_page=5&urut=terlama`

```json
{
  "success": true,
  "data": [{"id": 12, "judul": "...", "isi": "cuplikan maks. 160 karakter", "terpotong": true,
            "kategori": "Teknologi", "status": "publish", "tag": ["PHP"]}],
  "pagination": {"current_page": 2, "per_page": 5, "total": 119, "total_pages": 24}
}
```
Error: 400 (parameter tidak valid), 405 (bukan GET), 500 (pesan umum, detail hanya di log).

### Data uji dan pengujian
1. Impor `data_uji.sql` (119 artikel berjudul `[UJI] ...`, termasuk judul berisi HTML, kutip, `%`, `_`, dan Unicode).
2. Buka `/artikel/index`: 10 data per halaman, ketik kata kunci (jeda 350 ms), ganti urutan dan jumlah per halaman.
3. Setelah selesai, jalankan `hapus_data_uji.sql`.

### Perbaikan keamanan Praktikum 13
Form web tambah, ubah, dan hapus (artikel dan kategori) kini memakai token CSRF (`csrf_token`). Request POST tanpa token yang cocok dengan session ditolak dengan status 403.

## Kendala dan Langkah Debugging
| Gejala | Langkah debugging | Hasil |
|---|---|---|
| MySQL di XAMPP tidak mau Start ("MySQL shutdown unexpectedly") | Membaca bagian paling bawah `mysql_error.log`: muncul "log sequence number ... is in the future" (file data InnoDB tidak sinkron setelah mati tidak normal) | Folder `mysql/data` diganti namanya, `backup` disalin menjadi `data`, `database.sql` diimpor ulang |
| `api/artikel.php` menampilkan Not Found | Memastikan Apache aktif lewat `latihan/mobil.php`, memeriksa letak file, dan membaca `apache/logs/error.log` | Endpoint menampilkan JSON setelah masalahnya diperbaiki (sesuaikan: tulis penyebab sebenarnya yang ditemukan) |
| Halaman demo menampilkan "Terjadi kesalahan pada aplikasi" | Pesan umum dari `index.php`; penyebab asli dicari di `error.log` Apache (database/tabel belum ada atau file lama belum tertimpa) | (sesuaikan: tulis penyebab dan perbaikan sebenarnya, serta hasil uji ulang) |

- Prepared statement pada seluruh operasi database; nama tabel dan kolom dibatasi whitelist.
- Output di-escape dengan `htmlspecialchars`.
- Router memakai whitelist route; aksi hapus hanya lewat POST.
- File internal (`class/`, `module/`, `template/`, `config.php`, `database.sql`) tidak dapat diakses langsung dari browser.

