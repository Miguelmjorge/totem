<?php

function consultarCardapio(PDO $pdo, bool $paraChat = false): array
{
    $consultaCategorias = $pdo->query(
        'SELECT id_categoria, nome_categoria, descricao
         FROM categorias
         WHERE disponibilidade = 1
         ORDER BY id_categoria'
    );

    $camposChat = $paraChat ? ', p.estoque, EXISTS (
             SELECT 1 FROM grupos_personalizacao g WHERE g.id_produto = p.id_produto
         ) AS requer_personalizacao' : '';
    $consultaProdutos = $pdo->query(
        'SELECT
             p.id_produto,
             p.id_categoria,
             p.nome,
             p.descricao,
             p.preco,
             p.imagem' . $camposChat . '
         FROM produtos AS p
         INNER JOIN categorias AS c
             ON c.id_categoria = p.id_categoria
         WHERE p.disponivel = 1
           AND p.estoque > 0
           AND c.disponibilidade = 1
         ORDER BY p.id_produto'
    );

    return [
        'categorias' => $consultaCategorias->fetchAll(),
        'produtos' => $consultaProdutos->fetchAll(),
    ];
}
