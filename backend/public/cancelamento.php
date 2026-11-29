<?php

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function responderCancelamento(int $status, array $dados): never
{
    http_response_code($status);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    responderCancelamento(405, ['erro' => 'Método não permitido. Use POST.']);
}

$tipo = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
if ($tipo !== 'application/json') {
    responderCancelamento(415, ['erro' => 'Envie o cancelamento em JSON.']);
}

try {
    $corpo = file_get_contents('php://input', false, null, 0, 4097);
    if ($corpo === false || strlen($corpo) > 4096) {
        responderCancelamento(413, ['erro' => 'Corpo do cancelamento indisponível ou muito grande.']);
    }

    $dados = json_decode($corpo, false, 16, JSON_THROW_ON_ERROR);
    $idPedido = $dados instanceof stdClass ? ($dados->id_pedido ?? null) : null;
    if (!is_int($idPedido) || $idPedido < 1 || $idPedido > 2147483647) {
        responderCancelamento(400, ['erro' => 'Informe um número de pedido válido.']);
    }

    require_once __DIR__ . '/../src/conexao.php';
    require_once __DIR__ . '/../src/operacoes_pedido.php';

    $pdo = conectarBanco();
    $pdo->beginTransaction();
    try {
        $motivo = cancelarPedido($pdo, $idPedido);
        $pdo->commit();
    } finally {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }

    responderCancelamento(200, [
        'id_pedido' => $idPedido,
        'cancelado' => true,
        'motivo_cancelamento' => $motivo,
    ]);
} catch (JsonException $erro) {
    responderCancelamento(400, ['erro' => 'Envie um JSON válido.']);
} catch (OperacaoPedidoInvalida $erro) {
    responderCancelamento($erro->getCode(), ['erro' => $erro->getMessage()]);
} catch (Throwable $erro) {
    error_log('Falha ao cancelar pedido: ' . get_class($erro));
    responderCancelamento(500, ['erro' => 'Não foi possível cancelar o pedido.']);
}
