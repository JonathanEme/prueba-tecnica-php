-- Compatible con MySQL/MariaDB y SQLite (para pruebas rápidas)
CREATE TABLE clientes (
    id     INT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL
);

CREATE TABLE pagos (
    id         INT PRIMARY KEY,
    cliente_id INT NOT NULL,
    importe    DECIMAL(12,2) NOT NULL,
    estado     VARCHAR(20) NOT NULL,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id)
);
