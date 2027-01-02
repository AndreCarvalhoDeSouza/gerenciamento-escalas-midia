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

const formTrocarSenha = document.getElementById('formTrocarSenha');
// Verifica o envio do formulário de troca de senha, valida os dados via API e redireciona ou exibe um alerta de erro
if (formTrocarSenha) {
    formTrocarSenha.addEventListener('submit', async function (event) {
        event.preventDefault();

        const novaSenha = document.getElementById('novaSenha').value;
        const confirmarSenha = document.getElementById('confirmarSenha').value;
        const alerta = document.getElementById('trocaSenhaAlert');

        alerta.classList.add('d-none');

        const { ok, data } = await apiRequest('api/trocar_senha.php', {
            method: 'POST',
            body: JSON.stringify({
                nova_senha: novaSenha,
                confirmar_senha: confirmarSenha
            })
        });

        if (ok && data.sucesso) {
            window.location.href = data.destino;
        } else {
            alerta.textContent = data.mensagem || 'Não foi possível alterar a senha.';
            alerta.classList.remove('d-none');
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
		inicializarOperacional();
		inicializarTrocasEAuditoria();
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

// Configura a alternância visual entre disponibilidade pontual e recorrente e a seleção dos botões de status ao carregar a página
document.addEventListener('DOMContentLoaded', function () {
    const selectTipo = document.getElementById('tipoDisponibilidade');
    if (!selectTipo) return;

    const blocoPontual = document.getElementById('blocoPontual');
    const blocoRecorrente = document.getElementById('blocoRecorrente');
    const inputData = document.getElementById('dataPontual');

    selectTipo.addEventListener('change', function () {
        const valor = this.value;

        blocoPontual.classList.add('d-none');
        blocoRecorrente.classList.add('d-none');
        inputData.required = false;

        if (valor === 'Pontual') {
            blocoPontual.classList.remove('d-none');
            inputData.required = true;
        } else if (valor === 'Recorrente') {
            blocoRecorrente.classList.remove('d-none');
        }
    });

    const inputStatus = document.getElementById('statusDisponibilidade');
    const opcoesStatus = document.querySelectorAll('.status-opcao');

    opcoesStatus.forEach(badge => {
        badge.addEventListener('click', function () {
            opcoesStatus.forEach(item => {
                item.classList.add('opacity-50');
                item.classList.remove('border', 'border-2', 'border-dark', 'shadow-sm');
            });

            this.classList.remove('opacity-50');
            this.classList.add('border', 'border-2', 'border-dark', 'shadow-sm');
            inputStatus.value = this.getAttribute('data-valor');
        });
    });
});

// UTILITÁRIOS GERAIS: escaparHtml(), formatarDataBr() e formatarHoraBr()
// Converte caracteres especiais em entidades HTML para prevenir ataques XSS
function escaparHtml(texto) {
    if (texto === null || texto === undefined) {
		return '';
	}
    return String(texto)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

// Converte uma data do formato ISO (AAAA-MM-DD) para o padrão brasileiro (DD/MM/AAAA)
function formatarDataBr(dataIso) {
    if (!dataIso) {
		return '-';
	}
    const [ano, mes, dia] = dataIso.split('-');
    return `${dia}/${mes}/${ano}`;
}

// Formata um horário SQL (HH:MM:SS) para exibir apenas horas e minutos (HH:MM)
function formatarHoraBr(hora) {
    if (!hora) {
		return '-'
	};
    return hora.substring(0, 5);
}

// Filtra as linhas de uma tabela em tempo real pelo texto digitado e atualiza a paginação.
function filtrarTabelaLocal(inputId, tabelaId) {
	const input = document.getElementById(inputId); 
	const tabela = document.getElementById(tabelaId); 
	
	if (!input || !tabela) {
		return;
	}
	
	configurarPaginacao(tabelaId);
	
	const estado = estadosPaginacao.get(tabela);
	
	estado.aplicarFiltro = function () {
		const termo = input.value.toLowerCase().trim();

        tabela.querySelectorAll('tbody tr').forEach(linha => {
            if (linha.querySelector('td[colspan]')) return;

            const texto = linha.textContent.toLowerCase();

            linha.dataset.filtroVisivel = texto.includes(termo) ? 'true' : 'false';
        });
	}
	
	input.addEventListener('input', function () {
		estado.paginaAtual = 1;
        atualizarPaginacao(tabela);
	});
	
	atualizarPaginacao(tabela);
}

// Configura a busca por texto e o filtro por tipo na tabela de disponibilidades, atualizando a paginação conforme o perfil do usuário.
function configurarFiltroDisponibilidades() {
    const campoBusca = document.getElementById('campoBuscaDisponibilidade');
    const campoTipo = document.getElementById('campoFiltroTipoDisponibilidade');
    const tabela = document.getElementById('tabelaDadosDisponibilidade');

    if (!campoBusca || !campoTipo || !tabela) {
		return;
	}
	
	configurarPaginacao('tabelaDadosDisponibilidade');
	
	const estado = estadosPaginacao.get(tabela);

    estado.aplicarFiltro = function () {
        const termo = campoBusca.value.toLowerCase().trim();
        const tipoSelecionado = campoTipo.value.toLowerCase();

        const isAdmin = window.usuarioLogado?.perfil === 'ADMINISTRADOR';

        const indiceColunaTipo = isAdmin ? 2 : 1;

        tabela.querySelectorAll('tbody tr').forEach(linha => {
            if (linha.querySelector('td[colspan]')) return;

            const texto = linha.textContent.toLowerCase();

            const tipo = linha.cells[indiceColunaTipo]
                ?.textContent.trim().toLowerCase();

            const correspondeTexto = texto.includes(termo);
            const correspondeTipo = tipo === tipoSelecionado;

            linha.dataset.filtroVisivel =
                correspondeTexto && correspondeTipo ? 'true' : 'false';
        });
    };
	
    function aplicarFiltros() {
        estado.paginaAtual = 1;
        atualizarPaginacao(tabela);
    }

    campoBusca.addEventListener('input', aplicarFiltros);
    campoTipo.addEventListener('change', aplicarFiltros);

    atualizarPaginacao(tabela);
}

// Busca os dados da API e renderiza a mensagem de boas-vindas e os cards de indicadores na tela inicial.
async function carregarResumoHome() {
    const containerCards = document.getElementById('cardsResumoHome');
    const boasVindas = document.getElementById('boasVindasHome');
    if (!containerCards) {
		return;
	}

    const { ok, data } = await apiRequest('../api/resumo.php', { method: 'GET' });
    if (!ok || !data.sucesso) {
		return;
	}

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
    if (botao) {
		botao.textContent = texto;
	}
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
    if (!inputNome || !inputUser) {
		return;
	}

    inputNome.addEventListener('input', function () {
        const limpo = this.value
            .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .toLowerCase().replace(/[^a-z\s]/g, '').trim();
        const partes = limpo.split(/\s+/).filter(Boolean);
        if (partes.length === 0) {
			inputUser.value = '';
		} else if (partes.length === 1) {
			inputUser.value = partes[0];
		} else {
			inputUser.value = `${partes[0]}.${partes[partes.length - 1]}`;
		}
    });
}

// Busca a lista de usuários na API e preenche a tabela na tela, exibindo botões de ação apenas para administradores.
async function carregarUsuarios() {
    const tabela = document.getElementById('tabelaDadosUsuario');
    if (!tabela) {
		return;
	}

    const isAdmin = window.usuarioLogado?.perfil === 'ADMINISTRADOR';
    const tbody = tabela.querySelector('tbody');

    const { ok, data } = await apiRequest('../api/usuarios.php', { method: 'GET' });
    if (!ok || !data.sucesso) {
		return;
	}

    if (data.dados.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="${isAdmin ? 9 : 6}"
                    class="text-center text-muted py-4">
                    Nenhum usuário cadastrado
                </td>
            </tr>
        `;
		
		finalizarCarregamentoTabela(tabela);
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
	
	finalizarCarregamentoTabela(tabela);
}

// Carrega os dados de um usuário específico no formulário modal para permitir a edição pelo administrador.
async function editarUsuario(id) {
    if (window.usuarioLogado?.perfil !== 'ADMINISTRADOR') {
        await mostrarMensagem('Apenas administradores podem editar usuários.', 'error');
        return;
    }

    const { ok, data } = await apiRequest('../api/usuarios.php', {
        method: 'GET'
    });

    if (!ok || !data.sucesso) {
        await mostrarMensagem('Não foi possível carregar os usuários.', 'error');
        return;
    }

    const usuario = data.dados.find(
        u => Number(u.usuario_id) === Number(id)
    );

    if (!usuario) {
        await mostrarMensagem('Usuário não encontrado.', 'warning');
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

    abrirModalEdicao('modalCadastrarUsuario', 'Editar Usuário', 'modalUsuarioLabel');
}

// Envia uma requisição à API para ativar ou inativar um usuário e atualiza os dados na tela.
async function alternarStatusUsuario(id) {
    if (!await confirmarAcao('Deseja alterar o status (Ativo/Inativo) deste usuário?')) {
		return;
	}
    const { ok, data } = await apiRequest('../api/usuarios.php', {
        method: 'POST',
        body: JSON.stringify({ acao: 'toggle_status', usuario_id: id })
    });
    await mostrarMensagem(data.mensagem, ok && data.sucesso ? 'success' : 'error');
    if (ok && data.sucesso) {
        carregarUsuarios();
		carregarSelectUsuariosDisponibilidade();
		carregarOpcoesEscala();
		carregarOpcoesTroca();
        carregarResumoHome();
    }
}

// Solicita à API a geração de uma nova senha provisória para o usuário e exibe as credenciais na tela.
async function resetarSenhaUsuario(id) {
    if (!await confirmarAcao('Gerar uma nova senha provisória para este usuário?')) {
		return;
	}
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
		'success');
        carregarUsuarios();
    } else {
        await mostrarMensagem(data.mensagem, ok && data.sucesso ? 'success' : 'error');
    }
}

// Busca as funções cadastradas na API e renderiza a tabela correspondente com o botão de ativação/inativação.
async function carregarFuncoes() {
    const tabela = document.getElementById('tabelaDadosFuncao');
    if (!tabela) {
		return;
	}
    const tbody = tabela.querySelector('tbody');

    const { ok, data } = await apiRequest('../api/funcoes.php', { method: 'GET' });
    if (!ok || !data.sucesso) {
		return;
	}

    if (data.dados.length === 0) {
        tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-4">Nenhuma função cadastrada</td></tr>';
		
		finalizarCarregamentoTabela(tabela);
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
	
	finalizarCarregamentoTabela(tabela);
}

// Alterna o status (ativo/inativo) de uma função na API e recarrega a tabela e as opções de escala.
async function alternarStatusFuncao(id) {
    const { ok, data } = await apiRequest('../api/funcoes.php', {
        method: 'POST',
        body: JSON.stringify({ acao: 'toggle_status', funcao_id: id })
    });
    await mostrarMensagem(data.mensagem, ok && data.sucesso ? 'success' : 'error');
    if (ok && data.sucesso) {
        carregarFuncoes();
		carregarOpcoesEscala();
    }
}

// Carrega os tipos de evento da API para preencher tanto o campo de seleção (select) quanto a tabela de listagem.
async function carregarTiposEvento() {
    const tabela = document.getElementById('tabelaDadosTipoEvento');
    const selectTipo = document.getElementById('tipoEvento');
    if (!tabela && !selectTipo) {
		return;
	}

    const { ok, data } = await apiRequest('../api/tipos_evento.php', { method: 'GET' });
    if (!ok || !data.sucesso) {
		return;
	}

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
			
			finalizarCarregamentoTabela(tabela);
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
		
		finalizarCarregamentoTabela(tabela);
    }
}

let tipoEventoEmEdicao = null;

// Busca os dados de um tipo de evento pelo ID e abre o modal de formulário preenchido para edição.
async function editarTipoEvento(id) {
    const { ok, data } = await apiRequest('../api/tipos_evento.php', {
        method: 'GET'
    });

    if (!ok || !data.sucesso) {
        await mostrarMensagem('Não foi possível carregar os tipos de evento.', 'error');
        return;
    }

    const tipo = data.dados.find(
        t => Number(t.tipo_evento_id) === Number(id)
    );

    if (!tipo) {
        await mostrarMensagem('Tipo de evento não encontrado.', 'warning');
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
    await mostrarMensagem(data.mensagem, ok && data.sucesso ? 'success' : 'error');
    if (ok && data.sucesso) {
		carregarTiposEvento();
	}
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
			if (!liberarEnvio) {
				return;
			}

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
							'success');
					} else {
						await mostrarMensagem(data.mensagem, ok && data.sucesso ? 'success' : 'error');
					}

					carregarUsuarios();
					carregarSelectUsuariosDisponibilidade();
					carregarOpcoesEscala();
					carregarOpcoesTroca();
					carregarResumoHome();
				} else {
                    await fecharModalAntesDeMensagem('modalCadastrarUsuario', data.mensagem || 'Erro ao cadastrar usuário.', 'error');
                }
			} catch (erro) {
				console.error('Erro ao cadastrar:', erro);
				await mostrarMensagem( 'Não foi possível concluir o cadastro. Verifique sua conexão e tente novamente.', 'error');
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

				document.getElementById('modalUsuarioLabel').textContent = 'Cadastrar Usuário';
			});
	}

    const formFuncao = document.getElementById('formCadastrarFuncao');
    if (formFuncao) {
        formFuncao.addEventListener('submit', async function (e) {
            e.preventDefault();
			
			const liberarEnvio = bloquearEnvioFormulario(formFuncao);
			if (!liberarEnvio) {
				return;
			}

			try {
				const { ok, data } = await apiRequest('../api/funcoes.php', {
					method: 'POST',
					body: JSON.stringify({ acao: 'criar', nomeFuncao: document.getElementById('nomeFuncao').value })
				});
				await mostrarMensagem(data.mensagem, ok && data.sucesso ? 'success' : 'error');
				if (ok && data.sucesso) {
					bootstrap.Modal.getInstance(document.getElementById('modalCadastrarFuncao'))?.hide();
					formFuncao.reset();
					carregarFuncoes();
				}
	        } catch (erro) {
				console.error('Erro ao cadastrar:', erro);
				await mostrarMensagem('Não foi possível concluir o cadastro. Verifique sua conexão e tente novamente.', 'error');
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
			if (!liberarEnvio) {
				return;
			}

			const campoDescricao = document.getElementById('descricaoTipoEvento');
			const botaoSubmit = formTipoEvento.querySelector('button[type="submit"]');

			const editando = tipoEventoEmEdicao !== null;

			try {
				const { ok, data } = await apiRequest('../api/tipos_evento.php', {
					method: 'POST',
					body: JSON.stringify({ acao: editando ? 'editar' : 'criar', ...(editando ? { tipo_evento_id: tipoEventoEmEdicao } : {}),
						descricaoTipoEvento: campoDescricao.value.trim() })
				});

				if (ok && data.sucesso) {
                await fecharModalAntesDeMensagem('modalCadastrarTipoEvento', data.mensagem, 'success');
					formTipoEvento.reset();
					tipoEventoEmEdicao = null;
					botaoSubmit.textContent = 'Cadastrar';

					carregarTiposEvento();
				} else {
                    await fecharModalAntesDeMensagem('modalCadastrarTipoEvento', data.mensagem, 'error');
                }
			} catch (erro) {
				console.error('Erro ao salvar tipo de evento:', erro);

				await mostrarMensagem('Não foi possível concluir a operação. Verifique sua conexão e tente novamente.', 'error');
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

// Busca os eventos na API e preenche a tabela na tela aplicando regras de permissão e status
async function carregarEventos() {
    const tabela = document.getElementById('tabelaDadosEvento');
    if (!tabela) {
		return;
	}

    const perfil = window.usuarioLogado?.perfil;
    const isAdmin = perfil === 'ADMINISTRADOR';
    const isMembro = perfil === 'MEMBRO';
    const tbody = tabela.querySelector('tbody');
    const { ok, data } = await apiRequest('../api/eventos.php', { method: 'GET' });
    if (!ok || !data.sucesso) {
		return;
	}

    const lista = data.dados || [];

    if (lista.length === 0) {
        const cols = isAdmin ? 8 : (isMembro ? 6 : 7);
        tbody.innerHTML = `<tr><td colspan="${cols}" class="text-center text-muted py-4">Nenhum evento cadastrado</td></tr>`;
		
		finalizarCarregamentoTabela(tabela);
        return;
    }

    const badgesStatus = {
        PENDENTE: '<span class="badge bg-warning text-dark">Pendente</span>',
        EM_ANDAMENTO: '<span class="badge bg-info text-dark">Em Andamento</span>',
        CONCLUIDO: '<span class="badge bg-success">Concluído</span>',
        CANCELADO: '<span class="badge bg-secondary">Cancelado</span>'
    };

    tbody.innerHTML = lista.map(ev => {
        let botoesAcao = '';
        if (!isMembro) {
            if (ev.evento_status === 'PENDENTE') {
				botoesAcao += `
					<button class="btn btn-sm btn-outline-primary me-1"
							title="Editar Evento"
							onclick="editarEvento(${ev.evento_id})">
						<i class="fa-solid fa-pen-to-square"></i>
					</button>

					<button class="btn btn-sm btn-outline-info me-1"
							title="Iniciar"
							onclick="iniciarEvento(${ev.evento_id})">
						<i class="fa-solid fa-play"></i>
					</button>`;
			}
			
            if (ev.evento_status === 'PENDENTE' || ev.evento_status === 'EM_ANDAMENTO') {
                botoesAcao += `<button class="btn btn-sm btn-outline-success me-1" title="Concluir" onclick="concluirEvento(${ev.evento_id}, '${ev.evento_hora_inicio}')">
									<i class="fa-solid fa-check"></i>
								</button>`;
                botoesAcao += `<button class="btn btn-sm btn-outline-danger" title="Cancelar" onclick="cancelarEvento(${ev.evento_id})">
									<i class="fa-solid fa-circle-xmark"></i>
								</button>`;
            }
            if (!botoesAcao) {
                botoesAcao = '<span class="text-muted small">—</span>';
            }
        }

        const celulaId = isAdmin ? `<td>${ev.evento_id}</td>` : '';
        const celulaAcao = !isMembro ? `<td>${botoesAcao}</td>` : '';

        return `
            <tr>
                ${celulaId}
                <td>${escaparHtml(ev.evento_descricao)}</td>
                <td>${escaparHtml(ev.tipo_evento_descricao)}</td>
                <td>${formatarDataBr(ev.evento_data)}</td>
                <td>${formatarHoraBr(ev.evento_hora_inicio)}</td>
                <td>${formatarHoraBr(ev.evento_hora_fim)}</td>
                <td>${badgesStatus[ev.evento_status] || ev.evento_status}</td>
                ${celulaAcao}
            </tr>
        `;
    }).join('');
	
	finalizarCarregamentoTabela(tabela);
}

// Abre um modal para o usuário informar e validar o horário de término real do evento
function solicitarHoraFim(horaInicio) {
    return new Promise((resolve) => {
        const inicio = horaInicio.substring(0, 5);

        const modalHTML = `
            <div class="modal fade" id="modalHoraFim" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Concluir evento</h5>
                            <button type="button" class="btn-close"
                                data-bs-dismiss="modal"></button>
                        </div>

                        <div class="modal-body">
                            <p>
                                Informe o horário real de término do evento.
                            </p>

                            <div class="mb-3">
                                <label for="campoHoraFim" class="form-label">
                                    Horário de término
                                </label>

                                <input type="time" class="form-control"
                                    id="campoHoraFim" required>

                                <div class="invalid-feedback">
                                    O horário deve ser posterior ao início
                                    (${formatarHoraBr(horaInicio)}).
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary"
                                data-bs-dismiss="modal">
                                Cancelar
                            </button>

                            <button type="button" class="btn btn-success"
                                id="confirmarHoraFim">
                                Confirmar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;

        document.getElementById('modalHoraFim')?.remove();

        document.body.insertAdjacentHTML('beforeend', modalHTML);

        const modalElemento = document.getElementById('modalHoraFim');
        const campoHora = document.getElementById('campoHoraFim');
        const botaoConfirmar = document.getElementById('confirmarHoraFim');

        const modal = new bootstrap.Modal(modalElemento);

        botaoConfirmar.addEventListener('click', function () {
            const horaFim = campoHora.value;

            if (!horaFim || horaFim <= inicio) {
                campoHora.classList.add('is-invalid');
                return;
            }

            campoHora.classList.remove('is-invalid');

            resolve(horaFim);
            modal.hide();
        });

        campoHora.addEventListener('input', function () {
            campoHora.classList.remove('is-invalid');
        });

        modalElemento.addEventListener('hidden.bs.modal', function () {
            modalElemento.remove();
            resolve(null);
        }, { once: true });

        modal.show();
    });
}

// Carrega os dados de um evento pendente e preenche o formulário modal para edição
async function editarEvento(id) {
    if (!['ADMINISTRADOR', 'LIDERANCA'].includes(window.usuarioLogado?.perfil)) {
        await mostrarMensagem('Você não tem permissão para editar eventos.', 'error');
        return;
    }

    const { ok, data } = await apiRequest('../api/eventos.php', {
        method: 'GET'
    });

    if (!ok || !data.sucesso) {
        await mostrarMensagem('Não foi possível carregar os eventos.', 'error');
        return;
    }

    const evento = data.dados.find(
        ev => Number(ev.evento_id) === Number(id)
    );

    if (!evento || evento.evento_status !== 'PENDENTE') {
        await mostrarMensagem('Somente eventos pendentes podem ser editados.', 'error');
        return;
    }

    // Garante que os tipos de evento estejam carregados.
    await carregarTiposEvento();

    const form = document.getElementById('formCadastrarEvento');

    form.reset();

    edicaoEventoId = Number(id);

    document.getElementById('descricaoEvento').value =
        evento.evento_descricao;

    document.getElementById('tipoEvento').value =
        evento.tipo_evento_id;

    document.getElementById('dataEvento').value =
        evento.evento_data;

    document.getElementById('horaInicioEvento').value =
        String(evento.evento_hora_inicio).substring(0, 5);

    alterarBotaoFormulario(form, 'Atualizar Registro');

    abrirModalEdicao('modalCadastrarEvento', 'Editar Evento', 'modalEventoLabel');
}

// Envia uma requisição para alterar o status do evento para em andamento e atualiza a tabela
async function iniciarEvento(id) {
    const { ok, data } = await apiRequest('../api/eventos.php', {
        method: 'POST',
        body: JSON.stringify({ acao: 'iniciar', evento_id: id })
    });
    await mostrarMensagem(data.mensagem, ok && data.sucesso ? 'success' : 'error');
    if (ok && data.sucesso) {
		carregarEventos();
	}
}

// Solicita o horário de término, conclui o evento na API e atualiza as listas e resumos da tela
async function concluirEvento(id, horaInicio) {
    const horaFim = await solicitarHoraFim(horaInicio);

    if (!horaFim) {
		return;
	}

    const { ok, data } = await apiRequest('../api/eventos.php', {
        method: 'POST',
        body: JSON.stringify({ acao: 'concluir', evento_id: id, evento_hora_fim: horaFim })
    });

    await mostrarMensagem(data.mensagem, ok && data.sucesso ? 'success' : 'error');

    if (ok && data.sucesso) {
        carregarEventos();
        carregarOpcoesEscala();
        carregarEscalas();
		carregarOpcoesTroca();
        carregarResumoHome();
    }
}

// Pede confirmação ao usuário, cancela o evento na API e atualiza os dados exibidos na tela
async function cancelarEvento(id) {
    if (!await confirmarAcao('Tem certeza que deseja cancelar este evento?')) {
		return;
	}
    const { ok, data } = await apiRequest('../api/eventos.php', {
        method: 'POST',
        body: JSON.stringify({ acao: 'cancelar', evento_id: id })
    });
    await mostrarMensagem(data.mensagem, ok && data.sucesso ? 'success' : 'error');
    if (ok && data.sucesso) {
        carregarEventos();
        carregarOpcoesEscala();
		carregarOpcoesTroca();
        carregarResumoHome();
    }
}

// Busca os usuários ativos na API e preenche as opções do campo select de disponibilidade
async function carregarSelectUsuariosDisponibilidade() {
    const select = document.getElementById('usuarioDisponibilidade');
    if (!select) {
		return;
	}

    const { ok, data } = await apiRequest('../api/usuarios.php', { method: 'GET' });
    if (!ok || !data.sucesso) {
		return;
	}

    const ativos = (data.dados || []).filter(u => Number(u.usuario_status) === 1);
    select.innerHTML = '<option value="">Selecione um usuário...</option>' +
        ativos.map(u => `<option value="${u.usuario_id}">${escaparHtml(u.usuario_nome_completo)}</option>`).join('');
}

// Carrega as disponibilidades na tabela, ajusta colunas conforme o perfil e reaplica os filtros da tela
async function carregarDisponibilidades() {
    const tabela = document.getElementById('tabelaDadosDisponibilidade');
    if (!tabela) {
		return;
	}

    const isAdmin = window.usuarioLogado?.perfil === 'ADMINISTRADOR';
    const tbody = tabela.querySelector('tbody');

    const { ok, data } = await apiRequest('../api/disponibilidades.php', { method: 'GET' });
    if (!ok || !data.sucesso) {
		return;
	}

    if (data.dados.length === 0) {
        tbody.innerHTML = `<tr><td colspan="${isAdmin ? 9 : 7}" class="text-center text-muted py-4">Nenhuma disponibilidade cadastrada</td></tr>`;
		
		finalizarCarregamentoTabela(tabela);
        return;
    }

    tbody.innerHTML = data.dados.map(d => {
        const badgeSit = d.status === 'DISPONIVEL'
            ? '<span class="badge bg-success">DISPONÍVEL</span>'
            : '<span class="badge bg-danger">INDISPONÍVEL</span>';

        const acoesHtml = isAdmin
			? `
				<button class="btn btn-sm btn-outline-primary me-1"
						title="Editar"
						onclick="editarDisponibilidade(${d.id}, '${d.tipo}')">
					<i class="fa-solid fa-pen-to-square"></i>
				</button>

				<button class="btn btn-sm btn-outline-danger"
						title="Excluir"
						onclick="excluirDisponibilidade(${d.id}, '${d.tipo}')">
					<i class="fa-solid fa-trash"></i>
				</button>
			  `
			: '<span class="text-muted small">—</span>';

        const celulaId = isAdmin ? `<td>${d.id}</td>` : '';
        
		if (isAdmin) {
			return `
				<tr>
					${celulaId}
					<td>${escaparHtml(d.usuario_nome_completo)}</td>
					<td>${escaparHtml(d.tipo)}</td>
					<td>${formatarDataBr(d.data_especifica)}</td>
					<td>${escaparHtml(d.dia_semana_nome || '-')}</td>
					<td>${escaparHtml(d.turno || '-')}</td>
					<td>${escaparHtml(d.observacao || '-')}</td>
					<td>${badgeSit}</td>
					<td>${acoesHtml}</td>
				</tr>
			`;
		} else {
			return `
				<tr>
					${celulaId}
					<td>${escaparHtml(d.usuario_nome_completo)}</td>
					<td>${escaparHtml(d.tipo)}</td>
					<td>${formatarDataBr(d.data_especifica)}</td>
					<td>${escaparHtml(d.dia_semana_nome || '-')}</td>
					<td>${escaparHtml(d.turno || '-')}</td>
					<td>${escaparHtml(d.observacao || '-')}</td>
					<td>${badgeSit}</td>
				</tr>
			`;
		}
    }).join('');
	
	finalizarCarregamentoTabela(tabela);

    const campoBusca = document.getElementById('campoBuscaDisponibilidade');
    const campoTipo = document.getElementById('campoFiltroTipoDisponibilidade');

    if (campoBusca && campoTipo) {
        const evento = new Event('change');
        campoTipo.dispatchEvent(evento);
    }
}

// Busca uma disponibilidade específica e preenche o modal de edição respeitando o tipo (Pontual ou Recorrente)
async function editarDisponibilidade(id, tipo) {
    if (window.usuarioLogado?.perfil !== 'ADMINISTRADOR') {
        await mostrarMensagem('Apenas administradores podem editar disponibilidades.', 'error');
        return;
    }

    const { ok, data } = await apiRequest('../api/disponibilidades.php', {
        method: 'GET'
    });

    if (!ok || !data.sucesso) {
        await mostrarMensagem('Não foi possível carregar as disponibilidades.', 'error');
        return;
    }

    const disponibilidade = data.dados.find(d =>
		Number(d.id) === Number(id) && d.tipo === tipo
	);

    if (!disponibilidade) {
        await mostrarMensagem('Disponibilidade não encontrada.', 'error');
        return;
    }

    const form = document.getElementById('formCadastrarDisponibilidade');

    form.reset();

    edicaoDisponibilidade = {
        id: Number(id),
        tipo: tipo
    };

    // Preenche os dados que não poderão ser alterados.
    document.getElementById('usuarioDisponibilidade').value = disponibilidade.usuario_id;

    document.getElementById('usuarioDisponibilidade').disabled = true;

    document.getElementById('statusDisponibilidade').value = disponibilidade.status;

    document.getElementById('tipoDisponibilidade').value = tipo;
    document.getElementById('tipoDisponibilidade').disabled = true;

    const campoObservacoes = document.getElementById('observacoesDisponibilidade');

	campoObservacoes.value = disponibilidade.observacao || '';
	campoObservacoes.disabled = false;

    // Atualiza a exibição do tipo de disponibilidade.
    document.getElementById('tipoDisponibilidade')
        .dispatchEvent(new Event('change'));

    if (tipo === 'Pontual') {

        // Na pontual, somente a data poderá ser alterada.
        document.getElementById('dataPontual').value =
            disponibilidade.data_especifica;

    } else if (tipo === 'Recorrente') {

        // Na recorrente, somente o dia e o turno poderão ser alterados.
        const dias = {
            1: 'seg',
            2: 'ter',
            3: 'qua',
            4: 'qui',
            5: 'sex',
            6: 'sab',
            7: 'dom'
        };

        const dia = dias[Number(disponibilidade.dia_semana)];

        form.querySelectorAll('input[name^="recorrencia["]').forEach(chk => {
            chk.checked =
                chk.name === `recorrencia[${dia}][]` &&
                chk.value === disponibilidade.turno;
        });
    }

    alterarBotaoFormulario(form, 'Atualizar Registro');

    abrirModalEdicao('modalCadastrarDisponibilidade', 'Editar Disponibilidade', 'modalDisponibilidadeLabel');
}

// Solicita confirmação, exclui o registro de disponibilidade na API e atualiza a tabela
async function excluirDisponibilidade(id, tipo) {
    if (!await confirmarAcao('Remover este registro de disponibilidade?')) {
		return;
	}
	
    const { ok, data } = await apiRequest('../api/disponibilidades.php', {
        method: 'POST',
        body: JSON.stringify({ acao: 'excluir', id, tipo })
    });
    await mostrarMensagem(data.mensagem, ok && data.sucesso ? 'success' : 'error');
    if (ok && data.sucesso) {
		carregarDisponibilidades();
	}
}

// Armazena em memória as opções de escala carregadas da API e controla se os eventos dos campos já foram iniciados
let cacheOpcoesEscala = { eventos: [], funcoes: [], usuarios: [] };
let listenersEscalaConfigurados = false;

// Busca eventos, usuários e funções na API, preenche os selects do modal e configura filtros automáticos
async function carregarOpcoesEscala() {
    const selectEvento = document.getElementById('eventoEscala');
    const selectUsuario = document.getElementById('usuarioEscala');
    const selectFuncao = document.getElementById('funcaoEscala');
    const inputData = document.getElementById('dataEscala');

    if (!selectEvento) {
		return;
	}

    const { ok, data } = await apiRequest('../api/escalas.php?acao=opcoes_cadastro', { method: 'GET' });
    if (!ok || !data.sucesso) {
		return;
	}

    cacheOpcoesEscala = data;

    selectEvento.innerHTML = '<option value="">Selecione um evento...</option>' +
        (data.eventos || []).map(ev => `<option value="${ev.evento_id}" data-data="${ev.evento_data}">${escaparHtml(ev.evento_descricao)} (${formatarDataBr(ev.evento_data)} - ${formatarHoraBr(ev.evento_hora_inicio)})</option>`).join('');

    selectUsuario.innerHTML = '<option value="">Selecione um usuário...</option>' +
        (data.usuarios || []).map(u => `<option value="${u.usuario_id}" data-funcoes="${u.funcoes_ids}">${escaparHtml(u.usuario_nome_completo)}</option>`).join('');

    selectFuncao.innerHTML = '<option value="">Selecione uma função...</option>' +
        (data.funcoes || []).map(f => `<option value="${f.funcao_id}">${escaparHtml(f.funcao_descricao)}</option>`).join('');

    if (!listenersEscalaConfigurados) {
        listenersEscalaConfigurados = true;

        selectEvento.addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            inputData.value = opt ? (opt.getAttribute('data-data') || '') : '';
        });

        selectUsuario.addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            const idsPermitidos = (opt?.getAttribute('data-funcoes') || '').split(',').filter(Boolean);

            selectFuncao.innerHTML = '<option value="">Selecione uma função...</option>' +
                (cacheOpcoesEscala.funcoes || [])
                    .filter(f => idsPermitidos.includes(String(f.funcao_id)))
                    .map(f => `<option value="${f.funcao_id}">${escaparHtml(f.funcao_descricao)}</option>`)
                    .join('');
        });
    }
}

