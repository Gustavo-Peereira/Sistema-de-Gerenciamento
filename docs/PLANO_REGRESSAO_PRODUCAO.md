# Plano de Regressão — Produção

**Projeto:** Gerencial Paroq  
**Escopo:** Login unificado (Fases 1–6), gerenciador somente **Conta unificada**, fallbacks legados **desativados por padrão**  
**Versão do plano:** 2026-06-05  
**Uso:** Executar manualmente antes de deploy em produção. Preencher colunas **OK / NOK / Bloqueado** e anotar evidências (print, horário, executor).

---

## 1. Contexto e premissas

| Item | Estado esperado em produção |
|------|-----------------------------|
| Autenticação | E-mail + senha na tabela `users`; vínculos em `user_modulos` |
| Gerenciador de logins | Pool **Conta unificada** apenas; pools legados ocultos (`LOGINS_LEGACY_POOLS=0`) |
| Fallback nativo pós-falha unified | **Desligado** (`UNIFIED_NATIVE_FALLBACK_UNTIL` vazio ou `0`, ou data já vencida) |
| Login portal legado (`users.module_access`) | **Desligado** (`UNIFIED_LEGACY_PORTAL_LOGIN=0`) |
| Entrada principal | `auth/unified_login.php` e cartões do `dashboard.html` |
| Pastoral ↔ Obras | Mesma chave `user_id` na sessão — alternar módulos exige logout ou abas separadas |

**Base URL de teste:** substitua `{BASE}` por `http://localhost/PROJETOS/GerencialParoq/` (ou URL de homologação).

---

## 2. Contas de teste (pré-condição global)

Executar **antes** da matriz:

```bash
php database/revisar_e_seed_admin_geral_unificado.php --review-only
php database/revisar_e_seed_admin_geral_unificado.php --admin-only
```

| Conta | E-mail | Senha | Uso |
|-------|--------|-------|-----|
| **Admin geral** | `admin_geral@gerencial.com` | `AdminGeral@2026` | Todos os módulos; smoke completo |
| **Módulo único** | `qa_modulo_unico@gerencial.com` | `QaModulo@2026` | Criar no Gerenciador com **apenas 1** módulo (ex.: Café) |
| **Sem módulo alvo** | `qa_sem_modulo@gerencial.com` | `QaSemMod@2026` | Conta ativa **sem** o módulo que será testado (negativo) |
| **Último admin Sistema** | Reservar cenário | — | Manter **somente** `admin_geral` com módulo Sistema ativo durante teste NEG-04 |

> **Bloqueado:** se `revisar_e_seed_admin_geral_unificado.php` retornar `[FAIL]`, não avançar além do **Gate 0**.

---

## 3. Ordem de execução e Gates

Executar na ordem abaixo. **Qualquer NOK em gate bloqueante impede avanço.**

| Gate | Nome | Critério de passagem | Bloqueante? |
|------|------|----------------------|-------------|
| **0** | Revisão SQL | Todos os scripts `revisar_*.php` sem `[FAIL]`; admin geral existe | **Sim** |
| **1** | Auth | Login unificado OK em todos os módulos da matriz (linhas AUTH-*) | **Sim** |
| **2** | CRUD | Pelo menos 1 operação de leitura + 1 escrita por módulo (linhas CRUD-*) | **Sim** |
| **3** | Sessão / Logout | Logout limpa sessão; rota protegida redireciona (linhas LOG-*) | **Sim** |
| **4** | Obras | Fluxo completo Obras + espelho nativo (linhas OBR-*) | **Sim** |
| **5** | Segurança smoke | Negativos + acesso direto sem sessão (linhas SEC-* e NEG-*) | **Sim** |

**Prioridade dentro de cada módulo:** Auth → CRUD → Logout → (Obras: gate dedicado).

---

## 4. Matriz de testes por módulo

Legenda de status: marque **uma** opção por linha.

| Status | Significado |
|--------|-------------|
| OK | Passou conforme resultado esperado |
| NOK | Falhou — registrar bug |
| Bloqueado | Não executável (dependência, ambiente, dado ausente) |

