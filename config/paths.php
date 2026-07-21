<?php
declare(strict_types=1);

require_once __DIR__ . '/session_start_safe.php';

/**
 * Raiz web do projeto com barra final (ex.: /PROJETOS/GerencialParoq/).
 */
function gerencial_project_web_root(): string
{
    return gerencial_session_cookie_path();
}

/**
 * URL absoluta (path) do login nativo do módulo ou module_login.html para os demais.
 */
function gerencial_module_login_href(string $portalSlug): string
{
    require_once __DIR__ . '/module_accounts.php';

    $portalSlug = trim($portalSlug);
    $unified = gerencial_portal_slug_to_unified($portalSlug);
    if ($unified !== null) {
        return gerencial_unified_login_href($portalSlug);
    }

    return gerencial_project_web_root() . 'module_login.html?module=' . rawurlencode($portalSlug);
}

function gerencial_unified_login_href(?string $portalSlug = null): string
{
    $base = gerencial_project_web_root() . 'auth/unified_login.php';
    if ($portalSlug === null || $portalSlug === '') {
        return $base;
    }

    return $base . '?module=' . rawurlencode($portalSlug);
}

/**
 * Redireciona para o login do módulo (HTML) ou responde JSON 401 em chamadas de API.
 */
function gerencial_redirecionar_login_modulo(string $portalSlug): void
{
    $url = gerencial_module_login_href($portalSlug);
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $isApi = (bool) preg_match('#/modules/[^/]+/api/#', $script);
    $wantsJson = $isApi
        || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string) $_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
        || (isset($_SERVER['HTTP_ACCEPT']) && stripos((string) $_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

    if ($wantsJson) {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(401);
        }
        echo json_encode([
            'success' => false,
            'message' => 'Sessão expirada. Faça login novamente.',
            'redirect' => $url,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!headers_sent()) {
        header('Location: ' . $url);
    }
    exit;
}

/**
 * Caminho relativo até dashboard.html na raiz deste projeto.
 * Funciona em qualquer profundidade (modules/*, projetos-modulos/*, auth/, etc.).
 */
function gerencial_dashboard_href(): string
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $projetoRaiz = realpath(dirname(__DIR__));
    if ($projetoRaiz === false) {
        $cached = '../../dashboard.html';
        return $cached;
    }

    $scriptPath = $_SERVER['SCRIPT_FILENAME'] ?? '';
    $resolved = $scriptPath !== '' ? realpath(dirname($scriptPath)) : false;
    $scriptDir = $resolved !== false ? $resolved : dirname($scriptPath);

    if ($scriptDir === '' || strpos($scriptDir, $projetoRaiz) !== 0) {
        $cached = '../../dashboard.html';
        return $cached;
    }

    $sub = substr($scriptDir, strlen($projetoRaiz));
    $sub = str_replace('\\', '/', $sub);
    $sub = trim($sub, '/');
    $niveis = $sub === '' ? 0 : substr_count($sub, '/') + 1;
    $cached = str_repeat('../', $niveis) . 'dashboard.html';
    return $cached;
}
