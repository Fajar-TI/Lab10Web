<h2>Tambah Artikel</h2>
<?php
require_once __DIR__ . "/_form.php";

$db   = new Database();
$form = buatFormArtikel($db, BASE_URL . "/artikel/tambah", "Simpan Artikel");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    [$data, $errors] = validasiArtikel($form, $db);
    if (!$errors) {
        if ($db->insert("artikel", dataUntukSimpan($data))) {
            flash("Artikel berhasil ditambahkan.");
            redirect("/artikel/index");
        }
        echo '<div class="alert err">Artikel gagal disimpan.</div>';
    }
    // Data input dipertahankan saat terjadi kesalahan.
    $form->setValues($data);
    $form->setErrors($errors);
}
$form->displayForm();
