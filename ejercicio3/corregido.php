<?php
declare(strict_types=1);

/**
 * Suma los importes de los pagos con estado "aprobado".
 *
 * @param  array<int, mixed> $pagos
 * @return int|float  0 si el array está vacío o no hay pagos aprobados.
 */
function calcularTotal(array $pagos): int|float
{
    $total = 0; // inicialización explícita

    foreach ($pagos as $pago) {
        // Validar que el registro sea un array con las claves necesarias
        if (!is_array($pago) || !isset($pago['estado'], $pago['importe'])) {
            continue;
        }

        // Validar tipos
        if (!is_string($pago['estado']) || !is_numeric($pago['importe'])) {
            continue;
        }

        // Comparación estricta y normalizada
        if (strtolower(trim($pago['estado'])) === 'aprobado') {
            $total += $pago['importe'] + 0;
        }
    }

    return $total;
}

// Ejecución directa: php corregido.php
if (PHP_SAPI === 'cli' && isset($argv[0]) && realpath($argv[0]) === __FILE__) {
    echo calcularTotal([]) . PHP_EOL; // 0
}
