<?php
// Código original entregado en la consigna (con errores)
function calcularTotal($pagos) {
    foreach ($pagos as $pago) {
        if ($pago['estado'] == 'aprobado') {
            $total = $total + $pago['importe'];
        }
    }
    return $total;
}

echo calcularTotal([]);
