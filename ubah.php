<h2>Ubah Kategori</h2>
<?php
require_once __DIR__ . "/_form.php";

$db  = new Database();
$id  = (int)($_GET["id"] ?? 0);
$row = $db->getById("kategori", $id);

if (!$row) {
    http_response_code(404);
    echo "<p>Kategori tidak ditemukan.</p>";
    return;
}

$form = buatFormKategori(BASE_URL . "/kategori/ubah?id=" . $id, "Simpan Perubahan");
$form->setValues(["nama" => $row["nama"]]);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!Auth::csrfOk()) {
        http_response_code(403);
        echo '<div class="alert err">Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.</div>';
        $form->displayForm();
        return;
    }
    $data   = ["nama" => trim($_POST["nama"] ?? "")];
    $errors = $form->validate($data);
    if (!$errors) {
        $db->update("kategori", $id, $data);
        flash("Kategori berhasil diubah.");
        redirect("/kategori/index");
    }
    $form->setValues($data);
    $form->setErrors($errors);
}
$form->displayForm();