---

### 4.1 Sistema / Gerenciador de Logins

| ID | Tipo | Pré-condição | Passos | Resultado esperado | OK | NOK | Bloqueado |
|----|------|--------------|--------|-------------------|----|-----|-----------|
| SYS-AUTH-01 | Auth | Admin geral com módulo `sistema` | 1. Abrir `{BASE}auth/unified_login.php?module=sistema` 2. Informar e-mail e senha do admin geral 3. Enviar | Redireciona para `modules/logins/index.php`; lista **Conta unificada** visível; pools legados **não** aparecem | | | |
| SYS-AUTH-02 | Auth | Conta sem módulo Sistema | 1. Login em `?module=sistema` com `qa_sem_modulo@gerencial.com` | Mensagem de credencial inválida ou sem acesso; **não** entra no gerenciador | | | |
| SYS-CRUD-01 | CRUD | Logado como admin geral | 1. Abrir pool **Conta unificada** 2. Criar conta `qa_modulo_unico@gerencial.com` com módulo Café apenas 3. Salvar | Conta listada; vínculo `user_modulos` para `cafe` ativo | | | |
| SYS-CRUD-02 | CRUD | Conta `qa_modulo_unico` existente | 1. Editar conta 2. Adicionar módulo Membros (papel coordenador) 3. Salvar | Matriz atualizada; login Membros passa a funcionar para essa conta | | | |
| SYS-CRUD-03 | CRUD | Admin geral logado | 1. Buscar conta na listagem 2. Abrir detalhes / edição | Dados coerentes (e-mail, módulos, `last_access`) | | | |
| SYS-LOG-01 | Logout | Logado no gerenciador | 1. Clicar em sair / logout 2. Tentar abrir `modules/logins/index.php` diretamente | Sessão encerrada; exige novo login | | | |

---

### 4.2 Café

| ID | Tipo | Pré-condição | Passos | Resultado esperado | OK | NOK | Bloqueado |
|----|------|--------------|--------|-------------------|----|-----|-----------|
| CAF-AUTH-01 | Auth | `qa_modulo_unico` **somente** Café **ou** admin geral | 1. `{BASE}auth/unified_login.php?module=cafe` 2. Login com e-mail unificado | Entra em `modules/cafe/index.php`; sessão `usuario_id` populada | | | |
| CAF-AUTH-02 | Auth | Conta sem módulo café | 1. Login em `?module=cafe` com conta sem vínculo | Erro de acesso; permanece na tela de login | | | |
| CAF-CRUD-01 | CRUD | Logado no Café com permissão de produtos | 1. Abrir gestão de produtos 2. Listar registros 3. Abrir um produto existente | Listagem carrega sem erro 500 | | | |
| CAF-CRUD-02 | CRUD | Permissão de edição de produtos | 1. Editar nome/descrição de produto de teste 2. Salvar 3. Recarregar | Alteração persistida | | | |
| CAF-LOG-01 | Logout | Sessão Café ativa | 1. Clicar **Sair** no header 2. Acessar `modules/cafe/index.php` | Redireciona para login; dashboard/POS inacessível | | | |

---

### 4.3 Loja (São Pedro Store)

| ID | Tipo | Pré-condição | Passos | Resultado esperado | OK | NOK | Bloqueado |
|----|------|--------------|--------|-------------------|----|-----|-----------|
| LOJ-AUTH-01 | Auth | Admin geral ou conta com `loja` | 1. `{BASE}auth/unified_login.php?module=lojinha` 2. Login unificado | Entra em `modules/loja/index.php` | | | |
| LOJ-CRUD-01 | CRUD | Logado na Loja | 1. Abrir listagem principal (produtos/vendas conforme menu) 2. Consultar registro | Dados carregam sem erro | | | |
| LOJ-CRUD-02 | CRUD | Permissão de escrita | 1. Registrar ou editar item de teste (produto ou movimento simples) 2. Confirmar | Operação concluída com feedback de sucesso | | | |
| LOJ-LOG-01 | Logout | Sessão Loja ativa | 1. **Sair** via header 2. Tentar URL interna protegida | Sessão encerrada | | | |

