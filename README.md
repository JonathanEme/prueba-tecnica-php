# Prueba técnica

Resolución de los 4 ejercicios de la prueba técnica. Se utilizó IA como asistente (permitido por la consigna); cada solución fue **revisada y ejecutada** antes de incluirla.

## Estructura del repositorio

```
.
├── README.md
├── ejercicio1/                 # Función PHP: total de pagos aprobados
│   ├── src/pagos.php
│   ├── tests/run_tests.php
│   └── ejemplo.php
├── ejercicio2/                 # SQL: pagos aprobados por cliente
│   ├── schema.sql
│   ├── datos.sql
│   ├── consulta.sql
│   ├── consulta_inner_join.sql
│   ├── consulta_incorrecta_where.sql
│   └── verificar.sql
├── ejercicio3/                 # Detección y corrección de errores PHP
│   ├── original.php
│   ├── corregido.php
│   └── test_corregido.php
└── ejercicio4/                 # Diagnóstico de HTTP 500 en Linux + PHP 8
    ├── diagnostico.sh
    └── prompt_para_ia.md
```

## Requisitos para ejecutar

- PHP 8.0 o superior (CLI). Probado con PHP 8.3.
- Para el ejercicio 2: MySQL/MariaDB o SQLite 3 (las consultas son estándar y corren en ambos).

---

## Ejercicio 1 – Función PHP

### Consigna
Desarrollar una función que reciba el array de pagos y un ID de cliente, calcule **solo los pagos aprobados** de ese cliente, **evite contar duplicados** y devuelva el total. Probarla con distintos escenarios.

### Solución
Archivo: [`ejercicio1/src/pagos.php`](ejercicio1/src/pagos.php) – función `calcularTotalAprobadoPorCliente(array $pagos, int $clienteId): int|float`.

Decisiones de diseño:

| Decisión | Motivo |
|---|---|
| **Duplicado = mismo `id`** (gana la primera aparición) | `id` identifica al pago; en el dataset, el pago `id=1` aparece dos veces idéntico. |
| Se marca el id como visto **antes** de filtrar por cliente/estado | Un mismo id nunca se evalúa dos veces. |
| Comparación de estado con `strtolower(trim(...)) ===` | Tolera `"Aprobado"`, `" APROBADO "` y evita la comparación laxa `==`. |
| Registros mal formados se **ignoran** | El cálculo no se rompe por una fila corrupta. |
| `declare(strict_types=1)` + tipos en parámetros y retorno | Falla rápido ante un uso incorrecto de la función. |
| Retorna `0` cuando no hay pagos | Nunca devuelve `null` ni variable sin inicializar. |

> **Supuesto a validar con el negocio:** si un mismo `id` apareciera con datos *distintos* (ej. primero "pendiente" y luego "aprobado"), esta implementación conserva la primera aparición. En un caso real conviene definir si manda el último estado o el más reciente por fecha.
>
> Para dinero real con decimales, lo recomendable es trabajar en centavos (enteros) o usar `bcmath`, para evitar errores de coma flotante.

### Ejecución y resultados

```bash
php ejercicio1/ejemplo.php
# Cliente 10: 10000
# Cliente 20: 15000

php ejercicio1/tests/run_tests.php
# 11 pruebas, 0 fallos
```

Escenarios probados:

| # | Escenario | Resultado esperado |
|---|---|---|
| 1 | Cliente 10 (aprobado + pendiente + duplicado) | **10000** |
| 2 | Cliente 20 | **15000** |
| 3 | Cliente inexistente (99) | 0 |
| 4 | Array vacío | 0 |
| 5 | Solo pagos pendientes/rechazados | 0 |
| 6 | El mismo id repetido 3 veces | cuenta una sola vez |
| 7 | Varios aprobados distintos | suma correcta |
| 8 | Importes decimales | 15.0 |
| 9 | Estado `"  APROBADO "` | cuenta como aprobado |
| 10 | Importe como string `"250"` | 250 |
| 11 | Registros mal formados (sin importe, importe `"abc"`, `null`, string) | se ignoran |

---

## Ejercicio 2 – Base de datos SQL

### Consigna
Dadas las tablas `clientes (id, nombre)` y `pagos (id, cliente_id, importe, estado)`, obtener por cliente: nombre, cantidad de pagos aprobados e importe total aprobado.

