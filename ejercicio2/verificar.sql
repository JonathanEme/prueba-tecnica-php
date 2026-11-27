-- Control cruzado: el total general de la consulta debe coincidir
-- con la suma directa de la tabla pagos.
SELECT
    (SELECT COALESCE(SUM(p.importe),0) FROM pagos p WHERE p.estado = 'aprobado') AS total_directo,
    (SELECT COUNT(*) FROM pagos p WHERE p.estado = 'aprobado') AS cantidad_directa;

-- Pagos huérfanos (no deberían existir si la FK está activa):
SELECT p.* FROM pagos p LEFT JOIN clientes c ON c.id = p.cliente_id WHERE c.id IS NULL;
