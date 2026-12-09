# Planner

App web de gestión de proyectos, tareas y tiempos de una sola usuaria. En español. PHP + MySQL, sin dependencias externas: funciona en un hosting compartido normal.

Estado: **fase 1 (base)** terminada. Ver [Fases](#fases).

## Qué hay en la fase 1

- Instalación desde el navegador y acceso con usuario y contraseña (contraseña fuerte, bloqueo tras 5 intentos fallidos en 15 minutos, sesión de 30 días).
- **Perfil de empresa**: datos fiscales y de contacto, logo versión 1 y versión 2, varias cuentas bancarias con alias (el IBAN se valida y en la app solo se ve abreviado), valores por defecto (50 €/h, validez 30 días, pagos 40/60 y 60/40 con material).
- **Ajustes**: formato de fecha y hora, inicio de semana, horario laboral por tramos, umbrales del semáforo, mensajes breves (encendidos) y confeti (apagado), valores de los avisos, cambio de contraseña y actualización de la base de datos.
- **Tipos de tarea**: Trabajo, Llamada, Fecha fija y Administrativa, más los que se creen, con nombre, icono y paso de 15 o 5 minutos.
- **Servicios** con sus plantillas: los 15 servicios del Checklist con todas sus tareas, horas y subtareas (✱ incluidas). Se pueden crear, duplicar, desactivar, borrar y reordenar servicios, tareas y subtareas con botones; las horas pueden ser fijas o depender de un dato (páginas, fotos, segundos de vídeo, duración del evento) y hay una calculadora de horas por servicio.
- Pantalla Hoy provisional y barra inferior en móvil (Llamada, Tarea, Más). Llamada y Tarea avisan de que llegan con la fase 2.
- `noindex` en cabecera y meta, `robots.txt` que bloquea buscadores, CSRF en todos los formularios y cabeceras de seguridad.

## Requisitos del hosting

- PHP 8.1 o superior con PDO MySQL, `fileinfo`, `mbstring` e `iconv` (lo normal en cualquier hosting).
- MySQL 5.7+ o MariaDB 10.3+.
- Apache con `mod_rewrite` (o equivalente; ver Nginx abajo).
- HTTPS válido (Let's Encrypt suele venir incluido).
- Espacio para los archivos que se suban (logos ahora; documentos de clientes en la fase 2).

## Instalar en el hosting

1. Crea en el panel del hosting una base de datos MySQL y un usuario con todos los permisos sobre ella.
2. Crea el subdominio (por ejemplo `planner.tudominio.com`) y activa HTTPS.
3. Sube el contenido del repositorio por FTP o con git.
4. **Recomendado:** apunta la carpeta raíz del subdominio a `public/`. Si el panel no lo permite, apunta a la carpeta del proyecto: el `.htaccess` de la raíz redirige todo a `public/` y nada más queda accesible.
5. Copia `config.example.php` como `config.php` y rellena los datos de la base de datos. Deja `'https' => true` y `'depuracion' => false`.
6. Comprueba que `storage/` tiene permisos de escritura para PHP.
7. Abre el subdominio en el navegador: aparece **Instalar**. Elige usuario y contraseña. Esa página deja de funcionar en cuanto existe la usuaria.

Para actualizar a una versión nueva: sube los archivos (sin pisar `config.php` ni `storage/`) y entra en **Ajustes > Mantenimiento > Actualizar la base de datos** si aparece el aviso. Con SSH también vale `php bin/migrar.php`. Haz antes una copia de la base de datos.

### Nginx

Si el hosting usa Nginx sin `.htaccess`, la raíz debe ser `public/` y hace falta:

```
location / { try_files $uri /index.php?$query_string; }
```

## Probar en local

```bash
cp config.example.php config.php   # datos de una base de datos local, 'https' => false
```

```bash
php -S 127.0.0.1:8080 -t public public/index.php
```

Pruebas de la lógica (usan otra base de datos, que se vacía):

```bash
PLANNER_CONFIG=$PWD/config.test.php php tests/pruebas.php
```

## Estructura

```
app/            lógica: arranque, base de datos, sesión, rutas, controladores y vistas
database/       migraciones (se aplican en orden y una sola vez) y datos iniciales
  datos/servicios.json   plantillas de servicios sacadas del Checklist
public/         única carpeta visible desde el navegador
storage/        archivos subidos, sesiones y registro de errores (no se sube al repositorio)
tests/          pruebas
```

## Decisiones tomadas en esta fase (revísalas)

- **Rediseño de logotipo suma 33,5 h**, no 34,5 como dice el brief. En el Checklist la tarea «Presentación de propuestas» figura como «,5 h». Si eran 1,5 h, se cambia en Servicios.
- **Fecha fija** tiene paso de 15 min. El brief no deja claro si es de 15 o de 5.
- Las tareas «Sesión de fotos» y «Grabación» son del tipo Fecha fija; el resto, Trabajo. Se cambia en cada tarea.
- Valores por defecto de vídeo: 60 s de vídeo final y 240 min de evento. Son de referencia para la calculadora; al crear el proyecto se pedirá el dato real.
- Las horas que dependen de un dato se redondean hacia arriba al paso del tipo de tarea (15 min en Trabajo).
- Logos en PNG, JPG o WebP. SVG no se admite: puede llevar código y no es seguro servirlo.
- En la app el IBAN se ve abreviado (`ES91 •••• 1332`). Para cambiarlo se escribe entero de nuevo.
- Las tareas recurrentes de Propio llegan en la fase 2, con las tareas.

## Fases

1. ✅ Base: acceso, perfil, ajustes, tipos de tarea, Servicios y plantillas.
2. Clientes, proyectos y tareas (incluidas las recurrentes de Propio).
3. Tiempos y vistas: cronómetro, Hoy, Kanban, Calendario con Google Calendar, reparto de huecos, semáforo y Gantt.
4. Más adelante: Avisos y PWA.
5. Presupuestos.
6. Propuestas.
7. Más adelante: pagos, gastos y resumen económico.