---

### 4.4 Bazar

| ID | Tipo | Pré-condição | Passos | Resultado esperado | OK | NOK | Bloqueado |
|----|------|--------------|--------|-------------------|----|-----|-----------|
| BAZ-AUTH-01 | Auth | Admin geral ou conta com `bazar` | 1. `{BASE}auth/unified_login.php?module=bazar` 2. Login | Entra em `modules/bazar/index.php` | | | |
| BAZ-CRUD-01 | CRUD | Logado no Bazar | 1. Listar produtos ou vendas 2. Abrir detalhe | Sem erro de permissão ou SQL | | | |
| BAZ-CRUD-02 | CRUD | Permissão de escrita | 1. Alterar campo simples em registro de teste 2. Salvar | Persistência OK | | | |
| BAZ-LOG-01 | Logout | Sessão ativa | 1. Logout 2. Reabrir index | Exige login | | | |

---

### 4.5 Catequistas (CTQ)

| ID | Tipo | Pré-condição | Passos | Resultado esperado | OK | NOK | Bloqueado |
|----|------|--------------|--------|-------------------|----|-----|-----------|
| CTQ-AUTH-01 | Auth | Admin geral (`ctq` admin/geral) | 1. `{BASE}auth/unified_login.php?module=catequese` 2. Login com **e-mail** | Entra em `modules/Catequistas/index.php`; `usuario_id` e área corretos | | | |
| CTQ-AUTH-02 | Auth | Conta CTQ com `login_usuario` em `extra_json` | 1. Login via `auth/login.php` (module_login) com **username** nativo + senha | Autentica via unified; **não** cai em fallback se desligado | | | |
| CTQ-CRUD-01 | CRUD | Logado como admin CTQ | 1. Abrir listagem de turmas/alunos/catequizandos (menu principal) 2. Pesquisar | Listagem responde | | | |
| CTQ-CRUD-02 | CRUD | Permissão de edição | 1. Editar registro de teste 2. Salvar | Alteração gravada | | | |
| CTQ-LOG-01 | Logout | Sessão CTQ | 1. Sair pelo sidebar (`logout_controller.php`) 2. Acessar index | Login exigido | | | |

---

### 4.6 Membros

| ID | Tipo | Pré-condição | Passos | Resultado esperado | OK | NOK | Bloqueado |
|----|------|--------------|--------|-------------------|----|-----|-----------|
| MEM-AUTH-01 | Auth | Conta com módulo `membros` | 1. `{BASE}auth/unified_login.php?module=membros` 2. Login | Entra em `modules/membros/index.php`; sessão `module_*` ativa | | | |
| MEM-CRUD-01 | CRUD | Logado em Membros | 1. Listar membros 2. Abrir ficha de um membro | Dados exibidos | | | |
| MEM-CRUD-02 | CRUD | Papel com escrita | 1. Editar campo não crítico (ex.: observação) 2. Salvar | Atualização OK | | | |
| MEM-LOG-01 | Logout | Sessão Membros | 1. Clicar logout (`auth/module_logout.php`) 2. Reabrir index | Redireciona ao dashboard/login | | | |

---

### 4.7 Secretaria

| ID | Tipo | Pré-condição | Passos | Resultado esperado | OK | NOK | Bloqueado |
|----|------|--------------|--------|-------------------|----|-----|-----------|
| SEC-AUTH-01 | Auth | Admin geral ou conta `secretaria` | 1. `{BASE}auth/unified_login.php?module=secretaria` 2. Login | Entra em `modules/secretaria/index.php` | | | |
| SEC-CRUD-01 | CRUD | Logado | 1. Abrir funcionalidade principal (documentos/arquivamentos) 2. Listar | Sem erro 401/500 | | | |
| SEC-CRUD-02 | CRUD | Permissão de upload/edição | 1. Registrar item de teste ou editar metadado 2. Salvar | Operação concluída | | | |
| SEC-LOG-01 | Logout | Sessão ativa | 1. Logout 2. Tentar index | Acesso negado | | | |

