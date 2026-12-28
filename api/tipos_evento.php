<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

$usuario = exigirAutenticacao(['ADMINISTRADOR', 'LIDERANCA']);
$pdo = getConexao();
$metodo = $_SERVER['REQUEST_METHOD'];

try {
    if ($metodo === 'GET') {
        $apenasAtivos = isset($_GET['ativos']) && $_GET['ativos'] === '1';
        $sql = "SELECT tipo_evento_id, tipo_evento_descricao, tipo_evento_status 
        FROM TIPO_EVENTO";
        if ($apenasAtivos) {
            $sql .= " WHERE tipo_evento_status = 1";
        }
        $sql .= " ORDER BY tipo_evento_id ASC";

        $tipos = $pdo->query($sql)->fetchAll();
        responderJson(['sucesso' => true, 'dados' => $tipos]);
    }

    if ($metodo === 'POST') {
        if ($usuario['perfil'] !== 'ADMINISTRADOR') {
            responderJson(['sucesso' => false, 'mensagem' => 'Apenas administradores podem gerenciar tipos de eventos.'], 403);
        }

        $input = lerJsonRequisicao();
        $acao = $input['acao'] ?? '';

        if ($acao === 'criar') {
            $descricao = exigirTexto($input['descricaoTipoEvento'] ?? null, 'Descrição do tipo de evento', 100, true, 2);

            $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM TIPO_EVENTO WHERE tipo_evento_descricao = :desc");
            $stmtCheck->execute([':desc' => $descricao]);
            if ((int)$stmtCheck->fetchColumn() > 0) {
                responderJson(['sucesso' => false, 'mensagem' => 'Já existe um tipo de evento com essa descrição.'], 409);
            }

            $stmtIns = $pdo->prepare("INSERT INTO TIPO_EVENTO (tipo_evento_descricao, tipo_evento_status) VALUES (:desc, 1)");
            $stmtIns->execute([':desc' => $descricao]);
            $novoId = (int)$pdo->lastInsertId();

            registrarLog($pdo, $usuario['id'], 'CRIAR_TIPO_EVENTO', 'TIPO_EVENTO', $novoId, "Cadastrou tipo de evento '{$descricao}'.");
            responderJson(['sucesso' => true, 'mensagem' => 'Tipo de evento cadastrado com sucesso!']);
        }

        if ($acao === 'editar') {
            $idRecebido = $input['tipo_evento_id'] ?? null;

            if (!validarIdPositivo($idRecebido)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Identificador do tipo de evento inválido.'], 400);
            }

            $id = (int)$idRecebido;

            $descricao = exigirTexto($input['descricaoTipoEvento'] ?? null, 'Descrição do tipo de evento', 100, true, 2);
            
            $stmtExiste = $pdo->prepare("
                SELECT tipo_evento_id
                FROM TIPO_EVENTO
                WHERE tipo_evento_id = :id
            ");

            $stmtExiste->execute([':id' => $id]);

            if (!$stmtExiste->fetchColumn()) {
                responderJson(['sucesso' => false, 'mensagem' => 'Tipo de evento não encontrado.'], 404);
            }

            $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM TIPO_EVENTO WHERE tipo_evento_descricao = :desc AND tipo_evento_id <> :id");
            $stmtCheck->execute([':desc' => $descricao, ':id' => $id]);
            if ((int)$stmtCheck->fetchColumn() > 0) {
                responderJson(['sucesso' => false, 'mensagem' => 'Já existe outro tipo de evento com essa descrição.'], 409);
            }

            $pdo->prepare("UPDATE TIPO_EVENTO SET tipo_evento_descricao = :desc WHERE tipo_evento_id = :id")
                ->execute([':desc' => $descricao, ':id' => $id]);

            registrarLog($pdo, $usuario['id'], 'EDITAR_TIPO_EVENTO', 'TIPO_EVENTO', $id, "Editou tipo de evento #{$id} para '{$descricao}'.");
            responderJson(['sucesso' => true, 'mensagem' => 'Tipo de evento atualizado com sucesso!']);
        }

        if ($acao === 'toggle_status') {
            $idRecebido = $input['tipo_evento_id'] ?? null;

            if (!validarIdPositivo($idRecebido)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Identificador do tipo de evento inválido.'], 400);
            }

            $id = (int)$idRecebido;

            $stmt = $pdo->prepare("SELECT tipo_evento_descricao, tipo_evento_status FROM TIPO_EVENTO WHERE tipo_evento_id = :id");
            $stmt->execute([':id' => $id]);
            $tipo = $stmt->fetch();

            if (!$tipo) {
                responderJson(['sucesso' => false, 'mensagem' => 'Tipo de evento não encontrado.'], 404);
            }

            $novoStatus = ((int)$tipo['tipo_evento_status'] === 1) ? 0 : 1;
            $pdo->prepare("UPDATE TIPO_EVENTO SET tipo_evento_status = :st WHERE tipo_evento_id = :id")
                ->execute([':st' => $novoStatus, ':id' => $id]);

            $texto = $novoStatus === 1 ? 'ativado' : 'inativado';
            registrarLog($pdo, $usuario['id'], 'ALTERAR_STATUS_TIPO_EVENTO', 'TIPO_EVENTO', $id, "Tipo de evento '{$tipo['tipo_evento_descricao']}' foi {$texto}.");

            responderJson(['sucesso' => true, 'mensagem' => "Tipo de evento {$texto} com sucesso."]);
        }
        responderJson(['sucesso' => false, 'mensagem' => 'Ação inválida.'], 400);
    }
    responderJson(['sucesso' => false, 'mensagem' => 'Método não permitido.'], 405);

} catch (Throwable $e) {
    error_log('Erro em api/tipos_evento.php: ' . $e->getMessage());
    responderJson(['sucesso' => false, 'mensagem' => 'Erro ao processar operação de tipos de evento.'], 500);
}