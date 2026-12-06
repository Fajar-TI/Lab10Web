<?php
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo "<p>Metode tidak diizinkan.</p>";
    return;
}
$db = new Database();
$db->delete("kategori", (int)($_POST["id"] ?? 0));
flash("Kategori berhasil dihapus.");
redirect("/kategori/index");
