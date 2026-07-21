<?php
/**
 * Auditoria servidor-side (requisito SP Store §12; não usar só IndexedDB).
 */

function loja_auditoria_tabela_existe(PDO $pdo): bool
{
    static $ok = null;
    if ($ok !== null) {
        return $ok;
    }
    try {
        $st = $pdo->query("SHOW TABLES LIKE 'loja_auditoria'");
        $ok = (bool) $st->fetch();
    } catch (PDOException $e) {
        $ok = false;
    }
    return $ok;
}

function loja_auditoria_registrar(PDO $pdo, string $acao, string $entidade, ?string $entidadeId = null, $detalhe = null): void
{
    if (!loja_auditoria_tabela_existe($pdo)) {
        return;
    }
    $det = $detalhe;
    if (is_array($detalhe) || is_object($detalhe)) {
        $det = json_encode($detalhe, JSON_UNESCAPED_UNICODE);
    }
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    try {
        $st = $pdo->prepare('
            INSERT INTO loja_auditoria (usuario_id, usuario_nome, acao, entidade, entidade_id, detalhe, ip)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ');
        $st->execute([
            $_SESSION['usuario_id'] ?? null,
            $_SESSION['usuario_nome'] ?? null,
            $acao,
            $entidade,
            $entidadeId,
            $det,
            $ip,
        ]);
    } catch (PDOException $e) {
        error_log('loja_auditoria_registrar: ' . $e->getMessage());
    }
}
