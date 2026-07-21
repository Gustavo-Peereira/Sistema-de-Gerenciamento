<?php
/**
 * Aplica os perfis padrão Bazar nas tabelas bazar_grupos / bazar_grupos_permissoes por NOME do grupo
 * (compatível mesmo se IDs forem diferentes de 2–4).
 *
 * Uso: modules/bazar/database/seed_perfis_padrao_bazar.php via navegador ou CLI php.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../../config/database_connection.php';

$mensagens = [];

try {
    $pdo = DatabaseConnection::getInstance()->getConnection();

    $nomes_grupos = ['Administrador', 'Atendente', 'Gerente', 'Caixa'];
    foreach ($nomes_grupos as $nome) {
        $ins = $pdo->prepare('INSERT IGNORE INTO bazar_grupos (nome) VALUES (?)');
        $ins->execute([$nome]);
    }

    $map = [];
    $st = $pdo->query("SELECT id, nome FROM bazar_grupos WHERE nome IN ('Administrador','Atendente','Gerente','Caixa')");
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $map[$row['nome']] = (int) $row['id'];
    }

    /**
     * @param string[] $nomes_permissao
     */
    $vincular = function (PDO $pdo, int $grupoId, string $rotulo, array $nomes_permissao) use (&$mensagens): void {
        $placeholders = implode(',', array_fill(0, count($nomes_permissao), '?'));
        $sql = "INSERT IGNORE INTO bazar_grupos_permissoes (grupo_id, permissao_id)
                SELECT ?, id FROM bazar_permissoes WHERE nome IN ($placeholders)";
        $stmt = $pdo->prepare($sql);
        $params = array_merge([$grupoId], $nomes_permissao);
        $stmt->execute($params);
        $mensagens[] = sprintf('%s (id %d): %s', $rotulo, $grupoId, implode(', ', $nomes_permissao));
    };

    /** @var int $allCount */
    $allCount = (int) $pdo->query('SELECT COUNT(*) FROM bazar_permissoes')->fetchColumn();

    if (!empty($map['Administrador'])) {
        $gid = $map['Administrador'];
        $pdo->prepare('INSERT IGNORE INTO bazar_grupos_permissoes (grupo_id, permissao_id) SELECT ?, id FROM bazar_permissoes')
            ->execute([$gid]);
        $mensagens[] = "Administrador (id {$gid}): todas as permissões ({$allCount}).";
    }

    if (!empty($map['Atendente'])) {
        $vincular($pdo, $map['Atendente'], 'Atendente', [
            'vendas_mobile',
            'api_finalizar_venda',
            'api_processar_venda',
            'visualizar_caixa',
        ]);
    }

    if (!empty($map['Caixa'])) {
        $vincular($pdo, $map['Caixa'], 'Caixa', [
            'vendas_mobile',
            'api_finalizar_venda',
            'api_processar_venda',
            'visualizar_caixa',
            'abrir_caixa',
            'fechar_caixa',
            'gerenciar_caixas',
            'visualizar_dashboard',
        ]);
    }

    if (!empty($map['Gerente'])) {
        $exclude = ['gerenciar_grupos', 'gerenciar_permissoes', 'gerenciar_usuarios'];
        $ph = implode(',', array_fill(0, count($exclude), '?'));
        $sql = "INSERT IGNORE INTO bazar_grupos_permissoes (grupo_id, permissao_id)
                SELECT ?, id FROM bazar_permissoes WHERE nome NOT IN ($ph)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_merge([$map['Gerente']], $exclude));
        $mensagens[] = 'Gerente (id ' . $map['Gerente'] . '): todas as permissões exceto grupo/permissões/usuários.';
    }

    $mensagens[] = 'OK. INSERT IGNORE só adiciona o que faltava; não remove vínculos existentes.';
} catch (Throwable $e) {
    $mensagens[] = 'Erro: ' . $e->getMessage();
}

if (PHP_SAPI === 'cli') {
    echo implode("\n", $mensagens) . "\n";
    exit(0);
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head><meta charset="UTF-8"><title>Bazar — perfis padrão</title></head>
<body style="font-family:system-ui;max-width:720px;margin:40px auto;padding:0 20px;">
<h1>Bazar Paroquial — perfis de grupo (seed)</h1>
<ul><?php foreach ($mensagens as $m): ?>
    <li><?= htmlspecialchars($m, ENT_QUOTES, 'UTF-8') ?></li>
<?php endforeach; ?></ul>
<p><a href="../usuarios_lista.php">Usuários</a> · <a href="../login.php">Login</a> · <a href="criar_admin.php">Criar admin</a></p>
</body>
</html>
