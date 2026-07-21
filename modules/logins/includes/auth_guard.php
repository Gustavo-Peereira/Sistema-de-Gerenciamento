<?php
/**
 * Autenticação Gerenciador de Logins — apenas login unificado (auth/unified_login.php?module=logins).
 */
declare(strict_types=1);

require_once __DIR__ . '/../../../config/paths.php';
require_once __DIR__ . '/../../../config/unified_auth.php';

function logins_unified_login_url(): string
{
    return gerencial_unified_login_href('logins');
}

function logins_redirect_unified_login(): void
{
    if (!headers_sent()) {
        header('Location: ' . logins_unified_login_url());
    }
    exit;
}

function logins_is_authenticated(): bool
{
    return isset($_SESSION['login_manager_authenticated'])
        && $_SESSION['login_manager_authenticated'] === true;
}

function logins_require_authenticated(PDO $pdo): void
{
    if (logins_is_authenticated()) {
        return;
    }

    if (unified_is_enabled($pdo)) {
        logins_redirect_unified_login();
    }
}
