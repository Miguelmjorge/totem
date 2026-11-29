USE cafeteria;

-- Cada pedido aceita um pagamento integral aprovado.
ALTER TABLE pagamentos
    ADD CONSTRAINT uq_pagamentos_pedido UNIQUE (id_pedido);
