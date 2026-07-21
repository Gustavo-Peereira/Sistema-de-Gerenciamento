<?php
class SecretariaAudit {
    public static function log(PDO $pdo, string $entidadeTipo, int $entidadeId, string $acao, string $descricao = '', $anteriores = null, $novos = null): void {
        $stmt = $pdo->prepare("
            INSERT INTO secretaria_historicos
                (entidade_tipo, entidade_id, usuario_id, acao, descricao, dados_anteriores, dados_novos)
            VALUES
                (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $entidadeTipo,
            $entidadeId,
            secretaria_current_user_id(),
            $acao,
            $descricao,
            $anteriores !== null ? json_encode($anteriores, JSON_UNESCAPED_UNICODE) : null,
            $novos !== null ? json_encode($novos, JSON_UNESCAPED_UNICODE) : null
        ]);
    }
}
?>
