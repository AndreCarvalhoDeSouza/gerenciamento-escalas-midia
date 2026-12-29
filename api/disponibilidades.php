<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

$usuario = exigirAutenticacao(['ADMINISTRADOR', 'LIDERANCA']);
$pdo = getConexao();
$metodo = $_SERVER['REQUEST_METHOD'];

$mapaDiasSemana = [
    'seg' => 1, 'ter' => 2, 'qua' => 3, 'qui' => 4,
    'sex' => 5, 'sab' => 6, 'dom' => 7
];

$nomesDias = [
    1 => 'Segunda-feira', 2 => 'Terça-feira', 3 => 'Quarta-feira',
    4 => 'Quinta-feira', 5 => 'Sexta-feira', 6 => 'Sábado', 7 => 'Domingo'
];

try {
    if ($metodo === 'GET') {
        $sqlPontual = "
            SELECT 
                dp.disponibilidade_pontual_id AS id,
                'Pontual' AS tipo,
                u.usuario_id,
                u.usuario_nome_completo,
                dp.disponibilidade_data AS data_especifica,
                NULL AS dia_semana,
                NULL AS turno,
                dp.disponibilidade_status AS status,
                dp.disponibilidade_observacao AS observacao
            FROM DISPONIBILIDADE_PONTUAL dp
            JOIN USUARIO u ON u.usuario_id = dp.usuario_id
        ";

        $sqlRecorrente = "
            SELECT 
                dr.disponibilidade_recorrente_id AS id,
                'Recorrente' AS tipo,
                u.usuario_id,
                u.usuario_nome_completo,
                NULL AS data_especifica,
                dr.dia_semana,
                dr.turno,
                dr.disponibilidade_status AS status,
                dr.disponibilidade_observacao AS observacao
            FROM DISPONIBILIDADE_RECORRENTE dr
            JOIN USUARIO u ON u.usuario_id = dr.usuario_id
        ";

        $pontuais    = $pdo->query($sqlPontual)->fetchAll();
        $recorrentes = $pdo->query($sqlRecorrente)->fetchAll();

        foreach ($recorrentes as &$r) {
            $r['dia_semana_nome'] = $nomesDias[(int)$r['dia_semana']] ?? '';
        }
        unset($r);

        $todas = array_merge($pontuais, $recorrentes);
        usort($todas, function ($a, $b) {
            $cmpTipo = strcmp($a['tipo'], $b['tipo']);
            if ($cmpTipo !== 0) {
                return $cmpTipo;
            }
            return (int)$a['id'] <=> (int)$b['id'];
        });
        responderJson(['sucesso' => true, 'dados' => $todas]);
    }
	
    if ($metodo === 'POST') {
        if ($usuario['perfil'] !== 'ADMINISTRADOR') {
            responderJson(['sucesso' => false, 'mensagem' => 'Apenas administradores podem cadastrar ou remover disponibilidades.'], 403);
        }

        $input = lerJsonRequisicao();
        $acao = $input['acao'] ?? '';

        if ($acao === 'criar') {
            $usuarioRecebido = $input['usuarioDisponibilidade'] ?? null;

            if (!validarIdPositivo($usuarioRecebido)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Identificador de usuário inválido.'], 400);
            }

            $usuarioId = (int)$usuarioRecebido;
            $status = strtoupper(trim($input['statusDisponibilidade'] ?? 'DISPONIVEL'));
            $tipo = trim($input['tipoDisponibilidade'] ?? '');
            
            if (!in_array($tipo, ['Pontual', 'Recorrente'], true)) {
                responderJson([ 'sucesso' => false, 'mensagem' => 'Tipo de disponibilidade inválido.'], 400);
            }
            
            $observacao = $input['observacoesDisponibilidade'] ?? '';

            if (!validarObservacao($observacao)) {
                responderJson(['sucesso' => false, 'mensagem' => 'A observação deve possuir no máximo 255 caracteres.'], 400);
            }

            $observacao = trim($observacao);
            $obsFinal = $observacao !== '' ? $observacao : null;

            if (!in_array($status, ['DISPONIVEL', 'INDISPONIVEL'], true)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Selecione um status válido.'], 400);
            }

            $stmtUser = $pdo->prepare("SELECT usuario_nome_completo, usuario_status FROM USUARIO WHERE usuario_id = :id");
            $stmtUser->execute([':id' => $usuarioId]);
            $user = $stmtUser->fetch();

            if (!$user || (int)$user['usuario_status'] !== 1) {
                responderJson(['sucesso' => false, 'mensagem' => 'Usuário inválido ou inativo.'], 400);
            }

            if ($tipo === 'Pontual') {
                $dataPontual = trim($input['dataPontual'] ?? '');

                $dataValida = DateTime::createFromFormat('!Y-m-d', $dataPontual);

                if (!$dataValida || $dataValida->format('Y-m-d') !== $dataPontual
                ) {
                    responderJson(['sucesso' => false, 'mensagem' => 'Informe uma data válida.'], 400);
                }

                $stmtUpsert = $pdo->prepare("
                    INSERT INTO DISPONIBILIDADE_PONTUAL (usuario_id, disponibilidade_data, disponibilidade_status, disponibilidade_observacao)
                    VALUES (:uid, :data, :status, :obs)
                    ON DUPLICATE KEY UPDATE
                        disponibilidade_status = VALUES(disponibilidade_status),
                        disponibilidade_observacao = VALUES(disponibilidade_observacao)
                ");
                $stmtUpsert->execute([
                    ':uid'    => $usuarioId,
                    ':data'   => $dataPontual,
                    ':status' => $status,
                    ':obs'    => $obsFinal
                ]);

                registrarLog($pdo, $usuario['id'], 'SALVAR_DISP_PONTUAL', 'DISPONIBILIDADE_PONTUAL', $usuarioId, "Registrou disponibilidade pontual ({$status}) para '{$user['usuario_nome_completo']}' em {$dataPontual}.");
                responderJson(['sucesso' => true, 'mensagem' => 'Disponibilidade pontual salva com sucesso!']);
            }

            if ($tipo === 'Recorrente') {
                $recorrencia = $input['recorrencia'] ?? [];
                if (!is_array($recorrencia) || count($recorrencia) === 0) {
                    responderJson(['sucesso' => false, 'mensagem' => 'Selecione ao menos um dia e turno na grade recorrente.'], 400);
                }

                $pdo->beginTransaction();

                $stmtUpsert = $pdo->prepare("
                    INSERT INTO DISPONIBILIDADE_RECORRENTE (usuario_id, dia_semana, turno, disponibilidade_status, disponibilidade_observacao)
                    VALUES (:uid, :dia, :turno, :status, :obs)
                    ON DUPLICATE KEY UPDATE
                        disponibilidade_status = VALUES(disponibilidade_status),
                        disponibilidade_observacao = VALUES(disponibilidade_observacao)
                ");

                $turnosPermitidos = ['MANHA', 'TARDE', 'NOITE'];

                $totalInseridos = 0;
                $paresProcessados = [];

                foreach ($recorrencia as $siglaDia => $turnos) {

                    if (!is_string($siglaDia) || !isset($mapaDiasSemana[$siglaDia]) || !is_array($turnos) || count($turnos) === 0) {
                        $pdo->rollBack();

                        responderJson(['sucesso' => false, 'mensagem' => 'A grade recorrente contém um dia ou turno inválido.'], 400);
                    }

                    $diaNum = $mapaDiasSemana[$siglaDia];

                    foreach ($turnos as $turnoRaw) {

                        if (!is_string($turnoRaw) || !in_array($turnoRaw, $turnosPermitidos, true)) {
                            $pdo->rollBack();

                            responderJson(['sucesso' => false, 'mensagem' => 'Foi informado um turno inválido.'], 400);
                        }

                        $chave = $diaNum . '-' . $turnoRaw;

                        if (isset($paresProcessados[$chave])) {
                            $pdo->rollBack();

                            responderJson(['sucesso' => false, 'mensagem' => 'A grade contém dias e turnos duplicados.'], 400);
                        }

                        $paresProcessados[$chave] = true;

                        $stmtUpsert->execute([
                            ':uid' => $usuarioId,
                            ':dia' => $diaNum,
                            ':turno' => $turnoRaw,
                            ':status' => $status,
                            ':obs' => $obsFinal
                        ]);

                        $totalInseridos++;
                    }
                }

                if ($totalInseridos === 0) {
                    $pdo->rollBack();
                    responderJson(['sucesso' => false, 'mensagem' => 'Nenhum turno válido foi selecionado.'], 400);
                }

                registrarLog($pdo, $usuario['id'], 'SALVAR_DISP_RECORRENTE', 'DISPONIBILIDADE_RECORRENTE', $usuarioId, "Registrou {$totalInseridos} regra(s) de disponibilidade recorrente ({$status}) para '{$user['usuario_nome_completo']}'.");
                $pdo->commit();

                responderJson(['sucesso' => true, 'mensagem' => "{$totalInseridos} disponibilidade(s) recorrente(s) salva(s) com sucesso!"]);
            }

            responderJson(['sucesso' => false, 'mensagem' => 'Tipo de disponibilidade inválido.'], 400);
        }

        if ($acao === 'editar') {
            $idRecebido = $input['id'] ?? null;

            if (!validarIdPositivo($idRecebido)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Identificador de disponibilidade inválido.'], 400);
            }

            $id = (int)$idRecebido;

            $tipo = $input['tipo'] ?? null;

            if (!is_string($tipo) || !in_array($tipo, ['Pontual', 'Recorrente'], true)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Tipo de disponibilidade inválido.'], 400);
            }
            
            $status = strtoupper(trim($input['status'] ?? ''));

            if (!in_array($status, ['DISPONIVEL', 'INDISPONIVEL'], true)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Informe uma situação válida.'], 400);
            }
            
            $observacao = $input['observacao'] ?? '';

            if (!validarObservacao($observacao)) {
                responderJson(['sucesso' => false, 'mensagem' => 'A observação deve possuir no máximo 255 caracteres.'], 400);
            }

            $observacao = trim($observacao);
            $observacao = $observacao !== '' ? $observacao : null;

            if ($tipo === 'Pontual') {
                $data = trim($input['data'] ?? '');

                $dataValida = DateTime::createFromFormat('!Y-m-d', $data);

                if (!$dataValida || $dataValida->format('Y-m-d') !== $data) {
                    responderJson(['sucesso' => false, 'mensagem' => 'Informe uma data válida.'], 400);
                }

                $stmt = $pdo->prepare("
                    SELECT usuario_id
                    FROM DISPONIBILIDADE_PONTUAL
                    WHERE disponibilidade_pontual_id = :id
                ");
                $stmt->execute([':id' => $id]);
                $registro = $stmt->fetch();

                if (!$registro) {
                    responderJson(['sucesso' => false, 'mensagem' => 'Disponibilidade não encontrada.'], 404);
                }

                $stmt = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM DISPONIBILIDADE_PONTUAL
                    WHERE usuario_id = :usuario
                    AND disponibilidade_data = :data
                    AND disponibilidade_pontual_id <> :id
                ");
                $stmt->execute([
                    ':usuario' => $registro['usuario_id'],
                    ':data' => $data,
                    ':id' => $id
                ]);

                if ((int)$stmt->fetchColumn() > 0) {
                    responderJson(['sucesso' => false, 'mensagem' => 'Já existe uma disponibilidade pontual para esse usuário nessa data.'], 409);
                }

            $stmt = $pdo->prepare("
                    UPDATE DISPONIBILIDADE_PONTUAL
                    SET disponibilidade_data = :data,
                        disponibilidade_status = :status,
                        disponibilidade_observacao = :observacao
                    WHERE disponibilidade_pontual_id = :id
                ");

                $stmt->execute([
                    ':data' => $data,
                    ':status' => $status,
                    ':observacao' => $observacao,
                    ':id' => $id
                ]);

                registrarLog($pdo, $usuario['id'], 'EDITAR_DISP_PONTUAL', 'DISPONIBILIDADE_PONTUAL', $id, 
                "Alterou a data da disponibilidade pontual #{$id} para {$data} e situação para {$status}.");

                responderJson(['sucesso' => true, 'mensagem' => 'Data da disponibilidade pontual alterada com sucesso!']);
            }

            if ($tipo === 'Recorrente') {
                $dia = (int)($input['dia_semana'] ?? 0);
                $turno = strtoupper(trim($input['turno'] ?? ''));

                if ($dia < 1 || $dia > 7 || !in_array($turno, ['MANHA', 'TARDE', 'NOITE'], true)) {
                    responderJson(['sucesso' => false, 'mensagem' => 'Informe um dia da semana e turno válidos.'], 400);
                }

                $stmt = $pdo->prepare("
                    SELECT usuario_id
                    FROM DISPONIBILIDADE_RECORRENTE
                    WHERE disponibilidade_recorrente_id = :id
                ");
                $stmt->execute([':id' => $id]);
                $registro = $stmt->fetch();

                if (!$registro) {
                    responderJson(['sucesso' => false, 'mensagem' => 'Disponibilidade não encontrada.'], 404);
                }

                $stmt = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM DISPONIBILIDADE_RECORRENTE
                    WHERE usuario_id = :usuario
                    AND dia_semana = :dia
                    AND turno = :turno
                    AND disponibilidade_recorrente_id <> :id
                ");
                $stmt->execute([
                    ':usuario' => $registro['usuario_id'],
                    ':dia' => $dia,
                    ':turno' => $turno,
                    ':id' => $id
                ]);

                if ((int)$stmt->fetchColumn() > 0) {
                    responderJson(['sucesso' => false, 'mensagem' => 'Já existe uma disponibilidade recorrente para esse usuário nesse dia e turno.'], 409);
                }

                $stmt = $pdo->prepare("
                    UPDATE DISPONIBILIDADE_RECORRENTE
                    SET dia_semana = :dia,
                        turno = :turno,
                        disponibilidade_status = :status,
                        disponibilidade_observacao = :observacao
                    WHERE disponibilidade_recorrente_id = :id
                ");

                $stmt->execute([
                    ':dia' => $dia,
                    ':turno' => $turno,
                    ':status' => $status,
                    ':observacao' => $observacao,
                    ':id' => $id
                ]);

                registrarLog($pdo, $usuario['id'], 'EDITAR_DISP_RECORRENTE', 'DISPONIBILIDADE_RECORRENTE', $id,
                    "Alterou a disponibilidade recorrente #{$id} para dia {$dia}, turno {$turno} e situação {$status}.");

                responderJson(['sucesso' => true, 'mensagem' => 'Dia e turno da disponibilidade recorrente alterados com sucesso!']);
            }
        }

        if ($acao === 'excluir') {
            $idRecebido = $input['id'] ?? null;

            if (!validarIdPositivo($idRecebido)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Identificador de disponibilidade inválido.'], 400);
            }

            $id = (int)$idRecebido;
            $tipo = trim($input['tipo'] ?? '');

            if ($tipo === 'Pontual') {

                $stmt = $pdo->prepare("
                    DELETE FROM DISPONIBILIDADE_PONTUAL
                    WHERE disponibilidade_pontual_id = :id
                ");

                $stmt->execute([':id' => $id]);

                if ($stmt->rowCount() !== 1) {
                    responderJson(['sucesso' => false, 'mensagem' => 'Disponibilidade não encontrada.'], 404);
                }

                registrarLog($pdo, $usuario['id'], 'EXCLUIR_DISP_PONTUAL', 'DISPONIBILIDADE_PONTUAL', $id, "Removeu disponibilidade pontual #{$id}.");

                responderJson(['sucesso' => true, 'mensagem' => 'Disponibilidade pontual removida.']);

            } elseif ($tipo === 'Recorrente') {

                $stmt = $pdo->prepare("
                    DELETE FROM DISPONIBILIDADE_RECORRENTE
                    WHERE disponibilidade_recorrente_id = :id
                ");

                $stmt->execute([':id' => $id]);

                if ($stmt->rowCount() !== 1) {
                    responderJson(['sucesso' => false, 'mensagem' => 'Disponibilidade não encontrada.'], 404);
                }

                registrarLog($pdo, $usuario['id'], 'EXCLUIR_DISP_RECORRENTE', 'DISPONIBILIDADE_RECORRENTE', $id, "Removeu disponibilidade recorrente #{$id}.");

                responderJson(['sucesso' => true, 'mensagem' => 'Disponibilidade recorrente removida.']);
            }

            responderJson(['sucesso' => false, 'mensagem' => 'Tipo inválido para exclusão.'], 400);
        }

        responderJson(['sucesso' => false, 'mensagem' => 'Ação inválida.'], 400);
    }

    responderJson(['sucesso' => false, 'mensagem' => 'Método não permitido.'], 405);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Erro em api/disponibilidades.php: ' . $e->getMessage());
    responderJson(['sucesso' => false, 'mensagem' => 'Erro ao processar operação de disponibilidades.'], 500);
}