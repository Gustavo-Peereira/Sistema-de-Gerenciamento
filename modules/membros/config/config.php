<?php
/**
 * Configuração de Ambiente - Módulo Membros
 *
 * Credenciais de banco reutilizam a fonte central do projeto (variáveis de ambiente).
 */
require_once dirname(__DIR__, 3) . '/config/db_env.php';

// Configurações de sessão
define('SESSION_TIMEOUT', 3600); // 1 hora em segundos

// Configurações de segurança
define('PASSWORD_MIN_LENGTH', 4);
define('USERNAME_MIN_LENGTH', 3);
