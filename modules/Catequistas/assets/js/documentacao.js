/**
 * Documentação Crismandos - JavaScript
 * Layout com modal
 */

document.addEventListener('DOMContentLoaded', function() {
    console.log('Documentação Crismandos carregada');
    
    // Mobile menu - mesma lógica das outras páginas
    const sidebar = document.getElementById('sidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const btnMobileMenu = document.getElementById('btnMobileMenu');

    // Verifica se os elementos existem
    if (!sidebar) {
        console.error('Sidebar não encontrada!');
        return;
    }

    // Função para abrir/fechar sidebar em mobile
    function toggleMobileSidebar() {
        if (window.innerWidth <= 768) {
            if (!sidebar) return;
            
            sidebar.classList.toggle('sidebar-open');
            if (sidebarOverlay) {
                sidebarOverlay.classList.toggle('active');
            }
            // Previne scroll do body quando sidebar aberta
            if (sidebar.classList.contains('sidebar-open')) {
                document.body.style.overflow = 'hidden';
                // Esconde o botão hambúrguer quando sidebar abre
                if (btnMobileMenu) {
                    btnMobileMenu.style.display = 'none';
                }
            } else {
                document.body.style.overflow = '';
                // Mostra o botão hambúrguer quando sidebar fecha
                if (btnMobileMenu) {
                    btnMobileMenu.style.display = 'flex';
                }
            }
        }
    }

    // Event listeners para mobile menu
    if (btnMobileMenu) {
        btnMobileMenu.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            toggleMobileSidebar();
        });
        console.log('Event listener adicionado ao botão hambúrguer');
    } else {
        console.warn('Botão hambúrguer não encontrado!');
    }

    // Fechar sidebar ao clicar no overlay
    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', toggleMobileSidebar);
    }

    // Fechar sidebar ao clicar em um item do menu em mobile
    const navItems = document.querySelectorAll('.nav-item');
    navItems.forEach(item => {
        item.addEventListener('click', function() {
            if (window.innerWidth <= 768 && sidebar.classList.contains('sidebar-open')) {
                toggleMobileSidebar();
            }
        });
    });

    // Fechar sidebar ao redimensionar para desktop
    window.addEventListener('resize', function() {
        if (window.innerWidth > 768) {
            if (sidebar) {
                sidebar.classList.remove('sidebar-open');
            }
            if (sidebarOverlay) {
                sidebarOverlay.classList.remove('active');
            }
            document.body.style.overflow = '';
            // Mostra o botão hambúrguer ao voltar para desktop
            if (btnMobileMenu) {
                btnMobileMenu.style.display = 'flex';
            }
        }
    });
    
    // Inicializa funcionalidades
    inicializarFiltros();
});

/**
 * Inicializa funcionalidades dos filtros
 */
function inicializarFiltros() {
    const form = document.querySelector('.filters-form');
    const inputs = form.querySelectorAll('input, select');
    
    inputs.forEach(input => {
        input.addEventListener('input', function() {
            // Auto-submit após 500ms de inatividade
            clearTimeout(this.searchTimeout);
            this.searchTimeout = setTimeout(() => {
                if (this.value.length >= 2 || this.value.length === 0) {
                    form.submit();
                }
            }, 500);
        });
    });
}

/**
 * Abre modal com detalhes do crismando
 */
