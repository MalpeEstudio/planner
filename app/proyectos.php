<?php
declare(strict_types=1);

/**
 * Estados de proyecto. La lista exacta está por cerrar: «Por empezar» y «En curso»
 * hacen de «estado de trabajo normal». Sin semáforo en los marcados con semaforo = false.
 */
const ESTADOS_PROYECTO = [
    'presupuesto_enviado' => ['nombre' => 'Presupuesto enviado', 'semaforo' => false],
    'presupuesto_rechazado' => ['nombre' => 'Presupuesto rechazado', 'semaforo' => false],
    'por_empezar' => ['nombre' => 'Por empezar', 'semaforo' => true],
    'en_curso' => ['nombre' => 'En curso', 'semaforo' => true],
    'revision_cliente' => ['nombre' => 'Revisión de cliente', 'semaforo' => true],
    'esperando_pago' => ['nombre' => 'Esperando pago', 'semaforo' => true],
    'terminado' => ['nombre' => 'Terminado', 'semaforo' => false],
];

/** Estados que cuentan como proyecto activo. */
const ESTADOS_ACTIVOS = ['por_empezar', 'en_curso', 'revision_cliente', 'esperando_pago'];

const ESTADOS_TAREA = [
    'por_hacer' => 'Por hacer',
    'en_curso' => 'En curso',
    'hecha' => 'Hecha',
];

/**
 * Etiquetas de tarea (se pueden combinar). Colores de las maquetas, lejos del rojo, amarillo
 * y verde del semáforo. «Fecha fija» también sale sola en las tareas con hora o de tipo Fecha fija.
 */
const ETIQUETAS_TAREA = [
    'prioritaria' => 'Prioritario',
    'urgente' => 'Urgente',
    'importante' => 'Importante',
    'fecha_fija' => 'Fecha fija',
];

/** Orden de las tareas según sus etiquetas (columna `prioridad`, calculada con clave_prioridad()). */
const PRIORIDADES = [
    'prioritario' => 'Prioritario',
    'urgente_importante' => 'Urgente e importante',
    'urgente' => 'Urgente',
    'importante' => 'Importante',
    'normal' => 'Sin etiqueta',
];

/** Clave de PRIORIDADES para unas etiquetas. */
function clave_prioridad(array $t): string
{
    if (!empty($t['prioritaria'])) {
        return 'prioritario';
    }
    if (!empty($t['urgente'])) {
        return !empty($t['importante']) ? 'urgente_importante' : 'urgente';
    }
    return !empty($t['importante']) ? 'importante' : 'normal';
}

/** Lee las casillas etiquetas[] de un formulario: [prioritaria, urgente, importante, fecha_fija] => 0/1. */
function etiquetas_de_post(): array
{
    $marcadas = array_map('strval', (array) ($_POST['etiquetas'] ?? []));
    $datos = [];
    foreach (ETIQUETAS_TAREA as $clave => $_) {
        $datos[$clave] = in_array($clave, $marcadas, true) ? 1 : 0;
    }
    $datos['prioridad'] = clave_prioridad($datos);
    return $datos;
}

function tiene_fecha_fija(array $t): bool
{
    return !empty($t['fecha_fija']) || !empty($t['hora']) || ($t['tipo_clave'] ?? '') === 'fecha_fija';
}

/**
 * Etiquetas de una tarea, en el orden de las maquetas: clave => nombre. Si la fila no trae las
 * columnas nuevas, se deducen de `prioridad`.
 */
function etiquetas_tarea(array $t, bool $conFechaFija = true): array
{
    if (!array_key_exists('urgente', $t)) {
        $p = (string) ($t['prioridad'] ?? 'normal');
        $t['prioritaria'] = $p === 'prioritario';
        $t['urgente'] = in_array($p, ['urgente', 'urgente_importante'], true);
        $t['importante'] = in_array($p, ['importante', 'urgente_importante'], true);
    }
    $lista = [];
    foreach (['prioritaria', 'urgente', 'importante'] as $k) {
        if (!empty($t[$k])) {
            $lista[$k] = ETIQUETAS_TAREA[$k];
        }
    }
    if ($conFechaFija && tiene_fecha_fija($t)) {
        $lista['fecha_fija'] = 'Fecha fija';
    }
    return $lista;
}

/** Pastillas de color con las etiquetas de la tarea. */
function etiquetas_tarea_html(array $t, bool $conFechaFija = true): string
{
    $html = '';
    foreach (etiquetas_tarea($t, $conFechaFija) as $k => $nombre) {
        $html .= '<span class="etq etq--' . str_replace('_', '-', $k) . '">' . e($nombre) . '</span>';
    }
    return $html;
}

