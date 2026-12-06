<?php
// Helper form artikel: dipakai bersama oleh halaman tambah dan ubah.
function daftarKategori(Database $db)
{
    $kat = [];
    foreach ($db->get("kategori") as $k) $kat[$k["id"]] = $k["nama"];
    return $kat;
}

function buatFormArtikel(Database $db, $action, $submit)
{
    $kat  = daftarKategori($db);
    $form = new Form($action, $submit);
    $form->addField("judul", "Judul", "text", [], ["required" => true, "placeholder" => "Judul artikel"]);
    $form->addField("id_kategori", "Kategori", "select", ["" => "-- Pilih kategori --"] + $kat, ["required" => true]);
    $form->addField("status", "Status", "radio", ["draft" => "Draft", "publish" => "Publish"], ["required" => true, "default" => "draft"]);
    $form->addField("tag", "Tag", "checkbox", ["PHP" => "PHP", "MySQL" => "MySQL", "OOP" => "OOP", "Web" => "Web"]);
    $form->addField("isi", "Isi", "textarea", [], ["required" => true]);
    return $form;
}

/** Mengambil dan memvalidasi data POST. Mengembalikan [$data, $errors]. */
function validasiArtikel(Form $form, Database $db)
{
    $tagBoleh = ["PHP", "MySQL", "OOP", "Web"];
    $data = [
        "judul"       => trim($_POST["judul"] ?? ""),
        "id_kategori" => trim($_POST["id_kategori"] ?? ""),
        "status"      => $_POST["status"] ?? "",
        "tag"         => array_values(array_intersect((array)($_POST["tag"] ?? []), $tagBoleh)),
        "isi"         => trim($_POST["isi"] ?? ""),
    ];
    $errors = $form->validate($data);
    if (!isset($errors["status"]) && !in_array($data["status"], ["draft", "publish"], true)) {
        $errors["status"] = "Status tidak valid.";
    }
    if (!isset($errors["id_kategori"]) && !array_key_exists($data["id_kategori"], daftarKategori($db))) {
        $errors["id_kategori"] = "Kategori tidak valid.";
    }
    return [$data, $errors];
}

function dataUntukSimpan(array $data)
{
    return [
        "judul"       => $data["judul"],
        "isi"         => $data["isi"],
        "id_kategori" => (int)$data["id_kategori"],
        "status"      => $data["status"],
        "tag"         => implode(", ", $data["tag"]),
    ];
}
