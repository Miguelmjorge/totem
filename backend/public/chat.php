<?php

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function responderChat(int $status, array $dados): never
{
    http_response_code($status);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    responderChat(405, ['erro' => 'Use POST.']);
}

$tipo = trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]);
if ($tipo !== 'application/json') {
    responderChat(415, ['erro' => 'Envie uma mensagem em JSON.']);
}

try {
    $entrada = file_get_contents('php://input', false, null, 0, 4097);
    $dados = json_decode($entrada ?: '', true, 8, JSON_THROW_ON_ERROR);
    $mensagem = $dados['mensagem'] ?? null;
    if (!is_string($mensagem) || trim($mensagem) === '' || mb_strlen($mensagem) > 500) {
        responderChat(400, ['erro' => 'Digite uma mensagem de até 500 caracteres.']);
    }

    require_once __DIR__ . '/../src/conexao.php';
    require_once __DIR__ . '/../src/cardapio.php';
    $catalogo = consultarCardapio(conectarBanco(), true);

    $contexto = stream_context_create(['http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/json\r\n",
        'content' => json_encode(['mensagem' => trim($mensagem), 'cardapio' => $catalogo], JSON_THROW_ON_ERROR),
        'timeout' => 20,
        'follow_location' => 0,
    ]]);
    $saida = @file_get_contents('http://127.0.0.1:8091/chat', false, $contexto, 0, 16001);
    if ($saida === false || strlen($saida) > 16000) {
        throw new RuntimeException('Serviço Python indisponível.');
    }
    $resultado = json_decode($saida, true, 16, JSON_THROW_ON_ERROR);
    if (!is_string($resultado['resposta'] ?? null) || !is_array($resultado['itens'] ?? null)
        || count($resultado['itens']) > 12) {
        throw new RuntimeException('Resposta inválida do serviço Python.');
    }
    $produtos = array_column($catalogo['produtos'], null, 'id_produto');
    $itens = [];
    foreach ($resultado['itens'] as $item) {
        $id = $item['id'] ?? null;
        $quantidade = $item['quantidade'] ?? null;
        $produto = is_int($id) ? ($produtos[$id] ?? null) : null;
        if (!$produto || !is_int($quantidade) || $quantidade < 1 || $quantidade > 99
            || $produto['requer_personalizacao'] || isset($itens[$id]) || $quantidade > $produto['estoque']) {
            responderChat(200, ['resposta' => 'Não consegui montar essa seleção com o cardápio atual. Confira os nomes e as quantidades e tente novamente.', 'itens' => []]);
        }
        unset($produto['requer_personalizacao']);
        $itens[$id] = $produto + ['quantidade' => $quantidade];
    }
    responderChat(200, ['resposta' => $resultado['resposta'], 'itens' => array_values($itens)]);
} catch (JsonException $erro) {
    responderChat(400, ['erro' => 'Não foi possível ler a mensagem ou a resposta do suporte.']);
} catch (Throwable $erro) {
    error_log('Chat LariCafé: ' . get_class($erro));
    responderChat(503, ['erro' => 'O chat está indisponível. Você pode continuar pelo cardápio ou pelas perguntas rápidas.']);
}
