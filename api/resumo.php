<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responderJson(['sucesso' => false, 'mensagem' => 'Método não permitido.'], 405);
}

$usuario = exigirAutenticacao(['ADMINISTRADOR', 'LIDERANCA', 'MEMBRO']);
$pdo = getConexao();

try {
    $eventosFuturos = (int)$pdo->query("SELECT COUNT(*) FROM EVENTO WHERE evento_status IN ('PENDENTE', 'EM_ANDAMENTO')")->fetchColumn();

    if ($usuario['perfil'] === 'MEMBRO') {
        $stmtMinhas = $pdo->prepare("
            SELECT COUNT(*) FROM ESCALA es
            JOIN EVENTO ev ON ev.evento_id = es.evento_id
            WHERE es.usuario_id = :uid AND ev.evento_status IN ('PENDENTE', 'EM_ANDAMENTO') AND es.escala_status <> 'RECUSADA'
        ");
        $stmtMinhas->execute([':uid' => $usuario['id']]);
        $minhasEscalas = (int)$stmtMinhas->fetchColumn();

        $stmtTrocasParaMim = $pdo->prepare("
            SELECT COUNT(*) FROM SOLICITACAO_TROCA
            WHERE usuario_destino_id = :uid AND solicitacao_troca_status = 'AGUARDANDO_SUBSTITUTO'
        ");
        $stmtTrocasParaMim->execute([':uid' => $usuario['id']]);
        $trocasParaAceitar = (int)$stmtTrocasParaMim->fetchColumn();

        responderJson(['sucesso' => true, 'usuario' => $usuario['nome'], 'cards'   => [
                ['titulo' => 'Minhas Próximas Escalas', 'valor' => $minhasEscalas, 'cor' => 'primary'],
                ['titulo' => 'Eventos Ativos', 'valor' => $eventosFuturos, 'cor' => 'success'],
                ['titulo' => 'Trocas Aguardando Meu Aceite', 'valor' => $trocasParaAceitar, 'cor' => 'warning']]]);
    }

    $membrosAtivos = (int)$pdo->query("SELECT COUNT(*) FROM USUARIO WHERE usuario_status = 1")->fetchColumn();
    $escalasPendentes = (int)$pdo->query("SELECT COUNT(*) FROM ESCALA WHERE escala_status = 'AGUARDANDO_ACEITE'")->fetchColumn();
    $trocasLideranca = (int)$pdo->query("SELECT COUNT(*) FROM SOLICITACAO_TROCA WHERE solicitacao_troca_status = 'AGUARDANDO_LIDERANCA'")->fetchColumn();

    responderJson(['sucesso' => true, 'usuario' => $usuario['nome'], 'cards'   => [
            ['titulo' => 'Membros Ativos', 'valor' => $membrosAtivos, 'cor' => 'primary'],
            ['titulo' => 'Eventos Pendentes / Em Andamento', 'valor' => $eventosFuturos, 'cor' => 'success'],
            ['titulo' => 'Escalas Aguardando Aceite', 'valor' => $escalasPendentes, 'cor' => 'info'],
            ['titulo' => 'Trocas Aguardando Liderança', 'valor' => $trocasLideranca, 'cor' => 'warning']]]);
} catch (Throwable $e) {
    error_log('Erro em api/resumo.php: ' . $e->getMessage());
    responderJson(['sucesso' => false, 'mensagem' => 'Erro ao carregar resumo.'], 500);
}