function abrirModalCrismando(crismandoId) {
    const modal = document.getElementById('modalCrismando');
    const content = document.getElementById('modalContent');
    
    // Mostra loading
    content.innerHTML = '<div class="loading"><i class="fas fa-spinner fa-spin"></i> Carregando detalhes do crismando...</div>';
    modal.style.display = 'flex';
    
    // Busca dados do crismando
    fetch(`../controllers/buscar_crismando_detalhes.php?crismando_id=${crismandoId}&contexto=${encodeURIComponent(window.contextoAtual || 'crisma')}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Atualiza o título do modal com o ID
                const modalTitle = document.getElementById('modalTitle');
                modalTitle.textContent = `Detalhes de ${data.crismando.nome_completo}`;
                modalTitle.setAttribute('data-crismando-id', crismandoId);
                
                renderizarDetalhesCrismando(data.crismando);
            } else {
                throw new Error(data.message || 'Erro ao buscar detalhes');
            }
        })
        .catch(error => {
            console.error('Erro:', error);
            content.innerHTML = `
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i>
                    <p>Erro ao carregar detalhes: ${error.message}</p>
                </div>
            `;
        });
}

/**
 * Formata valor do campo: se vazio/null = "Não preenchido", senão mantém o valor
 * Capitaliza primeira letra se for texto curto
 */
function formatarValorCampo(valor) {
    if (!valor || valor === '' || valor === null || valor === undefined) {
        return 'Não preenchido';
    }
    
    // Se for string e não for muito longa, capitaliza primeira letra
    if (typeof valor === 'string' && valor.length < 50) {
        return valor.charAt(0).toUpperCase() + valor.slice(1).toLowerCase();
    }
    
    return valor;
}

/**
 * Verifica se deve aplicar classe nao-preenchido
 */
function classeNaoPreenchido(valor) {
    if (!valor || valor === '' || valor === null || valor === undefined) {
        return 'nao-preenchido';
    }
    return '';
}

/**
 * Renderiza os detalhes do crismando no modal
 */
function renderizarDetalhesCrismando(crismando) {
    const content = document.getElementById('modalContent');
    
    // Debug temporário - REMOVER depois
    console.log("DEBUG - Dados do crismando:", crismando);
    console.log("DEBUG - whatsapp_crismando:", crismando.whatsapp_crismando, typeof crismando.whatsapp_crismando);
    console.log("DEBUG - whatsapp_responsavel:", crismando.whatsapp_responsavel, typeof crismando.whatsapp_responsavel);
    
    // Usa idade do banco primeiro, senão calcula pela data de nascimento
    let idade = crismando.idade || '';  // Idade diretamente do banco
    
    // Se não tiver idade no banco, tenta calcular pela data de nascimento
    if (!idade && crismando.data_nascimento) {
        const nascimento = new Date(crismando.data_nascimento);
        const hoje = new Date();
        idade = hoje.getFullYear() - nascimento.getFullYear();
    }
    
    // Verifica se é adulto (maior de 18)
    const ehAdulto = idade >= 18;
    
    // Verifica se é turma de Terça
    const ehTerca = crismando.turma && crismando.turma.toLowerCase().includes('terça');
    
    let html = `
        <div class="crismando-header-modal">
            <div class="crismando-title-modal">
                <h2>${crismando.nome_completo}</h2>
            </div>
            <div class="crismando-stats-modal">
                <div class="stat-item-modal">
                    <span class="stat-label-modal">Turma</span>
                    <span class="stat-value-modal turma-${crismando.turma ? crismando.turma.toLowerCase() : ''}">${crismando.turma || 'Não informado'}</span>
                </div>
                ${idade ? `
                    <div class="stat-item-modal">
                        <span class="stat-label-modal">Idade</span>
                        <span class="stat-value-modal">${idade} anos</span>
                    </div>
                ` : ''}
                <div class="stat-item-modal">
                    <span class="stat-label-modal">Total de Faltas</span>
                    <span class="stat-value-modal faltas-total-modal" onclick="abrirModalFaltas(${crismando.id})">
                        ${crismando.total_faltas || 0}
                        <i class="fas fa-info-circle"></i>
                    </span>
                </div>
            </div>
        </div>
        
        <div class="info-sections-modal">
            <!-- 1. Informações Básicas -->
            <div class="info-section-modal">
                <h3><i class="fas fa-user"></i> Informações Básicas</h3>
                <div class="info-grid-modal">
                    <div class="info-item-modal">
                        <label>Tem Foto?</label>
                        <span class="${crismando.tem_foto === 1 || crismando.tem_foto === '1' ? '' : 'nao-preenchido'}">${crismando.tem_foto === 1 || crismando.tem_foto === '1' ? 'Sim' : 'Não'}</span>
                    </div>
                    <div class="info-item-modal">
                        <label>Data de Nascimento</label>
                        <span class="${classeNaoPreenchido(crismando.data_nascimento)}">${crismando.data_nascimento ? formatarData(crismando.data_nascimento) : 'Não preenchido'}</span>
                    </div>
                    <div class="info-item-modal">
                        <label>Telefone Crismando</label>
                        <span class="${classeNaoPreenchido(crismando.telefone_crismando)}">
                            ${crismando.telefone_crismando ? 
                                `<a href="javascript:void(0)" onclick="abrirWhatsApp('${crismando.telefone_crismando}', '${crismando.nome_completo}')" class="telefone-whatsapp" title="Clique para abrir WhatsApp">${crismando.telefone_crismando} <i class="fab fa-whatsapp"></i></a>` :
                                'Não preenchido'
                            }
                        </span>
                    </div>
                </div>
            </div>

            <!-- 2. Observações -->
            <div class="info-section-modal">
                <h3><i class="fas fa-sticky-note"></i> Observações</h3>
                <div class="info-grid-modal">
                    <div class="info-item-modal" style="grid-column: 1 / -1;">
                        <label>Observações</label>
                        <span class="${classeNaoPreenchido(crismando.observacoes)}">${formatarValorCampo(crismando.observacoes)}</span>
                    </div>
                </div>
            </div>
            
            <!-- 3. Grupos WhatsApp -->
            <div class="info-section-modal">
                <h3><i class="fab fa-whatsapp"></i> Grupos WhatsApp</h3>
                <div class="info-grid-modal">
                    <div class="info-item-modal">
                        <label>Crismando no Grupo</label>
                        <span class="${crismando.whatsapp_crismando === '1' ? '' : 'nao-preenchido'}">${crismando.whatsapp_crismando === '1' ? 'Sim' : 'Não'}</span>
                    </div>
                    ${!ehTerca ? `
                        <div class="info-item-modal">
                            <label>Responsável no Grupo</label>
                            <span class="${ehAdulto ? '' : (crismando.whatsapp_responsavel === '1' ? '' : 'nao-preenchido')}">
                                ${ehAdulto ? 'Crismando Adulto' : (crismando.whatsapp_responsavel === '1' ? 'Sim' : 'Não')}
                            </span>
                        </div>
                    ` : ''}
                </div>
            </div>
            
            <!-- 4. Responsáveis -->
            <div class="info-section-modal">
                <h3><i class="fas fa-users"></i> Responsáveis</h3>
                <div class="info-grid-modal">
                    <div class="info-item-modal">
                        <label>Nome do Pai</label>
                        <span class="${classeNaoPreenchido(crismando.nome_pai)}">${formatarValorCampo(crismando.nome_pai)}</span>
                    </div>
                    <div class="info-item-modal">
                        <label>Nome da Mãe</label>
                        <span class="${classeNaoPreenchido(crismando.nome_mae)}">${formatarValorCampo(crismando.nome_mae)}</span>
                    </div>
                    <div class="info-item-modal">
                        <label>Telefone Responsável</label>
                        <span class="${classeNaoPreenchido(crismando.telefone_responsavel)}">
                            ${crismando.telefone_responsavel ? 
                                `<a href="javascript:void(0)" onclick="abrirWhatsApp('${crismando.telefone_responsavel}', 'Responsável de ${crismando.nome_completo}')" class="telefone-whatsapp" title="Clique para abrir WhatsApp">${formatarValorCampo(crismando.telefone_responsavel)} <i class="fab fa-whatsapp"></i></a>` :
                                'Não preenchido'
                            }
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- 5. Documentação do Crismando -->
            <div class="info-section-modal">
                <h3><i class="fas fa-file-alt"></i> Documentação do Crismando</h3>
                <div class="info-grid-modal">
                    <div class="info-item-modal">
                        <label>RG do Crismando</label>
                        <span class="${classeNaoPreenchido(crismando.rg_crismando)}">${formatarValorCampo(crismando.rg_crismando)}</span>
                    </div>
                    <div class="info-item-modal">
                        <label>RG dos Pais</label>
                        <span class="${classeNaoPreenchido(crismando.rg_pais)}">${formatarValorCampo(crismando.rg_pais)}</span>
                    </div>
                    <div class="info-item-modal">
                        <label>Comprovante de Endereço</label>
                        <span class="${classeNaoPreenchido(crismando.comp_endereco)}">${formatarValorCampo(crismando.comp_endereco)}</span>
                    </div>
                    <div class="info-item-modal">
                        <label>Certidão de Batismo</label>
                        <span class="${classeNaoPreenchido(crismando.cert_batismo)}">${formatarValorCampo(crismando.cert_batismo)}</span>
                    </div>
                    <div class="info-item-modal">
                        <label>Certidão de 1ª Comunhão</label>
                        <span class="${classeNaoPreenchido(crismando.cert_primeira_comunhao)}">${formatarValorCampo(crismando.cert_primeira_comunhao)}</span>
                    </div>
                </div>
            </div>

            <!-- 6. Financeiro -->
            <div class="info-section-modal">
                <h3><i class="fas fa-dollar-sign"></i> Financeiro</h3>
                <div class="info-grid-modal">
                    <div class="info-item-modal">
                        <label>Taxa Paga?</label>
                        <span class="${crismando.taxa_paga && crismando.taxa_paga !== 'Pendente' ? '' : 'nao-preenchido'}">${crismando.taxa_paga || 'Pendente'}</span>
                    </div>
                    <div class="info-item-modal">
                        <label>Valor da Taxa</label>
                        <span class="${crismando.valor_taxa && crismando.valor_taxa > 0 ? '' : 'nao-preenchido'}">
                            ${crismando.valor_taxa && crismando.valor_taxa > 0 ? 'R$ ' + formatarValor(crismando.valor_taxa) : 'R$ 0,00'}
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- 7. Padrinhos / Madrinhas -->
            <div class="info-section-modal">
                <h3><i class="fas fa-hands-helping"></i> Padrinhos / Madrinhas</h3>
                <div class="info-grid-modal">
                    <div class="info-item-modal">
                        <label>Padrinho / Madrinha</label>
                        <span class="${classeNaoPreenchido(crismando.padrinho_madrinha)}">${formatarValorCampo(crismando.padrinho_madrinha)}</span>
                    </div>
                    <div class="info-item-modal">
                        <label>RG Padrinho ou Madrinha</label>
                        <span class="${classeNaoPreenchido(crismando.rg_padrinho_madrinha)}">${formatarValorCampo(crismando.rg_padrinho_madrinha)}</span>
                    </div>
                    <div class="info-item-modal">
                        <label>Comprovante Residência Padrinho/Madrinha</label>
                        <span class="${classeNaoPreenchido(crismando.comp_residencia_padrinho_madrinha)}">${formatarValorCampo(crismando.comp_residencia_padrinho_madrinha)}</span>
                    </div>
                    <div class="info-item-modal">
                        <label>Certidão Crisma Padrinho/Madrinha</label>
                        <span class="${classeNaoPreenchido(crismando.cert_crisma_padrinho_madrinha)}">${formatarValorCampo(crismando.cert_crisma_padrinho_madrinha)}</span>
                    </div>
                </div>
            </div>
            
        </div>
    `;
    
    content.innerHTML = html;
}

/**
 * Fecha modal
 */
function fecharModal() {
    document.getElementById('modalCrismando').style.display = 'none';
}

/**
 * Mostra detalhes das faltas
 */
function abrirModalFaltas(crismandoId) {
    const modal = document.getElementById('modalFaltas');
    const content = document.getElementById('faltas-content');
    
    // Mostra loading
    content.innerHTML = '<div class="loading"><i class="fas fa-spinner fa-spin"></i> Carregando detalhes das faltas...</div>';
    modal.style.display = 'flex';
    
    // Busca dados das faltas
    fetch(`../controllers/buscar_crismando_detalhes.php?crismando_id=${crismandoId}&contexto=${encodeURIComponent(window.contextoAtual || 'crisma')}&incluir_faltas=1`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                renderizarFaltas(data.faltas || []);
            } else {
                throw new Error(data.message || 'Erro ao buscar faltas');
            }
        })
        .catch(error => {
            console.error('Erro:', error);
            content.innerHTML = `
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i>
                    <p>Erro ao carregar detalhes das faltas: ${error.message}</p>
                </div>
            `;
        });
}

/**
 * Renderiza a lista de faltas
 */
function renderizarFaltas(faltas) {
    const content = document.getElementById('faltas-content');
    
    if (faltas.length === 0) {
        content.innerHTML = `
            <div class="no-faltas">
                <i class="fas fa-check-circle"></i>
                <h3>Nenhuma falta registrada</h3>
                <p>Este crismando não possui faltas em encontros concluídos.</p>
            </div>
        `;
        return;
    }
    
    let html = `
        <div class="faltas-summary">
            <h3>Total de Faltas: ${faltas.length}</h3>
            <p>Lista de encontros em que o crismando esteve ausente:</p>
        </div>
        <div class="faltas-list">
    `;
    
    faltas.forEach((falta, index) => {
        const dataFormatada = formatarData(falta.data_encontro);
        const dataOriginal = falta.data_encontro;
        const encontroId = falta.encontro_id || '';
        
        html += `
            <div class="falta-item" onclick="irParaListaPresenca('${dataOriginal}', '${encontroId}')" title="Clique para ir para a lista de presença deste encontro">
                <div class="falta-data">
                    <i class="fas fa-calendar-times"></i>
                    ${dataFormatada}
                    <i class="fas fa-external-link-alt" style="margin-left: auto; font-size: 12px; opacity: 0.7;"></i>
                </div>
                <div class="falta-tema">
                    <strong>Tema:</strong> ${falta.tema_completo || 'Sem tema definido'}
                </div>
                ${falta.justificativa ? `
                    <div class="falta-justificativa">
                        <strong>Justificativa:</strong> ${falta.justificativa}
                    </div>
                ` : ''}
                ${falta.observacao ? `
                    <div class="falta-observacao">
                        <strong>Observação:</strong> ${falta.observacao}
                    </div>
                ` : ''}
            </div>
        `;
    });
    
    html += '</div>';
    content.innerHTML = html;
}

/**
 * Fecha modal de faltas
 */
function fecharModalFaltas() {
    document.getElementById('modalFaltas').style.display = 'none';
}

/**
 * Formata data para exibição (padrão brasileiro)
 */
function formatarData(data) {
    if (!data) return 'Data não informada';
    
    try {
        // Tenta diferentes formatos de data
        let date;
        
        // Se já está no formato YYYY-MM-DD
        if (data.match(/^\d{4}-\d{2}-\d{2}$/)) {
            date = new Date(data + 'T00:00:00');
        } 
        // Se está no formato DD/MM/YYYY
        else if (data.match(/^\d{2}\/\d{2}\/\d{4}$/)) {
            const [day, month, year] = data.split('/');
            date = new Date(year, month - 1, day);
        }
        // Tenta parsear como data normal
        else {
            date = new Date(data);
        }
        
        // Verifica se a data é válida
        if (isNaN(date.getTime())) {
            return 'Data inválida';
        }
        
        const day = date.getDate().toString().padStart(2, '0');
        const month = (date.getMonth() + 1).toString().padStart(2, '0');
        const year = date.getFullYear();
        
        return `${day}/${month}/${year}`;
    } catch (error) {
        console.error('Erro ao formatar data:', error, 'Data original:', data);
        return 'Data inválida';
    }
}

/**
 * Formata valor monetário
 */
function formatarValor(valor) {
    return parseFloat(valor).toLocaleString('pt-BR', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

/**
 * Calcula idade baseado na data de nascimento
 */
function calcularIdade(dataNascimento) {
    if (!dataNascimento) return 0;
    
    const hoje = new Date();
    const nascimento = new Date(dataNascimento);
    
    let idade = hoje.getFullYear() - nascimento.getFullYear();
    const mes = hoje.getMonth() - nascimento.getMonth();
    
    if (mes < 0 || (mes === 0 && hoje.getDate() < nascimento.getDate())) {
        idade--;
    }
    
    return idade;
}

/**
 * Abre WhatsApp com número formatado
 */
function abrirWhatsApp(telefone, nome) {
    if (!telefone) {
        alert('Telefone não informado');
        return;
    }
    
    // Remove tudo que não é número
    let numeroLimpo = telefone.replace(/\D/g, '');
    
    // Valida se tem pelo menos 10 dígitos (DDD + número)
    if (numeroLimpo.length < 10) {
        alert('Número de telefone inválido');
        return;
    }
    
    // Adiciona código do Brasil se não tiver
    if (!numeroLimpo.startsWith('55')) {
        numeroLimpo = '55' + numeroLimpo;
    }
    
    // Mensagem personalizada
    const mensagem = `Olá ${nome}, vim pelo Sistema de Catequistas!`;
    const mensagemEncoded = encodeURIComponent(mensagem);
    
    // Abre WhatsApp em nova aba
    const url = `https://wa.me/${numeroLimpo}?text=${mensagemEncoded}`;
    window.open(url, '_blank');
}

/**
 * Fecha modal com ESC
 */
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        fecharModal();
        fecharModalFaltas();
    }
});

