<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/src/conexao.php';
require_once __DIR__ . '/src/operacoes_pedido.php';

$pdo = conectarBanco();
$pedidos = $pdo->query(
    'SELECT p.id_pedido
     FROM pedidos AS p
     WHERE p.dt_pedido <= NOW() - INTERVAL 5 MINUTE
       AND EXISTS (SELECT 1 FROM itens WHERE id_pedido = p.id_pedido)
       AND NOT EXISTS (SELECT 1 FROM pagamentos WHERE id_pedido = p.id_pedido)
       AND NOT EXISTS (SELECT 1 FROM cancelamentos WHERE id_pedido = p.id_pedido)
     ORDER BY p.id_pedido'
)->fetchAll(PDO::FETCH_COLUMN);

$totalExpirados = 0;

foreach ($pedidos as $idPedido) {
    $pdo->beginTransaction();

    try {
        $expirou = expirarPedidoPendente($pdo, (int) $idPedido);
        $pdo->commit();

        if ($expirou) {
            $totalExpirados++;
        }
    } finally {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }
}

echo "Pedidos expirados: $totalExpirados", PHP_EOL;