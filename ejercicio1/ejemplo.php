<?php
declare(strict_types=1);

require __DIR__ . '/src/pagos.php';

$pagos = [
    ['id' => 1, 'cliente_id' => 10, 'importe' => 10000, 'estado' => 'aprobado'],
    ['id' => 2, 'cliente_id' => 10, 'importe' => 5000,  'estado' => 'pendiente'],
    ['id' => 3, 'cliente_id' => 20, 'importe' => 15000, 'estado' => 'aprobado'],
    ['id' => 1, 'cliente_id' => 10, 'importe' => 10000, 'estado' => 'aprobado'],
];

echo "Cliente 10: " . calcularTotalAprobadoPorCliente($pagos, 10) . PHP_EOL; // 10000
echo "Cliente 20: " . calcularTotalAprobadoPorCliente($pagos, 20) . PHP_EOL; // 15000
