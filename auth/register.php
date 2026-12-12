<h2>Registrasi Pengguna</h2>
<?php
// Pengguna yang sudah login tidak perlu registrasi.
if (Auth::check()) redirect("/dashboard/index");

$form = new Form(BASE_URL . "/auth/register", "Daftar");
$form->addField("nama", "Nama", "text", [], ["required" => true]);
$form->addField("email", "Email", "email", [], ["required" => true]);
$form->addField("password", "Password", "password", [], ["required" => true, "placeholder" => "Minimal 8 karakter"]);
$form->addField("konfirmasi", "Konfirmasi Password", "password", [], ["required" => true]);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Role TIDAK dibaca dari input pengguna; registrasi publik selalu menjadi "user".
    $data = [
        "nama"       => trim($_POST["nama"] ?? ""),
        "email"      => trim($_POST["email"] ?? ""),
        "password"   => $_POST["password"] ?? "",
        "konfirmasi" => $_POST["konfirmasi"] ?? "",
    ];
    $errors = $form->validate($data);

    if (!isset($errors["password"]) && strlen($data["password"]) < 8) {
        $errors["password"] = "Password minimal 8 karakter.";
    }
    if (!isset($errors["konfirmasi"]) && $data["password"] !== $data["konfirmasi"]) {
        $errors["konfirmasi"] = "Konfirmasi password tidak sama.";
    }

    if (!$errors) {
        try {
            $db = new Database();
            if ($db->findUserByEmail($data["email"])) {
                $errors["email"] = "Email sudah terdaftar.";
            } else {
                $hash = password_hash($data["password"], PASSWORD_DEFAULT);
                if ($db->registerUser($data["nama"], $data["email"], $hash)) {
                    flash("Registrasi berhasil. Silakan login.");
                    redirect("/auth/login");
                }
                echo '<div class="alert err">Registrasi gagal.</div>';
            }
        } catch (Throwable $e) {
            error_log($e->getMessage());
            echo '<div class="alert err">Terjadi kesalahan pada proses registrasi.</div>';
        }
    }
    // Password tidak diisi ulang oleh class Form.
    $form->setValues(["nama" => $data["nama"], "email" => $data["email"]]);
    $form->setErrors($errors);
}
$form->displayForm();
?>
<p><a href="<?= BASE_URL ?>/auth/login">Sudah punya akun? Login</a></p>
