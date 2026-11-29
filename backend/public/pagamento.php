<?php

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function responderPagamento(int $status, array $dados): never
{
    http_response_code($status);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    responderPagamento(405, ['erro' => 'Método não permitido. Use POST.']);
}

$tipo = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
if ($tipo !== 'application/json') {
    responderPagamento(415, ['erro' => 'Envie o pagamento em JSON.']);
}

try {
    require_once __DIR__ . '/../src/simulacao_pagamento.php';
    require_once __DIR__ . '/../src/validacao_pagamento.php';
    require_once __DIR__ . '/../src/conexao.php';
    require_once __DIR__ . '/../src/operacoes_pedido.php';

    $config = require __DIR__ . '/../config.local.php';
    try {
        exigirPagamentoSimuladoHabilitado($config);
    } catch (RuntimeException $erro) {
        responderPagamento(403, ['erro' => $erro->getMessage()]);
    }

    $corpo = file_get_contents('php://input', false, null, 0, 4097);
    if ($corpo === false || strlen($corpo) > 4096) {
        responderPagamento(413, ['erro' => 'Corpo do pagamento indisponível ou muito grande.']);
    }

    $dados = validarPagamentoSimulado(json_decode($corpo, false, 16, JSON_THROW_ON_ERROR));
    $id = $dados['id_pedido'];
    $pdo = conectarBanco();

    $pdo->beginTransaction();
    try {
        $idPagamento = registrarPagamentoSimulado($pdo, $dados);
        $pdo->commit();
    } finally {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }

    if ($idPagamento === null) {
        responderPagamento(200, ['id_pedido' => $id, 'resultado' => 'recusado']);
    }

    responderPagamento(200, [
        'id_pedido' => $id,
        'id_pagamento' => $idPagamento,
        'resultado' => 'aprovado',
    ]);
} catch (OperacaoPedidoInvalida $erro) {
    responderPagamento($erro->getCode(), ['erro' => $erro->getMessage()]);
} catch (JsonException | InvalidArgumentException $erro) {
    responderPagamento(400, ['erro' => $erro instanceof JsonException
        ? 'Envie um JSON válido.'
        : $erro->getMessage()]);
} catch (Throwable $erro) {
    error_log('Falha ao registrar pagamento simulado: ' . get_class($erro));
    responderPagamento(500, ['erro' => 'Não foi possível confirmar o pagamento.']);
}
