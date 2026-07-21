# Testes das etapas de correção — Bazar (caixa / troco / relatórios)

Execute as migrações SQL **antes** dos testes de Etapa 1 e 4 (produção ou dev):

```text
database/migracao_bazar_vendas_troco_dado.sql
database/migracao_bazar_hist_trans_create_at.sql
```

Verificação rápida automatizada (a partir da pasta `modules/bazar/database`):

```bash
php verificar_etapas_correcoes.php
```

---

## Etapa 1 — Troco gravado por venda e estorno reconcile o caixa

**O que mudou:** Coluna `bazar_vendas.troco_dado`; ao estornar venda em dinheiro com troco &gt; 0 o sistema reduz `bazar_caixas.total_trocos_dados` (não ficando negativo).

### Teste manual

1. Abra um caixa e anote `total_trocos_dados` (ex.: página Caixa ou `SELECT total_trocos_dados FROM bazar_caixas WHERE status='aberto'`).
2. Registre uma venda **em dinheiro** com valor recebido que gere troco &gt; 0 (mobile ou desktop).
3. Confirme na base:
   - `SELECT troco_dado, valor_total, Tipo_venda FROM bazar_vendas ORDER BY id_venda DESC LIMIT 1`
   - `troco_dado` = troco esperado; `total_trocos_dados` do caixa aumentou em `troco_dado`.
4. Estorne essa venda (tela Detalhes, se tiver permissão).
5. Verifique que `total_trocos_dados` **voltou** ao valor da etapa 1 e que a venda está `estornada = 1`.

**Critério de sucesso:** Depois do estorno, troco acumulado do caixa bate com o esperado físico/teórico.

---

## Etapa 2 — Relatório e dashboard coerentes (ticket médio e cortesia/sobras)

**O que mudou:** `ajax/get_dashboard_data.php` calcula **ticket médio** como `Σ faturamento / número de vendas` (filtro igual ao já existente para cortesia/sobras). Em `relatorios.php`, `relatorios_mobile.php` aplicam o **mesmo** filtro (`excluem cortesia e sobras`), alinhados ao dashboard.

### Teste manual

1. Crie pelo menos duas vendas no mesmo dia (dinheiro/PIX); uma **cortesia** no mesmo período.
2. No **Dashboard**, anote **Receita** e **Ticket médio**.
3. Em **Relatórios** com o mesmo intervalo de datas:
   - **Total de receita** e número de vendas devem conferir com a mesma interpretação financeira que o dashboard (cortesia fora das somas).
4. Opcional em SQL para um dia:
   `SELECT SUM(valor_total) FROM bazar_vendas WHERE estornada=0 AND DATE(data_venda)=CURDATE() AND LOWER(TRIM(COALESCE(Tipo_venda,''))) NOT IN ('sobras','cortesia');`  
   Comparar ao KPI do relatório para o período igual.

**Critério de sucesso:** KPIs equivalentes ao dashboard quando o período e filtros são os mesmos; ticket médio = receita líquida (definição relatório) / quantidade de vendas.

---

## Etapa 3 — PDV desktop: troco apenas de “valor recebido − total”

**O que mudou:** No PDV (`vendas_mobile.php`), forma **dinheiro** exige **valor recebido**; troco enviado à API é `recebido − total` com arredondamento de 2 casas (compatível com a API).

### Teste manual

1. Abra nova venda, inclua produtos, escolha **Dinheiro**.
2. Preencha **valor recebido** menor que o total → deve bloquear com alerta.
3. Preencha valor igual ou maior → confirme a venda e verifique `troco_dado` na linha criada como diferença arredondada.

**Critério de sucesso:** Não é mais possível informar troco arbitrário sem relação clara ao total na tela.

---

## Etapa 4 — Log de auditoria sem corrupting `create_at`

**O que mudou:** `bazar_historico_transacoes_sistema.create_at` sem `ON UPDATE CURRENT_TIMESTAMP`; novas instalações já vêm do `database.sql` atualizado.

### Teste manual

1. Após rodar a migração, confira:
   ```sql
   SHOW COLUMNS FROM bazar_historico_transacoes_sistema LIKE 'create_at';
   ```
   O campo não deve incluir atualização automática em UPDATE das demais colunas na mesma linha.
2. Insira uma linha (`INSERT ...`), atualize só `valor`/`tipo` manualmente na mesma PK (se aplicável): `create_at` **não** deve mudar.

**Critério de sucesso:** Data de criação do registro preservada ao editar outros campos (comportamento de auditoria).

---

## Também incluso nesta entrega

- **Estorno:** registro em `bazar_historico_transacoes_sistema` para **qualquer** forma de pagamento (não apenas dinheiro).
