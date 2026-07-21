<?php
/**
 * Login local descontinuado — redireciona para o login unificado do Gerencial Paroq.
 */
require_once __DIR__ . '/../../config/session_start_safe.php';
gerencial_session_start();

require_once __DIR__ . '/includes/auth_guard.php';
logins_redirect_unified_login();
