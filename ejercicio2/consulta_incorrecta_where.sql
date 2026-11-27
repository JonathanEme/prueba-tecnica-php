-- ERROR COMÚN: LEFT JOIN + filtro en WHERE.
-- El WHERE descarta las filas con p.* = NULL, por lo que el LEFT JOIN
-- se comporta como INNER JOIN y se pierden los clientes sin pagos aprobados.
SELECT c.nombre, COUNT(p.id) AS cantidad, COALESCE(SUM(p.importe), 0) AS total
FROM clientes c
LEFT JOIN pagos p ON p.cliente_id = c.id
WHERE p.estado = 'aprobado'
GROUP BY c.id, c.nombre;
