<?php
class SecretariaPermissions {
    public static function isAuthenticated(): bool {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return isset($_SESSION['module_logged_in']) &&
            $_SESSION['module_logged_in'] === true &&
            ($_SESSION['module_access'] ?? '') === 'secretaria';
    }

    public static function requireAccess(): void {
        if (!self::isAuthenticated()) {
            Response::error('Não autorizado', 401);
        }

        if (isset($_SESSION['module_login_time']) && (time() - (int)$_SESSION['module_login_time'] > 7200)) {
            session_unset();
            session_destroy();
            Response::error('Sessão expirada', 401);
        }
    }

    public static function canManage(): bool {
        return self::isAuthenticated();
    }
}
?>
