-- Pagos aprobados por cliente (incluye clientes sin pagos aprobados)
SELECT
    c.nombre AS cliente,
    COUNT(p.id) AS cantidad_pagos_aprobados,
    COALESCE(SUM(p.importe), 0) AS importe_total_aprobado
FROM clientes c
LEFT JOIN pagos p
       ON p.cliente_id = c.id
      AND p.estado = 'aprobado' -- el filtro va en el ON, NO en el WHERE
GROUP BY c.id, c.nombre
ORDER BY c.nombre;
