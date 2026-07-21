/**
 * Encontros Catequistas JavaScript
 */

console.log('Arquivo encontros.js carregado');

let catequistasCount = 0;
let encontroParaExcluir = null;

document.addEventListener('DOMContentLoaded', function() {
    console.log('Encontros Catequistas carregado');
    
    // Mobile menu é gerenciado pelo dashboard.js que é carregado antes
    // Não precisa duplicar o código aqui
    
    // Modal de exclusão removido - event listener removido
    
    // Botões de exclusão removidos - event listeners removidos
    
    // Event listener para o botão de confirmar encontro
    const btnConfirmar = document.getElementById('btnConfirmar');
    if (btnConfirmar) {
        console.log('Botão de confirmar encontro encontrado');
        btnConfirmar.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            console.log('Botão de confirmar clicado - Event listener funcionando');
            processarConfirmacao();
        });
    } else {
        console.error('Botão de confirmar encontro não encontrado');
    }
    
    // Funções de teste removidas - botões de exclusão removidos
});

/**
 * Abre modal para editar encontro
 */
function editarEncontro(id, origem = null) {
    console.log('editarEncontro chamada com ID:', id);
    window.origemEncontroAtual = origem;
    
    const modal = document.getElementById('modalEncontro');
    const form = document.getElementById('formEncontro');
    const title = document.getElementById('modalTitle');
    
    console.log('Elementos encontrados:', {
        modal: !!modal,
        form: !!form,
        title: !!title
    });
    
    // Busca dados do encontro
    buscarDadosEncontro(id, origem)
        .then(dados => {
            console.log('Dados do encontro recebidos:', dados);
            
            try {
                // Preenche o formulário
                console.log('Chamando preencherFormularioEncontro...');
                preencherFormularioEncontro(dados);
                console.log('preencherFormularioEncontro concluída');
                
                // Atualiza título
                title.textContent = 'Editar Encontro';
                
                // Controla exibição dos botões baseado no tipo de encontro
                controlarExibicaoBotoesTurma(dados);
                
                // Bloqueia scroll do body
                document.body.style.overflow = 'hidden';
                
                // Mostra modal
                modal.style.display = 'flex';
                console.log('Modal exibido');
                
                // Foca no primeiro campo
                setTimeout(() => {
                    document.getElementById('tema_completo').focus();
                }, 100);
            } catch (error) {
                console.error('Erro ao preencher formulário:', error);
                mostrarMensagem('Erro ao preencher formulário: ' + error.message, 'error');
            }
        })
        .catch(error => {
            console.error('Erro ao buscar dados:', error);
            mostrarMensagem('Erro ao carregar dados do encontro', 'error');
        });
}

/**
 * Busca dados do encontro via AJAX
 */
async function buscarDadosEncontro(id, origem = null) {
    const ctxList = new URLSearchParams(window.location.search).get('contexto') || 'crisma';
    let qs = `id=${id}&contexto=${encodeURIComponent(ctxList)}`;
    if (origem) qs += `&origem=${encodeURIComponent(origem)}`;
    const url = `../controllers/buscar_encontro.php?${qs}`;
    const response = await fetch(url);
    const data = await response.json();
    
    if (!data.success) {
        throw new Error(data.message);
    }
    
    return data.encontro;
}

/**
 * Preenche o formulário com os dados do encontro
 */
function preencherFormularioEncontro(dados) {
    console.log('=== PREENCHER FORMULÁRIO ENCONTRO INICIADO ===');
    console.log('Dados recebidos:', dados);
    
    document.getElementById('encontro_id').value = dados.id || '';
    document.getElementById('origem_tabela').value = dados.origem || '';
    const turmaSelect = document.getElementById('turma_encontro');
    if (turmaSelect && dados.origem) {
        turmaSelect.value = dados.origem;
    }
    document.getElementById('data_encontro').value = dados.data_encontro || '';
    document.getElementById('tema_completo').value = dados.tema_completo || '';
    document.getElementById('tem_encontro').checked = dados.tem_encontro == 1;
    document.getElementById('observacoes_encontro').value = dados.observacoes_encontro || '';
    
    // Limpa catequistas existentes
    document.getElementById('catequistas-lista').innerHTML = '';
    catequistasCount = 0;
    
    // Determina se é encontro de domingo ou terça
    const dataEncontro = new Date(dados.data_encontro + 'T00:00:00');
    const diaSemana = dataEncontro.getDay(); // 0 = domingo, 2 = terça
    
    console.log('Preenchendo formulário - Data:', dados.data_encontro, 'Dia da semana:', diaSemana);
    
    if (diaSemana !== 0) {
        // Dias sem turmas simultâneas usam a lista genérica.
        console.log('Carregando catequistas da turma selecionada');
        console.log('Dados completos recebidos:', dados);
        console.log('Campo catequistas_terca:', dados.catequistas_terca);
        console.log('Campo cores_terca:', dados.cores_terca);
        
        if (dados.catequistas_terca) {
            try {
                const catequistas = JSON.parse(dados.catequistas_terca);
                const cores = JSON.parse(dados.cores_terca || '[]');
                
                console.log('Catequistas de terça encontrados:', catequistas);
                console.log('Cores de terça encontradas:', cores);
                
                catequistas.forEach((catequista, index) => {
                    adicionarCatequista(catequista, cores[index] || '#ff6b6b');
                });
            } catch (e) {
                console.error('Erro ao parsear catequistas de terça:', e);
            }
        } else {
            console.log('Nenhum catequista de terça encontrado');
            console.log('Verificando campo catequistas (antigo):', dados.catequistas);
            console.log('Verificando campo cores_catequistas (antigo):', dados.cores_catequistas);
            
            // Fallback para campos antigos
            if (dados.catequistas) {
                try {
                    const catequistas = JSON.parse(dados.catequistas);
                    const cores = JSON.parse(dados.cores_catequistas || '[]');
                    
                    console.log('Usando campos antigos - Catequistas:', catequistas);
                    console.log('Usando campos antigos - Cores:', cores);
                    
                    catequistas.forEach((catequista, index) => {
                        adicionarCatequista(catequista, cores[index] || '#ff6b6b');
                    });
                } catch (e) {
                    console.error('Erro ao parsear catequistas antigos:', e);
                }
            }
        }
    } else {
        // Domingo - não carrega catequistas aqui (será carregado nas turmas)
        console.log('Encontro de DOMINGO - catequistas serão carregados nas turmas');
    }
}

