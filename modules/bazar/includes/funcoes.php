<?php
function exibirAlerta($mensagem, $tipo = 'success') {
    $_SESSION['mensagem'] = [
        'texto' => $mensagem,
        'tipo'  => $tipo
    ];
}

function mostrarAlerta() {
    if (isset($_SESSION['mensagem']) && isset($_SESSION['mensagem']['texto'])) {
        $tipo  = $_SESSION['mensagem']['tipo'];
        $texto = $_SESSION['mensagem']['texto'];
        echo "<div class='alert alert-{$tipo} alert-dismissible fade show' role='alert'>
                {$texto}
                <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
              </div>";
        unset($_SESSION['mensagem']);
    }
}

function escapar($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Normaliza o ícone Bootstrap Icons — aceita HTML completo ou só o nome.
 */
function normalizarIcone($icone) {
    if (empty($icone)) return '';
    $icone = trim($icone);

    if (preg_match('/<i\s+class=["\']bi\s+bi-([^"\']+)["\']/i', $icone, $m)) return $m[1];
    if (preg_match('/bi\s+bi-([^\s]+)/i', $icone, $m)) return $m[1];
    if (preg_match('/^bi-([^\s]+)/i', $icone, $m)) return $m[1];

    return $icone;
}

/**
 * Verifica permissão de produto (específica ou geral).
 */
function temPermissaoProduto($permissaoEspecifica) {
    return temPermissao($permissaoEspecifica) || temPermissao('gerenciar_produtos');
}

/**
 * Formata valor monetário em BRL.
 */
function formatarMoeda($valor) {
    return 'R$ ' . number_format((float)$valor, 2, ',', '.');
}
