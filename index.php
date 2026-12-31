<?php
require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['usuario']) && empty($_SESSION['usuario']['deve_trocar_senha'])) {
    $destino = $_SESSION['usuario']['destino'] ?? 'paineis/member.php';
    header('Location: ' . $destino);
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
	<meta name="csrf-token" content="<?= htmlspecialchars(obterTokenCsrf(), ENT_QUOTES, 'UTF-8') ?>">
    <title>Sistema de Gerenciamento de Escalas</title>
    <link rel="icon" type="image/jpeg" href="images/icon-ad-toledo.jpg">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="bg-white py-2 px-3 px-sm-3 shadow-sm">
        <div class="d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center">
                <button class="btn btn-outline-light border-0 me-1 me-sm-2 invisible" 
                type="button" tabindex="-1" aria-hidden="true">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <span class="navbar-brand mb-0 fw-bold header-title text-wrap">
                    Sistema de Gerenciamento de Escalas
                </span>
            </div>
            <img src="images/icon-ad-toledo.jpg" alt="Logo Assembleia de Deus"
            height="34" class="ms-2">
        </div>
    </header>

    <main>
        <div class="login-screen">
            <div class="card login-card p-3 p-sm-4">
                <div class="card-body">

                    <div class="login-icon-header">
                        <i class="fa-solid fa-user-shield"></i>
                    </div>
                    <h4 class="text-center fw-bold mb-1">Acesso ao sistema</h4>
                    <p class="text-center text-muted small mb-4">Insira suas credenciais para continuar</p>

                     <div id="loginAlert" class="alert alert-danger d-none py-2 small text-center" role="alert">
                        Usuário ou senha inválidos.
                    </div>

                    <form class="login-form" id="loginForm" method="POST">
                        <div class="input-group mb-3">
                            <span class="input-group-text bg-light">
                                <i class="fa-solid fa-user"></i>
                            </span>
                            <div class="form-floating">
                                <input type="text" name="user" id="user" 
                                class="form-control" placeholder="Usuário" required>
                                <label for="user">Usuário</label>
                            </div>
                        </div>

                        <div class="input-group mb-4">
                            <span class="input-group-text bg-light">
                                <i class="fa-solid fa-lock"></i>
                            </span>
                            <div class="form-floating">
                                <input type="password" name="password" id="password"
                                class="form-control" placeholder="Senha" required>
                                <label for="password">Senha</label>
                            </div>
                        </div>

                        <div class="mb-3">
                            <button type="submit" id ="btnEntrar"
                            class="btn btn-primary w-100 py-2 fw-semibold">
                                Entrar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>
	
	<div class="modal fade" id="modalTrocarSenha" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Primeiro Acesso - Alterar Senha</h5>
                </div>
                <form id="formTrocarSenha">
                    <div class="modal-body">
                        <p class="small text-muted">Por segurança, defina uma nova senha pessoal (mínimo de 8 caracteres, com maiúscula, minúscula, número e caractere especial) para continuar.</p>
                        <div id="trocaSenhaAlert" class="alert alert-danger d-none py-2 small"></div>
                        <div class="mb-3">
                            <label for="novaSenha" class="form-label">Nova Senha</label>
                            <div class="input-group">
                                <input type="password" id="novaSenha" class="form-control" minlength="8" maxlength="72" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="confirmarSenha" class="form-label">Confirmar Nova Senha</label>
                            <div class="input-group">
                                <input type="password" id="confirmarSenha" class="form-control" minlength="8" maxlength="72" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-primary w-100">Salvar Nova Senha e Entrar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <footer class="text-center text-muted small py-3">
        <p class="mb-1">&copy; Assembleia de Deus em Toledo. Todos os direitos reservados.</p>
        <p class="mb-0">Desenvolvido por: André Carvalho de Souza</p>
    </footer>
	
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
</body>
</html>