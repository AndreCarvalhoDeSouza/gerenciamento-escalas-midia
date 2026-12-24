<?php
function validarTexto(mixed $valor, int $maximo,bool $obrigatorio = true, int $minimo = 1): bool {
    if (!is_string($valor)) {
        return false;
    }

    $valor = trim($valor);

    if (!$obrigatorio && $valor === '') {
        return true;
    }

    $tamanho = mb_strlen($valor, 'UTF-8');

    return $tamanho >= $minimo && $tamanho <= $maximo;
}

function exigirTexto(mixed $valor, string $campo, int $maximo, bool $obrigatorio = true, int $minimo = 1): string {
    if (!is_string($valor)) {
        responderJson(['sucesso' => false, 'mensagem' => "O campo {$campo} possui formato inválido."], 400);
    }

    $valor = trim($valor);

    if (!validarTexto($valor, $maximo, $obrigatorio, $minimo)) {
        responderJson(['sucesso' => false, 'mensagem' => $obrigatorio 
                ? "O campo {$campo} deve possuir entre {$minimo} e {$maximo} caracteres."
                : "O campo {$campo} deve possuir no máximo {$maximo} caracteres."], 400);
    }

    return $valor;
}

function lerJsonRequisicao(): array {
    $conteudo = file_get_contents('php://input');

    if ($conteudo === false || trim($conteudo) === '') {
        responderJson(['sucesso' => false, 'mensagem' => 'A requisição não contém dados.'], 400);
    }

    try {
        $dados = json_decode($conteudo, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        responderJson(['sucesso' => false, 'mensagem' => 'O conteúdo enviado possui formato JSON inválido.'], 400);
    }

    if (!is_array($dados) || array_is_list($dados)) {
        responderJson(['sucesso' => false, 'mensagem' => 'O conteúdo enviado deve ser um objeto JSON válido.'], 400);
    }

    return $dados;
}

function validarIdPositivo(mixed $valor): bool {
    return filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false;
}

function validarDataISO(mixed $data): bool {
    if (!is_string($data)) {
        return false;
    }

    $objeto = DateTimeImmutable::createFromFormat('!Y-m-d', $data);

    return $objeto !== false
        && $objeto->format('Y-m-d') === $data;
}

function validarHora(mixed $hora): bool {
    return is_string($hora)
        && preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $hora) === 1;
}

function validarEmailOpcional(mixed $email): bool {
    if (!is_string($email)) {
        return false;
    }

    $email = trim($email);

    return $email === ''
        || (mb_strlen($email, 'UTF-8') <= 150 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false);
}

function validarWhatsappOpcional(mixed $whatsapp): bool {
    if (!is_string($whatsapp)) {
        return false;
    }

    $whatsapp = trim($whatsapp);

    if ($whatsapp === '') {
        return true;
    }

    if (!preg_match('/^[0-9()+\s-]+$/', $whatsapp)) {
        return false;
    }

    $numeros = preg_replace('/\D/', '', $whatsapp);

    return strlen($numeros) >= 10 && strlen($numeros) <= 13 && mb_strlen($whatsapp, 'UTF-8') <= 20;
}

function validarSenhaForte(mixed $senha): bool {
    return is_string($senha)
        && preg_match('/\A(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}\z/u', $senha) === 1;
}

function validarBooleano(mixed $valor): bool {
    return in_array($valor, [true, false, 1, 0], true);
}

function validarObservacao(mixed $valor): bool {
    return validarTexto($valor, 255, false, 0);
}

function obterDiaSemanaBanco(string $dataIso): int {
    // 1 = Segunda ... 7 = Domingo (padrão ISO-8601)
    return (int)date('N', strtotime($dataIso));
}

function obterTurnoPorHora(string $horaSql): string {
    $hora = (int)substr($horaSql, 0, 2);
    if ($hora < 12) return 'MANHA';
    if ($hora < 18) return 'TARDE';
    return 'NOITE';
}

function verificarDisponibilidadeUsuario(PDO $pdo, int $usuarioId, string $dataIso, string $horaInicio): array {
    $stmtPontual = $pdo->prepare("
        SELECT disponibilidade_status, disponibilidade_observacao
        FROM DISPONIBILIDADE_PONTUAL
        WHERE usuario_id = :uid AND disponibilidade_data = :data
        LIMIT 1
    ");
    $stmtPontual->execute([':uid' => $usuarioId, ':data' => $dataIso]);
    $pontual = $stmtPontual->fetch();

    if ($pontual) {
        return ['status' => $pontual['disponibilidade_status'], 'origem' => 'PONTUAL',
            'observacao' => $pontual['disponibilidade_observacao'] ?? ''];
    }

    $diaSemana = obterDiaSemanaBanco($dataIso);
    $turno = obterTurnoPorHora($horaInicio);

    $stmtRec = $pdo->prepare("
        SELECT disponibilidade_status, disponibilidade_observacao
        FROM DISPONIBILIDADE_RECORRENTE
        WHERE usuario_id = :uid AND dia_semana = :dia AND turno = :turno
        LIMIT 1
    ");
    $stmtRec->execute([':uid' => $usuarioId, ':dia' => $diaSemana, ':turno' => $turno]);
    $recorrente = $stmtRec->fetch();

    if ($recorrente) {
        return [
            'status' => $recorrente['disponibilidade_status'],
            'origem' => "RECORRENTE ({$turno})",
            'observacao' => $recorrente['disponibilidade_observacao'] ?? ''
        ];
    }

    return [
        'status' => 'INDEFINIDA',
        'origem' => "SEM REGISTRO ({$turno})",
        'observacao' => ''
    ];
}

function gerarSenhaProvisoria(int $tamanho = 12): string {
    if ($tamanho < 4) {
        throw new InvalidArgumentException('A senha deve possuir pelo menos 4 caracteres.');
    }

    $grupos = ['ABCDEFGHJKLMNPQRSTUVWXYZ', 'abcdefghijkmnopqrstuvwxyz', '23456789', '!@#$%&*?_-+'];

    $senha = '';

    foreach ($grupos as $grupo) {
        $indice = random_int(0, strlen($grupo) - 1);
        $senha .= $grupo[$indice];
    }

    // Reúne todos os caracteres permitidos
    $todosCaracteres = implode('', $grupos);

    // Completa o tamanho solicitado
    while (strlen($senha) < $tamanho) {
        $indice = random_int(0, strlen($todosCaracteres) - 1);
        $senha .= $todosCaracteres[$indice];
    }

    $caracteres = str_split($senha);

    for ($i = count($caracteres) - 1; $i > 0; $i--) {
        $j = random_int(0, $i);
        $temporario = $caracteres[$i];
        $caracteres[$i] = $caracteres[$j];
        $caracteres[$j] = $temporario;
    }

    return implode('', $caracteres);
}