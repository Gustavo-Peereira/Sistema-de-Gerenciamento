<?php
declare(strict_types=1);

require_once __DIR__ . '/../../cafe/includes/cafe_usuario_membro.php';
require_once __DIR__ . '/../../Catequistas/config/database_helper.php';
require_once __DIR__ . '/../../Catequistas/config/ctq_usuario_membro.php';
require_once __DIR__ . '/../../loja/includes/loja_usuario_membro.php';
require_once __DIR__ . '/../../bazar/includes/bazar_usuario_membro.php';
require_once __DIR__ . '/../../membros/includes/auto_link_sao_pedro_store.php';
require_once __DIR__ . '/../../../config/unified_transition.php';

/** @return array<int, string> */
function logins_native_allowed_pools(): array
{
    $pools = ['unificado'];
    if (logins_legacy_pools_enabled()) {
        $pools = array_merge($pools, logins_deprecated_native_pools());
    }

    return $pools;
}

function logins_native_assert_users_pool_writable(): void
{
    if (!logins_legacy_users_pool_enabled()) {
        throw new RuntimeException(
            'Pool users (portal legado) desativado. Cadastre contas em Conta unificada.'
        );
    }
}

function logins_native_assert_deprecated_pool_writable(string $pool): void
{
    if (logins_pool_is_deprecated($pool) && !logins_legacy_pools_enabled()) {
        throw new RuntimeException(
            'Pool legado desativado. Cadastre contas em Conta unificada (Gerenciar Logins).'
        );
    }
}

function logins_native_normalize_pool(?string $pool): string
{
    $pool = $pool ?? 'unificado';
    return in_array($pool, logins_native_allowed_pools(), true) ? $pool : 'unificado';
}

function logins_native_table_exists(PDO $pdo, string $table): bool
{
    static $cache = [];
    if (isset($cache[$table])) {
        return $cache[$table];
    }
    try {
        $st = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?'
        );
        $st->execute([$table]);
        $cache[$table] = ((int) $st->fetchColumn()) > 0;
    } catch (PDOException $e) {
        $cache[$table] = false;
    }

    return $cache[$table];
}

/** Query params to reopen form after validation error on native actions */
function logins_native_redirect_params_from_post(array $post): array
{
    $params = [];
    $pool = $post['pool'] ?? '';
    if (in_array($pool, logins_native_allowed_pools(), true)) {
        $params['pool'] = $pool;
    }
    $nativeId = (int) ($post['native_id'] ?? 0);
    $action = (string) ($post['action'] ?? '');
    $cafeErrActions = ['save_cafe_native', 'deactivate_cafe_native', 'delete_cafe_native'];
    $lojinhaErrActions = ['save_lojinha_native', 'deactivate_lojinha_native', 'delete_lojinha_native'];
    $bazarErrActions = ['save_bazar_native', 'deactivate_bazar_native', 'delete_bazar_native'];
    $ctqErrActions = ['save_ctq_native', 'deactivate_ctq_native', 'delete_ctq_native'];
    $membrosErrActions = ['save_membros_native', 'deactivate_membros_native', 'delete_membros_native'];
    $unifiedErrActions = ['save_unified_account', 'deactivate_unified_account', 'delete_unified_account'];
    if ($nativeId > 0) {
        if (in_array($action, $cafeErrActions, true)) {
            $params['edit_cafe'] = $nativeId;
        }
        if (in_array($action, $lojinhaErrActions, true)) {
            $params['edit_lojinha'] = $nativeId;
        }
        if (in_array($action, $bazarErrActions, true)) {
            $params['edit_bazar'] = $nativeId;
        }
        if (in_array($action, $ctqErrActions, true)) {
            $params['edit_ctq'] = $nativeId;
        }
        if (in_array($action, $membrosErrActions, true)) {
            $params['edit_membros'] = $nativeId;
        }
    }
    $unifiedId = (int) ($post['unified_id'] ?? 0);
    if ($unifiedId > 0 && in_array($action, $unifiedErrActions, true)) {
        $params['edit_unificado'] = $unifiedId;
    }

    return $params;
}

/**
 * @return array<int, array{id:int,nome:string}>
 */
