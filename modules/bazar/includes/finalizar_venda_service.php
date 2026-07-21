<?php

declare(strict_types=1);

/**
 * Fluxo de venda PDV — regras de negócio
 * ----------------------------------------
 * - Só há venda se existir ao menos um bazar_caixas com status = aberto na hora da finalização.
 * - Todo INSERT em bazar_vendas deve preencher caixa_id com esse caixa (vínculo permanente ao turno).
 * - A linha da venda permanece registrada depois do commit ("finalizada"). Estorno opcional marca
 *   estornada = 1, reverte estoque e atualiza relatórios; não apaga o registro.
 * - Este serviço inicia transação e trava o caixa aberto com FOR UPDATE para evitar fechar caixa ou
 *   condição de corrida durante a venda (outras vendas seguram até o commit).
 */

/**
 * @throws Exception falha operacional ou de validação
 * @return array{success:true,id_venda:string|int,valor_total:float,tipo_venda:string}
 */
function bazar_servico_finalizar_venda(PDO $pdo, array $data): array
{
    if (!isset($data['itens']) || !is_array($data['itens']) || empty($data['itens'])) {
        throw new Exception('Adicione itens à venda');
    }

    $tipo_venda = $data['tipo_venda'] ?? null;
    if ($tipo_venda === null || trim((string)$tipo_venda) === '') {
        throw new Exception('Tipo de pagamento não informado');
    }
    $tipo_venda = strtolower(trim((string)$tipo_venda));

    $tipoPermitidos = ['dinheiro', 'credito', 'debito', 'pix', 'cortesia'];
    if (!in_array($tipo_venda, $tipoPermitidos, true)) {
        throw new Exception('Tipo de pagamento inválido');
    }

    $comprador = isset($data['comprador_opcional']) ? trim((string)$data['comprador_opcional']) : '';
    $comprador = $comprador === '' ? null : mb_substr($comprador, 0, 255);
    $observacao = isset($data['observacao']) ? trim((string)$data['observacao']) : '';
    $observacao = $observacao === '' ? null : mb_substr($observacao, 0, 500);

    $valor_troco_dado = max(0, round(floatval($data['troco_dado'] ?? 0), 2));
    $troco_registrar = ($tipo_venda === 'dinheiro') ? $valor_troco_dado : 0.0;

    $pdo->beginTransaction();

    try {
        $stmtCx = $pdo->query(
            'SELECT id FROM bazar_caixas WHERE status = \'aberto\' ORDER BY id DESC LIMIT 1 FOR UPDATE'
        );
        $caixaAberto = $stmtCx ? $stmtCx->fetch(PDO::FETCH_ASSOC) : false;
        if (!$caixaAberto) {
            throw new Exception('Não há caixa aberto. Abra um caixa antes de realizar vendas.');
        }
        $caixa_id = (int)$caixaAberto['id'];

        $total_venda = 0;
        foreach ($data['itens'] as $item) {
            if (!isset($item['id_produto'], $item['quantidade'])) {
                throw new Exception('Dados do item incompletos');
            }
            $stmt = $pdo->prepare('SELECT preco, estoque, nome_produto, bloqueado FROM bazar_produtos WHERE id = ?');
            $stmt->execute([(int)$item['id_produto']]);
            $produto = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$produto) {
                throw new Exception('Produto não encontrado');
            }
            if ((int)$produto['bloqueado']) {
                throw new Exception('Produto bloqueado: ' . $produto['nome_produto']);
            }
            if ((int)$produto['estoque'] < (int)$item['quantidade']) {
                throw new Exception('Estoque insuficiente: ' . $produto['nome_produto']);
            }

            $total_venda += (int)$item['quantidade'] * (float)$produto['preco'];
        }

        $total_venda = round($total_venda, 2);

        $nome_atendente = $_SESSION['usuario_nome'] ?? 'Sistema';
        $stmt = $pdo->prepare(
            'INSERT INTO bazar_vendas (valor_total, troco_dado, Tipo_venda, Atendente, caixa_id, data_venda, comprador_opcional, observacao) VALUES (?, ?, ?, ?, ?, NOW(), ?, ?)'
        );
        $stmt->execute([$total_venda, $troco_registrar, $tipo_venda, $nome_atendente, $caixa_id, $comprador, $observacao]);
        $id_venda = $pdo->lastInsertId();

        if ($troco_registrar > 0) {
            $pdo->prepare('UPDATE bazar_caixas SET total_trocos_dados = total_trocos_dados + ? WHERE id = ?')->execute([
                $troco_registrar,
                $caixa_id,
            ]);
        }

        $stmt_item = $pdo->prepare('INSERT INTO bazar_itens_venda (id_venda, id_produto, quantidade, valor_unitario) VALUES (?, ?, ?, ?)');
        $stmt_hist = $pdo->prepare(
            'INSERT INTO bazar_historico_estoque (id_produto, tipo_operacao, quantidade, quantidade_anterior, motivo, data_operacao) VALUES (?, \'saida\', ?, ?, ?, NOW())'
        );

        foreach ($data['itens'] as $item) {
            $pid = (int)$item['id_produto'];
            $qtd = (int)$item['quantidade'];
            $stmt_preco = $pdo->prepare('SELECT preco, estoque FROM bazar_produtos WHERE id = ? FOR UPDATE');
            $stmt_preco->execute([$pid]);
            $row = $stmt_preco->fetch(PDO::FETCH_ASSOC);
            $preco = (float)$row['preco'];
            $ant = (int)$row['estoque'];

            $stmt_item->execute([$id_venda, $pid, $qtd, $preco]);
            $pdo->prepare('UPDATE bazar_produtos SET estoque = estoque - ? WHERE id = ?')->execute([$qtd, $pid]);
            $stmt_hist->execute([$pid, $qtd, $ant, 'Venda #' . $id_venda]);
        }

        $pdo->prepare('INSERT INTO bazar_historico_transacoes_sistema (nome_usuario, grupo_usuario, tipo, tipo_transacao, valor, id_pessoa, cartao) VALUES (?, ?, ?, ?, ?, NULL, NULL)')
            ->execute([$_SESSION['usuario_nome'], $_SESSION['usuario_grupo'] ?? '', 'Venda #' . $id_venda, 'débito', $total_venda]);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return [
        'success' => true,
        'id_venda' => $id_venda,
        'valor_total' => $total_venda,
        'tipo_venda' => $tipo_venda,
    ];
}
