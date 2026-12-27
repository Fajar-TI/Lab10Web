<?php
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo "<p>Metode tidak diizinkan.</p>";
    return;
}
if (!Auth::csrfOk()) {
    http_response_code(403);
    echo '<div class="alert err">Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.</div>';
    return;
}
$db = new Database();
$db->delete("kategori", (int)($_POST["id"] ?? 0));
flash("Kategori berhasil dihapus.");
redirect("/kategori/index");
