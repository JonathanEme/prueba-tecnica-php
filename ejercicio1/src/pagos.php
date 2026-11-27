<?php
declare(strict_types=1);

/**
 * Calcula el total de pagos APROBADOS de un cliente, sin contar duplicados.
 *
 * Criterio de duplicado: dos registros con el mismo `id` son el mismo pago.
 * Se contabiliza solo la primera aparición de cada id.
 *
 * Los registros mal formados (sin claves requeridas, importe no numérico,
 * estado que no sea string) se ignoran en lugar de romper el cálculo.
 *
 * @param  array<int, mixed> $pagos Lista de pagos.
 * @param  int $clienteId ID del cliente a consultar.
 * @return int|float Total aprobado (0 si no hay pagos).
 */
function calcularTotalAprobadoPorCliente(array $pagos, int $clienteId): int|float
{
    $total = 0;
    $idsVistos = [];

    foreach ($pagos as $pago) {
        // 1) Validar estructura del registro
        if (
            !is_array($pago)
            || !isset($pago['id'], $pago['cliente_id'], $pago['importe'], $pago['estado'])
            || !(is_int($pago['id']) || is_string($pago['id']))
            || !is_numeric($pago['cliente_id'])
            || !is_numeric($pago['importe'])
            || !is_string($pago['estado'])
        ) {
            continue;
        }

        // 2) Evitar duplicados: la primera aparición del id gana
        if (isset($idsVistos[$pago['id']])) {
            continue;
        }
        $idsVistos[$pago['id']] = true;

        // 3) Filtrar por cliente
        if ((int) $pago['cliente_id'] !== $clienteId) {
            continue;
        }

        // 4) Filtrar por estado (tolerante a mayúsculas y espacios)
        if (strtolower(trim($pago['estado'])) !== 'aprobado') {
            continue;
        }

        $total += $pago['importe'] + 0; // "100" -> 100, "10.5" -> 10.5
    }

    return $total;
}