// Carrega as escalas na tabela adaptando as colunas e botões de ação conforme o perfil do usuário e status do evento
async function carregarEscalas() {
    const tabela = document.getElementById('tabelaDadosEscala');
    if (!tabela) {
		return;
	}

    const perfil = window.usuarioLogado?.perfil;
    const isAdmin = perfil === 'ADMINISTRADOR';
    const isMembro = perfil === 'MEMBRO';
    const tbody = tabela.querySelector('tbody');

    const { ok, data } = await apiRequest('../api/escalas.php', { method: 'GET' });
    if (!ok || !data.sucesso) {
		return;
	}

    if (data.dados.length === 0) {
        const cols = isAdmin ? 9 : (isMembro ? 5 : 8);
        tbody.innerHTML = `<tr><td colspan="${cols}" class="text-center text-muted py-4">Nenhuma escala cadastrada</td></tr>`;
        
		finalizarCarregamentoTabela(tabela);
        return;
    }

    const badges = {
        AGUARDANDO_ACEITE: '<span class="badge bg-warning text-dark">Aguardando Aceite</span>',
        ACEITA: '<span class="badge bg-success">Aceita</span>'
    };

    tbody.innerHTML = data.dados.map(es => {
        const eventoAberto = ['PENDENTE', 'EM_ANDAMENTO'].includes(es.evento_status);
        let acoesHtml = '<span class="text-muted small">—</span>';

        
        if (eventoAberto) {
            const btnEditar = !isMembro && es.escala_status === 'AGUARDANDO_ACEITE'
                ? `<button class="btn btn-sm btn-outline-primary me-1"
                           title="Editar Escala"
                           onclick="editarEscala(${es.escala_id})">
                       <i class="fa-solid fa-pen-to-square"></i>
                   </button>`
                : '';

            const btnAceitar = es.escala_status !== 'ACEITA'
                ? `<button class="btn btn-sm btn-outline-success me-1" title="Aceitar Escala" onclick="responderEscala(${es.escala_id}, 'aceitar')"><i class="fa-solid fa-check"></i></button>`
                : '';

            acoesHtml = (btnEditar + btnAceitar) ||
                '<span class="text-muted small">—</span>';
        }

        const statusComMotivo = badges[es.escala_status] || escaparHtml(es.escala_status);

        if (isMembro) {
            return `
                <tr>
                    <td>${escaparHtml(es.evento_nome)}</td>
                    <td>${escaparHtml(es.funcao_nome)}</td>
                    <td>${formatarDataBr(es.evento_data)} (${formatarHoraBr(es.evento_hora_inicio)})</td>
                    <td>${statusComMotivo}</td>
                    <td>${acoesHtml}</td>
                </tr>
            `;
        }

        return `
            <tr>
                ${isAdmin ? `<td>${es.escala_id}</td>` : ''}
                <td>${escaparHtml(es.usuario_nome)}</td>
                <td>${escaparHtml(es.evento_nome)}</td>
                <td>${escaparHtml(es.funcao_nome)}</td>
                <td>${formatarDataBr(es.evento_data)}</td>
                <td>${escaparHtml(es.confirmada_por_nome || '-')}</td>
                <td>${escaparHtml(es.escala_resposta_em_local || '-')}</td>
                <td>${statusComMotivo}</td>
                <td>${acoesHtml}</td>
            </tr>
        `;
    }).join('');
	
	finalizarCarregamentoTabela(tabela);
}

