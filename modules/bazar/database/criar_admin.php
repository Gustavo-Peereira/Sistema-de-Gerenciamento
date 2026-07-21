<?php
/**
 * Cria grupo Administrador e usuário inicial do Bazar (após rodar database.sql).
 * URL exemplo: modules/bazar/database/criar_admin.php
 */

require_once __DIR__ . '/../../../config/database_connection.php';

$pdo = DatabaseConnection::getInstance()->getConnection();
$result = [];

try {
    $pdo->beginTransaction();

    $stmt = $pdo->query("SELECT COUNT(*) FROM bazar_grupos WHERE nome = 'Administrador'");
    if ($stmt->fetchColumn() == 0) {
        $pdo->exec("INSERT INTO bazar_grupos (nome) VALUES ('Administrador')");
        $grupo_id = $pdo->lastInsertId();
        $result[] = ['ok', 'Grupo Administrador criado (id=' . $grupo_id . ')'];
    } else {
        $grupo_id = $pdo->query("SELECT id FROM bazar_grupos WHERE nome = 'Administrador' LIMIT 1")->fetchColumn();
        $result[] = ['info', 'Grupo Administrador já existe (id=' . $grupo_id . ')'];
    }

    $email = 'admin@bazar.local';
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bazar_usuarios WHERE email = ?");
    $stmt->execute([$email]);

    if ($stmt->fetchColumn() == 0) {
        $senha = password_hash('bazar@123', PASSWORD_DEFAULT);
        $pdo->prepare("INSERT INTO bazar_usuarios (nome, email, senha, grupo_id, ativo) VALUES (?, ?, ?, ?, 1)")
            ->execute(['Administrador Bazar', $email, $senha, $grupo_id]);
        $result[] = ['ok', 'Usuário criado: ' . $email . ' / senha: bazar@123'];
    } else {
        $pdo->prepare('UPDATE bazar_usuarios SET grupo_id = COALESCE(NULLIF(grupo_id, 0), ?) WHERE email = ?')
            ->execute([$grupo_id, $email]);
        $result[] = ['info', 'Usuário admin@bazar.local já existe. Grupo garantido se estava vazio.'];
    }

    $pdo->prepare('INSERT IGNORE INTO bazar_grupos_permissoes (grupo_id, permissao_id) SELECT ?, id FROM bazar_permissoes')
        ->execute([(int) $grupo_id]);

    $pdo->commit();
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $result[] = ['erro', $e->getMessage()];
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head><meta charset="UTF-8"><title>Criar Admin — Bazar</title></head>
<body style="font-family:system-ui;max-width:700px;margin:40px auto;padding:0 20px;">
<h1>Bazar Paroquial — Criar admin</h1>
<ul>
<?php foreach ($result as [$tipo, $msg]): ?>
    <li><?= htmlspecialchars($msg) ?></li>
<?php endforeach; ?>
</ul>
<p><a href="criar_permissoes.php">Permissões padrão</a> · <a href="seed_perfis_padrao_bazar.php">Perfis por grupo</a> · <a href="../login.php">Login do módulo</a></p>
</body>
</html>