function logins_native_fetch_cafe_grupos(PDO $pdo): array
{
    if (!logins_native_table_exists($pdo, 'cafe_grupos')) {
        return [];
    }
    try {
        return $pdo->query('SELECT id, nome FROM cafe_grupos ORDER BY nome ASC')->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (PDOException $e) {
        return [];
    }
}

/**
 * @return array<int, array{id:int,nome:string}>
 */
function logins_native_fetch_loja_grupos(PDO $pdo): array
{
    if (!logins_native_table_exists($pdo, 'loja_grupos')) {
        return [];
    }
    try {
        return $pdo->query('SELECT id, nome FROM loja_grupos ORDER BY nome ASC')->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (PDOException $e) {
        return [];
    }
}

function logins_save_cafe_native(PDO $pdo): void
{
    logins_native_assert_deprecated_pool_writable('cafe');
    if (!logins_native_table_exists($pdo, 'cafe_usuarios')) {
        throw new RuntimeException('Tabela cafe_usuarios nao encontrada neste banco.');
    }

    $id = (int) ($_POST['native_id'] ?? 0);
    $nome = trim($_POST['cafe_nome'] ?? '');
    $email = trim($_POST['cafe_email'] ?? '');
    $grupoId = $_POST['cafe_grupo_id'] ?? '';
    $grupoId = $grupoId === '' ? null : (int) $grupoId;
    $password = $_POST['cafe_password'] ?? '';
    $ativo = isset($_POST['cafe_ativo']) ? 1 : 0;
    $membroRaw = trim($_POST['cafe_membro_id'] ?? '');
    $membroId = $membroRaw === '' ? null : $membroRaw;

    if ($nome === '') {
        throw new RuntimeException('Informe o nome do usuario do cafe.');
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('E-mail invalido.');
    }
    if ($id <= 0 && strlen($password) < PASSWORD_MIN_LENGTH) {
        throw new RuntimeException('A senha deve ter pelo menos ' . PASSWORD_MIN_LENGTH . ' caracteres.');
    }
    if ($password !== '' && strlen($password) < PASSWORD_MIN_LENGTH) {
        throw new RuntimeException('A nova senha deve ter pelo menos ' . PASSWORD_MIN_LENGTH . ' caracteres.');
    }

    if ($grupoId !== null) {
        $chk = $pdo->prepare('SELECT id FROM cafe_grupos WHERE id = ? LIMIT 1');
        $chk->execute([$grupoId]);
        if (!$chk->fetch()) {
            throw new RuntimeException('Grupo do cafe invalido.');
        }
    }

    $hasMembroCol = cafe_usuarios_tem_coluna_membro($pdo);
    if ($hasMembroCol && $membroId !== null) {
        [$errs] = cafe_validar_membro_para_usuario($pdo, $membroId);
        if ($errs) {
            throw new RuntimeException(implode(' ', $errs));
        }
    }

    $dup = $pdo->prepare('SELECT id FROM cafe_usuarios WHERE email = ? AND id <> ? LIMIT 1');
    $dup->execute([$email, $id]);
    if ($dup->fetch()) {
        throw new RuntimeException('Ja existe um usuario do cafe com este e-mail.');
    }

    $params = ['pool' => 'cafe'];

    if ($id > 0) {
        $membroAntesCafe = null;
        if ($hasMembroCol) {
            $peekC = $pdo->prepare('SELECT membro_id FROM cafe_usuarios WHERE id = ? LIMIT 1');
            $peekC->execute([$id]);
            $rowPC = $peekC->fetch(PDO::FETCH_ASSOC);
            if ($rowPC !== false && isset($rowPC['membro_id']) && $rowPC['membro_id'] !== null && trim((string) $rowPC['membro_id']) !== '') {
                $membroAntesCafe = (string) $rowPC['membro_id'];
            }
        }
        $sets = ['nome = ?', 'email = ?', 'grupo_id = ?', 'ativo = ?'];
        $vals = [$nome, $email, $grupoId, $ativo];
        if ($password !== '') {
            $sets[] = 'senha = ?';
            $vals[] = password_hash($password, PASSWORD_DEFAULT);
        }
        if ($hasMembroCol) {
            $sets[] = 'membro_id = ?';
            $vals[] = $membroId;
        }
        $vals[] = $id;
        $sql = 'UPDATE cafe_usuarios SET ' . implode(', ', $sets) . ' WHERE id = ?';
        $pdo->prepare($sql)->execute($vals);
        if ($hasMembroCol) {
            membros_sync_login_membro_pastoral_cafe($pdo, $membroAntesCafe, $membroId);
        }
        $params['edit_cafe'] = $id;
        redirectWithMessage('success', 'Usuario do cafe atualizado.', $params);
    }

    $cols = ['nome', 'email', 'senha', 'grupo_id', 'ativo'];
    $placeholders = ['?', '?', '?', '?', '?'];
    $vals = [$nome, $email, password_hash($password, PASSWORD_DEFAULT), $grupoId, $ativo];
    if ($hasMembroCol) {
        $cols[] = 'membro_id';
        $placeholders[] = '?';
        $vals[] = $membroId;
    }
    $sql = 'INSERT INTO cafe_usuarios (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $placeholders) . ')';
    $pdo->prepare($sql)->execute($vals);
    if ($hasMembroCol) {
        membros_sync_login_membro_pastoral_cafe($pdo, null, $membroId);
    }
    redirectWithMessage('success', 'Usuario do cafe criado.', $params);
}

function logins_deactivate_cafe_native(PDO $pdo): void
{
    $id = (int) ($_POST['native_id'] ?? 0);
    if ($id <= 0 || !logins_native_table_exists($pdo, 'cafe_usuarios')) {
        throw new RuntimeException('Registro invalido.');
    }
    $pdo->prepare('UPDATE cafe_usuarios SET ativo = 0 WHERE id = ?')->execute([$id]);
    redirectWithMessage('success', 'Usuario do cafe desativado.', ['pool' => 'cafe']);
}

function logins_delete_cafe_native(PDO $pdo): void
{
    $id = (int) ($_POST['native_id'] ?? 0);
    if ($id <= 0 || !logins_native_table_exists($pdo, 'cafe_usuarios')) {
        throw new RuntimeException('Registro invalido.');
    }
    $membroParaDesvincular = null;
    if (function_exists('cafe_usuarios_tem_coluna_membro') && cafe_usuarios_tem_coluna_membro($pdo)) {
        $chk = $pdo->prepare('SELECT membro_id FROM cafe_usuarios WHERE id = ? LIMIT 1');
        $chk->execute([$id]);
        $r = $chk->fetch(PDO::FETCH_ASSOC);
        if ($r !== false && isset($r['membro_id']) && $r['membro_id'] !== null && trim((string) $r['membro_id']) !== '') {
            $membroParaDesvincular = (string) $r['membro_id'];
        }
    }
    try {
        $del = $pdo->prepare('DELETE FROM cafe_usuarios WHERE id = ?');
        $del->execute([$id]);
        if ($del->rowCount() === 0) {
            throw new RuntimeException('Usuario do cafe nao encontrado.');
        }
        membros_unlink_membro_cafe_module_pastoral($pdo, $membroParaDesvincular);
        redirectWithMessage('success', 'Usuario do cafe excluido.', ['pool' => 'cafe']);
    } catch (PDOException $e) {
        $msg = $e->getMessage();
        if (stripos($msg, 'foreign key') !== false || stripos($msg, '1451') !== false) {
            throw new RuntimeException(
                'Nao foi possivel excluir: existem registros vinculados. Use Desativar.'
            );
        }
        throw new RuntimeException('Erro ao excluir usuario do cafe.');
    }
}

/**
 * @return array<int, array{id:int,nome:string}>
 */
function logins_native_fetch_bazar_grupos(PDO $pdo): array
{
    if (!logins_native_table_exists($pdo, 'bazar_grupos')) {
        return [];
    }
    try {
        return $pdo->query('SELECT id, nome FROM bazar_grupos ORDER BY nome ASC')->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (PDOException $e) {
        return [];
    }
}

function logins_save_lojinha_native(PDO $pdo): void
{
    logins_native_assert_deprecated_pool_writable('lojinha');
    if (!logins_native_table_exists($pdo, 'loja_usuarios')) {
        throw new RuntimeException(
            'Tabela loja_usuarios nao encontrada. Execute o script do modulo em modules/loja/database/database.sql.'
        );
    }

    $id = (int) ($_POST['native_id'] ?? 0);
    $nome = trim($_POST['lojinha_nome'] ?? '');
    $email = trim($_POST['lojinha_email'] ?? '');
    $password = $_POST['lojinha_password'] ?? '';
    $grupoIdRaw = $_POST['lojinha_grupo_id'] ?? '';
    $grupoId = $grupoIdRaw === '' ? null : (int) $grupoIdRaw;
    $ativo = isset($_POST['lojinha_ativo']) ? 1 : 0;
    $membroRaw = trim($_POST['lojinha_membro_id'] ?? '');
    $membroId = $membroRaw === '' ? null : $membroRaw;

    if ($nome === '') {
        throw new RuntimeException('Informe o nome do usuario da loja.');
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('E-mail invalido.');
    }
    if ($id <= 0 && strlen($password) < PASSWORD_MIN_LENGTH) {
        throw new RuntimeException('A senha deve ter pelo menos ' . PASSWORD_MIN_LENGTH . ' caracteres.');
    }
    if ($password !== '' && strlen($password) < PASSWORD_MIN_LENGTH) {
        throw new RuntimeException('A nova senha deve ter pelo menos ' . PASSWORD_MIN_LENGTH . ' caracteres.');
    }

    if ($grupoId !== null) {
        $chk = $pdo->prepare('SELECT id FROM loja_grupos WHERE id = ? LIMIT 1');
        $chk->execute([$grupoId]);
        if (!$chk->fetch()) {
            throw new RuntimeException('Grupo da loja invalido.');
        }
    }

    $hasMembroCol = loja_usuarios_tem_coluna_membro($pdo);
    if ($hasMembroCol && $membroId !== null) {
        [$errs] = cafe_validar_membro_para_usuario($pdo, $membroId);
        if ($errs) {
            throw new RuntimeException(implode(' ', $errs));
        }
    }

    $dup = $pdo->prepare('SELECT id FROM loja_usuarios WHERE email = ? AND id <> ? LIMIT 1');
    $dup->execute([$email, $id]);
    if ($dup->fetch()) {
        throw new RuntimeException('Ja existe um usuario da loja com este e-mail.');
    }

    $params = ['pool' => 'lojinha'];

    if ($id > 0) {
        $membroAntesLoja = null;
        if ($hasMembroCol) {
            $peekL = $pdo->prepare('SELECT membro_id FROM loja_usuarios WHERE id = ? LIMIT 1');
            $peekL->execute([$id]);
            $rowPL = $peekL->fetch(PDO::FETCH_ASSOC);
            if ($rowPL !== false && isset($rowPL['membro_id']) && $rowPL['membro_id'] !== null && trim((string) $rowPL['membro_id']) !== '') {
                $membroAntesLoja = (string) $rowPL['membro_id'];
            }
        }
        $sets = ['nome = ?', 'email = ?', 'grupo_id = ?', 'ativo = ?'];
        $vals = [$nome, $email, $grupoId, $ativo];
        if ($password !== '') {
            $sets[] = 'senha = ?';
            $vals[] = password_hash($password, PASSWORD_DEFAULT);
        }
        if ($hasMembroCol) {
            $sets[] = 'membro_id = ?';
            $vals[] = $membroId;
        }
        $vals[] = $id;
        $sql = 'UPDATE loja_usuarios SET ' . implode(', ', $sets) . ' WHERE id = ?';
        $pdo->prepare($sql)->execute($vals);
        if ($hasMembroCol) {
            membros_sync_login_membro_pastoral_sao_pedro($pdo, $membroAntesLoja, $membroId);
        }
        $params['edit_lojinha'] = $id;
        redirectWithMessage('success', 'Usuario da loja atualizado.', $params);
    }

    $cols = ['nome', 'email', 'senha', 'grupo_id', 'ativo'];
    $placeholders = ['?', '?', '?', '?', '?'];
    $vals = [$nome, $email, password_hash($password, PASSWORD_DEFAULT), $grupoId, $ativo];
    if ($hasMembroCol) {
        $cols[] = 'membro_id';
        $placeholders[] = '?';
        $vals[] = $membroId;
    }
    $sql = 'INSERT INTO loja_usuarios (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $placeholders) . ')';
    $pdo->prepare($sql)->execute($vals);
    if ($hasMembroCol) {
        membros_sync_login_membro_pastoral_sao_pedro($pdo, null, $membroId);
    }
    redirectWithMessage('success', 'Usuario da loja criado.', $params);
}

function logins_deactivate_lojinha_native(PDO $pdo): void
{
    $id = (int) ($_POST['native_id'] ?? 0);
    if ($id <= 0 || !logins_native_table_exists($pdo, 'loja_usuarios')) {
        throw new RuntimeException('Registro invalido.');
    }
    $pdo->prepare('UPDATE loja_usuarios SET ativo = 0 WHERE id = ?')->execute([$id]);
    redirectWithMessage('success', 'Usuario da loja desativado.', ['pool' => 'lojinha']);
}

function logins_delete_lojinha_native(PDO $pdo): void
{
    $id = (int) ($_POST['native_id'] ?? 0);
    if ($id <= 0 || !logins_native_table_exists($pdo, 'loja_usuarios')) {
        throw new RuntimeException('Registro invalido.');
    }
    $membroParaDesvincular = null;
    if (function_exists('loja_usuarios_tem_coluna_membro') && loja_usuarios_tem_coluna_membro($pdo)) {
        $chk = $pdo->prepare('SELECT membro_id FROM loja_usuarios WHERE id = ? LIMIT 1');
        $chk->execute([$id]);
        $r = $chk->fetch(PDO::FETCH_ASSOC);
        if ($r !== false && isset($r['membro_id']) && $r['membro_id'] !== null && trim((string) $r['membro_id']) !== '') {
            $membroParaDesvincular = (string) $r['membro_id'];
        }
    }
    try {
        $del = $pdo->prepare('DELETE FROM loja_usuarios WHERE id = ?');
        $del->execute([$id]);
        if ($del->rowCount() === 0) {
            throw new RuntimeException('Usuario da loja nao encontrado.');
        }
        membros_unlink_membro_sao_pedro_store_pastoral($pdo, $membroParaDesvincular);
        redirectWithMessage('success', 'Usuario da loja excluido.', ['pool' => 'lojinha']);
    } catch (PDOException $e) {
        $msg = $e->getMessage();
        if (stripos($msg, 'foreign key') !== false || stripos($msg, '1451') !== false) {
            throw new RuntimeException(
                'Nao foi possivel excluir: existem registros vinculados. Use Desativar.'
            );
        }
        throw new RuntimeException('Erro ao excluir usuario da loja.');
    }
}

function logins_save_bazar_native(PDO $pdo): void
{
    logins_native_assert_deprecated_pool_writable('bazar');
    if (!logins_native_table_exists($pdo, 'bazar_usuarios')) {
        throw new RuntimeException(
            'Tabela bazar_usuarios nao encontrada. Execute modules/bazar/database/database.sql.'
        );
    }

    $id = (int) ($_POST['native_id'] ?? 0);
    $nome = trim($_POST['bazar_nome'] ?? '');
    $email = trim($_POST['bazar_email'] ?? '');
    $password = $_POST['bazar_password'] ?? '';
    $grupoIdRaw = $_POST['bazar_grupo_id'] ?? '';
    $grupoId = $grupoIdRaw === '' ? null : (int) $grupoIdRaw;
    $ativo = isset($_POST['bazar_ativo']) ? 1 : 0;
    $membroRaw = trim($_POST['bazar_membro_id'] ?? '');
    $membroId = $membroRaw === '' ? null : $membroRaw;

    if ($nome === '') {
        throw new RuntimeException('Informe o nome do usuario do bazar.');
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('E-mail invalido.');
    }
    if ($id <= 0 && strlen($password) < PASSWORD_MIN_LENGTH) {
        throw new RuntimeException('A senha deve ter pelo menos ' . PASSWORD_MIN_LENGTH . ' caracteres.');
    }
    if ($password !== '' && strlen($password) < PASSWORD_MIN_LENGTH) {
        throw new RuntimeException('A nova senha deve ter pelo menos ' . PASSWORD_MIN_LENGTH . ' caracteres.');
    }

    if ($grupoId !== null) {
        $chk = $pdo->prepare('SELECT id FROM bazar_grupos WHERE id = ? LIMIT 1');
        $chk->execute([$grupoId]);
        if (!$chk->fetch()) {
            throw new RuntimeException('Grupo do bazar invalido.');
        }
    }

    $hasMembroCol = bazar_usuarios_tem_coluna_membro($pdo);
    if ($hasMembroCol && $membroId !== null) {
        [$errs] = bazar_validar_membro_para_usuario($pdo, $membroId);
        if ($errs) {
            throw new RuntimeException(implode(' ', $errs));
        }
    }

    $dup = $pdo->prepare('SELECT id FROM bazar_usuarios WHERE email = ? AND id <> ? LIMIT 1');
    $dup->execute([$email, $id]);
    if ($dup->fetch()) {
        throw new RuntimeException('Ja existe um usuario do bazar com este e-mail.');
    }

    $params = ['pool' => 'bazar'];

    if ($id > 0) {
        $membroAntesBazar = null;
        if ($hasMembroCol) {
            $peekB = $pdo->prepare('SELECT membro_id FROM bazar_usuarios WHERE id = ? LIMIT 1');
            $peekB->execute([$id]);
            $rowPB = $peekB->fetch(PDO::FETCH_ASSOC);
            if ($rowPB !== false && isset($rowPB['membro_id']) && $rowPB['membro_id'] !== null && trim((string) $rowPB['membro_id']) !== '') {
                $membroAntesBazar = (string) $rowPB['membro_id'];
            }
        }
        $sets = ['nome = ?', 'email = ?', 'grupo_id = ?', 'ativo = ?'];
        $vals = [$nome, $email, $grupoId, $ativo];
        if ($password !== '') {
            $sets[] = 'senha = ?';
            $vals[] = password_hash($password, PASSWORD_DEFAULT);
        }
        if ($hasMembroCol) {
            $sets[] = 'membro_id = ?';
            $vals[] = $membroId;
        }
        $vals[] = $id;
        $sql = 'UPDATE bazar_usuarios SET ' . implode(', ', $sets) . ' WHERE id = ?';
        $pdo->prepare($sql)->execute($vals);
        if ($hasMembroCol) {
            membros_sync_login_membro_pastoral_bazar($pdo, $membroAntesBazar, $membroId);
        }
        $params['edit_bazar'] = $id;
        redirectWithMessage('success', 'Usuario do bazar atualizado.', $params);
    }

    $cols = ['nome', 'email', 'senha', 'grupo_id', 'ativo'];
    $placeholders = ['?', '?', '?', '?', '?'];
    $vals = [$nome, $email, password_hash($password, PASSWORD_DEFAULT), $grupoId, $ativo];
    if ($hasMembroCol) {
        $cols[] = 'membro_id';
        $placeholders[] = '?';
        $vals[] = $membroId;
    }
    $sql = 'INSERT INTO bazar_usuarios (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $placeholders) . ')';
    $pdo->prepare($sql)->execute($vals);
    if ($hasMembroCol) {
        membros_sync_login_membro_pastoral_bazar($pdo, null, $membroId);
    }
    redirectWithMessage('success', 'Usuario do bazar criado.', $params);
}