// Valida permissões, carrega os dados de uma escala pendente de aceite e preenche o formulário modal para edição
async function editarEscala(id) {
    const perfil = window.usuarioLogado?.perfil;

    if (!['ADMINISTRADOR', 'LIDERANCA'].includes(perfil)) {
        await mostrarMensagem('Você não tem permissão para editar escalas.', 'error');
        return;
    }

    const { ok, data } = await apiRequest('../api/escalas.php', {
        method: 'GET'
    });

    if (!ok || !data.sucesso) {
        await mostrarMensagem('Não foi possível carregar as escalas.', 'error');
        return;
    }

    const escala = data.dados.find(
        es => Number(es.escala_id) === Number(id)
    );

    if (!escala) {
        await mostrarMensagem('Escala não encontrada.', 'error');
        return;
    }

    if (escala.escala_status !== 'AGUARDANDO_ACEITE' || !['PENDENTE', 'EM_ANDAMENTO'].includes(escala.evento_status)) {
        await mostrarMensagem('Esta escala não pode ser editada.', 'error');
        return;
    }

    await carregarOpcoesEscala();

    const form = document.getElementById('formCadastrarEscala');

    form.reset();

    edicaoEscalaId = Number(id);

    const selectEvento = document.getElementById('eventoEscala');
    const selectUsuario = document.getElementById('usuarioEscala');
    const selectFuncao = document.getElementById('funcaoEscala');

    selectEvento.value = escala.evento_id;
	
	const eventoSelecionado = cacheOpcoesEscala.eventos.find(ev => Number(ev.evento_id) === Number(escala.evento_id));

	document.getElementById('dataEscala').value = eventoSelecionado ? eventoSelecionado.evento_data : '';

    selectUsuario.value = escala.usuario_id;

    // Atualiza as funções permitidas para o usuário selecionado.
    selectUsuario.dispatchEvent(new Event('change'));

    selectFuncao.value = escala.funcao_id;

    alterarBotaoFormulario(form, 'Atualizar Registro');

    abrirModalEdicao('modalCadastrarEscala', 'Editar Escala', 'modalEscalaLabel');
}

