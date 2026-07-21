<?php
/**
 * Migração única legado → catequizandos / encontros / presencas unificadas.
 * Deve ser carregado apenas depois de database_helper.php (funções ctq_* disponíveis).
 */

function ctqMigracaoModuloUnificadoAplicada(PDO $conn): bool
{
    $m = ctq_t('schema_migrations');
    if (!tabelaExiste($conn, $m)) {
        return false;
    }
    $st = $conn->prepare("SELECT 1 FROM `{$m}` WHERE migration_id = 'modelo_unificado_v1' LIMIT 1");
    $st->execute();
    return (bool)$st->fetchColumn();
}

function ctqMarcarMigracaoModuloUnificado(PDO $conn): void
{
    $m = ctq_t('schema_migrations');
    $conn->exec("CREATE TABLE IF NOT EXISTS `{$m}` (
        migration_id VARCHAR(80) NOT NULL PRIMARY KEY,
        applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $stmt = $conn->prepare("INSERT IGNORE INTO `{$m}` (migration_id) VALUES ('modelo_unificado_v1')");
    $stmt->execute();
}

function ctqSchemaReadyAplicada(PDO $conn): bool
{
    $m = ctq_t('schema_migrations');
    if (!tabelaExiste($conn, $m)) {
        return false;
    }
    $st = $conn->prepare("SELECT 1 FROM `{$m}` WHERE migration_id = 'schema_ready_v1' LIMIT 1");
    $st->execute();
    return (bool) $st->fetchColumn();
}

function ctqMarcarSchemaReady(PDO $conn): void
{
    ctqMarcarMigracaoModuloUnificado($conn);
    $m = ctq_t('schema_migrations');
    $stmt = $conn->prepare("INSERT IGNORE INTO `{$m}` (migration_id) VALUES ('schema_ready_v1')");
    $stmt->execute();
}

/**
 * Instalação estável: migração unificada aplicada, flag schema_ready e tabelas core existentes.
 */
function ctqSchemaInstalacaoPronta(PDO $conn): bool
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    if (!ctqMigracaoModuloUnificadoAplicada($conn) || !ctqSchemaReadyAplicada($conn)) {
        $cache = false;
        return false;
    }

    foreach ([
        ctq_t('usuarios'),
        ctq_t('permissoes_usuarios'),
        ctq_t('turmas_encontros'),
        ctq_t('catequizandos'),
        ctq_t('encontros'),
        ctq_t('presencas'),
    ] as $tabela) {
        if (!tabelaExiste($conn, $tabela)) {
            $cache = false;
            return false;
        }
    }

    $cache = true;
    return true;
}

function ctqColunasAlunoMigracao(PDO $conn, string $tOrigem): array
{
    $baseline = [
        'nome_completo', 'telefone', 'email', 'data_nascimento', 'endereco',
        'nome_pai', 'nome_mae', 'padrinho', 'madrinha', 'observacoes', 'foto',
        'telefone_crismando', 'telefone_responsavel', 'idade',
        'tem_foto', 'whatsapp_crismando', 'whatsapp_responsavel', 'turma',
        'add_grupo_wpp_crismando', 'add_grupo_wpp_responsavel',
        'rg_crismando', 'rg_pais', 'comp_endereco', 'cert_batismo', 'cert_primeira_comunhao',
        'taxa', 'valor_taxa', 'taxa_paga', 'padrinho_madrinha', 'rg_padrinho_madrinha',
        'comp_residencia_padrinho_madrinha', 'cert_crisma_padrinho_madrinha',
        'certidao_crisma', 'ativo', 'data_cadastro', 'data_atualizacao',
    ];
    $out = [];
    foreach ($baseline as $c) {
        if (colunaExiste($conn, $tOrigem, $c)) {
            $out[] = $c;
        }
    }
    return $out;
}

function ctqCadastroNomeTurmaBateTurmaRow(array $pessoaRow, array $turmaRow): bool
{
    try {
        $cTur = trim((string)($pessoaRow['turma'] ?? ''));
        if ($cTur === '') {
            return false;
        }
        return normalizeTurma($cTur) === normalizeTurma($turmaRow['turma_label'] ?? '');
    } catch (Throwable $e) {
        return false;
    }
}

