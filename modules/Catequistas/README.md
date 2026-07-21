# 🔥 Sistema de Catequistas

Sistema de gerenciamento para Pastoral de Catequistas desenvolvido em PHP com design moderno em modo escuro.

**Tema:** Dourado (#f7e6b4) com fundo escuro

---

## 📋 Funcionalidades

### ✅ Implementadas:
- 🔐 **Login seguro** com sessão e "lembrar-me"
- 📊 **Dashboard** com métricas em tempo real (total crismandos, encontros, faltas, presença média)
- 👥 **36 Crismandos** cadastrados com informações completas
- 📅 **49 Encontros** programados (12/10/2025 a 23/08/2026) com temas e catequistas
- ✅ **Lista de Presença** interativa com salvamento em tempo real via AJAX
- 📋 **Documentação Crismandos** com filtros por nome e turma
- 📊 **Exportar CSV** com filtros aplicados (nome e turma)
- 🎯 **Encontros e Temas** com gestão de catequistas e cores personalizadas
- ✅ **Sistema de Conclusão** de encontros com confirmação
- 🎨 **Design responsivo** em modo escuro com glassmorphism
- 🔍 **Filtros Avançados** para busca e visualização de dados
- 📱 **Interface Modal** otimizada para visualização de detalhes
- 🎨 **Galeria de Fotos** (estrutura preparada)
- 📞 **Lista de Contatos** (estrutura preparada)

---

## 🚀 Instalação

### 1. Configure o projeto:
```
Caminho: C:\xampp\htdocs\sistemaCatequistas
URL: http://localhost/sistemaCatequistas/
```

### 2. Crie o banco de dados:
1. Acesse phpMyAdmin: `http://localhost/phpmyadmin`
2. Execute os arquivos SQL na ordem:
   - `database/schema.sql` - Estrutura básica
   - `database/adicionar_crismandos_encontros.sql` - Dados iniciais
   - `database/atualizar_crismandos.sql` - Campos de documentação
   - `database/atualizar_encontros.sql` - Temas e catequistas
   - `database/adicionar_campo_concluido.sql` - Campo de conclusão

### 3. Acesse o sistema:
- URL: `http://localhost/sistemaCatequistas/`
- Usuário: `admin`
- Senha: `admin123`

---

## 👥 Usuários do Sistema

| Usuário | Senha | Tipo | Permissões |
|---------|-------|------|------------|
| admin | admin123 | Administrador | Acesso total |
| gerente | gerente123 | Gerente | Não pode excluir admin |

---

## 📊 Estrutura do Banco de Dados

### Tabelas principais:
- **usuarios** - Gerenciamento de usuários do sistema (admin/gerente)
- **crismandos** - Cadastro completo dos crismandos (36) com 20+ campos
- **encontros** - Datas, temas e catequistas dos encontros (49)
- **presencas** - Registro de presença/falta em cada encontro

### Campos dos Crismandos:
- Dados pessoais (nome, nascimento, idade, turma)
- Contatos (telefones, WhatsApp)
- Documentação (RG, certidões, comprovantes)
- Financeiro (taxa, valor, status)
- Familiares (pais, padrinhos)
- Observações e data de cadastro

---

## 🎨 Design

- **Cor principal:** #f7e6b4 (Dourado)
- **Modo:** Escuro
- **Estilo:** Moderno com glassmorphism
- **Responsivo:** Mobile-first

---

## 🛠️ Tecnologias

- **Backend:** PHP 8.0+ com PDO
- **Banco de Dados:** MySQL 5.7+
- **Frontend:** HTML5, CSS3, JavaScript
- **Ícones:** Font Awesome 6.4
- **Segurança:** password_hash(), prepared statements

---

## 📁 Estrutura de Pastas

```
sistemaCatequistas/
├── assets/
│   ├── css/         # Estilos CSS (login, dashboard, lista_presenca, documentacao, encontros)
│   ├── js/          # Scripts JavaScript (funcionalidades específicas)
│   └── img/         # Imagens (background, logos)
├── config/          # Configurações (database.php)
├── controllers/     # Controladores PHP (login, logout, salvar_presencas, etc.)
├── database/        # Scripts SQL (schema, dados, atualizações)
├── pages/           # Páginas do sistema (dashboard, lista_presenca, documentacao, encontros)
├── includes/        # Arquivos de include (sidebar.php)
└── gerar_csv_documentacao.php  # Exportador de CSV
```

### Arquivos Principais:
- **`index.php`** - Página de login
- **`pages/dashboard.php`** - Dashboard principal
- **`pages/lista_presenca.php`** - Lista de presença
- **`pages/documentacao.php`** - Documentação dos crismandos
- **`pages/encontros.php`** - Gestão de encontros e temas
- **`includes/sidebar.php`** - Navegação lateral

---

## 📅 Encontros Programados

**Total:** 49 encontros  
**Período:** 12/10/2025 até 23/08/2026  
**Frequência:** Semanal (geralmente aos domingos)

---

## 💡 Como Usar

### 🔐 Login:
- Acesse com `admin/admin123` ou `gerente/gerente123`
- Sistema lembra do usuário (opcional)

### 📊 Dashboard:
- Visualize métricas em tempo real
- Total de crismandos, encontros, faltas e presença média
- Navegação rápida para todas as funcionalidades

### ✅ Lista de Presença:
- Selecione um encontro da lista
- Marque presente/ausente para cada crismando
- Salve automaticamente via AJAX
- Visualize estatísticas em tempo real

### 📋 Documentação Crismandos:
- **Buscar:** Digite o nome do crismando
- **Filtrar:** Selecione turma (Domingo/Terça)
- **Visualizar:** Clique no crismando para ver detalhes completos
- **Faltas:** Clique no número de faltas para ver encontros perdidos
- **Exportar:** Gere CSV com filtros aplicados

### 🎯 Encontros e Temas:
- Visualize calendário mensal dos encontros
- **Editar:** Clique em "Editar" para adicionar catequistas
- **Cores:** Cada catequista tem cor personalizada
- **Concluir:** Marque encontros como concluídos
- **Temas:** Nomes dos encontros aparecem na lista de presença

### 📊 Exportar Dados:
- **CSV Completo:** Todos os crismandos
- **CSV Filtrado:** Por nome e/ou turma
- **Download automático** com nome inteligente

---

## 🔒 Segurança

- ✅ Senhas criptografadas com `password_hash()`
- ✅ Proteção contra SQL Injection (Prepared Statements)
- ✅ Validação de sessão em todas as páginas
- ✅ Proteção contra XSS com `htmlspecialchars()`

---

## 🚀 Funcionalidades Avançadas

### 🔍 Sistema de Filtros:
- **Busca por nome** com autocomplete
- **Filtro por turma** (Domingo/Terça)
- **Filtros combinados** para busca precisa
- **Resultados em tempo real**

### 📊 Relatórios e Exportação:
- **CSV personalizado** com filtros aplicados
- **Nomes inteligentes** de arquivo
- **Download automático** sem popups
- **Dados completos** de documentação

### 🎨 Interface Otimizada:
- **Modais responsivos** para visualização de detalhes
- **Animações suaves** e transições
- **Scroll customizado** para melhor UX
- **Design consistente** em todas as páginas

### ⚡ Performance:
- **AJAX** para operações sem recarregar página
- **Queries otimizadas** com prepared statements
- **Cache de sessão** para melhor performance
- **Validação client-side** e server-side

---

## 📝 Notas Técnicas

- **XAMPP:** Apache + MySQL obrigatórios
- **PHP:** 8.0+ com PDO habilitado
- **MySQL:** 5.7+ ou 8.0+
- **Browser:** Chrome, Firefox, Edge (modernos)
- **Sistema:** Windows com XAMPP (testado)

---

## 🔧 Manutenção

### Para adicionar novos crismandos:
1. Acesse "Documentação Crismandos"
2. Use o modal de edição (removido botão de adicionar)
3. Ou insira diretamente no banco de dados

### Para modificar encontros:
1. Acesse "Encontros e Temas"
2. Clique em "Editar" no encontro desejado
3. Adicione/remova catequistas e suas cores

### Para backup:
- Exporte o banco de dados via phpMyAdmin
- Mantenha backup dos arquivos do sistema

---

**Desenvolvido para Pastoral de Catequistas** 🙏  
**Sistema completo e funcional - Pronto para produção!**