---

### 4.8 Eventos

| ID | Tipo | Pré-condição | Passos | Resultado esperado | OK | NOK | Bloqueado |
|----|------|--------------|--------|-------------------|----|-----|-----------|
| EVT-AUTH-01 | Auth | Conta com `eventos` | 1. `{BASE}auth/unified_login.php?module=eventos` 2. Login | Entra em `modules/eventos/index.php`; `module_access=eventos` | | | |
| EVT-CRUD-01 | CRUD | Logado | 1. Listar eventos/calendário 2. Abrir evento existente | Visualização OK | | | |
| EVT-CRUD-02 | CRUD | Permissão de edição | 1. Criar ou editar evento de teste 2. Salvar | Evento persistido | | | |
| EVT-LOG-01 | Logout | Sessão ativa | 1. Logout 2. Reabrir módulo | Login exigido | | | |

---

### 4.9 Pastoral Social

| ID | Tipo | Pré-condição | Passos | Resultado esperado | OK | NOK | Bloqueado |
|----|------|--------------|--------|-------------------|----|-----|-----------|
| PAS-AUTH-01 | Auth | Admin geral (`pastoral_social`, tipo Administrador) | 1. `{BASE}auth/unified_login.php?module=pastoral-social` 2. Login | Dashboard Pastoral carrega; `$_SESSION['user_id']` definido | | | |
| PAS-AUTH-02 | Auth | `modules/pastoral_social/login.php` | 1. Acessar login local legado | Redireciona para unified (`auth_guard`) | | | |
| PAS-CRUD-01 | CRUD | Logado | 1. `?page=equipe` — listar equipe 2. Abrir membro | Listagem OK | | | |
| PAS-CRUD-02 | CRUD | Administrador | 1. `?page=equipe_pastoral_novo` ou editar membro de teste 2. Salvar | Registro criado/alterado | | | |
| PAS-LOG-01 | Logout | Sessão Pastoral | 1. **Sair** no topbar 2. Abrir `modules/pastoral_social/index.php` | Redireciona para login unificado | | | |

---

### 4.10 Obras (Gate 4 — prioridade elevada)

| ID | Tipo | Pré-condição | Passos | Resultado esperado | OK | NOK | Bloqueado |
|----|------|--------------|--------|-------------------|----|-----|-----------|
| OBR-AUTH-01 | Auth | Admin geral (`obras`, Administrador) | 1. `{BASE}auth/unified_login.php?module=obras` 2. Login | Dashboard Obras (`?page=dashboard`) | | | |
| OBR-AUTH-02 | Auth | `modules/obras/login.php` | 1. Acessar login local | Redireciona para unified | | | |
| OBR-CRUD-01 | CRUD | Logado | 1. `?page=obras` ou lista 2. Abrir obra existente | Detalhes carregam | | | |
| OBR-CRUD-02 | CRUD | Administrador | 1. `?page=cadastro_obra` — cadastrar obra **QA-REG-YYYYMMDD** 2. Salvar 3. Localizar na lista | Obra visível; dados corretos | | | |
| OBR-CRUD-03 | CRUD | Administrador | 1. `?page=editar_obra` — alterar campo da obra de teste 2. Salvar | Alteração persistida | | | |
| OBR-CRUD-04 | CRUD | Administrador | 1. `?page=usuarios` — listar usuários nativos espelhados | Coerente com `obras_system_users` / vínculo unified | | | |
| OBR-LOG-01 | Logout | Sessão Obras | 1. **Sair** (`logout.php`) 2. Abrir `?page=dashboard` | Vai ao dashboard raiz ou login; sessão `user_id` limpa | | | |
| OBR-SES-01 | Sessão | Logado em Pastoral **e** depois Obras (mesmo navegador) | 1. Login Pastoral 2. **Sem logout**, abrir Obras em nova aba **mesma sessão** | Comportamento documentado: possível conflito de `user_id` — validar se redireciona ou exige logout | | | |

---

## 5. Testes negativos (obrigatórios)