// Solicita confirmação do usuário, registra o aceite da escala na API e atualiza a tabela e o resumo da tela
async function responderEscala(escalaId, acao) {
    if (acao !== 'aceitar') {
		return;
	}

    if (!await confirmarAcao('Confirmar aceite desta escala?')) {
		return;
	}

    const { ok, data } = await apiRequest('../api/escalas.php', {
        method: 'POST',
        body: JSON.stringify({ acao: 'aceitar', escala_id: escalaId })
    });

    await mostrarMensagem(data.mensagem, ok && data.sucesso ? 'success' : 'error');

    if (ok && data.sucesso) {
        carregarEscalas();
		carregarOpcoesTroca();
        carregarResumoHome();
    }
}

// Armazena o estado da paginação associado a cada tabela sem impedir a coleta de lixo da memória.
const estadosPaginacao = new WeakMap();

// Cria e insere os controles de paginação e o seletor de itens por página abaixo da tabela.
function configurarPaginacao(tabelaId) {
    const tabela = document.getElementById(tabelaId);

    if (!tabela || !tabela.tBodies.length) return;

    // Evita criar controles duplicados.
    if (estadosPaginacao.has(tabela)) {
        atualizarPaginacao(tabela);
        return;
    }

    const controles = document.createElement('div');

    controles.className =
        'd-flex flex-column flex-md-row justify-content-between align-items-center gap-2 mt-3';

    controles.innerHTML = `
        <nav aria-label="Paginação da tabela">
            <ul class="pagination pagination-sm mb-0"></ul>
        </nav>

        <div class="d-flex align-items-center gap-2">
            <label class="form-label mb-0 text-nowrap">
                Linhas por página:
            </label>

            <select class="form-select form-select-sm"
                    style="width: auto;">
                <option value="10">10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>
            </select>
        </div>
    `;

    const areaTabela = tabela.closest('.table-responsive') || tabela;

    areaTabela.insertAdjacentElement('afterend', controles);

    const estado = {
        paginaAtual: 1,
        limite: 10,
        controles
    };

    estadosPaginacao.set(tabela, estado);

    const seletorLimite = controles.querySelector('select');

    seletorLimite.addEventListener('change', function () {
        estado.limite = Number(this.value);
        estado.paginaAtual = 1;
        atualizarPaginacao(tabela);
    });

    controles.addEventListener('click', function (e) {
        const botao = e.target.closest('[data-pagina]');

        if (!botao) return;

        estado.paginaAtual = Number(botao.dataset.pagina);

        atualizarPaginacao(tabela);
    });

    atualizarPaginacao(tabela);
}

