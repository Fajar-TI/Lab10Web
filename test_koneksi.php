<?php
// Latihan 3 - uji koneksi dan operasi class Database
require_once __DIR__ . '/../class/Database.php';

try {
    $db = new Database();
    echo "<p>Koneksi database berhasil.</p>";

    // Insert (prepared statement) - email unik agar tidak bentrok saat dijalankan ulang
    $email = "uji" . time() . "@contoh.com";
    echo "<p>Insert: " . ($db->insertUser("Uji O'Brien", $email) ? "berhasil" : "gagal") . "</p>";

    // Baca seluruh data
    echo "<h3>Data users</h3><ul>";
    foreach ($db->getAllUsers() as $u) {
        echo "<li>" . htmlspecialchars($u["id"] . " - " . $u["nama"] . " - " . $u["email"]) . "</li>";
    }
    echo "</ul>";

    // Hapus data pertama (opsional): $db->deleteUser(1);
} catch (Throwable $e) {
    error_log($e->getMessage());
    echo "Terjadi kesalahan: " . htmlspecialchars($e->getMessage());
}