function ctqExecutarMigracaoModuloUnificado(PDO $conn): void
{
    if (ctqMigracaoModuloUnificadoAplicada($conn)) {
        return;
    }

    $tCQ = ctq_t('catequizandos');
    $tE = ctq_t('encontros');
    $tP = ctq_t('presencas');
    $tCrism = ctq_t('crismandos');
    $tCat = ctq_t('catequisandos');
    $tTurmas = ctq_t('turmas_encontros');

    $nCQ = (int)$conn->query("SELECT COUNT(*) FROM `{$tCQ}`")->fetchColumn();
    if ($nCQ > 0) {
        ctqMarcarMigracaoModuloUnificado($conn);
        return;
    }

    $nLeg = (int)$conn->query("SELECT COUNT(*) FROM `{$tCrism}`")->fetchColumn()
        + (int)$conn->query("SELECT COUNT(*) FROM `{$tCat}`")->fetchColumn();

    $stmtTur = $conn->query("SELECT * FROM `{$tTurmas}` WHERE ativo = 1 ORDER BY contexto, id");
    $turmas = $stmtTur->fetchAll(PDO::FETCH_ASSOC);
    $temLegacyDinamico = false;
    foreach ($turmas as $row) {
        $te = $row['tabela_encontros'] ?? '';
        if ($te !== '' && $te !== null && tabelaExiste($conn, $te)) {
            $c = (int)$conn->query("SELECT COUNT(*) FROM `{$te}`")->fetchColumn();
            if ($c > 0) {
                $temLegacyDinamico = true;
                break;
            }
        }
    }

    if ($nLeg === 0 && !$temLegacyDinamico) {
        ctqMarcarMigracaoModuloUnificado($conn);
        return;
    }

    $primeiraTurmaCrisma = null;
    foreach ($turmas as $tr) {
        if (($tr['contexto'] ?? '') === 'crisma') {
            $primeiraTurmaCrisma = (int)$tr['id'];
            break;
        }
    }
    if ($primeiraTurmaCrisma === null && isset($turmas[0])) {
        $primeiraTurmaCrisma = (int)$turmas[0]['id'];
    }

    $conn->exec('SET FOREIGN_KEY_CHECKS=0');
    $conn->beginTransaction();

    try {
        $mapCatOldToNew = [];

        foreach ($turmas as $turma) {
            $tid = (int)$turma['id'];
            $ctx = $turma['contexto'];

            if ($ctx === 'crisma') {
                $cols = ctqColunasAlunoMigracao($conn, $tCrism);
                if (!$cols) {
                    continue;
                }
                $sel = '`' . implode('`,`', $cols) . '`';
                $stmt = $conn->query("SELECT id, {$sel} FROM `{$tCrism}`");
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    if (!ctqCadastroNomeTurmaBateTurmaRow($row, $turma)) {
                        continue;
                    }
                    $fields = '`id`, `turma_id`, `' . implode('`,`', $cols) . '`';
                    $ph = implode(',', array_fill(0, count($cols) + 2, '?'));
                    $vals = array_merge([(int)$row['id'], $tid], array_map(function ($c) use ($row) {
                        return $row[$c];
                    }, $cols));
                    $ins = $conn->prepare("INSERT IGNORE INTO `{$tCQ}` ({$fields}) VALUES ({$ph})");
                    try {
                        $ins->execute($vals);
                    } catch (Throwable $e) {
                        error_log('ctq mig crisma linha id ' . ($row['id'] ?? '?') . ': ' . $e->getMessage());
                    }
                }
            } elseif ($ctx === 'catequese') {
                $cols = ctqColunasAlunoMigracao($conn, $tCat);
                if (!$cols) {
                    continue;
                }
                $sel = '`' . implode('`,`', $cols) . '`';
                $stmt = $conn->query("SELECT id, {$sel} FROM `{$tCat}`");
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    if (!ctqCadastroNomeTurmaBateTurmaRow($row, $turma)) {
                        continue;
                    }
                    $oldId = (int)$row['id'];
                    $fields = '`turma_id`, `' . implode('`,`', $cols) . '`';
                    $ph = implode(',', array_fill(0, count($cols) + 1, '?'));
                    $vals = array_merge([$tid], array_map(function ($c) use ($row) {
                        return $row[$c];
                    }, $cols));
                    $ins = $conn->prepare("INSERT INTO `{$tCQ}` ({$fields}) VALUES ({$ph})");
                    $ins->execute($vals);
                    $mapCatOldToNew[$oldId] = (int)$conn->lastInsertId();
                }
            }
        }

        if ($primeiraTurmaCrisma !== null) {
            $cols = ctqColunasAlunoMigracao($conn, $tCrism);
            if ($cols) {
                $sel = '`' . implode('`,`', $cols) . '`';
                $stmt = $conn->query("SELECT id, {$sel} FROM `{$tCrism}`");
                $fields = '`id`, `turma_id`, `' . implode('`,`', $cols) . '`';
                $ph = implode(',', array_fill(0, count($cols) + 2, '?'));
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $exists = $conn->prepare("SELECT 1 FROM `{$tCQ}` WHERE id = ? LIMIT 1");
                    $exists->execute([(int)$row['id']]);
                    if ($exists->fetchColumn()) {
                        continue;
                    }
                    $tid = $primeiraTurmaCrisma;
                    $vals = array_merge([(int)$row['id'], $tid], array_map(function ($c) use ($row) {
                        return $row[$c];
                    }, $cols));
                    $ins = $conn->prepare("INSERT INTO `{$tCQ}` ({$fields}) VALUES ({$ph})");
                    try {
                        $ins->execute($vals);
                    } catch (Throwable $e) {
                        error_log('ctq mig crisma fallback id ' . ($row['id'] ?? '?') . ': ' . $e->getMessage());
                    }
                }
            }
        }

        $mapEnc = [];

        foreach ($turmas as $turma) {
            $tid = (int)$turma['id'];
            $tabEnc = trim((string)($turma['tabela_encontros'] ?? ''));
            if ($tabEnc === '' || !tabelaExiste($conn, $tabEnc) || !colunaExiste($conn, $tabEnc, 'encontro_id')) {
                continue;
            }
            $st = $conn->query("SELECT * FROM `{$tabEnc}` ORDER BY encontro_id");
            while ($eRow = $st->fetch(PDO::FETCH_ASSOC)) {
                $oid = (int)$eRow['encontro_id'];
                $ins = $conn->prepare("
                    INSERT INTO `{$tE}` (turma_id, data_encontro, tema_completo, catequistas, cores_catequistas,
                      tem_encontro, observacoes_encontro, concluido, ativo, data_cadastro, data_atualizacao)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?)
                ");
                $ins->execute([
                    $tid,
                    $eRow['data_encontro'],
                    $eRow['tema_completo'] ?? null,
                    $eRow['catequistas'] ?? null,
                    $eRow['cores_catequistas'] ?? null,
                    (int)($eRow['tem_encontro'] ?? 1),
                    $eRow['observacoes_encontro'] ?? null,
                    (int)($eRow['concluido'] ?? 0),
                    (int)($eRow['ativo'] ?? 1),
                    $eRow['data_cadastro'] ?? date('Y-m-d H:i:s'),
                    $eRow['data_atualizacao'] ?? date('Y-m-d H:i:s'),
                ]);
                $nid = (int)$conn->lastInsertId();
                if (!isset($mapEnc[$tid])) {
                    $mapEnc[$tid] = [];
                }
                $mapEnc[$tid][$oid] = $nid;
            }
        }

        foreach ($turmas as $turma) {
            $tid = (int)$turma['id'];
            $ctx = $turma['contexto'];
            $tabPr = trim((string)($turma['tabela_presencas'] ?? ''));
            if ($tabPr === '' || !tabelaExiste($conn, $tabPr)) {
                continue;
            }
            if (!colunaExiste($conn, $tabPr, 'crismando_id') || !colunaExiste($conn, $tabPr, 'encontro_id')) {
                continue;
            }
            $st = $conn->query("SELECT * FROM `{$tabPr}`");
            while ($pr = $st->fetch(PDO::FETCH_ASSOC)) {
                $oldE = (int)$pr['encontro_id'];
                $nidE = $mapEnc[$tid][$oldE] ?? null;
                if (!$nidE) {
                    continue;
                }
                $oldCris = (int)$pr['crismando_id'];
                $nidC = $oldCris;
                if ($ctx === 'catequese') {
                    $nidC = $mapCatOldToNew[$oldCris] ?? null;
                    if (!$nidC) {
                        continue;
                    }
                } else {
                    $chk = $conn->prepare("SELECT 1 FROM `{$tCQ}` WHERE id = ? AND turma_id = ? LIMIT 1");
                    $chk->execute([$oldCris, $tid]);
                    if (!$chk->fetchColumn()) {
                        continue;
                    }
                }
                $ins = $conn->prepare("
                    INSERT IGNORE INTO `{$tP}`
                    (catequizando_id, encontro_id, presente, justificativa, observacao, data_registro, usuario_registro_id)
                    VALUES (?,?,?,?,?,?,?)
                ");
                $ins->execute([
                    $nidC,
                    $nidE,
                    (int)($pr['presente'] ?? 0),
                    $pr['justificativa'] ?? null,
                    $pr['observacao'] ?? null,
                    $pr['data_registro'] ?? date('Y-m-d H:i:s'),
                    isset($pr['usuario_registro_id']) ? $pr['usuario_registro_id'] : null,
                ]);
            }
        }

        $mx = (int)$conn->query("SELECT COALESCE(MAX(id),0) FROM `{$tCQ}`")->fetchColumn();
        if ($mx > 0) {
            $conn->exec("ALTER TABLE `{$tCQ}` AUTO_INCREMENT = " . ($mx + 1));
        }

        if ($nLeg > 0 || $temLegacyDinamico) {
            $conn->exec("UPDATE `{$tTurmas}` SET tabela_encontros = NULL, tabela_presencas = NULL");
        }

        $conn->commit();
        ctqMarcarMigracaoModuloUnificado($conn);
    } catch (Throwable $e) {
        $conn->rollBack();
        throw $e;
    } finally {
        $conn->exec('SET FOREIGN_KEY_CHECKS=1');
    }
}
