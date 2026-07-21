<?php
/**
 * Helpers para contexto (crisma/catequese), usuários por área e tabelas dinâmicas.
 */

require_once __DIR__ . '/database.php';

function normalizarContexto($contexto) {
    $contexto = strtolower(trim((string)$contexto));
    if ($contexto === '' || $contexto === 'geral') {
        return 'crisma';
    }
    if (!in_array($contexto, ['crisma', 'catequese'], true)) {
        throw new Exception("Contexto inválido: " . $contexto);
    }
    return $contexto;
}

function getAreaUsuarioLogado() {
    return $_SESSION['area_acesso'] ?? $_SESSION['usuario_area'] ?? 'geral';
}

function getContextosPermitidosUsuario() {
    $area = getAreaUsuarioLogado();
    if ($area === 'geral' || (isset($_SESSION['usuario_tipo']) && $_SESSION['usuario_tipo'] === 'admin')) {
        return ['crisma', 'catequese'];
    }
    return [normalizarContexto($area)];
}

function usuarioPodeAcessarContexto($contexto) {
    return in_array(normalizarContexto($contexto), getContextosPermitidosUsuario(), true);
}

function normalizarSlug($valor) {
    $valor = trim((string)$valor);
    $valor = strtr($valor, [
        'á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'ä' => 'a',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
        'ó' => 'o', 'ò' => 'o', 'õ' => 'o', 'ô' => 'o', 'ö' => 'o',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'ç' => 'c',
        'Á' => 'a', 'À' => 'a', 'Ã' => 'a', 'Â' => 'a', 'Ä' => 'a',
        'É' => 'e', 'È' => 'e', 'Ê' => 'e', 'Ë' => 'e',
        'Í' => 'i', 'Ì' => 'i', 'Î' => 'i', 'Ï' => 'i',
        'Ó' => 'o', 'Ò' => 'o', 'Õ' => 'o', 'Ô' => 'o', 'Ö' => 'o',
        'Ú' => 'u', 'Ù' => 'u', 'Û' => 'u', 'Ü' => 'u',
        'Ç' => 'c'
    ]);
    $valor = strtolower($valor);
    $valor = preg_replace('/[^a-z0-9]+/', '_', $valor);
    $valor = trim($valor, '_');
    if ($valor === '') {
        throw new Exception('Nome inválido para gerar tabela');
    }
    return $valor;
}

function normalizarTurmaLetra($turma) {
    $turma = trim((string)$turma);
    if (preg_match('/([a-z])$/i', $turma, $m)) {
        return strtolower($m[1]);
    }
    return strtolower(substr($turma, 0, 1) ?: 'a');
}

function validarNomeTabela($tabela) {
    if (!preg_match('/^[a-z][a-z0-9_]{0,63}$/', $tabela)) {
        throw new Exception("Nome de tabela inválido: " . $tabela);
    }
    return $tabela;
}

function gerarTabelaEncontros($contexto, $dia, $turmaLetra) {
    $base = normalizarContexto($contexto) . '_' . normalizarSlug($dia) . '_' . normalizarTurmaLetra($turmaLetra);
    return validarNomeTabela(ctq_t($base));
}

function gerarTabelaPresencas($contexto, $dia, $turmaLetra) {
    $suffix = normalizarContexto($contexto) . '_' . normalizarSlug($dia) . '_' . normalizarTurmaLetra($turmaLetra);
    return validarNomeTabela(ctq_t('presencas_' . $suffix));
}

function getTabelaAlunos($contexto) {
    return ctq_t('catequizandos');
}

