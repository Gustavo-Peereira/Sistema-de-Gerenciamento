<?php
/**
 * Histórico de caixas integrado em caixa.php — redirecionamento legado.
 */
require_once 'includes/conexao.php';
require_once 'includes/verifica_permissao.php';

verificarPermissao('visualizar_caixa');
header('Location: caixa.php#historico-caixas', true, 302);
exit;
