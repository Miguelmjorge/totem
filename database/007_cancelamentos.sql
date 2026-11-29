USE cafeteria;

CREATE TABLE cancelamentos (
    id_pedido INT NOT NULL,
    motivo ENUM('cliente', 'expirado') NOT NULL,
    dt_cancelamento DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_pedido),
    CONSTRAINT fk_cancelamentos_pedido
        FOREIGN KEY (id_pedido) REFERENCES pedidos (id_pedido)
) ENGINE=InnoDB;
