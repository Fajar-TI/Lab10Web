<?php
/**
 * REST API sederhana untuk resource "artikel" (JSON murni, tanpa template HTML).
 *
 *   GET    /api/artikel.php          daftar artikel
 *   GET    /api/artikel.php?id=5     satu artikel
 *   POST   /api/artikel.php          buat artikel      (login + CSRF)
 *   PUT    /api/artikel.php?id=5     ganti artikel     (login + CSRF)
 *   PATCH  /api/artikel.php?id=5     ubah sebagian     (login + CSRF)
 *   DELETE /api/artikel.php?id=5     hapus artikel     (login + CSRF)
 */

// Warning/notice PHP tidak boleh tercetak karena akan merusak JSON.
ini_set('display_errors', '0');

require_once __DIR__ . '/../class/Database.php';
require_once __DIR__ . '/../class/Auth.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// Pengaturan cookie session disamakan dengan index.php agar session login terbaca.
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

const TAG_BOLEH = ['PHP', 'MySQL', 'OOP', 'Web'];
const STATUS_BOLEH = ['draft', 'publish'];

/** Mengirim respons JSON lalu menghentikan skrip. */
function kirim($status, array $isi)
{
    http_response_code($status);
    echo json_encode($isi, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
    exit;
}

function gagal($status, $pesan, array $errors = [])
{
    $isi = ['success' => false, 'message' => $pesan];
    if ($errors) $isi['errors'] = $errors;
    kirim($status, $isi);
}

/** Menghitung karakter UTF-8 tanpa bergantung pada ekstensi mbstring. */
function panjangTeks($teks)
{
    $n = preg_match_all('/./us', $teks);
    return $n === false ? strlen($teks) : $n;
}

/** Bentuk data artikel untuk respons (tag menjadi array). */
function bentuk(array $r)
{
    return [
        'id'          => (int)$r['id'],
        'judul'       => $r['judul'],
        'isi'         => $r['isi'],
        'id_kategori' => $r['id_kategori'] === null ? null : (int)$r['id_kategori'],
        'kategori'    => $r['kategori'] ?? null,
        'status'      => $r['status'],
        'tag'         => $r['tag'] === '' ? [] : array_map('trim', explode(',', $r['tag'])),
        'created_at'  => $r['created_at'] ?? null,
    ];
}

function ambilArtikel(Database $db, $id = null)
{
    $sql = "SELECT a.id, a.judul, a.isi, a.id_kategori, k.nama AS kategori,
                   a.status, a.tag, a.created_at
            FROM artikel a LEFT JOIN kategori k ON k.id = a.id_kategori";
    if ($id === null) {
        return array_map('bentuk', $db->fetchAll($sql . " ORDER BY a.id DESC"));
    }
    $rows = $db->fetchAll($sql . " WHERE a.id = ?", [$id]);
    return $rows ? bentuk($rows[0]) : null;
}

/**
 * Memvalidasi input JSON. $penuh = true untuk POST/PUT (judul dan isi wajib),
 * false untuk PATCH (hanya field yang dikirim yang divalidasi).
 * Mengembalikan [$data, $errors].
 */
function validasi(Database $db, array $input, $penuh)
{
    $data = [];
    $errors = [];

    if ($penuh || array_key_exists('judul', $input)) {
        $judul = is_string($input['judul'] ?? null) ? trim($input['judul']) : '';
        if ($judul === '') $errors['judul'] = 'Judul wajib diisi.';
        elseif (panjangTeks($judul) > 200) $errors['judul'] = 'Judul maksimal 200 karakter.';
        else $data['judul'] = $judul;
    }
    if ($penuh || array_key_exists('isi', $input)) {
        $isi = is_string($input['isi'] ?? null) ? trim($input['isi']) : '';
        if ($isi === '') $errors['isi'] = 'Isi wajib diisi.';
        else $data['isi'] = $isi;
    }
    if (array_key_exists('id_kategori', $input)) {
        $k = $input['id_kategori'];
        if ($k === null || $k === '') {
            $data['id_kategori'] = null;
        } elseif (!is_numeric($k) || (int)$k != $k || !$db->getById('kategori', (int)$k)) {
            $errors['id_kategori'] = 'Kategori tidak valid.';
        } else {
            $data['id_kategori'] = (int)$k;
        }
    } elseif ($penuh) {
        $data['id_kategori'] = null;
    }
    if (array_key_exists('status', $input)) {
        if (!in_array($input['status'], STATUS_BOLEH, true)) $errors['status'] = 'Status tidak valid.';
        else $data['status'] = $input['status'];
    } elseif ($penuh) {
        $data['status'] = 'draft';
    }
    if (array_key_exists('tag', $input)) {
        if (!is_array($input['tag'])) $errors['tag'] = 'Tag harus berupa array.';
        else $data['tag'] = implode(', ', array_values(array_intersect(array_filter($input['tag'], 'is_string'), TAG_BOLEH)));
    } elseif ($penuh) {
        $data['tag'] = '';
    }
    return [$data, $errors];
}

$method = $_SERVER['REQUEST_METHOD'];

// 1. Method yang didukung
if (!in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], true)) {
    header('Allow: GET, POST, PUT, PATCH, DELETE');
    gagal(405, 'Method tidak diizinkan');
}

