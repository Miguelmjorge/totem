<?php

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function responderConsultaPedido(int $status, array $dados): never
{
    http_response_code($status);

    echo json_encode(
        $dados,
        JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
    );

    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');

    responderConsultaPedido(405, [
        'erro' => 'Método não permitido. Use GET.',
    ]);
}

$idRecebido = $_GET['id'] ?? null;

// Parâmetros de URL chegam como texto.
// Também rejeitamos arrays como ?id[]=10.
if (
    !is_string($idRecebido)
    || !preg_match('/^[1-9][0-9]{0,9}$/D', $idRecebido)
) {
    responderConsultaPedido(400, [
        'erro' => 'Informe um número de pedido válido.',
    ]);
}

$idPedido = filter_var(
    $idRecebido,
    FILTER_VALIDATE_INT,
    [
        'options' => [
            'min_range' => 1,
            'max_range' => 2147483647,
        ],
    ]
);

if ($idPedido === false) {
    responderConsultaPedido(400, [
        'erro' => 'Informe um número de pedido válido.',
    ]);
}

try {
    require_once __DIR__ . '/../src/conexao.php';

    $pdo = conectarBanco();

    $consulta = $pdo->prepare(
        'SELECT p.id_pedido, p.vl_total,
        GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), p.dt_pedido + INTERVAL 5 MINUTE)) AS segundos_restantes,
                EXISTS (SELECT 1 FROM pagamentos WHERE id_pedido = p.id_pedido) AS pago,
                c.motivo AS motivo_cancelamento
         FROM pedidos AS p
         LEFT JOIN cancelamentos AS c ON c.id_pedido = p.id_pedido
         WHERE p.id_pedido = ?'
    );

    $consulta->execute([$idPedido]);
    $pedido = $consulta->fetch();

    if (!$pedido) {
        responderConsultaPedido(404, [
            'erro' => 'Pedido não encontrado.',
        ]);
    }

    responderConsultaPedido(200, [
        'pedido' => [
            'id_pedido' => (int) $pedido['id_pedido'],
            'valor_total' => (string) $pedido['vl_total'],
            'segundos_restantes' => (int) $pedido['segundos_restantes'],
            'pago' => (bool) $pedido['pago'],
            'cancelado' => $pedido['motivo_cancelamento'] !== null,
            'motivo_cancelamento' => $pedido['motivo_cancelamento'],
        ],
    ]);
} catch (Throwable $erro) {
    error_log(
        'Falha ao consultar pedido. Classe: ' . get_class($erro)
    );

    responderConsultaPedido(500, [
        'erro' => 'Não foi possível consultar o pedido.',
    ]);
}