/**
 * Adiciona grupo de catequistas pré-definidos
 */
function adicionarGrupoCatequistas(grupoTexto) {
    console.log('Adicionando grupo de catequistas:', grupoTexto);
    
    // Cores específicas para cada grupo de catequistas
    const coresGrupos = {
        'Julio, Mariana, Gobato': '#5f27cd',
        'Felipe, Ana Paula': '#ffa726',
        'Lila, Fran, Ceci': '#4ecdc4',
        'Rodrigo, Gobato': '#66bb6a',
        'Silvia, Rodrigo': '#ffa9f4',
        'Silvia, Welton': '#ff6b6b',
        'Juliana, Junior': '#3A66FF',
        'Juliana, Maria': '#ffa9f4',
        'Junior, Maria': '#f7e6b4'
    };
    
    // Cores padrão do sistema para catequistas individuais
    const coresPadrao = [
        '#ff6b6b', '#4ecdc4', '#45b7d1', '#96ceb4', '#feca57', 
        '#ff9ff3', '#54a0ff', '#5f27cd', '#f7e6b4', '#ffa726'
    ];
    
    // Divide o grupo em catequistas individuais - lógica melhorada
    let catequistas = [];
    
    // Primeiro, tenta dividir por vírgulas
    if (grupoTexto.includes(',')) {
        catequistas = grupoTexto.split(',').map(nome => nome.trim()).filter(nome => nome);
    } 
    // Se não tem vírgula, tenta dividir por " e " (com espaços)
    else if (grupoTexto.includes(' e ')) {
        catequistas = grupoTexto.split(' e ').map(nome => nome.trim()).filter(nome => nome);
    }
    // Se não tem separadores, mantém como está
    else {
        catequistas = [grupoTexto.trim()];
    }
    
    console.log('Catequistas extraídos:', catequistas);
    
    // Obtém a cor específica do grupo ou usa cor padrão
    const corGrupo = coresGrupos[grupoTexto] || coresPadrao[0];
    
    // Adiciona cada catequista do grupo com a mesma cor
    catequistas.forEach((nome, index) => {
        adicionarCatequista(nome, corGrupo);
    });
    
    // Mostra feedback visual
    mostrarMensagem(`Grupo "${grupoTexto}" adicionado!`, 'success');
}

/**
 * Adiciona um campo de catequista
 */
function adicionarCatequista(nome = '', cor = '#ff6b6b') {
    catequistasCount++;
    
    const container = document.getElementById('catequistas-lista');
    const div = document.createElement('div');
    div.className = 'catequista-input-group';
    div.innerHTML = `
        <input type="text" 
               placeholder="Nome do catequista" 
               value="${nome}"
               class="catequista-nome">
        <div class="cor-picker-wrapper">
        <div class="cor-picker" 
             id="cor-picker-${catequistasCount}"
             style="background-color: ${cor};"
             onclick="selecionarCor(this)"
             data-cor="${cor}"></div>
        <button type="button" 
                    class="btn-remove-cor"
                    onclick="removerCor(this)"
                    title="Remover cor">
            <i class="fas fa-times"></i>
            </button>
        </div>
        <button type="button" 
                class="btn-remove-catequista"
                onclick="removerCatequista(this)"
                title="Remover catequista">
            <i class="fas fa-trash-alt"></i>
        </button>
    `;
    
    container.appendChild(div);
}

/**
 * Remove a cor do catequista (reseta para cor padrão)
 */
function removerCor(button) {
    event.preventDefault();
    event.stopPropagation();
    
    const corElement = button.previousElementSibling;
    const corPadrao = '#ff6b6b';
    
    if (corElement) {
        // Verifica se é cor-picker ou catequista-cor-preview
        if (corElement.classList.contains('cor-picker')) {
            corElement.style.backgroundColor = corPadrao;
            corElement.setAttribute('data-cor', corPadrao);
        } else if (corElement.classList.contains('catequista-cor-preview')) {
            corElement.style.backgroundColor = corPadrao;
            // Atualiza o input hidden se existir
            const container = corElement.closest('.catequista-cor-container');
            if (container) {
                const hiddenInput = container.querySelector('.catequista-cor');
                if (hiddenInput) {
                    hiddenInput.value = corPadrao;
                }
            }
        }
    }
}

/**
 * Remove um campo de catequista
 */
function removerCatequista(button) {
    // Se recebeu um ID (string), encontra o elemento
    if (typeof button === 'string') {
        const elemento = document.getElementById(button);
        if (elemento) {
            elemento.remove();
        }
    } else {
        // Se recebeu o elemento do botão, remove o parent
        button.parentElement.remove();
    }
}

/**
 * Seleciona cor para catequista - Menu Dropdown
 */
