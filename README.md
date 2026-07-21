# Gerencial Paroq

Sistema web de gestão paroquial desenvolvido para centralizar o dia a dia administrativo de uma paróquia: cadastro de membros, pastorais, bazar, cafeteria, lojinha de artigos religiosos, catequese, secretaria, eventos, obras e pastoral social — tudo com um **login único** para todos os módulos.

> Projeto real, em uso por uma paróquia, publicado aqui como amostra de portfólio (dados de produção removidos).

## Sobre o sistema

O `Gerencial Paroq` nasceu da necessidade de substituir controles manuais/planilhas por um painel único. A partir de um portal central, cada usuário acessa apenas os módulos aos quais tem permissão, usando uma única conta (e-mail + senha).

**Módulos:**

| Módulo | O que faz |
|---|---|
| 🏠 Portal / Dashboard | Ponto de entrada com acesso aos módulos autorizados |
| ☕ Café e Lanches | PDV, estoque e controle de caixa |
| 🛍️ Bazar | Estoque e vendas de doações |
| 🏪 Lojinha (São Pedro Store) | Venda de artigos religiosos |
| 👨‍👩‍👧 Cadastro de Membros | Membros, famílias e pastorais |
| ✝️ Catequistas | Turmas, catequese e crisma |
| 📋 Secretaria | Registros e documentos paroquiais |
| 📅 Eventos | Cadastro e gestão de eventos |
| 🤝 Pastoral Social | Atendimentos, doações e equipe |
| 🏗️ Controle de Obras | Obras, serviços e relatórios |
| 🔐 Gerenciador de Logins | Administração central de contas e permissões |

## Tecnologias

- **Backend:** PHP 8 (procedural + orientado a objetos, sem framework)
- **Banco de dados:** MySQL / MariaDB (PDO com prepared statements)
- **Frontend:** HTML, CSS e JavaScript puro, com Bootstrap
- **Autenticação:** login unificado com `password_hash`/`password_verify`, sessões PHP nativas

## Como rodar localmente

### Pré-requisitos

- PHP 8.x com extensões `PDO` e `pdo_mysql`
- MySQL ou MariaDB
- Um servidor local como [XAMPP](https://www.apachefriends.org/) ou WAMP (ou o servidor embutido do PHP)

### Passo a passo

1. **Clone o repositório** dentro da pasta do seu servidor (ex.: `htdocs` do XAMPP):

   ```bash
   git clone https://github.com/seu-usuario/GerencialParoq.git
   cd GerencialParoq
   ```

2. **Crie o banco de dados** e importe a estrutura pronta (já inclui um usuário administrador de demonstração):

   ```bash
   mysql -u root -p -e "CREATE DATABASE gerencialparoq CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   mysql -u root -p gerencialparoq < database/schema_completo_gerencialparoq.sql
   ```

   (ou importe o arquivo `database/schema_completo_gerencialparoq.sql` pelo phpMyAdmin)

3. **Configure a conexão** — copie o arquivo de exemplo:

   ```bash
   cp .env.example .env
   ```

   O padrão já funciona com uma instalação local comum do XAMPP/WAMP (`localhost`, usuário `root`, sem senha). Ajuste `.env` apenas se o seu MySQL local tiver outra configuração.

4. **Suba o servidor** (usando o PHP embutido, por exemplo):

   ```bash
   php -S localhost:8000
   ```

   Ou coloque o projeto na pasta `htdocs` do XAMPP e acesse via Apache.

5. **Acesse o sistema:**

   - Portal: `http://localhost:8000/dashboard.html`
   - Login: `http://localhost:8000/auth/unified_login.php`

### Conta de demonstração

O script de importação já cria um administrador com acesso a todos os módulos:

- **E-mail:** `admin_geral@gerencial.com`
- **Senha:** `AdminGeral@2026`

> Troque essa senha antes de qualquer uso além de demonstração local.

## Como o login unificado funciona

- Uma única tabela `users` guarda a conta (e-mail + senha com hash).
- A tabela `user_modulos` define a quais módulos cada conta tem acesso.
- Ao entrar em `auth/unified_login.php?module=cafe`, por exemplo, o sistema só libera o acesso se a conta tiver vínculo ativo com o módulo `cafe` — caso contrário, o login é bloqueado com uma mensagem de acesso negado (mesmo que a conta tenha acesso a outros módulos).
- O módulo **Gerenciador de Logins** (`modules/logins/`) permite criar contas, vincular módulos e sincronizar com as tabelas nativas de cada módulo.

## Estrutura do projeto

```
GerencialParoq/
├── dashboard.html                 # Portal principal
├── auth/
│   └── unified_login.php          # Login unificado (entrada principal)
├── config/
│   ├── database_connection.php    # Conexão PDO central (Singleton)
│   ├── db_env.php / load_env.php  # Leitura das variáveis do .env
│   └── unified_auth.php           # Autenticação e sessão
├── modules/
│   ├── cafe/  bazar/  loja/
│   ├── Catequistas/  membros/  secretaria/  eventos/
│   ├── pastoral_social/  obras/  logins/
│   └── ...                        # Cada módulo com seu próprio CRUD e views
├── database/
│   └── schema_completo_gerencialparoq.sql   # Estrutura completa + admin de demonstração
└── docs/                          # Documentação técnica adicional
```

## Segurança

- Senhas armazenadas com `password_hash()` / verificadas com `password_verify()`
- Credenciais de banco somente em `.env` (nunca commitado)
- Consultas SQL sempre via *prepared statements* (PDO)
- Proteção contra exclusão do último administrador do sistema
- O SQL de exemplo (`database/schema_completo_gerencialparoq.sql`) contém **apenas estrutura de tabelas** e um usuário de demonstração — nenhum dado real de produção

## Sobre este projeto

Este é um sistema em produção real, adaptado e sanitizado para publicação como peça de portfólio. Trechos deste projeto foram desenvolvidos com o apoio de um assistente de IA ([Cursor](https://cursor.com), utilizando o modelo Claude), usado como ferramenta de pair-programming para acelerar refatorações, revisão de código e documentação — todas as decisões de arquitetura e o produto final foram revisados por mim.

## Licença

Projeto de uso livre para fins educacionais e de portfólio.
