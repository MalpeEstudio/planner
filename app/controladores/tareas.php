<?php
declare(strict_types=1);

function tarea(int $id): array
{
    return fila('SELECT t.*, tt.nombre AS tipo_nombre, tt.icono AS tipo_icono, tt.paso_min, tt.clave AS tipo_clave,
                        p.nombre AS proyecto_nombre, p.cliente_id, p.fecha_entrega AS proyecto_entrega, p.estado AS proyecto_estado, c.nombre_comercial AS cliente_nombre,
                        ps.nombre AS servicio_nombre, r.nombre AS recurrencia_nombre, m.nombre AS padre_nombre,
                        pe.nombre AS estado_nombre, pe.color AS estado_color,
                        ps.pausa_motivo AS servicio_pausa, ps.pausa_desde AS servicio_pausa_desde, ps.pausa_nota AS servicio_pausa_nota,
                        p.pausa_motivo, p.pausa_desde, p.pausa_nota, p.entrega_fija, p.estado_cambiado
                 FROM tareas t
                 LEFT JOIN tareas m ON m.id = t.padre_id
                 LEFT JOIN proyecto_estados pe ON pe.id = t.estado_id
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

/**
 * Id del proyecto interno «Malpe (tareas propias)», donde van las tareas sin proyecto.
 * Si no existe (por ejemplo, porque se borró), se crea en ese momento.
 */
function proyecto_propio_id(): int
{
    $id = (int) valor("SELECT p.id FROM proyectos p JOIN tipos_proyecto tp ON tp.id = p.tipo_proyecto_id
        WHERE tp.clave = 'propio' AND p.estado NOT IN ('terminado', 'presupuesto_rechazado') ORDER BY p.id LIMIT 1");
    if ($id) {
        return $id;
    }
    $tipo = (int) valor("SELECT id FROM tipos_proyecto WHERE clave = 'propio'")
        ?: (int) valor('SELECT id FROM tipos_proyecto ORDER BY orden, id LIMIT 1');
    return insertar('proyectos', ['nombre' => 'Malpe (tareas propias)', 'tipo_proyecto_id' => $tipo, 'estado' => 'en_curso', 'creado' => date('Y-m-d H:i:s')]);
}

/** Proyecto elegido en el formulario; sin proyecto, el interno de tareas propias. 0 si el elegido no existe. */
function proyecto_de_entrada(): int
{
    $proyecto = entrada_int('proyecto_id');
    if ($proyecto === 0) {
        return proyecto_propio_id();
    }
    return (int) valor('SELECT id FROM proyectos WHERE id = ?', [$proyecto]);
}

function volver_tarea(array $t): string
{
    return ruta_volver('/tareas/' . $t['id']);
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
    $minutos = (entrada('horas') === '' ? 0 : leer_horas(entrada('horas')));
    if ($minutos === null) {
        $errores['horas'] = 'Escribe las horas como 1,5, 1:30 o 90 min.';
    }
    $fecha = entrada('fecha');
    $hora = entrada('hora');
    if ($fecha !== '' && !DateTimeImmutable::createFromFormat('!Y-m-d', $fecha)) {
        $errores['fecha'] = 'Fecha no válida.';
    }
    if ($hora !== '' && !preg_match('/^([01]?\d|2[0-3]):[0-5]\d$/', $hora)) {
        $errores['hora'] = 'Hora no válida.';
    }
    $inicio = entrada('fecha_inicio');
    if ($inicio !== '' && !DateTimeImmutable::createFromFormat('!Y-m-d', $inicio)) {
        $errores['fecha_inicio'] = 'Fecha no válida.';
    } elseif ($inicio !== '' && $fecha !== '' && $fecha < $inicio) {
        $errores['fecha_inicio'] = 'No puede empezar después de su fecha.';
    }
    $etiquetas = etiquetas_de_post();
    if ($etiquetas['fecha_fija'] && $fecha === '') {
        $errores['fecha'] = 'Una tarea con «Fecha fija» necesita fecha.';
    }
    $paso = (int) ($tipo['paso_min'] ?? 15);
    return [[
        'nombre' => $nombre,
        'tipo_tarea_id' => (int) ($tipo['id'] ?? 0),
        // Se redondea hacia arriba al paso del tipo (15 o 5 min).
        'minutos_estimados' => $minutos ? redondear_arriba($minutos, $paso) : 0,
        'fecha' => $fecha !== '' ? $fecha : null,
        'fecha_inicio' => $inicio !== '' ? $inicio : null,
        'hora' => $hora !== '' ? $hora : null,
        'notas' => entrada('notas') ?: null,
    ] + $etiquetas, $errores];
}

function tarea_crear(): void
{
    $proyecto = proyecto_de_entrada();
    if (!$proyecto) {
        recordar_formulario(['proyecto_id' => 'Ese proyecto ya no existe. Elige otro o déjalo sin proyecto.']);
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
    $proyecto = proyecto_de_entrada();
    $texto = mb_substr(entrada('texto'), 0, 255);
    $minutos = leer_horas(entrada('minutos') . ' min') ?? 5;
    $errores = [];
    if (!$proyecto) {
        $errores['proyecto_id'] = 'Ese proyecto ya no existe. Elige otro o déjalo sin proyecto.';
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
        $sid = anadir_elemento_checklist($tareaId, $texto, 0, $minutos);
        if ($hecha) {
            consulta('UPDATE subtareas SET hecha = 1 WHERE id = ?', [$sid]);
        }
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
    if (!$t['estado_nombre'] && ($primero = primer_estado_de_bloque((int) $t['proyecto_id'], $t['estado']))) {
        $e = fila('SELECT nombre, color FROM proyecto_estados WHERE id = ?', [$primero]);
        $t['estado_nombre'] = $e['nombre'];
        $t['estado_color'] = $e['color'];
    }
    vista('tareas/ficha', [
        'titulo' => $t['nombre'],
        'seccion' => 'proyectos',
        't' => $t,
        'estadosPropios' => estados_proyecto((int) $t['proyecto_id']),
        'checklists' => checklists_de_tarea($id),
        'hijas' => hijas_de_tarea($id),
        'comentarios' => comentarios($id),
        'tipos' => filas('SELECT * FROM tipos_tarea ORDER BY orden, id'),
        'servicios' => array_column(filas('SELECT id, nombre FROM proyecto_servicios WHERE proyecto_id = ? ORDER BY orden', [$t['proyecto_id']]), 'nombre', 'id'),
        'registros' => filas('SELECT * FROM registros_tiempo WHERE tarea_id = ? ORDER BY inicio DESC', [$id]),
        'segundos' => segundos_reales($id),
        'plan' => plan()['tareas'][$id] ?? null,
        'sinHueco' => in_array($id, plan()['sin_hueco'], true),
        'pausada' => pausa_de_tarea($t),
        'semaforo' => !(ESTADOS_PROYECTO[$t['proyecto_estado']]['semaforo'] ?? false) || semaforo_en_pausa(['pausa_motivo' => $t['pausa_motivo'], 'estado' => $t['proyecto_estado'], 'entrega_fija' => $t['entrega_fija']], $t['servicio_pausa'])
            ? null : semaforo_tarea($t, $t['proyecto_entrega'], restante_tarea($id)),
        'errores' => errores_formulario(),
    ]);
}

function tarea_guardar(int $id): void
{
    $t = tarea($id);
    exigir_editable($t);
    [$datos, $errores] = datos_tarea($t);
    if (!$errores && !empty($t['recurrencia_id']) && $datos['fecha'] && valor('SELECT id FROM tareas WHERE recurrencia_id = ? AND fecha = ? AND id <> ?', [$t['recurrencia_id'], $datos['fecha'], $id])) {
        $errores['fecha'] = 'Ese día ya tiene su propia «' . $t['nombre'] . '» (se repite). Elige otro día.';
    }
    if ($errores) {
        recordar_formulario($errores);
        aviso('Revisa los campos marcados.', 'error');
        redirigir('/tareas/' . $id);
    }
    $esMadre = (bool) valor('SELECT COUNT(*) FROM tareas WHERE padre_id = ?', [$id]);
    if ((int) $t['es_llamadas'] === 1 || $esMadre) {
        // En «Llamadas» las horas son la suma de sus llamadas; en una madre, la de sus subtareas.
        unset($datos['minutos_estimados']);
    }
    if ($t['padre_id']) {
        // Una subtarea va siempre en el servicio de su madre.
        $datos['proyecto_servicio_id'] = valor('SELECT proyecto_servicio_id FROM tareas WHERE id = ?', [$t['padre_id']]);
    } else {
        $ps = entrada_int('proyecto_servicio_id');
        $datos['proyecto_servicio_id'] = $ps && valor('SELECT id FROM proyecto_servicios WHERE id = ? AND proyecto_id = ?', [$ps, $t['proyecto_id']]) ? $ps : null;
    }
    actualizar('tareas', $id, $datos + ['actualizada' => date('Y-m-d H:i:s')]);
    if ($esMadre) {
        consulta('UPDATE tareas SET proyecto_servicio_id = ? WHERE padre_id = ?', [$datos['proyecto_servicio_id'], $id]);
    }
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
    // Estado propio del proyecto (fase 6): su bloque decide el reparto y el cronómetro.
    $estadoId = null;
    // Un estado propio llega como «e12» (desde los desplegables de estado).
    $pedido = preg_match('/^e(\d+)$/', $estado, $m) ? (int) $m[1] : entrada_int('estado_id');
    if ($pedido) {
        $estado = '';
        $propio = fila('SELECT * FROM proyecto_estados WHERE id = ? AND proyecto_id = ?', [$pedido, $t['proyecto_id']]);
        if ($propio) {
            $estadoId = (int) $propio['id'];
            $estado = $propio['bloque'];
        }
    }
    if (!isset(ESTADOS_TAREA[$estado])) {
        aviso('Estado no válido.', 'error');
        redirigir(volver_tarea($t));
    }
    if ($estado === 'en_curso' && ($pausa = pausa_de_tarea($t))) {
        aviso('No se puede empezar: ' . $pausa['ambito'] . ' está en pausa (' . texto_pausa($pausa) . '). Reanúdalo primero.', 'error');
        redirigir(volver_tarea($t));
    }
    // Con los botones de siempre (Empezar, Pausar, Hecha) la tarea va al primer estado propio del bloque.
    $estadoId ??= ($t['estado'] === $estado && $t['estado_id'] && (int) valor('SELECT COUNT(*) FROM proyecto_estados WHERE id = ? AND bloque = ?', [$t['estado_id'], $estado]))
        ? (int) $t['estado_id'] : primer_estado_de_bloque((int) $t['proyecto_id'], $estado);
    if ($estado === $t['estado']) {
        // Mismo bloque (p. ej. de «Diseñando» a «Revisión interna»): solo cambia el nombre; el cronómetro sigue como estaba.
        actualizar('tareas', $id, ['estado_id' => $estadoId, 'actualizada' => date('Y-m-d H:i:s')]);
        aviso('Estado: ' . ($estadoId ? valor('SELECT nombre FROM proyecto_estados WHERE id = ?', [$estadoId]) : ESTADOS_TAREA[$estado]) . '.');
        redirigir(volver_tarea($t));
    }
    transaccion(function () use ($id, $estado, $estadoId) {
        // El cronómetro sigue al estado: En curso lo arranca; cualquier otro lo para.
        if ($estado === 'en_curso') {
            if (jornada_finalizada(date('Y-m-d'))) {
                guardar_ajuste('jornada_finalizada', ''); // Empezar una tarea reabre la jornada.
            }
            parar_tareas_en_curso('id <> ?', [$id]);
            empezar_cronometro($id);
        } else {
            consulta('UPDATE registros_tiempo SET fin = GREATEST(inicio, NOW()) WHERE fin IS NULL AND tarea_id = ?', [$id]);
        }
        actualizar('tareas', $id, [
            'estado' => $estado,
            'estado_id' => $estadoId,
            'hecha_en' => $estado === 'hecha' ? date('Y-m-d H:i:s') : null,
            'actualizada' => date('Y-m-d H:i:s'),
        ]);
    });
    if ($t['estado'] === 'hecha' && $estado !== 'hecha') {
        // Reabrir: la única forma de editar una tarea hecha.
        aviso('Tarea reabierta.');
        redirigir(volver_tarea($t));
    }
    $mensajes = ['por_hacer' => 'Tarea parada. El cronómetro se ha detenido.', 'en_curso' => 'Tarea en curso. El cronómetro está en marcha.', 'hecha' => '¡Tarea hecha!'];
    aviso($mensajes[$estado], $estado === 'hecha' ? 'celebrar' : 'ok');
    redirigir(volver_tarea($t));
}

function tarea_borrar(int $id): void
{
    $t = tarea($id);
    consulta('DELETE FROM tareas WHERE id = ?', [$id]);
    aviso(($t['padre_id'] ? 'Subtarea' : 'Tarea') . ' «' . $t['nombre'] . '» borrada.');
    redirigir($t['padre_id'] ? '/tareas/' . $t['padre_id'] . '#subtareas' : '/proyectos/' . $t['proyecto_id'] . '#tareas');
}

function tarea_mover(int $id): void
{
    $t = tarea($id);
    if ($t['padre_id']) {
        mover_orden('tareas', $id, entrada('direccion'), 'padre_id', (int) $t['padre_id']);
        redirigir('/tareas/' . $t['padre_id'] . '#subtareas');
    }
    // Solo entre tareas de primer nivel: las subtareas van siempre debajo de su madre.
    mover_orden('tareas', $id, entrada('direccion'), 'proyecto_id', (int) $t['proyecto_id'], 'padre_id IS NULL');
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
    $checklist = entrada_int('checklist_id');
    $checklist = $checklist && valor('SELECT id FROM checklists WHERE id = ? AND tarea_id = ?', [$checklist, $tareaId]) ? $checklist : null;
    foreach ($lineas as $l) {
        anadir_elemento_checklist($tareaId, trim(str_replace('✱', '', $l)), str_contains($l, '✱') ? 1 : 0, $minutos, $checklist);
    }
    recalcular_llamadas($tareaId);
    aviso($lineas ? (count($lineas) === 1 ? 'Elemento añadido al checklist.' : count($lineas) . ' elementos añadidos al checklist.') : 'Escribe el texto del elemento.', $lineas ? 'ok' : 'error');
    redirigir('/tareas/' . $tareaId . '#checklists');
}

/** Marcar o desmarcar una subtarea. */
function subtarea_marcar(int $id): void
{
    $s = subtarea($id);
    exigir_editable($s['tarea']);
    consulta('UPDATE subtareas SET hecha = 1 - hecha WHERE id = ?', [$id]);
    $v = entrada('volver');
    redirigir(preg_match('#^/(proyectos|tareas)/\d+(\#[a-z0-9-]+)?$#', $v) ? $v : '/tareas/' . $s['tarea_id'] . '#checklists');
}

function subtarea_guardar(int $id): void
{
    $s = subtarea($id);
    exigir_editable($s['tarea']);
    $texto = mb_substr(entrada('texto'), 0, 255);
    if ($texto === '') {
        aviso('El elemento no puede quedar vacío. Para quitarlo, bórralo.', 'error');
        redirigir('/tareas/' . $s['tarea_id'] . '#checklists');
    }
    $cambios = ['texto' => $texto];
    if ($s['minutos'] !== null) {
        $cambios['minutos'] = redondear_arriba(max(5, leer_horas(entrada('minutos', '5') . ' min') ?? 5), 5);
    }
    actualizar('subtareas', $id, $cambios);
    recalcular_llamadas((int) $s['tarea_id']);
    aviso('Elemento guardado.');
    redirigir('/tareas/' . $s['tarea_id'] . '#checklists');
}

function subtarea_borrar(int $id): void
{
    $s = subtarea($id);
    exigir_editable($s['tarea']);
    consulta('DELETE FROM subtareas WHERE id = ?', [$id]);
    recalcular_llamadas((int) $s['tarea_id']);
    aviso('Elemento borrado.');
    redirigir('/tareas/' . $s['tarea_id'] . '#checklists');
}

function subtarea_mover(int $id): void
{
    $s = subtarea($id);
    exigir_editable($s['tarea']);
    mover_orden('subtareas', $id, entrada('direccion'), 'checklist_id', (int) $s['checklist_id']);
    redirigir('/tareas/' . $s['tarea_id'] . '#checklists');
}

/* ---------- Mover a otro día (calendario, Gantt y ficha) ---------- */

function responder_json(array $datos, int $codigo = 200): void
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

function pide_json(): bool
{
    return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

/** ¿Cabe lo que queda de la tarea en ese día? Simula el plan con la tarea fijada a esa fecha. */
function cabe_en_dia(array $t, string $fecha): array
{
    $plan = plan_calcular([(int) $t['id'] => ['fecha' => $fecha, 'hora' => null]]);
    $info = $plan['info'][(int) $t['id']] ?? null;
    if (!$info) {
        return ['cabe' => true, 'falta' => 0, 'restantes' => 0];
    }
    $enDia = 0;
    foreach ($plan['dias'][$fecha]['bloques'] ?? [] as $b) {
        if ($b['tarea_id'] === (int) $t['id']) {
            $enDia += $b['fin'] - $b['ini'];
        }
    }
    return ['cabe' => $enDia >= $info['restantes'], 'falta' => $info['restantes'] - $enDia, 'restantes' => $info['restantes']];
}

function tarea_dia(int $id): void
{
    $t = tarea($id);
    $json = pide_json();
    $fallo = function (string $m) use ($json, $t) {
        if ($json) {
            responder_json(['ok' => false, 'mensaje' => $m]);
        }
        aviso($m, 'error');
        redirigir(volver_tarea($t));
    };
    if (!tarea_editable($t)) {
        $fallo('La tarea está hecha: reábrela para cambiarla de día.');
    }
    if ($t['estado'] === 'en_curso') {
        $fallo('La tarea está en curso. Páusala antes de moverla a otro día.');
    }
    if (!empty($t['fecha_fija'])) {
        $fallo('Tiene «Fecha fija»: cámbiale la fecha desde su ficha si de verdad hay que moverla.');
    }
    $fecha = leer_fecha('fecha');
    if (!$fecha) {
        $fallo('Elige un día.');
    }
    if ($fecha < date('Y-m-d')) {
        $fallo('No se puede mover una tarea a un día pasado.');
    }
    if ($fecha === $t['fecha']) {
        $json ? responder_json(['ok' => true, 'mensaje' => 'La tarea ya estaba en ese día.']) : redirigir(volver_tarea($t));
    }
    if (!empty($t['recurrencia_id']) && valor('SELECT id FROM tareas WHERE recurrencia_id = ? AND fecha = ? AND id <> ?', [$t['recurrencia_id'], $fecha, $id])) {
        $fallo('Ese día ya tiene su propia «' . $t['nombre'] . '» (es una tarea que se repite). Elige otro día.');
    }
    $c = cabe_en_dia($t, $fecha);
    if (!$c['cabe'] && !entrada_bool('forzar')) {
        $texto = 'El ' . fecha($fecha) . ' no hay tiempo suficiente para «' . $t['nombre'] . '»: faltan ' . formato_horas($c['falta']) . ' de ' . formato_horas($c['restantes']) . '. Si la mueves, lo que no quepa seguirá al día siguiente.';
        if ($json) {
            responder_json(['ok' => false, 'confirmar' => true, 'mensaje' => $texto . ' ¿Moverla igualmente?']);
        }
        vista('tareas/confirmar_dia', ['titulo' => 'Mover tarea', 'seccion' => 'calendario', 't' => $t, 'fecha' => $fecha, 'texto' => $texto, 'volver' => volver_tarea($t)]);
        return;
    }
    // Al cambiar de día se quita la hora fija: si hace falta, se pone otra en la ficha.
    actualizar('tareas', $id, ['fecha' => $fecha, 'hora' => null, 'actualizada' => date('Y-m-d H:i:s')]);
    $m = '«' . $t['nombre'] . '» movida al ' . fecha($fecha) . '.';
    if ($json) {
        aviso($m);
        responder_json(['ok' => true, 'mensaje' => $m]);
    }
    aviso($m);
    redirigir(volver_tarea($t));
}

/* ---------- Registros de tiempo ---------- */

function registro_crear(int $tareaId): void
{
    $t = tarea($tareaId);
    exigir_editable($t);
    $fecha = leer_fecha('fecha');
    $ini = entrada('inicio');
    $fin = entrada('fin');
    $ok = $fecha && preg_match('/^\d{2}:\d{2}$/', $ini) && preg_match('/^\d{2}:\d{2}$/', $fin);
    if (!$ok || $fin <= $ini) {
        aviso('Indica el día y una hora de fin posterior a la de inicio.', 'error');
        redirigir('/tareas/' . $tareaId . '#tiempo');
    }
    if (strtotime("$fecha $fin") > time()) {
        aviso('No se puede apuntar tiempo en el futuro.', 'error');
        redirigir('/tareas/' . $tareaId . '#tiempo');
    }
    insertar('registros_tiempo', ['tarea_id' => $tareaId, 'inicio' => "$fecha $ini:00", 'fin' => "$fecha $fin:00", 'manual' => 1]);
    aviso('Tiempo añadido.');
    redirigir('/tareas/' . $tareaId . '#tiempo');
}

function registro_borrar(int $id): void
{
    $r = fila('SELECT * FROM registros_tiempo WHERE id = ?', [$id]) ?: no_encontrado();
    $t = tarea((int) $r['tarea_id']);
    exigir_editable($t);
    if ($r['fin'] === null) {
        aviso('Ese tramo está en marcha. Pausa la tarea antes de borrarlo.', 'error');
        redirigir('/tareas/' . $t['id'] . '#tiempo');
    }
    consulta('DELETE FROM registros_tiempo WHERE id = ?', [$id]);
    aviso('Tramo de tiempo borrado.');
    redirigir('/tareas/' . $t['id'] . '#tiempo');
}

/* ---------- Fase 5: subtareas de verdad, checklists y comentarios ---------- */

/** Subtareas (tareas hijas) de una tarea, con su tiempo real y lo que les queda. */
function hijas_de_tarea(int $id): array
{
    $hijas = filas('SELECT t.*, tt.nombre AS tipo_nombre, tt.icono AS tipo_icono, ' . sql_cuentas_tarea() . '
        FROM tareas t JOIN tipos_tarea tt ON tt.id = t.tipo_tarea_id WHERE t.padre_id = ? ORDER BY t.orden, t.id', [$id]);
    $reales = $hijas ? minutos_reales(array_column($hijas, 'id')) : [];
    foreach ($hijas as &$h) {
        $h['minutos_reales'] = $reales[(int) $h['id']] ?? 0;
        $h['restantes'] = minutos_restantes((int) $h['minutos_estimados'], $h['minutos_reales']);
    }
    return $hijas;
}

/** Lo que queda de una tarea: lo suyo más lo de sus subtareas sin hacer. */
function restante_tarea(int $id): int
{
    $ids = array_merge([$id], array_map('intval', array_column(filas("SELECT id FROM tareas WHERE padre_id = ? AND estado <> 'hecha'", [$id]), 'id')));
    $est = array_column(filas('SELECT id, minutos_estimados FROM tareas WHERE id IN (' . implode(',', $ids) . ')'), 'minutos_estimados', 'id');
    $reales = minutos_reales($ids);
    $total = 0;
    foreach ($est as $tid => $m) {
        $total += minutos_restantes((int) $m, $reales[(int) $tid] ?? 0);
    }
    return $total;
}

function hija_crear(int $id): void
{
    $t = tarea($id);
    exigir_editable($t);
    if ($t['padre_id']) {
        aviso('Una subtarea no puede tener subtareas. Añádela a «' . $t['padre_nombre'] . '».', 'error');
        redirigir('/tareas/' . $id);
    }
    $nombre = trim(entrada('nombre'));
    $minutos = (entrada('horas') === '' ? 0 : leer_horas(entrada('horas')));
    if ($nombre === '' || $minutos === null) {
        aviso($nombre === '' ? 'Escribe el nombre de la subtarea.' : 'Escribe las horas como 1,5, 1:30 o 90 min.', 'error');
        redirigir('/tareas/' . $id . '#subtareas');
    }
    $tipo = (int) (valor('SELECT id FROM tipos_tarea WHERE id = ?', [entrada_int('tipo_tarea_id')]) ?: $t['tipo_tarea_id']);
    $paso = (int) valor('SELECT paso_min FROM tipos_tarea WHERE id = ?', [$tipo]) ?: 15;
    [, $antes] = transaccion(fn () => crear_subtarea($t, $nombre, $minutos ? redondear_arriba($minutos, $paso) : 0, $tipo));
    aviso($antes > 0
        ? 'Subtarea creada. Desde ahora el tiempo de «' . $t['nombre'] . '» es la suma de sus subtareas (antes tenía ' . formato_horas($antes) . ').'
        : 'Subtarea creada.');
    redirigir('/tareas/' . $id . '#subtareas');
}

function checklist(int $id): array
{
    $c = fila('SELECT * FROM checklists WHERE id = ?', [$id]) ?? no_encontrado();
    $c['tarea'] = tarea((int) $c['tarea_id']);
    exigir_editable($c['tarea']);
    return $c;
}

function checklist_crear(int $tareaId): void
{
    exigir_editable(tarea($tareaId));
    $titulo = mb_substr(trim(entrada('titulo')), 0, 190) ?: 'Checklist';
    insertar('checklists', ['tarea_id' => $tareaId, 'titulo' => $titulo, 'orden' => siguiente_orden('checklists', 'tarea_id', $tareaId)]);
    aviso('Checklist «' . $titulo . '» creado.');
    redirigir('/tareas/' . $tareaId . '#checklists');
}

function checklist_guardar(int $id): void
{
    $c = checklist($id);
    $titulo = mb_substr(trim(entrada('titulo')), 0, 190);
    if ($titulo !== '') {
        actualizar('checklists', $id, ['titulo' => $titulo]);
        aviso('Checklist guardado.');
    }
    redirigir('/tareas/' . $c['tarea_id'] . '#checklists');
}

function checklist_borrar(int $id): void
{
    $c = checklist($id);
    consulta('DELETE FROM checklists WHERE id = ?', [$id]);
    recalcular_llamadas((int) $c['tarea_id']);
    aviso('Checklist «' . $c['titulo'] . '» borrado con sus elementos.');
    redirigir('/tareas/' . $c['tarea_id'] . '#checklists');
}

/* Comentarios: en la tarea y en el proyecto. Se pueden escribir también en tareas hechas. */

function comentario_tarea_crear(int $tareaId): void
{
    $t = tarea($tareaId);
    if (trim(entrada('texto')) === '') {
        aviso('El comentario está vacío.', 'error');
    } else {
        insertar('comentarios', ['proyecto_id' => $t['proyecto_id'], 'tarea_id' => $tareaId, 'texto' => trim(entrada('texto')), 'creado' => date('Y-m-d H:i:s')]);
        aviso('Comentario publicado.');
    }
    redirigir('/tareas/' . $tareaId . '#comentarios');
}

function comentario_proyecto_crear(int $proyectoId): void
{
    proyecto($proyectoId);
    if (trim(entrada('texto')) === '') {
        aviso('El comentario está vacío.', 'error');
    } else {
        insertar('comentarios', ['proyecto_id' => $proyectoId, 'tarea_id' => null, 'texto' => trim(entrada('texto')), 'creado' => date('Y-m-d H:i:s')]);
        aviso('Comentario publicado.');
    }
    redirigir('/proyectos/' . $proyectoId . '#comentarios');
}

/** Vuelve a donde estaba el comentario: su tarea, o la pestaña del proyecto si se editó desde allí. */
function volver_comentario(array $c): string
{
    return $c['tarea_id'] && entrada('volver') !== 'proyecto' ? '/tareas/' . $c['tarea_id'] . '#comentarios' : '/proyectos/' . $c['proyecto_id'] . '#comentarios';
}

function comentario_guardar(int $id): void
{
    $c = fila('SELECT * FROM comentarios WHERE id = ?', [$id]) ?? no_encontrado();
    if (trim(entrada('texto')) !== '') {
        actualizar('comentarios', $id, ['texto' => trim(entrada('texto')), 'editado' => date('Y-m-d H:i:s')]);
        aviso('Comentario guardado.');
    }
    redirigir(volver_comentario($c));
}

function comentario_borrar(int $id): void
{
    $c = fila('SELECT * FROM comentarios WHERE id = ?', [$id]) ?? no_encontrado();
    consulta('DELETE FROM comentarios WHERE id = ?', [$id]);
    aviso('Comentario borrado.');
    redirigir(volver_comentario($c));
}

/**
 * Pausa que afecta a la tarea: la del proyecto entero (o su estado Revisión de cliente) o la de su servicio.
 * $t: fila de tarea() (trae los datos de pausa del proyecto y del servicio).
 */
function pausa_de_tarea(array $t): ?array
{
    $pausa = pausa_proyecto(['pausa_motivo' => $t['pausa_motivo'], 'pausa_desde' => $t['pausa_desde'], 'pausa_nota' => $t['pausa_nota'],
        'estado' => $t['proyecto_estado'], 'estado_cambiado' => $t['estado_cambiado']]);
    if ($pausa) {
        return $pausa + ['ambito' => 'el proyecto'];
    }
    if ($t['servicio_pausa']) {
        return ['motivo' => $t['servicio_pausa'], 'texto' => MOTIVOS_PAUSA[$t['servicio_pausa']] ?? $t['servicio_pausa'], 'desde' => $t['servicio_pausa_desde'],
            'dias' => dias_desde($t['servicio_pausa_desde']), 'nota' => $t['servicio_pausa_nota'], 'por_estado' => false, 'ambito' => '«' . $t['servicio_nombre'] . '»'];
    }
    return null;
}