function logins_deactivate_bazar_native(PDO $pdo): void
{
    $id = (int) ($_POST['native_id'] ?? 0);
    if ($id <= 0 || !logins_native_table_exists($pdo, 'bazar_usuarios')) {
        throw new RuntimeException('Registro invalido.');
    }
    $pdo->prepare('UPDATE bazar_usuarios SET ativo = 0 WHERE id = ?')->execute([$id]);
    redirectWithMessage('success', 'Usuario do bazar desativado.', ['pool' => 'bazar']);
}

function logins_delete_bazar_native(PDO $pdo): void
{
    $id = (int) ($_POST['native_id'] ?? 0);
    if ($id <= 0 || !logins_native_table_exists($pdo, 'bazar_usuarios')) {
        throw new RuntimeException('Registro invalido.');
    }
    $membroParaDesvincular = null;
    if (function_exists('bazar_usuarios_tem_coluna_membro') && bazar_usuarios_tem_coluna_membro($pdo)) {
        $chk = $pdo->prepare('SELECT membro_id FROM bazar_usuarios WHERE id = ? LIMIT 1');
        $chk->execute([$id]);
        $r = $chk->fetch(PDO::FETCH_ASSOC);
        if ($r !== false && isset($r['membro_id']) && $r['membro_id'] !== null && trim((string) $r['membro_id']) !== '') {
            $membroParaDesvincular = (string) $r['membro_id'];
        }
    }
    try {
        $del = $pdo->prepare('DELETE FROM bazar_usuarios WHERE id = ?');
        $del->execute([$id]);
        if ($del->rowCount() === 0) {
            throw new RuntimeException('Usuario do bazar nao encontrado.');
        }
        membros_unlink_membro_bazar_module_pastoral($pdo, $membroParaDesvincular);
        redirectWithMessage('success', 'Usuario do bazar excluido.', ['pool' => 'bazar']);
    } catch (PDOException $e) {
        $msg = $e->getMessage();
        if (stripos($msg, 'foreign key') !== false || stripos($msg, '1451') !== false) {
            throw new RuntimeException(
                'Nao foi possivel excluir: existem registros vinculados. Use Desativar.'
            );
        }
        throw new RuntimeException('Erro ao excluir usuario do bazar.');
    }
}