### Solución
Archivo: [`ejercicio2/consulta.sql`](ejercicio2/consulta.sql)

```sql
SELECT
    c.nombre                        AS cliente,
    COUNT(p.id)                     AS cantidad_pagos_aprobados,
    COALESCE(SUM(p.importe), 0)     AS importe_total_aprobado
FROM clientes c
LEFT JOIN pagos p
       ON p.cliente_id = c.id
      AND p.estado = 'aprobado'
GROUP BY c.id, c.nombre
ORDER BY c.nombre;
```

Puntos clave:
- **`LEFT JOIN`** para no perder clientes sin pagos aprobados.
- El filtro `estado = 'aprobado'` va **en el `ON`**, no en el `WHERE` (ver pregunta 3).
- **`COUNT(p.id)`** y no `COUNT(*)`: `COUNT(*)` contaría 1 para un cliente sin pagos (la fila con NULLs del LEFT JOIN).
- **`COALESCE(SUM(...), 0)`**: `SUM` de ningún valor devuelve `NULL`; se normaliza a 0.
- `GROUP BY c.id, c.nombre`: agrupa por id (dos clientes pueden llamarse igual) y es válido con `ONLY_FULL_GROUP_BY` de MySQL.

### Datos de prueba y resultado

`datos.sql` incluye un cliente **sin pagos** (Carla) y otro **solo con pagos pendientes** (Diego), para probar los casos borde.

```bash
sqlite3 :memory: ".read ejercicio2/schema.sql" ".read ejercicio2/datos.sql" ".headers on" ".mode column" ".read ejercicio2/consulta.sql"
```

| cliente | cantidad_pagos_aprobados | importe_total_aprobado |
|---|---|---|
| Ana   | 2 | 15000 |
| Bruno | 1 | 15000 |
| Carla | 0 | 0 |
| Diego | 0 | 0 |

### Respuestas

**1. En caso de usar IA: ¿la consulta generada por la IA es correcta?**
Hay que verificarla siempre; no se acepta "a ciegas". Los errores típicos de una consulta generada por IA para este caso son:
1. Usar `INNER JOIN` + `WHERE estado = 'aprobado'`: es **sintácticamente válida y devuelve números correctos para los clientes que aparecen**, pero **omite** a los clientes sin pagos aprobados.
2. Usar `LEFT JOIN` pero poniendo el filtro en el `WHERE`: anula el `LEFT JOIN` (ver `consulta_incorrecta_where.sql`).
3. Usar `COUNT(*)` o no aplicar `COALESCE`.

La versión final de este repositorio fue **ejecutada contra datos de prueba** con casos borde y su resultado se contrastó con el cálculo manual (ver pregunta 4). Con esa validación se considera correcta.

**2. ¿Qué sucedería si un cliente no tiene pagos?**
Depende del tipo de JOIN:
- Con **`LEFT JOIN`** (nuestra consulta): el cliente **aparece** con `cantidad = 0` e `importe = 0` (gracias a `COUNT(p.id)` y `COALESCE`).
- Con **`INNER JOIN`**: el cliente **no aparece** en el resultado. Se ve en `consulta_inner_join.sql`: Carla y Diego desaparecen.

**3. ¿Qué diferencia hay entre `INNER JOIN` y `LEFT JOIN`?**

| | INNER JOIN | LEFT JOIN |
|---|---|---|
| Filas devueltas | Solo las que tienen coincidencia en **ambas** tablas | **Todas** las de la tabla izquierda; si no hay coincidencia, las columnas de la derecha vienen en `NULL` |
| Cliente sin pagos | No aparece | Aparece con valores `NULL` en `pagos` |
| Uso típico | "Solo lo que tiene relación" | "Todo X, tenga o no relación con Y" |

Trampa frecuente: en un `LEFT JOIN`, una condición sobre la tabla derecha en el `WHERE` (`WHERE p.estado = 'aprobado'`) elimina las filas con `NULL` y lo convierte en la práctica en un `INNER JOIN`. Por eso la condición se coloca en el `ON`.

