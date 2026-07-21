<?php
/**
 * Constantes de banco de dados a partir de variáveis de ambiente.
 * Fallback local XAMPP apenas quando env não está definido.
 */
require_once __DIR__ . '/load_env.php';

if (!defined('DB_HOST')) {
    define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
    define('DB_NAME', getenv('DB_NAME') ?: 'gerencialparoq');
    define('DB_USER', getenv('DB_USER') ?: 'root');
    $dbPass = getenv('DB_PASS');
    define('DB_PASS', $dbPass !== false ? $dbPass : '');
    define('DB_CHARSET', getenv('DB_CHARSET') ?: 'utf8mb4');
}
