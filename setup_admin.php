<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$mensagem = '';
$tipoAlerta = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$nome = $_POST['nome'] ?? null;
	$username = $_POST['username'] ?? null;
	$email = $_POST['email'] ?? '';
	$whatsapp = $_POST['whatsapp'] ?? '';
	$senha = $_POST['senha'] ?? '';

	if (!is_string($nome) || !is_string($username) || !is_string($email) || !is_string($whatsapp) || !is_string($senha)) {
		$tipoAlerta = 'danger';
		$mensagem = 'Os dados informados possuem formato inválido.';

	} else {
		$nome = trim($nome);
		$username = strtolower(trim($username));
		$email = trim($email);
		$whatsapp = trim($whatsapp);

		if (!validarTexto($nome, 150, true, 3)) {
			$tipoAlerta = 'danger';
			$mensagem = 'Informe um nome completo válido, com até 150 caracteres.';

		} elseif (!validarTexto($username, 50, true, 3) || !preg_match('/^[a-z0-9]+(?:\.[a-z0-9]+)*$/', $username)) {
			$tipoAlerta = 'danger';
			$mensagem = 'Informe um username válido, com até 50 caracteres.';

		} elseif (!validarEmailOpcional($email)) {
			$tipoAlerta = 'danger';
			$mensagem = 'Informe um e-mail válido.';

		} elseif (!validarWhatsappOpcional($whatsapp)) {
			$tipoAlerta = 'danger';
			$mensagem = 'Informe um WhatsApp válido.';

		} elseif (!validarSenhaForte($senha) || strlen($senha) > 72) {
			$tipoAlerta = 'danger';
			$mensagem = 'A senha deve ter no mínimo 8 caracteres, com maiúscula, minúscula, número e caractere especial.';

		} else {
			try {
				$pdo = getConexao();

				$stmtUsername = $pdo->prepare("
					SELECT COUNT(*)
					FROM USUARIO
					WHERE usuario_username = :username
				");
				
				$stmtUsername->execute([':username' => $username]);
				
				if ((int)$stmtUsername->fetchColumn() > 0) {
					$tipoAlerta = 'danger';
					$mensagem = 'Este username já está cadastrado.';
				} else {
					$hash = password_hash($senha, PASSWORD_DEFAULT);

					$sql = "INSERT INTO USUARIO (
								usuario_nome_completo,
								usuario_username,
								usuario_senha_hash,
								usuario_whatsapp,
								usuario_email,
								usuario_perfil,
								usuario_status,
								usuario_deve_trocar_senha
							) VALUES (
								:nome, :username, :hash, :whatsapp, :email, 'ADMINISTRADOR', 1, 0
							)";

					$stmt = $pdo->prepare($sql);
					$stmt->execute([
						':nome'     => $nome,
						':username' => $username,
						':hash'     => $hash,
						':whatsapp' => $whatsapp !== '' ? $whatsapp : null,
						':email'    => $email !== '' ? $email : null
					]);

					$tipoAlerta = 'success';
					$mensagem = "Administrador '{$username}' criado com sucesso! EXCLUA o arquivo setup_admin.php agora.";
				}
			} catch (Throwable $e) {
				$tipoAlerta = 'danger';
				$mensagem = 'Erro ao cadastrar administrador: ' . htmlspecialchars($e->getMessage());
			}
		}
	}
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Setup Inicial - Administrador</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100">
    <div class="card shadow-sm p-4" style="max-width: 460px; width: 100%;">
        <h4 class="fw-bold mb-1">Instalação Inicial</h4>
        <p class="text-muted small mb-3">Cadastro do primeiro Administrador do sistema</p>

        <div class="alert alert-<?= htmlspecialchars($tipoAlerta, ENT_QUOTES, 'UTF-8') ?> small">
			<?= htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') ?>
		</div>

        <form method="POST">
            <div class="mb-2">
                <label class="form-label">Nome Completo</label>
                <input type="text" name="nome" class="form-control" maxlength="150" required>
            </div>
            <div class="mb-2">
                <label class="form-label">Username (Login)</label>
                <input type="text" name="username" class="form-control" maxlength="50" required>
            </div>
            <div class="mb-2">
                <label class="form-label">E-mail (opcional)</label>
                <input type="email" name="email" class="form-control" maxlength="150">
            </div>
            <div class="mb-2">
                <label class="form-label">WhatsApp (opcional)</label>
                <input type="text" name="whatsapp" class="form-control" maxlength="20" placeholder="(45) 99999-9999">
            </div>
            <div class="mb-3">
                <label class="form-label">Senha Inicial (mín. 8 caracteres)</label>
                <input type="password" name="senha" class="form-control" minlength="8" maxlength="72" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Criar Administrador</button>
        </form>
    </div>
</body>
</html>