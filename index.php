<?php
// Front controller: semua request masuk lewat file ini.
ob_start();
// Cookie session tidak bisa dibaca JavaScript dan tidak dikirim lintas situs.
session_set_cookie_params(["httponly" => true, "samesite" => "Lax"]);
session_start();

require_once __DIR__ . "/class/Database.php";
require_once __DIR__ . "/class/Form.php";
require_once __DIR__ . "/class/Auth.php";

$config = require __DIR__ . "/config.php";
define("BASE_URL", rtrim($config["base_url"], "/"));

// ---------- Fungsi bantu ----------
function e($v)
{
    return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8");
}

function flash($pesan, $tipe = "ok")
{
    $_SESSION["flash"] = ["pesan" => $pesan, "tipe" => $tipe];
}

function redirect($path)
{
    ob_clean();
    header("Location: " . BASE_URL . $path);
    exit;
}

// ---------- Routing ----------
$path = $_SERVER["PATH_INFO"] ?? "";
if ($path === "") { // cadangan jika PATH_INFO tidak tersedia
    $uri  = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);
    $path = preg_replace('#^' . preg_quote(BASE_URL, '#') . '(/index\.php)?#', '', $uri);
}
if (trim($path, "/") === "") $path = "/artikel/index";

$segments = array_values(array_filter(explode("/", trim($path, "/"))));
$module   = $segments[0] ?? "artikel";
$page     = $segments[1] ?? "index";

$routeKey = $module . "/" . $page;

// Whitelist route: hanya route terdaftar yang boleh dimuat.
$routes = [
    "artikel/index"   => __DIR__ . "/module/artikel/index.php",
    "artikel/tambah"  => __DIR__ . "/module/artikel/tambah.php",
    "artikel/ubah"    => __DIR__ . "/module/artikel/ubah.php",
    "artikel/hapus"   => __DIR__ . "/module/artikel/hapus.php",
    "kategori/index"  => __DIR__ . "/module/kategori/index.php",
    "kategori/tambah" => __DIR__ . "/module/kategori/tambah.php",
    "kategori/ubah"   => __DIR__ . "/module/kategori/ubah.php",
    "kategori/hapus"  => __DIR__ . "/module/kategori/hapus.php",
    "auth/register"   => __DIR__ . "/module/auth/register.php",
    "auth/login"      => __DIR__ . "/module/auth/login.php",
    "auth/logout"     => __DIR__ . "/module/auth/logout.php",
    "dashboard/index" => __DIR__ . "/module/dashboard/index.php",
    "profil/index"    => __DIR__ . "/module/profil/index.php",
    "admin/kelola"    => __DIR__ . "/module/admin/kelola.php",
];

// Route yang hanya boleh diakses setelah login.
$protectedRoutes = [
    "dashboard/index", "profil/index",
    "artikel/tambah", "artikel/ubah", "artikel/hapus",
    "kategori/tambah", "kategori/ubah", "kategori/hapus",
];
// Route yang hanya boleh diakses role tertentu.
$roleRoutes = [
    "admin/kelola" => "admin",
];

// Pemeriksaan akses di sisi server, dilakukan sebelum template menghasilkan output.
if (in_array($routeKey, $protectedRoutes, true)) {
    Auth::requireLogin();
}
if (isset($roleRoutes[$routeKey])) {
    Auth::requireRole($roleRoutes[$routeKey]);
}

include __DIR__ . "/template/header.php";

if (isset($_SESSION["flash"])) {
    $f = $_SESSION["flash"];
    unset($_SESSION["flash"]);
    echo '<div class="alert ' . e($f["tipe"]) . '">' . e($f["pesan"]) . '</div>';
}

if (isset($routes[$routeKey])) {
    try {
        require $routes[$routeKey];
    } catch (Throwable $ex) {
        error_log($ex->getMessage());
        echo '<div class="alert err">Terjadi kesalahan pada aplikasi.</div>';
    }
} else {
    http_response_code(404);
    echo "<h2>404 - Modul atau halaman tidak ditemukan</h2>";
    echo '<p><a href="' . BASE_URL . '/artikel/index">Kembali ke beranda</a></p>';
}

include __DIR__ . "/template/footer.php";
ob_end_flush();
