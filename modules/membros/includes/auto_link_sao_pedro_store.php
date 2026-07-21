<?php
declare(strict_types=1);

/**
 * Auto-vincula membros_membros a pastorais quando um login ganha membro_id.
 *
 * Pastorais configuráveis:
 * - SP Store / Lojinha (define MEMBROS_SAO_PEDRO_STORE_PASTORAL_ID)
 * - Módulo Café (define MEMBROS_CAFE_MODULO_PASTORAL_ID)
 * - Módulo Bazar (define MEMBROS_BAZAR_MODULO_PASTORAL_ID)
 */

function membros_define_sao_pedro_store_pastoral_id(): string
{
    /** @var string */
    static $cached = '';

    if ($cached !== '') {
        return $cached;
    }

    if (defined('MEMBROS_SAO_PEDRO_STORE_PASTORAL_ID')) {
        $cached = (string) constant('MEMBROS_SAO_PEDRO_STORE_PASTORAL_ID');
        return $cached;
    }

    $cached = 'f7db84c2-69be-4d78-9f12-7af61da0f6b5';
    return $cached;
}

function membros_define_cafe_modulo_pastoral_id(): string
{
    /** @var string */
    static $cached = '';

    if ($cached !== '') {
        return $cached;
    }

    if (defined('MEMBROS_CAFE_MODULO_PASTORAL_ID')) {
        $cached = (string) constant('MEMBROS_CAFE_MODULO_PASTORAL_ID');
        return $cached;
    }

    $cached = '4f06ae31-b039-11f0-aa01-566fe1410034';
    return $cached;
}

function membros_define_bazar_modulo_pastoral_id(): string
{
    /** @var string */
    static $cached = '';

    if ($cached !== '') {
        return $cached;
    }

    if (defined('MEMBROS_BAZAR_MODULO_PASTORAL_ID')) {
        $cached = (string) constant('MEMBROS_BAZAR_MODULO_PASTORAL_ID');
        return $cached;
    }

    $cached = '16a0ea6c-6bef-426a-8a6a-8b5be3bcf7cc';
    return $cached;
}

function membros_table_exists(PDO $pdo, string $table): bool
{
    try {
        $st = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?'
        );
        $st->execute([$table]);
        return ((int) $st->fetchColumn()) > 0;
    } catch (PDOException $e) {
        return false;
    }
}

function membros_uuid_v4_compat(): string
{
    return sprintf(
        '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0x0fff) | 0x4000,
        mt_rand(0, 0x3fff) | 0x8000,
        mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0xffff)
    );
}

/**
 * Garante vínculo em membros_membros_pastorais para pastoral_id informada (se pastoral existir).
 */
function membros_auto_link_membro_to_pastoral(PDO $pdo, ?string $membroUuid, string $pastoralId, string $logContext): void
{
    if ($membroUuid === null || $membroUuid === '' || trim($pastoralId) === '') {
        return;
    }
    if (!preg_match('/^[a-f0-9\-]{36}$/i', $membroUuid)) {
        return;
    }
    if (!preg_match('/^[a-f0-9\-]{36}$/i', $pastoralId)) {
        return;
    }

    if (!membros_table_exists($pdo, 'membros_membros_pastorais')
        || !membros_table_exists($pdo, 'membros_pastorais')
        || !membros_table_exists($pdo, 'membros_membros')
    ) {
        return;
    }

    try {
        $chkM = $pdo->prepare('SELECT 1 FROM membros_membros WHERE id = ? LIMIT 1');
        $chkM->execute([$membroUuid]);
        if (!$chkM->fetch()) {
            return;
        }

        $chkP = $pdo->prepare('SELECT id FROM membros_pastorais WHERE id = ? LIMIT 1');
        $chkP->execute([$pastoralId]);
        if (!$chkP->fetch()) {
            return;
        }

        $dup = $pdo->prepare(
            'SELECT id FROM membros_membros_pastorais WHERE membro_id = ? AND pastoral_id = ? LIMIT 1'
        );
        $dup->execute([$membroUuid, $pastoralId]);
        if ($dup->fetch()) {
            return;
        }

        $vinculoId = membros_uuid_v4_compat();
        $ins = $pdo->prepare(
            'INSERT INTO membros_membros_pastorais (id, membro_id, pastoral_id, data_inicio, status)
             VALUES (?, ?, ?, CURDATE(), ?)'
        );
        $ins->execute([$vinculoId, $membroUuid, $pastoralId, 'ativo']);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000' || strpos($e->getMessage(), 'Duplicate') !== false) {
            return;
        }
        error_log(($logContext !== '' ? $logContext . ': ' : '') . $e->getMessage());
    }
}

function membros_auto_link_sao_pedro_store_pastoral(PDO $pdo, ?string $membroUuid): void
{
    membros_auto_link_membro_to_pastoral(
        $pdo,
        $membroUuid,
        membros_define_sao_pedro_store_pastoral_id(),
        'membros_auto_link_sao_pedro_store_pastoral'
    );
}

