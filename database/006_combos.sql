
USE cafeteria;

START TRANSACTION;

INSERT INTO categorias
(id_categoria, nome_categoria, descricao, disponibilidade, quantidade_estoque)
VALUES
(7, 'Combos', 'Combinações especiais do Laricafé', 1, NULL);

INSERT INTO produtos
(id_produto, nome, descricao, preco, disponivel, estoque, imagem, id_categoria)
VALUES
(47, 'Combo Café da Manhã',
 'Espresso Tradicional + Pão de Queijo Tradicional + Bolo de Fubá Cremoso.',
 16.90, 1, 50, '', 7),

(48, 'Combo Manhã Completa',
 'Café com Leite + Pão na Chapa com Manteiga + Salada de Frutas.',
 18.90, 1, 50, '', 7),

(49, 'Combo Pausa Doce',
 'Cappuccino Cremoso + Brownie de Chocolate + Fatia de Bolo de Cenoura com Chocolate.',
 25.90, 1, 50, '', 7),

(50, 'Combo Lanche da Tarde',
 'Suco Natural de Laranja + Coxinha de Frango com Catupiry + Fatia de Bolo de Chocolate.',
 23.90, 1, 50, '', 7),

(51, 'Combo Gelado e Doce',
 'Iced Latte + Cookie de Chocolate + Tortinha de Limão.',
 25.90, 1, 50, '', 7),

(52, 'Combo Café Reforçado',
 'Omelete Completa + Suco Natural de Laranja + Salada de Frutas.',
 27.90, 1, 50, '', 7);

COMMIT;


USE cafeteria;

UPDATE produtos
SET
    descricao = CASE id_produto
        WHEN 47 THEN 'Espresso Tradicional + Pão de Queijo Tradicional + Bolo de Fubá Cremoso.'
        WHEN 48 THEN 'Café com Leite + Pão na Chapa com Manteiga + Salada de Frutas.'
        WHEN 49 THEN 'Cappuccino Cremoso + Brownie de Chocolate + Fatia de Bolo de Cenoura com Chocolate.'
        WHEN 50 THEN 'Suco Natural de Laranja + Coxinha de Frango com Catupiry + Fatia de Bolo de Chocolate.'
        WHEN 51 THEN 'Iced Latte + Cookie de Chocolate + Tortinha de Limão.'
        WHEN 52 THEN 'Omelete Completa + Suco Natural de Laranja + Salada de Frutas.'
    END,
    preco = CASE id_produto
        WHEN 47 THEN 16.90
        WHEN 48 THEN 18.90
        WHEN 49 THEN 25.90
        WHEN 50 THEN 23.90
        WHEN 51 THEN 25.90
        WHEN 52 THEN 27.90
    END
WHERE id_produto BETWEEN 47 AND 52
  AND id_categoria = 7;

SELECT id_produto, nome, descricao, preco
FROM produtos
WHERE id_categoria = 7;