function logins_ctq_ensure_permissoes_padrao(PDO $pdo, int $usuarioId, string $tipoUsuario): void
{
    $tPerm = ctq_t('permissoes_usuarios');
    if (!logins_native_table_exists($pdo, $tPerm)) {
        return;
    }
    $chk = $pdo->prepare("SELECT usuario_id FROM `{$tPerm}` WHERE usuario_id = ? LIMIT 1");
    $chk->execute([$usuarioId]);
    if ($chk->fetch()) {
        return;
    }

    $excluirCrismando = ($tipoUsuario === 'catequista') ? 0 : 1;
    $excluirEncontro = ($tipoUsuario === 'catequista') ? 0 : 1;
    $acessoCfg = ($tipoUsuario === 'admin') ? 1 : 0;

    $sql = "INSERT INTO `{$tPerm}` (
        usuario_id, acesso_dashboard, acesso_lista_presenca, acesso_encontros,
        acesso_documentacao, acesso_configuracoes, mostrar_importar_csv_documentacao,
        mostrar_importar_csv_presenca, criar_crismando, editar_crismando, excluir_crismando,
        criar_encontro, editar_encontro, excluir_encontro, marcar_presenca, concluir_encontro
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $pdo->prepare($sql)->execute([
        $usuarioId,
        1,
        1,
        1,
        1,
        $acessoCfg,
        0,
        0,
        1,
        1,
        $excluirCrismando,
        1,
        1,
        $excluirEncontro,
        1,
        1,
    ]);
}

