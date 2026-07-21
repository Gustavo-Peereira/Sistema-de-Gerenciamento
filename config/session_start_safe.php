<?php
declare(strict_types=1);

/**
 * Path do cookie de sessão na raiz web do projeto (ex.: /PROJETOS/GerencialParoq/).
 * Deve ser o mesmo em auth/login.php, paginas em modules/ e APIs; senao o login some ao entrar no modulo.
 */
function gerencial_session_cookie_path(): string
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');

    if ($script !== '' && preg_match('#^(.+?)/(?:modules|auth|config|assets|database)/#', $script, $m)) {
        $cached = rtrim($m[1], '/') . '/';
        return $cached;
    }

    if ($script !== '' && preg_match('#^(.+)/auth/(?:login|unified_login)\.php$#', $script, $m)) {
        $cached = rtrim($m[1], '/') . '/';
        return $cached;
    }

    // PHP na raiz do projeto (index.php, health.php, etc.)
    if ($script !== '' && preg_match('#^(.+)/[^/]+\.php$#', $script, $m)) {
        $projectRoot = realpath(dirname(__DIR__));
        $scriptDir = realpath(dirname($_SERVER['SCRIPT_FILENAME'] ?? ''));
        if ($projectRoot && $scriptDir && $scriptDir === $projectRoot) {
            $cached = rtrim($m[1], '/') . '/';
            return $cached;
        }
    }

    $configDir = realpath(__DIR__);
    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    if ($configDir && $docRoot && strpos($configDir, $docRoot) === 0) {
        $rel = str_replace('\\', '/', substr($configDir, strlen($docRoot)));
        if (preg_match('#^/(.+)/config$#', $rel, $rm)) {
            $cached = '/' . $rm[1] . '/';
            return $cached;
        }
    }

    $cached = '/';
    return $cached;
}

/**
 * Inicia sessão com path do cookie alinhado à pasta do projeto (ex.: /PROJETOS/GerencialParoq/).
 */
function gerencial_session_start(): void
{
    if (session_status() !== PHP_SESSION_NONE) {
        return;
    }

    $path = gerencial_session_cookie_path();
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    // Array com samesite exige PHP 7.3+
    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => $path,
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    } else {
        session_set_cookie_params(0, $path, '', $secure, true);
    }

    session_start();
}
