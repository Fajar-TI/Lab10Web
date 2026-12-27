<?php
/**
 * Praktikum 13 - Endpoint pagination dan pencarian artikel (JSON).
 *
 *   GET /api/artikel-list.php?q=kata&page=2&per_page=10&urut=terbaru
 *
 *   q         kata kunci pada judul (opsional, maks. 100 karakter)
 *   page      nomor halaman; tidak valid/kosong dianggap 1; melebihi batas
 *             disesuaikan ke halaman terakhir
 *   per_page  5, 10 (default), atau 20; nilai lain ditolak (400)
 *   urut      terbaru (default) atau terlama; nilai lain ditolak (400)
 *
 * Data artikel bersifat publik (sama seperti halaman daftar), sehingga tidak
 * memerlukan login. Endpoint tulis tetap berada di api/artikel.php.
 */
ini_set('display_errors', '0');

require_once __DIR__ . '/../class/Database.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

const PER_PAGE_BOLEH = [5, 10, 20];
const URUTAN = ['terbaru' => 'a.id DESC', 'terlama' => 'a.id ASC']; // whitelist kolom ORDER BY
const PANJANG_CUPLIKAN = 160;

function kirim($status, array $isi)
{
    http_response_code($status);
    echo json_encode($isi, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
    exit;
}

function gagal($status, $pesan)
{
    kirim($status, ['success' => false, 'message' => $pesan]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    gagal(405, 'Method tidak diizinkan');
}

// ---------- Validasi parameter (jangan percaya nilai dari browser) ----------
$q = $_GET['q'] ?? '';
if (!is_string($q)) gagal(400, 'Parameter q tidak valid');
$keyword = trim($q);
if (strlen($keyword) > 100) gagal(400, 'Kata kunci maksimal 100 karakter');

$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$page = ($page && $page > 0) ? $page : 1;

$perPage = 10;
if (isset($_GET['per_page'])) {
    $perPage = filter_input(INPUT_GET, 'per_page', FILTER_VALIDATE_INT);
    if (!in_array($perPage, PER_PAGE_BOLEH, true)) {
        gagal(400, 'per_page harus salah satu dari: ' . implode(', ', PER_PAGE_BOLEH));
    }
}

$urut = $_GET['urut'] ?? 'terbaru';
if (!is_string($urut) || !isset(URUTAN[$urut])) {
    gagal(400, 'urut harus terbaru atau terlama');
}

// Karakter khusus LIKE (% dan _) diperlakukan sebagai teks biasa, bukan wildcard.
$like = '%' . str_replace(['|', '%', '_'], ['||', '|%', '|_'], $keyword) . '%';

try {
    $db = new Database();

    // 1. Hitung seluruh data yang cocok untuk menentukan jumlah halaman.
    $hitung = $db->fetchAll(
        "SELECT COUNT(*) AS total FROM artikel a WHERE a.judul LIKE ? ESCAPE '|'",
        [$like]
    );
    $total = (int)$hitung[0]['total'];
    $totalPages = (int)ceil($total / $perPage);

    // 2. Halaman di luar rentang disesuaikan ke halaman terakhir.
    if ($totalPages > 0 && $page > $totalPages) $page = $totalPages;
    $offset = ($page - 1) * $perPage;

    // 3. Ambil hanya kolom yang dibutuhkan; isi dipotong agar respons ringan.
    $rows = $db->fetchAll(
        "SELECT a.id, a.judul, LEFT(a.isi, " . PANJANG_CUPLIKAN . ") AS isi,
                (CHAR_LENGTH(a.isi) > " . PANJANG_CUPLIKAN . ") AS terpotong,
                k.nama AS kategori, a.status, a.tag
         FROM artikel a LEFT JOIN kategori k ON k.id = a.id_kategori
         WHERE a.judul LIKE ? ESCAPE '|'
         ORDER BY " . URUTAN[$urut] . "
         LIMIT ? OFFSET ?",
        [$like, $perPage, $offset]
    );

    $items = array_map(function ($r) {
        return [
            'id'        => (int)$r['id'],
            'judul'     => $r['judul'],
            'isi'       => $r['isi'],
            'terpotong' => (bool)(int)$r['terpotong'],
            'kategori'  => $r['kategori'],
            'status'    => $r['status'],
            'tag'       => $r['tag'] === '' ? [] : array_map('trim', explode(',', $r['tag'])),
        ];
    }, $rows);

    kirim(200, [
        'success'    => true,
        'data'       => $items,
        'pagination' => [
            'current_page' => $page,
            'per_page'     => $perPage,
            'total'        => $total,
            'total_pages'  => $totalPages,
        ],
    ]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    gagal(500, 'Terjadi kesalahan saat mengambil data.');
}
