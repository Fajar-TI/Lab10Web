<h2>Ubah Artikel</h2>
<?php
require_once __DIR__ . "/_form.php";

$db  = new Database();
$id  = (int)($_GET["id"] ?? 0);
$row = $db->getById("artikel", $id);

if (!$row) {
    http_response_code(404);
    echo "<p>Artikel tidak ditemukan.</p>";
    return;
}

$form = buatFormArtikel($db, BASE_URL . "/artikel/ubah?id=" . $id, "Simpan Perubahan");
$form->setValues([
    "judul"       => $row["judul"],
    "id_kategori" => $row["id_kategori"],
    "status"      => $row["status"],
    "tag"         => $row["tag"] === "" ? [] : array_map("trim", explode(",", $row["tag"])),
    "isi"         => $row["isi"],
]);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    [$data, $errors] = validasiArtikel($form, $db);
    if (!$errors) {
        $db->update("artikel", $id, dataUntukSimpan($data));
        flash("Artikel berhasil diubah.");
        redirect("/artikel/index");
    }
    $form->setValues($data);
    $form->setErrors($errors);
}
$form->displayForm();
