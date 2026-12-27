<?php
function buatFormKategori($action, $submit)
{
    $form = new Form($action, $submit);
    $form->addField("nama", "Nama Kategori", "text", [], ["required" => true]);
    $form->addField("csrf_token", "", "hidden", [], ["default" => Auth::csrfToken()]);
    return $form;
}
