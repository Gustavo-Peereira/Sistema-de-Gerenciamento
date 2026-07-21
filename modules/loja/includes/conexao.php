<?php
/**
 * Conexão do módulo São Pedro Store
 * Usa a conexão centralizada do projeto principal.
 */
require_once __DIR__ . '/../../../config/database_connection.php';

try {
    $pdo = DatabaseConnection::getInstance()->getConnection();
} catch(Exception $e) {
    die("Erro na conexão: " . $e->getMessage());
}