function logins_ctq_sync_acesso_config(PDO $pdo, int $usuarioId, string $tipoUsuario): void
{
    $tPerm = ctq_t('permissoes_usuarios');
    if (!logins_native_table_exists($pdo, $tPerm)) {
        return;
    }
    $acessoCfg = ($tipoUsuario === 'admin') ? 1 : 0;
    $st = $pdo->prepare("UPDATE `{$tPerm}` SET acesso_configuracoes = ? WHERE usuario_id = ?");
    $st->execute([$acessoCfg, $usuarioId]);
    if ($st->rowCount() === 0) {
        logins_ctq_ensure_permissoes_padrao($pdo, $usuarioId, $tipoUsuario);
        $pdo->prepare("UPDATE `{$tPerm}` SET acesso_configuracoes = ? WHERE usuario_id = ?")
            ->execute([$acessoCfg, $usuarioId]);
    }
}

function logins_save_ctq_native(PDO $pdo): void
{
    logins_native_assert_deprecated_pool_writable('ctq');
    ensureSistemaDinamico($pdo);

    $tUsuarios = ctq_t('usuarios');
    if (!logins_native_table_exists($pdo, $tUsuarios)) {
        throw new RuntimeException('Tabela de usuarios Catequistas nao encontrada. Abra o modulo Catequistas uma vez para criar as tabelas.');
    }

    $id = (int) ($_POST['native_id'] ?? 0);
    $usuario = trim($_POST['ctq_usuario'] ?? '');
    $nomeCompleto = trim($_POST['ctq_nome_completo'] ?? '');
    $email = trim($_POST['ctq_email'] ?? '');
    $tipoUsuario = $_POST['ctq_tipo_usuario'] ?? 'catequista';
    $areaAcesso = trim($_POST['ctq_area_acesso'] ?? 'crisma');
    $password = $_POST['ctq_password'] ?? '';
    $ativo = isset($_POST['ctq_ativo']) ? 1 : 0;
    $membroRaw = trim($_POST['ctq_membro_id'] ?? '');

    if (strlen($usuario) < USERNAME_MIN_LENGTH) {
        throw new RuntimeException('O usuario de login deve ter pelo menos ' . USERNAME_MIN_LENGTH . ' caracteres.');
    }
    if (!in_array($tipoUsuario, ['admin', 'coordenador', 'catequista'], true)) {
        throw new RuntimeException('Tipo de usuario invalido.');
    }
    if ($tipoUsuario === 'admin') {
        $areaAcesso = 'geral';
    } elseif (!in_array($areaAcesso, ['crisma', 'catequese'], true)) {
        throw new RuntimeException('Area de acesso invalida (use Crisma ou Catequese).');
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('E-mail invalido.');
    }
    if ($id <= 0 && strlen($password) < PASSWORD_MIN_LENGTH) {
        throw new RuntimeException('A senha deve ter pelo menos ' . PASSWORD_MIN_LENGTH . ' caracteres.');
    }
    if ($password !== '' && strlen($password) < PASSWORD_MIN_LENGTH) {
        throw new RuntimeException('A nova senha deve ter pelo menos ' . PASSWORD_MIN_LENGTH . ' caracteres.');
    }

    if (!ctq_usuarios_tem_coluna_membro($pdo)) {
        throw new RuntimeException(
            'Coluna membro_id ausente em usuarios Catequistas. Abra o modulo Catequistas uma vez para atualizar o banco (ensureSistemaDinamico).'
        );
    }

    $semMembroObrigatorio = ($tipoUsuario === 'admin');
    $membroIdFinal = null;
    $nomeCompletoEfetivo = '';

    if (!$semMembroObrigatorio) {
        if ($membroRaw === '') {
            throw new RuntimeException('Selecione um membro na lista de sugestoes (cadastro Membros).');
        }
        [$verr, $membro] = ctq_validar_membro_para_usuario($pdo, $membroRaw);
        if ($verr) {
            throw new RuntimeException(implode(' ', $verr));
        }
        $membroIdFinal = $membroRaw;
        $nomeCompletoEfetivo = trim((string) ($membro['nome_completo'] ?? ''));
    } else {
        if ($membroRaw !== '') {
            [$verr, $membro] = ctq_validar_membro_para_usuario($pdo, $membroRaw);
            if ($verr) {
                throw new RuntimeException(implode(' ', $verr));
            }
            $membroIdFinal = $membroRaw;
            $nomeCompletoEfetivo = trim((string) ($membro['nome_completo'] ?? ''));
        } elseif ($id > 0) {
            $stCur = $pdo->prepare("SELECT membro_id, nome_completo FROM `{$tUsuarios}` WHERE id = ? LIMIT 1");
            $stCur->execute([$id]);
            $cur = $stCur->fetch(PDO::FETCH_ASSOC);
            $midAtual = $cur['membro_id'] ?? null;
            $membroIdFinal = ($midAtual !== null && $midAtual !== '') ? (string) $midAtual : null;
            $nomeCompletoEfetivo = trim($nomeCompleto !== ''
                ? $nomeCompleto
                : (string) ($cur['nome_completo'] ?? ''));
        } else {
            $membroIdFinal = null;
            $nomeCompletoEfetivo = trim($nomeCompleto);
        }
    }

    if ($nomeCompletoEfetivo === '') {
        throw new RuntimeException('Nome completo e obrigatorio.');
    }

    if ($membroIdFinal !== null && $membroIdFinal !== '') {
        $dupM = $pdo->prepare("SELECT id FROM `{$tUsuarios}` WHERE membro_id = ? AND id <> ? LIMIT 1");
        $dupM->execute([$membroIdFinal, $id]);
        if ($dupM->fetch()) {
            throw new RuntimeException('Este membro ja esta vinculado a outro usuario Catequistas.');
        }
    }

    $dup = $pdo->prepare("SELECT id FROM `{$tUsuarios}` WHERE usuario = ? AND id <> ? LIMIT 1");
    $dup->execute([$usuario, $id]);
    if ($dup->fetch()) {
        throw new RuntimeException('Ja existe um usuario Catequistas com este login.');
    }

    $membroAntigoCtq = null;
    if ($id > 0) {
        $stCtqOld = $pdo->prepare("SELECT membro_id FROM `{$tUsuarios}` WHERE id = ? LIMIT 1");
        $stCtqOld->execute([$id]);
        $rwCtq = $stCtqOld->fetch(PDO::FETCH_ASSOC);
        if ($rwCtq !== false && isset($rwCtq['membro_id']) && $rwCtq['membro_id'] !== null && trim((string) $rwCtq['membro_id']) !== '') {
            $membroAntigoCtq = (string) $rwCtq['membro_id'];
        }
    }

    $params = ['pool' => 'ctq'];

    if ($id > 0) {
        $sets = ['usuario = ?', 'nome_completo = ?', 'email = ?', 'tipo_usuario = ?', 'area_acesso = ?', 'ativo = ?', 'membro_id = ?'];
        $vals = [$usuario, $nomeCompletoEfetivo, $email, $tipoUsuario, $areaAcesso, $ativo, $membroIdFinal];
        if ($password !== '') {
            $sets[] = 'senha = ?';
            $vals[] = password_hash($password, PASSWORD_DEFAULT);
        }
        $vals[] = $id;
        $sql = "UPDATE `{$tUsuarios}` SET " . implode(', ', $sets) . ' WHERE id = ?';
        $pdo->prepare($sql)->execute($vals);
        membros_sync_login_membro_pastoral_sao_pedro($pdo, $membroAntigoCtq, $membroIdFinal);
        logins_ctq_sync_acesso_config($pdo, $id, $tipoUsuario);
        $params['edit_ctq'] = $id;
        redirectWithMessage('success', 'Usuario Catequistas atualizado.', $params);
    }

    $pdo->prepare(
        "INSERT INTO `{$tUsuarios}` (membro_id, usuario, senha, nome_completo, email, tipo_usuario, area_acesso, ativo)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
    )->execute([
        $membroIdFinal,
        $usuario,
        password_hash($password, PASSWORD_DEFAULT),
        $nomeCompletoEfetivo,
        $email,
        $tipoUsuario,
        $areaAcesso,
        $ativo,
    ]);
    $newId = (int) $pdo->lastInsertId();
    logins_ctq_ensure_permissoes_padrao($pdo, $newId, $tipoUsuario);
    logins_ctq_sync_acesso_config($pdo, $newId, $tipoUsuario);
    membros_sync_login_membro_pastoral_sao_pedro($pdo, null, $membroIdFinal ?? null);

    redirectWithMessage('success', 'Usuario Catequistas criado.', $params);
}