function selecionarCor(elemento) {
    // Previne o comportamento padrão se o evento estiver disponível
    if (typeof event !== 'undefined') {
    event.preventDefault();
    event.stopPropagation();
    }
    
    // Remove dropdowns existentes
    const dropdownsExistentes = document.querySelectorAll('.cor-dropdown');
    dropdownsExistentes.forEach(dropdown => dropdown.remove());
    
    // Obtém o ID do elemento ou cria um identificador único
    const elementoId = elemento.id || elemento.getAttribute('id') || 'cor-picker-' + Date.now();
    if (!elemento.id) {
        elemento.id = elementoId;
    }
    
    // Cria o dropdown de cores
    const dropdown = document.createElement('div');
    dropdown.className = 'cor-dropdown';
    dropdown.innerHTML = `
        <div class="cor-dropdown-content">
            <div class="cor-option" style="background-color: #ff6b6b;" data-cor="#ff6b6b" onclick="aplicarCor(this, '${elementoId}')"></div>
            <div class="cor-option" style="background-color: #4ecdc4;" data-cor="#4ecdc4" onclick="aplicarCor(this, '${elementoId}')"></div>
            <div class="cor-option" style="background-color: #45b7d1;" data-cor="#45b7d1" onclick="aplicarCor(this, '${elementoId}')"></div>
            <div class="cor-option" style="background-color: #96ceb4;" data-cor="#96ceb4" onclick="aplicarCor(this, '${elementoId}')"></div>
            <div class="cor-option" style="background-color: #feca57;" data-cor="#feca57" onclick="aplicarCor(this, '${elementoId}')"></div>
            <div class="cor-option" style="background-color: #ff9ff3;" data-cor="#ff9ff3" onclick="aplicarCor(this, '${elementoId}')"></div>
            <div class="cor-option" style="background-color: #54a0ff;" data-cor="#54a0ff" onclick="aplicarCor(this, '${elementoId}')"></div>
            <div class="cor-option" style="background-color: #5f27cd;" data-cor="#5f27cd" onclick="aplicarCor(this, '${elementoId}')"></div>
            <div class="cor-option" style="background-color: #f7e6b4;" data-cor="#f7e6b4" onclick="aplicarCor(this, '${elementoId}')"></div>
            <div class="cor-option" style="background-color: #ffa726;" data-cor="#ffa726" onclick="aplicarCor(this, '${elementoId}')"></div>
            <div class="cor-option" style="background-color: #66bb6a;" data-cor="#66bb6a" onclick="aplicarCor(this, '${elementoId}')"></div>
            <div class="cor-option" style="background-color: #ef5350;" data-cor="#ef5350" onclick="aplicarCor(this, '${elementoId}')"></div>
        </div>
    `;
    
    // Posiciona o dropdown
    const rect = elemento.getBoundingClientRect();
    dropdown.style.position = 'fixed';
    dropdown.style.top = (rect.bottom + 5) + 'px';
    dropdown.style.left = rect.left + 'px';
    dropdown.style.zIndex = '9999';
    
    // Adiciona ao body
    document.body.appendChild(dropdown);
    
    // Adiciona evento para fechar ao clicar fora
    setTimeout(() => {
        const fecharDropdown = function(e) {
            if (!dropdown.contains(e.target) && e.target !== elemento && !elemento.contains(e.target)) {
                dropdown.remove();
                document.removeEventListener('click', fecharDropdown);
            }
        };
        document.addEventListener('click', fecharDropdown);
    }, 100);
}

/**
 * Aplica a cor selecionada
 */
function aplicarCor(corElemento, corPickerId) {
    // Previne o comportamento padrão se o evento estiver disponível
    if (typeof event !== 'undefined') {
    event.preventDefault();
    event.stopPropagation();
    }
    
    const cor = corElemento.dataset.cor;
    const corPicker = document.getElementById(corPickerId);
    
    if (corPicker) {
        corPicker.style.backgroundColor = cor;
        corPicker.setAttribute('data-cor', cor);
        
        // Se for catequista-cor-preview, atualiza também o input hidden
        if (corPicker.classList.contains('catequista-cor-preview')) {
            const container = corPicker.closest('.catequista-cor-container');
            if (container) {
                const hiddenInput = container.querySelector('.catequista-cor');
                if (hiddenInput) {
                    hiddenInput.value = cor;
                }
            }
        }
        
        // Adiciona uma animação visual
        corPicker.style.transform = 'scale(1.1)';
        setTimeout(() => {
            corPicker.style.transform = 'scale(1)';
        }, 200);
    }
    
    // Remove o dropdown
    const dropdown = document.querySelector('.cor-dropdown');
    if (dropdown) {
        dropdown.remove();
    }
}

/**
 * Fecha o modal
 */
/**
 * Verifica se há algum modal aberto e restaura scroll se não houver
 */
function verificarERestaurarScroll() {
    const modalEncontro = document.getElementById('modalEncontro');
    const modalConfirmacao = document.getElementById('modalConfirmacao');
    const modalCatequistasA = document.getElementById('modalCatequistasTurmaA');
    const modalCatequistasB = document.getElementById('modalCatequistasTurmaB');
    
    const temModalAberto = 
        (modalEncontro && modalEncontro.style.display === 'flex') ||
        (modalConfirmacao && modalConfirmacao.style.display === 'flex') ||
        (modalCatequistasA && modalCatequistasA.style.display === 'flex') ||
        (modalCatequistasB && modalCatequistasB.style.display === 'flex');
    
    if (!temModalAberto) {
        document.body.style.overflow = '';
    }
}

function fecharModal() {
    const modal = document.getElementById('modalEncontro');
    modal.style.display = 'none';
    
    // Verifica e restaura scroll se não houver outros modais abertos
    verificarERestaurarScroll();
}

function novoEncontro() {
    const modal = document.getElementById('modalEncontro');
    const form = document.getElementById('formEncontro');
    const title = document.getElementById('modalTitle');
    if (!modal || !form) return;
    form.reset();
    window.origemEncontroAtual = null;
    document.getElementById('encontro_id').value = '';
    document.getElementById('origem_tabela').value = '';
    document.getElementById('tem_encontro').checked = true;
    document.getElementById('catequistas-lista').innerHTML = '';
    document.getElementById('catequistas-lista-turma-a').innerHTML = '';
    document.getElementById('catequistas-lista-turma-b').innerHTML = '';
    catequistasCount = 0;
    if (title) title.textContent = 'Novo Encontro';
    document.body.style.overflow = 'hidden';
    modal.style.display = 'flex';
}

