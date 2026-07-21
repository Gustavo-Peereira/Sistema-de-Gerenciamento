<?php
/**
 * Cria grupos alinhados ao doc SP Store §12 e vincula permissões.
 * Execute após criar_permissoes.php. Idempotente (INSERT IGNORE).
 *
 * URL: .../modules/loja/database/seed_grupos_perfis_sp_store.php
 */
require_once __DIR__ . '/../../../config/database_connection.php';
require_once __DIR__ . '/../includes/loja_roles_sp_store.php';

$pdo = DatabaseConnection::getInstance()->getConnection();
$log = [];

try {
    foreach (array_keys(LOJA_SP_STORE_ROLE_PERMISSIONS) as $nomeGrupo) {
        $pdo->prepare('INSERT IGNORE INTO loja_grupos (nome) VALUES (?)')->execute([$nomeGrupo]);
        $log[] = ['ok', 'Grupo garantido: ' . $nomeGrupo];
    }

    $stmtGid = $pdo->prepare('SELECT id FROM loja_grupos WHERE nome = ? LIMIT 1');
    $stmtPid = $pdo->prepare('SELECT id FROM loja_permissoes WHERE nome = ? LIMIT 1');
    $stmtLink = $pdo->prepare('INSERT IGNORE INTO loja_grupos_permissoes (grupo_id, permissao_id) VALUES (?, ?)');

    foreach (LOJA_SP_STORE_ROLE_PERMISSIONS as $grupoNome => $permissoes) {
        $stmtGid->execute([$grupoNome]);
        $gid = $stmtGid->fetchColumn();
        if (!$gid) {
            $log[] = ['erro', 'Grupo não encontrado: ' . $grupoNome];
            continue;
        }
        $v = 0;
        foreach ($permissoes as $permNome) {
            $stmtPid->execute([$permNome]);
            $pid = $stmtPid->fetchColumn();
            if (!$pid) {
                $log[] = ['aviso', 'Permissão inexistente (execute criar_permissoes.php): ' . $permNome];
                continue;
            }
            $stmtLink->execute([(int) $gid, (int) $pid]);
            $v++;
        }
        $log[] = ['ok', 'Vínculos processados para ' . $grupoNome . ' (' . $v . ' permissões)'];
    }
} catch (Exception $e) {
    $log[] = ['erro', $e->getMessage()];
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head><meta charset="UTF-8"><title>Seed perfis SP Store</title></head>
<body style="font-family:system-ui;max-width:720px;margin:2rem auto;">
<h1>São Pedro Store — Perfis SP Store</h1>
<ul>
<?php foreach ($log as [$t, $msg]): ?>
    <li style="color:<?= $t === 'erro' ? '#b00' : ($t === 'aviso' ? '#856404' : '#166534') ?>"><?= htmlspecialchars($msg) ?></li>
<?php endforeach; ?>
</ul>
<p><a href="../login.php">Voltar ao módulo</a></p>
</body>
</html>
