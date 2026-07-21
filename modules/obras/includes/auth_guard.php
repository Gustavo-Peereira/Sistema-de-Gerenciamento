<?php
/**
 * Autenticação Obras — apenas login unificado (auth/unified_login.php?module=obras).
 */
declare(strict_types=1);

require_once __DIR__ . '/../../../config/paths.php';

function ob_unified_login_url(): string
{
    return gerencial_unified_login_href('obras');
}

function ob_redirect_unified_login(): void
{
    if (!headers_sent()) {
        header('Location: ' . ob_unified_login_url());
    }
    exit;
}

function ob_require_login(): void
{
    if (!isset($_SESSION['user_id'])) {
        gerencial_redirecionar_login_modulo('obras');
    }
}
