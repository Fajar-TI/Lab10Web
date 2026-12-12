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
}
