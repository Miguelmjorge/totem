USE cafeteria;

-- Cada pedido tem no máximo um registro em cancelamentos.
CREATE TRIGGER trg_repor_estoque_cancelamento
AFTER INSERT ON cancelamentos
FOR EACH ROW
    UPDATE produtos AS p
    JOIN (
        SELECT id_produto, SUM(quantidade) AS quantidade
        FROM itens
        WHERE id_pedido = NEW.id_pedido
        GROUP BY id_produto
    ) AS devolucao ON devolucao.id_produto = p.id_produto
    SET p.estoque = p.estoque + devolucao.quantidade;
