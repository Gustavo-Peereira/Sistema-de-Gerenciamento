<?php
/**
 * Conexão de banco de dados do módulo Café.
 * Usa a conexão centralizada do projeto (config/database_connection.php + .env).
 */

require_once __DIR__ . '/../../../config/database_connection.php';

try {
    $pdo = DatabaseConnection::getInstance()->getConnection();
} catch (Exception $e) {
    die("Erro na conexão: " . $e->getMessage());
}
