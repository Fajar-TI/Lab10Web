<?php
// Halaman penerima POST untuk form_input.php
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: form_input.php");
    exit;
}
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8"); }
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Data Diterima</title></head>
<body>
<h2>Data yang Dikirim</h2>
<table border="1" cellpadding="6">
<?php foreach ($_POST as $kunci => $nilai): ?>
    <tr>
        <td><?= h($kunci) ?></td>
        <td>
            <?php
            if ($kunci === "pass") echo str_repeat("*", 8) . " (disembunyikan)";
            elseif (is_array($nilai)) echo h(implode(", ", $nilai));
            else echo nl2br(h($nilai));
            ?>
        </td>
    </tr>
<?php endforeach; ?>
</table>
<p><a href="form_input.php">Kembali</a></p>
</body>
</html>
