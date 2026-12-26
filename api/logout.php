<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJson(['sucesso' => false,  'mensagem' => 'Método não permitido.'], 405);
}

validarTokenCsrf();

if (!empty($_SESSION['usuario'])) {

    try {
        $pdo = getConexao();

        registrarLog($pdo, $_SESSION['usuario']['id'], 'LOGOUT', 'USUARIO', $_SESSION['usuario']['id'], 'Logout realizado.');

    } catch (Throwable $e) {
        error_log('Erro ao registrar logout: ' . $e->getMessage());
    }
}

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();

    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}

session_destroy();

responderJson(['sucesso' => true]);