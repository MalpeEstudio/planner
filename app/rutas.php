<?php
declare(strict_types=1);

foreach (glob(__DIR__ . '/controladores/*.php') as $c) {
    require_once $c;
}

/**
 * [método, patrón, función, opciones]. {id} captura un número.
 * Opciones: 'publica' => sin sesión.
 */
function rutas(): array
{
    return [
        ['GET', '/instalar', 'instalar_ver', ['publica' => true]],
        ['POST', '/instalar', 'instalar_guardar', ['publica' => true]],
        ['GET', '/entrar', 'entrar_ver', ['publica' => true]],
        ['POST', '/entrar', 'entrar_enviar', ['publica' => true]],
        ['POST', '/salir', 'salir_enviar'],

        ['GET', '/', 'hoy_ver'],

        ['GET', '/perfil', 'perfil_ver'],
        ['POST', '/perfil', 'perfil_guardar'],
        ['POST', '/perfil/logo/{id}', 'perfil_logo_subir'],
        ['POST', '/perfil/logo/{id}/borrar', 'perfil_logo_borrar'],
        ['GET', '/archivos/logo/{id}', 'perfil_logo_ver'],
        ['POST', '/perfil/cuentas', 'cuenta_crear'],
        ['POST', '/perfil/cuentas/{id}', 'cuenta_guardar'],
        ['POST', '/perfil/cuentas/{id}/borrar', 'cuenta_borrar'],
        ['POST', '/perfil/cuentas/{id}/mover', 'cuenta_mover'],

        ['GET', '/ajustes', 'ajustes_ver'],
        ['POST', '/ajustes', 'ajustes_guardar'],
        ['POST', '/ajustes/horario', 'horario_guardar'],
        ['POST', '/ajustes/clave', 'clave_cambiar'],
        ['POST', '/ajustes/actualizar', 'actualizar_bd'],

        ['GET', '/tipos-tarea', 'tipos_tarea_ver'],
        ['POST', '/tipos-tarea', 'tipo_tarea_crear'],
        ['POST', '/tipos-tarea/{id}', 'tipo_tarea_guardar'],
        ['POST', '/tipos-tarea/{id}/borrar', 'tipo_tarea_borrar'],
        ['POST', '/tipos-tarea/{id}/mover', 'tipo_tarea_mover'],

        ['GET', '/servicios', 'servicios_ver'],
        ['POST', '/servicios', 'servicio_crear'],
        ['GET', '/servicios/{id}', 'servicio_ver'],
        ['POST', '/servicios/{id}', 'servicio_guardar'],
        ['POST', '/servicios/{id}/borrar', 'servicio_borrar'],
        ['POST', '/servicios/{id}/duplicar', 'servicio_duplicar'],
        ['POST', '/servicios/{id}/activar', 'servicio_activar'],
        ['POST', '/servicios/{id}/mover', 'servicio_mover'],
        ['POST', '/servicios/{id}/parametros', 'parametro_crear'],
        ['POST', '/parametros/{id}', 'parametro_guardar'],
        ['POST', '/parametros/{id}/borrar', 'parametro_borrar'],
        ['POST', '/servicios/{id}/tareas', 'plantilla_tarea_crear'],
        ['POST', '/plantilla-tareas/{id}', 'plantilla_tarea_guardar'],
        ['POST', '/plantilla-tareas/{id}/borrar', 'plantilla_tarea_borrar'],
        ['POST', '/plantilla-tareas/{id}/mover', 'plantilla_tarea_mover'],
        ['POST', '/plantilla-tareas/{id}/duplicar', 'plantilla_tarea_duplicar'],
        ['POST', '/plantilla-tareas/{id}/subtareas', 'plantilla_subtarea_crear'],
        ['POST', '/plantilla-subtareas/{id}', 'plantilla_subtarea_guardar'],
        ['POST', '/plantilla-subtareas/{id}/borrar', 'plantilla_subtarea_borrar'],
        ['POST', '/plantilla-subtareas/{id}/mover', 'plantilla_subtarea_mover'],
    ];
}

function atender_peticion(string $metodo, string $uri): void
{
    iniciar_sesion_php();
    $ruta = (string) parse_url($uri, PHP_URL_PATH);
    $base = rtrim((string) config('ruta_base', ''), '/');
    if ($base !== '' && str_starts_with($ruta, $base)) {
        $ruta = substr($ruta, strlen($base));
    }
    $ruta = '/' . trim($ruta, '/');

    try {
        foreach (rutas() as $r) {
            [$m, $patron, $funcion] = $r;
            $opciones = $r[3] ?? [];
            $regex = '#^' . str_replace('\{id\}', '(\d+)', preg_quote($patron, '#')) . '$#';
            if ($m !== $metodo || !preg_match($regex, $ruta, $coinc)) {
                continue;
            }
            if (empty($opciones['publica'])) {
                if (!instalada()) {
                    redirigir('/instalar');
                }
                exigir_acceso();
            }
            if ($metodo === 'POST') {
                comprobar_csrf();
            }
            $args = array_map('intval', array_slice($coinc, 1));
            $funcion(...$args);
            if ($metodo === 'GET') {
                // Los datos y errores de un formulario fallido solo se muestran una vez.
                limpiar_formulario();
            }
            return;
        }
        throw new ErrorHttp(404, 'Esta página no existe.');
    } catch (ErrorHttp $e) {
        http_response_code($e->estado);
        vista('error', ['titulo' => $e->estado === 404 ? 'No encontrado' : 'Error', 'mensaje' => $e->getMessage()], usuaria_actual() ? 'layout' : 'layout_simple');
    } catch (Throwable $t) {
        error_log((string) $t);
        http_response_code(500);
        $mensaje = config('depuracion') ? $t->getMessage() . ' en ' . $t->getFile() . ':' . $t->getLine() : 'Algo ha fallado. El error ha quedado anotado en storage/logs/errores.log.';
        vista('error', ['titulo' => 'Error', 'mensaje' => $mensaje], 'layout_simple');
    }
}