function abrirModalTurma() {
    const modal = document.getElementById('modalTurma');
    document.getElementById('formTurma')?.reset();
    if (modal) {
        document.body.style.overflow = 'hidden';
        modal.style.display = 'flex';
    }
}

function fecharModalTurma() {
    const modal = document.getElementById('modalTurma');
    if (modal) modal.style.display = 'none';
    verificarERestaurarScroll();
}

function salvarTurmaDinamica() {
    const form = document.getElementById('formTurma');
    const formData = new FormData(form);
    const dados = {
        contexto: formData.get('contexto'),
        dia: formData.get('dia'),
        quantidade: formData.get('quantidade')
    };
    fetch('../controllers/salvar_turma_dinamica.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(dados)
    })
        .then(response => response.json())
        .then(data => {
            if (!data.success) throw new Error(data.message || 'Erro ao criar turma');
            mostrarMensagem(data.message || 'Turma criada com sucesso', 'success');
            fecharModalTurma();
            setTimeout(() => window.location.reload(), 800);
        })
        .catch(error => mostrarMensagem(error.message, 'error'));
}

function excluirEncontro(id, origem) {
    if (!confirm('Deseja excluir este encontro e as presenças relacionadas?')) {
        return;
    }
    fetch('../controllers/excluir_encontro.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            encontro_id: id,
            origem,
            contexto: new URLSearchParams(window.location.search).get('contexto') || 'crisma'
        })
    })
        .then(response => response.json())
        .then(data => {
            if (!data.success) throw new Error(data.message || 'Erro ao excluir encontro');
            mostrarMensagem(data.message || 'Encontro excluído com sucesso', 'success');
            setTimeout(() => window.location.reload(), 800);
        })
        .catch(error => mostrarMensagem(error.message, 'error'));
}

/**
 * Salva os dados do encontro
 */
function salvarEncontro() {
    const form = document.getElementById('formEncontro');
    const formData = new FormData(form);
    
    // Obtém a origem do encontro (tabela dinâmica selecionada)
    let origem = document.getElementById('origem_tabela').value || document.getElementById('turma_encontro').value || window.origemEncontroAtual || null;
    
    // Determina se é encontro de domingo ou terça (fallback se origem não estiver disponível)
    const dataEncontro = new Date(formData.get('data_encontro') + 'T00:00:00');
    const diaSemana = dataEncontro.getDay();
    const isDomingo = diaSemana === 0;
    const isTerca = diaSemana === 2;
    
    console.log('Salvando encontro - Data:', formData.get('data_encontro'), 'Dia da semana:', diaSemana, 'Origem:', origem);
    
    // Prepara dados básicos
    const dados = {
        id: formData.get('id'),
        contexto: formData.get('contexto') || new URLSearchParams(window.location.search).get('contexto') || 'crisma',
        origem: origem, // Passa a origem para o controller
        turma_encontro: document.getElementById('turma_encontro').value,
        data_encontro: formData.get('data_encontro'),
        tema_completo: formData.get('tema_completo'),
        tem_encontro: document.getElementById('tem_encontro').checked ? 1 : 0,
        observacoes_encontro: formData.get('observacoes_encontro')
    };
    
    if (!isDomingo) {
        // Dias sem turmas simultâneas salvam catequistas na própria turma selecionada.
        console.log('Salvando catequistas da turma selecionada');
        const catequistas = [];
        const cores = [];
        
        // Para terça-feira, usa a estrutura específica
        console.log('=== DEBUG TERÇA-FEIRA ===');
        const inputs = document.querySelectorAll('.catequista-nome');
        const corPickers = document.querySelectorAll('.cor-picker');
        
        console.log('Inputs encontrados:', inputs.length);
        console.log('Cor pickers encontrados:', corPickers.length);
        console.log('Todos os inputs na página:', document.querySelectorAll('input[type="text"]').length);
        
        inputs.forEach((input, index) => {
            console.log(`Input ${index}:`, input.value.trim());
            if (input.value.trim()) {
                catequistas.push(input.value.trim());
                // Verifica se existe o corPicker correspondente
                const cor = corPickers[index] ? corPickers[index].dataset.cor : '#ff6b6b';
                cores.push(cor);
                console.log(`Catequista ${index} adicionado:`, input.value.trim(), 'Cor:', cor);
            }
        });
        
        console.log('Total de catequistas encontrados:', catequistas.length);
        
        dados.catequistas_terca = catequistas.length > 0 ? JSON.stringify(catequistas) : null;
        dados.cores_terca = cores.length > 0 ? JSON.stringify(cores) : null;
        
        console.log('Catequistas de terça:', catequistas);
        console.log('Cores de terça:', cores);
        
    } else if (isDomingo) {
        // Domingo - salva catequistas das turmas A e B
        console.log('Salvando catequistas de DOMINGO');
        
        // Coleta catequistas da Turma A
        const containerA = document.getElementById('catequistas-lista-turma-a');
        const catequistasA = [];
        const coresA = [];
        if (containerA) {
            containerA.querySelectorAll('.catequista-item').forEach(item => {
                const nome = item.querySelector('.catequista-nome').value.trim();
                const cor = item.querySelector('.catequista-cor').value;
                if (nome) {
                    catequistasA.push(nome);
                    coresA.push(cor);
                }
            });
        }
        
        // Coleta catequistas da Turma B
        const containerB = document.getElementById('catequistas-lista-turma-b');
        const catequistasB = [];
        const coresB = [];
        if (containerB) {
            containerB.querySelectorAll('.catequista-item').forEach(item => {
                const nome = item.querySelector('.catequista-nome').value.trim();
                const cor = item.querySelector('.catequista-cor').value;
                if (nome) {
                    catequistasB.push(nome);
                    coresB.push(cor);
                }
            });
        }
        
        dados.catequistas_domingo_a = catequistasA.length > 0 ? JSON.stringify(catequistasA) : null;
        dados.cores_domingo_a = coresA.length > 0 ? JSON.stringify(coresA) : null;
        dados.catequistas_domingo_b = catequistasB.length > 0 ? JSON.stringify(catequistasB) : null;
        dados.cores_domingo_b = coresB.length > 0 ? JSON.stringify(coresB) : null;
        
        console.log('Catequistas Turma A:', catequistasA);
        console.log('Catequistas Turma B:', catequistasB);
    }
    
    console.log('Dados finais para envio:', dados);
    
    // Envia via AJAX
    fetch('../controllers/salvar_encontro.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(dados)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Mostra mensagem de sucesso dentro do modal primeiro
            mostrarMensagemModal('✓ Encontro salvo com sucesso!', 'success');
            
            // Fecha o modal após 2 segundos para o usuário ver a mensagem
            setTimeout(() => {
                fecharModal();
                
                // Mostra mensagem na página também
                mostrarMensagem('✓ Encontro salvo com sucesso!', 'success');
                
                // Recarrega a página após mais 2 segundos
                setTimeout(() => {
                    window.location.reload();
                }, 2000);
            }, 2000);
        } else {
            mostrarMensagemModal(data.message || 'Erro ao salvar encontro', 'error');
            mostrarMensagem(data.message || 'Erro ao salvar encontro', 'error');
        }
    })
    .catch(error => {
        console.error('Erro:', error);
        mostrarMensagemModal('Erro ao salvar encontro. Tente novamente.', 'error');
        mostrarMensagem('Erro ao salvar encontro. Tente novamente.', 'error');
    });
}