function tabelaExiste(PDO $conn, $tabela) {
    $stmt = $conn->prepare("
        SELECT COUNT(*)
        FROM INFORMATION_SCHEMA.TABLES
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND TABLE_TYPE = 'BASE TABLE'
    ");
    $stmt->execute([$tabela]);
    return (bool)$stmt->fetchColumn();
}

function colunaExiste(PDO $conn, $tabela, $coluna) {
    $stmt = $conn->prepare("
        SELECT COUNT(*)
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND COLUMN_NAME = ?
    ");
    $stmt->execute([$tabela, $coluna]);
    return (int)$stmt->fetchColumn() > 0;
}

function indiceExiste(PDO $conn, string $tabela, string $nomeIndice): bool {
    $stmt = $conn->prepare("
        SELECT COUNT(*)
        FROM INFORMATION_SCHEMA.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND INDEX_NAME = ?
    ");
    $stmt->execute([$tabela, $nomeIndice]);
    return (int) $stmt->fetchColumn() > 0;
}

/**
 * Placeholders PDO para IN (?) repetido (n maior que zero).
 */
function ctqInPlaceholders(int $n): string {
    if ($n <= 0) {
        return '';
    }
    return implode(',', array_fill(0, $n, '?'));
}

function ctqMigrarPrefixes(PDO $conn) {
    $core = [
        ['usuarios', 'tipo_usuario'],
        ['permissoes_usuarios', 'usuario_id'],
        ['turmas_encontros', 'dia_slug'],
        ['crismandos', 'nome_completo'],
        ['catequisandos', 'nome_completo'],
        ['configuracoes', 'chave'],
        ['catequistas', 'nome'],
    ];
    foreach ($core as [$logical, $heuristicCol]) {
        $from = $logical;
        $to = ctq_t($logical);
        if (!tabelaExiste($conn, $from) || tabelaExiste($conn, $to)) {
            continue;
        }
        if ($heuristicCol !== null && !colunaExiste($conn, $from, $heuristicCol)) {
            continue;
        }
        try {
            $conn->exec("RENAME TABLE `{$from}` TO `{$to}`");
        } catch (Throwable $e) {
            error_log('ctqMigrarPrefixes(core): ' . $e->getMessage());
        }
    }

    try {
        $db = (string)$conn->query('SELECT DATABASE()')->fetchColumn();
        if ($db === '') {
            return;
        }
        $pfx = CTQ_TABLE_PREFIX . '%';
        $stmt = $conn->prepare("
            SELECT TABLE_NAME FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE'
              AND TABLE_NAME NOT LIKE ?
        ");
        $stmt->execute([$db, $pfx]);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $name = $row['TABLE_NAME'];
            $okDynamic = preg_match('/^(crisma|catequese)_[a-z0-9_]+$/', $name)
                || preg_match('/^presencas_(crisma|catequese)_[a-z0-9_]+$/', $name);
            if (!$okDynamic) {
                continue;
            }
            $to = ctq_t($name);
            if (tabelaExiste($conn, $to)) {
                continue;
            }
            try {
                $conn->exec("RENAME TABLE `{$name}` TO `{$to}`");
            } catch (Throwable $e) {
                error_log('ctqMigrarPrefixes(dynamic ' . $name . '): ' . $e->getMessage());
            }
        }
    } catch (Throwable $e) {
        error_log('ctqMigrarPrefixes(dyn list): ' . $e->getMessage());
    }

    $turmas = ctq_t('turmas_encontros');
    if (!tabelaExiste($conn, $turmas)) {
        return;
    }
    $pref = preg_quote(CTQ_TABLE_PREFIX, '/');
    try {
        $conn->exec("
            UPDATE `{$turmas}` SET tabela_encontros = CONCAT('" . CTQ_TABLE_PREFIX . "', tabela_encontros)
            WHERE tabela_encontros <> ''
              AND tabela_encontros NOT REGEXP '^" . $pref . "'
        ");
        $conn->exec("
            UPDATE `{$turmas}` SET tabela_presencas = CONCAT('" . CTQ_TABLE_PREFIX . "', tabela_presencas)
            WHERE tabela_presencas <> ''
              AND tabela_presencas NOT REGEXP '^" . $pref . "'
        ");
    } catch (Throwable $e) {
        error_log('ctqMigrarPrefixes(turmas): ' . $e->getMessage());
    }
}

function adicionarColunaSeNaoExiste(PDO $conn, $tabela, $coluna, $definicao) {
    if (!colunaExiste($conn, $tabela, $coluna)) {
        $conn->exec("ALTER TABLE `{$tabela}` ADD COLUMN `{$coluna}` {$definicao}");
    }
}

function criarTabelaEncontrosDinamica(PDO $conn, $tabela) {
    $tabela = validarNomeTabela($tabela);
    $conn->exec("
        CREATE TABLE IF NOT EXISTS `{$tabela}` (
            encontro_id INT AUTO_INCREMENT PRIMARY KEY,
            data_encontro DATE NOT NULL,
            tema_completo VARCHAR(300),
            catequistas TEXT,
            cores_catequistas TEXT,
            tem_encontro TINYINT(1) DEFAULT 1,
            observacoes_encontro TEXT,
            concluido TINYINT(1) DEFAULT 0,
            ativo TINYINT(1) DEFAULT 1,
            data_cadastro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_data_encontro (data_encontro),
            INDEX idx_concluido (concluido),
            INDEX idx_ativo (ativo)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
}

function criarTabelaPresencasDinamica(PDO $conn, $tabela) {
    $tabela = validarNomeTabela($tabela);
    $conn->exec("
        CREATE TABLE IF NOT EXISTS `{$tabela}` (
            id INT AUTO_INCREMENT PRIMARY KEY,
            crismando_id INT NOT NULL,
            encontro_id INT NOT NULL,
            presente TINYINT(1) DEFAULT 0,
            justificativa TEXT,
            observacao TEXT,
            data_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            usuario_registro_id INT,
            UNIQUE KEY unique_presenca (crismando_id, encontro_id),
            INDEX idx_crismando (crismando_id),
            INDEX idx_encontro (encontro_id),
            INDEX idx_presente (presente)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
}

function ctqMigrarSchemaTurmasUnificadoCompat(PDO $conn, string $tTurmas): void {
    if (!colunaExiste($conn, $tTurmas, 'tabela_encontros')) {
        return;
    }
    foreach (['unique_tabela_encontros', 'unique_tabela_presencas'] as $idx) {
        if (indiceExiste($conn, $tTurmas, $idx)) {
            try {
                $conn->exec("ALTER TABLE `{$tTurmas}` DROP INDEX `{$idx}`");
            } catch (Throwable $e) {
                error_log('ctqMigrarSchemaTurmasUnificado(drop ' . $idx . '): ' . $e->getMessage());
            }
        }
    }
    try {
        $conn->exec("ALTER TABLE `{$tTurmas}` MODIFY `tabela_encontros` VARCHAR(92) NULL");
    } catch (Throwable $e) {
        error_log('ctqMigrarSchemaTurmasUnificado(enc): ' . $e->getMessage());
    }
    try {
        $conn->exec("ALTER TABLE `{$tTurmas}` MODIFY `tabela_presencas` VARCHAR(100) NULL");
    } catch (Throwable $e) {
        error_log('ctqMigrarSchemaTurmasUnificado(pre): ' . $e->getMessage());
    }
}

/**
 * Garante tabelas únicas ctq_catequizandos, ctq_encontros, ctq_presencas.
 */
function ctqGarantirTabelasModuloUnificado(PDO $conn): void {
    $tCQ = ctq_t('catequizandos');
    $conn->exec("
        CREATE TABLE IF NOT EXISTS `{$tCQ}` (
            id INT AUTO_INCREMENT PRIMARY KEY,
            turma_id INT NOT NULL,
            nome_completo VARCHAR(150) NOT NULL,
            telefone VARCHAR(20),
            email VARCHAR(100),
            data_nascimento DATE,
            endereco TEXT,
            nome_pai VARCHAR(100),
            nome_mae VARCHAR(100),
            padrinho VARCHAR(100),
            madrinha VARCHAR(100),
            observacoes TEXT,
            foto VARCHAR(255),
            telefone_crismando VARCHAR(20),
            telefone_responsavel VARCHAR(20),
            idade INT,
            tem_foto TINYINT(1) DEFAULT 0,
            whatsapp_crismando TINYINT(1) DEFAULT 0,
            whatsapp_responsavel TINYINT(1) DEFAULT 0,
            turma VARCHAR(20),
            add_grupo_wpp_crismando TINYINT(1) DEFAULT 0,
            add_grupo_wpp_responsavel TINYINT(1) DEFAULT 0,
            rg_crismando VARCHAR(20),
            rg_pais VARCHAR(20),
            comp_endereco VARCHAR(20),
            cert_batismo VARCHAR(20),
            cert_primeira_comunhao VARCHAR(20),
            taxa VARCHAR(20),
            valor_taxa DECIMAL(10,2),
            taxa_paga VARCHAR(50),
            padrinho_madrinha VARCHAR(150),
            rg_padrinho_madrinha VARCHAR(50),
            comp_residencia_padrinho_madrinha VARCHAR(50),
            cert_crisma_padrinho_madrinha VARCHAR(50),
            certidao_crisma VARCHAR(20),
            ativo TINYINT(1) DEFAULT 1,
            data_cadastro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_cq_turma (turma_id),
            INDEX idx_nome (nome_completo),
            INDEX idx_turma_legacy (turma),
            INDEX idx_ativo (ativo)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $colunasCQ = [
        'idade' => 'INT',
        'tem_foto' => 'TINYINT(1) DEFAULT 0',
        'whatsapp_crismando' => 'TINYINT(1) DEFAULT 0',
        'whatsapp_responsavel' => 'TINYINT(1) DEFAULT 0',
        'taxa_paga' => 'VARCHAR(50)',
        'padrinho_madrinha' => 'VARCHAR(150)',
        'rg_padrinho_madrinha' => 'VARCHAR(50)',
        'comp_residencia_padrinho_madrinha' => 'VARCHAR(50)',
        'cert_crisma_padrinho_madrinha' => 'VARCHAR(50)',
    ];
    foreach ($colunasCQ as $coluna => $definicao) {
        adicionarColunaSeNaoExiste($conn, $tCQ, $coluna, $definicao);
    }

    $tE = ctq_t('encontros');
    $conn->exec("
        CREATE TABLE IF NOT EXISTS `{$tE}` (
            id INT AUTO_INCREMENT PRIMARY KEY,
            turma_id INT NOT NULL,
            data_encontro DATE NOT NULL,
            tema_completo VARCHAR(300),
            catequistas TEXT,
            cores_catequistas TEXT,
            tem_encontro TINYINT(1) DEFAULT 1,
            observacoes_encontro TEXT,
            concluido TINYINT(1) DEFAULT 0,
            ativo TINYINT(1) DEFAULT 1,
            data_cadastro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_turm_data (turma_id, data_encontro),
            INDEX idx_concluido (concluido),
            INDEX idx_ativo (ativo)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $colunasEncDomingo = [
        'catequistas_domingo_a' => 'TEXT NULL',
        'cores_domingo_a' => 'TEXT NULL',
        'catequistas_domingo_b' => 'TEXT NULL',
        'cores_domingo_b' => 'TEXT NULL',
    ];
    foreach ($colunasEncDomingo as $coluna => $definicao) {
        adicionarColunaSeNaoExiste($conn, $tE, $coluna, $definicao);
    }

    $tP = ctq_t('presencas');
    $conn->exec("
        CREATE TABLE IF NOT EXISTS `{$tP}` (
            id INT AUTO_INCREMENT PRIMARY KEY,
            catequizando_id INT NOT NULL,
            encontro_id INT NOT NULL,
            presente TINYINT(1) DEFAULT 0,
            justificativa TEXT,
            observacao TEXT,
            data_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            usuario_registro_id INT NULL,
            UNIQUE KEY unique_presenca (catequizando_id, encontro_id),
            INDEX idx_cq (catequizando_id),
            INDEX idx_enc (encontro_id),
            INDEX idx_presente (presente)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    ctqGarantirIndicesPerformanceModulo($conn);
}

function registrarTurmaDinamica(PDO $conn, $contexto, $diaLabel, $turmaLetra, $turmaLabel = null) {
    $contexto = normalizarContexto($contexto);
    $diaSlug = normalizarSlug($diaLabel);
    $turmaLetra = normalizarTurmaLetra($turmaLetra);
    $turmaLabel = $turmaLabel ?: ucfirst($diaLabel) . ' ' . strtoupper($turmaLetra);

    $turmas = ctq_t('turmas_encontros');
    $stmt = $conn->prepare("
        INSERT INTO `{$turmas}`
            (contexto, dia_slug, dia_label, turma_letra, turma_label, tabela_encontros, tabela_presencas, ativo)
        VALUES (?, ?, ?, ?, ?, NULL, NULL, 1)
        ON DUPLICATE KEY UPDATE
            dia_label = VALUES(dia_label),
            turma_label = VALUES(turma_label),
            tabela_encontros = COALESCE(tabela_encontros, VALUES(tabela_encontros)),
            tabela_presencas = COALESCE(tabela_presencas, VALUES(tabela_presencas)),
            ativo = 1
    ");
    $stmt->execute([$contexto, $diaSlug, $diaLabel, $turmaLetra, $turmaLabel]);
}

require_once __DIR__ . '/ctq_migration_unificado.php';

function ensureSistemaDinamico(PDO $conn) {
    static $ctqEnsuredThisRequest = false;
    if ($ctqEnsuredThisRequest) {
        return;
    }

    if (ctqSchemaInstalacaoPronta($conn)) {
        ctqGarantirIndicesPerformanceModulo($conn);
        $ctqEnsuredThisRequest = true;
        return;
    }

    ctqMigrarPrefixes($conn);

    $tUsuarios = ctq_t('usuarios');
    $conn->exec("
        CREATE TABLE IF NOT EXISTS `{$tUsuarios}` (
            id INT AUTO_INCREMENT PRIMARY KEY,
            usuario VARCHAR(50) NOT NULL UNIQUE,
            senha VARCHAR(255) NOT NULL,
            nome_completo VARCHAR(100) NOT NULL,
            email VARCHAR(100),
            tipo_usuario ENUM('admin', 'gerente', 'coordenador', 'catequista') NOT NULL DEFAULT 'gerente',
            area_acesso ENUM('geral', 'crisma', 'catequese') NOT NULL DEFAULT 'crisma',
            ativo TINYINT(1) DEFAULT 1,
            data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_usuario (usuario),
            INDEX idx_tipo_usuario (tipo_usuario),
            INDEX idx_ativo (ativo)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    adicionarColunaSeNaoExiste($conn, $tUsuarios, 'area_acesso', "ENUM('geral','crisma','catequese') NOT NULL DEFAULT 'crisma'");
    adicionarColunaSeNaoExiste(
        $conn,
        $tUsuarios,
        'membro_id',
        "VARCHAR(36) NULL DEFAULT NULL COMMENT 'FK lógica membros_membros.id'"
    );
    if (!indiceExiste($conn, $tUsuarios, 'uk_ctq_usuarios_membro_id')) {
        try {
            $conn->exec("CREATE UNIQUE INDEX `uk_ctq_usuarios_membro_id` ON `{$tUsuarios}` (`membro_id`)");
        } catch (Throwable $e) {
            error_log('ensureSistemaDinamico(ctq usuarios membro_id index): ' . $e->getMessage());
        }
    }
    $conn->exec("UPDATE `{$tUsuarios}` SET area_acesso = 'geral' WHERE tipo_usuario = 'admin'");
    ensureUsuariosPadrao($conn);

    $tPerm = ctq_t('permissoes_usuarios');
    $conn->exec("
        CREATE TABLE IF NOT EXISTS `{$tPerm}` (
            id INT AUTO_INCREMENT PRIMARY KEY,
            usuario_id INT NOT NULL,
            acesso_dashboard TINYINT(1) DEFAULT 1,
            acesso_lista_presenca TINYINT(1) DEFAULT 1,
            acesso_encontros TINYINT(1) DEFAULT 1,
            acesso_documentacao TINYINT(1) DEFAULT 1,
            acesso_configuracoes TINYINT(1) DEFAULT 0,
            ocultar_importar_documentacao TINYINT(1) DEFAULT 0,
            ocultar_importar_presenca TINYINT(1) DEFAULT 0,
            mostrar_importar_csv_documentacao TINYINT(1) DEFAULT 0,
            mostrar_importar_csv_presenca TINYINT(1) DEFAULT 0,
            criar_crismando TINYINT(1) DEFAULT 1,
            editar_crismando TINYINT(1) DEFAULT 1,
            excluir_crismando TINYINT(1) DEFAULT 0,
            criar_encontro TINYINT(1) DEFAULT 1,
            editar_encontro TINYINT(1) DEFAULT 1,
            excluir_encontro TINYINT(1) DEFAULT 0,
            marcar_presenca TINYINT(1) DEFAULT 1,
            concluir_encontro TINYINT(1) DEFAULT 1,
            data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unique_usuario (usuario_id),
            CONSTRAINT fk_ctq_permissoes_usuario FOREIGN KEY (usuario_id) REFERENCES `{$tUsuarios}`(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    $colunasPermissoes = [
        'acesso_dashboard' => 'TINYINT(1) DEFAULT 1',
        'acesso_lista_presenca' => 'TINYINT(1) DEFAULT 1',
        'acesso_encontros' => 'TINYINT(1) DEFAULT 1',
        'acesso_documentacao' => 'TINYINT(1) DEFAULT 1',
        'acesso_configuracoes' => 'TINYINT(1) DEFAULT 0',
        'ocultar_importar_documentacao' => 'TINYINT(1) DEFAULT 0',
        'ocultar_importar_presenca' => 'TINYINT(1) DEFAULT 0',
        'mostrar_importar_csv_documentacao' => 'TINYINT(1) DEFAULT 0',
        'mostrar_importar_csv_presenca' => 'TINYINT(1) DEFAULT 0',
        'criar_crismando' => 'TINYINT(1) DEFAULT 1',
        'editar_crismando' => 'TINYINT(1) DEFAULT 1',
        'excluir_crismando' => 'TINYINT(1) DEFAULT 0',
        'criar_encontro' => 'TINYINT(1) DEFAULT 1',
        'editar_encontro' => 'TINYINT(1) DEFAULT 1',
        'excluir_encontro' => 'TINYINT(1) DEFAULT 0',
        'marcar_presenca' => 'TINYINT(1) DEFAULT 1',
        'concluir_encontro' => 'TINYINT(1) DEFAULT 1'
    ];
    foreach ($colunasPermissoes as $coluna => $definicao) {
        adicionarColunaSeNaoExiste($conn, $tPerm, $coluna, $definicao);
    }
    $conn->exec("
        INSERT INTO `{$tPerm}` (usuario_id, acesso_configuracoes)
        SELECT u.id, IF(u.tipo_usuario = 'admin', 1, 0)
        FROM `{$tUsuarios}` u
        WHERE u.ativo = 1
        ON DUPLICATE KEY UPDATE
            acesso_configuracoes = GREATEST(acesso_configuracoes, VALUES(acesso_configuracoes))
    ");

    $tConfig = ctq_t('configuracoes');
    $conn->exec("
        CREATE TABLE IF NOT EXISTS `{$tConfig}` (
            id INT AUTO_INCREMENT PRIMARY KEY,
            chave VARCHAR(100) NOT NULL UNIQUE,
            valor TEXT NULL,
            descricao VARCHAR(255) NULL,
            tipo ENUM('boolean', 'string', 'number', 'json') DEFAULT 'string',
            data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    $stmtCfg = $conn->prepare("
        INSERT INTO `{$tConfig}` (chave, valor, descricao, tipo)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE valor = VALUES(valor)
    ");
    $stmtCfg->execute(['ocultar_importar_documentacao', '0', 'Ocultar botão de importar CSV na página de Documentação', 'boolean']);
    $stmtCfg->execute(['ocultar_importar_presenca', '0', 'Ocultar botão de importar CSV na página de Lista de Presença', 'boolean']);

    $tCat = ctq_t('catequisandos');
    $conn->exec("
        CREATE TABLE IF NOT EXISTS `{$tCat}` (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nome_completo VARCHAR(150) NOT NULL,
            telefone VARCHAR(20),
            email VARCHAR(100),
            data_nascimento DATE,
            endereco TEXT,
            nome_pai VARCHAR(100),
            nome_mae VARCHAR(100),
            padrinho VARCHAR(100),
            madrinha VARCHAR(100),
            observacoes TEXT,
            foto VARCHAR(255),
            telefone_crismando VARCHAR(20),
            telefone_responsavel VARCHAR(20),
            idade INT,
            tem_foto TINYINT(1) DEFAULT 0,
            whatsapp_crismando TINYINT(1) DEFAULT 0,
            whatsapp_responsavel TINYINT(1) DEFAULT 0,
            turma VARCHAR(20),
            add_grupo_wpp_crismando TINYINT(1) DEFAULT 0,
            add_grupo_wpp_responsavel TINYINT(1) DEFAULT 0,
            rg_crismando VARCHAR(20),
            rg_pais VARCHAR(20),
            comp_endereco VARCHAR(20),
            cert_batismo VARCHAR(20),
            cert_primeira_comunhao VARCHAR(20),
            taxa VARCHAR(20),
            valor_taxa DECIMAL(10,2),
            taxa_paga VARCHAR(50),
            padrinho_madrinha VARCHAR(150),
            rg_padrinho_madrinha VARCHAR(50),
            comp_residencia_padrinho_madrinha VARCHAR(50),
            cert_crisma_padrinho_madrinha VARCHAR(50),
            certidao_crisma VARCHAR(20),
            ativo TINYINT(1) DEFAULT 1,
            data_cadastro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_nome (nome_completo),
            INDEX idx_turma (turma),
            INDEX idx_ativo (ativo)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $colunasCatequisandos = [
        'idade' => 'INT',
        'tem_foto' => 'TINYINT(1) DEFAULT 0',
        'whatsapp_crismando' => 'TINYINT(1) DEFAULT 0',
        'whatsapp_responsavel' => 'TINYINT(1) DEFAULT 0',
        'taxa_paga' => 'VARCHAR(50)',
        'padrinho_madrinha' => 'VARCHAR(150)',
        'rg_padrinho_madrinha' => 'VARCHAR(50)',
        'comp_residencia_padrinho_madrinha' => 'VARCHAR(50)',
        'cert_crisma_padrinho_madrinha' => 'VARCHAR(50)'
    ];
    foreach ($colunasCatequisandos as $coluna => $definicao) {
        adicionarColunaSeNaoExiste($conn, $tCat, $coluna, $definicao);
    }

    $tCrism = ctq_t('crismandos');
    $conn->exec("
        CREATE TABLE IF NOT EXISTS `{$tCrism}` (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nome_completo VARCHAR(150) NOT NULL,
            telefone VARCHAR(20),
            email VARCHAR(100),
            data_nascimento DATE,
            endereco TEXT,
            nome_pai VARCHAR(100),
            nome_mae VARCHAR(100),
            padrinho VARCHAR(100),
            madrinha VARCHAR(100),
            observacoes TEXT,
            foto VARCHAR(255),
            telefone_crismando VARCHAR(20),
            telefone_responsavel VARCHAR(20),
            idade INT,
            tem_foto TINYINT(1) DEFAULT 0,
            whatsapp_crismando TINYINT(1) DEFAULT 0,
            whatsapp_responsavel TINYINT(1) DEFAULT 0,
            turma VARCHAR(20),
            add_grupo_wpp_crismando TINYINT(1) DEFAULT 0,
            add_grupo_wpp_responsavel TINYINT(1) DEFAULT 0,
            rg_crismando VARCHAR(20),
            rg_pais VARCHAR(20),
            comp_endereco VARCHAR(20),
            cert_batismo VARCHAR(20),
            cert_primeira_comunhao VARCHAR(20),
            taxa VARCHAR(20),
            valor_taxa DECIMAL(10,2),
            taxa_paga VARCHAR(50),
            padrinho_madrinha VARCHAR(150),
            rg_padrinho_madrinha VARCHAR(50),
            comp_residencia_padrinho_madrinha VARCHAR(50),
            cert_crisma_padrinho_madrinha VARCHAR(50),
            certidao_crisma VARCHAR(20),
            ativo TINYINT(1) DEFAULT 1,
            data_cadastro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_nome (nome_completo),
            INDEX idx_turma (turma),
            INDEX idx_ativo (ativo)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    foreach ($colunasCatequisandos as $coluna => $definicao) {
        adicionarColunaSeNaoExiste($conn, $tCrism, $coluna, $definicao);
    }

    ctqGarantirTabelasModuloUnificado($conn);

    $tCatequistas = ctq_t('catequistas');
    $conn->exec("
        CREATE TABLE IF NOT EXISTS `{$tCatequistas}` (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nome VARCHAR(120) NOT NULL,
            email VARCHAR(120) NULL,
            telefone VARCHAR(30) NULL,
            especialidade VARCHAR(120) NULL,
            cor VARCHAR(20) NOT NULL DEFAULT '#f7e6b4',
            quantidade_encontros INT NOT NULL DEFAULT 0,
            observacoes TEXT NULL,
            ativo TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_nome (nome),
            INDEX idx_ativo (ativo)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $tTurmas = ctq_t('turmas_encontros');
    $conn->exec("
        CREATE TABLE IF NOT EXISTS `{$tTurmas}` (
            id INT AUTO_INCREMENT PRIMARY KEY,
            contexto ENUM('crisma','catequese') NOT NULL,
            dia_slug VARCHAR(40) NOT NULL,
            dia_label VARCHAR(80) NOT NULL,
            turma_letra CHAR(1) NOT NULL,
            turma_label VARCHAR(80) NOT NULL,
            tabela_encontros VARCHAR(92) NULL,
            tabela_presencas VARCHAR(100) NULL,
            ativo TINYINT(1) DEFAULT 1,
            data_cadastro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unique_turma_contexto (contexto, dia_slug, turma_letra),
            INDEX idx_contexto (contexto),
            INDEX idx_ativo (ativo)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    ctqMigrarSchemaTurmasUnificadoCompat($conn, $tTurmas);


    $renomes = [
        ['domingo_a', 'crisma_domingo_a'],
        ['domingo_b', 'crisma_domingo_b'],
        ['terca', 'crisma_terca_a'],
        ['presencas_domingo_a', 'presencas_crisma_domingo_a'],
        ['presencas_domingo_b', 'presencas_crisma_domingo_b'],
        ['presencas_terca', 'presencas_crisma_terca_a']
    ];
    foreach ($renomes as $par) {
        [$antiga, $novaLogical] = $par;
        $nova = ctq_t($novaLogical);
        if (tabelaExiste($conn, $antiga) && !tabelaExiste($conn, $nova)) {
            $conn->exec("RENAME TABLE `{$antiga}` TO `{$nova}`");
        }
    }

    registrarTurmaDinamica($conn, 'crisma', 'Domingo', 'A', 'Domingo A');
    registrarTurmaDinamica($conn, 'crisma', 'Domingo', 'B', 'Domingo B');
    registrarTurmaDinamica($conn, 'crisma', 'Terça', 'A', 'Terça A');

    try {
        ctqExecutarMigracaoModuloUnificado($conn);
    } catch (Throwable $e) {
        error_log('ctqMigracao modelo unificado: ' . $e->getMessage());
    }

    try {
        ctqMarcarSchemaReady($conn);
    } catch (Throwable $e) {
        error_log('ctqMarcarSchemaReady: ' . $e->getMessage());
    }

    $ctqEnsuredThisRequest = true;
}

/**
 * Índices compostos para relatórios (turma_id + filtros). Idempotente.
 */
function ctqGarantirIndicesPerformanceModulo(PDO $conn): void {
    $tCQ = ctq_t('catequizandos');
    $tE = ctq_t('encontros');
    $tP = ctq_t('presencas');

    if (!tabelaExiste($conn, $tCQ) || !tabelaExiste($conn, $tE) || !tabelaExiste($conn, $tP)) {
        return;
    }

    $indexes = [
        [$tCQ, 'idx_cq_turma_ativo', '(turma_id, ativo)'],
        [$tCQ, 'idx_cq_turma_nome_ativo', '(turma_id, nome_completo, ativo)'],
        [$tE, 'idx_enc_turma_concl_temativo', '(turma_id, concluido, tem_encontro, ativo)'],
        [$tP, 'idx_pre_enc_presente', '(encontro_id, presente, catequizando_id)'],
        [$tP, 'idx_pre_cq_presente_enc', '(catequizando_id, presente, encontro_id)'],
    ];

    foreach ($indexes as [$tabela, $nome, $def]) {
        if (indiceExiste($conn, $tabela, $nome)) {
            continue;
        }
        try {
            $conn->exec("CREATE INDEX `{$nome}` ON `{$tabela}` {$def}");
        } catch (Throwable $e) {
            error_log("ctqGarantirIndicesPerformanceModulo({$nome}): " . $e->getMessage());
        }
    }
}

function ensureUsuariosPadrao(PDO $conn) {
    $hashAdminAntigo = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
    $hashGerenteAntigo = '$2y$10$5P8hCZWGKqK5hVT.lZKmZOXXMDSaGLqK6YbIvL5l3oG0F8pMPBqDC';
    $hashAdmin = '$2y$10$aHjLTzM5GZjpIOeLwRJb/.X9x1NthE39BS9agQv7qXCbatVRkykB.';
    $hashGerente = '$2y$10$BncnAsvWs6.aRPBHo2LiTOHclMU3vK2tnM6HphYnexS6FSbgb8GhC';

    $t = ctq_t('usuarios');
    $totalUsuarios = (int)$conn->query("SELECT COUNT(*) FROM `{$t}`")->fetchColumn();
    if ($totalUsuarios === 0) {
        $stmt = $conn->prepare("
            INSERT INTO `{$t}` (usuario, senha, nome_completo, email, tipo_usuario, area_acesso, ativo)
            VALUES (?, ?, ?, ?, ?, ?, 1)
        ");
        $stmt->execute(['admin', $hashAdmin, 'Administrador do Sistema', 'admin@catequistas.com', 'admin', 'geral']);
        $stmt->execute(['gerente', $hashGerente, 'Gerente da Pastoral', 'gerente@catequistas.com', 'gerente', 'crisma']);
        return;
    }

    $stmt = $conn->prepare("UPDATE `{$t}` SET senha = ? WHERE usuario = ? AND senha = ?");
    $stmt->execute([$hashAdmin, 'admin', $hashAdminAntigo]);
    $stmt->execute([$hashGerente, 'gerente', $hashGerenteAntigo]);
}

function buscarTurmaDinamica(PDO $conn, $contexto, $turma) {
    ensureSistemaDinamico($conn);
    $contexto = normalizarContexto($contexto);
    $turmaNormalizada = normalizeTurma($turma);
    $tTurmas = ctq_t('turmas_encontros');

    // Permite resolver turma tanto pelo slug antigo quanto pela tabela já prefixada ctq_
    $slugTabela = trim((string)$turma);
    $slugTabelaPref = '';
    if ($slugTabela !== '') {
        if (strpos($slugTabela, CTQ_TABLE_PREFIX) === 0) {
            $slugTabelaPref = $slugTabela;
        } elseif (preg_match('/^(crisma|catequese)_[a-z0-9_]+$/', $slugTabela)
            || preg_match('/^presencas_(crisma|catequese)_[a-z0-9_]+$/', $slugTabela)) {
            $slugTabelaPref = ctq_t($slugTabela);
        }
    }

    $stmt = $conn->prepare("
        SELECT *
        FROM `{$tTurmas}`
        WHERE contexto = ?
          AND ativo = 1
          AND (
            turma_label = ?
            OR CONCAT(dia_label, ' ', UPPER(turma_letra)) = ?
            OR tabela_encontros = ?
            OR (? <> '' AND tabela_encontros = ?)
          )
        LIMIT 1
    ");
    $stmt->execute([
        $contexto,
        $turmaNormalizada,
        $turmaNormalizada,
        $turma,
        $slugTabelaPref,
        $slugTabelaPref
    ]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        throw new Exception("Turma não encontrada: " . $turmaNormalizada);
    }
    $te = $row['tabela_encontros'] ?? '';
    $tp = $row['tabela_presencas'] ?? '';
    if ($te !== null && $te !== '') {
        validarNomeTabela($te);
    }
    if ($tp !== null && $tp !== '') {
        validarNomeTabela($tp);
    }
    return $row;
}

function listarTurmasDinamicas(PDO $conn, $contexto = null) {
    ensureSistemaDinamico($conn);
    $params = [];
    $where = "ativo = 1";
    if ($contexto !== null && $contexto !== 'geral') {
        $where .= " AND contexto = ?";
        $params[] = normalizarContexto($contexto);
    }
    $tTurmas = ctq_t('turmas_encontros');
    $stmt = $conn->prepare("SELECT * FROM `{$tTurmas}` WHERE {$where} ORDER BY contexto, dia_label, turma_letra");
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getTabelaEncontros($turma, PDO $conn = null, $contexto = 'crisma') {
    if ($conn) {
        buscarTurmaDinamica($conn, $contexto, $turma);
    } else {
        normalizeTurma($turma);
    }
    return ctq_t('encontros');
}

function getTabelaPresencas($turma, PDO $conn = null, $contexto = 'crisma') {
    if ($conn) {
        buscarTurmaDinamica($conn, $contexto, $turma);
    } else {
        normalizeTurma($turma);
    }
    return ctq_t('presencas');
}

/**
 * Chave estável esperada pelo JS (filtros dashboard / relatórios) para cada linha turmas_encontros.
 */
function ctqFrontendKeyTurma(array $t): string
{
    $ctx = $t['contexto'] ?? 'crisma';
    $diaSlug = strtolower(trim((string)($t['dia_slug'] ?? '')));
    $letra = strtolower(trim((string)($t['turma_letra'] ?? 'a')));
    if ($ctx === 'crisma' && $diaSlug === 'terca' && $letra === 'a') {
        return 'terca';
    }
    if ($ctx === 'crisma') {
        return "{$diaSlug}_{$letra}";
    }
    return 'catequese_' . $diaSlug . '_' . $letra;
}

function ctqTurmasMapFrontend(PDO $conn, ?string $contextoSomente = null): array {
    ensureSistemaDinamico($conn);
    $lista = listarTurmasDinamicas($conn, $contextoSomente);
    $tEnc = ctq_t('encontros');
    $tPre = ctq_t('presencas');
    $map = [];
    foreach ($lista as $t) {
        $ctx = $t['contexto'] ?? 'crisma';
        if ($contextoSomente !== null && normalizarContexto($contextoSomente) !== normalizarContexto($ctx)) {
            continue;
        }
        $k = ctqFrontendKeyTurma($t);
        $map[$k] = [
            'label' => $t['turma_label'] ?? '',
            'origem' => $k,
            'turma_id' => (int)($t['id'] ?? 0),
            'contexto' => $ctx,
            'encontros' => $tEnc,
            'presencas' => $tPre,
        ];
    }
    return $map;
}

function ctqTurmasCrismaMap(PDO $conn): array {
    return ctqTurmasMapFrontend($conn, 'crisma');
}

/**
 * Linhas de turmas_encontros indexadas por id (cache por requisição).
 */
function ctqTurmaRowPorId(PDO $conn, ?string $contexto = null): array
{
    static $cache = [];
    $ctxKey = $contexto === null ? '_all' : normalizarContexto($contexto);
    if (!isset($cache[$ctxKey])) {
        $lista = listarTurmasDinamicas($conn, $contexto);
        $byId = [];
        foreach ($lista as $row) {
            $id = (int)($row['id'] ?? 0);
            if ($id > 0) {
                $byId[$id] = $row;
            }
        }
        $cache[$ctxKey] = $byId;
    }
    return $cache[$ctxKey];
}

/**
 * Resolve uma turma pela chave do frontend (ctqFrontendKeyTurma) ou por rótulo/slug já aceito por buscarTurmaDinamica.
 */
function ctqResolverTurmaFrontend(PDO $conn, string $contexto, string $chaveOuLabel): array {
    ensureSistemaDinamico($conn);
    $contexto = normalizarContexto($contexto);
    $trim = trim((string)$chaveOuLabel);
    if ($trim === '') {
        throw new Exception('Turma não informada');
    }
    $map = ctqTurmasMapFrontend($conn, $contexto);
    if (isset($map[$trim])) {
        $tid = (int)$map[$trim]['turma_id'];
        $rows = ctqTurmaRowPorId($conn, $contexto);
        if ($tid > 0 && isset($rows[$tid])) {
            return $rows[$tid];
        }
    }

    return buscarTurmaDinamica($conn, $contexto, $trim);
}

function normalizeTurma($turma) {
    $turma = trim((string)$turma);
    $map = [
        'Domingo A' => 'Domingo A',
        'domingo_a' => 'Domingo A',
        'domingo a' => 'Domingo A',
        'crisma_domingo_a' => 'Domingo A',
        'ctq_crisma_domingo_a' => 'Domingo A',
        'Domingo B' => 'Domingo B',
        'domingo_b' => 'Domingo B',
        'domingo b' => 'Domingo B',
        'crisma_domingo_b' => 'Domingo B',
        'ctq_crisma_domingo_b' => 'Domingo B',
        'Terça' => 'Terça A',
        'Terça A' => 'Terça A',
        'terca' => 'Terça A',
        'terça' => 'Terça A',
        'Terça-feira' => 'Terça A',
        'terça-feira' => 'Terça A',
        'crisma_terca_a' => 'Terça A',
        'ctq_crisma_terca_a' => 'Terça A'
    ];
    return $map[$turma] ?? $turma;
}
