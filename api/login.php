<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJson(['sucesso' => false, 'mensagem' => 'Método não permitido.'], 405);
}

validarTokenCsrf();

$input = [];

if (isset($_SERVER['CONTENT_TYPE']) && str_contains(strtolower($_SERVER['CONTENT_TYPE']), 'application/json')) {
    $input = lerJsonRequisicao();
}

$usernameRecebido = $input['user'] ?? $_POST['user'] ?? '';
$senha = $input['password'] ?? $_POST['password'] ?? '';

if (!is_string($usernameRecebido) || !is_string($senha)) {
    responderJson(['sucesso' => false, 'mensagem' => 'Usuário ou senha inválidos.'], 400);
}

$username = strtolower(trim($usernameRecebido));

if ($username === '' || mb_strlen($username, 'UTF-8') > 50 || !preg_match('/^[a-z0-9]+(?:\.[a-z0-9]+)*$/', $username)) {
    responderJson(['sucesso' => false, 'mensagem' => 'Informe um username válido.'], 400);
}

if ($senha === '' || strlen($senha) > 72) {
    responderJson(['sucesso' => false, 'mensagem' => 'Informe uma senha válida.'], 400);
}

try {
    $pdo = getConexao();

    $sql = "SELECT 
                usuario_id,
                usuario_nome_completo,
                usuario_username,
                usuario_senha_hash,
                usuario_perfil,
                usuario_status,
                usuario_deve_trocar_senha
            FROM USUARIO
            WHERE usuario_username = :username
            LIMIT 1";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':username' => $username]);
    $usuario = $stmt->fetch();

    if (!$usuario || !password_verify($senha, $usuario['usuario_senha_hash'])) {
        registrarLog($pdo, $usuario['usuario_id'] ?? null, 'LOGIN_FALHA', 'USUARIO', $usuario['usuario_id'] ?? null, "Tentativa de login inválida para o usuário '{$username}'.");
        responderJson(['sucesso' => false, 'mensagem' => 'Usuário ou senha inválidos.'], 401);
    }

    if ((int)$usuario['usuario_status'] !== 1) {
        registrarLog($pdo, (int)$usuario['usuario_id'], 'LOGIN_BLOQUEADO', 'USUARIO', (int)$usuario['usuario_id'], "Tentativa de login de usuário inativo '{$username}'.");
        responderJson(['sucesso' => false, 'mensagem' => 'Usuário inativo. Procure a liderança ou administração.'], 403);
    }

    session_regenerate_id(true);

    $rotas = [
        'ADMINISTRADOR' => 'paineis/admin.php',
        'LIDERANCA'     => 'paineis/leader.php',
        'MEMBRO'        => 'paineis/member.php'
    ];

    $deveTrocarSenha = ((int)$usuario['usuario_deve_trocar_senha'] === 1);

    $_SESSION['usuario'] = [
        'id'                => (int)$usuario['usuario_id'],
        'nome'              => $usuario['usuario_nome_completo'],
        'username'          => $usuario['usuario_username'],
        'perfil'            => $usuario['usuario_perfil'],
        'deve_trocar_senha' => $deveTrocarSenha,
        'destino'           => $rotas[$usuario['usuario_perfil']] ?? 'index.php'
    ];

    registrarLog($pdo, (int)$usuario['usuario_id'], 'LOGIN_SUCESSO', 'USUARIO', (int)$usuario['usuario_id'], "Login realizado com sucesso.");

    responderJson(['sucesso' => true, 'deve_trocar_senha' => $deveTrocarSenha,'destino' => $_SESSION['usuario']['destino'],
        'usuario' => ['id' => $_SESSION['usuario']['id'], 'nome' => $_SESSION['usuario']['nome'],
            'username' => $_SESSION['usuario']['username'], 'perfil'   => $_SESSION['usuario']['perfil']]]);
} catch (Throwable $e) {
    error_log('Erro em api/login.php: ' . $e->getMessage());
    responderJson(['sucesso' => false, 'mensagem' => 'Erro interno ao processar login.'], 500);
}