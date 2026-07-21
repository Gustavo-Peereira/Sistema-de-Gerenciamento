<?php
declare(strict_types=1);

/**
 * Lista única de slugs aceitos pelo login genérico (auth/login.php).
 */
function gerencial_module_login_slugs(): array
{
    return [
        'bazar',
        'lojinha',
        'cafe',
        'pastoral-social',
        'obras',
        'membros',
        'catequese',
        'secretaria',
        'eventos',
        'logins',
    ];
}

/** Slugs com login unificado (users + user_modulos). */
function gerencial_unified_module_slugs(): array
{
    return ['cafe', 'loja', 'bazar', 'ctq', 'secretaria', 'membros', 'eventos', 'sistema', 'pastoral_social', 'obras'];
}

/** Slugs unificados com espelho em tabela nativa ({mod}_usuarios). */
function gerencial_unified_native_mirror_slugs(): array
{
    return ['cafe', 'loja', 'bazar', 'ctq', 'membros', 'pastoral_social', 'obras'];
}

/** Mapeia slug do portal para slug interno unificado. */
function gerencial_portal_slug_to_unified(?string $portalSlug): ?string
{
    $map = [
        'cafe' => 'cafe',
        'lojinha' => 'loja',
        'bazar' => 'bazar',
        'catequese' => 'ctq',
        'secretaria' => 'secretaria',
        'membros' => 'membros',
        'eventos' => 'eventos',
        'pastoral-social' => 'pastoral_social',
        'obras' => 'obras',
        'logins' => 'sistema',
    ];
    $portalSlug = $portalSlug ?? '';

    return $map[$portalSlug] ?? null;
}

/** Resolve slug unificado a partir do portal ou slug interno (?module=sistema). */
function gerencial_resolve_unified_pref_module(?string $raw): ?string
{
    $mapped = gerencial_portal_slug_to_unified($raw);
    if ($mapped !== null) {
        return $mapped;
    }
    $raw = strtolower(trim($raw ?? ''));
    if ($raw !== '' && in_array($raw, gerencial_unified_module_slugs(), true)) {
        return $raw;
    }

    return null;
}

/** Slug unificado → pasta em modules/ */
function gerencial_unified_module_folder(string $unifiedSlug): string
{
    $map = [
        'cafe' => 'cafe',
        'loja' => 'loja',
        'bazar' => 'bazar',
        'ctq' => 'Catequistas',
    ];

    return $map[$unifiedSlug] ?? $unifiedSlug;
}

function gerencial_module_account_editable_slugs(): array
{
    return array_merge(gerencial_module_login_slugs(), ['sistema']);
}

function gerencial_module_account_labels(): array
{
    return [
        'bazar' => 'Bazar',
        'lojinha' => 'Lojinha',
        'cafe' => 'Café',
        'pastoral-social' => 'Pastoral Social',
        'obras' => 'Controle de Obras',
        'membros' => 'Cadastro de Membros',
        'catequese' => 'Catequese',
        'secretaria' => 'Secretaria',
        'eventos' => 'Eventos',
        'logins' => 'Gerenciar Logins',
        'sistema' => 'Sistema (administração de logins)',
    ];
}

function gerencial_unified_module_labels(): array
{
    return [
        'cafe' => 'Café',
        'loja' => 'São Pedro Store (Loja)',
        'bazar' => 'Bazar',
        'ctq' => 'Catequistas',
        'secretaria' => 'Secretaria',
        'membros' => 'Cadastro de Membros',
        'eventos' => 'Eventos',
        'sistema' => 'Gerenciador de Logins',
        'pastoral_social' => 'Pastoral Social',
        'obras' => 'Controle de Obras',
    ];
}

/** Slugs unificados que usam grupo_id (cafe/loja/bazar). */
function gerencial_unified_grupo_module_slugs(): array
{
    return ['cafe', 'loja', 'bazar'];
}

/** Slug unificado com configuração extra_json (CTQ, Membros). */
function gerencial_unified_extra_module_slugs(): array
{
    return ['ctq', 'membros', 'pastoral_social', 'obras'];
}
