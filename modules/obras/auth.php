<?php
/**
 * Autenticação local descontinuada — use auth/unified_login.php?module=obras
 */
require_once __DIR__ . '/includes/auth_guard.php';
ob_redirect_unified_login();