// Funções de modal de catequistas removidas conforme solicitado

/**
 * Mostra mensagem de feedback no modal
 */
function mostrarMensagemModal(mensagem, tipo) {
    // Remove mensagens anteriores do modal
    const alertasAntigos = document.querySelectorAll('#modalEncontro .alert-modal');
    alertasAntigos.forEach(alerta => alerta.remove());
    
    // Cria nova mensagem
    const alert = document.createElement('div');
    alert.className = `alert-modal alert-${tipo}`;
    
    const icon = tipo === 'success' ? 'check-circle' : 'exclamation-circle';
    alert.innerHTML = `<i class="fas fa-${icon}"></i> ${mensagem}`;
    
    // Insere no modal (dentro do modal-content, após o header)
    const modal = document.getElementById('modalEncontro');
    if (modal) {
        const modalContent = modal.querySelector('.modal-content');
        const modalHeader = modal.querySelector('.modal-header');
        
        if (modalHeader && modalContent) {
            modalHeader.insertAdjacentElement('afterend', alert);
            
            // Remove após 4 segundos (mas será fechado antes pelo timeout do sucesso)
            setTimeout(() => {
                if (alert.parentNode) {
                    alert.style.opacity = '0';
                    alert.style.transition = 'opacity 0.5s';
                    setTimeout(() => {
                        if (alert.parentNode) {
                            alert.remove();
                        }
                    }, 500);
                }
            }, 4000);
        }
    }
}

/**
 * Mostra mensagem de feedback na página
 */
function mostrarMensagem(mensagem, tipo) {
    // Remove mensagens anteriores
    const alertasAntigos = document.querySelectorAll('.alert');
    alertasAntigos.forEach(alerta => alerta.remove());
    
    // Cria nova mensagem
    const alert = document.createElement('div');
    alert.className = `alert alert-${tipo}`;
    
    const icon = tipo === 'success' ? 'check-circle' : 'exclamation-circle';
    alert.innerHTML = `<i class="fas fa-${icon}"></i> ${mensagem}`;
    
    // Insere após o header (com verificação de existência)
    const header = document.querySelector('.content-header');
    if (header) {
        header.insertAdjacentElement('afterend', alert);
    } else {
        // Se não encontrar o header, insere no body
        document.body.insertBefore(alert, document.body.firstChild);
    }
    
    // Remove após 5 segundos
    setTimeout(() => {
        alert.style.opacity = '0';
        alert.style.transition = 'opacity 0.5s';
        setTimeout(() => alert.remove(), 500);
    }, 5000);
}

/**
 * Fecha modal ao clicar fora dele
 */
document.addEventListener('click', function(e) {
    const modalEncontro = document.getElementById('modalEncontro');
    const modalCatequistas = document.getElementById('modalCatequistas');
    
    if (e.target === modalEncontro) {
        fecharModal();
    }
    
    if (e.target === modalCatequistas) {
        fecharModalCatequistas();
    }
});

/**
 * Fecha modal com ESC
 */
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        fecharModal();
        fecharModalCatequistas();
        fecharModalConfirmacao();
    }
});

// ========================================
// FUNÇÕES DE CONFIRMAÇÃO DE ENCONTROS
// ========================================

// Variáveis globais para confirmação
let encontroConfirmacaoId = null;
let encontroConfirmacaoStatus = false;
let encontroConfirmacaoOrigem = null;

/**
 * Confirma encontro
 */
