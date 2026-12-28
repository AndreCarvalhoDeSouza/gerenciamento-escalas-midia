// Realiza requisições HTTP padronizadas com proteção CRSF, prevenção de cachê e tratamento de erros JSON
async function apiRequest(url, options = {}) {
    const method = (options.method || 'GET').toUpperCase();
    let finalUrl = url;

    if (method === 'GET') {
        const separador = url.includes('?') ? '&' : '?';
        finalUrl = `${url}${separador}_t=${Date.now()}`;
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const config = {...options, credentials: 'same-origin', cache: 'no-store',
        headers: {'Content-Type': 'application/json', ...(csrfToken ? { 'X-CSRF-Token': csrfToken } : {}), ...(options.headers || {})}
    };

    const response = await fetch(finalUrl, config);
    
    const data = await response.json().catch(() => ({sucesso: false, mensagem: 'Resposta inválida do servidor.'}));

    // Exibe os erros das APIs no console do navegador
    if (!response.ok || !data.sucesso) {
        console.error('Erro na requisição:', {
            url: finalUrl, status: response.status, resposta: data
        });
    }

    return {
        ok: response.ok, status: response.status, data
    };
}

// Exibe um modal Bootstrap dinâmico para avisos e confirmações, retornando uma Promise (true/false).
function abrirModalInteracao(mensagem, tipo = 'info', confirmacao = false) {
    return new Promise(resolve => {
        let modalEl = document.getElementById('modalInteracaoSistema');

        if (!modalEl) {
            modalEl = document.createElement('div');
            modalEl.id = 'modalInteracaoSistema';
            modalEl.className = 'modal fade';
            modalEl.tabIndex = -1;
            modalEl.setAttribute('aria-hidden', 'true');

            modalEl.innerHTML = `
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header" id="modalInteracaoHeader">
                            <h5 class="modal-title" id="modalInteracaoTitulo"></h5>
                            <button type="button" class="btn-close"
                                data-bs-dismiss="modal" aria-label="Fechar"></button>
                        </div>

                        <div class="modal-body" id="modalInteracaoMensagem"
                            style="white-space: pre-line;"></div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary"
                                id="modalInteracaoNao" data-bs-dismiss="modal">
                                Não
                            </button>

                            <button type="button" class="btn"
                                id="modalInteracaoSim">
                                Sim
                            </button>
                        </div>
                    </div>
                </div>
            `;

            document.body.appendChild(modalEl);
        }

        const cores = {
            error: {
                titulo: 'Erro',
                classe: 'bg-danger text-white',
                botao: 'btn-danger'
            },
            warning: {
                titulo: 'Atenção',
                classe: 'bg-warning text-dark',
                botao: 'btn-warning'
            },
            success: {
                titulo: 'Sucesso',
                classe: 'bg-success text-white',
                botao: 'btn-success'
            },
            info: {
                titulo: 'Informação',
                classe: 'bg-success text-white',
                botao: 'btn-success'
            }
        };

        const configuracao = cores[tipo] || cores.info;

        const header = modalEl.querySelector('#modalInteracaoHeader');
        const titulo = modalEl.querySelector('#modalInteracaoTitulo');
        const corpo = modalEl.querySelector('#modalInteracaoMensagem');
        const botaoNao = modalEl.querySelector('#modalInteracaoNao');
        const botaoSim = modalEl.querySelector('#modalInteracaoSim');

        header.className = `modal-header ${configuracao.classe}`;
        titulo.textContent = configuracao.titulo;
        corpo.textContent = mensagem;

        botaoNao.classList.toggle('d-none', !confirmacao);
        botaoNao.textContent = 'Não';

        botaoSim.textContent = confirmacao ? 'Sim' : 'Fechar';
        botaoSim.className = `btn ${configuracao.botao}`;

        let confirmado = false;

        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);

        botaoSim.onclick = function () {
            confirmado = true;
            modal.hide();
        };

        modalEl.addEventListener('hidden.bs.modal', function () {
            resolve(confirmado);
        }, { once: true });

        modalEl.addEventListener('shown.bs.modal', function () {
			const backdrops = document.querySelectorAll('.modal-backdrop');
			const ultimoBackdrop = backdrops[backdrops.length - 1];

			if (ultimoBackdrop) {
				ultimoBackdrop.style.opacity = '0.75';
			}
		}, { once: true });

		modal.show();
    });
}

// Exibe um modal de aviso simples (sem botões de escolha) aguardando o usuário fechar.
async function mostrarMensagem(mensagem, tipo = 'info') {
    await abrirModalInteracao(mensagem, tipo, false);
}

// Fecha um modal específico (se estiver aberto) e aguarda o fechamento antes de exibir uma mensagem.
async function fecharModalAntesDeMensagem(modalId, mensagem, tipo = 'info') {
    const modalEl = document.getElementById(modalId);

    if (modalEl && modalEl.classList.contains('show')) {
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);

        await new Promise(resolve => {
            modalEl.addEventListener(
                'hidden.bs.modal',
                resolve,
                { once: true }
            );

            modal.hide();
        });
    }

    await mostrarMensagem(mensagem, tipo);
}

// Exibe um modal de alerta com opções Sim/Não e retorna true se o usuário confirmar.
async function confirmarAcao(mensagem) {
    return await abrirModalInteracao(mensagem, 'warning', true);
}

// Bloqueia envios duplicados desabilitando os botões de submit e retorna uma função para reabilitá-los.
function bloquearEnvioFormulario(form) {
    if (form.dataset.enviando === 'true') {
        return null;
    }

    form.dataset.enviando = 'true';

    const botoes = form.querySelectorAll(
        'button[type="submit"], input[type="submit"]'
    );

    botoes.forEach(botao => {
        botao.disabled = true;
    });

    return function liberarEnvio() {
        form.dataset.enviando = 'false';

        botoes.forEach(botao => {
            botao.disabled = false;
        });
    };
}

