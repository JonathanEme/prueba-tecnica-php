# Plantilla de prompt para investigar el HTTP 500 con IA

```text
Actúa como SysAdmin / desarrollador PHP senior. Mi aplicación PHP funciona en local
pero en el servidor devuelve HTTP 500.

CONTEXTO
- Local:      PHP <versión>, <SO>, <XAMPP/Docker/etc>
- Servidor:   Linux <distro/versión>, PHP 8.<x>, <Apache | Nginx + PHP-FPM>
- Framework / libs: <Laravel/Symfony/ninguno>, Composer <sí/no>
- Qué cambió al desplegar: <subí por FTP/git, cambié versión de PHP, etc.>
- Cuándo ocurre: <todas las URLs / una en particular / solo con POST>

EVIDENCIA
- Últimas líneas del log de errores (adjunto, con datos sensibles ocultos):
  <pegar logs>
- Salida de `php -v`, `php -m`, `composer check-platform-reqs`
- Fragmento del código en la línea que indica el error: <pegar>
- Configuración relevante (vhost / .htaccess / php.ini sin credenciales)

PEDIDO
1. Lista las causas más probables ordenadas por probabilidad.
2. Para cada una, dame el comando para confirmarla o descartarla.
3. Propón la corrección mínima y cómo verificarla.
No inventes datos: si falta información, dime qué necesitas que te pase.
```

**Nunca** enviar a la IA: contraseñas, claves de API, `.env` completo, datos personales de clientes.
