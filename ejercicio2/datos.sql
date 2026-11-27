INSERT INTO clientes (id, nombre) VALUES
    (10, 'Ana'),
    (20, 'Bruno'),
    (30, 'Carla'),  -- sin pagos
    (40, 'Diego');  -- solo pagos pendientes

INSERT INTO pagos (id, cliente_id, importe, estado) VALUES
    (1, 10, 10000, 'aprobado'),
    (2, 10,  5000, 'pendiente'),
    (3, 20, 15000, 'aprobado'),
    (4, 40,  7000, 'pendiente'),
    (5, 10,  5000, 'aprobado');
