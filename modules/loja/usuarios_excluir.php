<?php
require_once __DIR__ . '/includes/conexao.php';
require_once __DIR__ . '/includes/verifica_permissao.php';
require_once __DIR__ . '/includes/funcoes.php';
require_once __DIR__ . '/../membros/includes/auto_link_sao_pedro_store.php';
require_once __DIR__ . '/includes/loja_usuario_membro.php';

verificarPermissao('gerenciar_usuarios');

$id = (int) ($_GET['id'] ?? 0);
if (!$id) {
    header('Location: usuarios_lista.php');
    exit;
}

try {
    if ($id === (int) ($_SESSION['usuario_id'] ?? 0)) {
        throw new Exception('Você não pode excluir seu próprio usuário.');
    }

    $membroParaDesvincular = null;
    if ($id > 0 && loja_usuarios_tem_coluna_membro($pdo)) {
        $peek = $pdo->prepare('SELECT membro_id FROM loja_usuarios WHERE id = ? LIMIT 1');
        $peek->execute([$id]);
        $r = $peek->fetch(PDO::FETCH_ASSOC);
        if ($r !== false && isset($r['membro_id']) && $r['membro_id'] !== null && trim((string) $r['membro_id']) !== '') {
            $membroParaDesvincular = (string) $r['membro_id'];
        }
    }

    $del = $pdo->prepare('DELETE FROM loja_usuarios WHERE id = ?');
    $del->execute([$id]);
    if ($del->rowCount() > 0) {
        membros_unlink_membro_sao_pedro_store_pastoral($pdo, $membroParaDesvincular);
        exibirAlerta('Usuário excluído.', 'success');
    } else {
        throw new Exception('Usuário não encontrado.');
    }
} catch (Exception $e) {
    exibirAlerta('Erro: ' . $e->getMessage(), 'danger');
}

header('Location: usuarios_lista.php');
exit;
