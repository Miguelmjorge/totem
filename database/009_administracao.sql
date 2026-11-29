-- Execute uma vez no banco selecionado. Requer MySQL 8 ou MariaDB.
CREATE TABLE administradores (
    id_admin INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(80) NOT NULL UNIQUE,
    senha_hash VARCHAR(255) NOT NULL,
    falhas INT UNSIGNED NOT NULL DEFAULT 0,
    ultima_falha DATETIME NULL
) ENGINE=InnoDB;

ALTER TABLE produtos ADD COLUMN custo_unitario DECIMAL(8,2) NULL;
ALTER TABLE itens ADD COLUMN custo_unitario DECIMAL(8,2) NULL;

CREATE TRIGGER trg_custo_item BEFORE INSERT ON itens
FOR EACH ROW SET NEW.custo_unitario = (
    SELECT p.custo_unitario FROM produtos p WHERE p.id_produto = NEW.id_produto
);
