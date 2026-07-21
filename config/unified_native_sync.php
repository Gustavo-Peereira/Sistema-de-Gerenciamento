<?php
declare(strict_types=1);

require_once __DIR__ . '/module_accounts.php';

function unified_native_table_for_slug(string $moduleSlug): string
{
    if ($moduleSlug === 'ctq') {
        require_once __DIR__ . '/../modules/Catequistas/config/database.php';

        return ctq_t('usuarios');
    }
    if ($moduleSlug === 'membros') {
        return 'membros_modulo_usuarios';
    }
    if ($moduleSlug === 'pastoral_social') {
        require_once __DIR__ . '/../modules/pastoral_social/config/database.php';

        return ps_tbl('system_users');
    }
    if ($moduleSlug === 'obras') {
        return 'obras_system_users';
    }

    $map = [
        'cafe' => 'cafe_usuarios',
        'loja' => 'loja_usuarios',
        'bazar' => 'bazar_usuarios',
    ];
    if (!isset($map[$moduleSlug])) {
        throw new InvalidArgumentException('Modulo invalido: ' . $moduleSlug);
    }

    return $map[$moduleSlug];
}

function unified_table_exists(PDO $pdo, string $table): bool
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

function unified_is_enabled(PDO $pdo): bool
{
    return unified_table_exists($pdo, 'user_modulos');
}

function unified_users_has_membro_id(PDO $pdo): bool
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    try {
        $st = $pdo->query("SHOW COLUMNS FROM users LIKE 'membro_id'");
        $cache = (bool) $st->fetch();
    } catch (PDOException $e) {
        $cache = false;
    }

    return $cache;
}

function unified_user_modulos_has_extra_json(PDO $pdo): bool
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    try {
        $st = $pdo->query("SHOW COLUMNS FROM user_modulos LIKE 'extra_json'");
        $cache = (bool) $st->fetch();
    } catch (PDOException $e) {
        $cache = false;
    }

    return $cache;
}

