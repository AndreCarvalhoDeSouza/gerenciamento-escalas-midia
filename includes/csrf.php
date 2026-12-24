<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function obterTokenCsrf(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validarTokenCsrf(): void {
    $metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    // Apenas requisições que alteram estado exigem token CSRF
    if (!in_array($metodo, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
        return;
    }

    $tokenSessao = $_SESSION['csrf_token'] ?? '';
    $tokenHeader = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

    if ($tokenSessao === '' || $tokenHeader === '' || !hash_equals($tokenSessao, $tokenHeader)) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['sucesso' => false, 
        'mensagem' => 'Token de segurança inválido ou expirado. Recarregue a página e tente novamente.'], 
        JSON_UNESCAPED_UNICODE);
        exit;
    }
}