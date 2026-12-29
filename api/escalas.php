<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

$usuario = exigirAutenticacao(['ADMINISTRADOR', 'LIDERANCA', 'MEMBRO']);
$pdo = getConexao();
$metodo = $_SERVER['REQUEST_METHOD'];

try {
    if ($metodo === 'GET') {
        $acao = $_GET['acao'] ?? 'listar';

        if ($acao === 'opcoes_cadastro') {
            $eventos = $pdo->query("
                SELECT evento_id, evento_descricao, evento_data, evento_hora_inicio, evento_status
                FROM EVENTO
                WHERE evento_status IN ('PENDENTE', 'EM_ANDAMENTO')
                ORDER BY evento_data ASC, evento_hora_inicio ASC
            ")->fetchAll();

            $funcoes = $pdo->query("
                SELECT funcao_id, funcao_descricao
                FROM FUNCAO
                WHERE funcao_status = 1
                ORDER BY funcao_descricao ASC
            ")->fetchAll();

            $usuarios = $pdo->query("
                SELECT 
                    u.usuario_id,
                    u.usuario_nome_completo,
                    GROUP_CONCAT(uf.funcao_id ORDER BY uf.funcao_id SEPARATOR ',') AS funcoes_ids
                FROM USUARIO u
                JOIN USUARIO_FUNCAO uf ON uf.usuario_id = u.usuario_id
                WHERE u.usuario_status = 1
                GROUP BY u.usuario_id
                ORDER BY u.usuario_nome_completo ASC
            ")->fetchAll();

            responderJson([
                'sucesso'  => true,
                'eventos'  => $eventos,
                'funcoes'  => $funcoes,
                'usuarios' => $usuarios
            ]);
        }

        $where = '';
        $params = [];
        if ($usuario['perfil'] === 'MEMBRO') {
            $where = 'WHERE es.usuario_id = :uid';
            $params[':uid'] = $usuario['id'];
        }

        $sql = "SELECT 
                    es.escala_id,
                    es.usuario_id,
                    es.funcao_id,
                    es.evento_id,
                    es.escala_status,
                    es.escala_motivo_recusa,
                    es.escala_confirmada_por,
                    es.escala_resposta_em,
                    DATE_FORMAT(CONVERT_TZ(es.escala_resposta_em, '+00:00', '-03:00'), '%d/%m/%Y %H:%i') AS escala_resposta_em_local,
                    u.usuario_nome_completo AS usuario_nome,
                    uc.usuario_nome_completo AS confirmada_por_nome,
                    f.funcao_descricao AS funcao_nome,
                    ev.evento_descricao AS evento_nome,
                    ev.evento_data,
                    ev.evento_hora_inicio,
                    ev.evento_status
                FROM ESCALA es
                JOIN USUARIO u ON u.usuario_id = es.usuario_id
                LEFT JOIN USUARIO uc ON uc.usuario_id = es.escala_confirmada_por
                JOIN FUNCAO f ON f.funcao_id = es.funcao_id
                JOIN EVENTO ev ON ev.evento_id = es.evento_id
                {$where}
                ORDER BY es.escala_id ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $escalas = $stmt->fetchAll();

        responderJson(['sucesso' => true, 'dados' => $escalas]);
    }

    if ($metodo === 'POST') {
        $input = lerJsonRequisicao();
        $acao = $input['acao'] ?? '';

        if ($acao === 'criar') {
            if (!in_array($usuario['perfil'], ['ADMINISTRADOR', 'LIDERANCA'], true)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Apenas administradores e líderes podem cadastrar escalas.'], 403);
            }

            $eventoRecebido = $input['eventoEscala'] ?? null;
			$usuarioRecebido = $input['usuarioEscala'] ?? null;
			$funcaoRecebida = $input['funcaoEscala'] ?? null;
			$confirmacaoRecebida = $input['confirmar_disponibilidade'] ?? false;

			if (!validarIdPositivo($eventoRecebido) || !validarIdPositivo($usuarioRecebido) || !validarIdPositivo($funcaoRecebida)) {
				responderJson(['sucesso' => false, 'mensagem' => 'Evento, usuário ou função inválidos.'], 400);
			}
			
			if (!validarBooleano($confirmacaoRecebida)) {
				responderJson(['sucesso' => false, 'mensagem' => 'Confirmação de disponibilidade inválida.'], 400);
			}

			$eventoId = (int)$eventoRecebido;
			$usuarioId = (int)$usuarioRecebido;
			$funcaoId = (int)$funcaoRecebida;
			$confirmarDisp = (bool)$confirmacaoRecebida;

            $stmtEv = $pdo->prepare("SELECT evento_id, evento_descricao, evento_data, evento_hora_inicio, evento_status FROM EVENTO WHERE evento_id = :id");
            $stmtEv->execute([':id' => $eventoId]);
            $evento = $stmtEv->fetch();

            if (!$evento) {
                responderJson(['sucesso' => false, 'mensagem' => 'Evento não encontrado.'], 404);
            }

            if (!in_array($evento['evento_status'], ['PENDENTE', 'EM_ANDAMENTO'], true)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Não é possível escalar membros para eventos concluídos ou cancelados.'], 400);
            }

            $stmtUser = $pdo->prepare("SELECT usuario_id, usuario_nome_completo, usuario_status FROM USUARIO WHERE usuario_id = :id");
            $stmtUser->execute([':id' => $usuarioId]);
            $alvo = $stmtUser->fetch();

            if (!$alvo || (int)$alvo['usuario_status'] !== 1) {
                responderJson(['sucesso' => false, 'mensagem' => 'Usuário selecionado está inativo ou não existe.'], 400);
            }

            $stmtHab = $pdo->prepare("
                SELECT f.funcao_descricao
                FROM USUARIO_FUNCAO uf
                JOIN FUNCAO f ON f.funcao_id = uf.funcao_id
                WHERE uf.usuario_id = :uid AND uf.funcao_id = :fid AND f.funcao_status = 1
            ");
            $stmtHab->execute([':uid' => $usuarioId, ':fid' => $funcaoId]);
            $funcao = $stmtHab->fetch();

            if (!$funcao) {
                responderJson(['sucesso' => false, 'mensagem' => 'Este usuário não está habilitado para a função selecionada.'], 400);
            }

            $stmtDup = $pdo->prepare("
				SELECT COUNT(*)
				FROM ESCALA
				WHERE evento_id = :eid
				  AND funcao_id = :fid
			");

			$stmtDup->execute([
				':eid' => $eventoId,
				':fid' => $funcaoId
			]);

			if ((int)$stmtDup->fetchColumn() > 0) {
				responderJson(['sucesso' => false, 'mensagem' => 'Já existe uma escala cadastrada para esta função neste evento.'], 409);
			}

            $stmtChoque = $pdo->prepare("
                SELECT ev.evento_descricao
                FROM ESCALA es
                JOIN EVENTO ev ON ev.evento_id = es.evento_id
                WHERE es.usuario_id = :uid
                  AND ev.evento_data = :data
                  AND ev.evento_hora_inicio = :hora
                  AND ev.evento_status IN ('PENDENTE', 'EM_ANDAMENTO')
                  AND es.escala_status <> 'RECUSADA'
                LIMIT 1
            ");
            $stmtChoque->execute([
                ':uid'  => $usuarioId,
                ':data' => $evento['evento_data'],
                ':hora' => $evento['evento_hora_inicio']
            ]);
            $choque = $stmtChoque->fetch();
            if ($choque) {
                responderJson(['sucesso'  => false, 'mensagem' => "Conflito de horário: {$alvo['usuario_nome_completo']} já está escalado no evento '{$choque['evento_descricao']}' nesta mesma data e horário."
                ], 409);
            }

            if (!$confirmarDisp) {
                $disp = verificarDisponibilidadeUsuario($pdo, $usuarioId, $evento['evento_data'], $evento['evento_hora_inicio']);
                if ($disp['status'] !== 'DISPONIVEL') {
                    $motivoDisp = $disp['status'] === 'INDISPONIVEL'
                        ? "consta como INDISPONÍVEL ({$disp['origem']})"
                        : "não possui disponibilidade cadastrada ({$disp['origem']})";
                    $obsTexto = $disp['observacao'] !== '' ? " — Obs: {$disp['observacao']}" : '';

                    responderJson(['sucesso' => false, 'requer_confirmacao' => true, 'status_disponibilidade' => $disp['status'],
                        'mensagem' => "Atenção: {$alvo['usuario_nome_completo']} {$motivoDisp}{$obsTexto}. Deseja escalar mesmo assim?"
                    ]);
                }
            }

            $pdo->beginTransaction();

            $stmtIns = $pdo->prepare("
                INSERT INTO ESCALA (
                    usuario_id,
                    funcao_id,
                    evento_id,
                    escala_status
                ) VALUES (
                    :uid, :fid, :eid, 'AGUARDANDO_ACEITE'
                )
            ");
            $stmtIns->execute([
                ':uid' => $usuarioId,
                ':fid' => $funcaoId,
                ':eid' => $eventoId
            ]);

            $escalaId = (int)$pdo->lastInsertId();
            registrarLog($pdo, $usuario['id'], 'CRIAR_ESCALA', 'ESCALA', $escalaId, "Escalou {$alvo['usuario_nome_completo']} ({$funcao['funcao_descricao']}) para '{$evento['evento_descricao']}'.");

            $pdo->commit();

            responderJson(['sucesso' => true, 'mensagem' => 'Escala cadastrada com sucesso!']);
        }

        if ($acao === 'editar') {

            if (!in_array($usuario['perfil'], ['ADMINISTRADOR', 'LIDERANCA'], true)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Apenas administradores e líderes podem editar escalas.'], 403);
            }
			
			$escalaRecebida = $input['escala_id'] ?? null;

			if (!validarIdPositivo($escalaRecebida)) {
				responderJson(['sucesso' => false, 'mensagem' => 'Identificador da escala inválido.'], 400);
			}

			$escalaId = (int)$escalaRecebida;
            $eventoRecebido = $input['eventoEscala'] ?? null;
			$usuarioRecebido = $input['usuarioEscala'] ?? null;
			$funcaoRecebida = $input['funcaoEscala'] ?? null;
			$confirmacaoRecebida = $input['confirmar_disponibilidade'] ?? false;

			if (!validarIdPositivo($eventoRecebido) || !validarIdPositivo($usuarioRecebido) || !validarIdPositivo($funcaoRecebida)) {
				responderJson(['sucesso' => false, 'mensagem' => 'Evento, usuário ou função inválidos.'], 400);
			}
			
			if (!validarBooleano($confirmacaoRecebida)) {
				responderJson(['sucesso' => false, 'mensagem' => 'Confirmação de disponibilidade inválida.'], 400);
			}

			$eventoId = (int)$eventoRecebido;
			$usuarioId = (int)$usuarioRecebido;
			$funcaoId = (int)$funcaoRecebida;
			$confirmarDisp = (bool)$confirmacaoRecebida;

            $pdo->beginTransaction();

            $stmtEscala = $pdo->prepare("
                SELECT es.*, ev.evento_status
                FROM ESCALA es
                JOIN EVENTO ev ON ev.evento_id = es.evento_id
                WHERE es.escala_id = :id
                FOR UPDATE
            ");
            $stmtEscala->execute([':id' => $escalaId]);
            $escalaAtual = $stmtEscala->fetch();

            if (!$escalaAtual) {
                $pdo->rollBack();
                responderJson(['sucesso' => false, 'mensagem' => 'Escala não encontrada.'], 404);
            }

            if ($escalaAtual['escala_status'] !== 'AGUARDANDO_ACEITE' || !in_array($escalaAtual['evento_status'], ['PENDENTE', 'EM_ANDAMENTO'], true)) {
                $pdo->rollBack();
                responderJson(['sucesso' => false, 'mensagem' => 'Somente escalas aguardando aceite de eventos abertos podem ser editadas.'], 400);
            }

            // Não permitir edição enquanto houver troca pendente
            $stmtTroca = $pdo->prepare("
                SELECT COUNT(*)
                FROM SOLICITACAO_TROCA
                WHERE escala_id = :id
                  AND solicitacao_troca_status IN (
                      'AGUARDANDO_SUBSTITUTO',
                      'AGUARDANDO_LIDERANCA'
                  )
            ");
            $stmtTroca->execute([':id' => $escalaId]);

            if ((int)$stmtTroca->fetchColumn() > 0) {
                $pdo->rollBack();
                responderJson(['sucesso' => false, 'mensagem' => 'Esta escala possui uma solicitação de troca pendente e não pode ser editada.'], 400);
            }

            $stmtEvento = $pdo->prepare("
                SELECT evento_id, evento_descricao, evento_data,
                       evento_hora_inicio, evento_status
                FROM EVENTO
                WHERE evento_id = :id
            ");
            $stmtEvento->execute([':id' => $eventoId]);
            $evento = $stmtEvento->fetch();

            if (!$evento || !in_array($evento['evento_status'], ['PENDENTE', 'EM_ANDAMENTO'], true)) {
                $pdo->rollBack();
                responderJson(['sucesso' => false, 'mensagem' => 'Evento inexistente, concluído ou cancelado.'], 400);
            }

            $stmtUsuario = $pdo->prepare("
                SELECT usuario_id, usuario_nome_completo
                FROM USUARIO
                WHERE usuario_id = :id
                  AND usuario_status = 1
            ");
            $stmtUsuario->execute([':id' => $usuarioId]);
            $alvo = $stmtUsuario->fetch();

            if (!$alvo) {
                $pdo->rollBack();
                responderJson(['sucesso' => false, 'mensagem' => 'Usuário inativo ou inexistente.'], 400);
            }

            $stmtFuncao = $pdo->prepare("
                SELECT f.funcao_descricao
                FROM USUARIO_FUNCAO uf
                JOIN FUNCAO f ON f.funcao_id = uf.funcao_id
                WHERE uf.usuario_id = :uid
                  AND uf.funcao_id = :fid
                  AND f.funcao_status = 1
            ");
            $stmtFuncao->execute([
                ':uid' => $usuarioId,
                ':fid' => $funcaoId
            ]);
            $funcao = $stmtFuncao->fetch();

            if (!$funcao) {
                $pdo->rollBack();
                responderJson(['sucesso' => false, 'mensagem' => 'Este usuário não está habilitado para a função selecionada.'], 400);
            }

            // Impedir outra escala com a mesma função no mesmo evento
           $stmtDup = $pdo->prepare("
				SELECT COUNT(*)
				FROM ESCALA
				WHERE evento_id = :eid
				  AND funcao_id = :fid
				  AND escala_id <> :id
			");

			$stmtDup->execute([
				':eid' => $eventoId,
				':fid' => $funcaoId,
				':id' => $escalaId
			]);

			if ((int)$stmtDup->fetchColumn() > 0) {
                $pdo->rollBack();
				responderJson(['sucesso' => false, 'mensagem' => 'Já existe uma escala cadastrada para esta função neste evento.'], 409);
			}

            // Impedir conflito de horário para o usuário
            $stmtChoque = $pdo->prepare("
                SELECT ev.evento_descricao
                FROM ESCALA es
                JOIN EVENTO ev ON ev.evento_id = es.evento_id
                WHERE es.usuario_id = :uid
                  AND es.escala_id <> :id
                  AND ev.evento_data = :data
                  AND ev.evento_hora_inicio = :hora
                  AND ev.evento_status IN ('PENDENTE', 'EM_ANDAMENTO')
                  AND es.escala_status IN ('AGUARDANDO_ACEITE', 'ACEITA')
                LIMIT 1
            ");
            $stmtChoque->execute([
                ':uid' => $usuarioId,
                ':id' => $escalaId,
                ':data' => $evento['evento_data'],
                ':hora' => $evento['evento_hora_inicio']
            ]);
            $choque = $stmtChoque->fetch();

            if ($choque) {
                $pdo->rollBack();
                responderJson(['sucesso' => false, 'mensagem' => "Conflito de horário: {$alvo['usuario_nome_completo']} já está escalado no evento '{$choque['evento_descricao']}' nesta data e horário."], 409);
            }

            if (!$confirmarDisp) {
                $disp = verificarDisponibilidadeUsuario($pdo, $usuarioId, $evento['evento_data'], $evento['evento_hora_inicio']);

                if ($disp['status'] !== 'DISPONIVEL') {
                    $pdo->rollBack();

                    $motivo = $disp['status'] === 'INDISPONIVEL' ? 'consta como INDISPONÍVEL' : 'não possui disponibilidade cadastrada';

                    responderJson(['sucesso' => false, 'requer_confirmacao' => true,
                        'mensagem' => "Atenção: {$alvo['usuario_nome_completo']} {$motivo}. Deseja manter essa alteração mesmo assim?"
                    ]);
                }
            }

            $stmtUpdate = $pdo->prepare("
                UPDATE ESCALA
                SET usuario_id = :uid,
                    evento_id = :eid,
                    funcao_id = :fid
                WHERE escala_id = :id
                  AND escala_status = 'AGUARDANDO_ACEITE'
            ");

            $stmtUpdate->execute([
                ':uid' => $usuarioId,
                ':eid' => $eventoId,
                ':fid' => $funcaoId,
                ':id' => $escalaId
            ]);

            registrarLog($pdo, $usuario['id'], 'EDITAR_ESCALA', 'ESCALA', $escalaId,
                "Alterou a escala #{$escalaId} para {$alvo['usuario_nome_completo']} ({$funcao['funcao_descricao']}) no evento '{$evento['evento_descricao']}'."
            );

            $pdo->commit();

            responderJson(['sucesso' => true, 'mensagem' => 'Escala atualizada com sucesso!']);
        }

        if ($acao === 'aceitar') {

            $escalaRecebida = $input['escala_id'] ?? null;

			if (!validarIdPositivo($escalaRecebida)) {
				responderJson(['sucesso' => false, 'mensagem' => 'Identificador da escala inválido.'], 400);
			}

			$escalaId = (int)$escalaRecebida;

            $pdo->beginTransaction();

            $stmtEsc = $pdo->prepare("
                SELECT
                    es.*,
                    ev.evento_status,
                    ev.evento_descricao,
                    u.usuario_nome_completo
                FROM ESCALA es
                JOIN EVENTO ev
                    ON ev.evento_id = es.evento_id
                JOIN USUARIO u
                    ON u.usuario_id = es.usuario_id
                WHERE es.escala_id = :id
                FOR UPDATE
            ");

            $stmtEsc->execute([
                ':id' => $escalaId
            ]);

            $escala = $stmtEsc->fetch();

            if (!$escala) {

                $pdo->rollBack();

                responderJson(['sucesso' => false, 'mensagem' => 'Escala não encontrada.'], 404);

            }

            // Membro só pode responder às próprias escalas
            if ($usuario['perfil'] === 'MEMBRO' && (int)$escala['usuario_id'] !== (int)$usuario['id']) {

                $pdo->rollBack();

                responderJson(['sucesso' => false, 'mensagem' => 'Você só pode responder às suas próprias escalas.'], 403);

            }

            // Somente escalas aguardando resposta podem ser alteradas
            if ($escala['escala_status'] !== 'AGUARDANDO_ACEITE') {

                $pdo->rollBack();

                responderJson(['sucesso' => false, 'mensagem' => 'Esta escala já recebeu uma resposta e não pode ser alterada novamente.'], 400);

            }

            // O evento precisa estar ativo
            if (!in_array( $escala['evento_status'], ['PENDENTE', 'EM_ANDAMENTO'], true)) {

                $pdo->rollBack();

                responderJson(['sucesso' => false,  'mensagem' => 'Não é possível alterar escala de evento concluído ou cancelado.'], 400);

            }

            $novoStatus = 'ACEITA';

            $stmtUpd = $pdo->prepare("
				UPDATE ESCALA
				SET
					escala_status = 'ACEITA',
					escala_motivo_recusa = NULL,
					escala_confirmada_por = :confirmador,
					escala_resposta_em = UTC_TIMESTAMP()
				WHERE
					escala_id = :id
					AND escala_status = 'AGUARDANDO_ACEITE'
			");

			$stmtUpd->execute([
				':confirmador' => $usuario['id'],
				':id' => $escalaId
			]);

            if ($stmtUpd->rowCount() !== 1) {

                $pdo->rollBack();

                responderJson(['sucesso' => false, 'mensagem' => 'A escala já foi respondida ou sofreu uma alteração.'], 409);

            }

            $acaoLog = 'ACEITAR_ESCALA';

            registrarLog($pdo, $usuario['id'], $acaoLog, 'ESCALA', $escalaId,
                "Escala #{$escalaId} ({$escala['usuario_nome_completo']} - {$escala['evento_descricao']}) marcada como {$novoStatus}."
            );

            $pdo->commit();

           responderJson(['sucesso' => true, 'mensagem' => 'Escala confirmada com sucesso!']);

        }

        responderJson(['sucesso' => false, 'mensagem' => 'Ação inválida.'], 400);
    }

    responderJson(['sucesso' => false, 'mensagem' => 'Método não permitido.'], 405);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Erro em api/escalas.php: ' . $e->getMessage());
    responderJson(['sucesso' => false, 'mensagem' => 'Erro ao processar operação de escalas.'], 500);
}