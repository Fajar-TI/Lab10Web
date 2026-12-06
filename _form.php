<?php
function buatFormKategori($action, $submit)
{
    $form = new Form($action, $submit);
    $form->addField("nama", "Nama Kategori", "text", [], ["required" => true]);
    return $form;
}
