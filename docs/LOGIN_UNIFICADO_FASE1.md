# Login unificado — Fases 1–6

## Modelo

- **1 e-mail + 1 senha** na tabela `users`
- Vínculos por módulo em `user_modulos` (`module_slug`, `grupo_id`, `native_user_id`, `extra_json`)
- Tabelas nativas permanecem como espelho operacional onde aplicável

## Módulos no login unificado

| Módulo | Espelho nativo | Sessão |
|--------|----------------|--------|
| Café, Loja, Bazar | Sim | `usuario_id` / POS |
| Catequistas | Sim | `usuario_id`, `area_acesso` |
| Membros | Sim | `module_*` via nativo |
| Pastoral Social | Sim (`ps_system_users`) | `user_id`, `tipo_acesso` |
| Obras | Sim (`obras_system_users`) | `user_id`, `tipo_acesso` |
| Secretaria, Eventos | **Não** | `module_*` via `users` |
| Sistema (Gerenciador) | **Não** | `login_manager_*` |

**Nota:** Pastoral e Obras usam a mesma chave genérica `user_id` na sessão PHP. Ao alternar entre esses módulos no mesmo navegador, faça logout ou use abas separadas.

## Migração

### Fases 1–4
Ver seções anteriores neste documento ou scripts em `database/run_migracao_unificar_logins_fase*.php`.

### Fase 5 (Eventos + Sistema)

```bash
php database/run_migracao_unificar_logins_fase5_portal.php
php database/seed_unificar_logins_fase5_portal.php
php database/revisar_migracao_unificar_logins_fase5_portal.php
```

### Fase 6a (Pastoral Social)

```bash
php database/run_migracao_unificar_logins_fase6a_pastoral.php
php database/seed_unificar_logins_fase6a_pastoral.php
php database/revisar_migracao_unificar_logins_fase6a_pastoral.php
```

### Fase 6b (Obras)

```bash
php database/run_migracao_unificar_logins_fase6b_obras.php
php database/seed_unificar_logins_fase6b_obras.php
php database/revisar_migracao_unificar_logins_fase6b_obras.php
```

## Onde entrar

| Entrada | URL |
|---------|-----|
| Login unificado | `auth/unified_login.php` |
| Dashboard | botão **Entrar no sistema** + cartões dos módulos |
| Gerenciador de logins | `auth/unified_login.php?module=sistema` |
| Pastoral Social | `auth/unified_login.php?module=pastoral-social` |
| Obras | `auth/unified_login.php?module=obras` |

## Cadastro

**Gerenciador de logins** → pool **Conta unificada**. Marque os módulos desejados na matriz. Sistema exige perfil **admin**. Pastoral e Obras exigem **tipo de acesso** (Administrador / Operador) e login username opcional.

## Eventos

Login unificado com `module_access='eventos'` na sessão. API de calendário (Membros) aceita sessões `eventos` e `membros`.

## Arquivos principais

- `config/unified_auth.php` — autenticação e bootstrap
- `config/module_accounts.php` — slugs e mapeamentos
- `config/unified_transition.php` — pools legados e fallback
