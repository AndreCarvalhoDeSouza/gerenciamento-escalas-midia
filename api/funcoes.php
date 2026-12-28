<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

$usuario = exigirAutenticacao(['ADMINISTRADOR', 'LIDERANCA']);
$pdo = getConexao();
$metodo = $_SERVER['REQUEST_METHOD'];

try {
    if ($metodo === 'GET') {
        $funcoes = $pdo->query("SELECT funcao_id, funcao_descricao, funcao_status FROM FUNCAO ORDER BY funcao_id ASC")->fetchAll();
        responderJson(['sucesso' => true, 'dados' => $funcoes]);
    }

    if ($metodo === 'POST') {


        if ($usuario['perfil'] !== 'ADMINISTRADOR') {
            responderJson(['sucesso' => false, 'mensagem' => 'Apenas administradores podem gerenciar funções.'], 403);
        }
        
        $input = lerJsonRequisicao();
        $acao = $input['acao'] ?? '';

        if($acao === 'criar') {
            $nome = $input['nomeFuncao'] ?? null;

            if (!is_string($nome) || !in_array($nome, ['Datashow', 'Live'], true)) {
                responderJson(['sucesso' => false, 'mensagem' => "Apenas as funções Datashow e Live são permitidas."], 400);
            }

            $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM FUNCAO WHERE funcao_descricao = :desc");
            $stmtCheck->execute([':desc' => $nome]);
            if ((int)$stmtCheck->fetchColumn() > 0) {
                responderJson(['sucesso' => false, 'mensagem' => "A função '{$nome}' já está cadastrada."], 409);
            }

            $stmtIns = $pdo->prepare("INSERT INTO FUNCAO (funcao_descricao, funcao_status) VALUES (:desc, 1)");
            $stmtIns->execute([':desc' => $nome]);
            $novoId = (int)$pdo->lastInsertId();

            registrarLog($pdo, $usuario['id'], 'CRIAR_FUNCAO', 'FUNCAO', $novoId, "Cadastrou a função '{$nome}'.");
            responderJson(['sucesso' => true, 'mensagem' => 'Função cadastrada com sucesso!']);
        }

        if ($acao === 'toggle_status') {
            $idRecebido = $input['funcao_id'] ?? null;

            if (!validarIdPositivo($idRecebido)) {
                responderJson([
                    'sucesso' => false,
                    'mensagem' => 'Identificador da função inválido.'
                ], 400);
            }

            $id = (int)$idRecebido;

            $stmt = $pdo->prepare("SELECT funcao_descricao, funcao_status FROM FUNCAO WHERE funcao_id = :id");
            $stmt->execute([':id' => $id]);
            $funcao = $stmt->fetch();

            if (!$funcao) {
                responderJson(['sucesso' => false, 'mensagem' => 'Função não encontrada.'], 404);
            }

            $novoStatus = ((int)$funcao['funcao_status'] === 1) ? 0 : 1;
            $pdo->prepare("UPDATE FUNCAO SET funcao_status = :st WHERE funcao_id = :id")
                ->execute([':st' => $novoStatus, ':id' => $id]);

            $texto = $novoStatus === 1 ? 'ativada' : 'inativada';
            registrarLog($pdo, $usuario['id'], 'ALTERAR_STATUS_FUNCAO', 'FUNCAO', $id, "Função '{$funcao['funcao_descricao']}' foi {$texto}.");

            responderJson(['sucesso' => true, 'mensagem' => "Função {$texto} com sucesso."]);
        }
        responderJson(['sucesso' => false, 'mensagem' => 'Ação inválida.'], 400);
    }

    responderJson(['sucesso' => false, 'mensagem' => 'Método não permitido.'], 405);
    
} catch (Throwable $e) {

    error_log('Erro em api/funcoes.php: ' . $e->getMessage());
    responderJson(['sucesso' => false, 'mensagem' => 'Erro ao processar operação de funções.'], 500);
}