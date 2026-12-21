<?php
// Reparto automático de huecos y semáforo.
//
// El plan se calcula al vuelo, día a día desde ahora:
//  1. Huecos del día = tramos del horario laboral (si es laborable) − eventos de Google que ocupan
//     − lo que ya ha pasado hoy.
//  2. Se reserva un margen (porcentaje de ajustes) al final del día para imprevistos y llamadas.
//  3. Se colocan, por este orden: las tareas con fecha y hora a su hora; la tarea en curso; la que
//     quedó a medias el día anterior; las tareas con fecha de ese día (y hoy, las atrasadas), primero las
//     de «Fecha fija»; y el resto: Prioritario, Urgente e importante y Urgente delante, y luego por fecha
//     de entrega del proyecto, Importante y orden.
//     Las madres con subtareas no entran: se colocan las hijas, para no contar el tiempo dos veces.
//  4. Las tareas largas siguen al día siguiente. Las marcadas «no partir» (una página web) no se
//     reparten en varios días: esperan a un día donde quepan enteras.
// No se guarda: cambia con cada registro del cronómetro, cada evento y cada tarea.

const ESTADOS_SIN_PLAN = ['presupuesto_enviado', 'presupuesto_rechazado', 'terminado'];
// Además quedan fuera del plan los proyectos y servicios en pausa y los proyectos en Revisión de cliente
// (fase 7). «Esperando pago» sigue en el plan.
const RANGO_PRIORIDAD = ['prioritario' => 0, 'urgente_importante' => 1, 'urgente' => 2, 'importante' => 3, 'normal' => 4];
const PLAN_DIAS_MAX = 366;

function minutos_de_hora(string $hora): int
{
    [$h, $m] = array_map('intval', explode(':', $hora));
    return $h * 60 + $m;
}

function hora_de_minutos(int $min): string
{
    return intdiv($min, 60) . ':' . str_pad((string) ($min % 60), 2, '0', STR_PAD_LEFT);
}

/** Resta un intervalo [a, b) de una lista de intervalos. */
function restar_intervalo(array $intervalos, int $a, int $b): array
{
    $res = [];
    foreach ($intervalos as [$x, $y]) {
        if ($b <= $x || $a >= $y) {
            $res[] = [$x, $y];
            continue;
        }
        if ($a > $x) {
            $res[] = [$x, $a];
        }
        if ($b < $y) {
            $res[] = [$b, $y];
        }
    }
    return $res;
}

function suma_intervalos(array $intervalos): int
{
    return array_sum(array_map(fn ($i) => $i[1] - $i[0], $intervalos));
}

/** Eventos de Google que ocupan, por día y en minutos del día: ['Y-m-d' => [[ini, fin, titulo], ...]]. */
function eventos_por_dia(string $desde, string $hasta): array
{
    $res = [];
    foreach (eventos_entre($desde . ' 00:00:00', $hasta . ' 23:59:59') as $e) {
        $ini = new DateTimeImmutable($e['inicio']);
        $fin = new DateTimeImmutable($e['fin']);
        for ($d = $ini->setTime(0, 0); $d < $fin; $d = $d->modify('+1 day')) {
            $finDia = $d->modify('+1 day');
            $a = intdiv(max($ini, $d)->getTimestamp() - $d->getTimestamp(), 60);
            $b = intdiv(min($fin, $finDia)->getTimestamp() - $d->getTimestamp(), 60);
            if ($b > $a) {
                $res[$d->format('Y-m-d')][] = ['ini' => $a, 'fin' => $b, 'titulo' => $e['titulo'], 'todo_el_dia' => (int) $e['todo_el_dia'], 'ocupa' => (int) $e['ocupa'],
                    'calendario' => $e['calendario'] ?? 'Google Calendar', 'color' => $e['color'] ?? COLOR_CALENDARIO_DEFECTO];
            }
        }
    }
    return $res;
}

/**
 * Huecos libres de un día (antes del margen), minutos ocupados por eventos dentro del horario y capacidad.
 * $desdeMin: para hoy, no cuenta lo que ya ha pasado.
 */
