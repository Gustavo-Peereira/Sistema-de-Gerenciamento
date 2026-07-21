<?php
/**
 * Helper para buscar configurações do sistema
 */

require_once __DIR__ . '/database.php';

/**
 * Busca uma configuração do banco de dados
 * @param PDO $conn - Conexão com o banco
 * @param string $chave - Chave da configuração
 * @param mixed $default - Valor padrão se não encontrar
 * @return mixed
 */
function getConfiguracao($conn, $chave, $default = null) {
    try {
        $t = ctq_t('configuracoes');
        $stmt = $conn->prepare("SELECT valor FROM `{$t}` WHERE chave = ?");
        $stmt->execute([$chave]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            return $result['valor'];
        }
    } catch (PDOException $e) {
        // Tabela pode não existir
    }
    
    return $default;
}

/**
 * Busca todas as configurações do sistema
 * @param PDO $conn - Conexão com o banco
 * @return array
 */
function getTodasConfiguracoes($conn) {
    $configuracoes = [];
    
    try {
        $t = ctq_t('configuracoes');
        $stmt = $conn->query("SELECT chave, valor FROM `{$t}`");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $configuracoes[$row['chave']] = $row['valor'];
        }
    } catch (PDOException $e) {
        // Tabela pode não existir
    }
    
    return $configuracoes;
}

/**
 * Verifica se o botão de importar deve ser ocultado em uma página
 * APENAS para o admin - verifica a configuração do próprio admin logado
 * Para outros usuários, retorna false (não oculta por configuração, apenas por permissão)
 * @param PDO $conn - Conexão com o banco
 * @param string $pagina - 'documentacao' ou 'presenca'
 * @param int $usuario_id - ID do usuário logado
 * @return bool
 */
function deveOcultarImportar($conn, $pagina, $usuario_id = null) {
    // Se não tiver usuário_id, retorna false (não oculta)
    if ($usuario_id === null) {
        return false;
    }
    
    // Esta configuração só se aplica ao admin
    // Outros usuários não têm essa opção de configuração
    if (!isset($_SESSION['usuario_tipo']) || $_SESSION['usuario_tipo'] !== 'admin') {
        return false;
    }
    
    $campo = 'ocultar_importar_' . $pagina;

    try {
        $perms = getPermissoesUsuarioCached($conn, $usuario_id);
        if (isset($perms[$campo])) {
            return (int) $perms[$campo] === 1;
        }
    } catch (PDOException $e) {
        // Campo pode não existir ainda
    }

    return false;
}

/**
 * Permissões do usuário em cache por requisição (evita N SELECTs iguais).
 */
function getPermissoesUsuarioCached(PDO $conn, $usuario_id): array
{
    static $cache = [];
    $uid = (int) $usuario_id;
    if ($uid <= 0) {
        return [];
    }
    if (!array_key_exists($uid, $cache)) {
        $cache[$uid] = getPermissoesUsuario($conn, $uid);
    }
    return $cache[$uid];
}

/**
 * Acesso ao menu Configurações (sidebar).
 */
function ctqUsuarioTemAcessoConfiguracoes(PDO $conn, $usuario_id): bool
{
    if (isset($_SESSION['usuario_tipo']) && $_SESSION['usuario_tipo'] === 'admin') {
        return true;
    }
    $perms = getPermissoesUsuarioCached($conn, $usuario_id);
    return !empty($perms['acesso_configuracoes']);
}

/**
 * Busca todas as permissões de um usuário
 * @param PDO $conn - Conexão com o banco
 * @param int $usuario_id - ID do usuário
 * @return array
 */
function getPermissoesUsuario($conn, $usuario_id) {
    $permissoes = [];
    
    try {
        $t = ctq_t('permissoes_usuarios');
        $stmt = $conn->prepare("SELECT * FROM `{$t}` WHERE usuario_id = ?");
        $stmt->execute([$usuario_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            $permissoes = $result;
        }
    } catch (PDOException $e) {
        // Tabela pode não existir
    }
    
    return $permissoes;
}

/**
 * Verifica se o usuário tem uma permissão específica
 * @param PDO $conn - Conexão com o banco
 * @param int $usuario_id - ID do usuário
 * @param string $permissao - Nome da permissão (ex: 'importar_csv_documentacao')
 * @param bool $default - Valor padrão se não encontrar permissão
 * @return bool
 */
function temPermissao($conn, $usuario_id, $permissao, $default = true) {
    // Admin sempre tem todas as permissões
    if (isset($_SESSION['usuario_tipo']) && $_SESSION['usuario_tipo'] === 'admin') {
        return true;
    }

    try {
        $perms = getPermissoesUsuarioCached($conn, $usuario_id);
        if (array_key_exists($permissao, $perms)) {
            return (int) $perms[$permissao] === 1;
        }
    } catch (PDOException $e) {
        // Tabela pode não existir ou campo não existe
    }

    return $default;
}

/**
 * Verifica se o usuário pode acessar uma página específica
 * @param PDO $conn - Conexão com o banco
 * @param int $usuario_id - ID do usuário
 * @param string $pagina - Nome da página (ex: 'dashboard', 'lista_presenca', 'encontros', 'documentacao')
 * @return bool
 */
function podeAcessarPagina($conn, $usuario_id, $pagina) {
    $permissao = 'acesso_' . $pagina;
    return temPermissao($conn, $usuario_id, $permissao, true);
}

