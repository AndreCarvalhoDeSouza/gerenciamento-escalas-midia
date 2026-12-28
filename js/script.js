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
		inicializarCadastrosBase();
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

function filtrarTabelaLocal(inputId, tabelaId) {
	const input = document.getElementById(inputId); 
	const tabela = document.getElementById(tabelaId); 
	
	if (!input || !tabela) {
		return;
	}
	
	input.addEventListener('input', function () {
		const termo = this.value.toLowerCase().trim();
		const linhas = tabela.querySelectorAll('tbody tr'); 
		
		linhas.forEach(tr => {
			
			const texto = tr.textContent.toLowerCase(); 
			tr.style.display = texto.includes(termo) ? '' : 'none'; 
		}); 
	}); 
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

// Gera automaticamente uma prévia do nome de usuário (primeiro.ultimo) sem acentos ao digitar o nome completo.
function configurarPreviewUsername() {
    const inputNome = document.getElementById('nomeUsuario');
    const inputUser = document.getElementById('usernameUsuario');
    if (!inputNome || !inputUser) return;

    inputNome.addEventListener('input', function () {
        const limpo = this.value
            .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .toLowerCase().replace(/[^a-z\s]/g, '').trim();
        const partes = limpo.split(/\s+/).filter(Boolean);
        if (partes.length === 0) inputUser.value = '';
        else if (partes.length === 1) inputUser.value = partes[0];
        else inputUser.value = `${partes[0]}.${partes[partes.length - 1]}`;
    });
}

// Busca a lista de usuários na API e preenche a tabela na tela, exibindo botões de ação apenas para administradores.
async function carregarUsuarios() {
    const tabela = document.getElementById('tabelaDadosUsuario');
    if (!tabela) return;

    const isAdmin = window.usuarioLogado?.perfil === 'ADMINISTRADOR';
    const tbody = tabela.querySelector('tbody');

    const { ok, data } = await apiRequest('../api/usuarios.php', { method: 'GET' });
    if (!ok || !data.sucesso) return;

    if (data.dados.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="${isAdmin ? 9 : 6}"
                    class="text-center text-muted py-4">
                    Nenhum usuário cadastrado
                </td>
            </tr>
        `;
        return;
    }

    tbody.innerHTML = data.dados.map(u => {
        const ativo = Number(u.usuario_status) === 1;
        const badgeStatus = ativo
            ? '<span class="badge bg-success">Ativo</span>'
            : '<span class="badge bg-secondary">Inativo</span>';

        const podeGerenciar = isAdmin;
        const acoesHtml = podeGerenciar ? `
			<button class="btn btn-sm btn-outline-primary me-1" title="Editar Usuário" onclick="editarUsuario(${u.usuario_id})">
				<i class="fa-solid fa-pen-to-square"></i>
			</button>
            <button class="btn btn-sm btn-outline-warning me-1" title="Redefinir Senha" onclick="resetarSenhaUsuario(${u.usuario_id})">
                <i class="fa-solid fa-key"></i>
            </button>
            <button class="btn btn-sm ${ativo ? 'btn-outline-danger' : 'btn-outline-success'}" title="${ativo ? 'Inativar' : 'Ativar'}" onclick="alternarStatusUsuario(${u.usuario_id})">
                <i class="fa-solid ${ativo ? 'fa-user-slash' : 'fa-user-check'}"></i>
            </button>
        ` : '<span class="text-muted small">—</span>';

        if (isAdmin) {
            return `
                <tr>
                    <td>${u.usuario_id}</td>
                    <td>${escaparHtml(u.usuario_nome_completo)}</td>
                    <td><code>${escaparHtml(u.usuario_username)}</code></td>
                    <td>${escaparHtml(u.funcoes_nomes || 'Nenhuma')}</td>
                    <td>${escaparHtml(u.usuario_whatsapp || '-')}</td>
                    <td>${escaparHtml(u.usuario_email || '-')}</td>
                    <td>${escaparHtml(u.usuario_perfil)}</td>
                    <td>${badgeStatus}</td>
                    <td>${acoesHtml}</td>
                </tr>
            `;
        } else {
			return `
				<tr>
					<td>${escaparHtml(u.usuario_nome_completo)}</td>
					<td>${escaparHtml(u.funcoes_nomes || 'Nenhuma')}</td>
					<td>${escaparHtml(u.usuario_whatsapp || '-')}</td>
					<td>${escaparHtml(u.usuario_email || '-')}</td>
					<td>${escaparHtml(u.usuario_perfil)}</td>
					<td>${badgeStatus}</td>
				</tr>
			`;
		}
    }).join('');
}

// Carrega os dados de um usuário específico no formulário modal para permitir a edição pelo administrador.
async function editarUsuario(id) {
    if (window.usuarioLogado?.perfil !== 'ADMINISTRADOR') {
        await mostrarMensagem(
			'Apenas administradores podem editar usuários.',
			'error'
		);
        return;
    }

    const { ok, data } = await apiRequest('../api/usuarios.php', {
        method: 'GET'
    });

    if (!ok || !data.sucesso) {
        await mostrarMensagem(
		'Não foi possível carregar os usuários.',
		'error'
		);
        return;
    }

    const usuario = data.dados.find(
        u => Number(u.usuario_id) === Number(id)
    );

    if (!usuario) {
        await mostrarMensagem(
			'Usuário não encontrado.',
			'warning'
		);
        return;
    }

    const form = document.getElementById('formCadastrarUsuario');

    form.reset();

    edicaoUsuarioId = Number(id);

    document.getElementById('nomeUsuario').value =
        usuario.usuario_nome_completo;

    document.getElementById('usernameUsuario').value =
        usuario.usuario_username;

    document.getElementById('nomeUsuario').disabled = true;
    document.getElementById('usernameUsuario').disabled = true;

    document.getElementById('whatsappUsuario').value =
        usuario.usuario_whatsapp || '';

    document.getElementById('emailUsuario').value =
        usuario.usuario_email || '';

    document.getElementById('perfilUsuario').value =
        usuario.usuario_perfil;

    const funcoesAtuais = String(usuario.funcoes_nomes || '')
        .split(',')
        .map(funcao => funcao.trim())
        .filter(Boolean);

    form.querySelectorAll('input[name="funcoes[]"]').forEach(chk => {
        chk.checked = funcoesAtuais.includes(chk.value);
    });

    alterarBotaoFormulario(form, 'Atualizar Registro');

    abrirModalEdicao(
        'modalCadastrarUsuario',
        'Editar Usuário',
        'modalUsuarioLabel'
    );
}

// Envia uma requisição à API para ativar ou inativar um usuário e atualiza os dados na tela.
async function alternarStatusUsuario(id) {
    if (!await confirmarAcao('Deseja alterar o status (Ativo/Inativo) deste usuário?')) return;
    const { ok, data } = await apiRequest('../api/usuarios.php', {
        method: 'POST',
        body: JSON.stringify({ acao: 'toggle_status', usuario_id: id })
    });
    await mostrarMensagem(
    data.mensagem,
    ok && data.sucesso ? 'success' : 'error'
	);
    if (ok && data.sucesso) {
        carregarUsuarios();
        carregarResumoHome();
    }
}

// Solicita à API a geração de uma nova senha provisória para o usuário e exibe as credenciais na tela.
async function resetarSenhaUsuario(id) {
    if (!await confirmarAcao('Gerar uma nova senha provisória para este usuário?')) return;
    const { ok, data } = await apiRequest('../api/usuarios.php', {
        method: 'POST',
        body: JSON.stringify({ acao: 'resetar_senha', usuario_id: id })
    });
    if (ok && data.sucesso) {
		await mostrarMensagem(
		`Senha redefinida!

	Login: ${data.username}
	Nova Senha Provisória: ${data.senha_provisoria}

	Anote e repasse ao usuário. Ele deverá alterá-la no próximo acesso.`,
		'success'
		);
        carregarUsuarios();
    } else {
        await mostrarMensagem(
			data.mensagem,
			ok && data.sucesso ? 'success' : 'error'
		);
    }
}

// Busca as funções cadastradas na API e renderiza a tabela correspondente com o botão de ativação/inativação.
async function carregarFuncoes() {
    const tabela = document.getElementById('tabelaDadosFuncao');
    if (!tabela) return;
    const tbody = tabela.querySelector('tbody');

    const { ok, data } = await apiRequest('../api/funcoes.php', { method: 'GET' });
    if (!ok || !data.sucesso) return;

    if (data.dados.length === 0) {
        tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-4">Nenhuma função cadastrada</td></tr>';
        return;
    }

    tbody.innerHTML = data.dados.map(f => {
        const ativo = Number(f.funcao_status) === 1;
        return `
            <tr>
                <td>${f.funcao_id}</td>
                <td>${escaparHtml(f.funcao_descricao)}</td>
                <td>${ativo ? '<span class="badge bg-success">Ativa</span>' : '<span class="badge bg-secondary">Inativa</span>'}</td>
                <td>
                    <button class="btn btn-sm ${ativo ? 'btn-outline-danger' : 'btn-outline-success'}" onclick="alternarStatusFuncao(${f.funcao_id})">
                        ${ativo ? '<i class="fa-solid fa-ban"></i>' : '<i class="fa-solid fa-check"></i>'}
                    </button>
                </td>
            </tr>
        `;
    }).join('');
}

// Alterna o status (ativo/inativo) de uma função na API e recarrega a tabela e as opções de escala.
async function alternarStatusFuncao(id) {
    const { ok, data } = await apiRequest('../api/funcoes.php', {
        method: 'POST',
        body: JSON.stringify({ acao: 'toggle_status', funcao_id: id })
    });
    await mostrarMensagem(
		data.mensagem,
		ok && data.sucesso ? 'success' : 'error'
	);
    if (ok && data.sucesso) {
        carregarFuncoes();
    }
}

// Carrega os tipos de evento da API para preencher tanto o campo de seleção (select) quanto a tabela de listagem.
async function carregarTiposEvento() {
    const tabela = document.getElementById('tabelaDadosTipoEvento');
    const selectTipo = document.getElementById('tipoEvento');
    if (!tabela && !selectTipo) return;

    const { ok, data } = await apiRequest('../api/tipos_evento.php', { method: 'GET' });
    if (!ok || !data.sucesso) return;

    const lista = data.dados || [];

    if (selectTipo) {
        selectTipo.innerHTML = '<option value="">Selecione o tipo do evento...</option>' +
            lista
                .filter(t => Number(t.tipo_evento_status) === 1)
                .map(t => `<option value="${t.tipo_evento_id}">${escaparHtml(t.tipo_evento_descricao)}</option>`)
                .join('');
    }

    if (tabela) {
        const tbody = tabela.querySelector('tbody');

        if (lista.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-4">Nenhum tipo de evento cadastrado</td></tr>';
            return;
        }

        tbody.innerHTML = lista.map(t => {
            const ativo = Number(t.tipo_evento_status) === 1;
            return `
                <tr>
                    <td>${t.tipo_evento_id}</td>
                    <td>${escaparHtml(t.tipo_evento_descricao)}</td>
                    <td>${ativo ? '<span class="badge bg-success">Ativo</span>' : '<span class="badge bg-secondary">Inativo</span>'}</td>
                    <td>
                        <button class="btn btn-sm btn-outline-primary me-1" onclick="editarTipoEvento(${t.tipo_evento_id})">
                            <i class="fa-solid fa-pen"></i>
                        </button>
                        <button class="btn btn-sm ${ativo ? 'btn-outline-danger' : 'btn-outline-success'}" onclick="alternarStatusTipoEvento(${t.tipo_evento_id})">
                            ${ativo ? '<i class="fa-solid fa-ban"></i>' : '<i class="fa-solid fa-check"></i>'}
                        </button>
                    </td>
                </tr>
            `;
        }).join('');
    }
}

let tipoEventoEmEdicao = null;

// Busca os dados de um tipo de evento pelo ID e abre o modal de formulário preenchido para edição.
async function editarTipoEvento(id) {
    const { ok, data } = await apiRequest('../api/tipos_evento.php', {
        method: 'GET'
    });

    if (!ok || !data.sucesso) {
        await mostrarMensagem(
            'Não foi possível carregar os tipos de evento.',
            'error'
        );
        return;
    }

    const tipo = data.dados.find(
        t => Number(t.tipo_evento_id) === Number(id)
    );

    if (!tipo) {
        await mostrarMensagem(
            'Tipo de evento não encontrado.',
            'warning'
        );
        return;
    }

    const form = document.getElementById('formCadastrarTipoEvento');

    tipoEventoEmEdicao = Number(id);

    document.getElementById('descricaoTipoEvento').value =
        tipo.tipo_evento_descricao;

    alterarBotaoFormulario(form, 'Salvar alterações');

    bootstrap.Modal.getOrCreateInstance(
        document.getElementById('modalCadastrarTipoEvento')
    ).show();
}

// Alterna o status (ativo/inativo) de um tipo de evento na API e atualiza a lista na tela.
async function alternarStatusTipoEvento(id) {
    const { ok, data } = await apiRequest('../api/tipos_evento.php', {
        method: 'POST',
        body: JSON.stringify({ acao: 'toggle_status', tipo_evento_id: id })
    });
    await mostrarMensagem(
		data.mensagem,
		ok && data.sucesso ? 'success' : 'error'
	);
    if (ok && data.sucesso) carregarTiposEvento();
}

// Inicializa os filtros de busca, carrega as tabelas iniciais e configura o envio dos formulários de Usuários, Funções e Tipos de Evento.
function inicializarCadastrosBase() {
    configurarPreviewUsername();
    filtrarTabelaLocal('campoBuscaUsuario', 'tabelaDadosUsuario');
    filtrarTabelaLocal('campoBuscaFuncao', 'tabelaDadosFuncao');
    filtrarTabelaLocal('campoBuscaTipoEvento', 'tabelaDadosTipoEvento');

    carregarUsuarios();
    carregarFuncoes();
    carregarTiposEvento();

    const formUsuario = document.getElementById('formCadastrarUsuario');
	if (formUsuario) {
		formUsuario.addEventListener('submit', async function (e) {
			e.preventDefault();
				
			const liberarEnvio = bloquearEnvioFormulario(formUsuario);
			if (!liberarEnvio) return;

			try {
				const funcoesMarcadas = Array.from(formUsuario.querySelectorAll('input[name="funcoes[]"]:checked')).map(el => el.value);

				const payload = {
					acao: edicaoUsuarioId ? 'editar' : 'criar',
					usuario_id: edicaoUsuarioId,
					nomeUsuario: document.getElementById('nomeUsuario').value,
					whatsappUsuario: document.getElementById('whatsappUsuario').value,
					emailUsuario: document.getElementById('emailUsuario').value,
					perfilUsuario: document.getElementById('perfilUsuario').value,
					funcoes: funcoesMarcadas
					};

				const { ok, data } = await apiRequest('../api/usuarios.php', {
					method: 'POST',
					body: JSON.stringify(payload)
				});

				if (ok && data.sucesso) {
					bootstrap.Modal.getInstance(
						document.getElementById('modalCadastrarUsuario')
					)?.hide();

					formUsuario.reset();

					document.getElementById('nomeUsuario').disabled = false;
					document.getElementById('usernameUsuario').disabled = false;

					edicaoUsuarioId = null;

					alterarBotaoFormulario(formUsuario, 'Salvar Cadastro');

					if (data.username) {
						await mostrarMensagem(
							`${data.mensagem}\n\nUsername: ${data.username}\nSenha Provisória: ${data.senha_provisoria}\n\nAnote e envie ao usuário para o primeiro acesso.`,
							'success'
						);
					} else {
						await mostrarMensagem(
							data.mensagem,
							ok && data.sucesso ? 'success' : 'error'
						);
					}

					carregarUsuarios();
					carregarResumoHome();
				} else {
                    await fecharModalAntesDeMensagem(
                        'modalCadastrarUsuario',
                        data.mensagem || 'Erro ao cadastrar usuário.',
                        'error'
                    );
                }
			} catch (erro) {
				console.error('Erro ao cadastrar:', erro);
				await mostrarMensagem(
					'Não foi possível concluir o cadastro. Verifique sua conexão e tente novamente.',
					'error'
				);
			} finally {
				liberarEnvio();
			}
		});
		
		document.getElementById('modalCadastrarUsuario')
			?.addEventListener('hidden.bs.modal', function () {
				formUsuario.reset();
				edicaoUsuarioId = null;

				document.getElementById('nomeUsuario').disabled = false;
				document.getElementById('usernameUsuario').disabled = false;

				alterarBotaoFormulario(formUsuario, 'Salvar Cadastro');

				document.getElementById('modalUsuarioLabel').textContent =
					'Cadastrar Usuário';
			});
	}

    const formFuncao = document.getElementById('formCadastrarFuncao');
    if (formFuncao) {
        formFuncao.addEventListener('submit', async function (e) {
            e.preventDefault();
			
			const liberarEnvio = bloquearEnvioFormulario(formFuncao);
			if (!liberarEnvio) return;

			try {
				const { ok, data } = await apiRequest('../api/funcoes.php', {
					method: 'POST',
					body: JSON.stringify({
						acao: 'criar',
						nomeFuncao: document.getElementById('nomeFuncao').value
					})
				});
				await mostrarMensagem(
					data.mensagem,
					ok && data.sucesso ? 'success' : 'error'
				);
				if (ok && data.sucesso) {
					bootstrap.Modal.getInstance(document.getElementById('modalCadastrarFuncao'))?.hide();
					formFuncao.reset();
					carregarFuncoes();
				}
	        } catch (erro) {
				console.error('Erro ao cadastrar:', erro);
				await mostrarMensagem(
					'Não foi possível concluir o cadastro. Verifique sua conexão e tente novamente.',
					'error'
				);
			} finally {
				liberarEnvio();
			}
        });
    }

    const formTipoEvento = document.getElementById('formCadastrarTipoEvento');

	if (formTipoEvento) {
		formTipoEvento.addEventListener('submit', async function (e) {
			e.preventDefault();

			const liberarEnvio = bloquearEnvioFormulario(formTipoEvento);
			if (!liberarEnvio) return;

			const campoDescricao = document.getElementById('descricaoTipoEvento');
			const botaoSubmit = formTipoEvento.querySelector('button[type="submit"]');

			const editando = tipoEventoEmEdicao !== null;

			try {
				const { ok, data } = await apiRequest('../api/tipos_evento.php', {
					method: 'POST',
					body: JSON.stringify({
						acao: editando ? 'editar' : 'criar',
						...(editando ? { tipo_evento_id: tipoEventoEmEdicao } : {}),
						descricaoTipoEvento: campoDescricao.value.trim()
					})
				});

				if (ok && data.sucesso) {
                await fecharModalAntesDeMensagem(
                    'modalCadastrarTipoEvento',
                    data.mensagem,
                    'success'
                );
					formTipoEvento.reset();
					tipoEventoEmEdicao = null;
					botaoSubmit.textContent = 'Cadastrar';

					carregarTiposEvento();
				} else {
                    await fecharModalAntesDeMensagem(
                        'modalCadastrarTipoEvento',
                        data.mensagem,
                        'error'
                    );
                }
			} catch (erro) {
				console.error('Erro ao salvar tipo de evento:', erro);

				await mostrarMensagem(
					'Não foi possível concluir a operação. Verifique sua conexão e tente novamente.',
					'error'
				);
			} finally {
				liberarEnvio();
			}
		});
		document.getElementById('modalCadastrarTipoEvento')
			?.addEventListener('hidden.bs.modal', function () {
				formTipoEvento.reset();
				tipoEventoEmEdicao = null;

				alterarBotaoFormulario(formTipoEvento, 'Cadastrar');
			});
	}
}