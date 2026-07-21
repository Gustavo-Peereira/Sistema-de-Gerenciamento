<?php
/**
 * Notas fiscais e envio de arquivos salvos sob modules/secretaria/uploads/.
 */

function secretaria_send_uploaded_file(string $moduleRoot, string $relativePath, string $downloadName, string $mime): void {
    $moduleRoot = realpath($moduleRoot);
    if ($moduleRoot === false) {
        http_response_code(500);
        exit('Configuração inválida.');
    }
    $rel = str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
    $path = realpath($moduleRoot . DIRECTORY_SEPARATOR . $rel);
    if (!$path || strpos($path, $moduleRoot) !== 0 || !is_file($path)) {
        http_response_code(404);
        exit('Arquivo não encontrado.');
    }
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . (string)filesize($path));
    header('Content-Disposition: inline; filename="' . basename($downloadName) . '"');
    readfile($path);
    exit;
}

function secretaria_notas_listar(PDO $pdo, array $filters, bool $useLimit = true): array {
    $where = ['1=1'];
    $params = [];
    if (!empty($filters['mes']) && !empty($filters['ano'])) {
        [$ini, $fim] = secretaria_intervalo_mes_ano((int)$filters['mes'], (int)$filters['ano']);
        $where[] = 'data >= ? AND data <= ?';
        $params[] = $ini;
        $params[] = $fim;
    }
    if (!empty($filters['status'])) {
        $where[] = 'status = ?';
        $params[] = $filters['status'];
    }
    if (!empty($filters['fornecedor'])) {
        $where[] = 'fornecedor LIKE ?';
        $params[] = '%' . $filters['fornecedor'] . '%';
    }
    $limitSql = $useLimit ? ' LIMIT 300' : '';
    $stmt = $pdo->prepare('SELECT * FROM secretaria_notas_fiscais WHERE ' . implode(' AND ', $where) . ' ORDER BY data DESC, hora DESC, id DESC' . $limitSql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Notas com status "Não entregue", tratado aqui como "não paga" (não há controle de pagamento
 * próprio para notas fiscais). Independe do filtro de mês/ano da aba, ordenada da mais antiga
 * para a mais recente (mais tempo pendente primeiro).
 */
function secretaria_notas_nao_entregues(PDO $pdo, array $filters = []): array {
    $where = ["status = 'Não entregue'"];
    $params = [];
    if (!empty($filters['fornecedor'])) {
        $where[] = 'fornecedor LIKE ?';
        $params[] = '%' . $filters['fornecedor'] . '%';
    }
    $stmt = $pdo->prepare('
        SELECT * FROM secretaria_notas_fiscais
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY data ASC, hora ASC
        LIMIT 500
    ');
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $hoje = date('Y-m-d');
    foreach ($rows as &$row) {
        $row['dias_pendente'] = max(0, (int)round((strtotime($hoje) - strtotime($row['data'])) / 86400));
    }
    return $rows;
}

function secretaria_nota_salvar(PDO $pdo, array $data, ?array $foto = null): array {
    $errors = [];
    foreach (['data', 'hora', 'quem_fez_compra', 'fornecedor', 'valor'] as $field) {
        if (empty($data[$field])) {
            $errors[$field] = 'Campo obrigatório.';
        }
    }
    $status = $data['status'] ?? (!empty($data['entregue']) ? 'Entregue' : 'Não entregue');
    if (!in_array($status, secretaria_nota_statuses(), true)) {
        $errors['status'] = 'Status inválido.';
    }
    if ($errors) {
        Response::validation($errors);
    }

    $id = (int)($data['id'] ?? 0);
    if ($id <= 0 && (!$foto || ($foto['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK)) {
        $errors['foto'] = 'A foto da nota fiscal é obrigatória.';
    }
    if ($id > 0 && (!$foto || ($foto['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK)) {
        $stmt = $pdo->prepare("SELECT foto FROM secretaria_notas_fiscais WHERE id = ?");
        $stmt->execute([$id]);
        if (!$stmt->fetchColumn()) {
            $errors['foto'] = 'A foto da nota fiscal é obrigatória.';
        }
    }
    if ($errors) {
        Response::validation($errors);
    }

    $payload = [
        $data['data'],
        $data['hora'],
        $status === 'Entregue' ? 1 : 0,
        $status,
        $data['quem_fez_compra'],
        $data['quem_entregou'] ?? null,
        $data['fornecedor'],
        (float)str_replace(',', '.', (string)$data['valor']),
        $data['descricao'] ?? null,
        $data['observacao'] ?? null,
        secretaria_current_user_id()
    ];
    $pdo->beginTransaction();
    try {
        if ($id > 0) {
            $stmt = $pdo->prepare("
                UPDATE secretaria_notas_fiscais
                SET data=?, hora=?, entregue=?, status=?, quem_fez_compra=?, quem_entregou=?, fornecedor=?, valor=?, descricao=?, observacao=?, atualizado_por=?
                WHERE id=?
            ");
            $stmt->execute([...$payload, $id]);
            SecretariaAudit::log($pdo, 'nota_fiscal', $id, 'alterou nota fiscal', 'Atualizou nota fiscal.');
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO secretaria_notas_fiscais
                (data, hora, entregue, status, quem_fez_compra, quem_entregou, fornecedor, valor, descricao, observacao, criado_por, atualizado_por)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([...$payload, secretaria_current_user_id()]);
            $id = (int)$pdo->lastInsertId();
            SecretariaAudit::log($pdo, 'nota_fiscal', $id, 'cadastrou nota fiscal', 'Cadastrou nota fiscal.');
        }
        if ($foto && ($foto['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            secretaria_nota_salvar_foto($pdo, $id, $foto);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return ['id' => $id];
}

function secretaria_nota_upload_foto(PDO $pdo): array {
    $notaId = (int)($_POST['nota_id'] ?? 0);
    if ($notaId <= 0 || empty($_FILES['foto'])) {
        Response::validation(['foto' => 'Informe a nota fiscal e a foto.']);
    }
    return secretaria_nota_salvar_foto($pdo, $notaId, $_FILES['foto']);
}

function secretaria_nota_salvar_foto(PDO $pdo, int $notaId, array $foto): array {
    $stmt = $pdo->prepare("SELECT id FROM secretaria_notas_fiscais WHERE id = ?");
    $stmt->execute([$notaId]);
    if (!$stmt->fetchColumn()) {
        throw new Exception('Nota fiscal não encontrada.');
    }
    $upload = SecretariaUpload::saveNotaFoto($foto);
    $stmt = $pdo->prepare("
        UPDATE secretaria_notas_fiscais
        SET foto = ?, foto_nome_original = ?, foto_tipo = ?, foto_tamanho = ?, atualizado_por = ?
        WHERE id = ?
    ");
    $stmt->execute([
        $upload['caminho_arquivo'],
        $upload['nome_original'],
        $upload['tipo_arquivo'],
        $upload['tamanho'],
        secretaria_current_user_id(),
        $notaId
    ]);
    SecretariaAudit::log($pdo, 'nota_fiscal', $notaId, 'anexou foto', 'Anexou foto da nota fiscal.');
    return $upload;
}

function secretaria_nota_download(PDO $pdo, int $id): void {
    $stmt = $pdo->prepare("SELECT foto, foto_nome_original, foto_tipo FROM secretaria_notas_fiscais WHERE id = ?");
    $stmt->execute([$id]);
    $nota = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$nota || empty($nota['foto'])) {
        http_response_code(404);
        exit('Foto não encontrada.');
    }
    $root = realpath(__DIR__ . '/..');
    if ($root === false) {
        http_response_code(500);
        exit('Configuração inválida.');
    }
    secretaria_send_uploaded_file($root, $nota['foto'], $nota['foto_nome_original'] ?: 'nota_fiscal.jpg', $nota['foto_tipo'] ?: 'image/jpeg');
}

function secretaria_notas_dashboard(PDO $pdo, array $filters): array {
    $mes = (int)($filters['mes'] ?? date('m'));
    $ano = (int)($filters['ano'] ?? date('Y'));
    [$ini, $fim] = secretaria_intervalo_mes_ano($mes, $ano);
    $stmt = $pdo->prepare("
        SELECT COUNT(*) total, COALESCE(SUM(valor), 0) valor_total,
            SUM(status = 'Entregue') entregues,
            SUM(status = 'Não entregue') nao_entregues
        FROM secretaria_notas_fiscais
        WHERE data >= ? AND data <= ?
    ");
    $stmt->execute([$ini, $fim]);
    $resumo = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    $iniMensal = date('Y-m-d', strtotime('-11 months', strtotime(date('Y-m-01'))));
    $stmtMensal = $pdo->prepare("
        SELECT DATE_FORMAT(data, '%Y-%m') mes, COUNT(*) total, COALESCE(SUM(valor), 0) valor
        FROM secretaria_notas_fiscais
        WHERE data >= ?
        GROUP BY DATE_FORMAT(data, '%Y-%m')
        ORDER BY mes DESC
        LIMIT 12
    ");
    $stmtMensal->execute([$iniMensal]);
    $mensal = $stmtMensal->fetchAll(PDO::FETCH_ASSOC);
    return ['resumo' => $resumo, 'mensal' => array_reverse($mensal)];
}

function secretaria_notas_exportar(PDO $pdo, array $filters): void {
    $rows = array_map(function ($n) {
        return [$n['data'], $n['hora'], $n['status'], $n['quem_fez_compra'], $n['quem_entregou'], $n['fornecedor'], number_format((float)$n['valor'], 2, ',', '.'), $n['descricao']];
    }, secretaria_notas_listar($pdo, $filters, false));
    CsvExporter::output('notas_fiscais.csv', ['Data', 'Hora', 'Status', 'Quem fez compra', 'Quem entregou', 'Fornecedor', 'Valor', 'Descrição'], $rows);
}
