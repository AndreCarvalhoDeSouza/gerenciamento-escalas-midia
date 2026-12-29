<?php
require_once __DIR__ . '/../includes/auth.php';
$usuario = exigirAcessoPagina(['ADMINISTRADOR']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars(obterTokenCsrf(), ENT_QUOTES, 'UTF-8') ?>">
    <title>Sistema de Gerenciamento de Escalas</title>
    <link rel="icon" type="image/jpeg" href="../images/icon-ad-toledo.jpg">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <header class="bg-white py-2 px-3 shadow-sm">
        <div class="d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center">
                <button class="btn btn-light border-0 me-1 me-sm-2"
                type="button" data-bs-toggle="offcanvas" 
                data-bs-target="#sidebarMenu" aria-controls="sidebarMenu">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <span class="navbar-brand mb-0 fw-bold header-title text-wrap">
                    Sistema de Gerenciamento de Escalas
                </span>
            </div>
            <img src="../images/icon-ad-toledo.jpg" alt="Logo Assembleia de Deus"
            height="34" class="ms-2">
        </div>
    </header>

    <div class="offcanvas offcanvas-start" tabindex="-1" id="sidebarMenu" aria-labelledby="sidebarMenuLabel">
        <div class="offcanvas-header border-bottom">
            <h5 class="offcanvas-title fw-bold" id="sidebarMenuLabel">Menu principal</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" 
            aria-label="Fechar"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column p-3">
            <nav class="mb-auto" aria-label="Menu principal">
                <ul class="nav nav-pills flex-column gap-1">
                    <li class="nav-item">
                        <a href="#tela-home" class="nav-link active" data-bs-toggle="pill" role="tab">
                            <i class="fa-solid fa-house me-2"></i>Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#tela-usuarios" class="nav-link" data-bs-toggle="pill" role="tab">
                            <i class="fa-solid fa-users me-2"></i> Usuários
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#tela-funcoes" class="nav-link" data-bs-toggle="pill" role="tab">
                            <i class="fa-solid fa-briefcase me-2"></i> Funções
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#tela-tipo-evento" class="nav-link" data-bs-toggle="pill" role="tab">
                            <i class="fa-solid fa-tags me-2"></i> Tipos de eventos
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#tela-eventos" class="nav-link" data-bs-toggle="pill" role="tab">
                            <i class="fa-solid fa-calendar-days me-2"></i> Eventos
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#tela-escalas" class="nav-link" data-bs-toggle="pill" role="tab">
                            <i class="fa-solid fa-business-time me-2"></i> Escalas
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#tela-disponibilidades" class="nav-link" data-bs-toggle="pill" role="tab">
                            <i class="fa-solid fa-circle-check me-2"></i> Disponibilidades
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#tela-solicitacoes-troca" class="nav-link" data-bs-toggle="pill" role="tab">
                            <i class="fa-solid fa-right-left me-2"></i> Solicitações de troca
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#tela-logs-auditoria" class="nav-link" data-bs-toggle="pill" role="tab">
                            <i class="fa-solid fa-clock-rotate-left me-2"></i> Logs de auditoria
                        </a>
                    </li>
                </ul>
            </nav>
            <hr>
            <a href="#" onclick="sair()" class="btn btn-outline-danger w-100">
                <i class="fa-solid fa-right-from-bracket me-2"></i> Sair
            </a>
        </div>
    </div>

    <main class="container-fluid flex-column p-3 p-md-4">
        <div class="tab-content">
            <div class="tab-pane fade show active" id="tela-home" role="tabpanel">
                <div class="mb-4">
                    <h2 class="h4 fw-bold mb-1">Resumo Geral</h2>
                    <p class="text-muted mb-0" id="boasVindasHome">Informações da página inicial</p>
                </div>
                <div class="row g-3" id="cardsResumoHome"></div>
            </div>
        
                <div class="tab-pane fade" id="tela-usuarios" role="tabpanel">
                    <div class="card p-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                            <a href="#modalCadastrarUsuario" class="btn btn-primary" data-bs-toggle="modal" role="button">
                                <span class="fw-bold me-1">&#43;</span> Cadastrar Usuário
                            </a>
                        </div>
                        <div class="mb-3">
                            <input type="text" id="campoBuscaUsuario" class="form-control" placeholder="Filtrar usuários por nome ou username...">
                        </div>
                        <div class="table-responsive">
                            <table id="tabelaDadosUsuario" class="table table-hover align-middle text-nowrap">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>Nome</th>
                                        <th>Username</th>
                                        <th>Função</th>
                                        <th>WhatsApp</th>
                                        <th>E-mail</th>
                                        <th>Perfil</th>
                                        <th>Status</th>
                                        <th>Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td colspan="9" class="text-center text-muted py-4">Nenhum usuário cadastrado</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            <div class="tab-pane fade" id="tela-funcoes" role="tabpanel">
                <div class="card p-4">
                    <div class="mb-3">
                        <input type="text" id="campoBuscaFuncao" class="form-control" placeholder="Filtrar funções por nome...">
                    </div>
                    <div class="table-responsive">
                        <table id="tabelaDadosFuncao" class="table table-hover align-middle text-nowrap">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Nome da Função</th>
                                    <th>Status</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">Nenhuma função cadastrada</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="tela-tipo-evento" role="tabpanel">
                <div class="card p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                        <a href="#modalCadastrarTipoEvento" class="btn btn-primary" data-bs-toggle="modal" role="button">
                            <span class="fw-bold me-1">&#43;</span> Cadastrar Tipo de Evento
                        </a>
                    </div>
                    <div class="mb-3">
                        <input type="text" id="campoBuscaTipoEvento" class="form-control" placeholder="Filtrar tipos de eventos por nome...">
                    </div>
                    <div class="table-responsive">
                        <table id="tabelaDadosTipoEvento" class="table table-hover align-middle text-nowrap">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Descrição</th>
                                    <th>Status</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">Nenhum tipo de evento cadastrado</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="tela-eventos" role="tabpanel">
                <div class="card p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                        <a href="#modalCadastrarEvento" class="btn btn-primary" data-bs-toggle="modal" role="button">
                            <span class="fw-bold me-1">&#43;</span> Cadastrar Evento
                        </a>
                    </div>
                    <div class="mb-3">
                        <input type="text" id="campoBuscaEvento" class="form-control" placeholder="Filtrar eventos por descrição ou data...">
                    </div>
                    <div class="table-responsive">
                        <table id="tabelaDadosEvento" class="table table-hover align-middle text-nowrap">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Nome do Evento</th>
                                    <th>Tipo de Evento</th>
                                    <th>Data</th>
                                    <th>Hora Início</th>
                                    <th>Hora Fim</th>
                                    <th>Status</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">Nenhum evento cadastrado</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="tela-escalas" role="tabpanel">
                <div class="card p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                        <a href="#modalCadastrarEscala" class="btn btn-primary" data-bs-toggle="modal" role="button">
                            <span class="fw-bold me-1">&#43;</span> Cadastrar Escala
                        </a>
                    </div>
                    <div class="mb-3">
                        <input type="text" id="campoBuscaEscala" class="form-control" placeholder="Filtrar escalas por usuário, evento, data ou função...">
                    </div>
                    <div class="table-responsive">
                        <table id="tabelaDadosEscala" class="table table-hover align-middle text-nowrap">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Usuário</th>
                                    <th>Evento</th>
                                    <th>Função</th>
                                    <th>Data</th>
                                    <th>Confirmado por</th>
                                    <th>Data Confirmação</th>
                                    <th>Status</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-4">Nenhuma escala cadastrada</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="tela-disponibilidades" role="tabpanel">
                <div class="card p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                        <a href="#modalCadastrarDisponibilidade" class="btn btn-primary"  data-bs-toggle="modal" role="button">
                            <span class="fw-bold me-1">&#43;</span> Cadastrar Disponibilidade
                        </a>
                    </div>
                    <div class="mb-3">
                        <input type="text" id="campoBuscaDisponibilidade" class="form-control" placeholder="Filtrar disponibilidades por usuário, dias da semana e tipo...">
                    </div>
                    <div class="table-responsive">
                        <table id="tabelaDadosDisponibilidade" class="table table-hover align-middle text-nowrap">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Usuário</th>
                                    <th>Tipo</th>
                                    <th>Data</th>
                                    <th>Dia da Semana</th>
                                    <th>Turno</th>
                                    <th>Observações</th>
                                    <th>Situação</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-4">Nenhuma disponibilidade cadastrada</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="tela-solicitacoes-troca" role="tabpanel">
                <div class="card p-4">    
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                        <a href="#modalCadastrarSolicitacaoTroca" class="btn btn-primary" data-bs-toggle="modal" role="button">
                            <span class="fw-bold me-1">&#43;</span> Cadastrar Solicitação de Troca
                        </a>
                    </div>
                    <div class="row">
                        <div class="col-md-10 mb-3">
                            <input type="text" id="campoBuscaDisponibilidade" class="form-control" placeholder="Filtrar disponibilidades por usuário ou situação de acordo com o tipo selecionado ao lado...">
                        </div>
                        <div class="col-md-2 mb-3">
                            <select class="form-select" id="campoFiltroTipoDisponibilidade" name="campoFiltroTipoDisponibilidade">
                                <option value="Recorrente">Recorrente</option>
                                <option value="Pontual">Pontual</option>
                            </select>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table id="tabelaDadosSolicitacaoTroca" class="table table-hover align-middle text-nowrap">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Data da Escala</th>
                                    <th>Evento</th>
                                    <th>Função</th>
                                    <th>Usuário Origem</th>
                                    <th>Usuário Destino</th>
                                    <th>Responsável</th>
                                    <th>Data Solicitação</th>
                                    <th>Data Aceite Substituto</th>
                                    <th>Data Decisão Liderança</th>
                                    <th>Motivo</th>
                                    <th>Status</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td colspan="13" class="text-center text-muted py-4">Nenhuma solicitação cadastrada</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="tela-logs-auditoria" role="tabpanel">
                <div class="card p-4">
                    <div class="mb-3">
                        <input type="text" id="campoBuscaLogsAuditoria" class="form-control" placeholder="Filtrar logs de auditoria por usuário, ação, tabela, registro ou IP...">
                    </div>
                    <div class="table-responsive">
                        <table id="tabelaDadosLogsAuditoria" class="table table-hover align-middle text-nowrap">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Usuário</th>
                                    <th>Ação</th>
                                    <th>Tabela</th>
                                    <th>Registro</th>
                                    <th>Descrição</th>
                                    <th>Data e Hora</th>
                                    <th>IP</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">Nenhum registro de auditoria encontrado</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </main>

    <div class="modal fade" id="modalCadastrarUsuario" tabindex="-1" aria-labelledby="modalUsuarioLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title" id="modalUsuarioLabel">Cadastrar Novo Usuário</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>

                <form id="formCadastrarUsuario" action="" method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="nomeUsuario" class="form-label">Nome Completo</label>
                            <input type="text" class="form-control" id="nomeUsuario" name="nomeUsuario" maxlength="150" placeholder="Digite o nome completo do usuário..." required>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="usernameUsuario" class="form-label">Username (Login)</label>
                                <input type="text" class="form-control" id="usernameUsuario" name="usernameUsuario" maxlength="50" placeholder="Gerado automaticamente..." readonly>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label d-block">Funções</label>

                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" name="funcoes[]" id="funcaoDatashow" value="Datashow">
                                    <label class="form-check-label" for="funcaoDatashow">Datashow</label>
                                </div>

                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" name="funcoes[]" id="funcaoLive" value="Live">
                                    <label class="form-check-label" for="funcaoLive">Live</label>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="whatsappUsuario" class="form-label">WhatsApp</label>
                                <input type="text" class="form-control" id="whatsappUsuario" name="whatsappUsuario" maxlength="20" placeholder="(45) 99999-9999">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="perfilUsuario" class="form-label">Perfil</label>
                                <select class="form-select" id="perfilUsuario" name="perfilUsuario" required>
                                    <option value="MEMBRO">Membro</option>
                                    <option value="LIDERANCA">Líder</option>
                                    <option value="ADMINISTRADOR">Administrador</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="emailUsuario" class="form-label">E-mail</label>
                            <input type="email" class="form-control" id="emailUsuario" name="emailUsuario" maxlength="150" placeholder="Digite o e-mail do usuário...">
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Salvar Cadastro</button>
                    </div>
                </form>

            </div>
        </div>
    </div>

    <div class="modal fade" id="modalCadastrarFuncao" tabindex="-1" aria-labelledby="modalFuncaoLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title" id="modalFuncaoLabel">Cadastrar Nova Função</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>

                <form id="formCadastrarFuncao" action="" method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="nomeFuncao" class="form-label">Função</label>
                            <input type="text" class="form-control" id="nomeFuncao" name="nomeFuncao" placeholder="Digite o nome da função..." required>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Salvar Cadastro</button>
                    </div>
                </form>

            </div>
        </div>
    </div>

    <div class="modal fade" id="modalCadastrarTipoEvento" tabindex="-1" aria-labelledby="modalTipoEventoLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title" id="modalTipoEventoLabel">Cadastrar Novo Tipo de Evento</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>

                <form id="formCadastrarTipoEvento" action="" method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="descricaoTipoEvento" class="form-label">Descrição</label>
                            <input type="text" class="form-control" id="descricaoTipoEvento" name="descricaoTipoEvento" maxlength="100" placeholder="Descreva qual o tipo do evento..." required>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Salvar Cadastro</button>
                    </div>
                </form>

            </div>
        </div>
    </div>

    <div class="modal fade" id="modalCadastrarEvento" tabindex="-1" aria-labelledby="modalEventoLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title" id="modalEventoLabel">Cadastrar Novo Evento</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>

                <form id="formCadastrarEvento" action="" method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="descricaoEvento" class="form-label">Nome do Evento</label>
                            <input type="text" class="form-control" id="descricaoEvento" name="descricaoEvento" maxlength="150" placeholder="Digite o nome do evento..." required>
                        </div>

                        <div class="mb-3">
                            <label for="tipoEvento" class="form-label">Tipo de Evento</label>
                            <select class="form-select" id="tipoEvento" name="tipoEvento" required>
                                <option value="">Selecione o tipo do evento...</option>
                            </select>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="dataEvento" class="form-label">Data</label>
                                <input type="date" class="form-control" id="dataEvento" name="dataEvento" required>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="horaInicioEvento" class="form-label">Hora Início</label>
                                <input type="time" class="form-control" id="horaInicioEvento" name="horaInicioEvento" required>
                            </div>
                        </div>

                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Salvar Cadastro</button>
                    </div>
                </form>

            </div>
        </div>
    </div>

    <div class="modal fade" id="modalCadastrarEscala" tabindex="-1" aria-labelledby="modalEscalaLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title" id="modalEscalaLabel">Cadastrar Nova Escala</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>

                <form id="formCadastrarEscala" action="" method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="eventoEscala" class="form-label">Evento</label>
                            <select class="form-select" id="eventoEscala" name="eventoEscala" required>
                                <option value="">Selecione um evento...</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="usuarioEscala" class="form-label">Usuário</label>
                            <select class="form-select" id="usuarioEscala" name="usuarioEscala" required>
                                <option value="">Selecione um usuário...</option>
                            </select>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="funcaoEscala" class="form-label">Função</label>
                                <select class="form-select" id="funcaoEscala" name="funcaoEscala" required>
                                    <option value="">Selecione uma função...</option>
                                </select>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="dataEscala" class="form-label">Data</label>
                                <input type="date" class="form-control" id="dataEscala" name="dataEscala" required disabled>
                            </div>
                        </div>

                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Salvar Cadastro</button>
                    </div>
                </form>

            </div>
        </div>
    </div>

    <div class="modal fade" id="modalCadastrarDisponibilidade" tabindex="-1" aria-labelledby="modalDisponibilidadeLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title" id="modalDisponibilidadeLabel">Cadastrar Disponibilidade</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>

                <form id="formCadastrarDisponibilidade" action="" method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="usuarioDisponibilidade" class="form-label">Usuário</label>
                            <select class="form-select" id="usuarioDisponibilidade" name="usuarioDisponibilidade" required>
                                <option value="">Selecione um usuário...</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label d-block">Status</label>
                            <input type="hidden" id="statusDisponibilidade" name="statusDisponibilidade" value="DISPONIVEL" required>

                            <div class="d-flex gap-2 grupo-status">
                                <span class="badge rounded-pill bg-success px-3 py-2 fs-6 border border-2 border-dark shadow-sm status-opcao" data-valor="DISPONIVEL" >
                                    DISPONÍVEL
                                </span>

                                <span class="badge rounded-pill bg-danger opacity-50 px-3 py-2 fs-6 status-opcao" data-valor="INDISPONIVEL" >
                                    INDISPONÍVEL
                                </span>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="tipoDisponibilidade" class="form-label">Tipo</label>
                                <select class="form-select" id="tipoDisponibilidade" name="tipoDisponibilidade" required>
                                    <option value="">Selecione um tipo...</option>
                                    <option value="Pontual">Pontual</option>
                                    <option value="Recorrente">Recorrente</option>
                                </select>
                            </div>

                            <div class="col-md-6 mb-3 d-none" id="blocoPontual">
                                <label for="dataPontual" class="form-label">Data</label>
                                <input type="date" class="form-control" id="dataPontual" name="dataPontual">
                            </div>
                        </div>

                        <div id="blocoRecorrente" class="mb-3 d-none border-top pt-3 mt-1">
                            <label class="form-label fw-bold mb-2">Dias e turnos disponíveis:</label>
                            <div class="table-responsive">
                                <table class="table table-bordered table-sm text-center align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-start">Dia</th>
                                            <th>Manhã</th>
                                            <th>Tarde</th>
                                            <th>Noite</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td class="text-start">Segunda-feira</td>
                                            <td><input class="form-check-input" type="checkbox" name="recorrencia[seg][]" value="MANHA"></td>
                                            <td><input class="form-check-input" type="checkbox" name="recorrencia[seg][]" value="TARDE"></td>
                                            <td><input class="form-check-input" type="checkbox" name="recorrencia[seg][]" value="NOITE"></td>
                                        </tr>
                                        <tr>
                                            <td class="text-start">Terça-feira</td>
                                            <td><input class="form-check-input" type="checkbox" name="recorrencia[ter][]" value="MANHA"></td>
                                            <td><input class="form-check-input" type="checkbox" name="recorrencia[ter][]" value="TARDE"></td>
                                            <td><input class="form-check-input" type="checkbox" name="recorrencia[ter][]" value="NOITE"></td>
                                        </tr>
                                        <tr>
                                            <td class="text-start">Quarta-feira</td>
                                            <td><input class="form-check-input" type="checkbox" name="recorrencia[qua][]" value="MANHA"></td>
                                            <td><input class="form-check-input" type="checkbox" name="recorrencia[qua][]" value="TARDE"></td>
                                            <td><input class="form-check-input" type="checkbox" name="recorrencia[qua][]" value="NOITE"></td>
                                        </tr>
                                        <tr>
                                            <td class="text-start">Quinta-feira</td>
                                            <td><input class="form-check-input" type="checkbox" name="recorrencia[qui][]" value="MANHA"></td>
                                            <td><input class="form-check-input" type="checkbox" name="recorrencia[qui][]" value="TARDE"></td>
                                            <td><input class="form-check-input" type="checkbox" name="recorrencia[qui][]" value="NOITE"></td>
                                        </tr>
                                        <tr>
                                            <td class="text-start">Sexta-feira</td>
                                            <td><input class="form-check-input" type="checkbox" name="recorrencia[sex][]" value="MANHA"></td>
                                            <td><input class="form-check-input" type="checkbox" name="recorrencia[sex][]" value="TARDE"></td>
                                            <td><input class="form-check-input" type="checkbox" name="recorrencia[sex][]" value="NOITE"></td>
                                        </tr>
                                        <tr>
                                            <td class="text-start">Sábado</td>
                                            <td><input class="form-check-input" type="checkbox" name="recorrencia[sab][]" value="MANHA"></td>
                                            <td><input class="form-check-input" type="checkbox" name="recorrencia[sab][]" value="TARDE"></td>
                                            <td><input class="form-check-input" type="checkbox" name="recorrencia[sab][]" value="NOITE"></td>
                                        </tr>
                                        <tr>
                                            <td class="text-start">Domingo</td>
                                            <td><input class="form-check-input" type="checkbox" name="recorrencia[dom][]" value="MANHA"></td>
                                            <td><input class="form-check-input" type="checkbox" name="recorrencia[dom][]" value="TARDE"></td>
                                            <td><input class="form-check-input" type="checkbox" name="recorrencia[dom][]" value="NOITE"></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <hr>
                        </div>

                        <div class="mb-3">
                            <label for="observacoesDisponibilidade" class="form-label">Observações</label>
                            <textarea class="form-control" id="observacoesDisponibilidade" name="observacoesDisponibilidade" maxlength="255" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Salvar Cadastro</button>
                    </div>
                </form>

            </div>
        </div>        
    </div>

    <div class="modal fade" id="modalCadastrarSolicitacaoTroca" tabindex="-1" aria-labelledby="modalSolicitacaoTrocaLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title" id="modalSolicitacaoTrocaLabel">Cadastrar Solicitação de Troca</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>

                <form id="formCadastrarSolicitacaoTroca" action="" method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="escalaSelecionadaTexto" class="form-label">Escala</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="escalaSelecionadaTexto" placeholder="Nenhuma escala selecionada..." readonly required>
                                <button class="btn btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#modalSelecionarEscalaTroca">
                                    <i class="fa-solid fa-magnifying-glass me-1"></i> Selecionar
                                </button>
                            </div>
                            <input type="hidden" id="escalaSolicitacaoTroca" name="escalaSolicitacaoTroca" required>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="dataEscalaSolicitacaoTroca" class="form-label">Data da Escala</label>
                                <input type="date" class="form-control" id="dataEscalaSolicitacaoTroca" name="dataEscalaSolicitacaoTroca" required disabled>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="funcaoSolicitacaoTroca" class="form-label">Função</label>
                                <input type="text" class="form-control" id="funcaoSolicitacaoTroca" name="funcaoSolicitacaoTroca" required disabled>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="eventoSolicitacaoTroca" class="form-label">Evento</label>
                            <input type="text" class="form-control" id="eventoSolicitacaoTroca" name="eventoSolicitacaoTroca" required disabled>
                        </div>

                        <div class="mb-3">
                            <label for="usuarioDestinoSolicitacaoTroca" class="form-label">Usuário Destino</label>
                            <select class="form-select" id="usuarioDestinoSolicitacaoTroca" name="usuarioDestinoSolicitacaoTroca">
                                <option value="">Selecione o usuário destino...</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="motivoSolicitacaoTroca" class="form-label">Motivo</label>
                            <select class="form-select" id="motivoSolicitacaoTroca" name="motivoSolicitacaoTroca" required>
                                <option value="">Selecione o motivo...</option>
                                <option value="Viagem">Viagem</option>
                                <option value="Trabalho">Trabalho</option>
                                <option value="Acadêmico">Acadêmico</option>
                                <option value="Atuação em Departamento Externo">Atuação em Departamento Externo</option>
                                <option value="Outros">Outros</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="observacoesMotivoOutros" class="form-label">Observações</label>
                            <textarea class="form-control" id="observacoesMotivoOutros" name="observacoesMotivoOutros" maxlength="248" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Salvar Cadastro</button>
                    </div>
                </form>

            </div>
        </div>  
    </div>

    <div class="modal fade" id="modalSelecionarEscalaTroca" tabindex="-1" aria-labelledby="modalSelecionarEscalaLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title" id="modalSelecionarEscalaLabel">Selecionar Escala para Troca</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>

                <div class="modal-body">
                    <div class="mb-3">
                        <input type="text" id="campoBuscaEscalaModalTroca" class="form-control" placeholder="Filtrar por evento, função, data ou membro...">
                    </div>

                    <div class="table-responsive">
                        <table id="tabelaEscalasModalTroca" class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Data</th>
                                    <th>Evento</th>
                                    <th>Função</th>
                                    <th>Membro Escalado</th>
                                    <th class="text-end">Ação</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">Nenhuma escala disponível para troca</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/script.js"></script>
	<script>verificarAcesso('admin');</script>
</body>
</html>
