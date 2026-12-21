<?php
// Hoy, Calendario, Kanban y Gantt. Todas parten del mismo plan (app/planificador.php).

/** Fecha Y-m-d de la petición (?campo=) o null. */
function fecha_get(string $campo): ?string
{
    $v = (string) ($_GET[$campo] ?? '');
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && DateTimeImmutable::createFromFormat('!Y-m-d', $v) ? $v : null;
}

function es_llamada(array $t): bool
{
    return (int) ($t['es_llamadas'] ?? 0) === 1 || ($t['tipo_clave'] ?? '') === 'llamada';
}

/**
 * Lo que hay en un día, ordenado: tiempo real (días pasados y lo ya hecho hoy), plan (hoy y futuro)
 * y eventos de Google. Cada elemento: tipo (tarea, llamada, evento), nombre, detalle, ini/fin (minutos
 * del día o null), min, prioridad, tarea_id, real, movible, etiquetas.
 */
function elementos_dia(string $fecha, array $plan, array $eventosPorDia, string $hoyIso): array
{
    $items = [];
    if ($fecha <= $hoyIso) {
        foreach (registros_del_dia($fecha) as $r) {
            $min = intdiv((int) $r['segundos'], 60);
            if ($min < 1) {
                continue;
            }
            $ini = new DateTimeImmutable($r['inicio']);
            $fin = new DateTimeImmutable($r['fin']);
            $items[] = [
                'tipo' => es_llamada($r) ? 'llamada' : 'tarea', 'real' => true, 'movible' => false,
                'nombre' => $r['nombre'], 'detalle' => ($r['cliente_nombre'] ? $r['cliente_nombre'] . ' · ' : '') . $r['proyecto_nombre'] . ' · ' . formato_horas($min) . ' reales',
                'ini' => $ini->format('Y-m-d') === $fecha ? minutos_de_hora($ini->format('H:i')) : 0,
                'fin' => $fin->format('Y-m-d') === $fecha ? minutos_de_hora($fin->format('H:i')) : 1440,
                'min' => $min, 'prioridad' => $r['prioridad'], 'tarea_id' => (int) $r['tarea_id'], 'etiquetas' => [es_llamada($r) ? 'Extra' : ['hecha' => 'Hecha', 'en_curso' => 'Trabajado'][$r['estado']] ?? 'Trabajado'],
                'etq' => etiquetas_tarea($r), 'fija' => tiene_fecha_fija($r),
            ];
        }
    }
    if ($fecha >= $hoyIso) {
        $porTarea = [];
        foreach ($plan['dias'][$fecha]['bloques'] ?? [] as $b) {
            $porTarea[$b['tarea_id']][] = $b;
        }
        foreach ($porTarea as $id => $bloques) {
            $t = $plan['info'][$id];
            $min = array_sum(array_map(fn ($b) => $b['fin'] - $b['ini'], $bloques));
            $etiquetas = [];
            if ($t['estado'] === 'en_curso') {
                $etiquetas[] = 'En curso';
            }
            if (!empty($bloques[0]['a_su_hora'])) {
                $etiquetas[] = 'A su hora';
            }
            if (es_llamada($t)) {
                $etiquetas[] = 'Extra';
            }
            if ($t['fecha'] && $t['fecha'] < $hoyIso) {
                $etiquetas[] = 'Atrasada';
            }
            $r = $plan['tareas'][$id];
            $parte = $r['primero'] !== $r['ultimo'] ? ' · parte de ' . formato_horas($t['restantes']) : '';
            $items[] = [
                'tipo' => es_llamada($t) ? 'llamada' : 'tarea', 'real' => false, 'movible' => $t['estado'] !== 'en_curso' && empty($t['fecha_fija']),
                'nombre' => $t['nombre'], 'detalle' => ($t['cliente_nombre'] ? $t['cliente_nombre'] . ' · ' : '') . $t['proyecto_nombre'] . $parte,
                'ini' => $bloques[0]['ini'], 'fin' => end($bloques)['fin'], 'min' => $min, 'prioridad' => $t['prioridad'],
                'tarea_id' => $id, 'estado' => $t['estado'], 'etiquetas' => $etiquetas,
                'etq' => etiquetas_tarea($t), 'fija' => tiene_fecha_fija($t), 'estimados' => (int) $t['minutos_estimados'],
            ];
        }
    }
    foreach ($eventosPorDia[$fecha] ?? [] as $e) {
        $items[] = [
            'tipo' => 'evento', 'real' => false, 'movible' => false, 'nombre' => $e['titulo'],
            'detalle' => ($e['calendario'] ?? 'Google Calendar') . ($e['ocupa'] ? '' : ' · no ocupa'), 'color' => $e['color'] ?? COLOR_CALENDARIO_DEFECTO,
            'ini' => $e['todo_el_dia'] ? null : $e['ini'], 'fin' => $e['todo_el_dia'] ? null : $e['fin'],
            'min' => $e['todo_el_dia'] ? 0 : $e['fin'] - $e['ini'], 'prioridad' => 'normal', 'tarea_id' => null,
            'etiquetas' => $e['ocupa'] && !$e['todo_el_dia'] ? ['Ocupado'] : [], 'etq' => [], 'fija' => false,
        ];
    }
    usort($items, fn ($a, $b) => [$a['ini'] ?? -1, $a['real'] ? 0 : 1] <=> [$b['ini'] ?? -1, $b['real'] ? 0 : 1]);
    return $items;
}

