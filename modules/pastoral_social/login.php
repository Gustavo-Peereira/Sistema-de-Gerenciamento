<?php
/**
 * Login local descontinuado — redireciona para o login unificado do Gerencial Paroq.
 */
require_once __DIR__ . '/includes/auth_guard.php';
ps_redirect_unified_login();
