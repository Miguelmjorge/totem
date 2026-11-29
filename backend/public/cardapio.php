<?php

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');

    echo json_encode(
        ['erro' => 'Método não permitido. Use GET.'],
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

try {
    require_once __DIR__ . '/../src/conexao.php';

    $pdo = conectarBanco();

    require_once __DIR__ . '/../src/cardapio.php';
    $cardapio = consultarCardapio($pdo);

    echo json_encode(
        $cardapio,
        JSON_UNESCAPED_UNICODE
        | JSON_PRETTY_PRINT
        | JSON_THROW_ON_ERROR
    );
} catch (Throwable $erro) {
    error_log(
    'Falha ao carregar o cardápio: '
    . get_class($erro)
    . ' | ' . $erro->getMessage()
    . ' | Arquivo: ' . $erro->getFile()
    . ' | Linha: ' . $erro->getLine()
);

    http_response_code(503);

    echo json_encode(
        ['erro' => 'Cardápio temporariamente indisponível.'],
        JSON_UNESCAPED_UNICODE
    );
}