function confirmarEncontro(encontroId, jaConcluido, origem = null) {
    console.log('confirmarEncontro chamada com:', { encontroId, jaConcluido });
    
    encontroConfirmacaoId = encontroId;
    encontroConfirmacaoStatus = jaConcluido;
    encontroConfirmacaoOrigem = origem;
    
    const modal = document.getElementById('modalConfirmacao');
    const titulo = document.getElementById('modalConfirmacaoTitle');
    const pergunta = document.getElementById('confirmacaoPergunta');
    const detalhes = document.getElementById('confirmacaoDetalhes');
    const icone = document.getElementById('confirmacaoIcon');
    const botao = document.getElementById('btnConfirmar');
    
    console.log('Elementos encontrados:', { modal, titulo, pergunta, detalhes, icone, botao });
    
    if (jaConcluido) {
        titulo.textContent = 'Desmarcar Encontro';
        pergunta.textContent = 'Deseja marcar este encontro como não concluído?';
        detalhes.textContent = 'Esta ação irá remover o encontro das métricas da dashboard.';
        icone.className = 'fas fa-times-circle';
        botao.innerHTML = '<i class="fas fa-times"></i> Desmarcar';
        botao.style.background = 'linear-gradient(135deg, #f44336, #d32f2f)';
    } else {
        titulo.textContent = 'Confirmar Encontro';
        pergunta.textContent = 'Deseja marcar este encontro como concluído?';
        detalhes.textContent = 'Esta ação irá atualizar as métricas da dashboard.';
        icone.className = 'fas fa-check-circle';
        botao.innerHTML = '<i class="fas fa-check"></i> Confirmar';
        botao.style.background = 'linear-gradient(135deg, #4caf50, #2e7d32)';
    }
    
    // Limpa observações
    document.getElementById('observacoes_conclusao').value = '';
    
    // Bloqueia scroll do body (se já não estiver bloqueado)
    document.body.style.overflow = 'hidden';
    
    modal.style.display = 'flex';
}

/**
 * Fecha modal de confirmação
 */
function fecharModalConfirmacao() {
    document.getElementById('modalConfirmacao').style.display = 'none';
    
    // Verifica e restaura scroll se não houver outros modais abertos
    verificarERestaurarScroll();
    encontroConfirmacaoId = null;
    encontroConfirmacaoStatus = false;
    encontroConfirmacaoOrigem = null;
}

/**
 * Processa confirmação
 */
function processarConfirmacao() {
    console.log('=== PROCESSAR CONFIRMAÇÃO INICIADO ===');
    
    if (!encontroConfirmacaoId) {
        console.error('ID do encontro não definido');
        mostrarMensagem('Erro: ID do encontro não definido', 'error');
        return;
    }
    
    const observacoes = document.getElementById('observacoes_conclusao').value;
    const novoStatus = !encontroConfirmacaoStatus;
    
    console.log('Processando confirmação:', {
        encontroId: encontroConfirmacaoId,
        statusAtual: encontroConfirmacaoStatus,
        novoStatus: novoStatus,
        observacoes: observacoes
    });
    
    // Mostra loading no botão
    const botao = document.getElementById('btnConfirmar');
    const textoOriginal = botao.innerHTML;
    botao.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processando...';
    botao.disabled = true;
    
    // Envia requisição
    fetch('../controllers/salvar_conclusao_encontro.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            encontro_id: encontroConfirmacaoId,
            origem: encontroConfirmacaoOrigem,
            contexto: new URLSearchParams(window.location.search).get('contexto') || 'crisma',
            concluido: novoStatus ? 1 : 0,
            observacoes: observacoes
        })
    })
    .then(response => {
        console.log('Resposta recebida:', response.status, response.statusText);
        return response.json();
    })
    .then(data => {
        console.log('Dados recebidos:', data);
        
        if (data.success) {
            console.log('Sucesso! Atualizando interface...');
            
            // Atualiza a interface
            atualizarInterfaceEncontro(encontroConfirmacaoId, novoStatus);
            
            // Fecha o modal
            fecharModalConfirmacao();
            
            // Mostra mensagem de sucesso
            mostrarMensagem(
                novoStatus ? 'Encontro marcado como concluído!' : 'Encontro desmarcado!',
                'success'
            );
        } else {
            console.error('Erro no servidor:', data.message);
            throw new Error(data.message || 'Erro ao processar confirmação');
        }
    })
    .catch(error => {
        console.error('Erro completo:', error);
        mostrarMensagem('Erro ao processar confirmação: ' + error.message, 'error');
        
        // Restaura botão
        botao.innerHTML = textoOriginal;
        botao.disabled = false;
    });
}

/**
 * Atualiza interface do encontro
 */
function atualizarInterfaceEncontro(encontroId, concluido) {
    console.log('=== ATUALIZAR INTERFACE ENCONTRO ===');
    console.log('Encontro ID:', encontroId, 'Concluído:', concluido);
    
    // Encontra o botão do encontro usando data attribute
    const botao = document.querySelector(`.btn-check[data-encontro-id="${encontroId}"]`);
    
    if (!botao) {
        console.error('Botão do encontro não encontrado para ID:', encontroId);
        console.log('Todos os botões encontrados:', document.querySelectorAll('.btn-check'));
        return;
    }
    
    console.log('Botão encontrado:', botao);
    
    // Atualiza classes e ícone
    if (concluido) {
        botao.classList.add('concluido');
        botao.querySelector('i').className = 'fas fa-check-circle';
        botao.title = 'Marcar como não concluído';
        console.log('Encontro marcado como concluído');
    } else {
        botao.classList.remove('concluido');
        botao.querySelector('i').className = 'fas fa-circle';
        botao.title = 'Marcar como concluído';
        console.log('Encontro desmarcado');
    }
    
    // Atualiza onclick
    botao.setAttribute('onclick', `confirmarEncontro(${encontroId}, ${concluido})`);
    console.log('Onclick atualizado para:', botao.getAttribute('onclick'));
}

// Funções de exclusão removidas conforme solicitado

/**
 * Abrir modal de catequistas para Turma A
 */
function abrirModalCatequistasTurmaA(encontroId = null) {
    console.log('Abrindo modal Turma A para encontro:', encontroId);
    
    // Se não foi passado ID, pegar do modal de editar
    if (!encontroId) {
        encontroId = document.getElementById('encontro_id').value;
    }
    
    // Preencher ID do encontro
    document.getElementById('encontro_id_turma_a').value = encontroId;
    
    // Limpar lista de catequistas
    document.getElementById('catequistas-lista-turma-a').innerHTML = '';
    
    // Bloqueia scroll do body (se já não estiver bloqueado)
    document.body.style.overflow = 'hidden';
    
    // Abrir modal
    document.getElementById('modalCatequistasTurmaA').style.display = 'flex';
}

