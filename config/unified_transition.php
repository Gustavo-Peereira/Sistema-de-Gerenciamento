<?php
declare(strict_types=1);

/**
 * Política de transição — login unificado Fase 1+.
 *
 * LOGINS_LEGACY_POOLS: '0' oculta pools legados cafe/lojinha/bazar/ctq no gerenciador.
 * UNIFIED_NATIVE_FALLBACK_UNTIL: data (Y-m-d) até quando login nativo aceita fallback
 *   após falha no unified (Café/Loja/Bazar). Após esta data, só unified.
 */

function logins_legacy_pools_enabled(): bool
{
    if (defined('LOGINS_LEGACY_POOLS')) {
        return LOGINS_LEGACY_POOLS !== '0' && LOGINS_LEGACY_POOLS !== 0;
    }
    $env = getenv('LOGINS_LEGACY_POOLS');
    if ($env !== false) {
        return $env !== '0';
    }

    return false;
}

/** CRUD pool users (portal module_access) — desativado; use Conta unificada. */
function logins_legacy_users_pool_enabled(): bool
{
    return false;
}

/** Login por username + users.module_access (portal legado). */
function unified_legacy_portal_login_allowed(): bool
{
    if (defined('UNIFIED_LEGACY_PORTAL_LOGIN')) {
        return UNIFIED_LEGACY_PORTAL_LOGIN !== '0' && UNIFIED_LEGACY_PORTAL_LOGIN !== 0;
    }
    $env = getenv('UNIFIED_LEGACY_PORTAL_LOGIN');
    if ($env !== false) {
        return $env !== '0';
    }

    return false;
}

/** Pools nativos deprecados (Fase 1 + CTQ Fase 2 + Membros Fase 4). */
function logins_deprecated_native_pools(): array
{
    return ['cafe', 'lojinha', 'bazar', 'ctq', 'membros'];
}

function logins_pool_is_deprecated(string $pool): bool
{
    return in_array($pool, logins_deprecated_native_pools(), true);
}

function unified_native_fallback_allowed(): bool
{
    $until = defined('UNIFIED_NATIVE_FALLBACK_UNTIL')
        ? (string) UNIFIED_NATIVE_FALLBACK_UNTIL
        : (getenv('UNIFIED_NATIVE_FALLBACK_UNTIL') ?: '2026-06-15');

    if ($until === '' || $until === '0') {
        return false;
    }

    try {
        $deadline = new DateTimeImmutable($until . ' 23:59:59');
    } catch (Exception $e) {
        return true;
    }

    return new DateTimeImmutable('now') <= $deadline;
}
