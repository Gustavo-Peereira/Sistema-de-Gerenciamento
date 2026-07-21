<?php
declare(strict_types=1);

/**
 * Bootstrap web: desliga exibicao de erros e registra fatais no log.
 */
ini_set('display_errors', '0');
ini_set('log_errors', '1');

register_shutdown_function(static function (): void {
    $err = error_get_last();
    if (!$err || !in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        return;
    }

    error_log('[GerencialParoq] Fatal: ' . $err['message'] . ' in ' . $err['file'] . ':' . $err['line']);

    if (headers_sent()) {
        return;
    }

    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><title>Erro</title></head><body>';
    echo '<h1>Erro interno do servidor</h1>';
    echo '<p>Verifique <code>health.php</code>, o arquivo <code>.env</code> e os logs do PHP/Apache.</p>';
    echo '</body></html>';
});
