/**
 * JavaScript para página de Catequistas
 * Sistema de Catequistas - 2025/2026
 */

// Variáveis globais
let catequistas = [];
let catequistaAtual = null;

// Inicialização
document.addEventListener('DOMContentLoaded', function() {
    console.log('Página de Catequistas carregada');
    
    // Configurar cor picker
    const corPicker = document.getElementById('cor');
    const corPreview = document.getElementById('corPreview');
    
    if (corPicker && corPreview) {
        corPicker.addEventListener('input', function() {
            corPreview.textContent = this.value;
            corPreview.style.color = this.value;
        });
    }
});

/**
 * Visualizar catequista
 */
function visualizarCatequista(id) {
    console.log('Visualizando catequista ID:', id);
    
    // Fechar modal de edição se estiver aberto
    fecharModalCatequista();
    
    // Buscar dados do catequista (simulação - em produção viria do servidor)
    const catequista = buscarCatequistaPorId(id);
    
    if (!catequista) {
        alert('Catequista não encontrado');
        return;
    }
    
    catequistaAtual = catequista;
    
    // Preencher modal
    document.getElementById('nomeCatequista').textContent = catequista.nome;
    document.getElementById('especialidadeCatequista').textContent = catequista.especialidade || 'Não informada';
    document.getElementById('emailCatequista').textContent = catequista.email || 'Não informado';
    document.getElementById('telefoneCatequista').textContent = catequista.telefone || 'Não informado';
    document.getElementById('corCatequista').textContent = catequista.cor;
    document.getElementById('quantidadeEncontros').textContent = catequista.quantidade_encontros || 0;
    document.getElementById('observacoesCatequista').textContent = catequista.observacoes || 'Nenhuma observação';
    
    // Configurar avatar
    const avatar = document.getElementById('avatarGrande');
    avatar.style.backgroundColor = catequista.cor;
    avatar.textContent = catequista.nome.substring(0, 2).toUpperCase();
    
    // Configurar cor display
    const corDisplay = document.getElementById('corCatequista');
    corDisplay.style.setProperty('--cor-atual', catequista.cor);
    
    // Abrir modal
    document.getElementById('modalVisualizar').style.display = 'flex';
}

/**
 * Editar catequista
 */
function editarCatequista(id) {
    console.log('Editando catequista ID:', id);
    
    // Fechar modal de visualização se estiver aberto
    fecharModal();
    
    if (id) {
        // Buscar dados do catequista
        const catequista = buscarCatequistaPorId(id);
        
        if (!catequista) {
            alert('Catequista não encontrado');
            return;
        }
        
        catequistaAtual = catequista;
        
        // Preencher formulário
        document.getElementById('catequista_id').value = catequista.id;
        document.getElementById('nome').value = catequista.nome;
        document.getElementById('email').value = catequista.email || '';
        document.getElementById('telefone').value = catequista.telefone || '';
        document.getElementById('especialidade').value = catequista.especialidade || '';
        document.getElementById('cor').value = catequista.cor;
        document.getElementById('observacoes').value = catequista.observacoes || '';
        
        // Atualizar preview da cor
        const corPreview = document.getElementById('corPreview');
        corPreview.textContent = catequista.cor;
        corPreview.style.color = catequista.cor;
        
        // Alterar título do modal
        document.getElementById('modalCatequistaTitle').textContent = 'Editar Catequista';
    } else {
        // Novo catequista
        catequistaAtual = null;
        document.getElementById('formCatequista').reset();
        document.getElementById('catequista_id').value = '';
        document.getElementById('modalCatequistaTitle').textContent = 'Adicionar Catequista';
    }
    
    // Abrir modal de edição
    document.getElementById('modalCatequista').style.display = 'flex';
}

/**
 * Abrir modal para adicionar catequista
 */
function abrirModalAdicionar() {
    editarCatequista();
}

/**
 * Salvar catequista
 */
function salvarCatequista() {
    console.log('Salvando catequista');
    
    const form = document.getElementById('formCatequista');
    const formData = new FormData(form);
    
    // Validar campos obrigatórios
    const nome = formData.get('nome');
    if (!nome || nome.trim() === '') {
        alert('Nome é obrigatório');
        return;
    }
    
    // Preparar dados
    const dados = {
        id: formData.get('id') || null,
        nome: nome.trim(),
        email: formData.get('email') || null,
        telefone: formData.get('telefone') || null,
        especialidade: formData.get('especialidade') || null,
        cor: formData.get('cor'),
        observacoes: formData.get('observacoes') || null
    };
    
    console.log('Dados do catequista:', dados);
    
    // Simular salvamento (em produção seria uma requisição AJAX)
    if (dados.id) {
        console.log('Atualizando catequista existente');
        // Aqui faria a requisição para atualizar
    } else {
        console.log('Criando novo catequista');
        // Aqui faria a requisição para criar
    }
    
    // Fechar modal e recarregar página
    fecharModalCatequista();
    alert('Catequista salvo com sucesso!');
    location.reload();
}

/**
 * Excluir catequista
 */
function excluirCatequista(id) {
    console.log('Excluindo catequista ID:', id);
    
    if (!confirm('Tem certeza que deseja excluir este catequista?')) {
        return;
    }
    
    // Simular exclusão (em produção seria uma requisição AJAX)
    console.log('Excluindo catequista:', id);
    
    alert('Catequista excluído com sucesso!');
    location.reload();
}

/**
 * Fechar modal
 */
function fecharModal() {
    document.getElementById('modalVisualizar').style.display = 'none';
}

/**
 * Fechar modal de catequista
 */
function fecharModalCatequista() {
    document.getElementById('modalCatequista').style.display = 'none';
}

/**
 * Buscar catequista por ID (simulação)
 * Em produção, isso viria do servidor
 */
function buscarCatequistaPorId(id) {
    // Simulação de dados - em produção seria uma requisição AJAX
    const catequistasSimulados = [
        {
            id: 1,
            nome: 'Julio',
            email: 'julio@catequistas.com',
            telefone: '(11) 99999-9999',
            cor: '#5f27cd',
            especialidade: 'Teologia',
            quantidade_encontros: 15,
            observacoes: 'Coordenador principal'
        },
        {
            id: 2,
            nome: 'Mariana',
            email: 'mariana@catequistas.com',
            telefone: '(11) 99999-9998',
            cor: '#5f27cd',
            especialidade: 'Formação',
            quantidade_encontros: 12,
            observacoes: 'Especialista em jovens'
        },
        {
            id: 3,
            nome: 'Silvia',
            email: 'silvia@catequistas.com',
            telefone: '(11) 99999-9992',
            cor: '#ff6b6b',
            especialidade: 'Adultos',
            quantidade_encontros: 20,
            observacoes: 'Especialista em crisma adulta'
        }
    ];
    
    return catequistasSimulados.find(c => c.id == id);
}

// Fechar modais ao clicar fora
window.onclick = function(event) {
    const modalVisualizar = document.getElementById('modalVisualizar');
    const modalCatequista = document.getElementById('modalCatequista');
    
    if (event.target === modalVisualizar) {
        fecharModal();
    }
    
    if (event.target === modalCatequista) {
        fecharModalCatequista();
    }
}

// Prevenir propagação de eventos nos modais
document.querySelectorAll('.modal-content').forEach(modal => {
    modal.addEventListener('click', function(e) {
        e.stopPropagation();
    });
});
