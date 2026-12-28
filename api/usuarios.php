<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

$usuario = exigirAutenticacao(['ADMINISTRADOR', 'LIDERANCA']);
$pdo = getConexao();
$metodo = $_SERVER['REQUEST_METHOD'];

function gerarUsernameUnico(PDO $pdo, string $nomeCompleto): string
{
    //Substituição de caracteres acentuados por caracteres sem acento
    $mapa = ['á'=>'a','à'=>'a','ã'=>'a','â'=>'a','ä'=>'a', 'é'=>'e','è'=>'e','ê'=>'e','ë'=>'e',
        'í'=>'i','ì'=>'i','î'=>'i','ï'=>'i', 'ó'=>'o','ò'=>'o','õ'=>'o','ô'=>'o','ö'=>'o', 
        'ú'=>'u','ù'=>'u','û'=>'u','ü'=>'u', 'ç'=>'c','ñ'=>'n'];

    //Nome tratado, convertido para minúsculas e sem acentos
    $limpo = strtr(mb_strtolower(trim($nomeCompleto), 'UTF-8'), $mapa);
    //Apaga qualquer caractere que não seja uma letra minúscula sem acento ou um espaço
    $limpo = preg_replace('/[^a-z\s]/', '', $limpo);
    //Transforma em array, contendo apenas palavras do nome sem espaços extras ou itens vazios
    $partes = array_values(array_filter(explode(' ', $limpo)));

    if (count($partes) === 0) { //Condição que define 'usuario' como username, caso não sobre nenhuma letra
        $base = 'usuario';
    } elseif (count($partes) === 1) { //Será aplicada, caso o administrador cadastre apenas uma palavra
        $base = $partes[0];
    } else { /*Será aplicado em caso de nome composto, pegando o primeiro e o último nome, separados por ponto,
              e ignora o nome do meio, se tiver*/
        $base = $partes[0] . '.' . end($partes);
    }

    $base = substr($base, 0, 42); //Garantia de que o username terá até, no máximo, 42 caracteres
    $candidato = $base; //Username a ser testado
    $contador = 1; //Controla o número de acréscimo ao username quando já existe outro usuário com o mesmo nome

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM USUARIO WHERE usuario_username = :username");
    while (true) {
        $stmt->execute([':username' => $candidato]);
        if ((int)$stmt->fetchColumn() === 0) {
            return $candidato;
        }
        $contador++;
        $candidato = $base . $contador; //Acrescenta a numeração no fim do username, caso haja outro usuário com o mesmo
    }
}