/**
 * Abrir modal de catequistas para Turma B
 */
function abrirModalCatequistasTurmaB(encontroId = null) {
    console.log('Abrindo modal Turma B para encontro:', encontroId);
    
    // Se não foi passado ID, pegar do modal de editar
    if (!encontroId) {
        encontroId = document.getElementById('encontro_id').value;
    }
    
    // Preencher ID do encontro
    document.getElementById('encontro_id_turma_b').value = encontroId;
    
    // Limpar lista de catequistas
    document.getElementById('catequistas-lista-turma-b').innerHTML = '';
    
    // Bloqueia scroll do body (se já não estiver bloqueado)
    document.body.style.overflow = 'hidden';
    
    // Abrir modal
    document.getElementById('modalCatequistasTurmaB').style.display = 'flex';
}

/**
 * Fechar modal de catequistas Turma A
 */
function fecharModalCatequistasTurmaA() {
    document.getElementById('modalCatequistasTurmaA').style.display = 'none';
    
    // Verifica e restaura scroll se não houver outros modais abertos
    verificarERestaurarScroll();
}

/**
 * Fechar modal de catequistas Turma B
 */
function fecharModalCatequistasTurmaB() {
    document.getElementById('modalCatequistasTurmaB').style.display = 'none';
    
    // Verifica e restaura scroll se não houver outros modais abertos
    verificarERestaurarScroll();
}

/**
 * Adicionar grupo de catequistas para Turma A
 */
function adicionarGrupoCatequistasTurmaA(grupoTexto) {
    console.log('Adicionando grupo Turma A:', grupoTexto);
    adicionarGrupoCatequistasGenerico(grupoTexto, 'catequistas-lista-turma-a');
}

/**
 * Adicionar grupo de catequistas para Turma B
 */
function adicionarGrupoCatequistasTurmaB(grupoTexto) {
    console.log('Adicionando grupo Turma B:', grupoTexto);
    adicionarGrupoCatequistasGenerico(grupoTexto, 'catequistas-lista-turma-b');
}

/**
 * Função genérica para adicionar grupos de catequistas
 */
function adicionarGrupoCatequistasGenerico(grupoTexto, containerId) {
    // Cores específicas para cada grupo
    const coresGrupos = {
        'Julio, Mariana, Gobato': '#5f27cd',
        'Felipe, Ana Paula': '#ffa726',
        'Lila, Fran, Ceci': '#4ecdc4',
        'Rodrigo, Gobato': '#66bb6a',
        'Silvia, Rodrigo': '#ffa9f4',
        'Silvia, Welton': '#ff6b6b',
        'Juliana, Junior': '#3A66FF',
        'Juliana, Maria': '#ffa9f4',
        'Junior, Maria': '#f7e6b4'
    };
    
    // Cores padrão para catequistas individuais
    const coresPadrao = ['#ff6b6b', '#4ecdc4', '#45b7d1', '#96ceb4', '#feca57', '#ff9ff3', '#54a0ff', '#5f27cd'];
    
    // Determinar a cor do grupo
    const corGrupo = coresGrupos[grupoTexto] || coresPadrao[Math.floor(Math.random() * coresPadrao.length)];
    
    // Dividir o texto do grupo em nomes individuais
    let nomes = [];
    
    // Priorizar vírgulas, depois " e "
    if (grupoTexto.includes(',')) {
        nomes = grupoTexto.split(',').map(nome => nome.trim());
    } else if (grupoTexto.includes(' e ')) {
        nomes = grupoTexto.split(' e ').map(nome => nome.trim());
    } else {
        // Se não há separadores, tratar como nome único
        nomes = [grupoTexto.trim()];
    }
    
    // Adicionar cada catequista do grupo
    nomes.forEach(nome => {
        if (nome.trim()) {
            adicionarCatequistaGenerico(nome.trim(), corGrupo, containerId);
        }
    });
}

/**
 * Adicionar catequista individual para Turma A
 */
function adicionarCatequistaTurmaA() {
    adicionarCatequistaGenerico('', '#ff6b6b', 'catequistas-lista-turma-a');
}

/**
 * Adicionar catequista individual para Turma B
 */
function adicionarCatequistaTurmaB() {
    adicionarCatequistaGenerico('', '#ff6b6b', 'catequistas-lista-turma-b');
}

/**
 * Função genérica para adicionar catequista individual
 */
function adicionarCatequistaGenerico(nomeInicial = '', corInicial = '#ff6b6b', containerId) {
    const container = document.getElementById(containerId);
    const catequistaId = 'catequista_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
    
    const catequistaDiv = document.createElement('div');
    catequistaDiv.className = 'catequista-item';
    catequistaDiv.id = catequistaId;
    
    catequistaDiv.innerHTML = `
        <div class="catequista-input-group">
            <input type="text" 
                   class="catequista-nome" 
                   placeholder="Nome do catequista" 
                   value="${nomeInicial}"
                   onchange="atualizarCatequista('${catequistaId}')">
            
            <div class="catequista-cor-container">
                <div class="cor-picker-wrapper">
                <div class="catequista-cor-preview" 
                     id="cor_${catequistaId}" 
                     style="background-color: ${corInicial};"
                     onclick="selecionarCor(document.getElementById('cor_${catequistaId}'))">
                    </div>
                    <button type="button" 
                            class="btn-remove-cor"
                            onclick="removerCor(this)"
                            title="Remover cor">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <input type="hidden" 
                       class="catequista-cor" 
                       value="${corInicial}">
            </div>
            
            <button type="button" 
                    class="btn-remover-catequista" 
                    onclick="removerCatequista('${catequistaId}')"
                    title="Remover catequista">
                <i class="fas fa-trash-alt"></i>
            </button>
        </div>
    `;
    
    container.appendChild(catequistaDiv);
}

