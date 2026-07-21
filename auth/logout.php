<?php
/**
 * Encerra apenas dados legados do login central (se existirem),
 * sem afetar sessões dos módulos (module_*).
 */
session_start();
foreach (['logged_in', 'login_time', 'user_id', 'username'] as $key) {
    unset($_SESSION[$key]);
}
header('Location: ../dashboard.html');
exit;
