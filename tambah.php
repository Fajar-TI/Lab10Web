<h2>Tambah Kategori</h2>
<?php
require_once __DIR__ . "/_form.php";

$db   = new Database();
$form = buatFormKategori(BASE_URL . "/kategori/tambah", "Simpan Kategori");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $data   = ["nama" => trim($_POST["nama"] ?? "")];
    $errors = $form->validate($data);
    if (!$errors) {
        $db->insert("kategori", $data);
        flash("Kategori berhasil ditambahkan.");
        redirect("/kategori/index");
    }
    $form->setValues($data);
    $form->setErrors($errors);
}
$form->displayForm();
