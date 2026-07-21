<?php
/**
 * Carrega variáveis do arquivo .env na raiz (somente se ausentes no ambiente do servidor).
 */
(function () {
    $envFile = dirname(__DIR__) . '/.env';
    if (!is_readable($envFile)) {
        return;
    }

    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') {
            continue;
        }
        if (strpos($line, '=') === false) {
            continue;
        }

        [$name, $value] = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);

        if ($name === '' || getenv($name) !== false) {
            continue;
        }

        // Valores sem aspas: # inicia comentario apenas se houver espaco antes (padrao .env)
        if (
            (strlen($value) < 2 || ($value[0] !== '"' && $value[0] !== "'"))
            && ($hashPos = strpos($value, ' #')) !== false
        ) {
            $value = rtrim(substr($value, 0, $hashPos));
        }

        if (
            (strlen($value) >= 2 && $value[0] === '"' && substr($value, -1) === '"') ||
            (strlen($value) >= 2 && $value[0] === "'" && substr($value, -1) === "'")
        ) {
            $value = substr($value, 1, -1);
        }

        putenv("{$name}={$value}");
        $_ENV[$name] = $value;
    }
})();