/** Pastilla de estado del plan (Hecha, En curso, Ocupado, Extra, Atrasada…). */
function etiqueta_estado_html(string $nombre): string
{
    $clase = strtolower(strtr($nombre, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', ' ' => '-']));
    return '<span class="etq etq--' . e($clase) . '">' . e($nombre) . '</span>';
}

/** Casillas para marcar las etiquetas en un formulario. */
function campo_etiquetas(array $t, string $idBase = 'etq'): string
{
    $html = '<fieldset class="campo campo--etiquetas"><legend>Etiquetas</legend><div class="casillas-etiquetas">';
    foreach (ETIQUETAS_TAREA as $k => $nombre) {
        $id = $idBase . '-' . $k;
        $html .= '<label class="casilla-etq" for="' . e($id) . '"><input type="checkbox" id="' . e($id) . '" name="etiquetas[]" value="' . e($k) . '"'
            . (!empty($t[$k]) ? ' checked' : '') . '> <span class="etq etq--' . str_replace('_', '-', $k) . '">' . e($nombre) . '</span></label>';
    }
    return $html . '</div><p class="ayuda">«Fecha fija» necesita fecha: esa tarea se hace ese día y no se mueve.</p></fieldset>';
}

const REGLAS_REPETICION = [
    'laborable' => 'Cada día laborable',
    'semanal' => 'Un día de la semana',
    'anual' => 'Fechas fijas del año',
];

/** Días que generan recurrencias por delante, para poder planificarlas. */
const DIAS_RECURRENCIA_ADELANTO = 14;

function nombre_estado_proyecto(string $e): string
{
    return ESTADOS_PROYECTO[$e]['nombre'] ?? $e;
}

/* ---------- Días laborables ---------- */

/** Festivos fijos (MM-DD) de los ajustes. */
function festivos(): array
{
    return array_values(array_filter(array_map('trim', explode(',', ajuste('festivos'))), fn ($f) => preg_match('/^\d{2}-\d{2}$/', $f)));
}

/** Laborable = tiene tramos en el horario laboral y no es festivo. */
function es_laborable(DateTimeImmutable $d): bool
{
    static $horario = null;
    $horario ??= horario_laboral();
    if (!$horario[(int) $d->format('N')]) {
        return false;
    }
    return !in_array($d->format('m-d'), festivos(), true);
}

function ajustar_a_laborable(DateTimeImmutable $d, string $direccion): DateTimeImmutable
{
    $paso = $direccion === 'anterior' ? '-1 day' : '+1 day';
    for ($i = 0; $i < 14 && !es_laborable($d); $i++) {
        $d = $d->modify($paso);
    }
    return $d;
}

/**
 * Fechas en las que toca una recurrencia entre $desde y $hasta (incluidas).
 * Las anuales se calculan con el ajuste al laborable, que puede caer en otro año
 * (el 1 de enero se mueve al 2 de enero); por eso se miran también el año anterior y el siguiente.
 */
function fechas_recurrencia(array $r, DateTimeImmutable $desde, DateTimeImmutable $hasta): array
{
    $fechas = [];
    if ($r['regla'] === 'anual') {
        $md = array_filter(array_map('trim', explode(',', (string) $r['fechas'])));
        for ($anio = (int) $desde->format('Y') - 1; $anio <= (int) $hasta->format('Y') + 1; $anio++) {
            foreach ($md as $m) {
                if (!preg_match('/^(\d{2})-(\d{2})$/', $m, $p) || !checkdate((int) $p[1], (int) $p[2], $anio)) {
                    continue;
                }
                $f = ajustar_a_laborable(new DateTimeImmutable("$anio-$m"), (string) $r['ajuste']);
                if ($f >= $desde && $f <= $hasta) {
                    $fechas[$f->format('Y-m-d')] = $f;
                }
            }
        }
        ksort($fechas);
        return array_values($fechas);
    }
    for ($d = $desde; $d <= $hasta; $d = $d->modify('+1 day')) {
        if ($r['regla'] === 'laborable' && es_laborable($d)) {
            $fechas[] = $d;
        } elseif ($r['regla'] === 'semanal' && (int) $d->format('N') === (int) $r['dia_semana']) {
            $fechas[] = $d;
        }
    }
    return $fechas;
}

/**
 * Crea las ocurrencias pendientes de todas las recurrencias activas, hasta dentro de
 * DIAS_RECURRENCIA_ADELANTO días. Las que no se hacen se quedan como atrasadas: no se borran.
 * Se llama en cada petición, pero solo trabaja una vez al día.
 */
function generar_recurrencias(bool $forzar = false): int
{
    $hoy = (new DateTimeImmutable('today'));
    if (!$forzar && ajuste('recurrencias_revisadas') === $hoy->format('Y-m-d')) {
        return 0;
    }
    $limite = $hoy->modify('+' . DIAS_RECURRENCIA_ADELANTO . ' days');
    $creadas = 0;
    foreach (filas('SELECT * FROM recurrencias WHERE activa = 1') as $r) {
        $desde = new DateTimeImmutable($r['desde']);
        if ($r['generada_hasta']) {
            $desde = max($desde, (new DateTimeImmutable($r['generada_hasta']))->modify('+1 day'));
        }
        foreach (fechas_recurrencia($r, $desde, $limite) as $f) {
            // UNIQUE (recurrencia_id, fecha) evita duplicados si dos peticiones coinciden.
            $st = consulta(
                'INSERT IGNORE INTO tareas (proyecto_id, recurrencia_id, nombre, tipo_tarea_id, minutos_estimados, fecha, notas, creada)
                 VALUES (?, ?, ?, ?, ?, ?, ?, NOW())',
                [$r['proyecto_id'], $r['id'], $r['nombre'], $r['tipo_tarea_id'], $r['minutos'], $f->format('Y-m-d'), $r['descripcion']]
            );
            $creadas += $st->rowCount();
        }
        consulta('UPDATE recurrencias SET generada_hasta = ? WHERE id = ?', [$limite->format('Y-m-d'), $r['id']]);
    }
    guardar_ajuste('recurrencias_revisadas', $hoy->format('Y-m-d'));
    return $creadas;
}

function describir_recurrencia(array $r): string
{
    return match ($r['regla']) {
        'laborable' => 'Cada día laborable',
        'semanal' => 'Todos los ' . mb_strtolower(DIAS_SEMANA[(int) $r['dia_semana']] ?? '') . (in_array((int) $r['dia_semana'], [6, 7], true) ? 's' : ''),
        'anual' => 'Cada año el ' . implode(', ', array_map(fn ($md) => (int) substr($md, 3) . ' de ' . MESES[(int) substr($md, 0, 2)], array_filter(array_map('trim', explode(',', (string) $r['fechas']))))) .
            '. Si no es laborable, el ' . ($r['ajuste'] === 'anterior' ? 'laborable anterior' : 'laborable siguiente'),
        default => $r['regla'],
    };
}

/* ---------- Tareas ---------- */

function tarea_editable(array $t): bool
{
    return $t['estado'] !== 'hecha';
}

/**
 * Crea las tareas de un servicio dentro de un proyecto a partir de su plantilla.
 * $incluidas: ids de tareas de plantilla elegidas. $valores: datos (páginas, fotos...).
 * $sufijo: se añade al nombre para distinguir tareas repetidas entre servicios («Reunión inicial · Web»).
 */
function crear_tareas_de_plantilla(int $proyectoId, int $proyectoServicioId, array $plantilla, array $incluidas, array $valores, array $sufijos): int
{
    $orden = (int) valor('SELECT COALESCE(MAX(orden), 0) FROM tareas WHERE proyecto_id = ?', [$proyectoId]);
    $creadas = 0;
    foreach ($plantilla as $t) {
        if (!in_array((int) $t['id'], $incluidas, true)) {
            continue;
        }
        $nombre = $t['nombre'] . ($sufijos[$t['nombre']] ?? '');
        $piezas = [[$nombre, minutos_tarea_plantilla($t, $valores)]];
        if ((int) $t['una_por_unidad'] === 1 && !empty($t['parametro_clave'])) {
            // Una tarea por unidad (p. ej. por página): cada una con sus horas, sin partirla.
            $n = (int) ceil((float) ($valores[$t['parametro_clave']] ?? 0) + (int) $t['unidades_extra']);
            $porUnidad = redondear_arriba((int) $t['minutos_por_bloque'] / max(1, (int) $t['unidades_por_bloque']), (int) $t['paso_min']);
            $unidad = $t['nombre_unidad'] ?: singular($t['parametro_unidad'] ?: 'unidad');
            $piezas = [];
            for ($i = 1; $i <= $n; $i++) {
                $piezas[] = [mb_strtoupper(mb_substr($unidad, 0, 1)) . mb_substr($unidad, 1) . " $i" . ($sufijos[$t['nombre']] ?? ''), $porUnidad + ($i === 1 ? (int) $t['minutos'] : 0)];
            }
        }
        foreach ($piezas as [$nombrePieza, $minutos]) {
            $tareaId = insertar('tareas', [
                'proyecto_id' => $proyectoId,
                'proyecto_servicio_id' => $proyectoServicioId,
                'plantilla_tarea_id' => $t['id'],
                'nombre' => mb_substr($nombrePieza, 0, 190),
                'tipo_tarea_id' => $t['tipo_tarea_id'],
                'minutos_estimados' => $minutos,
                'notas' => $t['notas'],
                'no_partir' => (int) $t['una_por_unidad'] === 1 ? 1 : 0,
                'orden' => ++$orden,
                'creada' => date('Y-m-d H:i:s'),
            ]);
            foreach ($t['subtareas'] as $s) {
                anadir_elemento_checklist($tareaId, $s['texto'], (int) $s['genera_documento'], null, null, (int) $s['orden']);
            }
            $creadas++;
        }
    }
    return $creadas;
}

/** Tarea «Llamadas» del proyecto (agrupa llamadas cortas como subtareas de 5 min). Se crea si no existe. */
function tarea_llamadas(int $proyectoId): int
{
    $id = valor("SELECT id FROM tareas WHERE proyecto_id = ? AND es_llamadas = 1 AND estado <> 'hecha' ORDER BY id DESC LIMIT 1", [$proyectoId]);
    if ($id) {
        return (int) $id;
    }
    $tipo = (int) (valor("SELECT id FROM tipos_tarea WHERE clave = 'llamada'") ?: valor('SELECT id FROM tipos_tarea ORDER BY orden LIMIT 1'));
    return insertar('tareas', [
        'proyecto_id' => $proyectoId,
        'nombre' => 'Llamadas',
        'tipo_tarea_id' => $tipo,
        'es_llamadas' => 1,
        'orden' => (int) valor('SELECT COALESCE(MAX(orden), 0) + 1 FROM tareas WHERE proyecto_id = ?', [$proyectoId]),
        'creada' => date('Y-m-d H:i:s'),
    ]);
}

/** En la tarea «Llamadas», las horas estimadas son la suma de sus llamadas. */
function recalcular_llamadas(int $tareaId): void
{
    consulta('UPDATE tareas SET minutos_estimados = (SELECT COALESCE(SUM(minutos), 0) FROM subtareas WHERE tarea_id = ?) WHERE id = ? AND es_llamadas = 1', [$tareaId, $tareaId]);
}

/** Cuenta de tareas y subtareas de un proyecto: sin hacer, en curso, hechas y total. */
function recuento_proyecto(int $proyectoId): array
{
    $t = fila("SELECT
            SUM(estado = 'por_hacer') AS por_hacer, SUM(estado = 'en_curso') AS en_curso,
            SUM(estado = 'hecha') AS hechas, COUNT(*) AS total,
            COALESCE(SUM(CASE WHEN estado <> 'hecha' THEN minutos_estimados ELSE 0 END), 0) AS minutos_pendientes
        FROM tareas WHERE proyecto_id = ? AND recurrencia_id IS NULL", [$proyectoId]);
    $s = fila('SELECT SUM(s.hecha = 1) AS hechas, COUNT(*) AS total FROM subtareas s JOIN tareas t ON t.id = s.tarea_id WHERE t.proyecto_id = ? AND t.recurrencia_id IS NULL', [$proyectoId]);
    return array_map('intval', [
        'por_hacer' => $t['por_hacer'] ?? 0, 'en_curso' => $t['en_curso'] ?? 0, 'hechas' => $t['hechas'] ?? 0, 'total' => $t['total'] ?? 0,
        'minutos_pendientes' => $t['minutos_pendientes'] ?? 0,
        'sub_hechas' => $s['hechas'] ?? 0, 'sub_total' => $s['total'] ?? 0,
    ]);
}

/* ---------- Plan de mejoras · fase 4: proyectos al estilo ClickUp ---------- */

/** Tipos de proyecto con su icono y color (0-7). Sin «Propio» si $conPropio es false. */
function tipos_proyecto_visual(bool $conPropio = true): array
{
    $tipos = [];
    foreach (filas('SELECT * FROM tipos_proyecto ORDER BY orden, id') as $t) {
        if (!$conPropio && $t['clave'] === 'propio') {
            continue;
        }
        $tipos[(int) $t['id']] = $t;
    }
    return $tipos;
}

/** Cuadro de color con el icono del tipo de proyecto. $tamano: '' o 'grande'. */
function icono_tipo_html(array $tipo, string $tamano = ''): string
{
    return '<span class="tipo-cuadro tono--' . ((int) ($tipo['color'] ?? 0) % 8) . ($tamano ? ' tipo-cuadro--' . $tamano : '') . '" aria-hidden="true">'
        . icono($tipo['icono'] ?? 'carpeta') . '</span>';
}

/**
 * Servicios activos de cada tipo con lo que traen: tareas, subtareas (checklist) y horas con los
 * valores por defecto. [tipo_id => [servicio_id => fila + n_tareas, n_sub, minutos, tareas]].
 */
function servicios_con_resumen(): array
{
    $res = [];
    foreach (filas('SELECT s.*, tp.nombre AS tipo_nombre FROM servicios s JOIN tipos_proyecto tp ON tp.id = s.tipo_proyecto_id
                    WHERE s.activo = 1 ORDER BY tp.orden, s.orden, s.id') as $s) {
        $plantilla = tareas_plantilla((int) $s['id']);
        $valores = valores_defecto(parametros_servicio((int) $s['id']));
        foreach ($plantilla as &$t) {
            $t['minutos_defecto'] = minutos_tarea_plantilla($t, $valores);
        }
        unset($t);
        $s['tareas'] = $plantilla;
        $s['n_tareas'] = count($plantilla);
        $s['n_sub'] = array_sum(array_map(fn ($t) => count($t['subtareas']), $plantilla));
        $s['minutos'] = array_sum(array_column($plantilla, 'minutos_defecto'));
        $res[(int) $s['tipo_proyecto_id']][(int) $s['id']] = $s;
    }
    return $res;
}

/**
 * Crea en el proyecto tareas sacadas de la biblioteca (tareas de plantilla de cualquier servicio).
 * $elegidas: [plantilla_tarea_id => minutos]. Cada una se copia con su tipo, notas y checklist.
 */
function crear_tareas_biblioteca(int $proyectoId, ?int $proyectoServicioId, array $elegidas): int
{
    if (!$elegidas) {
        return 0;
    }
    $ids = implode(',', array_map('intval', array_keys($elegidas)));
    $plantillas = filas("SELECT * FROM plantilla_tareas WHERE id IN ($ids) ORDER BY servicio_id, orden, id");
    $subs = [];
    foreach (filas("SELECT * FROM plantilla_subtareas WHERE plantilla_tarea_id IN ($ids) ORDER BY orden, id") as $s) {
        $subs[(int) $s['plantilla_tarea_id']][] = $s;
    }
    $orden = (int) valor('SELECT COALESCE(MAX(orden), 0) FROM tareas WHERE proyecto_id = ?', [$proyectoId]);
    $creadas = 0;
    foreach ($plantillas as $t) {
        $tareaId = insertar('tareas', [
            'proyecto_id' => $proyectoId,
            'proyecto_servicio_id' => $proyectoServicioId,
            'plantilla_tarea_id' => $t['id'],
            'nombre' => mb_substr($t['nombre'], 0, 190),
            'tipo_tarea_id' => $t['tipo_tarea_id'],
            'minutos_estimados' => max(0, (int) $elegidas[(int) $t['id']]),
            'notas' => $t['notas'],
            'orden' => ++$orden,
            'creada' => date('Y-m-d H:i:s'),
        ]);
        foreach ($subs[(int) $t['id']] ?? [] as $s) {
            anadir_elemento_checklist($tareaId, $s['texto'], (int) $s['genera_documento'], null, null, (int) $s['orden']);
        }
        $creadas++;
    }
    return $creadas;
}

/**
 * Resumen del proyecto: horas estimadas frente a reales por servicio y por tipo de tarea.
 * $tareas: las del proyecto con 'minutos_reales'. $servicios: proyecto_servicios.
 */
function resumen_horas_proyecto(array $tareas, array $servicios): array
{
    $porServicio = [];
    foreach ($servicios as $s) {
        $porServicio[(int) $s['id']] = ['nombre' => $s['nombre'], 'estimados' => 0, 'reales' => 0, 'tareas' => 0, 'hechas' => 0];
    }
    $porServicio[0] = ['nombre' => 'Otras tareas', 'estimados' => 0, 'reales' => 0, 'tareas' => 0, 'hechas' => 0];
    $porTipo = [];
    foreach ($tareas as $t) {
        $sid = isset($porServicio[(int) $t['proyecto_servicio_id']]) ? (int) $t['proyecto_servicio_id'] : 0;
        foreach ([&$porServicio[$sid], &$porTipo[$t['tipo_nombre']]] as &$g) {
            $g ??= ['nombre' => $t['tipo_nombre'], 'estimados' => 0, 'reales' => 0, 'tareas' => 0, 'hechas' => 0];
            $g['estimados'] += (int) $t['minutos_estimados'];
            $g['reales'] += (int) $t['minutos_reales'];
            $g['tareas']++;
            $g['hechas'] += $t['estado'] === 'hecha' ? 1 : 0;
        }
        unset($g);
    }
    if (!$porServicio[0]['tareas']) {
        unset($porServicio[0]);
    }
    uasort($porTipo, fn ($a, $b) => $b['estimados'] <=> $a['estimados']);
    return [
        'por_servicio' => $porServicio,
        'por_tipo' => $porTipo,
        'estimados' => array_sum(array_column($tareas, 'minutos_estimados')),
        'reales' => array_sum(array_column($tareas, 'minutos_reales')),
    ];
}

/* ---------- Plan de mejoras · fase 5: tareas como ClickUp ---------- */

/**
 * Columnas de recuento para las listas de tareas (alias t): elementos de checklist (n_sub, n_sub_hechas),
 * subtareas de verdad (n_hijas, n_hijas_hechas, minutos_hijas) y el nombre de la madre.
 */
function sql_cuentas_tarea(): string
{
    return '(SELECT COUNT(*) FROM subtareas s WHERE s.tarea_id = t.id) AS n_sub,
            (SELECT COUNT(*) FROM subtareas s WHERE s.tarea_id = t.id AND s.hecha = 1) AS n_sub_hechas,
            (SELECT COUNT(*) FROM tareas h WHERE h.padre_id = t.id) AS n_hijas,
            (SELECT COUNT(*) FROM tareas h WHERE h.padre_id = t.id AND h.estado = \'hecha\') AS n_hijas_hechas,
            (SELECT COALESCE(SUM(h.minutos_estimados), 0) FROM tareas h WHERE h.padre_id = t.id) AS minutos_hijas,
            (SELECT m.nombre FROM tareas m WHERE m.id = t.padre_id) AS padre_nombre,
            (SELECT pe.nombre FROM proyecto_estados pe WHERE pe.id = t.estado_id) AS estado_nombre,
            (SELECT pe.color FROM proyecto_estados pe WHERE pe.id = t.estado_id) AS estado_color,
            (SELECT ps.pausa_motivo FROM proyecto_servicios ps WHERE ps.id = t.proyecto_servicio_id) AS servicio_pausa';
}

/**
 * Duración de una tarea tal como se enseña: la suya más la de sus subtareas. Una madre con subtareas
 * guarda 0 en minutos_estimados (su tiempo es la suma de las hijas), así nada se cuenta dos veces.
 */
function minutos_tarea_total(array $t): int
{
    return (int) $t['minutos_estimados'] + (int) ($t['minutos_hijas'] ?? 0);
}

/** Primer checklist de la tarea; si no tiene, lo crea con ese título. */
function checklist_de_tarea(int $tareaId, string $titulo = 'Checklist'): int
{
    $id = valor('SELECT id FROM checklists WHERE tarea_id = ? ORDER BY orden, id LIMIT 1', [$tareaId]);
    return $id ? (int) $id : insertar('checklists', ['tarea_id' => $tareaId, 'titulo' => $titulo, 'orden' => siguiente_orden('checklists', 'tarea_id', $tareaId)]);
}

/** Añade un elemento al checklist indicado (o al primero de la tarea). */
function anadir_elemento_checklist(int $tareaId, string $texto, int $generaDocumento = 0, ?int $minutos = null, ?int $checklistId = null, ?int $orden = null): int
{
    $checklistId ??= checklist_de_tarea($tareaId, $minutos !== null ? 'Llamadas' : 'Checklist');
    return insertar('subtareas', [
        'tarea_id' => $tareaId, 'checklist_id' => $checklistId, 'texto' => mb_substr($texto, 0, 255),
        'genera_documento' => $generaDocumento, 'minutos' => $minutos,
        'orden' => $orden ?? siguiente_orden('subtareas', 'checklist_id', $checklistId),
    ]);
}

/** Checklists de una tarea con sus elementos: [[id, titulo, orden, elementos => [...], hechos]]. */
function checklists_de_tarea(int $tareaId): array
{
    $listas = [];
    foreach (filas('SELECT * FROM checklists WHERE tarea_id = ? ORDER BY orden, id', [$tareaId]) as $c) {
        $listas[(int) $c['id']] = $c + ['elementos' => [], 'hechos' => 0];
    }
    foreach (filas('SELECT * FROM subtareas WHERE tarea_id = ? ORDER BY orden, id', [$tareaId]) as $s) {
        $cid = (int) $s['checklist_id'];
        if (!isset($listas[$cid])) {
            continue;
        }
        $listas[$cid]['elementos'][] = $s;
        $listas[$cid]['hechos'] += (int) $s['hecha'];
    }
    return array_values($listas);
}

/**
 * Crea una subtarea (tarea hija) dentro de $madre. Hereda proyecto y servicio. La primera subtarea
 * deja la duración de la madre en 0: desde ese momento su tiempo es la suma de sus subtareas, y el
 * reparto coloca las hijas, no la madre. Devuelve [id, minutos que tenía la madre].
 */
function crear_subtarea(array $madre, string $nombre, int $minutos, int $tipoId): array
{
    if (!empty($madre['padre_id'])) {
        throw new InvalidArgumentException('Una subtarea no puede tener subtareas.');
    }
    $antes = 0;
    if (!(int) valor('SELECT COUNT(*) FROM tareas WHERE padre_id = ?', [$madre['id']])) {
        $antes = (int) $madre['minutos_estimados'];
        consulta('UPDATE tareas SET minutos_estimados = 0 WHERE id = ?', [$madre['id']]);
    }
    $id = insertar('tareas', [
        'proyecto_id' => $madre['proyecto_id'],
        'proyecto_servicio_id' => $madre['proyecto_servicio_id'],
        'padre_id' => $madre['id'],
        'nombre' => mb_substr($nombre, 0, 190),
        'tipo_tarea_id' => $tipoId,
        'minutos_estimados' => max(0, $minutos),
        'orden' => (int) valor('SELECT COALESCE(MAX(orden), 0) + 1 FROM tareas WHERE padre_id = ?', [$madre['id']]),
        'creada' => date('Y-m-d H:i:s'),
    ]);
    return [$id, $antes];
}

/** Comentarios de una tarea, o de un proyecto (los suyos y los de todas sus tareas). Del más nuevo al más antiguo. */
function comentarios(?int $tareaId, ?int $proyectoId = null): array
{
    if ($tareaId) {
        return filas('SELECT c.*, NULL AS tarea_nombre FROM comentarios c WHERE c.tarea_id = ? ORDER BY c.creado DESC, c.id DESC', [$tareaId]);
    }
    return filas('SELECT c.*, t.nombre AS tarea_nombre FROM comentarios c LEFT JOIN tareas t ON t.id = c.tarea_id
                  WHERE c.proyecto_id = ? ORDER BY c.creado DESC, c.id DESC', [$proyectoId]);
}

/** Insignia del estado de una tarea. Con estados propios del proyecto (fase 6) enseña el suyo, con su color. */
function estado_tarea_html(array $t): string
{
    if (!empty($t['estado_nombre'])) {
        return '<span class="estado estado--propio tono--' . ((int) $t['estado_color'] % 8) . '" title="' . e(ESTADOS_TAREA[$t['estado']] ?? '') . '">' . e($t['estado_nombre']) . '</span>';
    }
    return '<span class="estado estado--tarea estado--' . e($t['estado']) . '">' . e(ESTADOS_TAREA[$t['estado']] ?? $t['estado']) . '</span>';
}


/* ---------- Plan de mejoras · fase 6: configuración del proyecto ---------- */

/** Bloques de estado de una tarea. El reparto y el cronómetro funcionan por bloque. */
const BLOQUES_TAREA = ['por_hacer' => 'Por hacer', 'en_curso' => 'En curso', 'hecha' => 'Hecha'];

/** Estados propios del proyecto por bloque: ['por_hacer' => [fila, ...], 'en_curso' => [...], 'hecha' => [...]]. */
function estados_proyecto(int $proyectoId): array
{
    $res = array_fill_keys(array_keys(BLOQUES_TAREA), []);
    foreach (filas('SELECT * FROM proyecto_estados WHERE proyecto_id = ? ORDER BY orden, id', [$proyectoId]) as $e) {
        if (isset($res[$e['bloque']])) {
            $res[$e['bloque']][] = $e;
        }
    }
    return $res;
}

/**
 * Columnas de estado de un proyecto: los estados propios de cada bloque o, si un bloque no tiene,
 * el estado de serie. [['clave' => 'e12'|'por_hacer', 'bloque', 'nombre', 'color', 'estado_id'], ...]
 */
function columnas_estado(array $estados): array
{
    $tonos = ['por_hacer' => 7, 'en_curso' => 1, 'hecha' => 0];
    $cols = [];
    foreach (BLOQUES_TAREA as $bloque => $nombre) {
        if (!$estados[$bloque]) {
            $cols[] = ['clave' => $bloque, 'bloque' => $bloque, 'nombre' => $nombre, 'color' => $tonos[$bloque], 'estado_id' => null];
            continue;
        }
        foreach ($estados[$bloque] as $e) {
            $cols[] = ['clave' => 'e' . $e['id'], 'bloque' => $bloque, 'nombre' => $e['nombre'], 'color' => (int) $e['color'], 'estado_id' => (int) $e['id']];
        }
    }
    return $cols;
}

/** Columna en la que va una tarea: su estado propio o, si no tiene (o ya no existe), la primera de su bloque. */
function columna_de_tarea(array $t, array $columnas): string
{
    foreach ($columnas as $c) {
        if ($c['estado_id'] !== null && (int) ($t['estado_id'] ?? 0) === $c['estado_id']) {
            return $c['clave'];
        }
    }
    foreach ($columnas as $c) {
        if ($c['bloque'] === $t['estado']) {
            return $c['clave'];
        }
    }
    return $columnas[0]['clave'];
}

/** Primer estado propio de un bloque en el proyecto (o null si el bloque no tiene). */
function primer_estado_de_bloque(int $proyectoId, string $bloque): ?int
{
    $id = valor('SELECT id FROM proyecto_estados WHERE proyecto_id = ? AND bloque = ? ORDER BY orden, id LIMIT 1', [$proyectoId, $bloque]);
    return $id ? (int) $id : null;
}

/** Coste por hora que se aplica: el del proyecto o, si no tiene, el de Ajustes. */
function coste_hora_proyecto(array $p): float
{
    return $p['coste_hora'] !== null && $p['coste_hora'] !== '' ? (float) $p['coste_hora'] : (float) str_replace(',', '.', ajuste('coste_hora'));
}

/**
 * Facturación y costes del proyecto.
 * Ingreso: lo vendido (importes de sus servicios, sin IVA). Coste: horas reales × coste por hora.
 * Gastos: los apuntados en el proyecto. Rentabilidad: ingreso − coste − gastos.
 * También por servicio, con las horas estimadas frente a las reales.
 */
function facturacion_proyecto(array $p, array $servicios): array
{
    $id = (int) $p['id'];
    $costeHora = coste_hora_proyecto($p);
    $porServicio = [];
    foreach ($servicios as $s) {
        $porServicio[(int) $s['id']] = ['nombre' => $s['nombre'], 'ingreso' => (float) ($s['importe'] ?? 0), 'estimados' => 0, 'reales' => 0, 'gastos' => 0.0];
    }
    $porServicio[0] = ['nombre' => 'Otras tareas', 'ingreso' => 0.0, 'estimados' => 0, 'reales' => 0, 'gastos' => 0.0];
    $tareas = filas('SELECT id, proyecto_servicio_id, minutos_estimados FROM tareas WHERE proyecto_id = ?', [$id]);
    $reales = $tareas ? minutos_reales(array_column($tareas, 'id')) : [];
    foreach ($tareas as $t) {
        $sid = isset($porServicio[(int) $t['proyecto_servicio_id']]) ? (int) $t['proyecto_servicio_id'] : 0;
        $porServicio[$sid]['estimados'] += (int) $t['minutos_estimados'];
        $porServicio[$sid]['reales'] += $reales[(int) $t['id']] ?? 0;
    }
    $gastos = filas('SELECT g.*, ps.nombre AS servicio_nombre FROM proyecto_gastos g LEFT JOIN proyecto_servicios ps ON ps.id = g.proyecto_servicio_id
                     WHERE g.proyecto_id = ? ORDER BY g.fecha DESC, g.id DESC', [$id]);
    foreach ($gastos as $g) {
        $sid = isset($porServicio[(int) $g['proyecto_servicio_id']]) ? (int) $g['proyecto_servicio_id'] : 0;
        $porServicio[$sid]['gastos'] += (float) $g['importe'];
    }
    foreach ($porServicio as $k => &$f) {
        $f['coste'] = round($f['reales'] / 60 * $costeHora, 2);
        $f['rentabilidad'] = round($f['ingreso'] - $f['coste'] - $f['gastos'], 2);
    }
    unset($f);
    if (!$porServicio[0]['estimados'] && !$porServicio[0]['reales'] && !$porServicio[0]['gastos']) {
        unset($porServicio[0]);
    }
    $ingreso = round(array_sum(array_map(fn ($s) => (float) ($s['importe'] ?? 0), $servicios)), 2);
    $minReales = array_sum($reales);
    $coste = round($minReales / 60 * $costeHora, 2);
    $totalGastos = round(array_sum(array_map(fn ($g) => (float) $g['importe'], $gastos)), 2);
    $rent = round($ingreso - $coste - $totalGastos, 2);
    return [
        'ingreso' => $ingreso, 'coste_hora' => $costeHora, 'coste_hora_propio' => $p['coste_hora'] !== null,
        'minutos_estimados' => array_sum(array_map('intval', array_column($tareas, 'minutos_estimados'))), 'minutos_reales' => $minReales,
        'coste' => $coste, 'gastos' => $totalGastos, 'lista_gastos' => $gastos, 'rentabilidad' => $rent,
        'margen' => $ingreso > 0 ? round($rent / $ingreso * 100, 1) : null,
        // Precio por hora real: lo vendido entre las horas trabajadas.
        'por_hora_real' => $minReales > 0 ? round($ingreso / ($minReales / 60), 2) : null,
        'por_servicio' => $porServicio,
    ];
}

/**
 * Devuelve a «Por hacer» las tareas en curso que cumplan $donde (SQL con ?), con el primer estado
 * propio de ese bloque en su proyecto, y cierra su tramo de cronómetro. Devuelve cuántas eran.
 */
function parar_tareas_en_curso(string $donde, array $params = []): int
{
    $ids = array_map('intval', array_column(filas("SELECT id FROM tareas WHERE estado = 'en_curso' AND ($donde)", $params), 'id'));
    if (!$ids) {
        return 0;
    }
    $lista = implode(',', $ids);
    consulta("UPDATE registros_tiempo SET fin = GREATEST(inicio, NOW()) WHERE fin IS NULL AND tarea_id IN ($lista)");
    consulta("UPDATE tareas t SET t.estado = 'por_hacer',
        t.estado_id = (SELECT pe.id FROM proyecto_estados pe WHERE pe.proyecto_id = t.proyecto_id AND pe.bloque = 'por_hacer' ORDER BY pe.orden, pe.id LIMIT 1)
        WHERE t.id IN ($lista)");
    return count($ids);
}


/* ---------- Plan de mejoras · fase 7: pausas por espera del cliente ---------- */

/** Motivos de una pausa. «Esperando pago» no es una pausa: es un estado que no cambia el reparto. */
const MOTIVOS_PAUSA = [
    'revision' => 'Revisión del cliente',
    'aprobacion' => 'Aprobación del cliente',
    'material' => 'Material del cliente',
    'presupuesto' => 'Presupuesto pendiente',
    'otro' => 'Otro motivo',
];

/** Días naturales desde una fecha (0 si es hoy). */
function dias_desde(?string $desde, ?DateTimeImmutable $ahora = null): int
{
    if (!$desde) {
        return 0;
    }
    $ahora ??= new DateTimeImmutable('today');
    return max(0, (int) (new DateTimeImmutable(substr($desde, 0, 10)))->diff($ahora->setTime(0, 0))->format('%r%a'));
}

/**
 * Pausa del proyecto entero, o null. El estado «Revisión de cliente» cuenta como pausa (motivo revisión)
 * aunque no se haya pulsado «Pausar»: así deja de ocupar días en el reparto.
 */
function pausa_proyecto(array $p): ?array
{
    if (!empty($p['pausa_motivo'])) {
        return ['motivo' => $p['pausa_motivo'], 'texto' => MOTIVOS_PAUSA[$p['pausa_motivo']] ?? $p['pausa_motivo'], 'desde' => $p['pausa_desde'] ?? null,
            'dias' => dias_desde($p['pausa_desde'] ?? null), 'nota' => $p['pausa_nota'] ?? null, 'por_estado' => false];
    }
    if (($p['estado'] ?? '') === 'revision_cliente') {
        return ['motivo' => 'revision', 'texto' => 'Revisión de cliente', 'desde' => $p['estado_cambiado'] ?? null,
            'dias' => dias_desde($p['estado_cambiado'] ?? null), 'nota' => null, 'por_estado' => true];
    }
    return null;
}

/** ¿Está parado el semáforo? Con la entrega fija nunca: sigue contando aunque esté en pausa. */
function semaforo_en_pausa(array $p, ?string $pausaServicio = null): bool
{
    if (!empty($p['entrega_fija'])) {
        return false;
    }
    return pausa_proyecto($p) !== null || !empty($pausaServicio);
}

/** Texto de la pausa: «Revisión del cliente · hace 3 días». */
function texto_pausa(array $pausa): string
{
    $d = (int) $pausa['dias'];
    return $pausa['texto'] . ' · ' . ($d === 0 ? 'desde hoy' : ($d === 1 ? 'desde ayer' : "hace $d días"));
}

/** Insignia «En pausa» con el motivo y los días. */
function pausa_html(?array $pausa, bool $corta = false): string
{
    if (!$pausa) {
        return '';
    }
    return '<span class="pausa-insignia" title="' . e(texto_pausa($pausa) . ($pausa['nota'] ? ' · ' . $pausa['nota'] : '')) . '">' . icono('pausa_circulo', 'icono icono--mini')
        . '<span>' . ($corta ? 'En pausa' : e(texto_pausa($pausa))) . '</span></span>';
}

/** Lo que queda (minutos) de las tareas sin hacer de un proyecto, o solo de un servicio suyo. */
function minutos_pendientes(int $proyectoId, ?int $proyectoServicioId = null): int
{
    $sql = "SELECT id, minutos_estimados FROM tareas WHERE proyecto_id = ? AND estado <> 'hecha'";
    $params = [$proyectoId];
    if ($proyectoServicioId) {
        $sql .= ' AND proyecto_servicio_id = ?';
        $params[] = $proyectoServicioId;
    }
    $tareas = filas($sql, $params);
    $reales = $tareas ? minutos_reales(array_column($tareas, 'id')) : [];
    return array_sum(array_map(fn ($t) => minutos_restantes((int) $t['minutos_estimados'], $reales[(int) $t['id']] ?? 0), $tareas));
}

/** Todo lo que está en pausa ahora: proyectos enteros (también en Revisión de cliente) y servicios. Para «Hoy». */
function pausas_activas(?int $proyectoId = null): array
{
    $res = [];
    $filtro = $proyectoId ? ' AND p.id = ' . (int) $proyectoId : '';
    foreach (filas("SELECT p.*, c.nombre_comercial AS cliente_nombre FROM proyectos p LEFT JOIN clientes c ON c.id = p.cliente_id
                    WHERE (p.pausa_motivo IS NOT NULL OR p.estado = 'revision_cliente')$filtro ORDER BY p.pausa_desde, p.estado_cambiado") as $p) {
        $res[] = ['tipo' => 'proyecto', 'proyecto' => $p, 'servicio' => null, 'pausa' => pausa_proyecto($p), 'minutos' => minutos_pendientes((int) $p['id'])];
    }
    foreach (filas("SELECT ps.*, p.nombre AS proyecto_nombre, p.cliente_id, p.estado AS proyecto_estado, p.pausa_motivo AS proyecto_pausa, c.nombre_comercial AS cliente_nombre
                    FROM proyecto_servicios ps JOIN proyectos p ON p.id = ps.proyecto_id LEFT JOIN clientes c ON c.id = p.cliente_id
                    WHERE ps.pausa_motivo IS NOT NULL$filtro ORDER BY ps.pausa_desde") as $s) {
        $pausa = ['motivo' => $s['pausa_motivo'], 'texto' => MOTIVOS_PAUSA[$s['pausa_motivo']] ?? $s['pausa_motivo'], 'desde' => $s['pausa_desde'],
            'dias' => dias_desde($s['pausa_desde']), 'nota' => $s['pausa_nota'], 'por_estado' => false];
        $res[] = ['tipo' => 'servicio', 'proyecto' => ['id' => $s['proyecto_id'], 'nombre' => $s['proyecto_nombre'], 'cliente_nombre' => $s['cliente_nombre']],
            'servicio' => $s, 'pausa' => $pausa, 'minutos' => minutos_pendientes((int) $s['proyecto_id'], (int) $s['id'])];
    }
    return $res;
}

/**
 * Al reanudar, la app recoloca: calcula el plan con el trabajo que vuelve y, si el proyecto ya no llega
 * a su entrega y la entrega no es fija, la mueve al día en que el plan lo termina. Una entrega fija no se mueve.
 * Devuelve [minutos que vuelven, fecha de entrega nueva o null, fecha en que termina el plan o null].
 */
function recolocar_tras_pausa(int $proyectoId, ?int $proyectoServicioId = null): array
{
    $minutos = minutos_pendientes($proyectoId, $proyectoServicioId);
    $p = fila('SELECT * FROM proyectos WHERE id = ?', [$proyectoId]);
    $plan = plan_calcular();
    $fin = null;
    foreach ($plan['tareas'] as $id => $r) {
        if ((int) ($plan['info'][$id]['proyecto_id'] ?? 0) === $proyectoId && (!$fin || $r['ultimo'] > $fin)) {
            $fin = $r['ultimo'];
        }
    }
    $nueva = null;
    if ($fin && $p['fecha_entrega'] && $fin > $p['fecha_entrega'] && !(int) $p['entrega_fija']) {
        $nueva = $fin;
        consulta('UPDATE proyectos SET fecha_entrega = ?, actualizado = NOW() WHERE id = ?', [$nueva, $proyectoId]);
    }
    return [$minutos, $nueva, $fin];
}

/** Aviso tras reanudar: cuántas horas vuelven al plan y qué pasa con la entrega. */
function aviso_reanudar(string $que, array $p, array $r): string
{
    [$minutos, $nueva, $fin] = $r;
    $m = $que . ' reanudado: vuelven ' . formato_horas($minutos) . ' al plan, colocadas según su urgencia.';
    if ($nueva) {
        $m .= ' No llegaba a la entrega del ' . fecha($p['fecha_entrega']) . ': pasa al ' . fecha($nueva) . '.';
    } elseif ($fin && $p['fecha_entrega'] && $fin > $p['fecha_entrega'] && (int) $p['entrega_fija']) {
        $m .= ' Atención: la entrega es fija (' . fecha($p['fecha_entrega']) . ') y el plan termina el ' . fecha($fin) . '.';
    }
    return $m;
}
