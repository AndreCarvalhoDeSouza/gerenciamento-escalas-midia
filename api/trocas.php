<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

$usuario = exigirAutenticacao(['ADMINISTRADOR', 'LIDERANCA', 'MEMBRO']);
$pdo = getConexao();
$metodo = $_SERVER['REQUEST_METHOD'];

try {
    if ($metodo === 'GET') {
        $acao = $_GET['acao'] ?? 'listar';

        if ($acao === 'opcoes_troca') {
            $params = [];
            $whereMembro = '';
            if ($usuario['perfil'] === 'MEMBRO') {
                $whereMembro = 'AND es.usuario_id = :uid';
                $params[':uid'] = $usuario['id'];
            }

            $sqlEscalas = "SELECT 
                            es.escala_id,
                            es.usuario_id,
                            es.funcao_id,
                            es.evento_id,
                            es.escala_status,
                            u.usuario_nome_completo AS usuario_nome,
                            f.funcao_descricao AS funcao_nome,
                            ev.evento_descricao AS evento_nome,
                            ev.evento_data,
                            ev.evento_hora_inicio
                        FROM ESCALA es
                        JOIN USUARIO u ON u.usuario_id = es.usuario_id
                        JOIN FUNCAO f ON f.funcao_id = es.funcao_id
                        JOIN EVENTO ev ON ev.evento_id = es.evento_id
                        WHERE ev.evento_status IN ('PENDENTE', 'EM_ANDAMENTO')
                          AND es.escala_status IN ('AGUARDANDO_ACEITE', 'ACEITA')
                          {$whereMembro}
						  AND NOT EXISTS (
							SELECT 1
							FROM SOLICITACAO_TROCA st
							WHERE st.escala_id = es.escala_id
							  AND st.solicitacao_troca_status IN (
								  'AGUARDANDO_SUBSTITUTO',
								  'AGUARDANDO_LIDERANCA'
							  )
						)
                        ORDER BY ev.evento_data ASC, ev.evento_hora_inicio ASC";

            $stmtEsc = $pdo->prepare($sqlEscalas);
            $stmtEsc->execute($params);
            $escalas = $stmtEsc->fetchAll();

            $substitutos = $pdo->query("
                SELECT 
                    u.usuario_id,
                    u.usuario_nome_completo,
                    u.usuario_perfil,
                    GROUP_CONCAT(uf.funcao_id ORDER BY uf.funcao_id SEPARATOR ',') AS funcoes_ids
                FROM USUARIO u
                JOIN USUARIO_FUNCAO uf ON uf.usuario_id = u.usuario_id
                JOIN FUNCAO f ON f.funcao_id = uf.funcao_id
                WHERE u.usuario_status = 1
                AND u.usuario_perfil IN ('MEMBRO', 'LIDERANCA')
                AND f.funcao_status = 1
                GROUP BY
                    u.usuario_id,
                    u.usuario_nome_completo,
                    u.usuario_perfil
                ORDER BY u.usuario_nome_completo ASC
            ")->fetchAll();

            responderJson(['sucesso' => true, 'escalas' => $escalas, 'substitutos' => $substitutos]);
        }

        $filtro = $_GET['filtro'] ?? 'todas';
        $where = [];
        $params = [];

        if ($usuario['perfil'] === 'MEMBRO') {
            if ($filtro === 'analise_substituto') {
                $where[] = "st.usuario_destino_id = :uid";
                $where[] = "st.solicitacao_troca_status = 'AGUARDANDO_SUBSTITUTO'";
                $params[':uid'] = $usuario['id'];
            } else {
                $where[] = "(st.usuario_origem_id = :uid1 OR st.usuario_destino_id = :uid2)";
                $params[':uid1'] = $usuario['id'];
                $params[':uid2'] = $usuario['id'];
            }
        }

        $clausulaWhere = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "SELECT 
                    st.solicitacao_troca_id,
                    st.escala_id,
                    st.usuario_origem_id,
                    st.usuario_destino_id,
                    st.usuario_responsavel_id,
                    st.solicitacao_troca_motivo,
                    st.solicitacao_troca_data,
                    DATE_FORMAT(CONVERT_TZ(st.solicitacao_troca_data, '+00:00', '-03:00'), '%d/%m/%Y %H:%i') AS solicitacao_troca_data_local,
                    st.solicitacao_troca_status,
                    DATE_FORMAT(CONVERT_TZ(st.solicitacao_troca_data_resposta_substituto, '+00:00', '-03:00'), '%d/%m/%Y %H:%i') AS data_resposta_substituto_local,
                    DATE_FORMAT(CONVERT_TZ(st.solicitacao_troca_data_decisao_lideranca, '+00:00', '-03:00'), '%d/%m/%Y %H:%i') AS data_decisao_lideranca_local,
                    ev.evento_descricao AS evento_nome,
                    ev.evento_data,
                    ev.evento_hora_inicio,
                    ev.evento_status,
                    f.funcao_id,
                    f.funcao_descricao AS funcao_nome,
                    uo.usuario_nome_completo AS usuario_origem_nome,
                    ud.usuario_nome_completo AS usuario_destino_nome,
                    ur.usuario_nome_completo AS usuario_responsavel_nome
                FROM SOLICITACAO_TROCA st
                JOIN ESCALA es ON es.escala_id = st.escala_id
                JOIN EVENTO ev ON ev.evento_id = es.evento_id
                JOIN FUNCAO f ON f.funcao_id = es.funcao_id
                JOIN USUARIO uo ON uo.usuario_id = st.usuario_origem_id
                LEFT JOIN USUARIO ud ON ud.usuario_id = st.usuario_destino_id
                LEFT JOIN USUARIO ur ON ur.usuario_id = st.usuario_responsavel_id
                {$clausulaWhere}
                ORDER BY st.solicitacao_troca_data DESC, st.solicitacao_troca_id DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $dados = $stmt->fetchAll();

        responderJson(['sucesso' => true, 'dados' => $dados]);
    }

    if ($metodo === 'POST') {
        $input = lerJsonRequisicao();
        $acao = $input['acao'] ?? '';

        if ($acao === 'criar') {
            
			$escalaRecebida = $input['escalaSolicitacaoTroca'] ?? null;
			$destinoRecebido = $input['usuarioDestinoSolicitacaoTroca'] ?? null;

			if (!validarIdPositivo($escalaRecebida)) {
				responderJson(['sucesso' => false, 'mensagem' => 'Selecione uma escala válida.'], 400);
			}

			$escalaId = (int)$escalaRecebida;

			if ($destinoRecebido !== null && $destinoRecebido !== '' && !validarIdPositivo($destinoRecebido)) {
				responderJson(['sucesso' => false, 'mensagem' => 'Usuário substituto inválido.'], 400);
			}

			$destinoId = ($destinoRecebido === null || $destinoRecebido === '') ? 0 : (int)$destinoRecebido;

			$motivoBase = $input['motivoSolicitacaoTroca'] ?? null;
			$obsOutros = $input['observacoesMotivoOutros'] ?? '';

			$motivosPermitidos = ['Viagem', 'Trabalho', 'Acadêmico', 'Atuação em Departamento Externo', 'Outros'];

			if (!is_string($motivoBase) || !in_array($motivoBase, $motivosPermitidos, true)) {
				responderJson(['sucesso' => false, 'mensagem' => 'Selecione um motivo válido.'], 400);
			}

			if (!is_string($obsOutros)) {
				responderJson(['sucesso' => false, 'mensagem' => 'A observação informada é inválida.'], 400);
			}

			$obsOutros = trim($obsOutros);

			if ($motivoBase === 'Outros') {

				if (!validarTexto($obsOutros, 248, true, 3)) {
					responderJson(['sucesso' => false, 'mensagem' => 'Descreva o motivo em até 248 caracteres.'], 400);
				}

				$motivoFinal = 'Outros: ' . $obsOutros;

			} else {

				if ($obsOutros !== '') {
					responderJson(['sucesso' => false, 'mensagem' => 'A observação complementar só pode ser preenchida quando o motivo for Outros.'], 400);
				}

				$motivoFinal = $motivoBase;
			}

			if (!validarTexto($motivoFinal, 255, true, 1)) {
				responderJson(['sucesso' => false, 'mensagem' => 'O motivo ultrapassa o limite permitido.'], 400);
			}

			$confirmacaoRecebida = $input['confirmar_disponibilidade'] ?? false;

			if (!validarBooleano($confirmacaoRecebida)) {
				responderJson(['sucesso' => false, 'mensagem' => 'Confirmação de disponibilidade inválida.'], 400);
			}

			$confirmarDisp = (bool)$confirmacaoRecebida;

            $pdo->beginTransaction();

            $stmtEsc = $pdo->prepare("
                SELECT 
                    es.escala_id,
                    es.usuario_id,
                    es.funcao_id,
                    es.evento_id,
                    es.escala_status,
                    ev.evento_descricao,
                    ev.evento_data,
                    ev.evento_hora_inicio,
                    ev.evento_status,
                    f.funcao_descricao
                FROM ESCALA es
                JOIN EVENTO ev ON ev.evento_id = es.evento_id
                JOIN FUNCAO f ON f.funcao_id = es.funcao_id
                WHERE es.escala_id = :id
                FOR UPDATE
            ");
            $stmtEsc->execute([':id' => $escalaId]);
            $escala = $stmtEsc->fetch();

            if (!$escala) {
                $pdo->rollBack();
                responderJson(['sucesso' => false, 'mensagem' => 'Escala não encontrada.'], 404);
            }

            if ($usuario['perfil'] === 'MEMBRO' && (int)$escala['usuario_id'] !== (int)$usuario['id']) {
                $pdo->rollBack();
                responderJson(['sucesso' => false, 'mensagem' => 'Você só pode solicitar troca para suas próprias escalas.'], 403);
            }

            if (!in_array($escala['evento_status'], ['PENDENTE', 'EM_ANDAMENTO'], true)) {
                $pdo->rollBack();
                responderJson(['sucesso' => false, 'mensagem' => 'Não é possível solicitar troca para eventos concluídos ou cancelados.'], 400);
            }

            if (!in_array($escala['escala_status'], ['AGUARDANDO_ACEITE', 'ACEITA'], true)) {
				$pdo->rollBack();
				responderJson([
					'sucesso' => false,
					'mensagem' => 'Esta escala não está disponível para solicitação de troca.'], 400);
			}

            $stmtPend = $pdo->prepare("
                SELECT COUNT(*) FROM SOLICITACAO_TROCA
                WHERE escala_id = :eid
                  AND solicitacao_troca_status IN ('AGUARDANDO_SUBSTITUTO', 'AGUARDANDO_LIDERANCA')
            ");
            $stmtPend->execute([':eid' => $escalaId]);
            if ((int)$stmtPend->fetchColumn() > 0) {
                $pdo->rollBack();
                responderJson(['sucesso' => false, 'mensagem' => 'Já existe uma solicitação de troca em andamento para esta escala.'], 409);
            }

            $usuarioOrigemId = (int)$escala['usuario_id'];
            $usuarioDestinoSql = null;
            $statusInicial = 'AGUARDANDO_LIDERANCA';

            if ($destinoId > 0) {
                if ($destinoId === $usuarioOrigemId) {
                    $pdo->rollBack();
                    responderJson(['sucesso' => false, 'mensagem' => 'O usuário substituto não pode ser o mesmo usuário escalado.'], 400);
                }

                $stmtDest = $pdo->prepare("
                    SELECT
						u.usuario_id,
						u.usuario_nome_completo,
						u.usuario_status,
						u.usuario_perfil,
						(
							SELECT COUNT(*)
							FROM USUARIO_FUNCAO uf
							JOIN FUNCAO f ON f.funcao_id = uf.funcao_id
							WHERE uf.usuario_id = u.usuario_id
							  AND uf.funcao_id = :fid
							  AND f.funcao_status = 1
						) AS habilitado
					FROM USUARIO u
					WHERE u.usuario_id = :did
				");
                $stmtDest->execute([':fid' => $escala['funcao_id'], ':did' => $destinoId]);
                $dest = $stmtDest->fetch();

                if (!$dest || (int)$dest['usuario_status'] !== 1  || !in_array($dest['usuario_perfil'], ['MEMBRO', 'LIDERANCA'], true)
                    || (int)$dest['habilitado'] === 0) {
                    $pdo->rollBack();

                    responderJson(['sucesso' => false, 'mensagem' => 'O substituto escolhido está inativo, não possui um perfil permitido ou não possui habilitação para esta função.'
                    ], 400);
                }

                $stmtChoque = $pdo->prepare("
                    SELECT COUNT(*) FROM ESCALA es2
                    JOIN EVENTO ev2 ON ev2.evento_id = es2.evento_id
                    WHERE es2.usuario_id = :did
                      AND ev2.evento_data = :data
                      AND ev2.evento_hora_inicio = :hora
                      AND ev2.evento_status IN ('PENDENTE', 'EM_ANDAMENTO')
                      AND es2.escala_status <> 'RECUSADA'
                ");
                $stmtChoque->execute([
                    ':did'  => $destinoId,
                    ':data' => $escala['evento_data'],
                    ':hora' => $escala['evento_hora_inicio']
                ]);
                if ((int)$stmtChoque->fetchColumn() > 0) {
                    $pdo->rollBack();
                    responderJson(['sucesso' => false, 'mensagem' => "O substituto {$dest['usuario_nome_completo']} já está escalado em outro evento nesta mesma data e horário."], 409);
                }

                if (!$confirmarDisp) {
                    $disp = verificarDisponibilidadeUsuario($pdo, $destinoId, $escala['evento_data'], $escala['evento_hora_inicio']);
                    if ($disp['status'] !== 'DISPONIVEL') {
                        $pdo->rollBack();
                        $motivoDisp = $disp['status'] === 'INDISPONIVEL' ? "consta como INDISPONÍVEL ({$disp['origem']})"
                            : "não possui disponibilidade cadastrada ({$disp['origem']})";
                        responderJson(['sucesso' => false, 'requer_confirmacao' => true,
                            'mensagem' => "Atenção: {$dest['usuario_nome_completo']} {$motivoDisp}. Deseja enviar a solicitação mesmo assim?"
                        ]);
                    }
                }

                $usuarioDestinoSql = $destinoId;
                $statusInicial = 'AGUARDANDO_SUBSTITUTO';
            }

            $stmtIns = $pdo->prepare("
                INSERT INTO SOLICITACAO_TROCA (
                    escala_id,
                    usuario_origem_id,
                    usuario_destino_id,
                    usuario_responsavel_id,
                    solicitacao_troca_motivo,
                    solicitacao_troca_data,
                    solicitacao_troca_status,
                    solicitacao_troca_data_resposta_substituto,
                    solicitacao_troca_data_decisao_lideranca
                ) VALUES (
                    :eid, :orig, :dest, NULL, :motivo, UTC_TIMESTAMP(), :status, NULL, NULL
                )
            ");
            $stmtIns->execute([
                ':eid'    => $escalaId,
                ':orig'   => $usuarioOrigemId,
                ':dest'   => $usuarioDestinoSql,
                ':motivo' => $motivoFinal,
                ':status' => $statusInicial
            ]);

            $trocaId = (int)$pdo->lastInsertId();
            registrarLog($pdo, $usuario['id'], 'CRIAR_SOLICITACAO_TROCA', 'SOLICITACAO_TROCA', $trocaId, "Solicitação de troca #{$trocaId} aberta para escala #{$escalaId} ({$escala['evento_descricao']}).");

            $pdo->commit();
            responderJson(['sucesso' => true, 'mensagem' => 'Solicitação de troca registrada com sucesso!']);
        }

        if ($acao === 'responder_substituto') {
            $trocaRecebida = $input['solicitacao_troca_id'] ?? null;

			$decisao = $input['decisao'] ?? null;

			if (!validarIdPositivo($trocaRecebida) || !is_string($decisao) || !in_array($decisao, ['ACEITAR', 'RECUSAR'], true)) {
				responderJson(['sucesso' => false, 'mensagem' => 'Parâmetros inválidos para resposta do substituto.'], 400);
			}

			$trocaId = (int)$trocaRecebida;

            $pdo->beginTransaction();

            $stmt = $pdo->prepare("SELECT * FROM SOLICITACAO_TROCA WHERE solicitacao_troca_id = :id FOR UPDATE");
            $stmt->execute([':id' => $trocaId]);
            $troca = $stmt->fetch();

            if (!$troca) {
                $pdo->rollBack();
                responderJson(['sucesso' => false, 'mensagem' => 'Solicitação de troca não encontrada.'], 404);
            }

            if ($troca['solicitacao_troca_status'] !== 'AGUARDANDO_SUBSTITUTO') {
                $pdo->rollBack();
                responderJson(['sucesso' => false, 'mensagem' => 'Esta solicitação não está aguardando resposta do substituto.'], 400);
            }
			
			$stmtEscalaAtual = $pdo->prepare("
				SELECT usuario_id, escala_status
				FROM ESCALA
				WHERE escala_id = :id
				FOR UPDATE
			");

			$stmtEscalaAtual->execute([
				':id' => $troca['escala_id']
			]);

			$escalaAtual = $stmtEscalaAtual->fetch();

			if (!$escalaAtual || (int)$escalaAtual['usuario_id'] !== (int)$troca['usuario_origem_id'] || 
            !in_array($escalaAtual['escala_status'], ['AGUARDANDO_ACEITE', 'ACEITA'], true)) {
				$pdo->rollBack();

				responderJson(['sucesso' => false, 'mensagem' => 'A escala foi alterada ou não está mais disponível para substituição.'], 409);
			}

            if ((int)$troca['usuario_destino_id'] !== (int)$usuario['id']) {
                $pdo->rollBack();
                responderJson(['sucesso' => false, 'mensagem' => 'Apenas o usuário indicado como substituto pode responder a esta etapa.'], 403);
            }

            $novoStatus = ($decisao === 'ACEITAR') ? 'AGUARDANDO_LIDERANCA' : 'RECUSADA_PELO_SUBSTITUTO';

            $stmtUpd = $pdo->prepare("
                UPDATE SOLICITACAO_TROCA
                SET solicitacao_troca_status = :status,
                    solicitacao_troca_data_resposta_substituto = UTC_TIMESTAMP()
                WHERE solicitacao_troca_id = :id
            ");
            $stmtUpd->execute([':status' => $novoStatus, ':id' => $trocaId]);

            registrarLog($pdo, $usuario['id'], 'RESPOSTA_SUBSTITUTO_TROCA', 'SOLICITACAO_TROCA', $trocaId, "Substituto respondeu '{$decisao}' na solicitação #{$trocaId}.");

            $pdo->commit();
            $msg = ($decisao === 'ACEITAR') ? 'Substituição aceita! A solicitação foi encaminhada para aprovação da liderança.'
                : 'Solicitação de substituição recusada.';
            responderJson(['sucesso' => true, 'mensagem' => $msg]);
        }

        if ($acao === 'decidir_lideranca') {
            if (!in_array($usuario['perfil'], ['ADMINISTRADOR', 'LIDERANCA'], true)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Apenas administradores ou líderes podem aprovar/rejeitar trocas.'], 403);
            }

			$trocaRecebida = $input['solicitacao_troca_id'] ?? null;
			$decisao = $input['decisao'] ?? null;

			if (!validarIdPositivo($trocaRecebida) || !is_string($decisao) || !in_array($decisao, ['APROVAR', 'RECUSAR'], true)) {
				responderJson(['sucesso' => false, 'mensagem' => 'Decisão de liderança inválida.'], 400);
			}

			$trocaId = (int)$trocaRecebida;
            $destinoInformado = (int)($input['usuario_destino_id'] ?? 0);
            $confirmacaoRecebida = $input['confirmar_disponibilidade'] ?? false;

			if (!validarBooleano($confirmacaoRecebida)) {
				responderJson(['sucesso' => false, 'mensagem' => 'Confirmação de disponibilidade inválida.'], 400);
			}

			$confirmarDisp = (bool)$confirmacaoRecebida;

            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                SELECT st.*, es.funcao_id, es.evento_id, ev.evento_data, ev.evento_hora_inicio, ev.evento_status, ev.evento_descricao
                FROM SOLICITACAO_TROCA st
                JOIN ESCALA es ON es.escala_id = st.escala_id
                JOIN EVENTO ev ON ev.evento_id = es.evento_id
                WHERE st.solicitacao_troca_id = :id
                FOR UPDATE
            ");
            $stmt->execute([':id' => $trocaId]);
            $troca = $stmt->fetch();

            if (!$troca) {
                $pdo->rollBack();
                responderJson(['sucesso' => false, 'mensagem' => 'Solicitação de troca não encontrada.'], 404);
            }

            if ($troca['solicitacao_troca_status'] !== 'AGUARDANDO_LIDERANCA') {
                $pdo->rollBack();
                responderJson(['sucesso' => false, 'mensagem' => 'Esta solicitação não está aguardando decisão da liderança.'], 400);
            }

            if ($decisao === 'RECUSAR') {
                $stmtUpd = $pdo->prepare("
                    UPDATE SOLICITACAO_TROCA
                    SET solicitacao_troca_status = 'RECUSADA_PELA_LIDERANCA',
                        usuario_responsavel_id = :resp,
                        solicitacao_troca_data_decisao_lideranca = UTC_TIMESTAMP()
                    WHERE solicitacao_troca_id = :id
                ");
                $stmtUpd->execute([':resp' => $usuario['id'], ':id' => $trocaId]);

                registrarLog($pdo, $usuario['id'], 'RECUSAR_TROCA_LIDERANCA', 'SOLICITACAO_TROCA', $trocaId, "Liderança recusou a solicitação de troca #{$trocaId}.");
                $pdo->commit();
                responderJson(['sucesso' => true, 'mensagem' => 'Solicitação de troca recusada pela liderança.']);
            }

            if (!in_array($troca['evento_status'], ['PENDENTE', 'EM_ANDAMENTO'], true)) {
                $pdo->rollBack();
                responderJson(['sucesso' => false, 'mensagem' => 'Não é possível aprovar troca de um evento já concluído ou cancelado.'], 400);
            }

			$substitutoJaAceitou = !empty($troca['usuario_destino_id']);
            $destinoFinalId = (int)($troca['usuario_destino_id'] ?? 0);
            if ($destinoFinalId === 0) {
                $destinoFinalId = $destinoInformado;
            }

            if ($destinoFinalId <= 0) {
                $pdo->rollBack();
                responderJson(['sucesso' => false, 'mensagem' => 'Informe o usuário substituto antes de aprovar uma solicitação em aberto.'], 400);
            }

            if ($destinoFinalId === (int)$troca['usuario_origem_id']) {
                $pdo->rollBack();
                responderJson(['sucesso' => false, 'mensagem' => 'O substituto não pode ser o mesmo usuário de origem.'], 400);
            }

            $stmtDest = $pdo->prepare("
                SELECT
					u.usuario_id,
					u.usuario_nome_completo,
					u.usuario_status,
					u.usuario_perfil,
					(
						SELECT COUNT(*)
						FROM USUARIO_FUNCAO uf
						JOIN FUNCAO f ON f.funcao_id = uf.funcao_id
						WHERE uf.usuario_id = u.usuario_id
						  AND uf.funcao_id = :fid
						  AND f.funcao_status = 1
					) AS habilitado
				FROM USUARIO u
				WHERE u.usuario_id = :did
            ");
            $stmtDest->execute([':fid' => $troca['funcao_id'], ':did' => $destinoFinalId]);
            $dest = $stmtDest->fetch();

           if (!$dest || (int)$dest['usuario_status'] !== 1 || !in_array($dest['usuario_perfil'], ['MEMBRO', 'LIDERANCA'], true)
                || (int)$dest['habilitado'] === 0) {
                $pdo->rollBack();

                responderJson(['sucesso' => false,
                    'mensagem' => 'O substituto escolhido está inativo, não possui um perfil permitido ou não possui habilitação para esta função.'], 400);
            }

            $stmtChoque = $pdo->prepare("
                SELECT COUNT(*) FROM ESCALA es2
                JOIN EVENTO ev2 ON ev2.evento_id = es2.evento_id
                WHERE es2.usuario_id = :did
                  AND ev2.evento_data = :data
                  AND ev2.evento_hora_inicio = :hora
                  AND ev2.evento_status IN ('PENDENTE', 'EM_ANDAMENTO')
                  AND es2.escala_status IN ('AGUARDANDO_ACEITE', 'ACEITA')
                  AND es2.escala_id <> :eid
            ");
            $stmtChoque->execute([
                ':did'  => $destinoFinalId,
                ':data' => $troca['evento_data'],
                ':hora' => $troca['evento_hora_inicio'],
                ':eid'  => $troca['escala_id']
            ]);
            if ((int)$stmtChoque->fetchColumn() > 0) {
                $pdo->rollBack();
                responderJson(['sucesso' => false, 'mensagem' => "Conflito: {$dest['usuario_nome_completo']} já possui escala neste mesmo dia e horário."], 409);
            }

            if (!$confirmarDisp) {
                $disp = verificarDisponibilidadeUsuario($pdo, $destinoFinalId, $troca['evento_data'], $troca['evento_hora_inicio']);
                if ($disp['status'] !== 'DISPONIVEL') {
                    $pdo->rollBack();
                    $motivoDisp = $disp['status'] === 'INDISPONIVEL' ? "consta como INDISPONÍVEL ({$disp['origem']})"
                        : "não possui disponibilidade cadastrada ({$disp['origem']})";
                    responderJson(['sucesso' => false, 'requer_confirmacao' => true,
                        'mensagem' => "Atenção: {$dest['usuario_nome_completo']} {$motivoDisp}. Deseja aprovar a troca mesmo assim?"
                    ]);
                }
            }

            $stmtUpdTroca = $pdo->prepare("
                UPDATE SOLICITACAO_TROCA
                SET usuario_destino_id = :dest,
                    usuario_responsavel_id = :resp,
                    solicitacao_troca_status = 'APROVADA',
                    solicitacao_troca_data_decisao_lideranca = UTC_TIMESTAMP()
                WHERE solicitacao_troca_id = :id
            ");
            $stmtUpdTroca->execute([
                ':dest' => $destinoFinalId,
                ':resp' => $usuario['id'],
                ':id'   => $trocaId
            ]);

            $novoStatusEscala = $substitutoJaAceitou ? 'ACEITA' : 'AGUARDANDO_ACEITE';

			$confirmadoPor = $substitutoJaAceitou ? $destinoFinalId : null;

			$dataResposta = $substitutoJaAceitou ? $troca['solicitacao_troca_data_resposta_substituto'] : null;

			$stmtUpdEscala = $pdo->prepare("
				UPDATE ESCALA
				SET usuario_id = :novo_usuario,
					escala_status = :status,
					escala_confirmada_por = :confirmador,
					escala_motivo_recusa = NULL,
					escala_resposta_em = :resposta
				WHERE escala_id = :eid
				  AND usuario_id = :origem
			");

			$stmtUpdEscala->execute([
				':novo_usuario' => $destinoFinalId,
				':status'       => $novoStatusEscala,
				':confirmador'  => $confirmadoPor,
				':resposta'     => $dataResposta,
				':eid'          => $troca['escala_id'],
				':origem'       => $troca['usuario_origem_id']
			]);

			if ($stmtUpdEscala->rowCount() !== 1) {
				$pdo->rollBack();

				responderJson(['sucesso' => false, 'mensagem' => 'Não foi possível atualizar a escala.'], 409);
			}

            registrarLog($pdo, $usuario['id'], 'APROVAR_TROCA_LIDERANCA', 'SOLICITACAO_TROCA', $trocaId, "Troca #{$trocaId} aprovada. Escala #{$troca['escala_id']} transferida para {$dest['usuario_nome_completo']}.");

            $pdo->commit();
            responderJson(['sucesso' => true, 'mensagem' => "Troca aprovada! Escala transferida para {$dest['usuario_nome_completo']}."]);
        }

        if ($acao === 'cancelar') {
            $trocaRecebida = $input['solicitacao_troca_id'] ?? null;

			if (!validarIdPositivo($trocaRecebida)) {
				responderJson(['sucesso' => false, 'mensagem' => 'Identificador da solicitação de troca inválido.'], 400);
			}

			$trocaId = (int)$trocaRecebida;

            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT * FROM SOLICITACAO_TROCA WHERE solicitacao_troca_id = :id FOR UPDATE");
            $stmt->execute([':id' => $trocaId]);
            $troca = $stmt->fetch();

            if (!$troca) {
                $pdo->rollBack();
                responderJson(['sucesso' => false, 'mensagem' => 'Solicitação não encontrada.'], 404);
            }

            if ($usuario['perfil'] === 'MEMBRO' && (int)$troca['usuario_origem_id'] !== (int)$usuario['id']) {
                $pdo->rollBack();
                responderJson(['sucesso' => false, 'mensagem' => 'Você só pode cancelar suas próprias solicitações.'], 403);
            }

            if (!in_array($troca['solicitacao_troca_status'], ['AGUARDANDO_SUBSTITUTO', 'AGUARDANDO_LIDERANCA'], true)) {
                $pdo->rollBack();
                responderJson(['sucesso' => false, 'mensagem' => 'Apenas solicitações pendentes podem ser canceladas.'], 400);
            }

            $stmtUpd = $pdo->prepare("UPDATE SOLICITACAO_TROCA SET solicitacao_troca_status = 'CANCELADA' WHERE solicitacao_troca_id = :id");
            $stmtUpd->execute([':id' => $trocaId]);

            registrarLog($pdo, $usuario['id'], 'CANCELAR_SOLICITACAO_TROCA', 'SOLICITACAO_TROCA', $trocaId, "Solicitação de troca #{$trocaId} cancelada.");
            $pdo->commit();
            responderJson(['sucesso' => true, 'mensagem' => 'Solicitação de troca cancelada.']);
        }

        responderJson(['sucesso' => false, 'mensagem' => 'Ação inválida.'], 400);
    }

    responderJson(['sucesso' => false, 'mensagem' => 'Método não permitido.'], 405);
} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Erro em api/trocas.php: ' . $e->getMessage());
    responderJson(['sucesso' => false, 'mensagem' => 'Erro ao processar operação de solicitação de troca.'], 500);

}