// Aplica os filtros ativos, exibe apenas as linhas da página atual e atualiza os controles da tabela.
function atualizarPaginacao(tabela) {
    const estado = estadosPaginacao.get(tabela);

    if (!estado || !tabela.tBodies.length) return;

    // Reaplica a pesquisa/filtro aos registros recém-carregados.
    if (typeof estado.aplicarFiltro === 'function') {
        estado.aplicarFiltro();
    }

    const tbody = tabela.tBodies[0];
    const todasLinhas = Array.from(tbody.rows);

    const linhasDados = todasLinhas.filter(
        linha => !linha.querySelector('td[colspan]')
    );

    const linhasFiltradas = linhasDados.filter(
        linha => linha.dataset.filtroVisivel !== 'false'
    );

    const totalPaginas = Math.max(
        1,
        Math.ceil(linhasFiltradas.length / estado.limite)
    );

    estado.paginaAtual = Math.min(estado.paginaAtual, totalPaginas);

    const inicio = (estado.paginaAtual - 1) * estado.limite;
    const fim = inicio + estado.limite;

    linhasDados.forEach(linha => {
        linha.style.display = 'none';
    });

    linhasFiltradas.slice(inicio, fim).forEach(linha => {
        linha.style.display = '';
    });

    todasLinhas
        .filter(linha => linha.querySelector('td[colspan]'))
        .forEach(linha => {
            linha.style.display =
                linhasFiltradas.length === 0 ? '' : 'none';
        });

    renderizarBotoesPaginacao(
        estado,
        totalPaginas,
        linhasFiltradas.length
    );
}

// Gera os botões numéricos, reticências e o texto de resumo da contagem de registros na paginação.
function renderizarBotoesPaginacao(estado, totalPaginas, totalRegistros) {
    const lista = estado.controles.querySelector('.pagination');

    lista.innerHTML = '';

    function adicionarBotao(texto, pagina, desabilitado = false, ativo = false) {
        const item = document.createElement('li');
        item.className = `page-item${desabilitado ? ' disabled' : ''}${ativo ? ' active' : ''}`;

        const botao = document.createElement('button');
        botao.type = 'button';
        botao.className = 'page-link';
        botao.textContent = texto;

        if (!desabilitado) {
            botao.dataset.pagina = pagina;
        }

        item.appendChild(botao);
        lista.appendChild(item);
    }

    function adicionarReticencias() {
        const item = document.createElement('li');
        item.className = 'page-item disabled';

        const texto = document.createElement('span');
        texto.className = 'page-link';
        texto.textContent = '...';

        item.appendChild(texto);
        lista.appendChild(item);
    }

    adicionarBotao(
        '‹',
        estado.paginaAtual - 1,
        estado.paginaAtual === 1
    );

    let paginas = [];

    if (totalPaginas <= 5) {
        paginas = Array.from(
            { length: totalPaginas },
            (_, i) => i + 1
        );
    } else if (estado.paginaAtual <= 4) {
        paginas = [1, 2, 3, 4, '...', totalPaginas];
    } else if (estado.paginaAtual >= totalPaginas - 3) {
        paginas = [
            1,
            '...',
            totalPaginas - 3,
            totalPaginas - 2,
            totalPaginas - 1,
            totalPaginas
        ];
    } else {
        paginas = [
            1,
            '...',
            estado.paginaAtual - 1,
            estado.paginaAtual,
            estado.paginaAtual + 1,
            '...',
            totalPaginas
        ];
    }

    paginas.forEach(pagina => {
        if (pagina === '...') {
            adicionarReticencias();
        } else {
            adicionarBotao(
                String(pagina),
                pagina,
                false,
                pagina === estado.paginaAtual
            );
        }
    });

    adicionarBotao(
        '›',
        estado.paginaAtual + 1,
        estado.paginaAtual === totalPaginas
    );

    const inicio = totalRegistros === 0
        ? 0
        : (estado.paginaAtual - 1) * estado.limite + 1;

    const fim = Math.min(
        estado.paginaAtual * estado.limite,
        totalRegistros
    );

    let resumo = estado.controles.querySelector('.resumo-paginacao');

    if (!resumo) {
        resumo = document.createElement('small');
        resumo.className = 'text-muted resumo-paginacao';
        estado.controles.appendChild(resumo);
    }

    resumo.textContent =
        `Exibindo ${inicio}–${fim} de ${totalRegistros} registros`;
}

// Inicializa e atualiza a paginação da tabela após o carregamento dos dados.
function finalizarCarregamentoTabela(tabela) {
    if (!tabela) return;

    configurarPaginacao(tabela.id);
    atualizarPaginacao(tabela);
}