const loginForm = document.getElementById('loginForm');
// Gerencia o envio assíncrono do formulário de login, valida credenciais e redireciona ou exibe alertas
if (loginForm) {
    loginForm.addEventListener('submit', async function (event) {
        event.preventDefault();

        const userInput = document.getElementById('user').value.trim().toLowerCase();
        const passwordInput = document.getElementById('password').value;
        const loginAlert = document.getElementById('loginAlert');
        const btnEntrar = document.getElementById('btnEntrar');

        loginAlert.classList.add('d-none');
        btnEntrar.disabled = true;
        btnEntrar.textContent = 'Entrando...';

        try {
            const { ok, data } = await apiRequest('api/login.php', {
                method: 'POST', body: JSON.stringify({user: userInput, password: passwordInput})
            });

            if (ok && data.sucesso) {
                if (data.deve_trocar_senha) {
                    const modalEl = document.getElementById('modalTrocarSenha');
                    const modal = new bootstrap.Modal(modalEl);
                    modal.show();
                } else {
                    window.location.href = data.destino;
                }
            } else {
                loginAlert.textContent = data.mensagem || 'Usuário ou senha inválidos.';
                loginAlert.classList.remove('d-none');
            }
        } catch (err) {
            loginAlert.textContent = 'Falha de comunicação com o servidor.';
            loginAlert.classList.remove('d-none');
        } finally {
            btnEntrar.disabled = false;
            btnEntrar.textContent = 'Entrar';
        }
    });
}
// Valida a sessão e a permissão do usuário, se autorizado, inicializa os módulos do painel
async function verificarAcesso(painelEsperado) {
    const mapaPerfis = {admin: 'ADMINISTRADOR', leader: 'LIDERANCA', member: 'MEMBRO'};

    const perfilNecessario = mapaPerfis[painelEsperado];

    try {
        const { ok, data } = await apiRequest('../api/sessao.php', { method: 'GET' });

        if (!ok || !data.sucesso || data.usuario.perfil !== perfilNecessario) {
            window.location.href = '../index.php';
            return;
        }

        window.usuarioLogado = data.usuario;

        carregarResumoHome();
    } catch (e) {
        window.location.href = '../index.php';
    }
}
// Efetua o logout do sistema, encerra a sessão no servidor e redireciona para o login
async function sair() {
    await apiRequest('../api/logout.php', { method: 'POST' });
    sessionStorage.clear();
    window.location.href = '../index.php';
}
// Trata sobre o evento de fechar automaticamente a barra de navegação lateral ao clicar um link da navegação
document.querySelectorAll('#sidebarMenu .nav-link').forEach(link => {
    link.addEventListener('click', () => {
        const offcanvasEl = document.getElementById('sidebarMenu');
        const offcanvas = bootstrap.Offcanvas.getInstance(offcanvasEl);
        if (offcanvas) {
            offcanvas.hide();
        }
    });
});

// UTILITÁRIOS GERAIS: escaparHtml(), formatarDataBr() e formatarHoraBr()
// Converte caracteres especiais em entidades HTML para prevenir ataques XSS
function escaparHtml(texto) {
    if (texto === null || texto === undefined) return '';
    return String(texto)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}
// Converte uma data do formato ISO (AAAA-MM-DD) para o padrão brasileiro (DD/MM/AAAA)
function formatarDataBr(dataIso) {
    if (!dataIso) return '-';
    const [ano, mes, dia] = dataIso.split('-');
    return `${dia}/${mes}/${ano}`;
}
// Formata um horário SQL (HH:MM:SS) para exibir apenas horas e minutos (HH:MM)
function formatarHoraBr(hora) {
    if (!hora) return '-';
    return hora.substring(0, 5);
}

// Busca os dados da API e renderiza a mensagem de boas-vindas e os cards de indicadores na tela inicial.
async function carregarResumoHome() {
    const containerCards = document.getElementById('cardsResumoHome');
    const boasVindas = document.getElementById('boasVindasHome');
    if (!containerCards) return;

    const { ok, data } = await apiRequest('../api/resumo.php', { method: 'GET' });
    if (!ok || !data.sucesso) return;

    if (boasVindas) {
        boasVindas.textContent = `Olá, ${data.usuario}! Acompanhe abaixo os indicadores atuais do departamento de mídia.`;
    }

    containerCards.innerHTML = (data.cards || []).map(card => `
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-start border-4 border-${escaparHtml(card.cor)} h-100">
                <div class="card-body">
                    <div class="text-muted small fw-semibold text-uppercase mb-1">${escaparHtml(card.titulo)}</div>
                    <div class="h2 fw-bold mb-0 text-${escaparHtml(card.cor)}">${Number(card.valor)}</div>
                </div>
            </div>
        </div>
    `).join('');
}

// Controle independente de edição para cada formulário
let edicaoUsuarioId = null;
let edicaoEventoId = null;
let edicaoDisponibilidade = null;
let edicaoEscalaId = null;

// Atualiza o texto do botão de envio (submit) de um formulário específico.
function alterarBotaoFormulario(formulario, texto) {
    const botao = formulario.querySelector('button[type="submit"]');
    if (botao) botao.textContent = texto;
}

// Define o título dinâmico e exibe um modal Bootstrap específico para edição.
function abrirModalEdicao(idModal, titulo, idTitulo) {
    const tituloElemento = document.getElementById(idTitulo);

    if (tituloElemento) {
        tituloElemento.textContent = titulo;
    }

    bootstrap.Modal.getOrCreateInstance(
        document.getElementById(idModal)
    ).show();
}