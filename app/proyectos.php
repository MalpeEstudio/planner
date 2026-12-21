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
                insertar('subtareas', ['tarea_id' => $tareaId, 'texto' => $s['texto'], 'genera_documento' => $s['genera_documento'], 'orden' => $s['orden']]);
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
            insertar('subtareas', ['tarea_id' => $tareaId, 'texto' => $s['texto'], 'genera_documento' => $s['genera_documento'], 'orden' => $s['orden']]);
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
