<?php
declare(strict_types=1);

require __DIR__ . '/corregido.php';

$casos = [
    'array vacío'                    => [[], 0],
    'un aprobado'                    => [[['estado' => 'aprobado', 'importe' => 100]], 100],
    'aprobado + pendiente'           => [[['estado' => 'aprobado', 'importe' => 100], ['estado' => 'pendiente', 'importe' => 50]], 100],
    'solo pendientes'                => [[['estado' => 'pendiente', 'importe' => 50]], 0],
    'registro sin "estado"'          => [[['importe' => 100]], 0],
    'registro sin "importe"'         => [[['estado' => 'aprobado']], 0],
    'importe no numérico'            => [[['estado' => 'aprobado', 'importe' => 'abc']], 0],
    'elementos que no son array'     => [['texto', null, 5], 0],
    'estado en mayúsculas'           => [[['estado' => 'APROBADO', 'importe' => 10]], 10],
    'importe string numérico'        => [[['estado' => 'aprobado', 'importe' => '25.5']], 25.5],
];

$fallos = 0;
foreach ($casos as $nombre => [$entrada, $esperado]) {
    $obtenido = calcularTotal($entrada);
    $ok = abs($esperado - $obtenido) < 0.00001;
    $fallos += $ok ? 0 : 1;
    printf("[%s] %s (esperado: %s, obtenido: %s)\n", $ok ? 'OK  ' : 'FAIL', $nombre, $esperado, $obtenido);
}

// Entrada inválida: debe lanzar TypeError (parámetro tipado array)
try {
    calcularTotal('no soy un array');
    echo "[FAIL] debería lanzar TypeError\n";
    $fallos++;
} catch (TypeError $e) {
    echo "[OK  ] entrada no-array lanza TypeError\n";
}

exit($fallos > 0 ? 1 : 0);
