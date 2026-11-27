<?php
declare(strict_types=1);

require __DIR__ . '/../src/pagos.php';

$fallos = 0;
$total  = 0;

function verificar(string $descripcion, int|float $esperado, int|float $obtenido): void
{
    global $fallos, $total;
    $total++;
    $ok = abs($esperado - $obtenido) < 0.00001;
    if (!$ok) {
        $fallos++;
    }
    printf("[%s] %s (esperado: %s, obtenido: %s)\n", $ok ? 'OK  ' : 'FAIL', $descripcion, $esperado, $obtenido);
}

// Dataset de la consigna
$pagos = [
    ['id' => 1, 'cliente_id' => 10, 'importe' => 10000, 'estado' => 'aprobado'],
    ['id' => 2, 'cliente_id' => 10, 'importe' => 5000,  'estado' => 'pendiente'],
    ['id' => 3, 'cliente_id' => 20, 'importe' => 15000, 'estado' => 'aprobado'],
    ['id' => 1, 'cliente_id' => 10, 'importe' => 10000, 'estado' => 'aprobado'],
];

verificar('Cliente 10: aprobado + pendiente + duplicado => solo 10000', 10000, calcularTotalAprobadoPorCliente($pagos, 10));
verificar('Cliente 20: un único pago aprobado', 15000, calcularTotalAprobadoPorCliente($pagos, 20));
verificar('Cliente inexistente (99) => 0', 0, calcularTotalAprobadoPorCliente($pagos, 99));
verificar('Array vacío => 0', 0, calcularTotalAprobadoPorCliente([], 10));

verificar('Cliente con solo pagos pendientes/rechazados => 0', 0, calcularTotalAprobadoPorCliente([
    ['id' => 1, 'cliente_id' => 10, 'importe' => 500, 'estado' => 'pendiente'],
    ['id' => 2, 'cliente_id' => 10, 'importe' => 700, 'estado' => 'rechazado'],
], 10));

verificar('Varios duplicados del mismo id (x3) => cuenta una vez', 100, calcularTotalAprobadoPorCliente([
    ['id' => 7, 'cliente_id' => 5, 'importe' => 100, 'estado' => 'aprobado'],
    ['id' => 7, 'cliente_id' => 5, 'importe' => 100, 'estado' => 'aprobado'],
    ['id' => 7, 'cliente_id' => 5, 'importe' => 100, 'estado' => 'aprobado'],
], 5));

verificar('Varios aprobados distintos se suman', 600, calcularTotalAprobadoPorCliente([
    ['id' => 1, 'cliente_id' => 5, 'importe' => 100, 'estado' => 'aprobado'],
    ['id' => 2, 'cliente_id' => 5, 'importe' => 200, 'estado' => 'aprobado'],
    ['id' => 3, 'cliente_id' => 5, 'importe' => 300, 'estado' => 'aprobado'],
], 5));

verificar('Importes decimales', 15.0, calcularTotalAprobadoPorCliente([
    ['id' => 1, 'cliente_id' => 5, 'importe' => 10.5, 'estado' => 'aprobado'],
    ['id' => 2, 'cliente_id' => 5, 'importe' => 4.5,  'estado' => 'aprobado'],
], 5));

verificar('Estado con mayúsculas/espacios ("  APROBADO ")', 100, calcularTotalAprobadoPorCliente([
    ['id' => 1, 'cliente_id' => 5, 'importe' => 100, 'estado' => '  APROBADO '],
], 5));

verificar('Importe numérico en string ("250")', 250, calcularTotalAprobadoPorCliente([
    ['id' => 1, 'cliente_id' => 5, 'importe' => '250', 'estado' => 'aprobado'],
], 5));

verificar('Registros mal formados se ignoran', 100, calcularTotalAprobadoPorCliente([
    ['id' => 1, 'cliente_id' => 5, 'importe' => 100, 'estado' => 'aprobado'],
    ['id' => 2, 'cliente_id' => 5, 'estado' => 'aprobado'],                       // sin importe
    ['id' => 3, 'cliente_id' => 5, 'importe' => 'abc', 'estado' => 'aprobado'],   // importe no numérico
    'no soy un array',
    null,
], 5));

printf("\n%d pruebas, %d fallos\n", $total, $fallos);
exit($fallos > 0 ? 1 : 0);