/**
 * Salvar catequistas da Turma A
 */
function salvarCatequistasTurmaA() {
    const encontroId = document.getElementById('encontro_id_turma_a').value;
    const catequistasA = obterCatequistasDoContainer('catequistas-lista-turma-a');
    const coresA = obterCoresDoContainer('catequistas-lista-turma-a');
    const catequistasB = obterCatequistasDoContainer('catequistas-lista-turma-b');
    const coresB = obterCoresDoContainer('catequistas-lista-turma-b');

    const origemTurma =
        document.getElementById('turma_encontro')?.value ||
        document.getElementById('origem_tabela')?.value ||
        window.origemEncontroAtual;
    const ctxTurma =
        document.getElementById('filtro_contexto_encontro')?.value ||
        new URLSearchParams(window.location.search).get('contexto') ||
        'crisma';

    console.log('Salvando catequistas Turma A:', catequistasA);

    const data = {
        encontro_id: encontroId,
        origem: origemTurma,
        contexto: ctxTurma,
        catequistas_turma_a: catequistasA,
        cores_turma_a: coresA,
        catequistas_turma_b: catequistasB,
        cores_turma_b: coresB
    };
    
    fetch('../controllers/salvar_catequistas_turmas.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            alert('Catequistas da Turma A salvos com sucesso!');
            fecharModalCatequistasTurmaA();
        } else {
            alert('Erro ao salvar catequistas da Turma A: ' + result.message);
        }
    })
    .catch(error => {
        console.error('Erro:', error);
        alert('Erro ao salvar catequistas da Turma A: ' + error.message);
    });
}

/**
 * Salvar catequistas da Turma B
 */
function salvarCatequistasTurmaB() {
    const encontroId = document.getElementById('encontro_id_turma_b').value;
    const catequistasA = obterCatequistasDoContainer('catequistas-lista-turma-a');
    const coresA = obterCoresDoContainer('catequistas-lista-turma-a');
    const catequistasB = obterCatequistasDoContainer('catequistas-lista-turma-b');
    const coresB = obterCoresDoContainer('catequistas-lista-turma-b');

    const origemTurma =
        document.getElementById('turma_encontro')?.value ||
        document.getElementById('origem_tabela')?.value ||
        window.origemEncontroAtual;
    const ctxTurma =
        document.getElementById('filtro_contexto_encontro')?.value ||
        new URLSearchParams(window.location.search).get('contexto') ||
        'crisma';

    console.log('Salvando catequistas Turma B:', catequistasB);

    const data = {
        encontro_id: encontroId,
        origem: origemTurma,
        contexto: ctxTurma,
        catequistas_turma_a: catequistasA,
        cores_turma_a: coresA,
        catequistas_turma_b: catequistasB,
        cores_turma_b: coresB
    };
    
    fetch('../controllers/salvar_catequistas_turmas.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            alert('Catequistas da Turma B salvos com sucesso!');
            fecharModalCatequistasTurmaB();
        } else {
            alert('Erro ao salvar catequistas da Turma B: ' + result.message);
        }
    })
    .catch(error => {
        console.error('Erro:', error);
        alert('Erro ao salvar catequistas da Turma B: ' + error.message);
    });
}

/**
 * Obter catequistas de um container específico
 */
function obterCatequistasDoContainer(containerId) {
    const container = document.getElementById(containerId);
    const catequistas = [];
    
    container.querySelectorAll('.catequista-item').forEach(item => {
        const nome = item.querySelector('.catequista-nome').value.trim();
        const cor = item.querySelector('.catequista-cor').value;
        
        if (nome) {
            catequistas.push({ nome, cor });
        }
    });
    
    return catequistas;
}

/**
 * Obter apenas as cores dos catequistas de um container específico
 */
function obterCoresDoContainer(containerId) {
    const container = document.getElementById(containerId);
    const cores = [];
    
    container.querySelectorAll('.catequista-item').forEach(item => {
        const cor = item.querySelector('.catequista-cor').value;
        if (cor) {
            cores.push(cor);
        }
    });
    
    return cores;
}

/**
 * Controla a exibição dos botões de turma baseado no tipo de encontro
 */
function controlarExibicaoBotoesTurma(dados) {
    console.log('controlarExibicaoBotoesTurma chamada com dados:', dados);
    
    const turmasActions = document.getElementById('turmas-actions');
    const catequistasPredefinidos = document.getElementById('catequistas-predefinidos');
    const catequistasContainer = document.getElementById('catequistas-container');
    
    console.log('Elementos encontrados:', {
        turmasActions: !!turmasActions,
        catequistasPredefinidos: !!catequistasPredefinidos,
        catequistasContainer: !!catequistasContainer
    });
    
    // Determinar se é encontro de domingo ou terça
    const dataEncontro = new Date(dados.data_encontro);
    const diaSemana = dataEncontro.getDay(); // 0 = domingo, 2 = terça
    
    console.log('Data do encontro:', dados.data_encontro, 'Dia da semana:', diaSemana);
    
    if (diaSemana === 0) {
        // Domingo - mostrar botões de turma
        console.log('Configurando para DOMINGO - mostrando botões de turma');
        if (turmasActions) turmasActions.style.display = 'block';
        if (catequistasPredefinidos) catequistasPredefinidos.style.display = 'none';
        if (catequistasContainer) catequistasContainer.style.display = 'none';
    } else {
        // Terça - mostrar catequistas normais
        console.log('Configurando para TERÇA - mostrando catequistas normais');
        if (turmasActions) turmasActions.style.display = 'none';
        if (catequistasPredefinidos) catequistasPredefinidos.style.display = 'block';
        if (catequistasContainer) catequistasContainer.style.display = 'block';
    }
}
