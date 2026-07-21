<?php
/**
 * Autenticação Pastoral Social — apenas login unificado (auth/unified_login.php?module=pastoral-social).
 */
declare(strict_types=1);

require_once __DIR__ . '/../../../config/paths.php';

function ps_unified_login_url(): string
{
    return gerencial_unified_login_href('pastoral-social');
}

function ps_redirect_unified_login(): void
{
    if (!headers_sent()) {
        header('Location: ' . ps_unified_login_url());
    }
    exit;
}

function ps_require_login(): void
{
    if (!isset($_SESSION['user_id'])) {
        gerencial_redirecionar_login_modulo('pastoral-social');
    }
}