// Inicializa os filtros de busca, carrega os dados iniciais e configura o envio e reset dos formulários de Eventos, Disponibilidades e Escalas
function inicializarOperacional() {
    filtrarTabelaLocal('campoBuscaEvento', 'tabelaDadosEvento');
    filtrarTabelaLocal('campoBuscaEscala', 'tabelaDadosEscala');

    configurarFiltroDisponibilidades();

    carregarEventos();
    carregarSelectUsuariosDisponibilidade();
    carregarDisponibilidades();
    carregarOpcoesEscala();
    carregarEscalas();

    const formEvento = document.getElementById('formCadastrarEvento');
    if (formEvento) {
        formEvento.addEventListener('submit', async function (e) {
            e.preventDefault();
			
			const liberarEnvio = bloquearEnvioFormulario(formEvento);
			if (!liberarEnvio) return;

			try {
				const payload = {
					acao: edicaoEventoId ? 'editar' : 'criar',
					evento_id: edicaoEventoId,
					descricaoEvento: document.getElementById('descricaoEvento').value.trim(),
					tipoEvento: document.getElementById('tipoEvento').value,
					dataEvento: document.getElementById('dataEvento').value,
					horaInicioEvento: document.getElementById('horaInicioEvento').value
				};
				const { ok, data } = await apiRequest('../api/eventos.php', {
					method: 'POST',
					body: JSON.stringify(payload)
				});
				if (ok && data.sucesso) {
                    await fecharModalAntesDeMensagem('modalCadastrarEvento', data.mensagem, 'success');
					formEvento.reset();
					edicaoEventoId = null;
					alterarBotaoFormulario(formEvento, 'Salvar Cadastro');
					carregarEventos();
					carregarOpcoesEscala();
					carregarResumoHome();
				} else {
                    await fecharModalAntesDeMensagem(
                        'modalCadastrarEvento',
                        data.mensagem,
                        'error'
                    );
                }
			} catch (erro) {
				console.error('Erro ao cadastrar:', erro);
				await mostrarMensagem('Não foi possível concluir o cadastro. Verifique sua conexão e tente novamente.', 'error');
			} finally {
				liberarEnvio();
			}
        });
		
		document.getElementById('modalCadastrarEvento')
			?.addEventListener('hidden.bs.modal', function () {
				formEvento.reset();
				edicaoEventoId = null;

				alterarBotaoFormulario(formEvento, 'Salvar Cadastro');

				document.getElementById('modalEventoLabel').textContent =
					'Cadastrar Evento';
			});
    }

    const formDisponibilidade = document.getElementById('formCadastrarDisponibilidade');

	if (formDisponibilidade) {
		formDisponibilidade.querySelectorAll('input[name^="recorrencia["]').forEach(chk => {
			chk.addEventListener('change', function () {

				if (edicaoDisponibilidade && this.checked) {
					formDisponibilidade.querySelectorAll('input[name^="recorrencia["]').forEach(outro => {
						if (outro !== this) {
							outro.checked = false;
						}
					});
				}

			});
		});

		// Envio do formulário: cadastro ou edição.
		formDisponibilidade.addEventListener('submit', async function (e) {
			e.preventDefault();

			const liberarEnvio = bloquearEnvioFormulario(formDisponibilidade);
			if (!liberarEnvio) return;

			try {

				let payload;

				// ==========================================
				// MODO EDIÇÃO
				// ==========================================

				if (edicaoDisponibilidade) {

					payload = {
						acao: 'editar',
						id: edicaoDisponibilidade.id,
						tipo: edicaoDisponibilidade.tipo,
						status: document.getElementById('statusDisponibilidade').value,
						observacao: document.getElementById('observacoesDisponibilidade').value
					};

					if (edicaoDisponibilidade.tipo === 'Pontual') {

						payload.data = document.getElementById('dataPontual').value;

						if (!payload.data) {
							await mostrarMensagem('Informe a data da disponibilidade.', 'warning');
							return;
						}

					} else if (edicaoDisponibilidade.tipo === 'Recorrente') {

						const selecionado = formDisponibilidade.querySelector('input[name^="recorrencia["]:checked');

						if (!selecionado) {
							await mostrarMensagem('Selecione um dia da semana e um turno.', 'warning');
							return;
						}

						const dias = {
							seg: 1,
							ter: 2,
							qua: 3,
							qui: 4,
							sex: 5,
							sab: 6,
							dom: 7
						};

						const correspondencia = selecionado.name.match(
							/recorrencia\[([a-z]+)\]/
						);

						if (!correspondencia || !dias[correspondencia[1]]) {
							await mostrarMensagem('Dia da semana inválido.', 'error');
							return;
						}

						payload.dia_semana = dias[correspondencia[1]];
						payload.turno = selecionado.value;
					}

				}

				// ==========================================
				// MODO CADASTRO
				// ==========================================

				else {

					const recorrencia = {};
					const tipo = document.getElementById('tipoDisponibilidade').value;

					if (tipo === 'Recorrente') {

						formDisponibilidade.querySelectorAll(
							'input[name^="recorrencia["]:checked'
						).forEach(chk => {

							const correspondencia = chk.name.match(
								/recorrencia\[([a-z]+)\]/
							);

							if (correspondencia) {
								const dia = correspondencia[1];

								if (!recorrencia[dia]) {
									recorrencia[dia] = [];
								}

								recorrencia[dia].push(chk.value);
							}

						});
					}

					payload = {
						acao: 'criar',
						usuarioDisponibilidade: document.getElementById('usuarioDisponibilidade').value,
						statusDisponibilidade: document.getElementById('statusDisponibilidade').value,
						tipoDisponibilidade: tipo,
						dataPontual: document.getElementById('dataPontual').value,
						recorrencia: recorrencia,
						observacoesDisponibilidade: document.getElementById('observacoesDisponibilidade').value
					};
				}

				// ==========================================
				// ENVIO PARA A API
				// ==========================================

				const { ok, data } = await apiRequest('../api/disponibilidades.php', {
					method: 'POST',
					body: JSON.stringify(payload)
				});
				if (ok && data.sucesso) {
                    await fecharModalAntesDeMensagem('modalCadastrarDisponibilidade', data.mensagem, 'success');
					formDisponibilidade.reset();

					edicaoDisponibilidade = null;

					document.getElementById('usuarioDisponibilidade').disabled = false;
					document.getElementById('tipoDisponibilidade').disabled = false;
					document.getElementById('observacoesDisponibilidade').disabled = false;

					alterarBotaoFormulario(formDisponibilidade, 'Salvar Cadastro');

					carregarDisponibilidades();
				} else {
                    await fecharModalAntesDeMensagem('modalCadastrarDisponibilidade', data.mensagem, 'error');
                }

			} catch (erro) {

				console.error('Erro ao salvar disponibilidade:', erro);

				await mostrarMensagem('Não foi possível concluir a operação. Verifique sua conexão e tente novamente.', 'error');

			} finally {
				liberarEnvio();
			}
		});
		
		document.getElementById('modalCadastrarDisponibilidade')
			?.addEventListener('hidden.bs.modal', function () {

				formDisponibilidade.reset();

				edicaoDisponibilidade = null;

				document.getElementById('usuarioDisponibilidade').disabled = false;
				document.getElementById('tipoDisponibilidade').disabled = false;
				document.getElementById('observacoesDisponibilidade').disabled = false;

				alterarBotaoFormulario(formDisponibilidade, 'Salvar Cadastro');

				document.getElementById('modalDisponibilidadeLabel').textContent = 'Cadastrar Disponibilidade';
			});
	}

    const formEscala = document.getElementById('formCadastrarEscala');
    if (formEscala) {
        formEscala.addEventListener('submit', async function (e) {
            e.preventDefault();
            
			const liberarEnvio = bloquearEnvioFormulario(formEscala);
			if (!liberarEnvio) return;

			try {
				const payload = {
					acao: edicaoEscalaId ? 'editar' : 'criar',
					escala_id: edicaoEscalaId,
					eventoEscala: document.getElementById('eventoEscala').value,
					usuarioEscala: document.getElementById('usuarioEscala').value,
					funcaoEscala: document.getElementById('funcaoEscala').value,
					confirmar_disponibilidade: false
				};

				let { ok, data } = await apiRequest('../api/escalas.php', {
					method: 'POST',
					body: JSON.stringify(payload)
				});

				if (ok && data.requer_confirmacao) {
					if (!await confirmarAcao(data.mensagem)) return;
					payload.confirmar_disponibilidade = true;
					({ ok, data } = await apiRequest('../api/escalas.php', {
						method: 'POST',
						body: JSON.stringify(payload)
					}));
				}
				if (ok && data.sucesso) {
                    await fecharModalAntesDeMensagem('modalCadastrarEscala', data.mensagem, 'success');
					formEscala.reset();
					edicaoEscalaId = null;
					alterarBotaoFormulario(formEscala, 'Salvar Cadastro');
					carregarEscalas();
					carregarOpcoesTroca();
					carregarResumoHome();
				} else {
                    await fecharModalAntesDeMensagem('modalCadastrarEscala', data.mensagem, 'error');
                }
	        } catch (erro) {
				console.error('Erro ao cadastrar:', erro);
				await mostrarMensagem('Não foi possível concluir o cadastro. Verifique sua conexão e tente novamente.', 'error');
			} finally {
				liberarEnvio();
			}
        });
		
		document.getElementById('modalCadastrarEscala')
			?.addEventListener('hidden.bs.modal', function () {
				formEscala.reset();
				edicaoEscalaId = null;

				alterarBotaoFormulario(formEscala, 'Salvar Cadastro');

				document.getElementById('modalEscalaLabel').textContent = 'Cadastrar Escala';
			});
    }
}

let cacheOpcoesTroca = { escalas: [], substitutos: [] };
let listenersTrocaConfigurados = false;

// Busca na API as escalas disponíveis e os substitutos elegíveis, preenchendo a tabela de seleção no modal
async function carregarOpcoesTroca() {
    const tbody = document.querySelector('#tabelaEscalasModalTroca tbody');
    if (!tbody) return;

    const { ok, data } = await apiRequest('../api/trocas.php?acao=opcoes_troca', { method: 'GET' });
    if (!ok || !data.sucesso) return;

    cacheOpcoesTroca = data;
    const escalas = data.escalas || [];

    if (escalas.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">Nenhuma escala disponível para troca</td></tr>';
        return;
    }

    tbody.innerHTML = escalas.map(es => `
        <tr>
            <td>${formatarDataBr(es.evento_data)}</td>
            <td>${escaparHtml(es.evento_nome)}</td>
            <td>${escaparHtml(es.funcao_nome)}</td>
            <td>${escaparHtml(es.usuario_nome || '-')}</td>
            <td class="text-end">
                <button type="button" class="btn btn-sm btn-primary" onclick="selecionarEscalaParaTroca(${es.escala_id})">
                    Selecionar
                </button>
            </td>
        </tr>
    `).join('');

    if (!listenersTrocaConfigurados) {
        listenersTrocaConfigurados = true;
        filtrarTabelaLocal('campoBuscaEscalaModalTroca', 'tabelaEscalasModalTroca');
    }
}

// Preenche o formulário de solicitação com os dados da escala escolhida, filtra os substitutos habilitados e alterna os modais
function selecionarEscalaParaTroca(escalaId) {
    const es = (cacheOpcoesTroca.escalas || []).find(item => Number(item.escala_id) === Number(escalaId));
    if (!es) {
		return;
	}

    const inputId = document.getElementById('escalaSolicitacaoTroca');
    const inputTexto = document.getElementById('escalaSelecionadaTexto');
    if (inputId) {
		inputId.value = es.escala_id;
	}
    if (inputTexto) {
		inputTexto.value = `${es.evento_nome} - ${es.funcao_nome} (${formatarDataBr(es.evento_data)})`;
	}

    const inputData = document.getElementById('dataEscalaSolicitacaoTroca');
    const inputFuncao = document.getElementById('funcaoSolicitacaoTroca');
    const inputEvento = document.getElementById('eventoSolicitacaoTroca');

    if (inputData) {
		inputData.value = es.evento_data || '';
	}
    if (inputFuncao) {
		inputFuncao.value = es.funcao_nome || '';
	}
    if (inputEvento) {
		inputEvento.value = es.evento_nome || '';
	}

    const selectDestino = document.getElementById('usuarioDestinoSolicitacaoTroca');
    if (selectDestino) {
        const elegiveis = (cacheOpcoesTroca.substitutos || []).filter(u => {
            const funcoes = String(u.funcoes_ids || '').split(',');
            return String(u.usuario_id) !== String(es.usuario_id) && funcoes.includes(String(es.funcao_id));
        });

        selectDestino.innerHTML = '<option value="">Qualquer membro habilitado (troca aberta)...</option>' +
            elegiveis.map(u => `<option value="${u.usuario_id}">${escaparHtml(u.usuario_nome_completo)}</option>`).join('');
    }

    const modalSelecaoEl = document.getElementById('modalSelecionarEscalaTroca');
    const modalCadastroEl = document.getElementById('modalCadastrarSolicitacaoTroca');

    if (modalSelecaoEl && modalCadastroEl) {
        modalSelecaoEl.addEventListener('hidden.bs.modal', function reabrirCadastro() {
            bootstrap.Modal.getOrCreateInstance(modalCadastroEl).show();
        }, { once: true });

        bootstrap.Modal.getInstance(modalSelecaoEl)?.hide();
    }
}

