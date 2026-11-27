#!/usr/bin/env bash
# Recolecta información del servidor para diagnosticar errores HTTP 500 en una app PHP.
# Uso: bash diagnostico.sh /ruta/a/la/app > diagnostico.txt
# IMPORTANTE: revisar el resultado y ocultar contraseñas/tokens antes de compartirlo con una IA.

APP_DIR="${1:-/var/www/html}"
sec() { printf '\n==================== %s ====================\n' "$1"; }

sec "SISTEMA";            head -5 /etc/os-release 2>/dev/null; uname -a
sec "PHP VERSION (CLI)";  php -v 2>&1
sec "PHP ini cargados";   php --ini 2>&1
sec "EXTENSIONES (CLI)";  php -m 2>&1 | tr '\n' ' '; echo
sec "SERVICIOS";          (systemctl list-units --type=service 2>/dev/null | grep -Ei 'php|apache|nginx|httpd') || echo "sin systemctl o sin servicios"
sec "CONFIG CLAVE";       php -r 'foreach (["display_errors","error_reporting","log_errors","error_log","memory_limit","max_execution_time","upload_max_filesize"] as $k) echo $k," = ",var_export(ini_get($k),true),PHP_EOL;'
sec "PERMISOS APP";       ls -ld "$APP_DIR" "$APP_DIR"/* 2>&1 | head -30
sec "USUARIO DEL SERVER"; ps -eo user,comm | grep -Ei 'php-fpm|apache2|httpd|nginx' | sort -u
sec "COMPOSER";           (cd "$APP_DIR" && composer check-platform-reqs 2>&1) || echo "composer no disponible o sin composer.json"
sec "LINT DE SINTAXIS";   find "$APP_DIR" -name '*.php' -not -path '*/vendor/*' -print0 2>/dev/null | xargs -0 -n1 php -l 2>&1 | grep -v '^No syntax errors' | head -30
sec "ULTIMOS ERRORES"
for f in /var/log/apache2/error.log /var/log/nginx/error.log /var/log/httpd/error_log /var/log/php*-fpm.log /var/log/php_errors.log; do
  [ -r "$f" ] && { echo "--- $f"; tail -n 40 "$f"; }
done
sec "SELINUX";            (getenforce 2>/dev/null) || echo "no aplica"