try {
    if ($metodo === 'GET') {
        $ehAdmin = (($_SESSION['usuario']['perfil'] ?? '') === 'ADMINISTRADOR');
        $colunaUsername = $ehAdmin ? "u.usuario_username," : "";

        $filtroPerfil = $ehAdmin
        ? ""
        : "WHERE u.usuario_perfil <> 'ADMINISTRADOR'";

        $sql = "SELECT
                    u.usuario_id,
                    u.usuario_nome_completo,
                    {$colunaUsername}
                    u.usuario_whatsapp,
                    u.usuario_email,
                    u.usuario_perfil,
                    u.usuario_status,
                    u.usuario_deve_trocar_senha,
                    GROUP_CONCAT(f.funcao_descricao ORDER BY f.funcao_descricao SEPARATOR ', ') AS funcoes_nomes,
                    GROUP_CONCAT(f.funcao_id ORDER BY f.funcao_id SEPARATOR ',') AS funcoes_ids
                FROM USUARIO u
                LEFT JOIN USUARIO_FUNCAO uf ON uf.usuario_id = u.usuario_id
                LEFT JOIN FUNCAO f ON f.funcao_id = uf.funcao_id
                {$filtroPerfil}
                GROUP BY u.usuario_id
                ORDER BY u.usuario_id ASC";

        $usuarios = $pdo->query($sql)->fetchAll();
        responderJson(['sucesso' => true, 'dados' => $usuarios]);
    }

    if ($metodo === 'POST') {
        $input = lerJsonRequisicao();
        $acao = $input['acao'] ?? '';

        if ($acao === 'criar') {
            if ($usuario['perfil'] !== 'ADMINISTRADOR') {
                responderJson(['sucesso' => false, 'mensagem' => 'Apenas administradores podem cadastrar usuários.'], 403);
            }
            
            $nome = exigirTexto($input['nomeUsuario'] ?? null, 'Nome completo', 150, true, 3);

            $whatsapp = $input['whatsappUsuario'] ?? '';
            $email = $input['emailUsuario'] ?? '';

            if (!validarWhatsappOpcional($whatsapp)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Informe um WhatsApp válido, com DDD.'], 400);
            }

            if (!validarEmailOpcional($email)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Informe um e-mail válido.'], 400);
            }

            $whatsapp = trim($whatsapp);
            $email = trim($email);

            $perfilRecebido = $input['perfilUsuario'] ?? 'MEMBRO';

            if (!is_string($perfilRecebido)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Perfil inválido.'], 400);
            }

            $perfil = strtoupper(trim($perfilRecebido));

            if (!in_array($perfil, ['ADMINISTRADOR', 'LIDERANCA','MEMBRO'], true)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Perfil inválido.'], 400);
            }

            $funcoes = $input['funcoes'] ?? [];

            if (!is_array($funcoes)) {
                responderJson(['sucesso' => false, 'mensagem' => 'A lista de funções possui formato inválido.'], 400);
            }

            if (count($funcoes) !== count(array_unique($funcoes, SORT_REGULAR))) {
                responderJson(['sucesso' => false,'mensagem' => 'A lista de funções contém valores duplicados.'], 400);
            }

            foreach ($funcoes as $funcao) {
                if (!is_string($funcao) || !in_array($funcao, ['Datashow', 'Live'], true)) {
                    responderJson(['sucesso' => false, 'mensagem' => 'Foi informada uma função inválida.'], 400);
                }
            }
    
            if ($perfil === 'MEMBRO' && count($funcoes) === 0) {
                responderJson(['sucesso' => false, 'mensagem' => 'Selecione pelo menos uma função para o membro.'], 400);
            }

            $pdo->beginTransaction();

            $username = gerarUsernameUnico($pdo, $nome);
            $senhaProvisoria = gerarSenhaProvisoria();
            $senhaHash = password_hash($senhaProvisoria, PASSWORD_DEFAULT);

            $stmtIns = $pdo->prepare("
                INSERT INTO USUARIO (
                    usuario_nome_completo, usuario_username, usuario_senha_hash,
                    usuario_whatsapp, usuario_email, usuario_perfil, usuario_status, usuario_deve_trocar_senha
                ) VALUES (
                    :nome, :username, :hash, :whatsapp, :email, :perfil, 1, 1
                )
            ");
            $stmtIns->execute([
                ':nome'     => $nome,
                ':username' => $username,
                ':hash'     => $senhaHash,
                ':whatsapp' => $whatsapp !== '' ? $whatsapp : null,
                ':email'    => $email !== '' ? $email : null,
                ':perfil'   => $perfil
            ]);

            $novoId = (int)$pdo->lastInsertId();

            if (count($funcoes) > 0) {
                $stmtFunc = $pdo->prepare("
                    SELECT funcao_id
                    FROM FUNCAO
                    WHERE funcao_descricao = :desc
                    AND funcao_status = 1
                ");

                $stmtVinc = $pdo->prepare("
                    INSERT INTO USUARIO_FUNCAO (usuario_id, funcao_id)
                    VALUES (:uid, :fid)
                ");

                foreach ($funcoes as $descFuncao) {
                    $stmtFunc->execute([':desc' => $descFuncao]);

                    $funcaoId = $stmtFunc->fetchColumn();

                    if ($funcaoId === false) {
                        throw new RuntimeException("Função {$descFuncao} não encontrada ou inativa.");
                    }

                    $stmtVinc->execute([
                        ':uid' => $novoId,
                        ':fid' => (int)$funcaoId
                    ]);
                }
            }

            registrarLog($pdo, $usuario['id'], 'CRIAR_USUARIO', 'USUARIO', $novoId, "Cadastrou usuário '{$nome}' ({$username}) com perfil {$perfil}.");

            $pdo->commit();

            responderJson([ 'sucesso' => true, 'mensagem' => "Usuário cadastrado com sucesso!", 'username' => $username,
                'senha_provisoria' => $senhaProvisoria]);
        }

        if ($acao === 'editar') {
            if ($usuario['perfil'] !== 'ADMINISTRADOR') {
                responderJson(['sucesso' => false, 'mensagem' => 'Apenas administradores podem editar usuários.'], 403);
            }
            
            $idRecebido = $input['usuario_id'] ?? null;

            if (!validarIdPositivo($idRecebido)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Identificador de usuário inválido.'], 400);
            }

            $id = (int)$idRecebido;

            $nome = exigirTexto($input['nomeUsuario'] ?? null, 'Nome completo', 150, true, 3);

            $whatsapp = $input['whatsappUsuario'] ?? '';
            $email = $input['emailUsuario'] ?? '';

            if (!validarWhatsappOpcional($whatsapp)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Informe um WhatsApp válido, com DDD.'], 400);
            }

            if (!validarEmailOpcional($email)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Informe um e-mail válido.'], 400);
            }

            $whatsapp = trim($whatsapp);
            $email = trim($email);

            $perfilRecebido = $input['perfilUsuario'] ?? null;

            if (!is_string($perfilRecebido)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Perfil inválido.'], 400);
            }

            $perfil = strtoupper(trim($perfilRecebido));

            if (!in_array($perfil, ['ADMINISTRADOR', 'LIDERANCA', 'MEMBRO'], true)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Perfil inválido.'], 400);
            }

            $funcoes = $input['funcoes'] ?? [];

            if (!is_array($funcoes)) {
                responderJson(['sucesso' => false, 'mensagem' => 'A lista de funções possui formato inválido.'], 400);
            }

            foreach ($funcoes as $funcao) {
                if (!is_string($funcao) || !in_array($funcao, ['Datashow', 'Live'], true)) {
                    responderJson(['sucesso' => false, 'mensagem' => 'Foi informada uma função inválida.'], 400);
                }
            }

            if (count($funcoes) !== count(array_unique($funcoes))) {
                responderJson(['sucesso' => false, 'mensagem' => 'A lista de funções contém valores duplicados.'], 400);
            }

            if ($perfil === 'MEMBRO' && count($funcoes) === 0) {
                responderJson(['sucesso' => false, 'mensagem' => 'Selecione pelo menos uma função para o membro.'], 400);
            }

            $stmtAlvo = $pdo->prepare("SELECT usuario_perfil, usuario_nome_completo FROM USUARIO WHERE usuario_id = :id");
            $stmtAlvo->execute([':id' => $id]);
            $alvo = $stmtAlvo->fetch();

            if (!$alvo) {
                responderJson(['sucesso' => false, 'mensagem' => 'Usuário não encontrado.'], 404);
            }

            $pdo->beginTransaction();

            $stmtUpd = $pdo->prepare("
                UPDATE USUARIO
                SET usuario_nome_completo = :nome,
                    usuario_whatsapp = :whatsapp,
                    usuario_email = :email,
                    usuario_perfil = :perfil
                WHERE usuario_id = :id
            ");
            $stmtUpd->execute([
                ':nome'     => $nome,
                ':whatsapp' => $whatsapp !== '' ? $whatsapp : null,
                ':email'    => $email !== '' ? $email : null,
                ':perfil'   => $perfil,
                ':id'       => $id
            ]);

            // Sincroniza funções sem remover funções que já estejam vinculadas a escalas se o usuário mantiver
            $stmtAtual = $pdo->prepare("
                SELECT f.funcao_id, f.funcao_descricao 
                FROM USUARIO_FUNCAO uf 
                JOIN FUNCAO f ON f.funcao_id = uf.funcao_id 
                WHERE uf.usuario_id = :uid
            ");
            $stmtAtual->execute([':uid' => $id]);
            $atuais = $stmtAtual->fetchAll(PDO::FETCH_KEY_PAIR);

            $stmtTodas = $pdo->query("
                SELECT funcao_id, funcao_descricao
                FROM FUNCAO
                WHERE funcao_status = 1
            ");
            $mapaFuncoes = $stmtTodas->fetchAll(PDO::FETCH_KEY_PAIR);

            foreach ($mapaFuncoes as $fid => $desc) {
                $marcado = in_array($desc, $funcoes, true);
                $jaPossui = isset($atuais[$fid]);

                if ($marcado && !$jaPossui) {
                    $pdo->prepare("INSERT INTO USUARIO_FUNCAO (usuario_id, funcao_id) VALUES (:uid, :fid)")
                        ->execute([':uid' => $id, ':fid' => $fid]);
                } elseif (!$marcado && $jaPossui) {
                    // Verifica se existe escala vinculada antes de desvincular (ON DELETE RESTRICT)
                    $stmtEsc = $pdo->prepare("SELECT COUNT(*) FROM ESCALA WHERE usuario_id = :uid AND funcao_id = :fid");
                    $stmtEsc->execute([':uid' => $id, ':fid' => $fid]);
                    if ((int)$stmtEsc->fetchColumn() > 0) {
                        $pdo->rollBack();
                        responderJson(['sucesso'  => false,
                            'mensagem' => "Não é possível remover a função '{$desc}' pois este usuário já possui escalas registradas nela."
                        ], 409);
                    }
                    $pdo->prepare("DELETE FROM USUARIO_FUNCAO WHERE usuario_id = :uid AND funcao_id = :fid")
                        ->execute([':uid' => $id, ':fid' => $fid]);
                }
            }

            registrarLog($pdo, $usuario['id'], 'EDITAR_USUARIO', 'USUARIO', $id, "Editou cadastro do usuário '{$nome}'.");

            $pdo->commit();
            responderJson(['sucesso' => true, 'mensagem' => 'Usuário atualizado com sucesso!']);
        }

        if ($acao === 'toggle_status') {
            if ($usuario['perfil'] !== 'ADMINISTRADOR') {
                responderJson(['sucesso' => false, 'mensagem' => 'Apenas administradores podem ativar/inativar usuários.'], 403);
            }

            $idRecebido = $input['usuario_id'] ?? null;

            if (!validarIdPositivo($idRecebido)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Identificador de usuário inválido.'], 400);
            }

            $id = (int)$idRecebido;

            if ($id === $usuario['id']) {
                responderJson(['sucesso' => false, 'mensagem' => 'Você não pode inativar o seu próprio usuário.'], 400);
            }

            $stmtAlvo = $pdo->prepare("SELECT usuario_nome_completo, usuario_perfil, usuario_status FROM USUARIO WHERE usuario_id = :id");
            $stmtAlvo->execute([':id' => $id]);
            $alvo = $stmtAlvo->fetch();

            if (!$alvo) {
                responderJson(['sucesso' => false, 'mensagem' => 'Usuário não encontrado.'], 404);
            }

            $novoStatus = ((int)$alvo['usuario_status'] === 1) ? 0 : 1;

            $pdo->prepare("UPDATE USUARIO SET usuario_status = :st WHERE usuario_id = :id")
                ->execute([':st' => $novoStatus, ':id' => $id]);

            $textoStatus = $novoStatus === 1 ? 'ativado' : 'inativado';
            registrarLog($pdo, $usuario['id'], 'ALTERAR_STATUS_USUARIO', 'USUARIO', $id, "Usuário '{$alvo['usuario_nome_completo']}' foi {$textoStatus}.");

            responderJson(['sucesso' => true, 'mensagem' => "Usuário {$textoStatus} com sucesso."]);
        }

        if ($acao === 'resetar_senha') {
            if ($usuario['perfil'] !== 'ADMINISTRADOR') {
                responderJson(['sucesso' => false, 'mensagem' => 'Apenas administradores podem redefinir senhas.'], 403);
            }

            $idRecebido = $input['usuario_id'] ?? null;

            if (!validarIdPositivo($idRecebido)) {
                responderJson(['sucesso' => false, 'mensagem' => 'Identificador de usuário inválido.'], 400);
            }

            $id = (int)$idRecebido;

            $stmtAlvo = $pdo->prepare("SELECT usuario_nome_completo, usuario_username, usuario_perfil FROM USUARIO WHERE usuario_id = :id");
            $stmtAlvo->execute([':id' => $id]);
            $alvo = $stmtAlvo->fetch();

            if (!$alvo) {
                responderJson(['sucesso' => false, 'mensagem' => 'Usuário não encontrado.'], 404);
            }

            $senhaProvisoria = gerarSenhaProvisoria();
            $hash = password_hash($senhaProvisoria, PASSWORD_DEFAULT);

            $pdo->prepare("UPDATE USUARIO SET usuario_senha_hash = :hash, usuario_deve_trocar_senha = 1 WHERE usuario_id = :id")
                ->execute([':hash' => $hash, ':id' => $id]);

            registrarLog($pdo, $usuario['id'], 'RESETAR_SENHA', 'USUARIO', $id, "Senha provisória redefinida para '{$alvo['usuario_username']}'.");

            responderJson([
                'sucesso'          => true,
                'mensagem'         => 'Senha redefinida com sucesso.',
                'username'         => $alvo['usuario_username'],
                'senha_provisoria' => $senhaProvisoria
            ]);
        }

        responderJson(['sucesso' => false, 'mensagem' => 'Ação inválida.'], 400);
    }

    responderJson(['sucesso' => false, 'mensagem' => 'Método não permitido.'], 405);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Erro em api/usuarios.php: ' . $e->getMessage());
    responderJson(['sucesso' => false, 'mensagem' => 'Erro ao processar operação de usuários.'], 500);
}