/**
 * Redireciona para a lista de presença do encontro
 */
function irParaListaPresenca(dataEncontro, encontroId) {
    // Fecha o modal de faltas
    fecharModalFaltas();
    
    try {
        // Se temos o ID do encontro, usa ele (mais confiável)
        if (encontroId && encontroId !== '') {
            window.location.href = `lista_presenca.php?encontro_id=${encontroId}`;
            return;
        }
        
        // Fallback: usa a data para buscar o encontro
        let dataFormatada;
        if (dataEncontro.match(/^\d{4}-\d{2}-\d{2}$/)) {
            // Já está no formato YYYY-MM-DD
            dataFormatada = dataEncontro;
        } else if (dataEncontro.match(/^\d{2}\/\d{2}\/\d{4}$/)) {
            // Converte de DD/MM/YYYY para YYYY-MM-DD
            const [day, month, year] = dataEncontro.split('/');
            dataFormatada = `${year}-${month.padStart(2, '0')}-${day.padStart(2, '0')}`;
        } else {
            // Tenta parsear e converter
            const date = new Date(dataEncontro);
            dataFormatada = date.toISOString().split('T')[0];
        }
        
        // Redireciona para a lista de presença com a data do encontro
        window.location.href = `lista_presenca.php?data=${dataFormatada}`;
        
    } catch (error) {
        console.error('Erro ao processar redirecionamento:', error);
        alert('Erro ao processar o redirecionamento. Tente novamente.');
    }
}

