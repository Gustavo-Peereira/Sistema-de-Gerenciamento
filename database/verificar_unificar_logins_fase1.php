<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database_connection.php';
require_once __DIR__ . '/../config/unified_auth.php';

$pdo = getConnection();

echo 'unified_is_enabled: ' . (unified_is_enabled($pdo) ? 'yes' : 'no') . PHP_EOL;

$st = $pdo->query('
    SELECT u.id, u.email, GROUP_CONCAT(um.module_slug) AS mods, um.native_user_id
    FROM users u
    JOIN user_modulos um ON um.user_id = u.id AND um.is_active = 1
    WHERE u.email IS NOT NULL
    GROUP BY u.id
    LIMIT 5
');
foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
    echo 'user#' . $row['id'] . ' ' . $row['email'] . ' modules=' . $row['mods'] . PHP_EOL;
    $mods = unified_list_modules($pdo, (int) $row['id']);
    echo '  list_modules count=' . count($mods) . PHP_EOL;
}

$stLoja = $pdo->query('
    SELECT u.email, um.native_user_id
    FROM user_modulos um
    JOIN users u ON u.id = um.user_id
    WHERE um.module_slug = \'loja\' AND um.native_user_id IS NOT NULL
    LIMIT 1
');
$loja = $stLoja->fetch(PDO::FETCH_ASSOC);
if ($loja) {
    echo 'Loja FK check native_user_id=' . $loja['native_user_id'] . ' email=' . $loja['email'] . PHP_EOL;
    $chk = $pdo->prepare('SELECT id, email FROM loja_usuarios WHERE id = ?');
    $chk->execute([(int) $loja['native_user_id']]);
    $native = $chk->fetch(PDO::FETCH_ASSOC);
    echo '  loja_usuarios match: ' . ($native ? 'yes (' . $native['email'] . ')' : 'NO') . PHP_EOL;
}

echo "Validation script OK\n";
