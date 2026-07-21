<?php
/**
 * Vínculo ctq_usuarios ↔ membros_membros (mesmo banco central; mesmo padrão do módulo Café).
 */

require_once __DIR__ . '/database.php';

/**
 * CPF brasileiro: 11 dígitos e dígitos verificadores válidos.
 */
function ctq_cpf_digitos_validos(string $cpfNumeros): bool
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

function ctq_usuarios_tem_coluna_membro(PDO $pdo): bool
{
    // Sem cache estático: evita estado falso após ALTER TABLE no mesmo worker FPM.
    try {
        $t = ctq_t('usuarios');
        $st = $pdo->query("SHOW COLUMNS FROM `{$t}` LIKE 'membro_id'");
        return (bool) $st->fetch();
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Valida membro existente para vincular ao usuário Catequistas.
 *
 * @return array{0: string[], 1: ?array} [erros, linha membros_membros ou null]
 */
function ctq_validar_membro_para_usuario(PDO $pdo, string $membroId): array
{
    $erros = [];
    if (!preg_match('/^[a-f0-9\-]{36}$/i', $membroId)) {
        return [['ID do membro inválido'], null];
    }
    $st = $pdo->prepare('
        SELECT id, nome_completo, sexo, celular_whatsapp, telefone_fixo, cpf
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
    $tel = trim((string) ($m['telefone_fixo'] ?? ''));
    if ($cel === '' && $tel === '') {
        $erros[] = 'O membro deve ter celular/WhatsApp ou telefone fixo cadastrado';
    }
    $cpf = preg_replace('/\D/', '', (string) ($m['cpf'] ?? ''));
    if (!ctq_cpf_digitos_validos($cpf)) {
        $erros[] = 'O membro deve ter CPF válido cadastrado';
    }
    return [$erros, $m];
}