| ID | Cenário | Pré-condição | Passos | Resultado esperado | OK | NOK | Bloqueado |
|----|---------|--------------|--------|-------------------|----|-----|-----------|
| NEG-01 | Senha errada | E-mail válido com módulo | 1. `auth/unified_login.php?module=cafe` 2. E-mail correto + senha incorreta | Mensagem genérica de falha; **sem** vazamento de qual campo falhou | | | |
| NEG-02 | Conta sem módulo | `qa_sem_modulo@gerencial.com` ativa | 1. Tentar login em Café, Membros e Obras | Negado em todos; mensagem de sem acesso ou credencial inválida | | | |
| NEG-03 | Fallback nativo desligado | `UNIFIED_NATIVE_FALLBACK_UNTIL=0` ou data passada; usuário **só** na tabela nativa antiga (sem unified) | 1. Login no módulo (ex.: Café) com username/senha nativos legados | **Falha** — não autentica por fallback | | | |
| NEG-04 | Último admin Sistema | Apenas **1** conta com módulo `sistema` ativo | 1. Tentar desmarcar módulo Sistema 2. Tentar desativar conta 3. Tentar excluir conta | Sistema bloqueia com mensagem sobre último administrador | | | |
| NEG-05 | E-mail inválido no gerenciador | Tela de login Sistema | 1. Informar texto que não é e-mail | Erro orientando uso de e-mail da conta unificada | | | |
| NEG-06 | Acesso direto sem sessão | Navegador anônimo | 1. Abrir URLs protegidas: `modules/logins/index.php`, `modules/obras/index.php?page=cadastro_obra`, `modules/membros/api/` (endpoint autenticado) | Redireciona login ou JSON 401 | | | |

---

## 6. Gate 5 — Segurança smoke

| ID | Verificação | Passos | Resultado esperado | OK | NOK | Bloqueado |
|----|-------------|--------|-------------------|----|-----|-----------|
| SEC-01 | CSRF no gerenciador | 1. Interceptar POST de criação de conta sem token CSRF | Requisição rejeitada | | | |
| SEC-02 | Sessão após logout | 1. Logout em qualquer módulo 2. Voltar com botão **Voltar** do navegador | Não reutiliza sessão destruída (ou exige reauth) | | | |
| SEC-03 | API Membros sem cookie | 1. `curl` sem cookie em endpoint protegido | HTTP 401 + JSON com `redirect` para login | | | |
| SEC-04 | Conta inativa | 1. Desativar conta de teste em `users.is_active=0` 2. Tentar login | Login negado | | | |
| SEC-05 | Política de transição | 1. Confirmar em runtime: pools legados ocultos no gerenciador 2. `auth/login.php` não aceita portal legado | Comportamento alinhado à premissa deste plano | | | |

---

## 7. Comandos de verificação (Gate 0)

Executar na raiz do projeto. **Critério:** nenhum `[FAIL]`; tratar `[WARN]` caso a caso.

### 7.1 Revisão consolidada (recomendado primeiro)

```bash
php database/revisar_e_seed_admin_geral_unificado.php --review-only
```

Cobre estrutura Fases 1–6, cobertura `user_modulos`, integridade de espelhos nativos e duplicidade de e-mails.

### 7.2 Revisões por fase

```bash
php database/revisar_migracao_unificar_logins_fase1.php
php database/revisar_migracao_unificar_logins_fase3_secretaria.php
php database/revisar_migracao_unificar_logins_fase4_membros.php
php database/revisar_migracao_unificar_logins_fase5_portal.php
php database/revisar_migracao_unificar_logins_fase6a_pastoral.php
php database/revisar_migracao_unificar_logins_fase6b_obras.php
```

> **Nota:** CTQ (Catequistas) está incluído na revisão Fase 1 e no script consolidado; não há `revisar_*_fase2` separado.

### 7.3 Seed / reset da conta admin (se necessário)

```bash
php database/revisar_e_seed_admin_geral_unificado.php --admin-only
php database/revisar_e_seed_admin_geral_unificado.php --reset-password
```

### 7.4 Registro de saída

Anote para cada comando:

