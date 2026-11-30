
USE cafeteria;

START TRANSACTION;

-- Renomeia a categoria Outras Bebidas para Sucos
UPDATE categorias
SET nome_categoria = 'Sucos'
WHERE id_categoria = 3;

-- Cria Refrigerantes apenas se ainda não existir
INSERT INTO categorias
(id_categoria, nome_categoria, descricao, disponibilidade, quantidade_estoque)
SELECT
    8,
    'Refrigerantes',
    'Refrigerantes em lata e outras opções gaseificadas.',
    1,
    NULL
WHERE NOT EXISTS (
    SELECT 1
    FROM categorias
    WHERE id_categoria = 8
);

-- Move os refrigerantes para a categoria 8
UPDATE produtos
SET id_categoria = 8
WHERE id_produto IN (20, 53, 54, 55, 56, 57, 58, 59, 60);

COMMIT;

-- Exibe as categorias exatamente na ordem desejada
SELECT id_categoria, nome_categoria
FROM categorias
ORDER BY FIELD(id_categoria, 1, 2, 3, 8, 4, 5, 6, 7);

-- Exibe os produtos nessa mesma ordem
SELECT id_produto, nome, preco, id_categoria
FROM produtos
ORDER BY
    FIELD(id_categoria, 1, 2, 3, 8, 4, 5, 6, 7),
    id_produto;
