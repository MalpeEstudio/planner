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
        ['GET', '/icono/{id}', 'icono_ver', ['publica' => true]],
        ['GET', '/manifest.webmanifest', 'manifiesto_ver', ['publica' => true]],
        ['POST', '/perfil/icono', 'icono_subir'],
        ['POST', '/perfil/icono/borrar', 'icono_borrar'],
        ['POST', '/entrar', 'entrar_enviar', ['publica' => true]],
        ['POST', '/salir', 'salir_enviar'],

        ['GET', '/', 'hoy_ver'],

        ['GET', '/clientes', 'clientes_ver'],
        ['GET', '/clientes/nuevo', 'cliente_nuevo_ver'],
        ['GET', '/clientes/importar', 'importar_ver'],
        ['POST', '/clientes/importar', 'importar_subir'],
        ['POST', '/clientes/importar/revisar', 'importar_revisar'],
        ['POST', '/clientes/importar/confirmar', 'importar_confirmar'],
        ['POST', '/clientes/importar/cancelar', 'importar_cancelar'],
        ['POST', '/clientes', 'cliente_crear'],
        ['GET', '/clientes/{id}', 'cliente_ver'],
        ['GET', '/clientes/{id}/panel', 'cliente_panel'],
        ['POST', '/clientes/{id}', 'cliente_guardar'],
        ['POST', '/clientes/{id}/archivar', 'cliente_archivar'],
        ['POST', '/clientes/{id}/borrar', 'cliente_borrar'],
        ['POST', '/clientes/{id}/contactos', 'contacto_crear'],
        ['POST', '/contactos/{id}', 'contacto_guardar'],
        ['POST', '/contactos/{id}/borrar', 'contacto_borrar'],
        ['POST', '/contactos/{id}/mover', 'contacto_mover'],
        ['POST', '/clientes/{id}/redes', 'red_crear'],
        ['POST', '/redes/{id}/borrar', 'red_borrar'],
        ['POST', '/clientes/{id}/notas', 'nota_crear'],
        ['POST', '/notas/{id}', 'nota_guardar'],
        ['POST', '/notas/{id}/borrar', 'nota_borrar'],
        ['POST', '/clientes/{id}/documentos', 'documento_subir'],
        ['POST', '/documentos/{id}', 'documento_guardar'],
        ['POST', '/documentos/{id}/borrar', 'documento_borrar'],
        ['GET', '/documentos/{id}/descargar', 'documento_descargar'],

        ['GET', '/proyectos', 'proyectos_ver'],
        ['GET', '/proyectos/nuevo', 'proyecto_nuevo_ver'],
        ['POST', '/proyectos/nuevo', 'proyecto_nuevo_paso2'],
        ['POST', '/proyectos', 'proyecto_crear'],
        ['POST', '/proyectos/blanco', 'proyecto_blanco_crear'],
        ['GET', '/proyectos/{id}', 'proyecto_ver'],
        ['GET', '/proyectos/{id}/panel', 'proyecto_panel'],
        ['POST', '/proyectos/{id}', 'proyecto_guardar'],
        ['POST', '/proyectos/{id}/estado', 'proyecto_estado'],
        ['POST', '/proyectos/{id}/borrar', 'proyecto_borrar'],
        ['POST', '/proyectos/{id}/servicios', 'proyecto_servicio_nuevo'],
        ['GET', '/proyectos/{id}/biblioteca', 'proyecto_biblioteca_ver'],
        ['POST', '/proyectos/{id}/biblioteca', 'proyecto_biblioteca_anadir'],
        ['POST', '/proyectos/{id}/notas', 'proyecto_nota_crear'],
        ['POST', '/proyectos/{id}/archivos', 'proyecto_archivos_subir'],
        ['POST', '/proyecto-servicios/{id}', 'proyecto_servicio_guardar'],
        ['POST', '/proyecto-servicios/{id}/borrar', 'proyecto_servicio_borrar'],
        ['POST', '/proyectos/{id}/recurrentes', 'recurrencia_crear'],
        ['POST', '/recurrentes/{id}', 'recurrencia_guardar'],
        ['POST', '/recurrentes/{id}/activar', 'recurrencia_activar'],
        ['POST', '/recurrentes/{id}/borrar', 'recurrencia_borrar'],

        ['GET', '/tareas/nueva', 'tarea_nueva_ver'],
        ['POST', '/tareas', 'tarea_crear'],
        ['GET', '/llamadas/nueva', 'llamada_nueva_ver'],
        ['POST', '/llamadas', 'llamada_crear'],
        ['GET', '/tareas/{id}', 'tarea_ver'],
        ['POST', '/tareas/{id}', 'tarea_guardar'],
        ['POST', '/tareas/{id}/estado', 'tarea_estado'],
        ['POST', '/tareas/{id}/borrar', 'tarea_borrar'],
        ['POST', '/tareas/{id}/mover', 'tarea_mover'],
        ['POST', '/tareas/{id}/subtareas', 'subtarea_crear'],
        ['POST', '/tareas/{id}/hijas', 'hija_crear'],
        ['POST', '/tareas/{id}/checklists', 'checklist_crear'],
        ['POST', '/checklists/{id}', 'checklist_guardar'],
        ['POST', '/checklists/{id}/borrar', 'checklist_borrar'],
        ['POST', '/tareas/{id}/comentarios', 'comentario_tarea_crear'],
        ['POST', '/proyectos/{id}/comentarios', 'comentario_proyecto_crear'],
        ['POST', '/proyectos/{id}/estados', 'estado_propio_crear'],
        ['POST', '/estados-tarea/{id}', 'estado_propio_guardar'],
        ['POST', '/estados-tarea/{id}/borrar', 'estado_propio_borrar'],
        ['POST', '/estados-tarea/{id}/mover', 'estado_propio_mover'],
        ['POST', '/proyectos/{id}/coste', 'proyecto_coste_guardar'],
        ['POST', '/proyectos/{id}/pausa', 'proyecto_pausar'],
        ['POST', '/proyectos/{id}/reanudar', 'proyecto_reanudar'],
        ['POST', '/proyecto-servicios/{id}/pausa', 'proyecto_servicio_pausar'],
        ['POST', '/proyecto-servicios/{id}/reanudar', 'proyecto_servicio_reanudar'],
        ['POST', '/proyectos/{id}/gastos', 'gasto_crear'],
        ['POST', '/gastos/{id}', 'gasto_guardar'],
        ['POST', '/gastos/{id}/borrar', 'gasto_borrar'],
        ['POST', '/comentarios/{id}', 'comentario_guardar'],
        ['POST', '/comentarios/{id}/borrar', 'comentario_borrar'],
        ['POST', '/subtareas/{id}', 'subtarea_guardar'],
        ['POST', '/subtareas/{id}/marcar', 'subtarea_marcar'],
        ['POST', '/subtareas/{id}/borrar', 'subtarea_borrar'],
        ['POST', '/subtareas/{id}/mover', 'subtarea_mover'],
        ['POST', '/tareas/{id}/dia', 'tarea_dia'],
        ['POST', '/jornada/finalizar', 'jornada_finalizar'],
        ['POST', '/jornada/reanudar', 'jornada_reanudar'],
        ['POST', '/tareas/{id}/registros', 'registro_crear'],
        ['POST', '/registros/{id}/borrar', 'registro_borrar'],
        ['GET', '/calendario', 'calendario_ver'],
        ['GET', '/kanban', 'kanban_ver'],
        ['GET', '/gantt', 'gantt_ver'],
        ['POST', '/proyectos/{id}/fechas', 'proyecto_fechas'],
        ['POST', '/conexiones/google', 'calendario_crear'],
        ['POST', '/conexiones/google/sincronizar', 'gcal_sincronizar_ahora'],
        ['POST', '/calendarios/{id}', 'calendario_guardar'],
        ['POST', '/calendarios/{id}/borrar', 'calendario_borrar'],
        ['POST', '/calendarios/{id}/mover', 'calendario_mover'],

        ['GET', '/presupuestos', 'presupuestos_ver'],
        ['GET', '/presupuestos/nuevo', 'presupuesto_nuevo_ver'],
        ['POST', '/presupuestos', 'presupuesto_crear'],
        ['GET', '/presupuestos/{id}', 'presupuesto_ver'],
        ['GET', '/presupuestos/{id}/panel', 'presupuesto_panel'],
        ['POST', '/presupuestos/{id}', 'presupuesto_guardar'],
        ['GET', '/presupuestos/{id}/pdf', 'presupuesto_pdf'],
        ['POST', '/presupuestos/{id}/guardar-pdf', 'presupuesto_guardar_pdf'],
        ['POST', '/presupuestos/{id}/estado', 'presupuesto_estado'],
        ['GET', '/presupuestos/{id}/aceptar', 'presupuesto_aceptar_ver'],
        ['GET', '/presupuestos/{id}/al-proyecto', 'presupuesto_al_proyecto_ver'],
        ['POST', '/presupuestos/{id}/al-proyecto', 'presupuesto_al_proyecto'],
        ['POST', '/presupuestos/{id}/aceptar', 'presupuesto_aceptar'],
        ['POST', '/presupuestos/{id}/duplicar', 'presupuesto_duplicar'],
        ['POST', '/presupuestos/{id}/borrar', 'presupuesto_borrar'],

        ['GET', '/propuestas', 'propuestas_ver'],
        ['GET', '/propuestas/nueva', 'propuesta_nueva_ver'],
        ['POST', '/propuestas', 'propuesta_crear'],
        ['GET', '/propuestas/{id}', 'propuesta_ver'],
        ['GET', '/propuestas/{id}/panel', 'propuesta_panel'],
        ['POST', '/propuestas/{id}', 'propuesta_guardar'],
        ['GET', '/propuestas/{id}/pdf', 'propuesta_pdf'],
        ['POST', '/propuestas/{id}/guardar-pdf', 'propuesta_guardar_pdf'],
        ['POST', '/propuestas/{id}/estado', 'propuesta_estado'],
        ['POST', '/propuestas/{id}/duplicar', 'propuesta_duplicar'],
        ['POST', '/propuestas/{id}/borrar', 'propuesta_borrar'],
        ['POST', '/propuestas/{id}/paginas', 'pagina_crear'],
        ['GET', '/paginas/{id}', 'pagina_ver'],
        ['POST', '/paginas/{id}', 'pagina_guardar'],
        ['GET', '/paginas/{id}/pdf', 'pagina_pdf'],
        ['POST', '/paginas/{id}/duplicar', 'pagina_duplicar'],
        ['POST', '/paginas/{id}/borrar', 'pagina_borrar'],
        ['POST', '/paginas/{id}/mover', 'pagina_mover'],
        ['POST', '/paginas/{id}/imagenes', 'pagina_imagen_subir'],
        ['GET', '/propuesta-imagenes/{id}', 'propuesta_imagen_ver'],
        ['POST', '/propuestas/{id}/condiciones', 'propuesta_condicion_crear'],
        ['POST', '/propuesta-condiciones/{id}', 'propuesta_condicion_guardar'],
        ['POST', '/propuesta-condiciones/{id}/borrar', 'propuesta_condicion_borrar'],
        ['POST', '/propuesta-condiciones/{id}/mover', 'propuesta_condicion_mover'],
        ['POST', '/propuestas/{id}/condiciones/recargar', 'propuesta_condiciones_recargar'],

        ['GET', '/plantillas', 'plantillas_ver'],
        ['POST', '/plantillas', 'plantilla_crear'],
        ['GET', '/plantillas/{id}', 'plantilla_ver'],
        ['POST', '/plantillas/{id}', 'plantilla_guardar'],
        ['GET', '/plantillas/{id}/ejemplo', 'plantilla_ejemplo'],
        ['GET', '/plantillas/{id}/fondo', 'plantilla_fondo_ver'],
        ['POST', '/plantillas/{id}/fondo', 'plantilla_fondo_subir'],
        ['POST', '/plantillas/{id}/fondo/borrar', 'plantilla_fondo_borrar'],
        ['POST', '/plantillas/{id}/duplicar', 'plantilla_duplicar'],
        ['POST', '/plantillas/{id}/borrar', 'plantilla_borrar'],
        ['POST', '/plantillas/{id}/condiciones', 'condicion_crear'],
        ['GET', '/plantillas/{id}/diseno', 'diseno_ver'],
        ['POST', '/plantillas/{id}/diseno', 'diseno_guardar'],
        ['GET', '/plantillas/{id}/diseno/pdf', 'diseno_pdf'],
        ['POST', '/plantillas/{id}/diseno/restablecer', 'diseno_restablecer'],
        ['POST', '/plantillas/{id}/diseno/copiar', 'diseno_copiar'],
        ['POST', '/plantillas/{id}/diseno/variante', 'diseno_variante_nueva'],
        ['POST', '/plantillas/{id}/imagenes', 'plantilla_imagen_subir'],
        ['GET', '/plantilla-imagenes/{id}', 'plantilla_imagen_ver'],
        ['POST', '/plantilla-imagenes/{id}/borrar', 'plantilla_imagen_borrar'],
        ['GET', '/fuentes.css', 'fuentes_css'],
        ['GET', '/fuentes/serie', 'fuente_serie_ver'],
        ['GET', '/fuentes/{id}', 'fuente_archivo_ver'],
        ['POST', '/condiciones/{id}', 'condicion_guardar'],
        ['POST', '/condiciones/{id}/borrar', 'condicion_borrar'],
        ['POST', '/condiciones/{id}/mover', 'condicion_mover'],
        ['POST', '/fuentes', 'fuente_subir'],
        ['POST', '/fuentes/{id}/borrar', 'fuente_borrar'],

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

        ['GET', '/formularios', 'formularios_ver'],
        ['POST', '/formularios', 'formulario_crear'],
        ['POST', '/formularios/{id}', 'formulario_guardar'],
        ['POST', '/formularios/{id}/borrar', 'formulario_borrar'],
        ['POST', '/formularios/{id}/mover', 'formulario_mover'],
        ['POST', '/proyectos/{id}/formularios', 'proyecto_formulario_anadir'],
        ['POST', '/proyecto-formularios/{id}', 'proyecto_formulario_guardar'],
        ['POST', '/proyecto-formularios/{id}/estado', 'proyecto_formulario_estado'],
        ['POST', '/proyecto-formularios/{id}/respuesta', 'proyecto_formulario_respuesta'],
        ['POST', '/proyecto-formularios/{id}/quitar', 'proyecto_formulario_quitar'],
        ['POST', '/proyecto-formularios/{id}/mover', 'proyecto_formulario_mover'],
        ['GET', '/tipos-tarea', 'tipos_tarea_ver'],
        ['POST', '/tipos-tarea', 'tipo_tarea_crear'],
        ['POST', '/tipos-tarea/{id}', 'tipo_tarea_guardar'],
        ['POST', '/tipos-tarea/{id}/borrar', 'tipo_tarea_borrar'],
        ['POST', '/tipos-tarea/{id}/mover', 'tipo_tarea_mover'],

        ['GET', '/servicios', 'servicios_ver'],
        ['POST', '/servicios', 'servicio_crear'],
        ['GET', '/servicios/{id}', 'servicio_ver'],
        ['GET', '/servicios/{id}/panel', 'servicio_panel'],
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
                generar_recurrencias_si_se_puede();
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
        // Falta una tabla o una columna y hay migraciones sin aplicar: es que no se ha actualizado la base de datos.
        if ($t instanceof PDOException && in_array((string) $t->getCode(), ['42S02', '42S22'], true)) {
            try {
                if (migraciones_pendientes()) {
                    $mensaje = 'Falta actualizar la base de datos. Ve a Ajustes → Mantenimiento y pulsa el botón para actualizarla.';
                }
            } catch (Throwable) {
                // Si ni siquiera se puede mirar, se queda el mensaje general.
            }
        }
        vista('error', ['titulo' => 'Error', 'mensaje' => $mensaje], 'layout_simple');
    }
}

function generar_recurrencias_si_se_puede(): void
{
    try {
        generar_recurrencias();
    } catch (PDOException $e) {
        // Si falta la tabla (base de datos sin actualizar), Ajustes > Mantenimiento lo avisa.
        error_log('Recurrencias: ' . $e->getMessage());
    }
}