function logins_deactivate_ctq_native(PDO $pdo): void
{
    $id = (int) ($_POST['native_id'] ?? 0);
    $tUsuarios = ctq_t('usuarios');
    if ($id <= 0 || !logins_native_table_exists($pdo, $tUsuarios)) {
        throw new RuntimeException('Registro invalido.');
    }
    $pdo->prepare("UPDATE `{$tUsuarios}` SET ativo = 0 WHERE id = ?")->execute([$id]);
    redirectWithMessage('success', 'Usuario Catequistas desativado.', ['pool' => 'ctq']);
}

function logins_delete_ctq_native(PDO $pdo): void
{
    $id = (int) ($_POST['native_id'] ?? 0);
    $tUsuarios = ctq_t('usuarios');
    if ($id <= 0 || !logins_native_table_exists($pdo, $tUsuarios)) {
        throw new RuntimeException('Registro invalido.');
    }
    $membroParaDesvincular = null;
    if (function_exists('ctq_usuarios_tem_coluna_membro') && ctq_usuarios_tem_coluna_membro($pdo)) {
        $chk = $pdo->prepare("SELECT membro_id FROM `{$tUsuarios}` WHERE id = ? LIMIT 1");
        $chk->execute([$id]);
        $r = $chk->fetch(PDO::FETCH_ASSOC);
        if ($r !== false && isset($r['membro_id']) && $r['membro_id'] !== null && trim((string) $r['membro_id']) !== '') {
            $membroParaDesvincular = (string) $r['membro_id'];
        }
    }
    try {
        $del = $pdo->prepare("DELETE FROM `{$tUsuarios}` WHERE id = ?");
        $del->execute([$id]);
        if ($del->rowCount() === 0) {
            throw new RuntimeException('Usuario Catequistas nao encontrado.');
        }
        membros_unlink_membro_sao_pedro_store_pastoral($pdo, $membroParaDesvincular);
        redirectWithMessage('success', 'Usuario Catequistas excluido.', ['pool' => 'ctq']);
    } catch (PDOException $e) {
        $msg = $e->getMessage();
        if (stripos($msg, 'foreign key') !== false || stripos($msg, '1451') !== false) {
            throw new RuntimeException(
                'Nao foi possivel excluir: existem registros vinculados. Use Desativar.'
            );
        }
        throw new RuntimeException('Erro ao excluir usuario Catequistas.');
    }
}

