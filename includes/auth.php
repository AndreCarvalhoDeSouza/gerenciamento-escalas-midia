<?php
if (session_status() === PHP_SESSION_NONE) {

    $httpsAtivo = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ) || (($_SERVER['SERVER_PORT'] ?? '') == 443);

    ini_set('session.use_strict_mode', '1');

    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $httpsAtivo, 'httponly' => true, 'samesite' => 'Lax']);

    session_start();
}

require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/functions.php';

obterTokenCsrf();

function responderJson(array $dados, int $statusHttp = 200): void {
    http_response_code($statusHttp);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

function obterIpCliente(): string {
    return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45);
}

function registrarLog(PDO $pdo, ?int $usuarioId, string $acao, ?string $tabela, ?int $registroId, string $descricao): void {
    $sql = "INSERT INTO LOG_AUDITORIA 
                (usuario_id, log_acao, log_tabela, log_registro_id, log_descricao, log_data_hora, log_ip)
            VALUES 
                (:usuario_id, :acao, :tabela, :registro_id, :descricao, :data_hora, :ip)";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':usuario_id'  => $usuarioId,
        ':acao'        => $acao,
        ':tabela'      => $tabela,
        ':registro_id' => $registroId,
        ':descricao'   => $descricao,
        ':data_hora'   => agoraUtc(),
        ':ip'          => obterIpCliente()
    ]);
}

function exigirAutenticacao(array $perfisPermitidos = [], bool $permitirTrocaSenhaPendente = false): array {

    validarTokenCsrf();

    if (empty($_SESSION['usuario'])) {
        responderJson(['sucesso' => false, 'mensagem' => 'Sessão expirada ou não autenticada.'], 401);
    }

    $usuario = $_SESSION['usuario'];

    $pdo = getConexao();

    $stmt = $pdo->prepare("
        SELECT
            usuario_status,
            usuario_perfil,
            usuario_deve_trocar_senha
        FROM USUARIO
        WHERE usuario_id = :id
        LIMIT 1
    ");

    $stmt->execute([
        ':id' => $usuario['id']
    ]);

    $dadosAtuais = $stmt->fetch();

    if (!$dadosAtuais || (int)$dadosAtuais['usuario_status'] !== 1) {

        $_SESSION = [];
        session_destroy();

        responderJson(['sucesso' => false, 'mensagem' => 'Sua conta está inativa ou não está disponível.'], 401);
    }

    $usuario['perfil'] = $dadosAtuais['usuario_perfil'];

    $usuario['deve_trocar_senha'] = ((int)$dadosAtuais['usuario_deve_trocar_senha'] === 1);

    $_SESSION['usuario'] = $usuario;

    if (!$permitirTrocaSenhaPendente && $usuario['deve_trocar_senha']) {
        responderJson(['sucesso' => false, 'deve_trocar_senha' => true, 
        'mensagem' => 'É obrigatório alterar a senha antes de acessar o sistema.'], 403);
    }

    if (!empty($perfisPermitidos) && !in_array($usuario['perfil'], $perfisPermitidos, true) ) {
        responderJson(['sucesso' => false, 'mensagem' => 'Acesso negado para o seu perfil.'], 403);
    }

    return $usuario;
}

function exigirAcessoPagina(array $perfisPermitidos = []): array {
    if (empty($_SESSION['usuario'])) {
        header('Location: ../index.php');
        exit;
    }

    $usuario = $_SESSION['usuario'];

    if (!empty($usuario['deve_trocar_senha'])) {
        header('Location: ../index.php');
        exit;
    }

    if (!empty($perfisPermitidos) && !in_array($usuario['perfil'], $perfisPermitidos, true)) {
        $destino = '../' . ($usuario['destino'] ?? 'index.php');
        header('Location: ' . $destino);
        exit;
    }

    return $usuario;
}