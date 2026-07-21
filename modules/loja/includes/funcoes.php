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

/**
 * Duração entre abertura e fechamento (ou agora) do caixa — horas e minutos reais.
 */
function loja_formatar_tempo_caixa_aberto(?string $dataAbertura, ?string $dataFechamento = null): string
{
    if (empty($dataAbertura)) {
        return '—';
    }

    try {
        $inicio = new DateTime($dataAbertura);
        $fim = $dataFechamento ? new DateTime($dataFechamento) : new DateTime();
    } catch (Exception $e) {
        return '—';
    }

    if ($fim < $inicio) {
        return '—';
    }

    $diff = $inicio->diff($fim);
    $horas = ((int) $diff->days * 24) + (int) $diff->h;
    $minutos = (int) $diff->i;

    if ($horas > 0) {
        return $horas . 'h ' . $minutos . 'min';
    }

    return $minutos . 'min';
}

/** Coluna id_contato_whatsapp em loja_encomendas (migração aplicada). */
function loja_encomendas_tem_contato_whatsapp(PDO $pdo): bool
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    try {
        $st = $pdo->query("SHOW COLUMNS FROM loja_encomendas LIKE 'id_contato_whatsapp'");
        $cache = (bool) $st->fetch();
    } catch (PDOException $e) {
        $cache = false;
    }
    return $cache;
}