function logins_save_membros_native(PDO $pdo): void
{
    logins_native_assert_deprecated_pool_writable('membros');
    if (!logins_native_table_exists($pdo, 'membros_modulo_usuarios')) {
        throw new RuntimeException(
            'Tabela membros_modulo_usuarios nao encontrada. Execute modules/membros/database/criar_tabela_membros_modulo_usuarios.sql'
        );
    }

    $id = (int) ($_POST['native_id'] ?? 0);
    $username = trim($_POST['membros_username'] ?? '');
    $password = $_POST['membros_password'] ?? '';
    $nomeExibicao = trim($_POST['membros_nome_exibicao'] ?? '');
    $email = trim($_POST['membros_email'] ?? '');
    $papel = $_POST['membros_papel'] ?? 'coordenador';
    $ativo = isset($_POST['membros_ativo']) ? 1 : 0;
    $membroRaw = trim($_POST['membros_membro_id'] ?? '');

    if (strlen($username) < USERNAME_MIN_LENGTH) {
        throw new RuntimeException('O usuario deve ter pelo menos ' . USERNAME_MIN_LENGTH . ' caracteres.');
    }
    if (!in_array($papel, ['admin', 'coordenador', 'membro'], true)) {
        throw new RuntimeException('Papel invalido (admin, coordenador ou membro).');
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('E-mail invalido.');
    }
    if ($id <= 0 && strlen($password) < PASSWORD_MIN_LENGTH) {
        throw new RuntimeException('A senha deve ter pelo menos ' . PASSWORD_MIN_LENGTH . ' caracteres.');
    }
    if ($password !== '' && strlen($password) < PASSWORD_MIN_LENGTH) {
        throw new RuntimeException('A nova senha deve ter pelo menos ' . PASSWORD_MIN_LENGTH . ' caracteres.');
    }

    $membroId = $membroRaw === '' ? null : $membroRaw;
    if ($membroId !== null && !preg_match('/^[a-f0-9\-]{36}$/i', $membroId)) {
        throw new RuntimeException('ID do membro invalido (UUID).');
    }

    if ($membroId !== null) {
        $chk = $pdo->prepare('SELECT id FROM membros_membros WHERE id = ? LIMIT 1');
        $chk->execute([$membroId]);
        if (!$chk->fetch()) {
            throw new RuntimeException('Membro nao encontrado no cadastro Membros.');
        }
        $dupM = $pdo->prepare('SELECT id FROM membros_modulo_usuarios WHERE membro_id = ? AND id <> ? LIMIT 1');
        $dupM->execute([$membroId, $id]);
        if ($dupM->fetch()) {
            throw new RuntimeException('Este membro ja esta vinculado a outro login do modulo Membros.');
        }
    }

    $dup = $pdo->prepare('SELECT id FROM membros_modulo_usuarios WHERE username = ? AND id <> ? LIMIT 1');
    $dup->execute([$username, $id]);
    if ($dup->fetch()) {
        throw new RuntimeException('Ja existe um usuario neste modulo com este nome de login.');
    }

    $params = ['pool' => 'membros'];
    $nomeSql = $nomeExibicao === '' ? null : $nomeExibicao;
    $emailSql = $email === '' ? null : $email;

    if ($id > 0) {
        $membroAntigoMm = null;
        $peekMm = $pdo->prepare('SELECT membro_id FROM membros_modulo_usuarios WHERE id = ? LIMIT 1');
        $peekMm->execute([$id]);
        $rowMm = $peekMm->fetch(PDO::FETCH_ASSOC);
        if ($rowMm !== false && isset($rowMm['membro_id']) && $rowMm['membro_id'] !== null && trim((string) $rowMm['membro_id']) !== '') {
            $membroAntigoMm = (string) $rowMm['membro_id'];
        }
        $sets = ['username = ?', 'nome_exibicao = ?', 'email = ?', 'papel = ?', 'ativo = ?', 'membro_id = ?'];
        $vals = [$username, $nomeSql, $emailSql, $papel, $ativo, $membroId];
        if ($password !== '') {
            $sets[] = 'password = ?';
            $vals[] = password_hash($password, PASSWORD_DEFAULT);
        }
        $vals[] = $id;
        $sql = 'UPDATE membros_modulo_usuarios SET ' . implode(', ', $sets) . ' WHERE id = ?';
        $pdo->prepare($sql)->execute($vals);
        membros_sync_login_membro_pastoral_sao_pedro($pdo, $membroAntigoMm, $membroId);
        $params['edit_membros'] = $id;
        redirectWithMessage('success', 'Usuario do modulo Membros atualizado.', $params);
    }

    $pdo->prepare(
        'INSERT INTO membros_modulo_usuarios (username, password, membro_id, papel, nome_exibicao, email, ativo)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    )->execute([
        $username,
        password_hash($password, PASSWORD_DEFAULT),
        $membroId,
        $papel,
        $nomeSql,
        $emailSql,
        $ativo,
    ]);
    membros_sync_login_membro_pastoral_sao_pedro($pdo, null, $membroId);

    redirectWithMessage('success', 'Usuario do modulo Membros criado.', $params);
}

