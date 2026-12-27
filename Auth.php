<?php
/**
 * Class Auth: memusatkan pemeriksaan status login dan role.
 * Mengasumsikan session sudah dimulai oleh index.php.
 */
class Auth
{
    private static function base()
    {
        return defined("BASE_URL") ? BASE_URL : "";
    }

    public static function check()
    {
        return isset($_SESSION["user"]);
    }

    public static function user()
    {
        return $_SESSION["user"] ?? null;
    }

    public static function requireLogin()
    {
        if (!self::check()) {
            if (ob_get_level() > 0) ob_clean();
            header("Location: " . self::base() . "/auth/login");
            exit;
        }
    }

    public static function requireRole($role)
    {
        self::requireLogin();
        if (($_SESSION["user"]["role"] ?? "") !== $role) {
            if (ob_get_level() > 0) ob_clean();
            http_response_code(403);
            exit("403 - Anda tidak memiliki hak akses.");
        }
    }

    // ---------- Praktikum 12: token CSRF untuk request tulis lewat API ----------
    public static function csrfToken()
    {
        if (empty($_SESSION["csrf_token"])) {
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
        }
        return $_SESSION["csrf_token"];
    }

    public static function verifyCsrf($token)
    {
        $asli = $_SESSION["csrf_token"] ?? "";
        return $asli !== "" && is_string($token) && hash_equals($asli, $token);
    }

    // ---------- Praktikum 13: CSRF untuk form web ----------
    /** Input hidden berisi token CSRF untuk disisipkan ke form POST. */
    public static function csrfField()
    {
        return '<input type="hidden" name="csrf_token" value="'
            . htmlspecialchars(self::csrfToken(), ENT_QUOTES, "UTF-8") . '">';
    }

    /** true jika request POST membawa token CSRF yang cocok dengan session. */
    public static function csrfOk()
    {
        return self::verifyCsrf($_POST["csrf_token"] ?? "");
    }
}
