<?php
/**
 * Helpers: vínculo cafe_usuarios ↔ membros_membros
 */

/**
 * CPF brasileiro: 11 dígitos e dígitos verificadores válidos.
 */
function cafe_cpf_digitos_validos(string $cpfNumeros): bool
{
    if (strlen($cpfNumeros) !== 11) {
        return false;
    }
    if (preg_match('/^(\d)\1{10}$/', $cpfNumeros)) {
        return false;
    }
    for ($t = 9; $t < 11; $t++) {
        for ($d = 0, $c = 0; $c < $t; $c++) {
            $d += (int) $cpfNumeros[$c] * (($t + 1) - $c);
        }
        $d = ((10 * $d) % 11) % 10;
        if ((int) $cpfNumeros[$c] !== $d) {
            return false;
        }
    }
    return true;
}

function cafe_usuarios_tem_coluna_membro(PDO $pdo): bool
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    try {
        $st = $pdo->query("SHOW COLUMNS FROM cafe_usuarios LIKE 'membro_id'");
        $cache = (bool) $st->fetch();
    } catch (PDOException $e) {
        $cache = false;
    }
    return $cache;
}

/**
 * Valida membro existente e dados obrigatórios para vincular ao usuário do café.
 * @return array{0: string[], 1: ?array} [erros, linha membros_membros ou null]
 */
function cafe_validar_membro_para_usuario(PDO $pdo, string $membroId): array
{
    $erros = [];
    if (!preg_match('/^[a-f0-9\-]{36}$/i', $membroId)) {
        return [['ID do membro inválido'], null];
    }
    $st = $pdo->prepare('
        SELECT id, nome_completo, sexo, celular_whatsapp, cpf
        FROM membros_membros
        WHERE id = ?
    ');
    $st->execute([$membroId]);
    $m = $st->fetch(PDO::FETCH_ASSOC);
    if (!$m) {
        return [['Membro não encontrado no cadastro de Membros'], null];
    }
    if (trim((string) ($m['nome_completo'] ?? '')) === '') {
        $erros[] = 'O membro deve ter nome completo cadastrado';
    }
    if (trim((string) ($m['sexo'] ?? '')) === '') {
        $erros[] = 'O membro deve ter sexo preenchido (cadastro Membros)';
    }
    $cel = trim((string) ($m['celular_whatsapp'] ?? ''));
    if ($cel === '') {
        $erros[] = 'O membro deve ter celular/WhatsApp cadastrado';
    }
    $cpf = preg_replace('/\D/', '', (string) ($m['cpf'] ?? ''));
    if (!cafe_cpf_digitos_validos($cpf)) {
        $erros[] = 'O membro deve ter CPF válido cadastrado';
    }
    return [$erros, $m];
}