function membros_auto_link_cafe_module_pastoral(PDO $pdo, ?string $membroUuid): void
{
    membros_auto_link_membro_to_pastoral(
        $pdo,
        $membroUuid,
        membros_define_cafe_modulo_pastoral_id(),
        'membros_auto_link_cafe_module_pastoral'
    );
}

function membros_auto_link_bazar_module_pastoral(PDO $pdo, ?string $membroUuid): void
{
    membros_auto_link_membro_to_pastoral(
        $pdo,
        $membroUuid,
        membros_define_bazar_modulo_pastoral_id(),
        'membros_auto_link_bazar_module_pastoral'
    );
}

/**
 * Remove vínculo em membros_membros_pastorais (pastoral opcional já validada pelo caller).
 */
function membros_remover_membro_do_pastoral(PDO $pdo, ?string $membroUuid, string $pastoralId, string $logContext): void
{
    if ($membroUuid === null || $membroUuid === '' || trim($pastoralId) === '') {
        return;
    }
    if (!preg_match('/^[a-f0-9\-]{36}$/i', $membroUuid)) {
        return;
    }
    if (!preg_match('/^[a-f0-9\-]{36}$/i', $pastoralId)) {
        return;
    }
    if (!membros_table_exists($pdo, 'membros_membros_pastorais')) {
        return;
    }
    try {
        $pdo->prepare(
            'DELETE FROM membros_membros_pastorais WHERE membro_id = ? AND pastoral_id = ?'
        )->execute([$membroUuid, $pastoralId]);
    } catch (PDOException $e) {
        error_log(($logContext !== '' ? $logContext . ': ' : '') . $e->getMessage());
    }
}

function membros_unlink_membro_cafe_module_pastoral(PDO $pdo, ?string $membroUuid): void
{
    membros_remover_membro_do_pastoral(
        $pdo,
        $membroUuid,
        membros_define_cafe_modulo_pastoral_id(),
        'membros_unlink_membro_cafe_module_pastoral'
    );
}

function membros_unlink_membro_bazar_module_pastoral(PDO $pdo, ?string $membroUuid): void
{
    membros_remover_membro_do_pastoral(
        $pdo,
        $membroUuid,
        membros_define_bazar_modulo_pastoral_id(),
        'membros_unlink_membro_bazar_module_pastoral'
    );
}

function membros_unlink_membro_sao_pedro_store_pastoral(PDO $pdo, ?string $membroUuid): void
{
    membros_remover_membro_do_pastoral(
        $pdo,
        $membroUuid,
        membros_define_sao_pedro_store_pastoral_id(),
        'membros_unlink_membro_sao_pedro_store_pastoral'
    );
}

/** UUID normalizado ou null quando vazio/inválido (sync pastoral × login de módulo). */
function membros_login_membro_uuid_para_pastoral(?string $raw): ?string
{
    if ($raw === null) {
        return null;
    }
    $t = trim((string) $raw);
    if ($t === '') {
        return null;
    }
    return preg_match('/^[a-f0-9\-]{36}$/i', $t) ? $t : null;
}

/**
 * Após alterar vínculo do usuário do Café com membros_membros: desfaz pastoral do anterior (trocado/removido)
 * e garante vínculo do novo quando houver.
 */
function membros_sync_login_membro_pastoral_cafe(PDO $pdo, ?string $membroAntes, ?string $membroDepois): void
{
    $a = membros_login_membro_uuid_para_pastoral($membroAntes);
    $b = membros_login_membro_uuid_para_pastoral($membroDepois);
    if ($a !== null && ($b === null || $a !== $b)) {
        membros_unlink_membro_cafe_module_pastoral($pdo, $a);
    }
    if ($b !== null) {
        membros_auto_link_cafe_module_pastoral($pdo, $b);
    }
}

function membros_sync_login_membro_pastoral_bazar(PDO $pdo, ?string $membroAntes, ?string $membroDepois): void
{
    $a = membros_login_membro_uuid_para_pastoral($membroAntes);
    $b = membros_login_membro_uuid_para_pastoral($membroDepois);
    if ($a !== null && ($b === null || $a !== $b)) {
        membros_unlink_membro_bazar_module_pastoral($pdo, $a);
    }
    if ($b !== null) {
        membros_auto_link_bazar_module_pastoral($pdo, $b);
    }
}

function membros_sync_login_membro_pastoral_sao_pedro(PDO $pdo, ?string $membroAntes, ?string $membroDepois): void
{
    $a = membros_login_membro_uuid_para_pastoral($membroAntes);
    $b = membros_login_membro_uuid_para_pastoral($membroDepois);
    if ($a !== null && ($b === null || $a !== $b)) {
        membros_unlink_membro_sao_pedro_store_pastoral($pdo, $a);
    }
    if ($b !== null) {
        membros_auto_link_sao_pedro_store_pastoral($pdo, $b);
    }
}
