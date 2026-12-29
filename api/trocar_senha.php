<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJson(['sucesso' => false, 'mensagem' => 'Método não permitido.'], 405);
}

// Permite acesso mesmo com troca de senha pendente
$usuarioSessao = exigirAutenticacao([], true);


$input = lerJsonRequisicao();

$novaSenha = $input['nova_senha'] ?? null;
$confirmarSenha = $input['confirmar_senha'] ?? null;

if (!validarSenhaForte($novaSenha)|| strlen($novaSenha) > 72) {
    responderJson(['sucesso' => false,
        'mensagem' => 'A senha deve ter no mínimo 8 caracteres, contendo pelo menos uma letra maiúscula, uma letra minúscula, um número e um caractere especial. O limite é de 72 bytes.'
    ], 400);
}

if (!is_string($confirmarSenha)) {
    responderJson(['sucesso' => false, 'mensagem' => 'Confirmação de senha inválida.'], 400);
}

if ($novaSenha !== $confirmarSenha) {
    responderJson(['sucesso' => false, 'mensagem' => 'A confirmação da senha não confere.'], 400);
}

try {
    $pdo = getConexao();

    // Impede reutilizar a mesma senha provisória
    $stmtAtual = $pdo->prepare("SELECT usuario_senha_hash FROM USUARIO WHERE usuario_id = :id");
    $stmtAtual->execute([':id' => $usuarioSessao['id']]);
    $hashAtual = $stmtAtual->fetchColumn();

    if ($hashAtual && password_verify($novaSenha, $hashAtual)) {
        responderJson(['sucesso' => false, 'mensagem' => 'A nova senha deve ser diferente da senha atual.'], 400);
    }

    $novoHash = password_hash($novaSenha, PASSWORD_DEFAULT);

    $stmtUpd = $pdo->prepare("
        UPDATE USUARIO 
        SET usuario_senha_hash = :hash,
            usuario_deve_trocar_senha = 0
        WHERE usuario_id = :id
    ");
    $stmtUpd->execute([
        ':hash' => $novoHash,
        ':id'   => $usuarioSessao['id']
    ]);

    $_SESSION['usuario']['deve_trocar_senha'] = false;

    registrarLog($pdo, $usuarioSessao['id'], 'TROCA_SENHA', 'USUARIO', $usuarioSessao['id'], 'Usuário realizou a troca obrigatória de senha.');

    responderJson(['sucesso'  => true, 'mensagem' => 'Senha alterada com sucesso!', 'destino'  => $_SESSION['usuario']['destino']]);
} catch (Throwable $e) {
    error_log('Erro em api/trocar_senha.php: ' . $e->getMessage());
    responderJson(['sucesso' => false, 'mensagem' => 'Erro ao atualizar a senha.'], 500);
}