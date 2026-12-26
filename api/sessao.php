<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responderJson(['sucesso' => false, 'mensagem' => 'Método não permitido.'], 405);
}

$usuario = exigirAutenticacao([], false);

responderJson(['sucesso' => true, 'usuario' => ['id' => $usuario['id'], 'nome' => $usuario['nome'],
        'username' => $usuario['username'], 'perfil' => $usuario['perfil']]]);