function huecos_dia(DateTimeImmutable $dia, array $eventosDia, ?int $desdeMin = null): array
{
    static $horario = null;
    $horario ??= horario_laboral();
    $intervalos = [];
    if (es_laborable($dia)) {
        foreach ($horario[(int) $dia->format('N')] as $t) {
            $intervalos[] = [minutos_de_hora($t['inicio']), minutos_de_hora($t['fin'])];
        }
    }
    $jornada = suma_intervalos($intervalos);
    if ($desdeMin !== null) {
        $intervalos = restar_intervalo($intervalos, 0, $desdeMin);
    }
    $antes = suma_intervalos($intervalos);
    foreach ($eventosDia as $e) {
        if ($e['ocupa']) {
            $intervalos = restar_intervalo($intervalos, $e['ini'], $e['fin']);
        }
    }
    return ['huecos' => $intervalos, 'jornada' => $jornada, 'eventos' => $antes - suma_intervalos($intervalos), 'libre' => suma_intervalos($intervalos)];
}

/** Tareas pendientes que entran en el plan, con lo que les queda. */
function tareas_para_plan(): array
{
    $excluir = "'" . implode("','", ESTADOS_SIN_PLAN) . "'";
    $tareas = filas("SELECT t.id, t.proyecto_id, t.nombre, t.estado, t.prioridad, t.prioritaria, t.urgente, t.importante, t.fecha_fija, t.minutos_estimados, t.fecha, t.hora,
            t.orden, t.no_partir, t.es_llamadas, t.recurrencia_id, tt.clave AS tipo_clave, tt.icono AS tipo_icono, tt.nombre AS tipo_nombre,
            p.nombre AS proyecto_nombre, p.fecha_entrega, c.nombre_comercial AS cliente_nombre,
            -- «No antes de»: el más tardío entre el inicio del proyecto y el de la tarea.
            CASE WHEN t.fecha_inicio IS NULL THEN p.fecha_inicio WHEN p.fecha_inicio IS NULL THEN t.fecha_inicio
                 ELSE GREATEST(t.fecha_inicio, p.fecha_inicio) END AS fecha_inicio
        FROM tareas t
        JOIN tipos_tarea tt ON tt.id = t.tipo_tarea_id
        JOIN proyectos p ON p.id = t.proyecto_id
        LEFT JOIN clientes c ON c.id = p.cliente_id
        LEFT JOIN proyecto_servicios ps ON ps.id = t.proyecto_servicio_id
        WHERE t.estado <> 'hecha' AND p.estado NOT IN ($excluir)
          -- En pausa (fase 7): el proyecto entero, su servicio o el proyecto en Revisión de cliente.
          AND p.pausa_motivo IS NULL AND p.estado <> 'revision_cliente' AND ps.pausa_motivo IS NULL
          -- Una madre con subtareas no entra: se colocan sus hijas (su tiempo es la suma de ellas).
          AND NOT EXISTS (SELECT 1 FROM tareas h WHERE h.padre_id = t.id)");
    $reales = minutos_reales(array_column($tareas, 'id'));
    foreach ($tareas as &$t) {
        $t['minutos_reales'] = $reales[(int) $t['id']] ?? 0;
        $t['restantes'] = minutos_restantes((int) $t['minutos_estimados'], $t['minutos_reales']);
    }
    return array_values(array_filter($tareas, fn ($t) => $t['restantes'] > 0));
}

/**
 * Calcula el plan. $cambios: [tarea_id => ['fecha' => 'Y-m-d']] para simular un cambio sin guardarlo
 * (lo usa el arrastre del calendario para comprobar si cabe).
 * $ahora: para las pruebas.
 */
function plan_calcular(array $cambios = [], ?DateTimeImmutable $ahora = null, ?array $tareas = null): array
{
    $ahora ??= new DateTimeImmutable('now');
    $hoy = $ahora->setTime(0, 0);
    $hoyIso = $hoy->format('Y-m-d');
    $ahoraMin = (int) (ceil(minutos_de_hora($ahora->format('H:i')) / 5) * 5);
    if (jornada_finalizada($hoyIso)) {
        $ahoraMin = 1440; // Jornada finalizada: hoy ya no se coloca nada más.
    }
    $margenPct = max(0, min(50, (int) ajuste('margen_diario')));

    $tareas ??= tareas_para_plan();
    foreach ($tareas as &$t) {
        if (isset($cambios[(int) $t['id']])) {
            $t = array_merge($t, $cambios[(int) $t['id']]);
        }
    }
    unset($t);

    // Clasificación inicial.
    $conHora = [];   // fecha => [tareas a su hora]
    $fijadas = [];   // fecha => [tareas de ese día]
    $bolsa = [];     // el resto
    $enCurso = null;
    foreach ($tareas as $t) {
        $t['pendientes'] = $t['restantes'];
        if ($t['estado'] === 'en_curso') {
            $enCurso = $t;
            continue;
        }
        $f = $t['fecha'];
        if ($f && $f >= $hoyIso && $t['hora'] && !($f === $hoyIso && minutos_de_hora($t['hora']) < $ahoraMin)) {
            $conHora[$f][] = $t;
        } elseif ($f && $f > $hoyIso) {
            $fijadas[$f][] = $t;
        } elseif ($f) {
            $fijadas[$hoyIso][] = $t; // hoy o atrasada
        } else {
            $bolsa[] = $t;
        }
    }
    // En cada día van primero las de «Fecha fija»; después, por etiquetas.
    $porPrioridad = fn ($a, $b) => [empty($a['fecha_fija']) ? 1 : 0, RANGO_PRIORIDAD[$a['prioridad']] ?? 4, $a['fecha'] ?? '', (int) $a['proyecto_id'], (int) $a['orden'], (int) $a['id']]
        <=> [empty($b['fecha_fija']) ? 1 : 0, RANGO_PRIORIDAD[$b['prioridad']] ?? 4, $b['fecha'] ?? '', (int) $b['proyecto_id'], (int) $b['orden'], (int) $b['id']];
    foreach ($fijadas as &$lista) {
        usort($lista, $porPrioridad);
    }
    unset($lista);
    // Sin fecha: Prioritario, Urgente e importante y Urgente pasan delante (en ese orden); el resto,
    // por entrega del proyecto y después Importante antes que sin etiqueta.
    $rango = fn ($t) => RANGO_PRIORIDAD[$t['prioridad']] ?? 4;
    usort($bolsa, fn ($a, $b) => [
        min($rango($a), 3), $a['fecha_entrega'] ?: '9999-12-31', $rango($a), (int) $a['proyecto_id'], (int) $a['orden'], (int) $a['id'],
    ] <=> [
        min($rango($b), 3), $b['fecha_entrega'] ?: '9999-12-31', $rango($b), (int) $b['proyecto_id'], (int) $b['orden'], (int) $b['id'],
    ]);

    $ultimaFecha = max(array_merge([$hoyIso], array_keys($conHora), array_keys($fijadas)));
    $eventos = eventos_por_dia($hoyIso, $hoy->modify('+' . PLAN_DIAS_MAX . ' days')->format('Y-m-d'));

    $dias = [];
    $resumen = [];       // tarea_id => primero, ultimo, fin, colocados
    $arrastre = [];      // tareas que pasan al día siguiente con preferencia
    $pendientes = count($tareas);
    $colocar = function (array &$t, array &$huecos, string $fecha, array &$bloques, bool $entera) use (&$resumen): int {
        $necesita = $t['pendientes'];
        if ($entera && suma_intervalos($huecos) < $necesita) {
            return 0;
        }
        $puesto = 0;
        foreach ($huecos as $i => [$a, $b]) {
            if ($necesita <= 0) {
                break;
            }
            $usa = min($b - $a, $necesita);
            if ($usa <= 0) {
                continue;
            }
            $bloques[] = ['tipo' => 'tarea', 'tarea_id' => (int) $t['id'], 'ini' => $a, 'fin' => $a + $usa];
            $huecos[$i][0] += $usa;
            $necesita -= $usa;
            $puesto += $usa;
        }
        $huecos = array_values(array_filter($huecos, fn ($h) => $h[1] > $h[0]));
        if ($puesto > 0) {
            $id = (int) $t['id'];
            $resumen[$id]['primero'] ??= $fecha;
            $resumen[$id]['ultimo'] = $fecha;
            $resumen[$id]['colocados'] = ($resumen[$id]['colocados'] ?? 0) + $puesto;
            $ultimo = end($bloques);
            $resumen[$id]['fin'] = $fecha . ' ' . hora_de_minutos($ultimo['fin']);
            $t['pendientes'] -= $puesto;
        }
        return $puesto;
    };

    for ($n = 0; $n < PLAN_DIAS_MAX; $n++) {
        $dia = $hoy->modify("+$n days");
        $fecha = $dia->format('Y-m-d');
        if ($n > 0 && $fecha > $ultimaFecha && !$bolsa && !$arrastre && !$enCurso) {
            break;
        }
        $h = huecos_dia($dia, $eventos[$fecha] ?? [], $n === 0 ? $ahoraMin : null);
        $huecos = $h['huecos'];
        $bloques = [];

        // 1. Tareas a su hora (citas, sesiones de fotos): se ponen aunque no haya hueco.
        foreach ($conHora[$fecha] ?? [] as $t) {
            $ini = minutos_de_hora($t['hora']);
            $bloques[] = ['tipo' => 'tarea', 'tarea_id' => (int) $t['id'], 'ini' => $ini, 'fin' => $ini + $t['pendientes'], 'a_su_hora' => true];
            $huecos = restar_intervalo($huecos, $ini, $ini + $t['pendientes']);
            $id = (int) $t['id'];
            $resumen[$id] = ['primero' => $fecha, 'ultimo' => $fecha, 'colocados' => $t['pendientes'], 'fin' => $fecha . ' ' . hora_de_minutos($ini + $t['pendientes'])];
        }

        // 2. Margen al final del día.
        $libre = suma_intervalos($huecos);
        $margen = (int) (round($libre * $margenPct / 100 / 5) * 5);
        $util = $huecos;
        $quitar = $margen;
        for ($i = count($util) - 1; $i >= 0 && $quitar > 0; $i--) {
            $q = min($quitar, $util[$i][1] - $util[$i][0]);
            $util[$i][1] -= $q;
            $quitar -= $q;
        }
        $util = array_values(array_filter($util, fn ($x) => $x[1] > $x[0]));

        // 3. Cola del día.
        if ($enCurso) {
            $colocar($enCurso, $util, $fecha, $bloques, false);
            if ($enCurso['pendientes'] <= 0) {
                $enCurso = null;
            }
        }
        $cola = array_merge($arrastre, $fijadas[$fecha] ?? []);
        $arrastre = [];
        foreach ($cola as $t) {
            $entera = (int) $t['no_partir'] === 1 && $t['pendientes'] <= $libre - $margen;
            $colocar($t, $util, $fecha, $bloques, $entera);
            if ($t['pendientes'] > 0) {
                $arrastre[] = $t;
            }
        }
        $siguen = [];
        foreach ($bolsa as $t) {
            $puede = !$t['fecha_inicio'] || $t['fecha_inicio'] <= $fecha;
            if ($puede && $util) {
                // Una tarea «no partir» espera a un día donde quepa entera (si cabe en un día vacío).
                $entera = (int) $t['no_partir'] === 1 && $t['pendientes'] <= $libre - $margen;
                $empezada = isset($resumen[(int) $t['id']]);
                $colocar($t, $util, $fecha, $bloques, $entera && !$empezada);
            }
            if ($t['pendientes'] > 0) {
                // Si ya se empezó, sigue mañana antes que las demás.
                if (isset($resumen[(int) $t['id']])) {
                    $arrastre[] = $t;
                } else {
                    $siguen[] = $t;
                }
            }
        }
        $bolsa = $siguen;

        usort($bloques, fn ($a, $b) => $a['ini'] <=> $b['ini']);
        $usado = array_sum(array_map(fn ($b) => $b['fin'] - $b['ini'], $bloques));
        $dias[$fecha] = [
            'jornada' => $h['jornada'],
            'eventos' => $h['eventos'],
            'libre' => $h['libre'],
            'margen' => $margen,
            'tareas' => $usado,
            'sin_usar' => max(0, $h['libre'] - $margen - $usado),
            'bloques' => $bloques,
        ];
    }

    $info = [];
    foreach ($tareas as $t) {
        $info[(int) $t['id']] = $t;
    }
    $sinHueco = array_merge($bolsa, $arrastre, $enCurso ? [$enCurso] : []);
    return ['dias' => $dias, 'tareas' => $resumen, 'info' => $info, 'sin_hueco' => array_map(fn ($t) => (int) $t['id'], $sinHueco), 'eventos' => $eventos];
}

/** Plan de la petición actual (se calcula una vez). */
function plan(): array
{
    static $plan = null;
    return $plan ??= plan_calcular();
}

/**
 * Minutos libres de trabajo desde ahora hasta el final de $fecha: horario laboral menos eventos de Google.
 * Es el «tiempo libre» del semáforo (sin margen y sin descontar otras tareas).
 */
function minutos_libres_hasta(string $fecha, ?DateTimeImmutable $ahora = null): int
{
    static $acumulado = [];
    $ahora ??= new DateTimeImmutable('now');
    $hoy = $ahora->setTime(0, 0);
    $hoyIso = $hoy->format('Y-m-d');
    if ($fecha < $hoyIso) {
        return 0;
    }
    $clave = $ahora->format('Y-m-d H:i');
    if (!isset($acumulado[$clave][$fecha])) {
        $eventos = eventos_por_dia($hoyIso, $fecha);
        $total = 0;
        $ahoraMin = jornada_finalizada($hoyIso) ? 1440 : minutos_de_hora($ahora->format('H:i'));
        for ($d = $hoy; $d->format('Y-m-d') <= $fecha; $d = $d->modify('+1 day')) {
            $f = $d->format('Y-m-d');
            $total += huecos_dia($d, $eventos[$f] ?? [], $f === $hoyIso ? $ahoraMin : null)['libre'];
            $acumulado[$clave][$f] = $total;
        }
    }
    return $acumulado[$clave][$fecha];
}

/**
 * Semáforo: razón = trabajo restante ÷ tiempo libre hasta la fecha.
 * Devuelve null si no aplica (sin fecha, estados sin semáforo).
 */
function semaforo(int $restante, ?string $fecha, ?DateTimeImmutable $ahora = null): ?array
{
    if (!$fecha) {
        return null;
    }
    $ahora ??= new DateTimeImmutable('now');
    $hoy = $ahora->setTime(0, 0);
    $dias = (int) $hoy->diff(new DateTimeImmutable($fecha))->format('%r%a');
    $libre = minutos_libres_hasta($fecha, $ahora);
    if ($restante <= 0) {
        $razon = 0.0;
    } elseif ($libre <= 0) {
        $razon = INF;
    } else {
        $razon = $restante / $libre;
    }
    $color = is_infinite($razon) ? 'rojo' : color_semaforo($razon, max(0, $dias));
    $titulo = ['verde' => 'Tiempo de sobra', 'amarillo' => 'Tiempo justo', 'rojo' => 'No llega'][$color];
    $cuando = $dias < 0 ? 'la fecha ya pasó (' . fecha($fecha) . ')' : 'hasta el ' . fecha($fecha);
    $texto = $titulo . '. Quedan ' . formato_horas($restante) . ' de trabajo y hay ' . formato_horas($libre) . ' libres ' . $cuando . '.';
    return ['color' => $color, 'razon' => $razon, 'restante' => $restante, 'libre' => $libre, 'dias' => $dias, 'texto' => $texto];
}

/** Trabajo restante por proyecto (minutos), según el cronómetro. */
function restante_por_proyecto(): array
{
    static $res = null;
    if ($res === null) {
        $res = [];
        $tareas = filas("SELECT id, proyecto_id, minutos_estimados FROM tareas WHERE estado <> 'hecha'");
        $reales = minutos_reales(array_column($tareas, 'id'));
        foreach ($tareas as $t) {
            $res[(int) $t['proyecto_id']] = ($res[(int) $t['proyecto_id']] ?? 0) + minutos_restantes((int) $t['minutos_estimados'], $reales[(int) $t['id']] ?? 0);
        }
    }
    return $res;
}

function semaforo_proyecto(array $p): ?array
{
    if (!(ESTADOS_PROYECTO[$p['estado']]['semaforo'] ?? false) || empty($p['fecha_entrega']) || semaforo_en_pausa($p)) {
        return null;
    }
    return semaforo(restante_por_proyecto()[(int) $p['id']] ?? 0, $p['fecha_entrega']);
}

/** Semáforo de una tarea: contra su fecha o, si no tiene, contra la entrega del proyecto. */
function semaforo_tarea(array $t, ?string $entregaProyecto, int $restante): ?array
{
    if ($t['estado'] === 'hecha') {
        return null;
    }
    return semaforo($restante, $t['fecha'] ?: $entregaProyecto);
}
