-- Variante con INNER JOIN: solo devuelve clientes que tienen al menos un pago aprobado
SELECT
    c.nombre AS cliente,
    COUNT(p.id) AS cantidad_pagos_aprobados,
    SUM(p.importe) AS importe_total_aprobado
FROM clientes c
INNER JOIN pagos p
        ON p.cliente_id = c.id
WHERE p.estado = 'aprobado'
GROUP BY c.id, c.nombre
ORDER BY c.nombre;
