<?php
/**
 * Script para criar o usuário administrador padrão.
 * Execute APÓS criar_tabelas.php.
 * URL: http://localhost/PROJETOS/GerencialParoq/modules/loja/database/criar_admin.php
 */

require_once __DIR__ . '/../../../config/database_connection.php';

$pdo = DatabaseConnection::getInstance()->getConnection();

$result = [];

try {
    $pdo->beginTransaction();

    $stmt = $pdo->query("SELECT COUNT(*) FROM loja_grupos WHERE nome = 'Administrador'");
    if ($stmt->fetchColumn() == 0) {
        $pdo->exec("INSERT INTO loja_grupos (nome) VALUES ('Administrador')");
        $grupo_id = $pdo->lastInsertId();
        $result[] = ['ok', 'Grupo "Administrador" criado (id=' . $grupo_id . ')'];
    } else {
        $grupo_id = $pdo->query("SELECT id FROM loja_grupos WHERE nome = 'Administrador' LIMIT 1")->fetchColumn();
        $result[] = ['info', 'Grupo "Administrador" já existe (id=' . $grupo_id . ')'];
    }

    $email = 'admin@saopedrostore.local';
    $stmt  = $pdo->prepare("SELECT COUNT(*) FROM loja_usuarios WHERE email = ?");
    $stmt->execute([$email]);

    if ($stmt->fetchColumn() == 0) {
        $senha = password_hash('admin@123', PASSWORD_DEFAULT);
        $pdo->prepare("INSERT INTO loja_usuarios (nome, email, senha, grupo_id, ativo) VALUES (?, ?, ?, ?, 1)")
            ->execute(['Administrador', $email, $senha, $grupo_id]);
        $result[] = ['ok', 'Usuário admin criado: ' . $email . ' / senha: admin@123'];
    } else {
        $pdo->prepare("UPDATE loja_usuarios SET grupo_id = COALESCE(NULLIF(grupo_id, 0), ?) WHERE email = ?")
            ->execute([$grupo_id, $email]);
        $result[] = ['info', 'Usuário ' . $email . ' já existe. Grupo Administrador garantido se estava vazio.']; 
    }

    $stmt = $pdo->query("SELECT COUNT(*) FROM loja_pessoas");
    if ($stmt->fetchColumn() == 0) {
        $pdo->exec("INSERT INTO loja_pessoas (nome, cpf) VALUES ('Default', '00000000000')");
        $pessoa_id = $pdo->lastInsertId();
        $pdo->prepare("INSERT INTO loja_saldos_cartao (id_pessoa, saldo) VALUES (?, 0.00)")->execute([$pessoa_id]);
        $result[] = ['ok', 'Pessoa padrão criada (id=' . $pessoa_id . ')'];
    } else {
        $result[] = ['info', 'Pessoas já existem, ignorando criação da pessoa padrão.'];
    }

    $pdo->commit();

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $result[] = ['erro', $e->getMessage()];
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Criar Admin - São Pedro Store</title>
    <style>
        body { font-family:system-ui,sans-serif; max-width:700px; margin:40px auto; padding:0 20px; }
        h1  { color:#1B2A4A; }
        .ok   { color:#28a745; }
        .info { color:#0d6efd; }
        .erro { color:#dc3545; }
        li { margin: 6px 0; }
    </style>
</head>
<body>
<h1>👤 São Pedro Store — Criar Admin</h1>
<ul>
<?php foreach ($result as [$tipo, $msg]): ?>
    <li class="<?= $tipo ?>">
        <?= $tipo === 'ok' ? '✅' : ($tipo === 'erro' ? '❌' : 'ℹ️') ?>
        <?= htmlspecialchars($msg) ?>
    </li>
<?php endforeach; ?>
</ul>
<p><a href="criar_permissoes.php">→ Inserir permissões padrão</a></p>
<p><a href="../login.php">→ Acessar o sistema</a></p>
</body>
</html>