/* ---------- Hoy ---------- */

function hoy_ver(): void
{
    gcal_sincronizar();
    $ahora = ahora();
    $hoyIso = $ahora->format('Y-m-d');
    $dia = fecha_get('dia') ?? $hoyIso;
    $diaFecha = new DateTimeImmutable($dia);
    $plan = plan();

    // Mes del calendario: el del día elegido, o el que se pida con ?mes=AAAA-MM.
    $mesTexto = (string) ($_GET['mes'] ?? '');
    $mesIni = preg_match('/^\d{4}-\d{2}$/', $mesTexto) ? new DateTimeImmutable($mesTexto . '-01') : $diaFecha->modify('first day of this month');
    $mesIni = $mesIni->setTime(0, 0);
    $semanas = semanas_mes($mesIni);
    $primero = $semanas[0][0]->format('Y-m-d');
    $ultimo = end($semanas)[6]->format('Y-m-d');
    $eventos = eventos_por_dia(min($primero, $dia), max($ultimo, $dia));
    $items = elementos_dia($dia, $plan, $eventos, $hoyIso);

    // Lo que hay en cada día del calendario (para los puntos y el desplegable).
    $diasMes = [];
    foreach ($semanas as $semana) {
        foreach ($semana as $d) {
            $f = $d->format('Y-m-d');
            $diasMes[$f] = $f === $dia ? $items : elementos_dia($f, $plan, $eventos, $hoyIso);
        }
    }

    // Capacidad del día elegido.
    $capacidad = $plan['dias'][$dia] ?? null;
    if (!$capacidad) {
        $h = huecos_dia($diaFecha, $eventos[$dia] ?? []);
        $capacidad = ['jornada' => $h['jornada'], 'eventos' => $h['eventos'], 'libre' => $h['libre'], 'margen' => 0, 'tareas' => 0, 'sin_usar' => $h['libre']];
    }
    $llamadasMin = array_sum(array_map(fn ($i) => $i['min'], array_filter($items, fn ($i) => $i['tipo'] === 'llamada' && !$i['real'])));

    // Lo que tenía fecha de hoy (o estaba atrasado) y no cabe hoy.
    $noCaben = [];
    $atrasadas = 0;
    if ($dia === $hoyIso) {
        foreach ($plan['info'] as $id => $t) {
            if ($t['fecha'] && $t['fecha'] < $hoyIso) {
                $atrasadas++;
            }
            if ($t['fecha'] && $t['fecha'] <= $hoyIso && ($plan['tareas'][$id]['ultimo'] ?? '9999') > $hoyIso) {
                $noCaben[] = $t;
            }
        }
    }

    // Resumen: último día con tiempo apuntado antes de hoy.
    $anterior = null;
    if ($dia === $hoyIso) {
        $f = valor('SELECT DATE(MAX(inicio)) FROM registros_tiempo WHERE inicio < ?', [$hoyIso . ' 00:00:00']);
        if ($f) {
            $f = (string) $f;
            $anterior = [
                'fecha' => $f,
                'hechas' => (int) valor("SELECT COUNT(*) FROM tareas WHERE estado = 'hecha' AND DATE(hecha_en) = ?", [$f]),
                'sin_acabar' => (int) valor("SELECT COUNT(DISTINCT r.tarea_id) FROM registros_tiempo r JOIN tareas t ON t.id = r.tarea_id
                    WHERE DATE(r.inicio) = ? AND t.estado <> 'hecha' AND t.es_llamadas = 0", [$f]),
                'minutos' => intdiv(array_sum(array_map(fn ($r) => (int) $r['segundos'], registros_del_dia($f))), 60),
            ];
        }
    }

    // Tarea activa o, si no hay, la siguiente del plan de hoy.
    $enCurso = tarea_en_curso();
    $siguiente = null;
    if (!$enCurso && $dia === $hoyIso) {
        foreach ($items as $i) {
            if ($i['tarea_id'] && !$i['real'] && $i['tipo'] === 'tarea') {
                $siguiente = $plan['info'][$i['tarea_id']] + ['ini' => $i['ini'], 'min_hoy' => $i['min']];
                break;
            }
        }
    }

    $activos = "'" . implode("','", ESTADOS_ACTIVOS) . "'";
    $entregas = filas("SELECT p.*, c.nombre_comercial AS cliente_nombre
        FROM proyectos p LEFT JOIN clientes c ON c.id = p.cliente_id
        WHERE p.fecha_entrega IS NOT NULL AND p.estado IN ($activos) AND p.fecha_entrega <= ?
        ORDER BY p.fecha_entrega", [$ahora->modify('+14 days')->format('Y-m-d')]);
    foreach ($entregas as &$p) {
        $p['semaforo'] = semaforo_proyecto($p);
    }
    unset($p);

    $horario = horario_laboral();
    vista('hoy', [
        'titulo' => 'Hoy',
        'seccion' => 'hoy',
        'ahora' => $ahora,
        'hoyIso' => $hoyIso,
        'dia' => $dia,
        'diaFecha' => $diaFecha,
        'tramos' => $horario[(int) $diaFecha->format('N')],
        'items' => $items,
        'capacidad' => $capacidad,
        'llamadasMin' => $llamadasMin,
        'noCaben' => $noCaben,
        'atrasadas' => $atrasadas,
        'sinHueco' => array_map(fn ($id) => $plan['info'][$id], $plan['sin_hueco']),
        'mesIni' => $mesIni,
        'semanas' => $semanas,
        'diasMes' => $diasMes,
        'entregas' => $entregas,
        'pausas' => pausas_activas(),
        'enCurso' => $enCurso,
        'siguiente' => $siguiente,
        'anterior' => $anterior,
        'jornadaInicio' => jornada_inicio($hoyIso),
        'jornadaFin' => jornada_finalizada($hoyIso),
        'perfilVacio' => trim((string) valor('SELECT nombre_comercial FROM perfil_empresa WHERE id = 1')) === '',
        'hechasHoy' => (int) valor("SELECT COUNT(*) FROM tareas WHERE estado = 'hecha' AND DATE(hecha_en) = ?", [$hoyIso]),
        'hayProyectos' => (bool) valor('SELECT COUNT(*) FROM proyectos WHERE cliente_id IS NOT NULL'),
        'gcalError' => implode(' · ', gcal_errores()),
    ]);
}

/** Da por terminada la jornada de hoy: para el cronómetro y lo que quedaba pasa a los próximos días. */
function jornada_finalizar(): void
{
    $hoyIso = date('Y-m-d');
    transaccion(function () {
        parar_cronometro();
        parar_tareas_en_curso('1 = 1');
        guardar_ajuste('jornada_finalizada', date('Y-m-d H:i'));
    });
    $min = intdiv(array_sum(array_map(fn ($r) => (int) $r['segundos'], registros_del_dia($hoyIso))), 60);
    $hechas = (int) valor("SELECT COUNT(*) FROM tareas WHERE estado = 'hecha' AND DATE(hecha_en) = ?", [$hoyIso]);
    aviso('Jornada finalizada. Hoy: ' . formato_horas($min) . ' de trabajo y ' . $hechas . ($hechas === 1 ? ' tarea hecha' : ' tareas hechas') . '. Lo que quedaba pasa a los próximos días.');
    redirigir('/');
}

function jornada_reanudar(): void
{
    guardar_ajuste('jornada_finalizada', '');
    aviso('Jornada reanudada: el plan vuelve a contar con lo que queda de hoy.');
    redirigir('/');
}

/* ---------- Calendario ---------- */

/** Semanas (listas de DateTimeImmutable) que cubren el mes, empezando por el día que diga Ajustes. */
function semanas_mes(DateTimeImmutable $mes): array
{
    $orden = orden_dias_semana();
    $ini = $mes->modify('first day of this month');
    while ((int) $ini->format('N') !== $orden[0]) {
        $ini = $ini->modify('-1 day');
    }
    $fin = $mes->modify('last day of this month');
    $semanas = [];
    for ($d = $ini; $d <= $fin || count(end($semanas) ?: []) < 7; $d = $d->modify('+1 day')) {
        if (!$semanas || count(end($semanas)) === 7) {
            if ($d > $fin) {
                break;
            }
            $semanas[] = [];
        }
        $semanas[count($semanas) - 1][] = $d;
    }
    return $semanas;
}

function calendario_ver(): void
{
    gcal_sincronizar();
    $hoyIso = date('Y-m-d');
    $mesTexto = (string) ($_GET['mes'] ?? '');
    $mes = preg_match('/^\d{4}-\d{2}$/', $mesTexto) ? new DateTimeImmutable($mesTexto . '-01') : new DateTimeImmutable('first day of this month');
    $mes = $mes->setTime(0, 0);
    $semanas = semanas_mes($mes);
    $primero = $semanas[0][0]->format('Y-m-d');
    $ultimo = end($semanas)[6]->format('Y-m-d');
    $plan = plan();
    $eventos = eventos_por_dia($primero, $ultimo);
    $dias = [];
    foreach ($semanas as $semana) {
        foreach ($semana as $d) {
            $f = $d->format('Y-m-d');
            $dias[$f] = elementos_dia($f, $plan, $eventos, $hoyIso);
        }
    }
    // El fin de semana se oculta si no se usa: sin horario y sin nada ese mes.
    $horario = horario_laboral();
    $findeUsado = $horario[6] || $horario[7];
    foreach ($dias as $f => $items) {
        if ((int) (new DateTimeImmutable($f))->format('N') >= 6 && $items) {
            $findeUsado = true;
        }
    }
    $verFinde = isset($_GET['finde']) ? $_GET['finde'] === '1' : $findeUsado;
    vista('calendario', [
        'titulo' => 'Calendario',
        'seccion' => 'calendario',
        'mes' => $mes,
        'semanas' => $semanas,
        'dias' => $dias,
        'plan' => $plan,
        'hoyIso' => $hoyIso,
        'verFinde' => $verFinde,
        'findeUsado' => $findeUsado,
        'gcal' => gcal_conectado(),
        'gcalError' => implode(' · ', gcal_errores()),
    ]);
}

/* ---------- Kanban ---------- */

function kanban_ver(): void
{
    $ver = ($_GET['ver'] ?? 'tareas') === 'proyectos' ? 'proyectos' : 'tareas';
    $agrupar = in_array($_GET['agrupar'] ?? '', ['prioridad', 'proyecto'], true) ? $_GET['agrupar'] : 'estado';
    $hoyIso = date('Y-m-d');
    $columnas = [];
    if ($ver === 'tareas') {
        // Recurrentes futuras fuera, para no llenar el tablero. Hechas: solo las de los últimos 7 días.
        $tareas = filas("SELECT t.*, tt.nombre AS tipo_nombre, tt.icono AS tipo_icono, tt.clave AS tipo_clave,
                p.nombre AS proyecto_nombre, p.fecha_entrega, p.estado AS proyecto_estado, c.nombre_comercial AS cliente_nombre,
                p.pausa_motivo AS proyecto_pausa, p.entrega_fija,
                " . sql_cuentas_tarea() . "
            FROM tareas t
            JOIN tipos_tarea tt ON tt.id = t.tipo_tarea_id
            JOIN proyectos p ON p.id = t.proyecto_id
            LEFT JOIN clientes c ON c.id = p.cliente_id
            WHERE p.estado <> 'terminado'
              AND NOT (t.recurrencia_id IS NOT NULL AND t.fecha > ?)
              AND (t.estado <> 'hecha' OR t.hecha_en >= ?)
            ORDER BY FIELD(t.prioridad, 'prioritario', 'urgente_importante', 'urgente', 'importante', 'normal'), COALESCE(t.fecha, p.fecha_entrega, '9999-12-31'), p.id, t.orden, t.id",
            [$hoyIso, date('Y-m-d', strtotime('-7 days'))]);
        $reales = minutos_reales(array_column($tareas, 'id'));
        $plan = plan();
        foreach ($tareas as &$t) {
            $t['minutos_reales'] = $reales[(int) $t['id']] ?? 0;
            $t['restantes'] = minutos_restantes((int) $t['minutos_estimados'], $t['minutos_reales']);
            $t['plan'] = $plan['tareas'][(int) $t['id']] ?? null;
            $pp = ['pausa_motivo' => $t['proyecto_pausa'], 'estado' => $t['proyecto_estado'], 'entrega_fija' => $t['entrega_fija']];
            $t['pausada'] = pausa_proyecto($pp) !== null || !empty($t['servicio_pausa']);
            $t['semaforo'] = (ESTADOS_PROYECTO[$t['proyecto_estado']]['semaforo'] ?? false) && !semaforo_en_pausa($pp, $t['servicio_pausa']) ? semaforo_tarea($t, $t['fecha_entrega'], $t['restantes']) : null;
        }
        unset($t);
        if ($agrupar === 'estado') {
            foreach (ESTADOS_TAREA as $k => $nombre) {
                $columnas[$k] = ['nombre' => $nombre, 'items' => array_values(array_filter($tareas, fn ($t) => $t['estado'] === $k))];
            }
            $columnas['hecha']['nota'] = 'Últimos 7 días';
        } else {
            $pendientes = array_filter($tareas, fn ($t) => $t['estado'] !== 'hecha');
            if ($agrupar === 'prioridad') {
                foreach (PRIORIDADES as $k => $nombre) {
                    $columnas[$k] = ['nombre' => $nombre, 'items' => array_values(array_filter($pendientes, fn ($t) => $t['prioridad'] === $k))];
                }
            } else {
                foreach ($pendientes as $t) {
                    $columnas[$t['proyecto_id']] ??= ['nombre' => ($t['cliente_nombre'] ? $t['cliente_nombre'] . ' · ' : '') . $t['proyecto_nombre'], 'items' => []];
                    $columnas[$t['proyecto_id']]['items'][] = $t;
                }
            }
        }
    } else {
        $proyectos = filas("SELECT p.*, c.nombre_comercial AS cliente_nombre, tp.nombre AS tipo_nombre, tp.clave AS tipo_clave
            FROM proyectos p
            JOIN tipos_proyecto tp ON tp.id = p.tipo_proyecto_id
            LEFT JOIN clientes c ON c.id = p.cliente_id
            WHERE tp.clave <> 'propio' AND (p.estado <> 'terminado' OR p.terminado_en >= ?)
            ORDER BY COALESCE(p.fecha_entrega, '9999-12-31'), p.nombre", [date('Y-m-d', strtotime('-30 days'))]);
        foreach ($proyectos as &$p) {
            $p['recuento'] = recuento_proyecto((int) $p['id']);
            $p['semaforo'] = semaforo_proyecto($p);
        }
        unset($p);
        foreach (ESTADOS_PROYECTO as $k => $e) {
            $columnas[$k] = ['nombre' => $e['nombre'], 'items' => array_values(array_filter($proyectos, fn ($p) => $p['estado'] === $k))];
        }
        $columnas['terminado']['nota'] = 'Últimos 30 días';
    }
    vista('kanban', [
        'titulo' => 'Kanban',
        'seccion' => 'kanban',
        'ver' => $ver,
        'agrupar' => $agrupar,
        'columnas' => $columnas,
        'hoyIso' => $hoyIso,
    ]);
}

/* ---------- Gantt (escritorio) ---------- */

const GANTT_DIAS_MAX = 200;

function gantt_ver(): void
{
    $hoy = new DateTimeImmutable('today');
    $desde = fecha_get('desde') ? new DateTimeImmutable(fecha_get('desde')) : $hoy->modify('first day of this month');
    $sel = (int) ($_GET['proyecto'] ?? 0);
    $plan = plan();

    $donde = $sel ? 'p.id = ' . $sel : "p.estado <> 'terminado' AND tp.clave <> 'propio'";
    $proyectos = filas("SELECT p.*, c.nombre_comercial AS cliente_nombre, tp.clave AS tipo_clave
        FROM proyectos p JOIN tipos_proyecto tp ON tp.id = p.tipo_proyecto_id LEFT JOIN clientes c ON c.id = p.cliente_id
        WHERE $donde ORDER BY COALESCE(p.fecha_entrega, '9999-12-31'), p.nombre");
    $todos = filas("SELECT p.id, p.nombre, c.nombre_comercial AS cliente_nombre FROM proyectos p JOIN tipos_proyecto tp ON tp.id = p.tipo_proyecto_id
        LEFT JOIN clientes c ON c.id = p.cliente_id WHERE p.estado <> 'terminado' AND tp.clave <> 'propio' ORDER BY p.nombre");

    $ids = array_map(fn ($p) => (int) $p['id'], $proyectos);
    $tareas = $ids ? filas('SELECT t.*, tt.clave AS tipo_clave FROM tareas t JOIN tipos_tarea tt ON tt.id = t.tipo_tarea_id
        WHERE t.proyecto_id IN (' . implode(',', $ids) . ') AND NOT (t.recurrencia_id IS NOT NULL AND t.estado <> \'hecha\' AND t.fecha > CURDATE())
        ORDER BY t.orden, t.id') : [];
    $rangoReal = [];
    if ($tareas) {
        foreach (filas('SELECT tarea_id, MIN(DATE(inicio)) AS a, MAX(DATE(COALESCE(fin, NOW()))) AS b FROM registros_tiempo WHERE tarea_id IN (' . implode(',', array_column($tareas, 'id')) . ') GROUP BY tarea_id') as $r) {
            $rangoReal[(int) $r['tarea_id']] = [$r['a'], $r['b']];
        }
    }
    $maxFin = $desde->modify('+1 month -1 day')->format('Y-m-d');
    $filas = [];
    foreach ($proyectos as $p) {
        $lista = array_values(array_filter($tareas, fn ($t) => (int) $t['proyecto_id'] === (int) $p['id']));
        $barrasT = [];
        $previstoA = null;
        $previstoB = null;
        foreach ($lista as $t) {
            $id = (int) $t['id'];
            if ($t['estado'] === 'hecha') {
                [$a, $b] = $rangoReal[$id] ?? [substr((string) $t['hecha_en'], 0, 10), substr((string) $t['hecha_en'], 0, 10)];
            } elseif (isset($plan['tareas'][$id])) {
                $a = $plan['tareas'][$id]['primero'];
                $b = $plan['tareas'][$id]['ultimo'];
                if (isset($rangoReal[$id])) {
                    $a = min($a, $rangoReal[$id][0]);
                }
            } else {
                $a = $b = null;
            }
            if ($a && $t['estado'] !== 'hecha') {
                $previstoA = $previstoA ? min($previstoA, $a) : $a;
                $previstoB = $previstoB ? max($previstoB, $b) : $b;
            }
            $barrasT[] = ['t' => $t, 'a' => $a, 'b' => $b, 'fija' => (bool) $t['hora'] || $t['tipo_clave'] === 'fecha_fija'];
        }
        $a = $p['fecha_inicio'] ?: $previstoA;
        $b = $p['fecha_entrega'] ?: $previstoB;
        foreach ([$b, $previstoB] as $f) {
            if ($f && $f > $maxFin) {
                $maxFin = $f;
            }
        }
        $filas[] = [
            'p' => $p, 'a' => $a, 'b' => $b, 'previstoB' => $previstoB, 'tareas' => $barrasT,
            'semaforo' => semaforo_proyecto($p),
            'se_pasa' => $previstoB && $p['fecha_entrega'] && $previstoB > $p['fecha_entrega'],
        ];
    }
    $finVentana = $desde->modify('+1 month -1 day');
    $ampliar = isset($_GET['ampliar']);
    if ($ampliar) {
        $finVentana = max($finVentana, new DateTimeImmutable($maxFin));
    }
    $dias = min(GANTT_DIAS_MAX, (int) $desde->diff($finVentana)->format('%a') + 1);
    $finVentana = $desde->modify('+' . ($dias - 1) . ' days');
    vista('gantt', [
        'titulo' => 'Gantt',
        'seccion' => 'gantt',
        'desde' => $desde,
        'hasta' => $finVentana,
        'dias' => $dias,
        'filas' => $filas,
        'todos' => $todos,
        'sel' => $sel,
        'ampliar' => $ampliar,
        'hayMas' => $maxFin > $desde->modify('+1 month -1 day')->format('Y-m-d'),
        'hoyIso' => $hoy->format('Y-m-d'),
    ]);
}

/** Columna de la rejilla (1 = primer día de la ventana) o null si queda fuera. Recorta a la ventana. */
function gantt_columnas(?string $a, ?string $b, DateTimeImmutable $desde, int $dias): ?array
{
    if (!$a && !$b) {
        return null;
    }
    $a ??= $b;
    $b ??= $a;
    if ($b < $a) {
        [$a, $b] = [$b, $a];
    }
    $ini = (int) $desde->diff(new DateTimeImmutable($a))->format('%r%a');
    $fin = (int) $desde->diff(new DateTimeImmutable($b))->format('%r%a');
    if ($fin < 0 || $ini >= $dias) {
        return ['fuera' => $fin < 0 ? 'antes' : 'despues'];
    }
    return [
        'ini' => max(0, $ini) + 1, 'fin' => min($dias - 1, $fin) + 2,
        'corta_ini' => $ini < 0, 'corta_fin' => $fin >= $dias,
    ];
}

/** Cambio de fechas desde el Gantt (arrastrando el borde de la barra). */
function proyecto_fechas(int $id): void
{
    $p = proyecto($id);
    $datos = [];
    foreach (['fecha_inicio', 'fecha_entrega'] as $k) {
        if (isset($_POST[$k])) {
            $datos[$k] = leer_fecha($k);
        }
    }
    $ini = array_key_exists('fecha_inicio', $datos) ? $datos['fecha_inicio'] : $p['fecha_inicio'];
    $fin = array_key_exists('fecha_entrega', $datos) ? $datos['fecha_entrega'] : $p['fecha_entrega'];
    if (!$datos) {
        responder_json(['ok' => false, 'mensaje' => 'No hay cambios.']);
    }
    if ($ini && $fin && $fin < $ini) {
        responder_json(['ok' => false, 'mensaje' => 'La entrega no puede ser antes del inicio.']);
    }
    $datos['actualizado'] = date('Y-m-d H:i:s');
    actualizar('proyectos', $id, $datos);
    $m = '«' . $p['nombre'] . '»: inicio ' . ($ini ? fecha($ini) : 'sin fecha') . ', entrega ' . ($fin ? fecha($fin) : 'sin fecha') . '.';
    aviso($m);
    responder_json(['ok' => true, 'mensaje' => $m]);
}

/* ---------- Conexión con Google Calendar (varios calendarios) ---------- */

/** Lee nombre, color y casillas del formulario de un calendario. Devuelve [datos, errores]. */
function datos_calendario_post(bool $conUrl): array
{
    $errores = [];
    $datos = ['nombre' => mb_substr(entrada('nombre'), 0, 80)];
    if ($datos['nombre'] === '') {
        $errores['nombre'] = 'Ponle un nombre (por ejemplo, el mismo que en Google).';
    }
    $color = strtoupper(entrada('color'));
    $datos['color'] = color_valido($color) ? $color : COLOR_CALENDARIO_DEFECTO;
    $datos['ocupa'] = isset($_POST['ocupa']) ? 1 : 0;
    $datos['visible'] = isset($_POST['visible']) ? 1 : 0;
    $url = gcal_limpiar_url(entrada('url'));
    if ($conUrl || $url !== '') {
        if (!gcal_url_valida($url)) {
            $errores['url'] = 'Pega la «Dirección secreta en formato iCal» de ese calendario (empieza por https://calendar.google.com/calendar/ical/ y acaba en .ics).';
        } else {
            $datos['url'] = $url;
        }
    }
    return [$datos, $errores];
}

function calendario_crear(): void
{
    if (count(calendarios()) >= GCAL_MAX_CALENDARIOS) {
        aviso('Se pueden conectar como mucho ' . GCAL_MAX_CALENDARIOS . ' calendarios.', 'error');
        redirigir('/ajustes#conexiones');
    }
    [$datos, $errores] = datos_calendario_post(true);
    if (!$errores && valor('SELECT id FROM calendarios WHERE url = ?', [$datos['url']])) {
        $errores['url'] = 'Ese calendario ya está conectado.';
    }
    if ($errores) {
        recordar_formulario($errores);
        aviso('Revisa los campos marcados.', 'error');
        redirigir('/ajustes#conexiones');
    }
    $datos['orden'] = (int) valor('SELECT COALESCE(MAX(orden), 0) + 1 FROM calendarios');
    $datos['creado'] = date('Y-m-d H:i:s');
    $id = insertar('calendarios', $datos);
    $ok = gcal_sincronizar(true, $id);
    $c = fila('SELECT * FROM calendarios WHERE id = ?', [$id]);
    aviso($ok
        ? 'Calendario «' . $datos['nombre'] . '» conectado: ' . (int) valor('SELECT COUNT(*) FROM eventos_calendario WHERE calendario_id = ?', [$id]) . ' eventos leídos.'
        : 'Calendario «' . $datos['nombre'] . '» guardado, pero no se pudo leer: ' . $c['error'], $ok ? 'ok' : 'error');
    redirigir('/ajustes#conexiones');
}

function calendario(int $id): array
{
    return fila('SELECT * FROM calendarios WHERE id = ?', [$id]) ?? no_encontrado('Este calendario no existe.');
}

function calendario_guardar(int $id): void
{
    $c = calendario($id);
    [$datos, $errores] = datos_calendario_post(false);
    if (!$errores && isset($datos['url']) && valor('SELECT id FROM calendarios WHERE url = ? AND id <> ?', [$datos['url'], $id])) {
        $errores['url'] = 'Ese calendario ya está conectado.';
    }
    if ($errores) {
        aviso(implode(' ', $errores), 'error');
        redirigir('/ajustes#calendario-' . $id);
    }
    actualizar('calendarios', $id, $datos);
    if (isset($datos['url']) && $datos['url'] !== $c['url']) {
        $ok = gcal_sincronizar(true, $id);
        aviso($ok ? 'Calendario guardado y leído.' : 'Calendario guardado, pero no se pudo leer: ' . calendario($id)['error'], $ok ? 'ok' : 'error');
    } else {
        aviso('Calendario guardado.');
    }
    redirigir('/ajustes#calendario-' . $id);
}

function calendario_borrar(int $id): void
{
    $c = calendario($id);
    transaccion(function () use ($id) {
        consulta('DELETE FROM eventos_calendario WHERE calendario_id = ?', [$id]);
        consulta('DELETE FROM calendarios WHERE id = ?', [$id]);
    });
    aviso('Calendario «' . $c['nombre'] . '» desconectado. Se han borrado sus eventos guardados en la app.');
    redirigir('/ajustes#conexiones');
}

function calendario_mover(int $id): void
{
    calendario($id);
    mover_orden('calendarios', $id, entrada('direccion'));
    redirigir('/ajustes#conexiones');
}

function gcal_sincronizar_ahora(): void
{
    $ok = gcal_sincronizar(true);
    $errores = gcal_errores();
    aviso($ok ? 'Calendarios actualizados.' : 'No se pudieron leer todos: ' . implode(' · ', $errores), $ok ? 'ok' : 'error');
    redirigir(ruta_volver('/ajustes#conexiones'));
}