**4. ¿Cómo comprobaría que los resultados son correctos?**
1. **Datos de prueba mínimos con casos borde** (cliente sin pagos, solo pendientes, varios aprobados) y calcular el resultado esperado a mano antes de ejecutar.
2. **Control cruzado de totales**: la suma de `importe_total_aprobado` de todos los clientes debe igualar `SELECT SUM(importe) FROM pagos WHERE estado='aprobado'` (ver `verificar.sql`: 30000 y 3 pagos, coincide con 15000 + 15000).
3. **Verificar cantidad de filas**: el resultado debe tener tantas filas como clientes (`SELECT COUNT(*) FROM clientes`).
4. **Revisar integridad**: pagos huérfanos (`cliente_id` sin cliente) y duplicados; una PK en `pagos.id` y una FK a `clientes.id` evitan ambos problemas.
5. **Comparar contra una consulta alternativa** (ej. subconsultas correlacionadas) y contra una muestra real revisada manualmente.
6. Revisar el plan de ejecución (`EXPLAIN`) y contar con índice en `pagos(cliente_id, estado)` si el volumen es grande.

---

## Ejercicio 3 – Detección de errores PHP

### Código original (`ejercicio3/original.php`)

```php
function calcularTotal($pagos) {
    foreach ($pagos as $pago) {
        if ($pago['estado'] == 'aprobado') {
            $total = $total + $pago['importe'];
        }
    }
    return $total;
}

echo calcularTotal([]);
```

### ¿Por qué falla o advierte?

Al ejecutarlo en PHP 8 con `error_reporting=E_ALL`:

```
Warning: Undefined variable $total in original.php on line 9
```

(y el `echo` imprime una cadena vacía en lugar de `0`).

Problemas detectados:

| # | Problema | Consecuencia |
|---|---|---|
| 1 | `$total` **nunca se inicializa**. Se lee en `$total + ...` y en `return $total`. | *Warning: Undefined variable* (en PHP 7 era *Notice*; en PHP 8 es *Warning*). |
| 2 | Con array vacío el bucle no se ejecuta, entonces `return $total` devuelve `null`. | El `echo` muestra vacío en vez de `0`; un `null` puede romper cálculos posteriores. |
| 3 | No se valida que `$pagos` sea un array. | `foreach` sobre un no-array genera *Warning: foreach() argument must be of type array\|object*. |
| 4 | No se valida que existan `estado` e `importe`. | *Warning: Undefined array key "estado"* ante registros incompletos. |
| 5 | Comparación laxa con `==`. | Puede dar coincidencias inesperadas por conversión de tipos; no tolera mayúsculas/espacios. |
| 6 | No se valida que `importe` sea numérico. | En PHP 8, `0 + "abc"` lanza `TypeError: Unsupported operand types` / warning de valor no numérico. |
| 7 | Sin tipos en parámetros ni retorno. | Contrato poco claro y errores difíciles de detectar. |

### Código corregido (`ejercicio3/corregido.php`)

```php
declare(strict_types=1);

function calcularTotal(array $pagos): int|float
{
    $total = 0; // inicialización explícita

    foreach ($pagos as $pago) {
        if (!is_array($pago) || !isset($pago['estado'], $pago['importe'])) {
            continue;
        }
        if (!is_string($pago['estado']) || !is_numeric($pago['importe'])) {
            continue;
        }
        if (strtolower(trim($pago['estado'])) === 'aprobado') {
            $total += $pago['importe'] + 0;
        }
    }

    return $total;
}
```

### Modificaciones y justificación

| Modificación | Por qué |
|---|---|
| `$total = 0;` antes del bucle | Elimina el warning y garantiza que con array vacío se devuelva `0`, no `null`. |
| `array $pagos` + retorno `int\|float` | Tipado: si se pasa algo que no es array, PHP lanza `TypeError` claro en lugar de comportarse mal. |
| `declare(strict_types=1)` | Evita conversiones silenciosas de tipos en la llamada. |
| `is_array` + `isset(...)` por registro | Evita *Undefined array key* con registros incompletos. |
| `is_numeric($pago['importe'])` | Evita errores aritméticos con valores no numéricos. |
| `===` con `strtolower(trim())` | Comparación estricta y robusta ante `"Aprobado"` o `" aprobado "`. |
| `$total += ...` | Forma idiomática; no depende de leer una variable no inicializada. |

### Verificación