// 2. Method yang mengubah data: wajib login (401) dan token CSRF valid (403).
//    Auth::requireLogin() tidak dipakai karena akan mengalihkan ke halaman HTML.
if ($method !== 'GET') {
    if (!Auth::check()) {
        gagal(401, 'Silakan login terlebih dahulu');
    }
    if (!Auth::verifyCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
        gagal(403, 'Token CSRF tidak valid');
    }
}

// 3. ID resource (query string) untuk GET satu data, PUT, PATCH, DELETE
$id = null;
if (isset($_GET['id'])) {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if (!$id || $id < 1) gagal(400, 'ID tidak valid');
}
if (in_array($method, ['PUT', 'PATCH', 'DELETE'], true) && $id === null) {
    gagal(400, 'ID tidak valid');
}

// 4. Body JSON untuk POST, PUT, PATCH
$input = [];
if (in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        gagal(400, 'Body harus berupa JSON yang valid');
    }
}

try {
    $db = new Database();

    switch ($method) {
        case 'GET':
            if ($id === null) {
                kirim(200, ['success' => true, 'data' => ambilArtikel($db)]);
            }
            $artikel = ambilArtikel($db, $id);
            if (!$artikel) gagal(404, 'Artikel tidak ditemukan');
            kirim(200, ['success' => true, 'data' => $artikel]);

        case 'POST':
            [$data, $errors] = validasi($db, $input, true);
            if ($errors) gagal(400, 'Data tidak valid', $errors);
            if (!$db->insert('artikel', $data)) gagal(500, 'Gagal menyimpan artikel');
            $baru = $db->lastInsertId();
            kirim(201, [
                'success' => true,
                'message' => 'Artikel berhasil ditambahkan',
                'id'      => $baru,
                'data'    => ambilArtikel($db, $baru),
            ]);

        case 'PUT':
        case 'PATCH':
            if (!$db->getById('artikel', $id)) gagal(404, 'Artikel tidak ditemukan');
            [$data, $errors] = validasi($db, $input, $method === 'PUT');
            if ($errors) gagal(400, 'Data tidak valid', $errors);
            if (!$data) gagal(400, 'Tidak ada data yang diubah');
            if (!$db->update('artikel', $id, $data)) gagal(500, 'Gagal memperbarui artikel');
            kirim(200, [
                'success' => true,
                'message' => 'Artikel berhasil diperbarui',
                'data'    => ambilArtikel($db, $id),
            ]);

        case 'DELETE':
            if (!$db->delete('artikel', $id)) gagal(404, 'Artikel tidak ditemukan');
            kirim(200, ['success' => true, 'message' => 'Artikel berhasil dihapus']);
    }
} catch (Throwable $e) {
    // Detail error hanya ke log server, tidak dikirim ke client.
    error_log($e->getMessage());
    gagal(500, 'Terjadi kesalahan pada server');
}
