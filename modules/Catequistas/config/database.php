<?php
/**
 * Conexão do módulo Catequistas com o banco central do projeto + prefixo de tabelas ctq_
 */
$__ctqRoot = dirname(__DIR__, 3);
require_once $__ctqRoot . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database_connection.php';

if (!defined('CTQ_TABLE_PREFIX')) {
    define('CTQ_TABLE_PREFIX', 'ctq_');
}

/**
 * Retorna o nome físico da tabela com prefixo ctq_
 * (@param string $name Nome lógico sem prefixo; se já vier com ctq_, não duplica.)
 */
function ctq_t(string $name): string
{
    $name = trim($name);
    if ($name === '') {
        throw new InvalidArgumentException('Nome de tabela vazio');
    }
    $p = CTQ_TABLE_PREFIX;
    if (strpos($name, $p) === 0) {
        return $name;
    }
    return $p . $name;
}

/**
 * Mantido por compatibilidade com controladores antigos ("new Database()").
 */
class Database
{
    public function getConnection(): PDO
    {
        return getConnection();
    }
}
