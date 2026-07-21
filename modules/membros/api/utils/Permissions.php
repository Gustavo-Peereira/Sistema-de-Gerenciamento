<?php
/**
 * Sistema de Verificação de Permissões - Módulo Membros
 * 
 * Camadas:
 * - Madmin / Eadmin: acesso total (usuários madmin e eadmin)
 * - Coordenador (module_role user): operações pastorais/eventos conforme regras antigas
 * - Membro (module_role membro): pastorais e eventos somente leitura + perfil editável
 */

class Permissions {

    /** Converte papel da tabela membros_modulo_usuarios para module_role da sessão. */
    public static function moduleRoleFromPapel(?string $papel): string {
        $p = strtolower(trim((string) $papel));
        if ($p === 'admin') {
            return 'admin';
        }
        if ($p === 'membro') {
            return 'membro';
        }
        return 'user';
    }

    /** Logins com privilégios de administrador do módulo (eventos gerais, membros, pastorais, etc.) */
    private static function adminUsernames(): array {
        return ['madmin', 'eadmin'];
    }

    /** Sessões que usam a API de permissões do módulo Membros (inclui portal Eventos). */
    private static function isMembrosApiSession(): bool {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION['module_logged_in']) || $_SESSION['module_logged_in'] !== true) {
            return false;
        }

        return in_array($_SESSION['module_access'] ?? '', ['membros', 'eventos'], true);
    }

    /** Papéis com alcance operacional de coordenador (não inclui Membro). */
    private static function coordinatorRoles(): array {
        return ['Madmin', 'Eadmin', 'membros'];
    }

    /** Papéis que podem visualizar pastorais e eventos (inclui Membro). */
    private static function viewerRoles(): array {
        return ['Madmin', 'Eadmin', 'membros', 'Membro'];
    }

    /**
     * Conta com papel "membro" (paroquiano): somente leitura em pastorais/eventos e edição do perfil.
     */
    public static function isParishMember(): bool {
        return self::getUserRole() === 'Membro';
    }

    /**
     * Atualiza module_role / module_papel a partir do banco (evita sessão desatualizada após alterar papel).
     */
    public static function refreshModuleRoleFromSession(): void {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['module_logged_in']) || empty($_SESSION['module_user_id'])) {
            return;
        }

        $userId = (int) $_SESSION['module_user_id'];
        $authSrc = $_SESSION['module_auth_source'] ?? null;
        $moduleAccess = $_SESSION['module_access'] ?? '';

        if ($authSrc !== 'membros_modulo' && $authSrc !== 'users' && $moduleAccess === 'membros') {
            try {
                require_once dirname(__DIR__, 2) . '/config/database.php';
                $dbDetect = new MembrosDatabase();
                $pdoDetect = $dbDetect->getConnection();
                $stDet = $pdoDetect->prepare('SELECT id FROM membros_modulo_usuarios WHERE id = ? LIMIT 1');
                $stDet->execute([$userId]);
                if ($stDet->fetch(PDO::FETCH_ASSOC)) {
                    $authSrc = 'membros_modulo';
                    $_SESSION['module_auth_source'] = 'membros_modulo';
                } else {
                    $authSrc = 'users';
                    $_SESSION['module_auth_source'] = 'users';
                }
            } catch (Throwable $e) {
                $authSrc = 'users';
            }
        }

        try {
            if ($authSrc === 'membros_modulo') {
                require_once dirname(__DIR__, 2) . '/config/database.php';
                $db = new MembrosDatabase();
                $pdo = $db->getConnection();
                $st = $pdo->prepare(
                    'SELECT papel, membro_id FROM membros_modulo_usuarios WHERE id = ? AND ativo = 1 LIMIT 1'
                );
                $st->execute([$userId]);
                $row = $st->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    $_SESSION['module_papel'] = (string) $row['papel'];
                    $_SESSION['module_role'] = self::moduleRoleFromPapel($row['papel']);
                    if (array_key_exists('membro_id', $row)) {
                        $_SESSION['module_membro_id'] = $row['membro_id'];
                    }
                }
                return;
            }

            if ($authSrc === 'users' && $moduleAccess === 'membros') {
                require_once dirname(__DIR__, 4) . '/config/database_connection.php';
                $pdo = getConnection();
                $st = $pdo->prepare(
                    'SELECT role FROM users WHERE id = ? AND is_active = 1 LIMIT 1'
                );
                $st->execute([$userId]);
                $row = $st->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    $isAdminRole = (($row['role'] ?? 'user') === 'admin');
                    $_SESSION['module_role'] = $isAdminRole ? 'admin' : 'user';
                    $_SESSION['module_papel'] = $isAdminRole ? 'admin' : 'coordenador';
                }
            }
        } catch (Throwable $e) {
            error_log('Permissions::refreshModuleRoleFromSession: ' . $e->getMessage());
        }
    }
    
    /**
     * Verifica se o usuário atual tem permissões de administrador
     * 
     * @return bool True para madmin ou eadmin
     */
    public static function isAdmin() {
        if (!self::isMembrosApiSession()) {
            return false;
        }

        self::refreshModuleRoleFromSession();

        if (($_SESSION['module_role'] ?? '') === 'admin') {
            return true;
        }
        if (($_SESSION['module_papel'] ?? '') === 'admin') {
            return true;
        }

        $username = strtolower(trim($_SESSION['module_username'] ?? ''));
        return in_array($username, self::adminUsernames(), true);
    }
    
    /**
     * Retorna o role/papel do usuário atual
     * 
     * @return string|null 'Madmin', 'Eadmin', 'membros' (coordenador), 'Membro' ou null
     */
    public static function getUserRole() {
        if (!self::isMembrosApiSession()) {
            return null;
        }

        self::refreshModuleRoleFromSession();
        $moduleAccess = $_SESSION['module_access'] ?? '';
        $moduleRole = $_SESSION['module_role'] ?? null;
        $username = strtolower(trim($_SESSION['module_username'] ?? ''));

        if ($moduleAccess === 'eventos') {
            if ($moduleRole === 'admin' || $username === 'eadmin') {
                return 'Eadmin';
            }
            if ($username === 'madmin') {
                return 'Madmin';
            }
            return 'membros';
        }

        if ($moduleRole === 'admin') {
            return 'Madmin';
        }
        if ($moduleRole === 'membro') {
            return 'Membro';
        }
        if ($moduleRole === 'user') {
            return 'membros';
        }

        if ($username === 'madmin') {
            return 'Madmin';
        }
        if ($username === 'eadmin') {
            return 'Eadmin';
        }
        if ($username === 'membros') {
            return 'membros';
        }

        return 'membros';
    }
    
    /**
     * Verifica se o usuário está autenticado (qualquer role)
     * 
     * @return bool
     */
    public static function isAuthenticated() {
        return self::getUserRole() !== null;
    }
    
    // =====================================================
    // PERMISSÕES DE MEMBROS
    // =====================================================
    
    /**
     * Pode visualizar membros
     * Madmin: SIM | membros: SIM
     */
    public static function canViewMembros() {
        $role = self::getUserRole();
        return in_array($role, self::coordinatorRoles(), true);
    }
    
    /**
     * Pode criar membros
     * Madmin: SIM | membros: NÃO
     */
    public static function canCreateMembros() {
        return self::isAdmin();
    }
    
    /**
     * Pode editar membros
     * Madmin: SIM | membros: NÃO
     */
    public static function canEditMembros() {
        return self::isAdmin();
    }
    
    /**
     * Pode excluir membros
     * Madmin: SIM | membros: NÃO
     */
    public static function canDeleteMembros() {
        return self::isAdmin();
    }
    
    /**
     * Pode exportar membros
     * Madmin: SIM | membros: SIM
     */
    public static function canExportMembros() {
        return self::canViewMembros();
    }
    
    /**
     * Pode importar membros
     * Madmin: SIM | membros: NÃO
     */
    public static function canImportMembros() {
        return self::isAdmin();
    }
    
    // =====================================================
    // PERMISSÕES DE PASTORAIS
    // =====================================================
    
    /**
     * Pode visualizar pastorais
     * Madmin: SIM | membros: SIM
     */
    public static function canViewPastorais() {
        $role = self::getUserRole();
        return in_array($role, self::viewerRoles(), true);
    }
    
    /**
     * Pode criar pastorais
     * Madmin: SIM | membros: NÃO
     */
    public static function canCreatePastorais() {
        return self::isAdmin();
    }
    
    /**
     * Pode editar pastorais (nome, descrição, etc)
     * Madmin: SIM | membros: NÃO
     */
    public static function canEditPastorais() {
        return self::isAdmin();
    }
    
    /**
     * Pode excluir pastorais
     * Madmin: SIM | membros: NÃO
     */
    public static function canDeletePastorais() {
        return self::isAdmin();
    }
    
    /**
     * Pode adicionar/remover membros de pastorais
     * Madmin: SIM | membros: SIM
     */
    public static function canManagePastoralMembros() {
        $role = self::getUserRole();
        return in_array($role, self::coordinatorRoles(), true);
    }
    
    /**
     * Pode gerenciar eventos de pastorais (criar/editar/excluir)
     * Madmin: SIM | membros: SIM
     */
    public static function canManagePastoralEventos() {
        $role = self::getUserRole();
        return in_array($role, self::coordinatorRoles(), true);
    }

    /**
     * Criar/editar/excluir eventos de uma pastoral: usuários Membros (papéis padrão)
     * ou administrador do módulo Pastoral Social, apenas para a pastoral vinculada ao módulo.
     */
    public static function canManagePastoralEventosForPastoral(string $pastoralId) {
        if (self::canManagePastoralEventos()) {
            return true;
        }
        if (self::isPastoralSocialAdministrador()
            && $pastoralId === self::pastoralSocialPastoralIdMembros()) {
            return true;
        }
        return self::isBazarAgendaGestorForPastoral($pastoralId);
    }

    /**
     * Usuário logado no módulo Bazar com permissão gerenciar_eventos_agenda (sessão compartilhada).
     */
    private static function isBazarAgendaGestorForPastoral(string $pastoralId): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['bazar_gestor_eventos_agenda'])) {
            return false;
        }
        $configFile = dirname(__DIR__, 3) . '/bazar/config/pastoral_agenda.php';
        if (!is_readable($configFile)) {
            return false;
        }
        $uuid = require $configFile;
        if (!is_string($uuid)) {
            return false;
        }
        return strcasecmp(trim($uuid), trim($pastoralId)) === 0;
    }
    
    /**
     * Pode gerenciar escalas de pastorais (criar/editar/excluir)
     * Madmin: SIM | membros: SIM
     */
    public static function canManagePastoralEscalas() {
        $role = self::getUserRole();
        return in_array($role, self::coordinatorRoles(), true);
    }
    
    // =====================================================
    // PERMISSÕES DE EVENTOS
    // =====================================================
    
    /**
     * Pode visualizar eventos
     * Madmin: SIM | membros: SIM
     */
    public static function canViewEventos() {
        $role = self::getUserRole();
        return in_array($role, self::viewerRoles(), true);
    }
    
    /**
     * Administrador logado no módulo Pastoral Social (sessão própria do módulo ps_*).
     * Permite criar/editar/excluir eventos gerais via API a partir do calendário da pastoral.
     */
    public static function isPastoralSocialAdministrador() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION['user_id'])) {
            return false;
        }
        $tipo = $_SESSION['tipo_acesso'] ?? '';
        return $tipo === 'Administrador';
    }

    /**
     * UUID em membros_pastorais da "Pastoral Social" — destino do vínculo automático
     * quando administradores do módulo Pastoral Social criam eventos pelo calendário integrado.
     */
    public static function pastoralSocialPastoralIdMembros(): string {
        return '4f06ac5d-b039-11f0-aa01-566fe1410034';
    }

    /**
     * Pode criar eventos (na aba eventos principal)
     * Madmin: SIM | pastoral social admin: SIM | membros: NÃO
     */
    public static function canCreateEventos() {
        return self::isAdmin() || self::isPastoralSocialAdministrador();
    }
    
    /**
     * Pode editar eventos (na aba eventos principal)
     * Madmin: SIM | pastoral social admin: SIM | membros: NÃO
     */
    public static function canEditEventos() {
        return self::isAdmin() || self::isPastoralSocialAdministrador();
    }
    
    /**
     * Pode excluir eventos (na aba eventos principal)
     * Madmin: SIM | pastoral social admin: SIM | membros: NÃO
     */
    public static function canDeleteEventos() {
        return self::isAdmin() || self::isPastoralSocialAdministrador();
    }
    
    // =====================================================
    // PERMISSÕES DE RELATÓRIOS
    // =====================================================
    
    /**
     * Pode visualizar relatórios
     * Madmin: SIM | membros: SIM
     */
    public static function canViewRelatorios() {
        $role = self::getUserRole();
        return in_array($role, self::coordinatorRoles(), true);
    }
    
    // =====================================================
    // MÉTODOS LEGADOS (mantidos para compatibilidade)
    // =====================================================
    
    /**
     * Verifica se o usuário tem permissão para criar/editar/excluir
     * (método legado - usar métodos específicos acima)
     * 
     * @return bool True se tem permissão, false caso contrário
     */
    public static function canModify() {
        return self::isAdmin();
    }
    
    /**
     * Retorna erro de permissão negada
     * 
     * @param string $action Ação que foi negada (ex: "criar membro")
     * @return void Envia resposta JSON e encerra execução
     */
    public static function denyAccess($action = 'realizar esta operação') {
        // Limpar buffer de saída antes de enviar resposta
        if (ob_get_level()) {
            ob_end_clean();
        }
        require_once __DIR__ . '/Response.php';
        Response::error(
            "Acesso negado. Apenas administradores (contas de gestão) podem {$action}.",
            403
        );
        exit;
    }
    
    /**
     * Verifica permissão e retorna erro se não tiver acesso
     * 
     * @param string $action Ação que está sendo verificada
     * @return void Envia resposta JSON e encerra execução se não tiver permissão
     */
    public static function requireAdmin($action = 'realizar esta operação') {
        if (!self::isAdmin()) {
            self::denyAccess($action);
        }
    }
    
    /**
     * Obtém informações do usuário atual
     * 
     * @return array Informações do usuário ou array vazio se não logado
     */
    public static function getCurrentUser() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION['module_logged_in']) || $_SESSION['module_logged_in'] !== true) {
            return [];
        }
        
        return [
            'id' => $_SESSION['module_user_id'] ?? null,
            'username' => $_SESSION['module_username'] ?? null,
            'module_access' => $_SESSION['module_access'] ?? null,
            'is_admin' => self::isAdmin(),
            'is_parish_member' => self::isParishMember(),
            'membro_id' => $_SESSION['module_membro_id'] ?? null,
            'auth_source' => $_SESSION['module_auth_source'] ?? null,
        ];
    }
}

