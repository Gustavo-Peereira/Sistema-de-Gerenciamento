// JavaScript para página do painel principal
document.addEventListener("DOMContentLoaded", function () {
  const tituloUsuario = document.getElementById("nomeUsuario");
  const subtituloUsuario = document.getElementById("moduloUsuario");
  if (tituloUsuario) {
    tituloUsuario.textContent = "Portal dos módulos";
  }
  if (subtituloUsuario) {
    subtituloUsuario.textContent = "Escolha um módulo para entrar";
  }

  // Carregar módulos
  function carregarModulos() {
    const modulos = [
      {
        id: "bazar",
        nome: "Bazar",
        descricao: "Sistema de controle de estoque e vendas do bazar paroquial",
        icone: "fas fa-shopping-bag",
        cor: "#667eea",
      },
      {
        id: "lojinha",
        nome: "Lojinha de Produtos Católicos",
        descricao: "Gestão de produtos religiosos e artigos de fé",
        icone: "fas fa-cross",
        cor: "#28a745",
      },
      {
        id: "cafe",
        nome: "Café e Lanches",
        descricao: "Controle de estoque e operações do café paroquial",
        icone: "fas fa-coffee",
        cor: "#ffc107",
      },
      {
        id: "pastoral-social",
        nome: "Pastoral Social",
        descricao: "Atendimentos, doações e assistência social",
        icone: "fas fa-hands-helping",
        cor: "#dc3545",
      },
      {
        id: "obras",
        nome: "Controle de Obras",
        descricao: "Gestão de projetos, reformas e gastos da paróquia",
        icone: "fas fa-hammer",
        cor: "#6f42c1",
      },
      {
        id: "membros",
        nome: "Cadastro de Membros",
        descricao: "Gestão de membros das pastorais e movimentos",
        icone: "fas fa-users",
        cor: "#fd7e14",
      },
      {
        id: "catequese",
        nome: "Catequese",
        descricao: "Organização de turmas, alunos e catequistas",
        icone: "fas fa-book-open",
        cor: "#e83e8c",
      },
      {
        id: "secretaria",
        nome: "Secretaria",
        descricao: "Registros, documentos e atendimento ao público",
        icone: "fas fa-clipboard-list",
        cor: "#17a2b8",
      },
      {
        id: "eventos",
        nome: "Eventos",
        descricao: "Cadastro e gestão de eventos da paróquia",
        icone: "fas fa-calendar-alt",
        cor: "#007bff",
      },
      {
        id: "logins",
        nome: "Gerenciar Logins",
        descricao: "Administração dos usuários e senhas dos módulos",
        icone: "fas fa-key",
        cor: "#7952b3",
      },
    ];

    const gradeModulos = document.getElementById("gradeModulos");
    gradeModulos.innerHTML = "";

    const unifiedPortalSlugs = [
      "cafe",
      "lojinha",
      "bazar",
      "catequese",
      "secretaria",
      "membros",
      "eventos",
      "pastoral-social",
      "obras",
      "logins",
    ];

    modulos.forEach((modulo) => {
      const cartaoModulo = document.createElement("div");
      cartaoModulo.className = "cartao-modulo";

      let linkLogin;
      if (unifiedPortalSlugs.includes(modulo.id)) {
        linkLogin = `auth/unified_login.php?module=${encodeURIComponent(modulo.id)}`;
      } else {
        linkLogin = `module_login.html?module=${modulo.id}`;
      }

      cartaoModulo.innerHTML = `
                <div class="cabecalho-modulo">
                    <div class="icone-modulo" style="background: ${modulo.cor};">
                        <i class="${modulo.icone}"></i>
                    </div>
                    <div class="info-modulo">
                        <h3>${modulo.nome}</h3>
                        <p>Módulo de Gestão</p>
                    </div>
                </div>
                <div class="descricao-modulo">
                    ${modulo.descricao}
                </div>
                <div class="acoes-modulo">
                    <a href="${linkLogin}" class="botao-principal">
                        <i class="fas fa-sign-in-alt"></i> Fazer Login no Módulo
                    </a>
                    <a href="#" class="botao-secundario" onclick="mostrarInfoModulo('${modulo.id}')">
                        <i class="fas fa-info-circle"></i> Informações
                    </a>
                </div>
            `;
      gradeModulos.appendChild(cartaoModulo);
    });
  }

  function mostrarInfoModulo(idModulo) {
    alert(
      `Informações do módulo: ${idModulo}\n\nTodos os módulos do portal usam login unificado (e-mail e senha únicos).`,
    );
  }

  carregarModulos();

  // Tornar mostrarInfoModulo global
  window.mostrarInfoModulo = mostrarInfoModulo;
});
