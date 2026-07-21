<?php
/**
 * Conexão de banco de dados do módulo Café.
 * Usa a conexão centralizada do projeto (config/database_connection.php + .env).
 */

require_once __DIR__ . '/../../../config/database_connection.php';

/**
 * Classe Database para compatibilidade com código existente do módulo.
 */
class Database {
    private $conn;

    public function getConnection() {
        if ($this->conn === null) {
            $this->conn = DatabaseConnection::getInstance()->getConnection();
        }
        return $this->conn;
    }
}

