# Runbook de deploy — Gerencial Paroq

Guia curto para publicacao e banco (login unificado Fases 1–6b + schema Obras).

## Pre-requisitos

- Backup completo do banco e dos arquivos (`uploads/`, etc.).
- PHP CLI no servidor com acesso ao `config/database_connection.php`.
- Variaveis de ambiente ou defines de producao (ver secao **Flags prod**).
- **Nao** executar scripts de migracao em banco de producao sem janela e rollback planeado.

## Ordem dos scripts (banco)

Executar na raiz do projeto, **na ordem**, so apos backup. Cada fase: `run_migracao` → `seed` → `revisar` (quando existir).

| Ordem | Migracao (DDL) | Seed | Revisao |
|------:|-----------------|------|---------|
| 1 | `php database/run_migracao_unificar_logins_fase1.php` | `php database/seed_unificar_logins_fase1.php` | `php database/revisar_migracao_unificar_logins_fase1.php` |
| 2 | `php database/run_migracao_unificar_logins_fase2_ctq.php` | `php database/seed_unificar_logins_fase2_ctq.php` | *(sem script dedicado; use revisao geral no final)* |
| 3 | `php database/run_migracao_unificar_logins_fase3_secretaria.php` | `php database/seed_unificar_logins_fase3_secretaria.php` | `php database/revisar_migracao_unificar_logins_fase3_secretaria.php` |
| 4 | `php database/run_migracao_unificar_logins_fase4_membros.php` | `php database/seed_unificar_logins_fase4_membros.php` | `php database/revisar_migracao_unificar_logins_fase4_membros.php` |
| 5 | `php database/run_migracao_unificar_logins_fase5_portal.php` | `php database/seed_unificar_logins_fase5_portal.php` | `php database/revisar_migracao_unificar_logins_fase5_portal.php` |
| 6a | `php database/run_migracao_unificar_logins_fase6a_pastoral.php` | `php database/seed_unificar_logins_fase6a_pastoral.php` | `php database/revisar_migracao_unificar_logins_fase6a_pastoral.php` |
| — | `php database/run_migracao_obras_schema.php` | *(opcional)* `php database/run_migracao_obras_schema.php --sync-unificado` | — |
| 6b | `php database/run_migracao_unificar_logins_fase6b_obras.php` | `php database/seed_unificar_logins_fase6b_obras.php` | `php database/revisar_migracao_unificar_logins_fase6b_obras.php` |

**Fechamento (obrigatorio antes de liberar usuarios):**

```bash
php database/revisar_e_seed_admin_geral_unificado.php --review-only
php database/revisar_e_seed_admin_geral_unificado.php --admin-only
```

Use `--reset-password` no admin geral **somente** se a politica de senha exigir (evitar em prod sem comunicacao).

Documentacao detalhada: `docs/LOGIN_UNIFICADO_FASE1.md`, regressao: `docs/PLANO_REGRESSAO_PRODUCAO.md`.

## Flags prod

Definir no ambiente (Apache `SetEnv`, `.env` **fora do deploy**, ou `config` local no servidor):

| Variavel | Valor em producao | Efeito |
|----------|-------------------|--------|
| `LOGINS_LEGACY_POOLS` | `0` | Oculta pools legados no gerenciador de logins |
| `UNIFIED_NATIVE_FALLBACK_UNTIL` | `0` | Desliga fallback para login nativo apos falha no unified |
| `UNIFIED_LEGACY_PORTAL_LOGIN` | `0` | Desliga login portal legado por `users.module_access` |

Referencia: `config/unified_transition.php`.

## Checklist pre-deploy

- [ ] Backup DB + arquivos criticos
- [ ] Exclusoes aplicadas (`deploy/.deployignore` — sem `projetos-modulos/`, `.env`, `.git`, debug)
- [ ] Flags prod configuradas (`LOGINS_LEGACY_POOLS=0`, `UNIFIED_NATIVE_FALLBACK_UNTIL=0`)
- [ ] Migracoes 1→6b + schema Obras executadas na ordem; seeds concluidos
- [ ] `revisar_e_seed_admin_geral_unificado.php --review-only` **sem `[FAIL]`**
- [ ] Todas as `revisar_migracao_unificar_logins_fase*.php` aplicaveis **sem `[FAIL]`**
- [ ] Smoke: `auth/unified_login.php`, gerenciador Conta unificada, logout
- [ ] Plano de regressao (`docs/PLANO_REGRESSAO_PRODUCAO.md`) — Gate 0 aprovado

## Publicacao de arquivos

1. Sincronizar codigo respeitando `deploy/.deployignore`.
2. Se Obras usar Composer em prod: `composer install --no-dev` em `modules/obras/` (nao enviar `vendor/` do dev).
3. Permissoes de escrita em pastas de upload dos modulos.
4. **Nao** enviar `.htaccess` na raiz do GerencialParoq (Locaweb retorna Error 500). Pasta `projetos-modulos/` ja fica fora do deploy via `.deployignore`. Regras opcionais: `deploy/htaccess.security` (somente se o servidor suportar).

## Pos-deploy

- Monitorar logs PHP/Apache nas primeiras horas.
- Validar login admin geral e um usuario por modulo critico.
- Documentar versao/data do deploy e scripts SQL executados.