function logins_deactivate_membros_native(PDO $pdo): void
{
    $id = (int) ($_POST['native_id'] ?? 0);
    if ($id <= 0 || !logins_native_table_exists($pdo, 'membros_modulo_usuarios')) {
        throw new RuntimeException('Registro invalido.');
    }
    $pdo->prepare('UPDATE membros_modulo_usuarios SET ativo = 0 WHERE id = ?')->execute([$id]);
    redirectWithMessage('success', 'Usuario do modulo Membros desativado.', ['pool' => 'membros']);
}

function logins_delete_membros_native(PDO $pdo): void
{
    $id = (int) ($_POST['native_id'] ?? 0);
    if ($id <= 0 || !logins_native_table_exists($pdo, 'membros_modulo_usuarios')) {
        throw new RuntimeException('Registro invalido.');
    }
    $membroParaDesvincular = null;
    $chk = $pdo->prepare('SELECT membro_id FROM membros_modulo_usuarios WHERE id = ? LIMIT 1');
    $chk->execute([$id]);
    $r = $chk->fetch(PDO::FETCH_ASSOC);
    if ($r !== false && isset($r['membro_id']) && $r['membro_id'] !== null && trim((string) $r['membro_id']) !== '') {
        $membroParaDesvincular = (string) $r['membro_id'];
    }
    try {
        $del = $pdo->prepare('DELETE FROM membros_modulo_usuarios WHERE id = ?');
        $del->execute([$id]);
        if ($del->rowCount() === 0) {
            throw new RuntimeException('Usuario do modulo Membros nao encontrado.');
        }
        membros_unlink_membro_sao_pedro_store_pastoral($pdo, $membroParaDesvincular);
        redirectWithMessage('success', 'Usuario do modulo Membros excluido.', ['pool' => 'membros']);
    } catch (PDOException $e) {
        $msg = $e->getMessage();
        if (stripos($msg, 'foreign key') !== false || stripos($msg, '1451') !== false) {
            throw new RuntimeException(
                'Nao foi possivel excluir: existem registros vinculados. Use Desativar.'
            );
        }
        throw new RuntimeException('Erro ao excluir usuario do modulo Membros.');
    }
}

/** Process native POST actions; redirects internally and exits */
function logins_native_try_post(PDO $pdo, string $action): void
{
    switch ($action) {
        case 'save_cafe_native':
            logins_save_cafe_native($pdo);
            break;
        case 'deactivate_cafe_native':
            logins_deactivate_cafe_native($pdo);
            break;
        case 'delete_cafe_native':
            logins_delete_cafe_native($pdo);
            break;
        case 'save_lojinha_native':
            logins_save_lojinha_native($pdo);
            break;
        case 'deactivate_lojinha_native':
            logins_deactivate_lojinha_native($pdo);
            break;
        case 'delete_lojinha_native':
            logins_delete_lojinha_native($pdo);
            break;
        case 'save_bazar_native':
            logins_save_bazar_native($pdo);
            break;
        case 'deactivate_bazar_native':
            logins_deactivate_bazar_native($pdo);
            break;
        case 'delete_bazar_native':
            logins_delete_bazar_native($pdo);
            break;
        case 'save_ctq_native':
            logins_save_ctq_native($pdo);
            break;
        case 'deactivate_ctq_native':
            logins_deactivate_ctq_native($pdo);
            break;
        case 'delete_ctq_native':
            logins_delete_ctq_native($pdo);
            break;
        case 'save_membros_native':
            logins_save_membros_native($pdo);
            break;
        case 'deactivate_membros_native':
            logins_deactivate_membros_native($pdo);
            break;
        case 'delete_membros_native':
            logins_delete_membros_native($pdo);
            break;
        case 'save_unified_account':
            logins_save_unified_account($pdo);
            break;
        case 'deactivate_unified_account':
            logins_deactivate_unified_account($pdo);
            break;
        case 'delete_unified_account':
            logins_delete_unified_account($pdo);
            break;
        default:
            return;
    }
}