// Retorna uma etiqueta HTML estilizada do Bootstrap de acordo com o status atual da solicitação de troca
function formatarBadgeStatusTroca(status) {
    const mapa = {
        AGUARDANDO_SUBSTITUTO: '<span class="badge bg-warning text-dark">Aguardando Substituto</span>',
        RECUSADA_PELO_SUBSTITUTO: '<span class="badge bg-danger">Recusada pelo Substituto</span>',
        AGUARDANDO_LIDERANCA: '<span class="badge bg-info text-dark">Aguardando Liderança</span>',
        APROVADA: '<span class="badge bg-success">Aprovada</span>',
        RECUSADA_PELA_LIDERANCA: '<span class="badge bg-danger">Recusada pela Liderança</span>',
        CANCELADA: '<span class="badge bg-secondary">Cancelada</span>'
    };
    return mapa[status] || `<span class="badge bg-secondary">${escaparHtml(status)}</span>`;
	
	//Aguardando substituto aparece após a abertura da solicitação
	//Aguardando liderança aparece se o usuário de destino aceitar a troca
	//Aprovada aparece se a liderança aprovar
}

// Carrega e renderiza a lista de solicitações de troca na tabela principal, adaptando as colunas e botões de ação ao perfil do usuário
async function carregarSolicitacoesTroca() {
    const tabela = document.getElementById('tabelaDadosSolicitacaoTroca');
    if (!tabela) {
		return;
	}

    const perfil = window.usuarioLogado?.perfil;
    const isAdmin = perfil === 'ADMINISTRADOR';
    const isLider = perfil === 'LIDERANCA';
    const isMembro = perfil === 'MEMBRO';
    const tbody = tabela.querySelector('tbody');

    const url = isMembro ? '../api/trocas.php?filtro=minhas' : '../api/trocas.php';
    const { ok, data } = await apiRequest(url, { method: 'GET' });
    if (!ok || !data.sucesso) {
		return;
	}

    const lista = data.dados || [];
    if (lista.length === 0) {
        const cols = isAdmin ? 13 : (isMembro ? 10 : 12);
        tbody.innerHTML = `<tr><td colspan="${cols}" class="text-center text-muted py-4">Nenhuma solicitação cadastrada</td></tr>`;
		
		finalizarCarregamentoTabela(tabela);
        return;
    }

    tbody.innerHTML = lista.map(t => {
        const id = t.solicitacao_troca_id;
        const status = t.solicitacao_troca_status;
        const uid = Number(window.usuarioLogado?.id);
        let acoesHtml = '<span class="text-muted small">—</span>';

        if (isMembro) {
            if (['AGUARDANDO_SUBSTITUTO', 'AGUARDANDO_LIDERANCA'].includes(status) && Number(t.usuario_origem_id) === uid) {
                acoesHtml = `<button class="btn btn-sm btn-outline-secondary" onclick="cancelarTroca(${id})" title="Cancelar Solicitação"><i class="fa-solid fa-ban"></i></button>`;
            }
            return `
                <tr>
                    <td>${formatarDataBr(t.evento_data)}</td>
                    <td>${escaparHtml(t.evento_nome)}</td>
                    <td>${escaparHtml(t.funcao_nome)}</td>
                    <td>${escaparHtml(t.usuario_destino_nome || 'Em aberto')}</td>
                    <td>${escaparHtml(t.solicitacao_troca_data_local || '-')}</td>
                    <td>${escaparHtml(t.data_resposta_substituto_local || '-')}</td>
                    <td>${escaparHtml(t.data_decisao_lideranca_local || '-')}</td>
                    <td>${escaparHtml(t.solicitacao_troca_motivo)}</td>
                    <td>${formatarBadgeStatusTroca(status)}</td>
                    <td>${acoesHtml}</td>
                </tr>
            `;
        }

        if (status === 'AGUARDANDO_SUBSTITUTO' && Number(t.usuario_destino_id) === uid) {
            acoesHtml = `
                <button class="btn btn-sm btn-outline-success me-1" onclick="responderSubstitutoTroca(${id}, 'ACEITAR')" title="Aceitar Substituição"><i class="fa-solid fa-check"></i></button>
                <button class="btn btn-sm btn-outline-danger" onclick="responderSubstitutoTroca(${id}, 'RECUSAR')" title="Recusar Substituição"><i class="fa-solid fa-xmark"></i></button>
            `;
        } else if ((isAdmin || isLider) && status === 'AGUARDANDO_LIDERANCA') {
            const precisaEscolherDestino = !t.usuario_destino_id;
            acoesHtml = `
                <button class="btn btn-sm btn-success me-1" onclick="decidirLiderancaTroca(${id}, 'APROVAR', ${precisaEscolherDestino}, ${Number(t.usuario_origem_id)}, ${Number(t.funcao_id)})" title="Aprovar Troca"><i class="fa-solid fa-check-double"></i></button>
                <button class="btn btn-sm btn-danger me-1" onclick="decidirLiderancaTroca(${id}, 'RECUSAR', false, 0, 0)" title="Rejeitar Troca"><i class="fa-solid fa-ban"></i></button>
            `;
        } else if ((isAdmin || isLider) && status === 'AGUARDANDO_SUBSTITUTO') {
            acoesHtml = `<button class="btn btn-sm btn-outline-secondary" onclick="cancelarTroca(${id})" title="Cancelar Solicitação"><i class="fa-solid fa-ban"></i></button>`;
        }

        return `
            <tr>
                ${isAdmin ? `<td>${id}</td>` : ''}
                <td>${formatarDataBr(t.evento_data)}</td>
                <td>${escaparHtml(t.evento_nome)}</td>
                <td>${escaparHtml(t.funcao_nome)}</td>
                <td>${escaparHtml(t.usuario_origem_nome)}</td>
                <td>${escaparHtml(t.usuario_destino_nome || 'Em aberto')}</td>
                <td>${escaparHtml(t.usuario_responsavel_nome || '-')}</td>
                <td>${escaparHtml(t.solicitacao_troca_data_local || '-')}</td>
                <td>${escaparHtml(t.data_resposta_substituto_local || '-')}</td>
                <td>${escaparHtml(t.data_decisao_lideranca_local || '-')}</td>
                <td>${escaparHtml(t.solicitacao_troca_motivo)}</td>
                <td>${formatarBadgeStatusTroca(status)}</td>
                <td>${acoesHtml}</td>
            </tr>
        `;
    }).join('');
	
	finalizarCarregamentoTabela(tabela);
}

// Lista na tabela de análise as solicitações de troca pendentes que aguardam o aceite ou recusa do membro logado
async function carregarAnaliseTrocaMembro() {
    const tabela = document.getElementById('tabelaDadosAnaliseTroca');
    if (!tabela) {
		return;
	}

    const tbody = tabela.querySelector('tbody');
    const { ok, data } = await apiRequest('../api/trocas.php?filtro=analise_substituto', { method: 'GET' });
    if (!ok || !data.sucesso) {
		return;
	}
	
    const lista = data.dados || [];
    if (lista.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">Nenhuma solicitação aguardando seu aceite</td></tr>';
		
		finalizarCarregamentoTabela(tabela);
        return;
    }

    tbody.innerHTML = lista.map(t => `
        <tr>
            <td>${formatarDataBr(t.evento_data)} (${formatarHoraBr(t.evento_hora_inicio)})</td>
            <td>${escaparHtml(t.evento_nome)}</td>
            <td>${escaparHtml(t.funcao_nome)}</td>
            <td>${escaparHtml(t.usuario_origem_nome)}</td>
            <td>${escaparHtml(t.solicitacao_troca_motivo)}</td>
            <td>
                <button class="btn btn-sm btn-success me-1" onclick="responderSubstitutoTroca(${t.solicitacao_troca_id}, 'ACEITAR')" title="Aceitar Substituição"><i class="fa-solid fa-check"></i> Aceitar</button>
                <button class="btn btn-sm btn-danger" onclick="responderSubstitutoTroca(${t.solicitacao_troca_id}, 'RECUSAR')" title="Recusar Substituição"><i class="fa-solid fa-xmark"></i> Recusar</button>
            </td>
        </tr>
    `).join('');
	
	finalizarCarregamentoTabela(tabela);
}

