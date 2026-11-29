<?php

class OperacaoPedidoInvalida extends RuntimeException
{
}

// As duas operações chamam esta função antes de qualquer leitura transacional.
function bloquearPedidoComItens(PDO $pdo, int $idPedido): void
{
    $pedido = $pdo->prepare(
        'SELECT id_pedido FROM pedidos WHERE id_pedido = ? FOR UPDATE'
    );
    $pedido->execute([$idPedido]);
    if ($pedido->fetchColumn() === false) {
        throw new OperacaoPedidoInvalida('Pedido com itens não encontrado.', 404);
    }

    $itens = $pdo->prepare('SELECT 1 FROM itens WHERE id_pedido = ? LIMIT 1');
    $itens->execute([$idPedido]);
    if ($itens->fetchColumn() === false) {
        throw new OperacaoPedidoInvalida('Pedido com itens não encontrado.', 404);
    }
}

function consultarPagamentoDoPedido(PDO $pdo, int $idPedido): ?int
{
    $consulta = $pdo->prepare('SELECT id_pagamento FROM pagamentos WHERE id_pedido = ?');
    $consulta->execute([$idPedido]);
    $idPagamento = $consulta->fetchColumn();

    return $idPagamento === false ? null : (int) $idPagamento;
}

function consultarMotivoCancelamento(PDO $pdo, int $idPedido): ?string
{
    $consulta = $pdo->prepare('SELECT motivo FROM cancelamentos WHERE id_pedido = ?');
    $consulta->execute([$idPedido]);
    $motivo = $consulta->fetchColumn();

    return $motivo === false ? null : $motivo;
}

function cancelarPedido(PDO $pdo, int $idPedido): string
{
    bloquearPedidoComItens($pdo, $idPedido);

    if (consultarPagamentoDoPedido($pdo, $idPedido) !== null) {
        throw new OperacaoPedidoInvalida('O pedido já foi pago.', 409);
    }

    $motivo = consultarMotivoCancelamento($pdo, $idPedido);
    if ($motivo !== null) {
        return $motivo;
    }

    $inserir = $pdo->prepare('INSERT INTO cancelamentos (id_pedido, motivo) VALUES (?, ?)');
    $inserir->execute([$idPedido, 'cliente']);

    return 'cliente';
}

// A rotina que chama esta função deve abrir e concluir a transação.
function expirarPedidoPendente(PDO $pdo, int $idPedido): bool
{
    bloquearPedidoComItens($pdo, $idPedido);

    if (
        consultarPagamentoDoPedido($pdo, $idPedido) !== null
        || consultarMotivoCancelamento($pdo, $idPedido) !== null
    ) {
        return false;
    }

    $inserir = $pdo->prepare(
        "INSERT INTO cancelamentos (id_pedido, motivo)
         SELECT id_pedido, 'expirado'
         FROM pedidos
         WHERE id_pedido = ?
           AND dt_pedido <= NOW() - INTERVAL 5 MINUTE"
    );
    $inserir->execute([$idPedido]);

    return $inserir->rowCount() === 1;
}

function registrarPagamentoSimulado(PDO $pdo, array $dados): ?int
{
    $idPedido = $dados['id_pedido'];
    bloquearPedidoComItens($pdo, $idPedido);

    if (consultarMotivoCancelamento($pdo, $idPedido) !== null) {
        throw new OperacaoPedidoInvalida('O pedido foi cancelado.', 409);
    }

    $idPagamento = consultarPagamentoDoPedido($pdo, $idPedido);
    if ($idPagamento !== null) {
    return $idPagamento;
}

$consultaPrazo = $pdo->prepare(
    'SELECT 1 FROM pedidos
     WHERE id_pedido = ?
       AND dt_pedido <= NOW() - INTERVAL 5 MINUTE'
);
$consultaPrazo->execute([$idPedido]);

if ($consultaPrazo->fetchColumn() !== false) {
    throw new OperacaoPedidoInvalida('O prazo de pagamento expirou.', 409);
}

if ($dados['resultado'] === 'recusado') {
    return null;
}

    // Códigos adotados para a demonstração.
    $metodos = ['credito' => 1, 'debito' => 2, 'pix' => 3];
    $inserir = $pdo->prepare(
        'INSERT INTO pagamentos (metodo, valor, dt_pagamento, id_pedido)
         SELECT ?, vl_total, NOW(), id_pedido FROM pedidos WHERE id_pedido = ?'
    );
    $inserir->execute([$metodos[$dados['metodo']], $idPedido]);

    return (int) $pdo->lastInsertId();
}
