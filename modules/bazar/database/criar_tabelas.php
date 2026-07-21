<?php
/**
 * Script de instalação: cria todas as tabelas do módulo São Pedro Store.
 * Execute este script UMA VEZ via browser ou CLI para inicializar o banco.
 * URL: http://localhost/PROJETOS/GerencialParoq/modules/loja/database/criar_tabelas.php
 */

define('bazar_INSTALL', true);
require_once __DIR__ . '/../../../config/database_connection.php';

$pdo = DatabaseConnection::getInstance()->getConnection();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$sql_file = __DIR__ . '/database.sql';
if (!file_exists($sql_file)) die('Arquivo database.sql não encontrado.');

$sql = file_get_contents($sql_file);

$statements = [];
$current = '';
$in_trigger = false;

foreach (explode("\n", $sql) as $line) {
    $trimmed = trim($line);
    if (str_starts_with($trimmed, '--') || $trimmed === '') continue;
    $current .= $line . "\n";
    if (str_ends_with(rtrim($line), ';') && !$in_trigger) {
        $stmt = trim($current);
        if (!empty($stmt)) $statements[] = $stmt;
        $current = '';
    }
}

$ok    = 0;
$erros = [];

foreach ($statements as $stmt) {
    $lower = strtolower(trim($stmt));
    if (
        str_starts_with($lower, 'set ') ||
        str_starts_with($lower, 'start transaction') ||
        str_starts_with($lower, 'commit') ||
        str_starts_with($lower, '/*!') ||
        empty(trim($stmt, "; \n"))
    ) continue;

    try {
        $pdo->exec($stmt);
        $ok++;
    } catch (PDOException $e) {
        if (!str_contains($e->getMessage(), 'already exists') && !str_contains($e->getMessage(), 'Duplicate')) {
            $erros[] = $e->getMessage() . ' — [' . substr($stmt, 0, 80) . '...]';
        } else {
            $ok++;
        }
    }
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Instalação - São Pedro Store</title>
    <style>
        body { font-family:system-ui,sans-serif; max-width:700px; margin:40px auto; padding:0 20px; }
        h1  { color:#1B2A4A; }
        .ok   { color:#28a745; }
        .erro { color:#dc3545; background:#fff5f5; padding:6px 10px; border-radius:4px; margin:4px 0; font-size:.9rem; }
        .badge { background:#C9A84C; color:#1B2A4A; padding:3px 8px; border-radius:20px; font-weight:700; }
    </style>
</head>
<body>
<h1>🛠 São Pedro Store — Instalação</h1>
<p><strong>Comandos executados com sucesso:</strong> <span class="badge ok"><?= $ok ?></span></p>

<?php if (!empty($erros)): ?>
<h3 style="color:#dc3545;">Erros (<?= count($erros) ?>)</h3>
<?php foreach ($erros as $e): ?><div class="erro"><?= htmlspecialchars($e) ?></div><?php endforeach; ?>
<?php else: ?>
<p class="ok">✅ Todas as tabelas foram criadas com sucesso!</p>
<p>Próximos passos:
    <ol>
        <li><a href="criar_admin.php">Criar usuário administrador</a></li>
        <li><a href="criar_permissoes.php">Inserir permissões padrão</a></li>
        <li><a href="../login.php">Acessar o sistema</a></li>
    </ol>
</p>
<?php endif; ?>
</body>
</html>
