<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

$usuario = exigirAutenticacao(['ADMINISTRADOR', 'LIDERANCA', 'MEMBRO']);
$pdo = getConexao();
$metodo = $_SERVER['REQUEST_METHOD'];

try {
    if ($metodo === 'GET') {
        $sql = "SELECT 
                    e.evento_id,
                    e.evento_descricao,
                    e.evento_data,
                    e.evento_hora_inicio,
                    e.evento_hora_fim,
                    e.evento_status,
                    e.tipo_evento_id,
                    te.tipo_evento_descricao,
                    u.usuario_nome_completo AS concluido_por_nome
                FROM EVENTO e
                JOIN TIPO_EVENTO te ON te.tipo_evento_id = e.tipo_evento_id
                LEFT JOIN USUARIO u ON u.usuario_id = e.evento_concluido_por
                ORDER BY e.evento_id ASC";

        $eventos = $pdo->query($sql)->fetchAll();
        responderJson(['sucesso' => true, 'dados' => $eventos]);
    }

    if ($metodo === 'POST') {
        $input = lerJsonRequisicao();
        $acao = $input['acao'] ?? '';

        $acoesRestritas = ['criar', 'editar', 'iniciar', 'cancelar'];

        if (in_array($acao, $acoesRestritas, true) && !in_array($usuario['perfil'], ['ADMINISTRADOR', 'LIDERANCA'], true)) {
            responderJson(['sucesso' => false, 'mensagem' => 'Apenas liderança ou administrador podem realizar esta operação.'], 403);
        }

        if ($acao === 'criar') {
        
            $descricao = exigirTexto($input['descricaoEvento'] ?? null, 'Descrição do evento', 150, true, 3);

            $tipoRecebido = $input['tipoEvento'] ?? null;

            if (!validarIdPositivo($tipoRecebido)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Selecione um tipo de evento válido.'], 400);
            }

            $tipoEventoId = (int)$tipoRecebido;

            $dataEvento = $input['dataEvento'] ?? null;
            $horaInicio = $input['horaInicioEvento'] ?? null;

            if (!validarDataISO($dataEvento)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Informe uma data válida.'], 400);
            }

            if (!validarHora($horaInicio)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Informe um horário válido no formato HH:MM.'], 400);
            }

            $stmtTipo = $pdo->prepare("SELECT tipo_evento_status FROM TIPO_EVENTO WHERE tipo_evento_id = :id");
            $stmtTipo->execute([':id' => $tipoEventoId]);
            $statusTipo = $stmtTipo->fetchColumn();

            if ($statusTipo === false || (int)$statusTipo !== 1) {
                responderJson(['sucesso' => false, 'mensagem' => 'O tipo de evento selecionado está inativo ou não existe.'], 400);
            }

            $stmtIns = $pdo->prepare("
                INSERT INTO EVENTO (
                    evento_descricao, evento_data, evento_hora_inicio, evento_hora_fim,
                    evento_status, evento_concluido_por, tipo_evento_id
                ) VALUES (
                    :desc, :data, :hora_inicio, NULL, 'PENDENTE', NULL, :tipo_id
                )
            ");
            $stmtIns->execute([
                ':desc'        => $descricao,
                ':data'        => $dataEvento,
                ':hora_inicio' => $horaInicio,
                ':tipo_id'     => $tipoEventoId
            ]);

            $novoId = (int)$pdo->lastInsertId();
            registrarLog($pdo, $usuario['id'], 'CRIAR_EVENTO', 'EVENTO', $novoId, "Cadastrou evento '{$descricao}' para {$dataEvento} às {$horaInicio}.");

            responderJson(['sucesso' => true, 'mensagem' => 'Evento cadastrado com sucesso!']);
        }

        if ($acao === 'editar') {
            $idRecebido = $input['evento_id'] ?? null;

            if (!validarIdPositivo($idRecebido)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Identificador do evento inválido.'], 400);
            }

            $id = (int)$idRecebido;

            $descricaoRecebida = $input['descricaoEvento'] ?? null;
            $tipoEventoRecebido = $input['tipoEvento'] ?? null;
            $dataRecebida = $input['dataEvento'] ?? null;
            $horaInicioRecebida = $input['horaInicioEvento'] ?? null;

            if (!validarTexto($descricaoRecebida, 150)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Descrição do evento inválida.'], 400);
            }

            if (!validarIdPositivo($tipoEventoRecebido)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Tipo de evento inválido.'], 400);
            }

            if (!validarDataISO($dataRecebida)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Informe uma data válida.'], 400);
            }

            if (!validarHora($horaInicioRecebida)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Informe um horário válido no formato HH:MM.'], 400);
            }

            $descricao = trim($descricaoRecebida);
            $tipoEventoId = (int)$tipoEventoRecebido;
            $dataEvento = $dataRecebida;
            $horaInicio = $horaInicioRecebida;

            $stmtEvento = $pdo->prepare("
                SELECT evento_descricao, evento_status
                FROM EVENTO
                WHERE evento_id = :id
            ");
            $stmtEvento->execute([':id' => $id]);
            $evento = $stmtEvento->fetch();

            if (!$evento) {
                responderJson(['sucesso' => false, 'mensagem' => 'Evento não encontrado.'], 404);
            }

            if ($evento['evento_status'] !== 'PENDENTE') {
                responderJson(['sucesso' => false, 'mensagem' => 'Somente eventos pendentes podem ser editados.'], 400);
            }

            $stmtTipo = $pdo->prepare("
                SELECT tipo_evento_status
                FROM TIPO_EVENTO
                WHERE tipo_evento_id = :id
            ");
            $stmtTipo->execute([':id' => $tipoEventoId]);
            $statusTipo = $stmtTipo->fetchColumn();

            if ($statusTipo === false || (int)$statusTipo !== 1) {
                responderJson(['sucesso' => false, 'mensagem' => 'O tipo de evento selecionado está inativo ou não existe.'], 400);
            }

            $stmtUpdate = $pdo->prepare("
                UPDATE EVENTO
                SET evento_descricao = :descricao,
                    tipo_evento_id = :tipo_id,
                    evento_data = :data,
                    evento_hora_inicio = :hora
                WHERE evento_id = :id
                AND evento_status = 'PENDENTE'
            ");

            $stmtUpdate->execute([
                ':descricao' => $descricao,
                ':tipo_id' => $tipoEventoId,
                ':data' => $dataEvento,
                ':hora' => $horaInicio,
                ':id' => $id
            ]);

            registrarLog($pdo, $usuario['id'], 'EDITAR_EVENTO', 'EVENTO', $id, 
            "Editou o evento '{$evento['evento_descricao']}' para '{$descricao}', em {$dataEvento} às {$horaInicio}.");

            responderJson(['sucesso' => true, 'mensagem' => 'Evento atualizado com sucesso!']);
        }

        if ($acao === 'iniciar') {
            $idRecebido = $input['evento_id'] ?? null;

            if (!validarIdPositivo($idRecebido)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Identificador do evento inválido.'], 400);
            }
            
            $id = (int)$idRecebido;

            $stmt = $pdo->prepare("SELECT evento_descricao, evento_status FROM EVENTO WHERE evento_id = :id");
            $stmt->execute([':id' => $id]);
            $evento = $stmt->fetch();

            if (!$evento) {
                responderJson(['sucesso' => false, 'mensagem' => 'Evento não encontrado.'], 404);
            }
            if ($evento['evento_status'] !== 'PENDENTE') {
                responderJson(['sucesso' => false, 'mensagem' => 'Somente eventos pendentes podem ser iniciados.'], 400);
            }

            $pdo->prepare("UPDATE EVENTO SET evento_status = 'EM_ANDAMENTO' WHERE evento_id = :id")
                ->execute([':id' => $id]);

            registrarLog($pdo, $usuario['id'], 'INICIAR_EVENTO', 'EVENTO', $id, "Iniciou o evento '{$evento['evento_descricao']}'.");
            responderJson(['sucesso' => true, 'mensagem' => 'Evento marcado como Em Andamento.']);
        }

        if ($acao === 'concluir') {
            $idRecebido = $input['evento_id'] ?? null;

            if (!validarIdPositivo($idRecebido)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Identificador do evento inválido.'], 400);
            }

            $id = (int)$idRecebido;

            $horaFim = $input['evento_hora_fim'] ?? null;

            if (!validarHora($horaFim)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Informe um horário válido no formato HH:MM.'], 400);
            }

            $stmt = $pdo->prepare("
                SELECT
                    evento_id,
                    evento_descricao,
                    evento_data,
                    evento_hora_inicio,
                    evento_status
                FROM EVENTO
                WHERE evento_id = :id
            ");
            $stmt->execute([':id' => $id]);
            $evento = $stmt->fetch();

            if (!$evento) {
                responderJson(['sucesso' => false, 'mensagem' => 'Evento não encontrado.'], 404);
            }

            if ($usuario['perfil'] === 'MEMBRO') {

                $stmtPermissao = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM ESCALA
                    WHERE evento_id = :evento_id
                    AND usuario_id = :usuario_id
                    AND escala_status = 'ACEITA'
                ");

                $stmtPermissao->execute([

                    ':evento_id' => $id,

                    ':usuario_id' => $usuario['id']

                ]);

                if ((int)$stmtPermissao->fetchColumn() === 0) {
                    responderJson(['sucesso' => false, 'mensagem' => 'Você não possui uma escala aceita neste evento.'], 403);
                }

            }

            if (!in_array($evento['evento_status'], ['PENDENTE', 'EM_ANDAMENTO'], true)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Apenas eventos pendentes ou em andamento podem ser concluídos.'], 400);
            }

            $inicioNorm = strlen($evento['evento_hora_inicio']) === 5 ? $evento['evento_hora_inicio'] . ':00' : $evento['evento_hora_inicio'];
            $fimNorm    = strlen($horaFim) === 5 ? $horaFim . ':00' : $horaFim;

            if ($fimNorm <= $inicioNorm) {
                responderJson([
                    'sucesso'  => false,
                    'mensagem' => "O horário de término ({$horaFim}) deve ser posterior ao horário de início ({$evento['evento_hora_inicio']}) no mesmo dia."
                ], 400);
            }

            $pdo->prepare("
                UPDATE EVENTO
                SET evento_status = 'CONCLUIDO',
                    evento_hora_fim = :hora_fim,
                    evento_concluido_por = :uid
                WHERE evento_id = :id
            ")->execute([
                ':hora_fim' => $fimNorm,
                ':uid'      => $usuario['id'],
                ':id'       => $id
            ]);

            registrarLog($pdo, $usuario['id'], 'CONCLUIR_EVENTO', 'EVENTO', $id, "Concluiu o evento '{$evento['evento_descricao']}' às {$horaFim}.");
            responderJson(['sucesso' => true, 'mensagem' => 'Evento concluído com sucesso!']);
        }

        if ($acao === 'cancelar') {
            $idRecebido = $input['evento_id'] ?? null;

            if (!validarIdPositivo($idRecebido)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Identificador do evento inválido.'], 400);
            }
            
            $id = (int)$idRecebido;

            $stmt = $pdo->prepare("
                SELECT
                    evento_descricao,
                    evento_status,
                    evento_data,
                    evento_hora_inicio
                FROM EVENTO
                WHERE evento_id = :id
            ");
            $stmt->execute([':id' => $id]);
            $evento = $stmt->fetch();

            if (!$evento) {
                responderJson(['sucesso' => false, 'mensagem' => 'Evento não encontrado.'], 404);
            }
            
            $fuso = new DateTimeZone('America/Sao_Paulo');

            $inicioEvento = new DateTimeImmutable($evento['evento_data'] . ' ' . $evento['evento_hora_inicio'], $fuso);

            $agora = new DateTimeImmutable('now', $fuso);

            if ($agora < $inicioEvento) {

                responderJson(['sucesso' => false, 'mensagem' => 'Este evento ainda não atingiu o horário previsto de início.'], 400);

            }

            if ($evento['evento_status'] === 'CONCLUIDO') {
                responderJson(['sucesso' => false, 'mensagem' => 'Não é possível cancelar um evento já concluído.'], 400);
            }
            
            if (!in_array($evento['evento_status'], ['PENDENTE', 'EM_ANDAMENTO'], true)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Este evento não pode ser cancelado nesta situação.' ], 400);
            }

            $pdo->prepare("
                UPDATE EVENTO
                SET evento_status = 'CANCELADO',
                    evento_hora_fim = NULL,
                    evento_concluido_por = NULL
                WHERE evento_id = :id
            ")->execute([':id' => $id]);

            registrarLog($pdo, $usuario['id'], 'CANCELAR_EVENTO', 'EVENTO', $id, "Cancelou o evento '{$evento['evento_descricao']}'.");
            responderJson(['sucesso' => true, 'mensagem' => 'Evento cancelado com sucesso.']);
        }

        responderJson(['sucesso' => false, 'mensagem' => 'Ação inválida.'], 400);
    }
    responderJson(['sucesso' => false, 'mensagem' => 'Método não permitido.'], 405);

} catch (Throwable $e) {
    error_log('Erro em api/eventos.php: ' . $e->getMessage());
    responderJson(['sucesso' => false, 'mensagem' => 'Erro ao processar operação de eventos.'], 500);
}