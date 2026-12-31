<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

exigirAutenticacao(['ADMINISTRADOR']);
$pdo = getConexao();
$metodo = $_SERVER['REQUEST_METHOD'];

try {
    if ($metodo === 'GET') {
        $sql = "
            SELECT 
                l.log_id,
                l.usuario_id,
                COALESCE(u.usuario_nome_completo, 'Sistema / Removido') AS usuario_nome,
                l.log_acao,
                l.log_tabela,
                l.log_registro_id,
                l.log_descricao,
                l.log_data_hora,
                l.log_ip
            FROM LOG_AUDITORIA l
            LEFT JOIN USUARIO u ON u.usuario_id = l.usuario_id
            ORDER BY l.log_data_hora ASC
            LIMIT 500
        ";

        $logs = $pdo->query($sql)->fetchAll();

        foreach ($logs as &$log) {
            $log['log_data_hora_local'] = formatarDataHoraLocal($log['log_data_hora'], 'd/m/Y H:i:s');
        }
        unset($log);

        responderJson(['sucesso' => true, 'dados' => $logs]);
    }

    responderJson(['sucesso' => false, 'mensagem' => 'Método não permitido.'], 405);
} catch (Throwable $e) {
    error_log('Erro em api/auditoria.php: ' . $e->getMessage());
    responderJson(['sucesso' => false, 'mensagem' => 'Erro ao carregar logs de auditoria.'], 500);
}