/**
 * Exporta CSV com filtros aplicados
 */
function exportarCSV() {
    // Pega os filtros atuais
    const filtroNome = document.getElementById('buscar').value;
    const filtroTurma = document.getElementById('turma').value;
    
    // Cria URL com parâmetros
    const params = new URLSearchParams();
    if (filtroNome) params.append('buscar', filtroNome);
    if (filtroTurma) params.append('turma', filtroTurma);
    
    // Adiciona timestamp para evitar cache
    params.append('timestamp', Date.now());
    
    // Redireciona para o gerador de CSV
    params.set('contexto', window.contextoAtual || 'crisma');
    window.location.href = `../gerar_csv_documentacao.php?${params.toString()}`;
}


/**
 * Abre modal de edição
 */
function abrirModalEdicao() {
    const modal = document.getElementById('modalEdicao');
    const crismandoId = document.getElementById('modalTitle').getAttribute('data-crismando-id');
    
    if (!crismandoId) {
        alert('Erro: ID do crismando não encontrado');
        return;
    }
    
    // Busca dados do crismando para preencher o formulário
    fetch(`../controllers/buscar_crismando_detalhes.php?crismando_id=${crismandoId}&contexto=${encodeURIComponent(window.contextoAtual || 'crisma')}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                preencherFormularioEdicao(data.crismando);
                modal.style.display = 'flex';
                // Aplica estilos aos selects após o modal ser exibido
                setTimeout(() => {
                    aplicarEstilosSelects();
                }, 100);
            } else {
                throw new Error(data.message || 'Erro ao buscar dados');
            }
        })
        .catch(error => {
            console.error('Erro:', error);
            alert('Erro ao carregar dados do crismando: ' + error.message);
        });
}

/**
 * Abre modal de adicionar crismando
 */
function abrirModalAdicionar() {
    const modal = document.getElementById('modalAdicionar');
    modal.style.display = 'flex';
    
    // Limpa o formulário
    document.getElementById('formAdicionar').reset();
    
    // Aplica estilos aos selects
    setTimeout(() => {
        aplicarEstilosSelectsAdicionar();
    }, 100);
}

/**
 * Fecha modal de adicionar crismando
 */
function fecharModalAdicionar() {
    const modal = document.getElementById('modalAdicionar');
    modal.style.display = 'none';
    
    // Reseta para "Jovem" ao fechar
    const radioJovem = document.querySelector('input[name="tipo_crismando"][value="jovem"]');
    if (radioJovem) radioJovem.checked = true;
    alternarTipoCrismando('jovem');
}


/**
 * Salva novo crismando
 */
function salvarAdicionar() {
    const form = document.getElementById('formAdicionar');
    const formData = new FormData(form);
    formData.append('contexto', window.contextoAtual || 'crisma');
    
    // Validação básica
    const nomeCompleto = formData.get('nome_completo');
    const dataNascimento = formData.get('data_nascimento');
    const turma = formData.get('turma');
    
    if (!nomeCompleto || !dataNascimento || !turma) {
        mostrarModalErro('Por favor, preencha todos os campos obrigatórios.');
        return;
    }
    
    // Calcula idade automaticamente
    if (dataNascimento) {
        const idade = calcularIdade(dataNascimento);
        formData.append('idade', idade);
    }
    
    fetch('../controllers/salvar_crismando.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            mostrarModalSucesso('Crismando adicionado com sucesso!');
            fecharModalAdicionar();
            setTimeout(() => {
                window.location.reload();
            }, 2000);
        } else {
            mostrarModalErro(data.message || 'Erro ao adicionar crismando.');
        }
    })
    .catch(error => {
        console.error('Erro:', error);
        mostrarModalErro('Erro ao adicionar crismando: ' + error.message);
    });
}



/**
 * Aplica estilos aos selects do formulário de adicionar
 */
function aplicarEstilosSelectsAdicionar() {
    const selects = document.querySelectorAll('#formAdicionar select');
    selects.forEach(select => {
        // Força estilos nas options
        const options = select.querySelectorAll('option');
        options.forEach(option => {
            option.style.backgroundColor = '#1a1a1a';
            option.style.color = '#f7e6b4';
            option.style.padding = '10px 15px';
            option.style.fontSize = '14px';
            option.style.fontWeight = '500';
        });
    });
}


/**
 * Aplica estilos aos selects do formulário
 */
function aplicarEstilosSelects() {
    const selects = document.querySelectorAll('#formEdicao select');
    selects.forEach(select => {
        // Força estilos nas options
        const options = select.querySelectorAll('option');
        options.forEach(option => {
            option.style.backgroundColor = '#1a1a1a';
            option.style.color = '#f7e6b4';
            option.style.padding = '10px 15px';
            option.style.fontSize = '14px';
            option.style.fontWeight = '500';
        });
        
        // Adiciona evento de foco para garantir visibilidade
        select.addEventListener('focus', function() {
            const options = this.querySelectorAll('option');
            options.forEach(option => {
                option.style.backgroundColor = '#2a2a2a';
                option.style.color = '#ffffff';
            });
        });
        
        select.addEventListener('blur', function() {
            const options = this.querySelectorAll('option');
            options.forEach(option => {
                option.style.backgroundColor = '#1a1a1a';
                option.style.color = '#f7e6b4';
            });
        });
    });
}

/**
 * Preenche formulário de edição com dados do crismando
 */
function preencherFormularioEdicao(crismando) {
    // Informações básicas
    document.getElementById('crismando_id_edicao').value = crismando.id;
    document.getElementById('nome_completo_edicao').value = crismando.nome_completo || '';
    document.getElementById('tem_foto_edicao').value = crismando.tem_foto === 1 || crismando.tem_foto === '1' ? '1' : '0';
    document.getElementById('data_nascimento_edicao').value = crismando.data_nascimento || '';
    document.getElementById('idade_edicao').value = crismando.idade || '';
    document.getElementById('turma_edicao').value = crismando.turma || '';
    
    // Detecta se é adulto e ajusta campos visíveis
    const idade = parseInt(crismando.idade) || 0;
    ajustarCamposEdicaoPorIdade(idade);
    
    // Contatos
    document.getElementById('telefone_crismando_edicao').value = crismando.telefone_crismando || '';
    document.getElementById('whatsapp_crismando_edicao').value = crismando.whatsapp_crismando === '1' ? '1' : '0';
    document.getElementById('telefone_responsavel_edicao').value = crismando.telefone_responsavel || '';
    document.getElementById('whatsapp_responsavel_edicao').value = crismando.whatsapp_responsavel === '1' ? '1' : '0';
    
    // Responsáveis
    document.getElementById('nome_pai_edicao').value = crismando.nome_pai || '';
    document.getElementById('nome_mae_edicao').value = crismando.nome_mae || '';
    
    // Documentação
    document.getElementById('rg_crismando_edicao').value = crismando.rg_crismando || '';
    document.getElementById('rg_pais_edicao').value = crismando.rg_pais || '';
    document.getElementById('comp_endereco_edicao').value = crismando.comp_endereco || '';
    document.getElementById('cert_batismo_edicao').value = crismando.cert_batismo || '';
    document.getElementById('cert_primeira_comunhao_edicao').value = crismando.cert_primeira_comunhao || '';
    
    // Financeiro - ⭐ APENAS taxa_paga é texto
    document.getElementById('taxa_paga_edicao').value = crismando.taxa_paga || 'Pendente';
    document.getElementById('valor_taxa_edicao').value = crismando.valor_taxa || '';
    
    // Padrinhos
    document.getElementById('padrinho_madrinha_edicao').value = crismando.padrinho_madrinha || '';
    document.getElementById('rg_padrinho_madrinha_edicao').value = crismando.rg_padrinho_madrinha || '';
    document.getElementById('comp_residencia_padrinho_madrinha_edicao').value = crismando.comp_residencia_padrinho_madrinha || '';
    document.getElementById('cert_crisma_padrinho_madrinha_edicao').value = crismando.cert_crisma_padrinho_madrinha || '';
    
    // Observações
    document.getElementById('observacoes_edicao').value = crismando.observacoes || '';
}

/**
 * Salva edição do crismando
 */
function salvarEdicao() {
    const form = document.getElementById('formEdicao');
    const formData = new FormData(form);
    formData.append('contexto', window.contextoAtual || 'crisma');
    
    // Validações básicas
    if (!formData.get('nome_completo')) {
        alert('Nome completo é obrigatório');
        return;
    }
    
    // Mostra loading
    const btnSalvar = document.querySelector('#modalEdicao .btn-primary');
    const textoOriginal = btnSalvar.innerHTML;
    btnSalvar.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Salvando...';
    btnSalvar.disabled = true;
    
    // Envia dados
    fetch('../controllers/salvar_crismando.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            mostrarModalSucesso('Crismando atualizado com sucesso!', 'Todas as alterações foram salvas corretamente.');
            fecharModalEdicao();
            fecharModal(); // Fecha modal de detalhes também
            // Recarrega a página para mostrar dados atualizados
            setTimeout(() => {
                window.location.reload();
            }, 2000);
        } else {
            throw new Error(data.message || 'Erro ao salvar');
        }
    })
    .catch(error => {
        console.error('Erro:', error);
        mostrarModalErro('Erro ao salvar', error.message);
    })
    .finally(() => {
        // Restaura botão
        btnSalvar.innerHTML = textoOriginal;
        btnSalvar.disabled = false;
    });
}

/**
 * Fecha modal de edição
 */
function fecharModalEdicao() {
    document.getElementById('modalEdicao').style.display = 'none';
    
    // Reseta campos para exibir todos (padrão jovem)
    ajustarCamposEdicaoPorIdade(0);
}

/**
 * Mostra modal de sucesso
 */
function mostrarModalSucesso(titulo, detalhes) {
    const modal = document.getElementById('modalSucesso');
    const tituloElement = document.getElementById('mensagemSucesso');
    const detalhesElement = document.getElementById('detalhesSucesso');
    
    tituloElement.textContent = titulo;
    detalhesElement.textContent = detalhes;
    
    modal.style.display = 'flex';
    modal.classList.add('show');
}

/**
 * Fecha modal de sucesso
 */
function fecharModalSucesso() {
    const modal = document.getElementById('modalSucesso');
    modal.style.display = 'none';
    modal.classList.remove('show');
}

/**
 * Mostra modal de erro
 */
function mostrarModalErro(titulo, detalhes) {
    const modal = document.getElementById('modalErro');
    const tituloElement = document.getElementById('mensagemErro');
    const detalhesElement = document.getElementById('detalhesErro');
    
    tituloElement.textContent = titulo;
    detalhesElement.textContent = detalhes;
    
    modal.style.display = 'flex';
    modal.classList.add('show');
}

/**
 * Fecha modal de erro
 */
function fecharModalErro() {
    const modal = document.getElementById('modalErro');
    modal.style.display = 'none';
    modal.classList.remove('show');
}

// Event listeners
document.addEventListener('DOMContentLoaded', function() {
    // Fechar modais ao clicar fora
    document.addEventListener('click', function(event) {
        if (event.target.classList.contains('modal')) {
            fecharModalCrismando();
            fecharModalFaltas();
            fecharModalEdicao();
            fecharModalAdicionar();
            fecharModalSucesso();
            fecharModalErro();
        }
    });
});

/**
 * Alterna entre Crismando Jovem e Adulto (Modal Adicionar)
 * Adultos não têm apenas: "Responsável no Grupo WhatsApp"
 * Campo "Tem Foto" fica visível para todos
 */
function alternarTipoCrismando(tipo) {
    const campoTemFoto = document.getElementById('campo_tem_foto_adicionar');
    const campoWhatsappResponsavel = document.getElementById('campo_whatsapp_responsavel_adicionar');
    
    // Campo "Tem Foto" sempre visível para todos
    if (campoTemFoto) campoTemFoto.style.display = 'block';
    
    if (tipo === 'adulto') {
        // Oculta apenas campo de responsável para adultos
        if (campoWhatsappResponsavel) campoWhatsappResponsavel.style.display = 'none';
        
        // Define valor padrão para campo oculto
        const whatsappRespSelect = document.getElementById('whatsapp_responsavel_adicionar');
        if (whatsappRespSelect) whatsappRespSelect.value = '0';
    } else {
        // Mostra campo de responsável para jovens
        if (campoWhatsappResponsavel) campoWhatsappResponsavel.style.display = 'block';
    }
}

/**
 * Ajusta campos do modal de edição baseado na idade do crismando
 * Se idade >= 18: oculta apenas "Responsável no Grupo WhatsApp"
 * Campo "Tem Foto" fica visível para todos
 */
function ajustarCamposEdicaoPorIdade(idade) {
    const campoTemFoto = document.getElementById('campo_tem_foto_edicao');
    const campoWhatsappResponsavel = document.getElementById('campo_whatsapp_responsavel_edicao');
    
    const ehAdulto = idade >= 18;
    
    // Campo "Tem Foto" sempre visível para todos
    if (campoTemFoto) campoTemFoto.style.display = 'block';
    
    if (ehAdulto) {
        // Oculta apenas campo de responsável para adultos
        if (campoWhatsappResponsavel) campoWhatsappResponsavel.style.display = 'none';
    } else {
        // Mostra campo de responsável para jovens
        if (campoWhatsappResponsavel) campoWhatsappResponsavel.style.display = 'block';
    }
}

/**
 * Confirmar exclusão do crismando
 */
function confirmarExclusao() {
    // Busca o ID do crismando do atributo data-crismando-id do título do modal
    const modalTitle = document.getElementById('modalTitle');
    const crismandoId = modalTitle ? modalTitle.getAttribute('data-crismando-id') : null;
    
    if (!crismandoId) {
        alert('Nenhum crismando selecionado');
        return;
    }
    
    // Busca o nome do crismando do título do modal
    const nomeCompleto = modalTitle ? modalTitle.textContent.replace('Detalhes de ', '') : '';
    
    const modal = document.getElementById('modalConfirmarExclusao');
    const nomeElement = document.getElementById('nomeCrismandoExcluir');
    
    if (nomeElement) {
        nomeElement.textContent = nomeCompleto || 'este crismando';
    }
    
    // Armazena o ID no modal de confirmação para uso posterior
    if (modal) {
        modal.setAttribute('data-crismando-id', crismandoId);
    }
    
    if (modal) {
        modal.style.display = 'flex';
    }
}

/**
 * Fecha modal de confirmação de exclusão
 */
function fecharModalConfirmarExclusao() {
    const modal = document.getElementById('modalConfirmarExclusao');
    modal.style.display = 'none';
}

/**
 * Exclui o crismando
 */
function excluirCrismando() {
    // Busca o ID do crismando do atributo data-crismando-id do modal de confirmação
    const modalConfirmacao = document.getElementById('modalConfirmarExclusao');
    const crismandoId = modalConfirmacao ? modalConfirmacao.getAttribute('data-crismando-id') : null;
    
    if (!crismandoId) {
        alert('Nenhum crismando selecionado');
        return;
    }
    
    // Busca o nome do crismando do elemento de nome
    const nomeElement = document.getElementById('nomeCrismandoExcluir');
    const crismandoNome = nomeElement ? nomeElement.textContent : 'crismando';
    
    // Desabilita botão durante exclusão
    const btnExcluir = document.querySelector('#modalConfirmarExclusao .btn-danger');
    if (btnExcluir) {
        btnExcluir.disabled = true;
        btnExcluir.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Excluindo...';
    }
    
    fetch('../controllers/excluir_crismando.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            crismando_id: crismandoId,
            contexto: window.contextoAtual || 'crisma'
        })
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Erro na resposta do servidor');
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            // Fecha todos os modais
            fecharModalConfirmarExclusao();
            fecharModal();
            
            // Mostra mensagem de sucesso
            mostrarModalSucesso('Crismando Removido', `${crismandoNome} foi removido com sucesso.`);
            
            // Recarrega a lista de crismandos após mostrar o modal de sucesso
            setTimeout(() => {
                location.reload();
            }, 2500);
        } else {
            // Fecha modal de confirmação
            fecharModalConfirmarExclusao();
            
            // Mostra modal de erro
            mostrarModalErro('Erro ao Excluir', data.message || 'Não foi possível excluir o crismando.');
        }
    })
    .catch(error => {
        console.error('Erro:', error);
        
        // Fecha modal de confirmação
        fecharModalConfirmarExclusao();
        
        // Mostra modal de erro
        mostrarModalErro('Erro ao Excluir', 'Ocorreu um erro ao tentar excluir o crismando. Tente novamente.');
    })
    .finally(() => {
        // Reabilita botão
        const btnExcluirFinal = document.querySelector('#modalConfirmarExclusao .btn-danger');
        if (btnExcluirFinal) {
            btnExcluirFinal.disabled = false;
            btnExcluirFinal.innerHTML = '<i class="fas fa-trash-alt"></i> Sim, Excluir';
        }
    });
}

/**
 * Abre modal de importação CSV
 */
function abrirModalImportarCSV() {
    const modal = document.getElementById('modalImportarCSV');
    if (modal) {
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        // Limpa o formulário
        document.getElementById('formImportarCSV').reset();
    }
}

/**
 * Fecha modal de importação CSV
 */
function fecharModalImportarCSV() {
    const modal = document.getElementById('modalImportarCSV');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
}

/**
 * Processa importação CSV
 */
function processarImportacaoCSV() {
    const form = document.getElementById('formImportarCSV');
    const turma = document.getElementById('turma_importacao').value;
    const arquivo = document.getElementById('arquivo_csv').files[0];
    
    // Validações
    if (!turma) {
        mostrarModalErro('Erro', 'Por favor, selecione uma turma.');
        return;
    }
    
    if (!arquivo) {
        mostrarModalErro('Erro', 'Por favor, selecione um arquivo CSV.');
        return;
    }
    
    // Valida extensão
    if (!arquivo.name.toLowerCase().endsWith('.csv')) {
        mostrarModalErro('Erro', 'Por favor, selecione um arquivo CSV válido.');
        return;
    }
    
    // Prepara FormData
    const formData = new FormData();
    formData.append('arquivo_csv', arquivo);
    formData.append('turma', turma);
    formData.append('contexto', window.contextoAtual || 'crisma');
    
    // Mostra loading
    const btnImportar = document.querySelector('#modalImportarCSV .btn-primary');
    const textoOriginal = btnImportar.innerHTML;
    btnImportar.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Importando...';
    btnImportar.disabled = true;
    
    // Envia para o controller
    fetch('../controllers/importar_csv_crismando_documentacao.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            fecharModalImportarCSV();
            // Mostra modal com log detalhado
            mostrarModalLogImportacao(data);
        } else {
            mostrarModalErro('Erro na Importação', data.message || 'Erro ao importar CSV.');
        }
    })
    .catch(error => {
        console.error('Erro:', error);
        mostrarModalErro('Erro', 'Erro ao processar importação: ' + error.message);
    })
    .finally(() => {
        // Restaura botão
        btnImportar.innerHTML = textoOriginal;
        btnImportar.disabled = false;
    });
}

/**
 * Fecha modal de log de importação
 */
function fecharModalLogImportacao() {
    const modal = document.getElementById('modalLogImportacao');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = '';
        // Recarrega a página para mostrar dados atualizados
        window.location.reload();
    }
}

/**
 * Mostra modal com log detalhado da importação
 */
function mostrarModalLogImportacao(data) {
    const modal = document.getElementById('modalLogImportacao');
    const content = document.getElementById('logImportacaoContent');
    
    if (!modal || !content) {
        // Se o modal não existir, usa o modal de sucesso padrão
        mostrarModalSucesso(
            'Importação Concluída!',
            `${data.message}\n\n` +
            `✅ ${data.criados || 0} crismando(s) criado(s)\n` +
            `📝 ${data.atualizados || 0} atualizado(s)\n` +
            (data.sem_alteracao > 0 ? `ℹ️ ${data.sem_alteracao} sem alteração\n` : '') +
            (data.erros > 0 ? `⚠️ ${data.erros} erro(s)` : '')
        );
        setTimeout(() => {
            window.location.reload();
        }, 2000);
        return;
    }
    
    let html = `
        <div class="log-importacao-resumo">
            <h3><i class="fas fa-check-circle"></i> ${data.message}</h3>
        </div>
    `;
    
    // Seção de Criados
    if (data.lista_criados && data.lista_criados.length > 0) {
        html += `
            <div class="log-section log-criados">
                <h4><i class="fas fa-plus-circle"></i> Crismandos Criados (${data.lista_criados.length})</h4>
                <ul class="log-lista">
        `;
        data.lista_criados.forEach(item => {
            html += `<li><span class="log-nome">${item.nome}</span> <span class="log-id">ID: ${item.id}</span></li>`;
        });
        html += `</ul></div>`;
    }
    
    // Seção de Atualizados
    if (data.lista_atualizados && data.lista_atualizados.length > 0) {
        html += `
            <div class="log-section log-atualizados">
                <h4><i class="fas fa-edit"></i> Crismandos Atualizados (${data.lista_atualizados.length})</h4>
                <ul class="log-lista">
        `;
        data.lista_atualizados.forEach(item => {
            html += `<li><span class="log-nome">${item.nome}</span> <span class="log-id">ID: ${item.id}</span></li>`;
        });
        html += `</ul></div>`;
    }
    
    // Seção de Sem Alteração
    if (data.lista_sem_alteracao && data.lista_sem_alteracao.length > 0) {
        html += `
            <div class="log-section log-sem-alteracao">
                <h4><i class="fas fa-info-circle"></i> Crismandos Sem Alteração (${data.lista_sem_alteracao.length})</h4>
                <ul class="log-lista">
        `;
        data.lista_sem_alteracao.forEach(item => {
            html += `<li><span class="log-nome">${item.nome}</span> <span class="log-id">ID: ${item.id}</span></li>`;
        });
        html += `</ul></div>`;
    }
    
    // Seção de Erros
    if (data.detalhes_erros && data.detalhes_erros.length > 0) {
        html += `
            <div class="log-section log-erros">
                <h4><i class="fas fa-exclamation-triangle"></i> Erros (${data.detalhes_erros.length})</h4>
                <ul class="log-lista log-erros-lista">
        `;
        data.detalhes_erros.forEach(erro => {
            html += `<li>${erro}</li>`;
        });
        html += `</ul></div>`;
    }
    
    content.innerHTML = html;
    modal.style.display = 'flex';
}

/**
 * Fecha modal clicando fora
 */
document.addEventListener('click', function(e) {
    const modal = document.getElementById('modalCrismando');
    const modalFaltas = document.getElementById('modalFaltas');
    const modalEdicao = document.getElementById('modalEdicao');
    const modalSucesso = document.getElementById('modalSucesso');
    const modalErro = document.getElementById('modalErro');
    const modalConfirmarExclusao = document.getElementById('modalConfirmarExclusao');
    const modalImportarCSV = document.getElementById('modalImportarCSV');
    const modalLogImportacao = document.getElementById('modalLogImportacao');
    
    if (e.target === modal) {
        fecharModal();
    }
    if (e.target === modalFaltas) {
        fecharModalFaltas();
    }
    if (e.target === modalEdicao) {
        fecharModalEdicao();
    }
    if (e.target === modalSucesso) {
        fecharModalSucesso();
    }
    if (e.target === modalErro) {
        fecharModalErro();
    }
    if (e.target === modalConfirmarExclusao) {
        fecharModalConfirmarExclusao();
    }
    if (e.target === modalImportarCSV) {
        fecharModalImportarCSV();
    }
    if (e.target === modalLogImportacao) {
        fecharModalLogImportacao();
    }
});