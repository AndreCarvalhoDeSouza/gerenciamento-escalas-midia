<?php
require_once __DIR__ . '/../includes/auth.php';
$usuario = exigirAcessoPagina(['MEMBRO']);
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
                            <i class="fa-solid fa-house me-2"></i> Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#tela-escala" class="nav-link" data-bs-toggle="pill" role="tab">
                            <i class="fa-solid fa-eye me-2"></i> Minhas escalas
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#tela-eventos" class="nav-link" data-bs-toggle="pill" role="tab">
                            <i class="fa-solid fa-calendar-days me-2"></i> Eventos
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#tela-solicitacoes-troca" class="nav-link" data-bs-toggle="pill" role="tab">
                            <i class="fa-solid fa-right-left me-2"></i> Minhas solicitações de troca
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#tela-analise-troca" class="nav-link" data-bs-toggle="pill" role="tab">
                            <i class="fa-solid fa-clipboard-check me-2"></i> Solicitações aguardando meu aceite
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

            <div class="tab-pane fade" id="tela-escala" role="tabpanel">
                <div class="card p-4">    
                    <div class="mb-3">
                        <input type="text" id="campoBuscaEscala" class="form-control" placeholder="Filtrar escalas por evento ou data...">
                    </div>
                    <div class="table-responsive">
                        <table id="tabelaDadosEscala" class="table table-hover align-middle text-nowrap">
                            <thead class="table-light">
                                <tr>
                                    <th>Evento</th>
                                    <th>Função</th>
                                    <th>Data</th>
                                    <th>Status</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">Nenhuma escala cadastrada</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="tela-eventos" role="tabpanel">
                <div class="card p-4">    
                    <div class="mb-3">
                        <input type="text" id="campoBuscaEvento" class="form-control" placeholder="Filtrar eventos por nome ou data...">
                    </div>
                    <div class="table-responsive">
                        <table id="tabelaDadosEvento" class="table table-hover align-middle text-nowrap">
                            <thead class="table-light">
                                <tr>
                                    <th>Evento</th>
                                    <th>Tipo de Evento</th>
                                    <th>Data</th>
                                    <th>Hora Início</th>
                                    <th>Hora Fim</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">Nenhum evento cadastrado</td>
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
                            <span class="fw-bold me-1">&#43;</span> Solicitar Troca
                        </a>
                    </div>
                    <div class="mb-3">
                        <input type="text" id="campoBuscaSolicitacaoTroca" class="form-control" placeholder="Filtrar solicitações de troca por evento ou data da escala...">
                    </div>
                    <div class="table-responsive">
                        <table id="tabelaDadosSolicitacaoTroca" class="table table-hover align-middle text-nowrap">
                            <thead class="table-light">
                                <tr>
                                    <th>Data da Escala</th>
                                    <th>Evento</th>
                                    <th>Função</th>
                                    <th>Usuário Destino</th>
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
                                    <td colspan="10" class="text-center text-muted py-4">Nenhuma solicitação cadastrada</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="tela-analise-troca" role="tabpanel">
                <div class="card p-4">    
                    <div class="mb-3">
                        <input type="text" id="campoBuscaAnaliseTroca" class="form-control" placeholder="Filtrar solicitações de troca por usuário de origem ou evento...">
                    </div>
                    <div class="table-responsive">
                        <table id="tabelaDadosAnaliseTroca" class="table table-hover align-middle text-nowrap">
                            <thead class="table-light">
                                <tr>
                                    <th>Data da Escala</th>
                                    <th>Evento</th>
                                    <th>Função</th>
                                    <th>Usuário Origem</th>
                                    <th>Motivo</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">Nenhuma solicitação cadastrada</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </main>

    <div class="modal fade" id="modalCadastrarSolicitacaoTroca" tabindex="-1" aria-labelledby="modalSolicitacaoTrocaLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalSolicitacaoTrocaLabel">Solicitação de Troca de Escala</h5>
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
                                <input type="date" class="form-control" name="dataEscalaSolicitacaoTroca" id="dataEscalaSolicitacaoTroca" disabled>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="funcaoSolicitacaoTroca" class="form-label">Função</label>
                                <input type="text" class="form-control" id="funcaoSolicitacaoTroca" name="funcaoSolicitacaoTroca" disabled>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="eventoSolicitacaoTroca" class="form-label">Evento</label>
                            <input type="text" class="form-control" id="eventoSolicitacaoTroca" name="eventoSolicitacaoTroca" disabled>
                        </div>

                        <div class="mb-3">
                            <label for="usuarioDestinoSolicitacaoTroca" class="form-label">Usuário Destino</label>
                            <select class="form-select" id="usuarioDestinoSolicitacaoTroca" name="usuarioDestinoSolicitacaoTroca">
                                <option value="">Selecione o usuário de destino...</option>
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
	<script>verificarAcesso('member');</script>
</body>
</html>
