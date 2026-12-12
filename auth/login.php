<h2>Login</h2>
<?php
if (Auth::check()) redirect("/dashboard/index");

$form = new Form(BASE_URL . "/auth/login", "Login");
$form->addField("email", "Email", "email", [], ["required" => true]);
$form->addField("password", "Password", "password", [], ["required" => true]);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email    = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    try {
        $db   = new Database();
        $user = $db->findUserByEmail($email);

        // Hash tiruan menjaga waktu proses relatif sama walau email tidak terdaftar.
        $hash = $user["password_hash"] ?? '$2y$10$shHq5I5oSrtgK/JzsHTXhOtKTJOoIEf4PJSN2sUwofc.5FfRfV43S';

        if (password_verify($password, $hash) && $user) {
            session_regenerate_id(true);
            // Hanya data non-sensitif yang disimpan di session (tanpa password/hash).
            $_SESSION["user"] = [
                "id"    => (int)$user["id"],
                "nama"  => $user["nama"],
                "email" => $user["email"],
                "role"  => $user["role"],
            ];
            redirect("/dashboard/index");
        }
        // Pesan umum: tidak membocorkan apakah email terdaftar.
        echo '<div class="alert err">Email atau password tidak sesuai.</div>';
    } catch (Throwable $e) {
        error_log($e->getMessage());
        echo '<div class="alert err">Terjadi kesalahan saat login.</div>';
    }
    $form->setValues(["email" => $email]);
}
$form->displayForm();
?>
<p><a href="<?= BASE_URL ?>/auth/register">Belum punya akun? Registrasi</a></p>
