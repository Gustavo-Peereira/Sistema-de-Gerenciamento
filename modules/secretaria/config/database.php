<?php
/**
 * Database helpers for the Secretaria module.
 */

require_once __DIR__ . '/../../../config/database_connection.php';

/** Ao alterar DDL em secretaria_ensure_schema, incremente para reexecutar migrations na sessão. */
if (!defined('SECRETARIA_SCHEMA_REVISION')) {
    define('SECRETARIA_SCHEMA_REVISION', 2026060303);
}

class SecretariaDatabase {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = getConnection();
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function getConnection(): PDO {
        return $this->pdo;
    }

    public function fetchAll(string $sql, array $params = []): array {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function fetchOne(string $sql, array $params = []): ?array {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function execute(string $sql, array $params = []): int {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    public function lastInsertId(): string {
        return $this->pdo->lastInsertId();
    }
}

function secretaria_db(): PDO {
    static $database = null;
    if ($database === null) {
        $database = new SecretariaDatabase();
    }
    return $database->getConnection();
}

function secretaria_slug(string $value): string {
    $value = trim(mb_strtolower($value, 'UTF-8'));
    $value = strtr($value, [
        'á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'ä' => 'a',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
        'ó' => 'o', 'ò' => 'o', 'õ' => 'o', 'ô' => 'o', 'ö' => 'o',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'ç' => 'c'
    ]);
    $value = preg_replace('/[^a-z0-9]+/', '_', $value);
    return trim($value ?: 'item', '_');
}

function secretaria_current_user_id(): ?int {
    return isset($_SESSION['module_user_id']) ? (int)$_SESSION['module_user_id'] : null;
}

function secretaria_coluna_existe(PDO $pdo, string $tabela, string $coluna): bool {
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND COLUMN_NAME = ?
    ");
    $stmt->execute([$tabela, $coluna]);
    return (bool)$stmt->fetchColumn();
}

function secretaria_require_auth(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (
        !isset($_SESSION['module_logged_in']) ||
        $_SESSION['module_logged_in'] !== true ||
        ($_SESSION['module_access'] ?? '') !== 'secretaria'
    ) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'error' => 'Não autorizado'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (isset($_SESSION['module_login_time']) && (time() - (int)$_SESSION['module_login_time'] > 7200)) {
        session_unset();
        session_destroy();
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'error' => 'Sessão expirada'], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

function secretaria_statuses(): array {
    return [
        'Inscrito',
        'Documentação pendente',
        'Confirmado',
        'Arquivado',
        'Cancelado'
    ];
}

/** Status que podem ser definidos manualmente (demais transições são automáticas). */
function secretaria_status_disponiveis(string $categoria, ?string $dataCelebracao): array {
    $cat = mb_strtolower(trim($categoria));
    if (strpos($cat, 'morto') !== false) {
        return ['Arquivado'];
    }
    return ['Documentação pendente', 'Confirmado', 'Arquivado', 'Cancelado'];
}

function secretaria_nota_statuses(): array {
    return ['Entregue', 'Não entregue'];
}

function secretaria_ensure_schema(PDO $pdo): void {
    if (session_status() === PHP_SESSION_ACTIVE
        && (int)($_SESSION['secretaria_schema_revision'] ?? 0) === SECRETARIA_SCHEMA_REVISION
    ) {
        return;
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS secretaria_arquivo_categorias (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nome VARCHAR(120) NOT NULL UNIQUE,
            descricao TEXT NULL,
            ativo TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS secretaria_arquivo_tipos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nome VARCHAR(120) NOT NULL UNIQUE,
            descricao TEXT NULL,
            ativo TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS secretaria_arquivo_armarios (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nome VARCHAR(120) NOT NULL UNIQUE,
            descricao TEXT NULL,
            ativo TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS secretaria_arquivo_livros (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nome VARCHAR(120) NOT NULL UNIQUE,
            descricao TEXT NULL,
            ativo TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS secretaria_arquivo_taxas (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tipo_id INT NOT NULL UNIQUE,
            valor DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            valor_coletivo DECIMAL(10,2) NULL,
            ativo TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_secretaria_taxa_tipo FOREIGN KEY (tipo_id) REFERENCES secretaria_arquivo_tipos(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec('INSERT IGNORE INTO secretaria_arquivo_taxas (tipo_id, valor) SELECT id, 0 FROM secretaria_arquivo_tipos WHERE ativo = 1');

    if (!secretaria_coluna_existe($pdo, 'secretaria_arquivo_taxas', 'valor_coletivo')) {
        try {
            $pdo->exec('ALTER TABLE secretaria_arquivo_taxas ADD COLUMN valor_coletivo DECIMAL(10,2) NULL AFTER valor');
        } catch (Throwable $e) {
            // já migrado
        }
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS secretaria_documentos_obrigatorios (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tipo_id INT NOT NULL,
            categoria_id INT NULL,
            nome VARCHAR(180) NOT NULL,
            grupo VARCHAR(120) NOT NULL,
            obrigatorio TINYINT(1) NOT NULL DEFAULT 1,
            tipo_esperado ENUM('Cópia','Original','Foto','Qualquer') NOT NULL DEFAULT 'Qualquer',
            condicional TINYINT(1) NOT NULL DEFAULT 0,
            condicao_campo VARCHAR(80) NULL,
            condicao_valor VARCHAR(120) NULL,
            ordem INT NOT NULL DEFAULT 0,
            ativo TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_secretaria_doc_tipo FOREIGN KEY (tipo_id) REFERENCES secretaria_arquivo_tipos(id),
            INDEX idx_secretaria_doc_escopo (tipo_id, categoria_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    if (!secretaria_coluna_existe($pdo, 'secretaria_documentos_obrigatorios', 'categoria_id')) {
        $pdo->exec('ALTER TABLE secretaria_documentos_obrigatorios ADD COLUMN categoria_id INT NULL AFTER tipo_id');
        $pdo->exec('ALTER TABLE secretaria_documentos_obrigatorios ADD INDEX idx_secretaria_doc_escopo (tipo_id, categoria_id)');
    }
    try {
        // Corrige seed antigo: condicao_valor gravado como 'casado' nunca batia com o ENUM 'Casados'.
        $pdo->exec("UPDATE secretaria_documentos_obrigatorios SET condicao_valor = 'Casados' WHERE condicao_campo = 'estado_civil' AND condicao_valor = 'casado'");
    } catch (Throwable $e) {
        //
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS secretaria_arquivamentos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            categoria_id INT NULL,
            tipo_id INT NULL,
            armario_id INT NULL,
            livro_id INT NULL,
            nome_principal VARCHAR(180) NOT NULL,
            responsavel VARCHAR(180) NULL,
            telefone VARCHAR(40) NULL,
            email VARCHAR(160) NULL,
            cpf VARCHAR(30) NULL,
            data_cadastro DATE NOT NULL,
            data_celebracao DATE NULL,
            ano_referencia INT NULL,
            status ENUM('Inscrito','Documentação pendente','Confirmado','Arquivado','Cancelado') NOT NULL DEFAULT 'Inscrito',
            livro VARCHAR(180) NULL,
            pagina VARCHAR(40) NULL,
            celebrante VARCHAR(180) NULL,
            bispo VARCHAR(180) NULL,
            estado_civil ENUM('Casados','Solteiros','Sem documentos') NULL,
            data_casamento_civil DATE NULL,
            isencao_taxa TINYINT(1) NOT NULL DEFAULT 0,
            batismo_coletivo TINYINT(1) NOT NULL DEFAULT 0,
            possui_taxa TINYINT(1) NOT NULL DEFAULT 0,
            valor_taxa DECIMAL(10,2) NULL,
            taxa_paga TINYINT(1) NOT NULL DEFAULT 0,
            data_pagamento DATE NULL,
            observacao_pagamento TEXT NULL,
            observacoes TEXT NULL,
            ativo TINYINT(1) NOT NULL DEFAULT 1,
            criado_por INT NULL,
            atualizado_por INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_secretaria_arq_nome (nome_principal),
            INDEX idx_secretaria_arq_data (data_celebracao),
            INDEX idx_secretaria_arq_status (status),
            INDEX idx_secretaria_arq_ano (ano_referencia),
            INDEX idx_secretaria_arq_local (armario_id, livro_id, livro, pagina),
            CONSTRAINT fk_secretaria_arq_categoria FOREIGN KEY (categoria_id) REFERENCES secretaria_arquivo_categorias(id),
            CONSTRAINT fk_secretaria_arq_tipo FOREIGN KEY (tipo_id) REFERENCES secretaria_arquivo_tipos(id),
            CONSTRAINT fk_secretaria_arq_armario FOREIGN KEY (armario_id) REFERENCES secretaria_arquivo_armarios(id),
            CONSTRAINT fk_secretaria_arq_livro FOREIGN KEY (livro_id) REFERENCES secretaria_arquivo_livros(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    if (!secretaria_coluna_existe($pdo, 'secretaria_arquivamentos', 'livro_id')) {
        $pdo->exec('ALTER TABLE secretaria_arquivamentos ADD COLUMN livro_id INT NULL AFTER armario_id');
        try {
            $pdo->exec('ALTER TABLE secretaria_arquivamentos DROP INDEX idx_secretaria_arq_local');
        } catch (Throwable $e) {
            // índice pode não existir ou já ter sido recriado
        }
        try {
            $pdo->exec('ALTER TABLE secretaria_arquivamentos ADD INDEX idx_secretaria_arq_local (armario_id, livro_id, livro, pagina)');
        } catch (Throwable $e) {
            // evita falha em ambientes já migrados
        }
    }
    try {
        $pdo->exec('ALTER TABLE secretaria_arquivamentos ADD CONSTRAINT fk_secretaria_arq_livro FOREIGN KEY (livro_id) REFERENCES secretaria_arquivo_livros(id)');
    } catch (Throwable $e) {
        // FK já existe
    }

    if (secretaria_coluna_existe($pdo, 'secretaria_arquivamentos', 'Isencao_taxa')
        && !secretaria_coluna_existe($pdo, 'secretaria_arquivamentos', 'isencao_taxa')) {
        $pdo->exec('ALTER TABLE secretaria_arquivamentos CHANGE COLUMN Isencao_taxa isencao_taxa TINYINT(1) NOT NULL DEFAULT 0');
    }
    if (!secretaria_coluna_existe($pdo, 'secretaria_arquivamentos', 'isencao_taxa')) {
        try {
            $pdo->exec('ALTER TABLE secretaria_arquivamentos ADD COLUMN isencao_taxa TINYINT(1) NOT NULL DEFAULT 0 AFTER data_casamento_civil');
        } catch (Throwable $e) {
            // ambiente já migrado ou divergência de nome
        }
    }
    if (!secretaria_coluna_existe($pdo, 'secretaria_arquivamentos', 'batismo_coletivo')) {
        try {
            $pdo->exec('ALTER TABLE secretaria_arquivamentos ADD COLUMN batismo_coletivo TINYINT(1) NOT NULL DEFAULT 0 AFTER isencao_taxa');
        } catch (Throwable $e) {
            //
        }
    }
    if (secretaria_coluna_existe($pdo, 'secretaria_arquivamentos', 'estado_civil')) {
        try {
            $pdo->exec("ALTER TABLE secretaria_arquivamentos MODIFY COLUMN estado_civil ENUM('Casados','Solteiros','Sem documentos') NULL");
        } catch (Throwable $e) {
            //
        }
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS secretaria_arquivamento_pessoas (
            id INT AUTO_INCREMENT PRIMARY KEY,
            arquivamento_id INT NOT NULL,
            tipo_pessoa VARCHAR(60) NOT NULL,
            nome VARCHAR(180) NOT NULL,
            cpf VARCHAR(30) NULL,
            telefone VARCHAR(40) NULL,
            email VARCHAR(160) NULL,
            observacao TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_secretaria_pessoa_tipo (arquivamento_id, tipo_pessoa),
            CONSTRAINT fk_secretaria_pessoa_arq FOREIGN KEY (arquivamento_id) REFERENCES secretaria_arquivamentos(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS secretaria_arquivamento_checklist (
            id INT AUTO_INCREMENT PRIMARY KEY,
            arquivamento_id INT NOT NULL,
            documento_obrigatorio_id INT NULL,
            nome_documento VARCHAR(180) NOT NULL,
            grupo VARCHAR(120) NOT NULL,
            obrigatorio TINYINT(1) NOT NULL DEFAULT 1,
            tipo_esperado ENUM('Cópia','Original','Foto','Qualquer') NOT NULL DEFAULT 'Qualquer',
            condicional TINYINT(1) NOT NULL DEFAULT 0,
            condicao_campo VARCHAR(80) NULL,
            condicao_valor VARCHAR(120) NULL,
            recebido TINYINT(1) NOT NULL DEFAULT 0,
            data_recebimento DATE NULL,
            observacao TEXT NULL,
            ativo TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_secretaria_check_arq (arquivamento_id),
            CONSTRAINT fk_secretaria_check_arq FOREIGN KEY (arquivamento_id) REFERENCES secretaria_arquivamentos(id),
            CONSTRAINT fk_secretaria_check_doc FOREIGN KEY (documento_obrigatorio_id) REFERENCES secretaria_documentos_obrigatorios(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    if (!secretaria_coluna_existe($pdo, 'secretaria_arquivamento_checklist', 'ativo')) {
        $pdo->exec("ALTER TABLE secretaria_arquivamento_checklist ADD COLUMN ativo TINYINT(1) NOT NULL DEFAULT 1 AFTER observacao");
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS secretaria_arquivamento_anexos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            arquivamento_checklist_id INT NOT NULL,
            nome_original VARCHAR(255) NOT NULL,
            caminho_arquivo VARCHAR(255) NOT NULL,
            tipo_arquivo VARCHAR(120) NOT NULL,
            tamanho INT NOT NULL DEFAULT 0,
            ativo TINYINT(1) NOT NULL DEFAULT 1,
            enviado_por INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_secretaria_anexo_check (arquivamento_checklist_id),
            CONSTRAINT fk_secretaria_anexo_check FOREIGN KEY (arquivamento_checklist_id) REFERENCES secretaria_arquivamento_checklist(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS secretaria_notas_fiscais (
            id INT AUTO_INCREMENT PRIMARY KEY,
            data DATE NOT NULL,
            hora TIME NOT NULL,
            entregue TINYINT(1) NOT NULL DEFAULT 0,
            status ENUM('Entregue','Não entregue') NOT NULL DEFAULT 'Não entregue',
            quem_fez_compra VARCHAR(180) NOT NULL,
            quem_entregou VARCHAR(180) NULL,
            fornecedor VARCHAR(180) NOT NULL,
            valor DECIMAL(10,2) NOT NULL,
            descricao TEXT NULL,
            foto VARCHAR(255) NULL,
            foto_nome_original VARCHAR(255) NULL,
            foto_tipo VARCHAR(120) NULL,
            foto_tamanho INT NULL,
            observacao TEXT NULL,
            criado_por INT NULL,
            atualizado_por INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_secretaria_nf_data (data),
            INDEX idx_secretaria_nf_status (status),
            INDEX idx_secretaria_nf_data_status (data, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS secretaria_contas_pagar (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nome VARCHAR(180) NOT NULL,
            valor DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            fixa TINYINT(1) NOT NULL DEFAULT 0,
            parcelas_total INT NOT NULL DEFAULT 1,
            data_vencimento DATE NOT NULL,
            mes_referente DATE NOT NULL,
            alerta TINYINT(1) NOT NULL DEFAULT 1,
            foto VARCHAR(255) NULL,
            foto_nome_original VARCHAR(255) NULL,
            foto_tipo VARCHAR(120) NULL,
            foto_tamanho INT NULL,
            observacoes TEXT NULL,
            ativo TINYINT(1) NOT NULL DEFAULT 1,
            criado_por INT NULL,
            atualizado_por INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_secretaria_conta_mes (mes_referente),
            INDEX idx_secretaria_conta_venc (data_vencimento),
            INDEX idx_secretaria_conta_ativo_fixa (ativo, fixa)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS secretaria_contas_pagar_pagamentos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            conta_id INT NOT NULL,
            mes_referente DATE NOT NULL,
            valor_pago DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            data_pagamento DATE NOT NULL,
            observacao_pagamento TEXT NULL,
            foto VARCHAR(255) NULL,
            foto_nome_original VARCHAR(255) NULL,
            foto_tipo VARCHAR(120) NULL,
            foto_tamanho INT NULL,
            criado_por INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_secretaria_conta_pag_conta_mes (conta_id, mes_referente),
            INDEX idx_secretaria_conta_pag_data (data_pagamento),
            CONSTRAINT fk_secretaria_conta_pag_conta FOREIGN KEY (conta_id) REFERENCES secretaria_contas_pagar(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    try {
        $pdo->exec('ALTER TABLE secretaria_contas_pagar_pagamentos ADD INDEX idx_secretaria_conta_pag_conta_data (conta_id, data_pagamento)');
    } catch (Throwable $e) {
    }
    try {
        $pdo->exec('ALTER TABLE secretaria_contas_pagar_pagamentos ADD INDEX idx_secretaria_conta_pag_mes_data (mes_referente, data_pagamento)');
    } catch (Throwable $e) {
    }
    if (!secretaria_coluna_existe($pdo, 'secretaria_contas_pagar', 'parcelas_total')) {
        try {
            $pdo->exec('ALTER TABLE secretaria_contas_pagar ADD COLUMN parcelas_total INT NOT NULL DEFAULT 1 AFTER fixa');
        } catch (Throwable $e) {
            //
        }
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS secretaria_historicos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            entidade_tipo VARCHAR(80) NOT NULL,
            entidade_id INT NOT NULL,
            usuario_id INT NULL,
            acao VARCHAR(120) NOT NULL,
            descricao TEXT NULL,
            dados_anteriores JSON NULL,
            dados_novos JSON NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_secretaria_hist_entidade (entidade_tipo, entidade_id),
            INDEX idx_secretaria_hist_data (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    secretaria_seed_base($pdo);

    try {
        $pdo->exec('ALTER TABLE secretaria_notas_fiscais ADD INDEX idx_secretaria_nf_data_status (data, status)');
    } catch (Throwable $e) {
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['secretaria_schema_revision'] = SECRETARIA_SCHEMA_REVISION;
    }
}

function secretaria_seed_base(PDO $pdo): void {
    $categorias = [
        ['Documentos mortos', 'Documentos antigos ou de anos anteriores.'],
        ['Documentos da paróquia', 'Documentos institucionais e administrativos da paróquia.'],
        ['Documentos do dia a dia / sacramentos', 'Documentos de sacramentos em andamento ou do ano atual.']
    ];
    $stmt = $pdo->prepare("INSERT IGNORE INTO secretaria_arquivo_categorias (nome, descricao) VALUES (?, ?)");
    foreach ($categorias as $categoria) {
        $stmt->execute($categoria);
    }

    $tipos = [
        ['Casamento', 'Processo sacramental de casamento.'],
        ['Batismo Criança', 'Processo sacramental de batismo de criança.'],
        ['Batismo Adulto', 'Processo sacramental de batismo de adulto.'],
        ['Primeira Comunhão', 'Processo sacramental de primeira comunhão.'],
        ['Crisma', 'Processo sacramental de crisma.']
    ];
    $stmt = $pdo->prepare("INSERT IGNORE INTO secretaria_arquivo_tipos (nome, descricao) VALUES (?, ?)");
    foreach ($tipos as $tipo) {
        $stmt->execute($tipo);
    }

    $stmt = $pdo->prepare("INSERT IGNORE INTO secretaria_arquivo_armarios (nome, descricao) VALUES (?, ?)");
    for ($i = 1; $i <= 4; $i++) {
        $stmt->execute(["Armário {$i}", "Armário físico {$i} da secretaria"]);
    }

    $stmt = $pdo->prepare("INSERT IGNORE INTO secretaria_arquivo_livros (nome, descricao) VALUES (?, ?)");
    for ($i = 1; $i <= 4; $i++) {
        $stmt->execute(["Livro {$i}", "Tomo físico {$i} da secretaria"]);
    }

    $pdo->exec('INSERT IGNORE INTO secretaria_arquivo_taxas (tipo_id, valor) SELECT id, 0 FROM secretaria_arquivo_tipos WHERE ativo = 1');

    secretaria_seed_documentos($pdo);
}

function secretaria_seed_documentos(PDO $pdo): void {
    $tipoIds = [];
    foreach ($pdo->query("SELECT id, nome FROM secretaria_arquivo_tipos") as $row) {
        $tipoIds[$row['nome']] = (int)$row['id'];
    }

    $docs = [
        'Casamento' => [
            ['Noivo', 'Certidão de Batismo original do noivo', 1, 'Original'],
            ['Noivo', 'RG do noivo', 1, 'Cópia'],
            ['Noivo', 'Comprovante de residência do noivo', 1, 'Cópia'],
            ['Noiva', 'Certidão de Batismo original da noiva', 1, 'Original'],
            ['Noiva', 'RG da noiva', 1, 'Cópia'],
            ['Noiva', 'Comprovante de residência da noiva', 1, 'Cópia'],
            ['Civil', 'Certidão de casamento civil ou comprovante de agendamento do casamento civil', 1, 'Qualquer'],
            ['Padrinhos/Testemunhas', 'RG dos padrinhos/testemunhas', 1, 'Cópia'],
            ['Padrinhos/Testemunhas', 'Comprovante de endereço dos padrinhos/testemunhas', 1, 'Cópia'],
        ],
        'Batismo Criança' => [
            ['Criança', 'Certidão de nascimento', 1, 'Cópia'],
            ['Pais', 'RG dos pais', 1, 'Cópia'],
            ['Pais', 'Certificado do curso de batismo dos pais', 1, 'Cópia'],
            ['Padrinhos', 'RG dos padrinhos', 1, 'Cópia'],
            ['Padrinhos', 'Certificado do curso de batismo dos padrinhos', 1, 'Cópia'],
            ['Padrinhos', 'Certidão de batismo dos padrinhos', 1, 'Cópia'],
        ],
        'Batismo Adulto' => [
            ['Batizando', 'RG do batizando', 1, 'Cópia'],
        ],
        'Primeira Comunhão' => [
            ['Catequizando', 'Certidão de Batismo', 1, 'Cópia'],
            ['Catequizando', 'Identidade do catequizando', 1, 'Cópia'],
            ['Catequizando', 'Comprovante de residência', 1, 'Cópia'],
            ['Responsável', 'RG do responsável', 1, 'Cópia'],
        ],
        'Crisma' => [
            ['Crismando', 'Certidão de Batismo', 1, 'Cópia'],
            ['Crismando', 'RG e CPF', 1, 'Cópia'],
            ['Crismando', 'Certidão de Primeira Comunhão', 1, 'Cópia'],
            ['Crismando', 'Foto recente 3x4', 1, 'Foto'],
            ['Crismando', 'Comprovante de participação ou conclusão da catequese/encontros de preparação', 1, 'Cópia'],
            ['Condicional', 'Certidão de casamento religioso', 1, 'Cópia', 1, 'estado_civil', 'Casados'],
            ['Padrinho/Madrinha', 'RG do padrinho/madrinha', 1, 'Cópia'],
            ['Padrinho/Madrinha', 'Certidão de Crisma do padrinho/madrinha', 1, 'Cópia'],
        ],
    ];

    $stmt = $pdo->prepare("
        INSERT INTO secretaria_documentos_obrigatorios
            (tipo_id, nome, grupo, obrigatorio, tipo_esperado, condicional, condicao_campo, condicao_valor, ordem)
        SELECT ?, ?, ?, ?, ?, ?, ?, ?, ?
        WHERE NOT EXISTS (
            SELECT 1 FROM secretaria_documentos_obrigatorios
            WHERE tipo_id = ? AND nome = ? AND grupo = ?
        )
    ");

    foreach ($docs as $tipoNome => $itens) {
        if (!isset($tipoIds[$tipoNome])) {
            continue;
        }
        $ordem = 1;
        foreach ($itens as $item) {
            [$grupo, $nome, $obrigatorio, $tipoEsperado] = $item;
            $condicional = (int)($item[4] ?? 0);
            $condicaoCampo = $item[5] ?? null;
            $condicaoValor = $item[6] ?? null;
            $stmt->execute([
                $tipoIds[$tipoNome],
                $nome,
                $grupo,
                $obrigatorio,
                $tipoEsperado,
                $condicional,
                $condicaoCampo,
                $condicaoValor,
                $ordem++,
                $tipoIds[$tipoNome],
                $nome,
                $grupo
            ]);
        }
    }

    secretaria_seed_documentos_parroquia($pdo);
}

function secretaria_seed_documentos_parroquia(PDO $pdo): void {
    if (!secretaria_coluna_existe($pdo, 'secretaria_documentos_obrigatorios', 'categoria_id')) {
        return;
    }
    $stmt = $pdo->prepare('SELECT id FROM secretaria_arquivo_categorias WHERE nome = ? LIMIT 1');
    $stmt->execute(['Documentos da paróquia']);
    $parishId = $stmt->fetchColumn();
    if (!$parishId) {
        return;
    }
    $parishId = (int)$parishId;
    foreach ($pdo->query('SELECT id FROM secretaria_arquivo_tipos WHERE ativo = 1') as $row) {
        $tid = (int)$row['id'];
        $chk = $pdo->prepare('SELECT COUNT(*) FROM secretaria_documentos_obrigatorios WHERE tipo_id = ? AND categoria_id = ? AND grupo = ?');
        $chk->execute([$tid, $parishId, 'Documentação da paróquia']);
        if ((int)$chk->fetchColumn() > 0) {
            continue;
        }
        $ins = $pdo->prepare('
            INSERT INTO secretaria_documentos_obrigatorios
                (tipo_id, categoria_id, nome, grupo, obrigatorio, tipo_esperado, ordem)
            VALUES (?, ?, ?, ?, 1, \'Qualquer\', 1)
        ');
        $ins->execute([$tid, $parishId, 'Capa / pasta física ou protocolo interno', 'Documentação da paróquia']);
    }
}
?>