```bash
php -d display_errors=1 -d error_reporting=E_ALL ejercicio3/original.php   # Warning + salida vacía
php ejercicio3/corregido.php                                                # 0
php ejercicio3/test_corregido.php                                           # 11 casos OK
```

> Nota de criterio: los registros inválidos se **omiten silenciosamente**. En un sistema real de pagos convendría además **registrarlos en un log** o lanzar una excepción, para no ocultar datos corruptos.

---

## Ejercicio 4 – Diagnóstico de entorno

### Situación
Una aplicación PHP funciona en local, pero al subirla a un servidor **Linux con PHP 8** devuelve **HTTP 500**.

El 500 es un error genérico: solo dice "algo falló en el servidor". La causa real **siempre está en los logs**, por eso el primer paso es leerlos, no adivinar.

### 1. Qué información le daría a la IA

Cuanto mejor sea la evidencia, mejor es el diagnóstico. Se entrega:

- **Versiones**: PHP local vs. servidor (`php -v`), SO y distribución, servidor web (Apache/Nginx) y si usa PHP-FPM o mod_php.
- **El mensaje de error exacto** del log (archivo, línea, tipo: *Fatal error*, *Parse error*, *Uncaught TypeError*, etc.) y el *stack trace*.
- **Fragmento de código** en la línea señalada.
- **Extensiones** instaladas (`php -m`) y dependencias (`composer.json`, `composer.lock`, salida de `composer check-platform-reqs`).
- **Qué cambió** entre local y servidor: versión de PHP, forma de despliegue, `.env`, `.htaccess`, vhost, permisos.
- **Cuándo ocurre**: todas las URLs o una sola, solo con POST, tras un login, etc.

Se **omite o enmascara** información sensible: contraseñas, claves de API, `.env` completo, datos de clientes. Hay una plantilla lista en [`ejercicio4/prompt_para_ia.md`](ejercicio4/prompt_para_ia.md), y un script que recolecta todo: [`ejercicio4/diagnostico.sh`](ejercicio4/diagnostico.sh).

### 2. Comandos y herramientas para revisar los logs

```bash
# Apache (Debian/Ubuntu)            /  (RHEL/CentOS)
sudo tail -f /var/log/apache2/error.log   # /var/log/httpd/error_log

# Nginx
sudo tail -f /var/log/nginx/error.log

# PHP-FPM
sudo tail -f /var/log/php8.2-fpm.log
sudo journalctl -u php8.2-fpm -n 100 --no-pager
sudo journalctl -u apache2 -n 100 --no-pager      # o nginx

# Buscar errores recientes
sudo grep -iE "fatal|error|exception" /var/log/apache2/error.log | tail -50

# Ver dónde loguea PHP realmente
php -i | grep -E "error_log|log_errors|display_errors"
php --ini
```

Herramientas complementarias:
- `curl -i https://sitio/ruta` para ver el código y los encabezados de respuesta.
- Habilitar **temporalmente** el registro (`log_errors=On`, `error_reporting=E_ALL`) y **nunca** dejar `display_errors=On` en producción.
- En frameworks: `storage/logs/laravel.log` (Laravel), `var/log/` (Symfony).
- Herramientas de monitoreo si existen: Sentry, New Relic, etc.

### 3. Cómo comprobar la versión de PHP instalada

```bash
php -v                          # versión del CLI (puede diferir de la del servidor web)
php -m                          # extensiones cargadas
php --ini                       # php.ini cargado (CLI)
ls /etc/php/                    # versiones instaladas (Debian/Ubuntu)
update-alternatives --list php  # alternativas instaladas

# La versión que usa el SERVIDOR WEB puede ser distinta a la del CLI.
# Crear un archivo temporal y BORRARLO después:
echo '<?php phpinfo();' | sudo tee /var/www/html/info.php
curl -s http://localhost/info.php | grep -i "PHP Version"
sudo rm /var/www/html/info.php
# Alternativa sin exponer nada:  <?php echo PHP_VERSION, ' ', php_ini_loaded_file(), PHP_EOL;
```

Punto clave: **CLI y servidor web (FPM/Apache) pueden usar versiones y `php.ini` distintos**; hay que comprobar el que realmente atiende las peticiones.

### 4. Cómo identificar un problema de compatibilidad

Causas típicas al pasar a PHP 8 en Linux:

| Causa | Cómo detectarla |
|---|---|
| **Funciones/sintaxis eliminadas** en PHP 8 (`each()`, `create_function()`, `money_format()`, acceso a strings con `{}`) | `Fatal error: Uncaught Error: Call to undefined function ...` en el log |
| **Cambios de comportamiento** (comparación `0 == "abc"` ahora es `false`, `TypeError` por tipos estrictos en funciones internas, pasar `null` a parámetros no nulables = *Deprecated*) | `Uncaught TypeError` / `Deprecated` en el log |
| **Extensión faltante** (`mbstring`, `intl`, `gd`, `pdo_mysql`, `curl`, `xml`, `zip`) | `Call to undefined function mb_...` / `could not find driver`; comparar `php -m` local vs. servidor |
| **Dependencias de Composer incompatibles** con PHP 8 | `composer check-platform-reqs`; `composer install` en el servidor |
| **Sensibilidad a mayúsculas** (Linux distingue `Config.php` de `config.php`; Windows no) | `Failed opening required ...`; `ls` y comparar con los `require/include` |
| **Permisos / propietario** (el usuario `www-data` no puede leer o escribir en `storage/`, `cache/`) | `Permission denied` en el log; `ls -l`, `namei -l ruta` |
| **`.htaccess` / `mod_rewrite` / vhost** (módulo no habilitado, `AllowOverride None`) | Error 500 inmediato sin entrada de PHP; `apache2ctl -M`, `apachectl configtest` |
| **Configuración distinta** (`memory_limit`, `max_execution_time`, `short_open_tag` = Off) | Comparar `php -i` local vs. servidor |
| **SELinux/AppArmor** bloqueando acceso | `getenforce`, `ausearch -m avc -ts recent` |
| **Falta `.env` o variables de entorno / rutas absolutas de Windows** | Error de conexión a BD, rutas inexistentes en el log |

Herramientas de análisis estático para detectar incompatibilidades **antes** de desplegar:

```bash
php -l archivo.php                         # chequeo de sintaxis
find . -name '*.php' -not -path './vendor/*' -exec php -l {} \; | grep -v "No syntax errors"
composer check-platform-reqs
vendor/bin/phpcs -p --standard=PHPCompatibility --runtime-set testVersion 8.2- src/
vendor/bin/phpstan analyse src
```

### 5. Cómo verificar que la solución realmente funciona

La verificación debe ser **reproducible**, no solo "ya no veo el error":

1. **Reproducir el fallo primero** (misma URL/acción) y guardar el error exacto del log como línea base.
2. Aplicar **un solo cambio por vez** (si se cambian varias cosas a la vez no se sabe cuál funcionó). Reiniciar el servicio si corresponde: `sudo systemctl reload php8.2-fpm apache2`; limpiar caché (OPcache, caché del framework).
3. **Repetir la acción** y comprobar:
   ```bash
   curl -i https://sitio/ruta        # esperar HTTP 200 (o el código correcto)
   sudo tail -f /var/log/.../error.log   # sin nuevos errores durante la prueba
   ```
4. **Probar los flujos críticos**, no solo la página de inicio: login, formularios, escritura en BD, subida de archivos, envío de mails, tareas programadas.
5. **Pruebas de regresión**: ejecutar el test suite (`vendor/bin/phpunit`) y las pruebas de este repositorio con la misma versión de PHP del servidor.
6. **Igualar entornos** para evitar que vuelva a pasar: usar la misma versión de PHP en local (Docker / `php8.x` en desarrollo) y fijarla en `composer.json` (`"config": {"platform": {"php": "8.2"}}`).
7. **Validar en staging antes de producción**, y dejar documentado el síntoma, la causa raíz y la solución (además de revertir los cambios temporales como `display_errors` o archivos `info.php`).
8. **Monitorear los logs un período** tras el despliegue para confirmar que no hay errores intermitentes.

---

## Nota sobre el uso de IA

La IA se utilizó como apoyo para generar borradores de código, casos de prueba y documentación. En todos los casos el resultado fue **ejecutado y revisado**: las pruebas de PHP y la consulta SQL se corrieron contra datos de prueba antes de documentar los resultados. La IA puede producir código que "parece correcto" pero falla en casos borde (por ejemplo clientes sin pagos), por lo que la validación humana es indispensable.