function unified_native_has_membro_id(PDO $pdo, string $nativeTable): bool
{
    try {
        $st = $pdo->query("SHOW COLUMNS FROM `{$nativeTable}` LIKE 'membro_id'");

        return (bool) $st->fetch();
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * @return array<string, mixed>
 */
function unified_decode_extra_json(?string $json): array
{
    if ($json === null || trim($json) === '') {
        return [];
    }
    $data = json_decode($json, true);

    return is_array($data) ? $data : [];
}

function unified_sync_ctq_permissions(PDO $pdo, int $nativeUserId, string $tipoUsuario): void
{
    require_once __DIR__ . '/../modules/Catequistas/config/database_helper.php';
    ensureSistemaDinamico($pdo);

    $tPerm = ctq_t('permissoes_usuarios');
    if (!unified_table_exists($pdo, $tPerm)) {
        return;
    }
    $chk = $pdo->prepare("SELECT usuario_id FROM `{$tPerm}` WHERE usuario_id = ? LIMIT 1");
    $chk->execute([$nativeUserId]);
    if (!$chk->fetch()) {
        $excluirCrismando = ($tipoUsuario === 'catequista') ? 0 : 1;
        $excluirEncontro = ($tipoUsuario === 'catequista') ? 0 : 1;
        $acessoCfg = ($tipoUsuario === 'admin') ? 1 : 0;
        $pdo->prepare("INSERT INTO `{$tPerm}` (
            usuario_id, acesso_dashboard, acesso_lista_presenca, acesso_encontros,
            acesso_documentacao, acesso_configuracoes, mostrar_importar_csv_documentacao,
            mostrar_importar_csv_presenca, criar_crismando, editar_crismando, excluir_crismando,
            criar_encontro, editar_encontro, excluir_encontro, marcar_presenca, concluir_encontro
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")->execute([
            $nativeUserId, 1, 1, 1, 1, $acessoCfg, 0, 0, 1, 1, $excluirCrismando, 1, 1, $excluirEncontro, 1, 1,
        ]);
    }
    $acessoCfg = ($tipoUsuario === 'admin') ? 1 : 0;
    $pdo->prepare("UPDATE `{$tPerm}` SET acesso_configuracoes = ? WHERE usuario_id = ?")
        ->execute([$acessoCfg, $nativeUserId]);
}

function unified_sync_ctq_native(PDO $pdo, array $user, array $modRow): int
{
    require_once __DIR__ . '/../modules/Catequistas/config/database_helper.php';
    require_once __DIR__ . '/../modules/Catequistas/config/ctq_usuario_membro.php';

    $nativeTable = unified_native_table_for_slug('ctq');
    if (!unified_table_exists($pdo, $nativeTable)) {
        throw new RuntimeException('Tabela Catequistas ausente.');
    }

    $extra = unified_decode_extra_json($modRow['extra_json'] ?? null);
    $email = strtolower(trim((string) $user['email']));
    $tipoUsuario = (string) ($extra['tipo_usuario'] ?? 'catequista');
    $areaAcesso = (string) ($extra['area_acesso'] ?? 'crisma');
    if ($tipoUsuario === 'admin') {
        $areaAcesso = 'geral';
    }
    $loginUsuario = trim((string) ($extra['login_usuario'] ?? ''));
    if ($loginUsuario === '') {
        $loginUsuario = strstr($email, '@', true) ?: $email;
    }
    $nome = trim((string) ($user['full_name'] ?? ''));
    if ($nome === '') {
        $nome = $loginUsuario;
    }
    $membroId = $user['membro_id'] ?? null;
    $ativo = (int) $modRow['is_active'] === 1 && (int) $user['is_active'] === 1 ? 1 : 0;
    $hasMembroCol = unified_native_has_membro_id($pdo, $nativeTable);

    $nativeId = $modRow['native_user_id'] !== null ? (int) $modRow['native_user_id'] : 0;
    if ($nativeId <= 0) {
        $find = $pdo->prepare("SELECT id FROM `{$nativeTable}` WHERE usuario = ? OR email = ? LIMIT 1");
        $find->execute([$loginUsuario, $email]);
        $found = $find->fetchColumn();
        if ($found) {
            $nativeId = (int) $found;
        }
    }

    if ($nativeId > 0) {
        $sets = ['usuario = ?', 'nome_completo = ?', 'email = ?', 'senha = ?', 'tipo_usuario = ?', 'area_acesso = ?', 'ativo = ?'];
        $vals = [$loginUsuario, $nome, $email, $user['password'], $tipoUsuario, $areaAcesso, $ativo];
        if ($hasMembroCol) {
            $sets[] = 'membro_id = ?';
            $vals[] = $membroId;
        }
        $vals[] = $nativeId;
        $pdo->prepare('UPDATE `' . $nativeTable . '` SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($vals);
    } else {
        $cols = ['usuario', 'nome_completo', 'email', 'senha', 'tipo_usuario', 'area_acesso', 'ativo'];
        $ph = ['?', '?', '?', '?', '?', '?', '?'];
        $vals = [$loginUsuario, $nome, $email, $user['password'], $tipoUsuario, $areaAcesso, $ativo];
        if ($hasMembroCol) {
            $cols[] = 'membro_id';
            $ph[] = '?';
            $vals[] = $membroId;
        }
        $pdo->prepare(
            'INSERT INTO `' . $nativeTable . '` (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $ph) . ')'
        )->execute($vals);
        $nativeId = (int) $pdo->lastInsertId();
    }

    unified_sync_ctq_permissions($pdo, $nativeId, $tipoUsuario);

    if ((int) ($modRow['native_user_id'] ?? 0) !== $nativeId) {
        $pdo->prepare('UPDATE user_modulos SET native_user_id = ? WHERE id = ?')->execute([$nativeId, (int) $modRow['id']]);
    }

    return $nativeId;
}

function unified_sync_membros_native(PDO $pdo, array $user, array $modRow): int
{
    require_once __DIR__ . '/../modules/membros/includes/auto_link_sao_pedro_store.php';

    $nativeTable = unified_native_table_for_slug('membros');
    if (!unified_table_exists($pdo, $nativeTable)) {
        throw new RuntimeException('Tabela membros_modulo_usuarios ausente.');
    }

    $extra = unified_decode_extra_json($modRow['extra_json'] ?? null);
    $email = strtolower(trim((string) $user['email']));
    $papel = (string) ($extra['papel'] ?? '');
    if ($papel === '' || !in_array($papel, ['admin', 'coordenador', 'membro'], true)) {
        $papel = (($user['role'] ?? 'user') === 'admin') ? 'admin' : 'coordenador';
    }
    $loginUsername = trim((string) ($extra['login_username'] ?? ''));
    if ($loginUsername === '') {
        $loginUsername = strstr($email, '@', true) ?: $email;
    }
    $nomeExibicao = trim((string) ($user['full_name'] ?? ''));
    if ($nomeExibicao === '') {
        $nomeExibicao = $loginUsername;
    }
    $membroId = $user['membro_id'] ?? null;
    $ativo = (int) $modRow['is_active'] === 1 && (int) $user['is_active'] === 1 ? 1 : 0;

    $nativeId = $modRow['native_user_id'] !== null ? (int) $modRow['native_user_id'] : 0;
    if ($nativeId <= 0) {
        $find = $pdo->prepare("SELECT id FROM `{$nativeTable}` WHERE username = ? OR email = ? LIMIT 1");
        $find->execute([$loginUsername, $email]);
        $found = $find->fetchColumn();
        if ($found) {
            $nativeId = (int) $found;
        }
    }

    $membroAntigo = null;
    if ($nativeId > 0) {
        $peek = $pdo->prepare("SELECT membro_id FROM `{$nativeTable}` WHERE id = ? LIMIT 1");
        $peek->execute([$nativeId]);
        $rowOld = $peek->fetch(PDO::FETCH_ASSOC);
        if ($rowOld && !empty($rowOld['membro_id'])) {
            $membroAntigo = (string) $rowOld['membro_id'];
        }
        $pdo->prepare("UPDATE `{$nativeTable}` SET username = ?, password = ?, membro_id = ?, papel = ?, nome_exibicao = ?, email = ?, ativo = ? WHERE id = ?")
            ->execute([$loginUsername, $user['password'], $membroId, $papel, $nomeExibicao, $email, $ativo, $nativeId]);
    } else {
        $pdo->prepare("INSERT INTO `{$nativeTable}` (username, password, membro_id, papel, nome_exibicao, email, ativo) VALUES (?, ?, ?, ?, ?, ?, ?)")
            ->execute([$loginUsername, $user['password'], $membroId, $papel, $nomeExibicao, $email, $ativo]);
        $nativeId = (int) $pdo->lastInsertId();
    }

    membros_sync_login_membro_pastoral_sao_pedro($pdo, $membroAntigo, $membroId);

    if ((int) ($modRow['native_user_id'] ?? 0) !== $nativeId) {
        $pdo->prepare('UPDATE user_modulos SET native_user_id = ? WHERE id = ?')->execute([$nativeId, (int) $modRow['id']]);
    }

    return $nativeId;
}

function unified_sync_pastoral_native(PDO $pdo, array $user, array $modRow): int
{
    return unified_sync_tipo_acesso_native($pdo, $user, $modRow, 'pastoral_social');
}

function unified_sync_obras_native(PDO $pdo, array $user, array $modRow): int
{
    return unified_sync_tipo_acesso_native($pdo, $user, $modRow, 'obras');
}

/**
 * Espelho ps_system_users / obras_system_users (tipo_acesso + login_username).
 */
function unified_sync_tipo_acesso_native(PDO $pdo, array $user, array $modRow, string $moduleSlug): int
{
    $nativeTable = unified_native_table_for_slug($moduleSlug);
    if (!unified_table_exists($pdo, $nativeTable)) {
        throw new RuntimeException('Tabela nativa ausente: ' . $nativeTable);
    }

    $extra = unified_decode_extra_json($modRow['extra_json'] ?? null);
    $email = strtolower(trim((string) $user['email']));
    $tipoAcesso = (string) ($extra['tipo_acesso'] ?? 'Operador');
    if (!in_array($tipoAcesso, ['Administrador', 'Operador'], true)) {
        $tipoAcesso = 'Operador';
    }
    $loginUsername = trim((string) ($extra['login_username'] ?? ''));
    if ($loginUsername === '') {
        $loginUsername = strstr($email, '@', true) ?: $email;
    }
    $nomeCompleto = trim((string) ($user['full_name'] ?? ''));
    if ($nomeCompleto === '') {
        $nomeCompleto = $loginUsername;
    }
    $ativo = (int) $modRow['is_active'] === 1 && (int) $user['is_active'] === 1 ? 1 : 0;

    $nativeId = $modRow['native_user_id'] !== null ? (int) $modRow['native_user_id'] : 0;
    if ($nativeId <= 0) {
        $find = $pdo->prepare("SELECT id FROM `{$nativeTable}` WHERE username = ? LIMIT 1");
        $find->execute([$loginUsername]);
        $found = $find->fetchColumn();
        if ($found) {
            $nativeId = (int) $found;
        }
    }

    if ($nativeId > 0) {
        $pdo->prepare("UPDATE `{$nativeTable}` SET username = ?, password = ?, nome_completo = ?, tipo_acesso = ?, ativo = ? WHERE id = ?")
            ->execute([$loginUsername, $user['password'], $nomeCompleto, $tipoAcesso, $ativo, $nativeId]);
    } else {
        $pdo->prepare("INSERT INTO `{$nativeTable}` (username, password, nome_completo, tipo_acesso, ativo) VALUES (?, ?, ?, ?, ?)")
            ->execute([$loginUsername, $user['password'], $nomeCompleto, $tipoAcesso, $ativo]);
        $nativeId = (int) $pdo->lastInsertId();
    }

    if ((int) ($modRow['native_user_id'] ?? 0) !== $nativeId) {
        $pdo->prepare('UPDATE user_modulos SET native_user_id = ? WHERE id = ?')->execute([$nativeId, (int) $modRow['id']]);
    }

    return $nativeId;
}

/**
 * Garante linha espelho em {mod}_usuarios e retorna native_user_id.
 */
function unified_sync_module_native(PDO $pdo, int $userId, string $moduleSlug): int
{
    if (!unified_is_enabled($pdo)) {
        throw new RuntimeException('Login unificado nao configurado (user_modulos ausente).');
    }

    $moduleSlug = strtolower(trim($moduleSlug));
    if (!in_array($moduleSlug, gerencial_unified_module_slugs(), true)) {
        throw new InvalidArgumentException('Modulo unificado invalido.');
    }

    $stUser = $pdo->prepare('SELECT id, email, password, full_name, membro_id, is_active FROM users WHERE id = ? LIMIT 1');
    $stUser->execute([$userId]);
    $user = $stUser->fetch(PDO::FETCH_ASSOC);
    if (!$user || empty($user['email'])) {
        throw new RuntimeException('Conta unificada sem e-mail valido.');
    }

    $stMod = $pdo->prepare(
        'SELECT id, grupo_id, native_user_id, is_active, extra_json FROM user_modulos WHERE user_id = ? AND module_slug = ? LIMIT 1'
    );
    $stMod->execute([$userId, $moduleSlug]);
    $modRow = $stMod->fetch(PDO::FETCH_ASSOC);
    if (!$modRow) {
        throw new RuntimeException('Usuario sem vinculo no modulo ' . $moduleSlug . '.');
    }

    if ($moduleSlug === 'ctq') {
        return unified_sync_ctq_native($pdo, $user, $modRow);
    }
    if ($moduleSlug === 'membros') {
        return unified_sync_membros_native($pdo, $user, $modRow);
    }
    if ($moduleSlug === 'pastoral_social') {
        return unified_sync_pastoral_native($pdo, $user, $modRow);
    }
    if ($moduleSlug === 'obras') {
        return unified_sync_obras_native($pdo, $user, $modRow);
    }

    $nativeTable = unified_native_table_for_slug($moduleSlug);
    if (!unified_table_exists($pdo, $nativeTable)) {
        throw new RuntimeException('Tabela nativa ausente: ' . $nativeTable);
    }

    $email = strtolower(trim((string) $user['email']));
    $nome = trim((string) ($user['full_name'] ?? ''));
    if ($nome === '') {
        $nome = strstr($email, '@', true) ?: $email;
    }
    $grupoId = $modRow['grupo_id'] !== null ? (int) $modRow['grupo_id'] : null;
    $ativo = (int) $modRow['is_active'] === 1 && (int) $user['is_active'] === 1 ? 1 : 0;
    $membroId = $user['membro_id'] ?? null;
    $hasMembroCol = unified_native_has_membro_id($pdo, $nativeTable);

    $nativeId = $modRow['native_user_id'] !== null ? (int) $modRow['native_user_id'] : 0;
    if ($nativeId <= 0) {
        $find = $pdo->prepare("SELECT id FROM `{$nativeTable}` WHERE email = ? LIMIT 1");
        $find->execute([$email]);
        $found = $find->fetchColumn();
        if ($found) {
            $nativeId = (int) $found;
        }
    }

    if ($nativeId > 0) {
        $sets = ['nome = ?', 'email = ?', 'senha = ?', 'grupo_id = ?', 'ativo = ?'];
        $vals = [$nome, $email, $user['password'], $grupoId, $ativo];
        if ($hasMembroCol) {
            $sets[] = 'membro_id = ?';
            $vals[] = $membroId;
        }
        $vals[] = $nativeId;
        $pdo->prepare('UPDATE `' . $nativeTable . '` SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($vals);
    } else {
        $cols = ['nome', 'email', 'senha', 'grupo_id', 'ativo'];
        $ph = ['?', '?', '?', '?', '?'];
        $vals = [$nome, $email, $user['password'], $grupoId, $ativo];
        if ($hasMembroCol) {
            $cols[] = 'membro_id';
            $ph[] = '?';
            $vals[] = $membroId;
        }
        $pdo->prepare(
            'INSERT INTO `' . $nativeTable . '` (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $ph) . ')'
        )->execute($vals);
        $nativeId = (int) $pdo->lastInsertId();
    }

    if ($nativeId > 0 && (int) ($modRow['native_user_id'] ?? 0) !== $nativeId) {
        $pdo->prepare('UPDATE user_modulos SET native_user_id = ? WHERE id = ?')->execute([$nativeId, (int) $modRow['id']]);
    }

    return $nativeId;
}

/**
 * @param array<string, array{enabled:bool,grupo_id:?int,is_active:int}> $modules
 */
function unified_sync_all_modules_for_user(PDO $pdo, int $userId, array $modules): void
{
    foreach (gerencial_unified_native_mirror_slugs() as $slug) {
        if (empty($modules[$slug]['enabled'])) {
            continue;
        }
        unified_sync_module_native($pdo, $userId, $slug);
    }
}

/**
 * Propaga alterações de membros_modulo_usuarios → users + user_modulos (login unificado).
 * Necessário quando o admin edita login/senha pela aba "Usuários do módulo".
 */
function membros_modulo_push_native_to_unified(PDO $pdo, int $nativeId): void
{
    if ($nativeId <= 0 || !unified_is_enabled($pdo) || !unified_table_exists($pdo, 'user_modulos')) {
        return;
    }

    $st = $pdo->prepare(
        'SELECT id, username, password, membro_id, papel, nome_exibicao, email, ativo
         FROM membros_modulo_usuarios WHERE id = ? LIMIT 1'
    );
    $st->execute([$nativeId]);
    $native = $st->fetch(PDO::FETCH_ASSOC);
    if (!$native) {
        return;
    }

    $username = trim((string) ($native['username'] ?? ''));
    $papel = (string) ($native['papel'] ?? 'coordenador');
    if (!in_array($papel, ['admin', 'coordenador', 'membro'], true)) {
        $papel = 'coordenador';
    }
    $nomeExibicao = trim((string) ($native['nome_exibicao'] ?? ''));
    if ($nomeExibicao === '') {
        $nomeExibicao = $username;
    }
    $membroId = !empty($native['membro_id']) ? (string) $native['membro_id'] : null;
    $ativo = (int) ($native['ativo'] ?? 0) === 1 ? 1 : 0;

    $email = strtolower(trim((string) ($native['email'] ?? '')));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $email = strtolower(preg_replace('/[^a-z0-9._-]/i', '', $username)) . '@membros.paroquia.local';
    }

    $stUm = $pdo->prepare(
        'SELECT id, user_id FROM user_modulos WHERE module_slug = ? AND native_user_id = ? LIMIT 1'
    );
    $stUm->execute(['membros', $nativeId]);
    $modRow = $stUm->fetch(PDO::FETCH_ASSOC);

    $userId = $modRow ? (int) $modRow['user_id'] : 0;
    if ($userId <= 0) {
        $stByEmail = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stByEmail->execute([$email]);
        $userId = (int) ($stByEmail->fetchColumn() ?: 0);
    }

    if ($userId <= 0) {
        $role = $papel === 'admin' ? 'admin' : 'user';
        if (unified_users_has_membro_id($pdo)) {
            $pdo->prepare(
                'INSERT INTO users (username, password, full_name, email, membro_id, module_access, role, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$email, $native['password'], $nomeExibicao, $email, $membroId, 'membros', $role, $ativo]);
        } else {
            $pdo->prepare(
                'INSERT INTO users (username, password, full_name, email, module_access, role, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([$email, $native['password'], $nomeExibicao, $email, 'membros', $role, $ativo]);
        }
        $userId = (int) $pdo->lastInsertId();
    } else {
        $sets = ['password = ?', 'full_name = ?', 'email = ?', 'is_active = ?'];
        $vals = [$native['password'], $nomeExibicao, $email, $ativo];
        if (unified_users_has_membro_id($pdo)) {
            $sets[] = 'membro_id = ?';
            $vals[] = $membroId;
        }
        $vals[] = $userId;
        $pdo->prepare('UPDATE users SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($vals);
    }

    $extra = json_encode([
        'papel' => $papel,
        'login_username' => $username,
    ], JSON_UNESCAPED_UNICODE);

    if ($modRow) {
        if (unified_user_modulos_has_extra_json($pdo)) {
            $pdo->prepare('UPDATE user_modulos SET extra_json = ?, is_active = ? WHERE id = ?')
                ->execute([$extra, $ativo, (int) $modRow['id']]);
        } else {
            $pdo->prepare('UPDATE user_modulos SET is_active = ? WHERE id = ?')
                ->execute([$ativo, (int) $modRow['id']]);
        }
    } else {
        if (unified_user_modulos_has_extra_json($pdo)) {
            $pdo->prepare(
                'INSERT INTO user_modulos (user_id, module_slug, grupo_id, native_user_id, extra_json, is_active)
                 VALUES (?, ?, NULL, ?, ?, ?)'
            )->execute([$userId, 'membros', $nativeId, $extra, $ativo]);
        } else {
            $pdo->prepare(
                'INSERT INTO user_modulos (user_id, module_slug, native_user_id, is_active)
                 VALUES (?, ?, ?, ?)'
            )->execute([$userId, 'membros', $nativeId, $ativo]);
        }
    }
}

/**
 * Valida senha contra membros_modulo_usuarios e, se houver, a conta unificada (users).
 */
function membros_modulo_verify_password(PDO $pdo, int $nativeId, string $plainPassword): bool
{
    if ($nativeId <= 0 || $plainPassword === '') {
        return false;
    }

    $st = $pdo->prepare('SELECT password FROM membros_modulo_usuarios WHERE id = ? LIMIT 1');
    $st->execute([$nativeId]);
    $nativeHash = $st->fetchColumn();
    if (is_string($nativeHash) && $nativeHash !== '' && password_verify($plainPassword, $nativeHash)) {
        return true;
    }

    if (!unified_is_enabled($pdo) || !unified_table_exists($pdo, 'user_modulos')) {
        return false;
    }

    $stUm = $pdo->prepare(
        'SELECT user_id FROM user_modulos WHERE module_slug = ? AND native_user_id = ? LIMIT 1'
    );
    $stUm->execute(['membros', $nativeId]);
    $userId = (int) ($stUm->fetchColumn() ?: 0);
    if ($userId <= 0) {
        return false;
    }

    $stU = $pdo->prepare('SELECT password FROM users WHERE id = ? LIMIT 1');
    $stU->execute([$userId]);
    $userHash = $stU->fetchColumn();

    return is_string($userHash) && $userHash !== '' && password_verify($plainPassword, $userHash);
}

/**
 * Propaga alterações de users → membros_modulo_usuarios (perfil com conta unificada).
 */
function membros_modulo_pull_unified_to_native(
    PDO $pdo,
    int $userId,
    ?string $passwordHash = null,
    ?string $nomeExibicao = null,
    ?string $email = null
): void {
    if ($userId <= 0 || !unified_table_exists($pdo, 'user_modulos')) {
        return;
    }

    $stUm = $pdo->prepare(
        'SELECT native_user_id FROM user_modulos WHERE user_id = ? AND module_slug = ? LIMIT 1'
    );
    $stUm->execute([$userId, 'membros']);
    $nativeId = (int) ($stUm->fetchColumn() ?: 0);
    if ($nativeId <= 0) {
        return;
    }

    $sets = [];
    $params = [];
    if ($passwordHash !== null && $passwordHash !== '') {
        $sets[] = 'password = ?';
        $params[] = $passwordHash;
    }
    if ($nomeExibicao !== null) {
        $sets[] = 'nome_exibicao = ?';
        $params[] = $nomeExibicao === '' ? null : $nomeExibicao;
    }
    if ($email !== null) {
        $sets[] = 'email = ?';
        $params[] = $email === '' ? null : $email;
    }
    if ($sets === []) {
        return;
    }

    $params[] = $nativeId;
    $pdo->prepare('UPDATE membros_modulo_usuarios SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($params);
}