// Cria e exibe dinamicamente um modal para que a liderança escolha um substituto em solicitações abertas sem destino definido
async function selecionarSubstitutoModal(elegiveis) {
    let modalEl = document.getElementById('modalEscolherSubstituto');

    if (!modalEl) {
        modalEl = document.createElement('div');
        modalEl.id = 'modalEscolherSubstituto';
        modalEl.className = 'modal fade';
        modalEl.tabIndex = -1;
        modalEl.setAttribute('aria-hidden', 'true');

        modalEl.innerHTML = `
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Selecionar Substituto</h5>
                        <button type="button" class="btn-close"
                            data-bs-dismiss="modal" aria-label="Fechar"></button>
                    </div>

                    <form id="formEscolherSubstituto">
                        <div class="modal-body">
                            <p>Esta solicitação foi aberta sem substituto definido.</p>

                            <label for="selectSubstituto" class="form-label">
                                Selecione o membro que assumirá a escala:
                            </label>

                            <select class="form-select" id="selectSubstituto"
                                required>
                                <option value="">Selecione um membro...</option>
                            </select>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary"
                                data-bs-dismiss="modal">
                                Cancelar
                            </button>

                            <button type="submit" class="btn btn-success">
                                Confirmar seleção
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        `;

        document.body.appendChild(modalEl);
    }

    const select = modalEl.querySelector('#selectSubstituto');
    const form = modalEl.querySelector('#formEscolherSubstituto');

    select.innerHTML = '<option value="">Selecione um usuário...</option>';

    elegiveis.forEach(usuario => {
        const option = document.createElement('option');
        option.value = usuario.usuario_id;
        const perfil = usuario.usuario_perfil === 'LIDERANCA'
            ? 'Liderança'
            : 'Membro';

        option.textContent = `${usuario.usuario_nome_completo} (${perfil})`;
        select.appendChild(option);
    });

    return new Promise(resolve => {
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);

        form.onsubmit = function (event) {
            event.preventDefault();

            if (!select.value) return;

            const usuarioId = Number(select.value);
            modal.hide();
            resolve(usuarioId);
        };

        modalEl.addEventListener('hidden.bs.modal', function () {
            resolve(null);
        }, { once: true });

        modal.show();
    });
}

// Envia para a API a resposta (aceite ou recusa) do membro substituto e atualiza as tabelas da interface
async function responderSubstitutoTroca(trocaId, decisao) {
    const verbo = decisao === 'ACEITAR' ? 'aceitar' : 'recusar';

    if (!await confirmarAcao(
        `Deseja realmente ${verbo} esta solicitação de substituição?`
    )) {
		return;
	}

    const { ok, data } = await apiRequest('../api/trocas.php', {
        method: 'POST',
        body: JSON.stringify({ acao: 'responder_substituto', solicitacao_troca_id: trocaId, decisao })
    });

    await mostrarMensagem(data.mensagem, ok && data.sucesso ? 'success' : 'error');

    if (ok && data.sucesso) {
        carregarSolicitacoesTroca();
        carregarAnaliseTrocaMembro();
        carregarResumoHome();
    }
}

// Processa a decisão final da liderança (aprovar ou recusar), exigindo escolha de substituto ou confirmação de disponibilidade quando necessário
async function decidirLiderancaTroca(trocaId, decisao, precisaEscolherDestino, origemId, funcaoId) {
    let usuarioDestinoId = 0;

    if (decisao === 'APROVAR' && precisaEscolherDestino) {
        const elegiveis = (cacheOpcoesTroca.substitutos || []).filter(u => {
            const funcoes = String(u.funcoes_ids || '').split(',');

            return Number(u.usuario_id) !== Number(origemId) && funcoes.includes(String(funcaoId));
        });

        if (elegiveis.length === 0) {
            await mostrarMensagem('Não há usuários ativos com habilitação nessa função disponíveis para assumir a escala.', 'warning');
            return;
        }

        usuarioDestinoId = await selecionarSubstitutoModal(elegiveis);

        if (!usuarioDestinoId) {
			return;
		}

        const escolhido = elegiveis.find(
            u => Number(u.usuario_id) === usuarioDestinoId
        );

        if (!await confirmarAcao(
            `Deseja aprovar a troca e atribuir a escala para ${escolhido.usuario_nome_completo}?`
        )) {
            return;
        }

    } else {
        const verbo = decisao === 'APROVAR' ? 'aprovar' : 'recusar';

        if (!await confirmarAcao(
            `Confirmar decisão de ${verbo} esta solicitação de troca?`
        )) {
            return;
        }
    }

    const payload = {
        acao: 'decidir_lideranca',
        solicitacao_troca_id: trocaId,
        decisao,
        usuario_destino_id: usuarioDestinoId,
        confirmar_disponibilidade: false
    };

    let { ok, data } = await apiRequest('../api/trocas.php', {
        method: 'POST',
        body: JSON.stringify(payload)
    });

    if (ok && data.requer_confirmacao) {
        if (!await confirmarAcao(data.mensagem)) {
			return;
		}

        payload.confirmar_disponibilidade = true;

        ({ ok, data } = await apiRequest('../api/trocas.php', {
            method: 'POST',
            body: JSON.stringify(payload)
        }));
    }

    await mostrarMensagem(data.mensagem, ok && data.sucesso ? 'success' : 'error');

    if (ok && data.sucesso) {
        carregarSolicitacoesTroca();
        carregarEscalas();
        carregarOpcoesTroca();
        carregarResumoHome();
    }
}

// Cancela uma solicitação de troca em andamento após confirmação do usuário e recarrega os dados da tela
async function cancelarTroca(trocaId) {
    if (!await confirmarAcao('Tem certeza que deseja cancelar esta solicitação de troca?')) {
		return;
	}

    const { ok, data } = await apiRequest('../api/trocas.php', {
        method: 'POST',
        body: JSON.stringify({ acao: 'cancelar', solicitacao_troca_id: trocaId })
    });

    await mostrarMensagem(data.mensagem, ok && data.sucesso ? 'success' : 'error');

    if (ok && data.sucesso) {
        carregarSolicitacoesTroca();
        carregarOpcoesTroca();
        carregarResumoHome();
    }
}

// Consulta a API e exibe o histórico de registros de auditoria do sistema na tabela correspondente
async function carregarLogsAuditoria() {
    const tabela = document.getElementById('tabelaDadosLogsAuditoria');
    if (!tabela) {
		return;
	}

    const tbody = tabela.querySelector('tbody');
    const { ok, data } = await apiRequest('../api/auditoria.php', { method: 'GET' });
    if (!ok || !data.sucesso) {
		return;
	}

    const lista = data.dados || [];
    if (lista.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="8" class="text-center text-muted py-4">
                    Nenhum registro de auditoria encontrado
                </td>
            </tr>
        `;
		
		finalizarCarregamentoTabela(tabela);
        return;
    }

    tbody.innerHTML = lista.map(l => `
        <tr>
            <td>${l.log_id}</td>
            <td>${escaparHtml(l.usuario_nome || 'Sistema')}</td>
            <td><code>${escaparHtml(l.log_acao)}</code></td>
            <td>${escaparHtml(l.log_tabela)}</td>
            <td>${l.log_registro_id ?? '-'}</td>
            <td>${escaparHtml(l.log_descricao)}</td>
            <td>${escaparHtml(l.log_data_hora_local || l.log_data_hora)}</td>
            <td>${escaparHtml(l.log_ip || '-')}</td>
        </tr>
    `).join('');
	
	finalizarCarregamentoTabela(tabela);
}

// Inicializa os filtros de busca, carrega os dados iniciais de trocas e auditoria e configura o envio do formulário de nova solicitação
function inicializarTrocasEAuditoria() {
    filtrarTabelaLocal('campoBuscaSolicitacaoTroca', 'tabelaDadosSolicitacaoTroca');
    filtrarTabelaLocal('campoBuscaAnaliseTroca', 'tabelaDadosAnaliseTroca');

    carregarOpcoesTroca();
    carregarSolicitacoesTroca();
    carregarAnaliseTrocaMembro();
    carregarLogsAuditoria();

    const formTroca = document.getElementById('formCadastrarSolicitacaoTroca');
    if (formTroca) {
        formTroca.addEventListener('submit', async function (e) {
            e.preventDefault();
			
			const liberarEnvio = bloquearEnvioFormulario(formTroca);
			if (!liberarEnvio) {
				return;
			}

			try {
				const escalaId = document.getElementById('escalaSolicitacaoTroca').value;
				if (!escalaId) {
					await mostrarMensagem('Selecione uma escala clicando no botão "Selecionar".', 'warning');
					return;
				}

				const payload = {
					acao: 'criar',
					escalaSolicitacaoTroca: escalaId,
					usuarioDestinoSolicitacaoTroca: document.getElementById('usuarioDestinoSolicitacaoTroca').value,
					motivoSolicitacaoTroca: document.getElementById('motivoSolicitacaoTroca').value,
					observacoesMotivoOutros: document.getElementById('observacoesMotivoOutros').value,
					confirmar_disponibilidade: false
				};

				let { ok, data } = await apiRequest('../api/trocas.php', {
					method: 'POST',
					body: JSON.stringify(payload)
				});

				if (ok && data.requer_confirmacao) {
					if (!await confirmarAcao(data.mensagem)) return;
					payload.confirmar_disponibilidade = true;
					({ ok, data } = await apiRequest('../api/trocas.php', {
						method: 'POST',
						body: JSON.stringify(payload)
					}));
				}

				if (ok && data.sucesso) {
                    await fecharModalAntesDeMensagem('modalCadastrarSolicitacaoTroca', data.mensagem, 'success');
					formTroca.reset();
					const selectDestino = document.getElementById('usuarioDestinoSolicitacaoTroca');
					if (selectDestino) {
						selectDestino.innerHTML = '<option value="">Selecione o usuário destino...</option>';
					}
					carregarSolicitacoesTroca();
					carregarOpcoesTroca();
					carregarResumoHome();
				} else {
                await fecharModalAntesDeMensagem('modalCadastrarSolicitacaoTroca', data.mensagem, 'error');
            }
			} catch (erro) {
				console.error('Erro ao cadastrar:', erro);
				await mostrarMensagem('Não foi possível concluir o cadastro. Verifique sua conexão e tente novamente.', 'error');
			} finally {
				liberarEnvio();
			}
        });
    }
}