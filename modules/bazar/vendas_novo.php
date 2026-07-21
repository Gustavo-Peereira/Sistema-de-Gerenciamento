<?php
/**
 * Fluxo único de venda no Bazar é o PDV em vendas_mobile.php.
 * Endereço legado preservado apenas para redirecionar links antigos ou favoritos.
 */
require_once __DIR__ . '/includes/conexao.php';
require_once __DIR__ . '/includes/verifica_permissao.php';

verificarLogin();
header('Location: vendas_mobile.php', true, 302);
exit;