| Script | Data/hora | Executor | `[FAIL]` | `[WARN]` | Observação |
|--------|-----------|----------|----------|----------|------------|
| `revisar_e_seed_admin_geral_unificado.php --review-only` | | | | | |
| `revisar_migracao_unificar_logins_fase1.php` | | | | | |
| `revisar_migracao_unificar_logins_fase3_secretaria.php` | | | | | |
| `revisar_migracao_unificar_logins_fase4_membros.php` | | | | | |
| `revisar_migracao_unificar_logins_fase5_portal.php` | | | | | |
| `revisar_migracao_unificar_logins_fase6a_pastoral.php` | | | | | |
| `revisar_migracao_unificar_logins_fase6b_obras.php` | | | | | |

---

## 8. Resumo executivo da matriz (visão rápida)

Preencher após execução:

| Módulo | Auth | CRUD | Logout | Observações |
|--------|------|------|--------|-------------|
| Sistema / Logins | | | | |
| Café | | | | |
| Loja | | | | |
| Bazar | | | | |
| CTQ | | | | |
| Membros | | | | |
| Secretaria | | | | |
| Eventos | | | | |
| Pastoral | | | | |
| Obras | | | | |
| Negativos | — | — | — | |
| Segurança smoke | — | — | — | |

Valores sugeridos: **OK** / **NOK** / **Bloq** / **N/A**

---

## 9. Checklist Go / No-Go final

Marcar **Sim** apenas com evidência.

### 9.1 Pré-requisitos

- [ ] Backup do banco de produção/homologação realizado e validado
- [ ] Variáveis de transição conferidas: `LOGINS_LEGACY_POOLS=0`, fallback nativo desligado, portal legado desligado
- [ ] Gate 0 executado — **zero** `[FAIL]` nos scripts de revisão
- [ ] Conta `admin_geral@gerencial.com` ativa com todos os módulos necessários

### 9.2 Gates funcionais

- [ ] **Gate 1 (Auth):** 100% dos testes AUTH-* aplicáveis em **OK**
- [ ] **Gate 2 (CRUD):** 100% dos testes CRUD-* aplicáveis em **OK**
- [ ] **Gate 3 (Logout):** 100% dos testes LOG-* aplicáveis em **OK**
- [ ] **Gate 4 (Obras):** 100% dos testes OBR-* aplicáveis em **OK**
- [ ] **Gate 5 (Segurança):** NEG-01 a NEG-06 e SEC-01 a SEC-05 em **OK**

### 9.3 Critérios de bloqueio (No-Go automático)

- [ ] Qualquer `[FAIL]` em script `revisar_*.php` não resolvido
- [ ] Login unificado indisponível ou redirecionamento incorreto em ≥ 1 módulo crítico (Sistema, Membros, Obras)
- [ ] Fallback nativo ainda autenticando usuários sem conta unified (quando política exige desligado)
- [ ] Possível remover/desativar o último admin Sistema
- [ ] Logout não invalida acesso a páginas protegidas
- [ ] Cadastro de obra ou conta unified falha em ambiente alvo

### 9.4 Decisão

| Campo | Preenchimento |
|-------|---------------|
| **Data da regressão** | |
| **Ambiente** | Homologação / Produção |
| **Executor(es)** | |
| **Total OK** | |
| **Total NOK** | |
| **Total Bloqueado** | |
| **Bugs abertos (links)** | |
| **Decisão** | ☐ **GO** — liberar deploy &nbsp;&nbsp; ☐ **NO-GO** — corrigir e reexecutar |

**Assinatura / aprovação:** _____________________________

---

## 10. Referências no repositório

- `docs/LOGIN_UNIFICADO_FASE1.md` — modelo, URLs de entrada, cadastro
- `config/unified_transition.php` — política de pools e fallback
- `config/module_accounts.php` — slugs e mapeamentos portal ↔ unified
- `database/revisar_e_seed_admin_geral_unificado.php` — revisão global + admin geral

---

*Documento gerado para regressão manual pré-produção. Não substitui testes automatizados nem auditoria de segurança completa.*
