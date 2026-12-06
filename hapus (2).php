<?php
// Hapus hanya lewat POST agar tidak terpicu oleh link/crawler.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo "<p>Metode tidak diizinkan.</p>";
    return;
}
$db = new Database();
$db->delete("artikel", (int)($_POST["id"] ?? 0));
flash("Artikel berhasil dihapus.");
redirect("/artikel/index");
