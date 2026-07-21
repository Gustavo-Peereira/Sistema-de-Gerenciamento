<?php
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';
require_once 'includes/funcoes.php';
require_once __DIR__ . '/../membros/includes/auto_link_sao_pedro_store.php';
require_once 'includes/cafe_usuario_membro.php';

verificarPermissao('gerenciar_usuarios');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;

    // Não permitir excluir o próprio usuário
    if ($id === (int) ($_SESSION['usuario_id'] ?? 0)) {
        exibirAlerta("Você não pode excluir seu próprio usuário", "danger");
        header("Location: usuarios_lista.php");
        exit;
    }

    $membroParaDesvincular = null;
    if ($id > 0 && cafe_usuarios_tem_coluna_membro($pdo)) {
        $peek = $pdo->prepare('SELECT membro_id FROM cafe_usuarios WHERE id = ? LIMIT 1');
        $peek->execute([$id]);
        $r = $peek->fetch(PDO::FETCH_ASSOC);
        if ($r !== false && isset($r['membro_id']) && $r['membro_id'] !== null && trim((string) $r['membro_id']) !== '') {
            $membroParaDesvincular = (string) $r['membro_id'];
        }
    }

    try {
        $stmt = $pdo->prepare('DELETE FROM cafe_usuarios WHERE id = ?');
        $stmt->execute([$id]);

        if ($stmt->rowCount() > 0) {
            membros_unlink_membro_cafe_module_pastoral($pdo, $membroParaDesvincular);
            exibirAlerta('Usuário excluído com sucesso!');
        } else {
            exibirAlerta('Usuário não encontrado', 'danger');
        }
    } catch (PDOException $e) {
        exibirAlerta("Erro ao excluir usuário: " . $e->getMessage(), "danger");
    }
}

header("Location: usuarios_lista.php");
exit;
