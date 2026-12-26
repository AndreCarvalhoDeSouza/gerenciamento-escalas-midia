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

        const elementoUsuario = document.getElementById('usuarioConectado');

        if (elementoUsuario) {
        elementoUsuario.textContent = "Logado como: " + data.usuario.nome;
        }

        configurarIdentificacaoNavegacao(painelEsperado);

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