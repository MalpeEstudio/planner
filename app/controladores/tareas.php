<?php
declare(strict_types=1);

function tarea(int $id): array
{
    return fila('SELECT t.*, tt.nombre AS tipo_nombre, tt.icono AS tipo_icono, tt.paso_min, tt.clave AS tipo_clave,
                        p.nombre AS proyecto_nombre, p.cliente_id, c.nombre_comercial AS cliente_nombre,
                        ps.nombre AS servicio_nombre, r.nombre AS recurrencia_nombre
                 FROM tareas t
                 JOIN tipos_tarea tt ON tt.id = t.tipo_tarea_id
                 JOIN proyectos p ON p.id = t.proyecto_id
                 LEFT JOIN clientes c ON c.id = p.cliente_id
                 LEFT JOIN proyecto_servicios ps ON ps.id = t.proyecto_servicio_id
                 LEFT JOIN recurrencias r ON r.id = t.recurrencia_id
                 WHERE t.id = ?', [$id]) ?? no_encontrado('Esta tarea no existe.');
}

/** Corta el paso si la tarea está hecha: una tarea hecha no se edita. */
function exigir_editable(array $t): void
{
    if (!tarea_editable($t)) {
        aviso('La tarea está hecha y no se puede editar. Reábrela si necesitas cambiarla.', 'error');
        redirigir('/tareas/' . $t['id']);
    }
}

/** Proyectos a los que se puede añadir una tarea (activos y el propio). */
function opciones_proyectos_abiertos(): array
{
    $filas = filas("SELECT p.id, p.nombre, c.nombre_comercial AS cliente FROM proyectos p LEFT JOIN clientes c ON c.id = p.cliente_id
                    WHERE p.estado NOT IN ('terminado', 'presupuesto_rechazado') ORDER BY c.nombre_comercial IS NULL, c.nombre_comercial, p.nombre");
    $o = [];
    foreach ($filas as $f) {
        $o[$f['id']] = ($f['cliente'] ? $f['cliente'] . ' · ' : '') . $f['nombre'];
    }
    return $o;
}

function volver_tarea(array $t): string
{
    $v = entrada('volver');
    // Solo rutas internas conocidas.
    if (preg_match('#^/(proyectos/\d+|tareas/\d+|)(\#[a-z0-9-]+)?$#', $v)) {
        return $v;
    }
    return '/tareas/' . $t['id'];
}

/* ---------- Nueva tarea y nueva llamada (botones de la barra inferior) ---------- */

function tarea_nueva_ver(): void
{
    $proyectos = opciones_proyectos_abiertos();
    vista('tareas/nueva', [
        'titulo' => 'Nueva tarea',
        'seccion' => 'hoy',
        'proyectos' => $proyectos,
        'proyecto' => (int) ($_GET['proyecto'] ?? 0),
        'tipos' => filas('SELECT * FROM tipos_tarea ORDER BY orden, id'),
        'servicios' => [],
        'errores' => errores_formulario(),
    ]);
}

function datos_tarea(?array $actual = null): array
{
    $errores = [];
    $nombre = mb_substr(entrada('nombre'), 0, 190);
    if ($nombre === '') {
        $errores['nombre'] = 'Pon un nombre a la tarea.';
    }
    $tipo = fila('SELECT * FROM tipos_tarea WHERE id = ?', [entrada_int('tipo_tarea_id')]);
    if (!$tipo) {
        $errores['tipo_tarea_id'] = 'Elige el tipo.';
    }
    $minutos = leer_horas(entrada('horas', '0'));
    if ($minutos === null) {
        $errores['horas'] = 'Escribe las horas como 1,5, 1:30 o 90 min.';
    }
    $prioridad = entrada('prioridad');
    $fecha = entrada('fecha');
    $hora = entrada('hora');
    if ($fecha !== '' && !DateTimeImmutable::createFromFormat('!Y-m-d', $fecha)) {
        $errores['fecha'] = 'Fecha no válida.';
    }
    if ($hora !== '' && !preg_match('/^([01]?\d|2[0-3]):[0-5]\d$/', $hora)) {
        $errores['hora'] = 'Hora no válida.';
    }
    $paso = (int) ($tipo['paso_min'] ?? 15);
    return [[
        'nombre' => $nombre,
        'tipo_tarea_id' => (int) ($tipo['id'] ?? 0),
        // Se redondea hacia arriba al paso del tipo (15 o 5 min).
        'minutos_estimados' => $minutos ? redondear_arriba($minutos, $paso) : 0,
        'prioridad' => isset(PRIORIDADES[$prioridad]) ? $prioridad : 'normal',
        'fecha' => $fecha !== '' ? $fecha : null,
        'hora' => $hora !== '' ? $hora : null,
        'notas' => entrada('notas') ?: null,
    ], $errores];
}

function tarea_crear(): void
{
    $proyecto = entrada_int('proyecto_id');
    if (!valor('SELECT id FROM proyectos WHERE id = ?', [$proyecto])) {
        recordar_formulario(['proyecto_id' => 'Elige el proyecto.']);
        redirigir('/tareas/nueva');
    }
    [$datos, $errores] = datos_tarea();
    if ($errores) {
        recordar_formulario($errores);
        redirigir(entrada('volver') === 'proyecto' ? '/proyectos/' . $proyecto . '#nueva-tarea' : '/tareas/nueva?proyecto=' . $proyecto);
    }
    $ps = entrada_int('proyecto_servicio_id');
    $id = insertar('tareas', $datos + [
        'proyecto_id' => $proyecto,
        'proyecto_servicio_id' => $ps && valor('SELECT id FROM proyecto_servicios WHERE id = ? AND proyecto_id = ?', [$ps, $proyecto]) ? $ps : null,
        'orden' => (int) valor('SELECT COALESCE(MAX(orden), 0) + 1 FROM tareas WHERE proyecto_id = ?', [$proyecto]),
        'creada' => date('Y-m-d H:i:s'),
    ]);
    aviso('Tarea creada.');
    redirigir(entrada('volver') === 'proyecto' ? '/proyectos/' . $proyecto . '#tareas' : '/tareas/' . $id);
}

function llamada_nueva_ver(): void
{
    vista('tareas/llamada', [
        'titulo' => 'Nueva llamada',
        'seccion' => 'hoy',
        'proyectos' => opciones_proyectos_abiertos(),
        'proyecto' => (int) ($_GET['proyecto'] ?? 0),
        'errores' => errores_formulario(),
    ]);
}

/**
 * Llamada corta: se apunta como subtarea de 5 min (o lo que se indique) dentro de
 * la tarea «Llamadas» del proyecto. Una llamada larga se crea como tarea normal de tipo Llamada.
 */
function llamada_crear(): void
{
    $proyecto = entrada_int('proyecto_id');
    $texto = mb_substr(entrada('texto'), 0, 255);
    $minutos = leer_horas(entrada('minutos') . ' min') ?? 5;
    $errores = [];
    if (!valor('SELECT id FROM proyectos WHERE id = ?', [$proyecto])) {
        $errores['proyecto_id'] = 'Elige el proyecto.';
    }
    if ($texto === '') {
        $errores['texto'] = 'Escribe con quién o para qué.';
    }
    if ($errores) {
        recordar_formulario($errores);
        redirigir('/llamadas/nueva');
    }
    $minutos = redondear_arriba(max(5, $minutos), 5);
    $hecha = entrada('hecha') === '1';
    if ($minutos <= 10) {
        $tareaId = tarea_llamadas($proyecto);
        insertar('subtareas', ['tarea_id' => $tareaId, 'texto' => $texto, 'minutos' => $minutos, 'hecha' => $hecha ? 1 : 0,
            'orden' => siguiente_orden('subtareas', 'tarea_id', $tareaId)]);
        recalcular_llamadas($tareaId);
        aviso('Llamada apuntada en «Llamadas».');
    } else {
        $tareaId = insertar('tareas', [
            'proyecto_id' => $proyecto, 'nombre' => 'Llamada: ' . $texto,
            'tipo_tarea_id' => (int) (valor("SELECT id FROM tipos_tarea WHERE clave = 'llamada'") ?: valor('SELECT id FROM tipos_tarea ORDER BY orden LIMIT 1')),
            'minutos_estimados' => $minutos, 'estado' => $hecha ? 'hecha' : 'por_hacer', 'hecha_en' => $hecha ? date('Y-m-d H:i:s') : null,
            'fecha' => leer_fecha('fecha'), 'hora' => preg_match('/^\d{1,2}:\d{2}$/', entrada('hora')) ? entrada('hora') : null,
            'orden' => (int) valor('SELECT COALESCE(MAX(orden), 0) + 1 FROM tareas WHERE proyecto_id = ?', [$proyecto]),
            'creada' => date('Y-m-d H:i:s'),
        ]);
        aviso('Llamada creada como tarea.');
    }
    redirigir('/tareas/' . $tareaId);
}

/* ---------- Ficha de tarea ---------- */

function tarea_ver(int $id): void
{
    $t = tarea($id);
    vista('tareas/ficha', [
        'titulo' => $t['nombre'],
        'seccion' => 'proyectos',
        't' => $t,
        'subtareas' => filas('SELECT * FROM subtareas WHERE tarea_id = ? ORDER BY orden, id', [$id]),
        'tipos' => filas('SELECT * FROM tipos_tarea ORDER BY orden, id'),
        'servicios' => array_column(filas('SELECT id, nombre FROM proyecto_servicios WHERE proyecto_id = ? ORDER BY orden', [$t['proyecto_id']]), 'nombre', 'id'),
        'errores' => errores_formulario(),
    ]);
}

function tarea_guardar(int $id): void
{
    $t = tarea($id);
    exigir_editable($t);
    [$datos, $errores] = datos_tarea($t);
    if ($errores) {
        recordar_formulario($errores);
        aviso('Revisa los campos marcados.', 'error');
        redirigir('/tareas/' . $id);
    }
    if ((int) $t['es_llamadas'] === 1) {
        // En «Llamadas» las horas son la suma de sus llamadas.
        unset($datos['minutos_estimados']);
    }
    $ps = entrada_int('proyecto_servicio_id');
    $datos['proyecto_servicio_id'] = $ps && valor('SELECT id FROM proyecto_servicios WHERE id = ? AND proyecto_id = ?', [$ps, $t['proyecto_id']]) ? $ps : null;
    actualizar('tareas', $id, $datos + ['actualizada' => date('Y-m-d H:i:s')]);
    $fechaCambiada = ($t['fecha'] ?? null) !== $datos['fecha'];
    aviso($fechaCambiada ? 'Tarea guardada. Has cambiado su fecha.' : 'Tarea guardada.');
    redirigir('/tareas/' . $id);
}

/**
 * Cambia el estado: por_hacer, en_curso o hecha. Al pasar a «En curso» el cronómetro
 * arrancará solo (fase 3). Solo puede haber una tarea en curso: las demás vuelven a «Por hacer».
 */
function tarea_estado(int $id): void
{
    $t = tarea($id);
    $estado = entrada('estado');
    if (!isset(ESTADOS_TAREA[$estado])) {
        aviso('Estado no válido.', 'error');
        redirigir(volver_tarea($t));
    }
    transaccion(function () use ($id, $estado) {
        if ($estado === 'en_curso') {
            consulta("UPDATE tareas SET estado = 'por_hacer' WHERE estado = 'en_curso' AND id <> ?", [$id]);
        }
        actualizar('tareas', $id, [
            'estado' => $estado,
            'hecha_en' => $estado === 'hecha' ? date('Y-m-d H:i:s') : null,
            'actualizada' => date('Y-m-d H:i:s'),
        ]);
    });
    if ($t['estado'] === 'hecha' && $estado !== 'hecha') {
        // Reabrir: la única forma de editar una tarea hecha.
        aviso('Tarea reabierta.');
        redirigir(volver_tarea($t));
    }
    $mensajes = ['por_hacer' => 'Tarea pendiente.', 'en_curso' => 'Tarea en curso.', 'hecha' => '¡Tarea hecha!'];
    aviso($mensajes[$estado], $estado === 'hecha' ? 'celebrar' : 'ok');
    redirigir(volver_tarea($t));
}

function tarea_borrar(int $id): void
{
    $t = tarea($id);
    consulta('DELETE FROM tareas WHERE id = ?', [$id]);
    aviso('Tarea «' . $t['nombre'] . '» borrada.');
    redirigir('/proyectos/' . $t['proyecto_id'] . '#tareas');
}

function tarea_mover(int $id): void
{
    $t = tarea($id);
    mover_orden('tareas', $id, entrada('direccion'), 'proyecto_id', (int) $t['proyecto_id']);
    redirigir('/proyectos/' . $t['proyecto_id'] . '#tarea-' . $id);
}

/* ---------- Subtareas ---------- */

function subtarea(int $id): array
{
    $s = fila('SELECT * FROM subtareas WHERE id = ?', [$id]) ?? no_encontrado();
    $s['tarea'] = tarea((int) $s['tarea_id']);
    return $s;
}

function subtarea_crear(int $tareaId): void
{
    $t = tarea($tareaId);
    exigir_editable($t);
    $lineas = array_filter(array_map('trim', preg_split('/\R/u', entrada('texto'))), fn ($l) => $l !== '');
    $minutos = (int) $t['es_llamadas'] === 1 ? redondear_arriba(max(5, leer_horas(entrada('minutos', '5') . ' min') ?? 5), 5) : null;
    foreach ($lineas as $l) {
        insertar('subtareas', [
            'tarea_id' => $tareaId, 'texto' => mb_substr(trim(str_replace('✱', '', $l)), 0, 255),
            'genera_documento' => str_contains($l, '✱') ? 1 : 0, 'minutos' => $minutos,
            'orden' => siguiente_orden('subtareas', 'tarea_id', $tareaId),
        ]);
    }
    recalcular_llamadas($tareaId);
    aviso($lineas ? 'Subtarea añadida.' : 'Escribe el texto de la subtarea.', $lineas ? 'ok' : 'error');
    redirigir('/tareas/' . $tareaId . '#subtareas');
}

/** Marcar o desmarcar una subtarea. */
function subtarea_marcar(int $id): void
{
    $s = subtarea($id);
    exigir_editable($s['tarea']);
    consulta('UPDATE subtareas SET hecha = 1 - hecha WHERE id = ?', [$id]);
    $v = entrada('volver');
    redirigir(preg_match('#^/(proyectos|tareas)/\d+(\#[a-z0-9-]+)?$#', $v) ? $v : '/tareas/' . $s['tarea_id'] . '#subtareas');
}

function subtarea_guardar(int $id): void
{
    $s = subtarea($id);
    exigir_editable($s['tarea']);
    $texto = mb_substr(entrada('texto'), 0, 255);
    if ($texto === '') {
        aviso('La subtarea no puede quedar vacía. Para quitarla, bórrala.', 'error');
        redirigir('/tareas/' . $s['tarea_id'] . '#subtareas');
    }
    $cambios = ['texto' => $texto];
    if ($s['minutos'] !== null) {
        $cambios['minutos'] = redondear_arriba(max(5, leer_horas(entrada('minutos', '5') . ' min') ?? 5), 5);
    }
    actualizar('subtareas', $id, $cambios);
    recalcular_llamadas((int) $s['tarea_id']);
    aviso('Subtarea guardada.');
    redirigir('/tareas/' . $s['tarea_id'] . '#subtareas');
}

function subtarea_borrar(int $id): void
{
    $s = subtarea($id);
    exigir_editable($s['tarea']);
    consulta('DELETE FROM subtareas WHERE id = ?', [$id]);
    recalcular_llamadas((int) $s['tarea_id']);
    aviso('Subtarea borrada.');
    redirigir('/tareas/' . $s['tarea_id'] . '#subtareas');
}

function subtarea_mover(int $id): void
{
    $s = subtarea($id);
    exigir_editable($s['tarea']);
    mover_orden('subtareas', $id, entrada('direccion'), 'tarea_id', (int) $s['tarea_id']);
    redirigir('/tareas/' . $s['tarea_id'] . '#subtareas');
}
