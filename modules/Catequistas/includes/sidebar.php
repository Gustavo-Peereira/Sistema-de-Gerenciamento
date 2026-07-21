<?php
/**
 * Componente Sidebar - Sistema de Catequistas
 * Inclua este arquivo em todas as páginas para manter consistência
 *
 * Reutiliza $conn da página pai quando disponível (evita segunda conexão).
 */

// Determina qual página está ativa baseada no nome do arquivo atual
$current_page = basename($_SERVER['PHP_SELF']);

if (!isset($tem_acesso_configuracoes)) {
    $tem_acesso_configuracoes = false;
    if (isset($_SESSION['usuario_id'])) {
        if (($_SESSION['usuario_tipo'] ?? '') === 'admin') {
            $tem_acesso_configuracoes = true;
        } elseif (isset($conn) && $conn instanceof PDO) {
            require_once __DIR__ . '/../config/configuracoes_helper.php';
            $tem_acesso_configuracoes = ctqUsuarioTemAcessoConfiguracoes(
                $conn,
                (int) $_SESSION['usuario_id']
            );
        }
    }
}
?>

<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="logo" onclick="toggleSidebar()" style="cursor: pointer;">
            <i class="fas fa-cross"></i>
            <span>Sistema Catequistas</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <a href="dashboard.php" class="nav-item <?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>" title="Dashboard">
            <i class="fas fa-home"></i>
            <span>Dashboard</span>
        </a>
        <a href="lista_presenca.php" class="nav-item <?php echo $current_page === 'lista_presenca.php' ? 'active' : ''; ?>" title="Lista de Presença">
            <i class="fas fa-clipboard-check"></i>
            <span>Lista de Presença</span>
        </a>
        <a href="encontros.php" class="nav-item <?php echo $current_page === 'encontros.php' ? 'active' : ''; ?>" title="Encontros e Temas">
            <i class="fas fa-calendar-alt"></i>
            <span>Encontros e Temas</span>
        </a>
        <a href="documentacao.php" class="nav-item <?php echo $current_page === 'documentacao.php' ? 'active' : ''; ?>" title="Documentação">
            <i class="fas fa-file-alt"></i>
            <span>Documentação</span>
        </a>
        <?php if ($tem_acesso_configuracoes): ?>
        <a href="configuracoes.php" class="nav-item <?php echo $current_page === 'configuracoes.php' ? 'active' : ''; ?>" title="Configurações">
            <i class="fas fa-cog"></i>
            <span>Configurações</span>
        </a>
        <?php endif; ?>
        <!-- Páginas temporariamente desabilitadas -->
        <!--
        <a href="#" class="nav-item <?php echo $current_page === 'carometro.php' ? 'active' : ''; ?>" title="Galeria de Fotos">
            <i class="fas fa-users"></i>
            <span>Galeria de Fotos</span>
        </a>
        <a href="#" class="nav-item <?php echo $current_page === 'contatos.php' ? 'active' : ''; ?>" title="Lista de Contatos">
            <i class="fas fa-address-book"></i>
            <span>Lista de Contatos</span>
        </a>
        <a href="#" class="nav-item <?php echo $current_page === 'quartos.php' ? 'active' : ''; ?>" title="Quartos para Retiro">
            <i class="fas fa-bed"></i>
            <span>Quartos para Retiro</span>
        </a>
        <a href="catequistas.php" class="nav-item <?php echo $current_page === 'catequistas.php' ? 'active' : ''; ?>" title="Catequistas">
            <i class="fas fa-user-friends"></i>
            <span>Catequistas</span>
        </a>
        -->
    </nav>

    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar">
                <i class="fas fa-user"></i>
            </div>
            <div class="user-details">
                <span class="user-name"><?php echo htmlspecialchars($_SESSION['usuario_nome']); ?></span>
                <small><?php echo htmlspecialchars(ucfirst($_SESSION['area_acesso'] ?? 'geral')); ?></small>
            </div>
        </div>
        <a href="../controllers/logout_controller.php" class="btn-logout" title="Sair">
            <i class="fas fa-sign-out-alt"></i>
        </a>
    </div>
</aside>

<script>
/**
 * Toggle Sidebar - Recolhe/Expande a sidebar
 */
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.querySelector('.main-content');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const btnMobileMenu = document.getElementById('btnMobileMenu');
    
    // No mobile, fecha a sidebar (como se tivesse clicado fora)
    if (window.innerWidth <= 768) {
        sidebar.classList.remove('sidebar-open');
        if (sidebarOverlay) {
            sidebarOverlay.classList.remove('active');
        }
        document.body.style.overflow = '';
        // Mostra o botão hambúrguer quando sidebar fecha
        if (btnMobileMenu) {
            btnMobileMenu.style.display = 'flex';
        }
        return;
    }
    
    // No desktop, toggle normal (recolhe/expande)
    sidebar.classList.toggle('sidebar-collapsed');
    
    // Ajusta o conteúdo principal
    try {
        if (sidebar.classList.contains('sidebar-collapsed')) {
            mainContent.classList.add('main-content-expanded');
            localStorage.setItem('sidebarCollapsed', 'true');
        } else {
            mainContent.classList.remove('main-content-expanded');
            localStorage.setItem('sidebarCollapsed', 'false');
        }
    } catch (e) {
        // Ignora erros de localStorage (Tracking Prevention, modo privado, etc)
        console.warn('Não foi possível acessar localStorage:', e.message);
    }
}

/**
 * Restaura estado da sidebar ao carregar a página
 */
document.addEventListener('DOMContentLoaded', function() {
    // No mobile, não restaura estado (sempre começa fechada)
    if (window.innerWidth <= 768) {
        return;
    }
    
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.querySelector('.main-content');
    
    try {
        const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
        
        if (isCollapsed) {
            sidebar.classList.add('sidebar-collapsed');
            mainContent.classList.add('main-content-expanded');
        }
    } catch (e) {
        // Ignora erros de localStorage (Tracking Prevention, modo privado, etc)
        console.warn('Não foi possível acessar localStorage:', e.message);
    }
});
</script>
