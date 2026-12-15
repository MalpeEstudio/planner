<?php
// Google Calendar en solo lectura, a través de la «dirección secreta en formato iCal» de cada calendario.
// Se pueden conectar varios calendarios (tabla calendarios), cada uno con su dirección, nombre y color.
// La app descarga los .ics (a la vez), despliega los eventos repetidos y guarda una copia en eventos_calendario.
// No escribe nunca en Google.

const GCAL_MINUTOS_CACHE = 15;
const GCAL_DIAS_ATRAS = 62;
const GCAL_DIAS_ADELANTE = 400;
const GCAL_MAX_BYTES = 8 * 1024 * 1024;
const GCAL_MAX_REPETICIONES = 2000;
const GCAL_MAX_CALENDARIOS = 30;
const COLOR_CALENDARIO_DEFECTO = '#3B6FD8';

/** Calendarios conectados, en orden. [] si aún no existe la tabla (antes de actualizar la base de datos). */
function calendarios(): array
{
    try {
        return filas('SELECT * FROM calendarios ORDER BY orden, id');
    } catch (PDOException) {
        return [];
    }
}

function gcal_conectado(): bool
{
    return calendarios() !== [];
}

/** Errores de lectura: «Nombre: error» por cada calendario que falla. */
function gcal_errores(): array
{
    $res = [];
    foreach (calendarios() as $c) {
        if ($c['error'] !== '') {
            $res[] = $c['nombre'] . ': ' . $c['error'];
        }
    }
    return $res;
}

/** Solo direcciones https de Google Calendar: evita que la app pida otras direcciones (o la red interna). */
function gcal_url_valida(string $url): bool
{
    $p = parse_url($url);
    return ($p['scheme'] ?? '') === 'https'
        && in_array(strtolower($p['host'] ?? ''), ['calendar.google.com', 'www.google.com'], true)
        && str_contains($p['path'] ?? '', '/calendar/ical/')
        && str_ends_with($p['path'] ?? '', '.ics');
}

/** Pasa «webcal://» a «https://» (Google a veces la da así) y quita espacios. */
function gcal_limpiar_url(string $url): string
{
    return (string) preg_replace('#^webcal://#i', 'https://', trim($url));
}

/**
 * Lee los calendarios que llevan más de GCAL_MINUTOS_CACHE minutos sin leerse (o todos, si se fuerza;
 * o solo $soloId). Las descargas van a la vez. No lanza errores: cada calendario guarda el suyo.
 * Devuelve true si todos los leídos han ido bien.
 */
function gcal_sincronizar(bool $forzar = false, ?int $soloId = null): bool
{
    $pendientes = [];
    foreach (calendarios() as $c) {
        if ($soloId !== null && (int) $c['id'] !== $soloId) {
            continue;
        }
        if (!$forzar && $c['actualizado'] && strtotime($c['actualizado']) > time() - GCAL_MINUTOS_CACHE * 60) {
            continue;
        }
        $pendientes[(int) $c['id']] = $c;
    }
    if (!$pendientes) {
        return true;
    }
    $respuestas = gcal_descargar_varios(array_map(fn ($c) => $c['url'], $pendientes));
    $desde = (new DateTimeImmutable('today'))->modify('-' . GCAL_DIAS_ATRAS . ' days');
    $hasta = (new DateTimeImmutable('today'))->modify('+' . GCAL_DIAS_ADELANTE . ' days');
    $todoBien = true;
    foreach ($pendientes as $id => $c) {
        try {
            [$ics, $error] = $respuestas[$id];
            if ($error !== null) {
                throw new RuntimeException($error);
            }
            $eventos = ics_eventos($ics, $desde, $hasta);
            transaccion(function () use ($eventos, $id) {
                consulta('DELETE FROM eventos_calendario WHERE calendario_id = ?', [$id]);
                foreach ($eventos as $e) {
                    insertar('eventos_calendario', [
                        'calendario_id' => $id,
                        'uid' => mb_substr($e['uid'], 0, 255),
                        'titulo' => mb_substr($e['titulo'], 0, 255),
                        'inicio' => $e['inicio']->format('Y-m-d H:i:s'),
                        'fin' => $e['fin']->format('Y-m-d H:i:s'),
                        'todo_el_dia' => $e['todo_el_dia'] ? 1 : 0,
                        'ocupa' => $e['ocupa'] ? 1 : 0,
                    ]);
                }
                actualizar('calendarios', $id, ['actualizado' => date('Y-m-d H:i:s'), 'error' => '']);
            });
        } catch (Throwable $e) {
            // Se conservan los eventos anteriores de ese calendario. El error se ve en Ajustes > Conexiones.
            // Se apunta la hora para no reintentar en cada petición.
            actualizar('calendarios', $id, ['actualizado' => date('Y-m-d H:i:s'), 'error' => mb_substr($e->getMessage(), 0, 250)]);
            $todoBien = false;
        }
    }
    return $todoBien;
}

/** Comprueba la respuesta de Google. Devuelve el texto de error, o null si es un iCal. */
function gcal_error_respuesta(string|false $cuerpo, int $codigo, string $errorRed): ?string
{
    if ($cuerpo === false) {
        return 'No se pudo conectar con Google' . ($errorRed !== '' ? ': ' . $errorRed : '.');
    }
    if ($codigo === 404 || $codigo === 403 || $codigo === 401) {
        return "Google no da acceso a esa dirección (código $codigo). Puede que la dirección secreta se haya restablecido o que el calendario no sea tuyo.";
    }
    if ($codigo >= 400 || $codigo === 0 && $cuerpo === '') {
        return "Google respondió con un error (código $codigo).";
    }
    if (!str_contains($cuerpo, 'BEGIN:VCALENDAR')) {
        return 'La respuesta no es un calendario iCal.';
    }
    return null;
}

/** Descarga un calendario. Lanza RuntimeException si falla. */
function gcal_descargar(string $url): string
{
    [$cuerpo, $error] = gcal_descargar_varios([0 => $url])[0];
    if ($error !== null) {
        throw new RuntimeException($error);
    }
    return $cuerpo;
}

/** Descarga varias direcciones a la vez. Devuelve [clave => [cuerpo o '', error o null]]. */
function gcal_descargar_varios(array $urls): array
{
    $res = [];
    foreach ($urls as $k => $url) {
        if (!gcal_url_valida($url)) {
            $res[$k] = ['', 'La dirección no es una dirección iCal de Google Calendar.'];
        }
    }
    $validas = array_diff_key($urls, $res);
    if (!$validas) {
        return $res;
    }
    if (!function_exists('curl_multi_init')) {
        foreach ($validas as $k => $url) {
            $ctx = stream_context_create(['http' => ['timeout' => 15, 'follow_location' => 0, 'ignore_errors' => true, 'user_agent' => 'Planner/' . VERSION_APP]]);
            $cuerpo = @file_get_contents($url, false, $ctx, 0, GCAL_MAX_BYTES);
            $codigo = 0;
            foreach ($http_response_header ?? [] as $h) {
                if (preg_match('#^HTTP/\S+\s+(\d{3})#', $h, $m)) {
                    $codigo = (int) $m[1];
                }
            }
            $error = gcal_error_respuesta($cuerpo, $codigo, '');
            $res[$k] = [$error === null ? (string) $cuerpo : '', $error];
        }
        return $res;
    }
    $multi = curl_multi_init();
    $manejadores = [];
    foreach ($validas as $k => $url) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_USERAGENT => 'Planner/' . VERSION_APP,
            CURLOPT_NOPROGRESS => false,
            CURLOPT_PROGRESSFUNCTION => fn ($c, $total, $bajado) => $bajado > GCAL_MAX_BYTES ? 1 : 0,
        ]);
        curl_multi_add_handle($multi, $ch);
        $manejadores[$k] = $ch;
    }
    do {
        $estado = curl_multi_exec($multi, $activos);
        if ($activos) {
            curl_multi_select($multi, 1.0);
        }
    } while ($activos && $estado === CURLM_OK);
    $resultados = [];
    while ($info = curl_multi_info_read($multi)) {
        $resultados[spl_object_id($info['handle'])] = (int) $info['result'];
    }
    foreach ($manejadores as $k => $ch) {
        $codigoCurl = $resultados[spl_object_id($ch)] ?? CURLE_OK;
        $cuerpo = $codigoCurl !== CURLE_OK ? false : (string) curl_multi_getcontent($ch);
        $error = gcal_error_respuesta($cuerpo, (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE), $codigoCurl !== CURLE_OK ? curl_strerror($codigoCurl) : '');
        $res[$k] = [$error === null ? $cuerpo : '', $error];
        curl_multi_remove_handle($multi, $ch);
        curl_close($ch);
    }
    curl_multi_close($multi);
    return $res;
}

/**
 * Eventos guardados que se solapan con [desde, hasta), de los calendarios visibles, con el nombre y el color
 * de su calendario. «ocupa» solo vale 1 si el evento está como ocupado y su calendario cuenta como tiempo ocupado.
 */
function eventos_entre(string $desde, string $hasta): array
{
    try {
        return filas('SELECT e.id, e.uid, e.titulo, e.inicio, e.fin, e.todo_el_dia, (e.ocupa AND c.ocupa) AS ocupa,
                c.id AS calendario_id, c.nombre AS calendario, c.color
            FROM eventos_calendario e JOIN calendarios c ON c.id = e.calendario_id
            WHERE c.visible = 1 AND e.inicio < ? AND e.fin > ? ORDER BY e.todo_el_dia DESC, e.inicio', [$hasta, $desde]);
    } catch (PDOException) {
        // Base de datos sin actualizar todavía.
        return [];
    }
}

/* ---------- Lector de iCal (RFC 5545, lo que usa Google) ---------- */

/** Líneas desplegadas: [nombre, parámetros, valor]. */
function ics_lineas(string $ics): array
{
    $ics = str_replace(["\r\n", "\r"], "\n", $ics);
    $ics = preg_replace("/\n[ \t]/", '', $ics); // líneas partidas
    $res = [];
    foreach (explode("\n", $ics) as $l) {
        if ($l === '' || !preg_match('/^([A-Za-z0-9-]+)((?:;[^:]*)?):(.*)$/s', $l, $m)) {
            continue;
        }
        $params = [];
        if ($m[2] !== '') {
            foreach (preg_split('/;(?=(?:[^"]*"[^"]*")*[^"]*$)/', substr($m[2], 1)) as $p) {
                [$k, $v] = array_pad(explode('=', $p, 2), 2, '');
                $params[strtoupper($k)] = trim($v, '"');
            }
        }
        $res[] = [strtoupper($m[1]), $params, $m[3]];
    }
    return $res;
}

function ics_texto(string $v): string
{
    return strtr($v, ['\\n' => ' ', '\\N' => ' ', '\\,' => ',', '\\;' => ';', '\\\\' => '\\']);
}

/** Fecha de una propiedad. Devuelve [DateTimeImmutable en la zona de la app, es_fecha_sin_hora]. */
function ics_fecha(string $valor, array $params, ?DateTimeZone $zonaDefecto = null): array
{
    $local = new DateTimeZone(date_default_timezone_get());
    $valor = trim($valor);
    if (($params['VALUE'] ?? '') === 'DATE' || preg_match('/^\d{8}$/', $valor)) {
        $d = DateTimeImmutable::createFromFormat('!Ymd', substr($valor, 0, 8), $local);
        if (!$d) {
            throw new RuntimeException("Fecha no válida: $valor");
        }
        return [$d, true];
    }
    if (str_ends_with($valor, 'Z')) {
        $zona = new DateTimeZone('UTC');
        $valor = substr($valor, 0, -1);
    } else {
        $zona = $zonaDefecto ?? $local;
        if (!empty($params['TZID'])) {
            try {
                $zona = new DateTimeZone(preg_replace('#^/.*?/#', '', $params['TZID']));
            } catch (Exception) {
                $zona = $local;
            }
        }
    }
    $d = DateTimeImmutable::createFromFormat('Ymd\THis', substr($valor, 0, 15), $zona);
    if (!$d) {
        throw new RuntimeException("Fecha no válida: $valor");
    }
    return [$d->setTimezone($local), false];
}

/** Duración ISO de iCal (P1DT2H30M, -PT15M...) en segundos. */
function ics_duracion(string $v): int
{
    if (!preg_match('/^([+-])?P(?:(\d+)W)?(?:(\d+)D)?(?:T(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?)?$/', trim($v), $m)) {
        return 0;
    }
    $s = ((int) ($m[2] ?? 0)) * 604800 + ((int) ($m[3] ?? 0)) * 86400 + ((int) ($m[4] ?? 0)) * 3600 + ((int) ($m[5] ?? 0)) * 60 + (int) ($m[6] ?? 0);
    return ($m[1] ?? '') === '-' ? -$s : $s;
}

/**
 * Eventos del .ics que caen entre $desde y $hasta, con las repeticiones desplegadas.
 * Cada evento: uid, titulo, inicio, fin (DateTimeImmutable), todo_el_dia, ocupa.
 * Los eventos de todo el día no ocupan (en Google salen como «disponible» por defecto).
 */
function ics_eventos(string $ics, DateTimeImmutable $desde, DateTimeImmutable $hasta): array
{
    $vevents = [];
    $actual = null;
    $anidado = 0;
    foreach (ics_lineas($ics) as [$n, $p, $v]) {
        if ($n === 'BEGIN' && strtoupper($v) === 'VEVENT') {
            $actual = ['props' => [], 'exdate' => []];
            continue;
        }
        if ($actual === null) {
            continue;
        }
        if ($n === 'BEGIN') {
            $anidado++; // VALARM dentro del evento: se ignora
            continue;
        }
        if ($n === 'END') {
            if ($anidado > 0) {
                $anidado--;
            } elseif (strtoupper($v) === 'VEVENT') {
                $vevents[] = $actual;
                $actual = null;
            }
            continue;
        }
        if ($anidado > 0) {
            continue;
        }
        if ($n === 'EXDATE') {
            foreach (explode(',', $v) as $x) {
                $actual['exdate'][] = [$x, $p];
            }
        } else {
            $actual['props'][$n] ??= [$p, $v];
        }
    }

    // Excepciones de eventos repetidos (RECURRENCE-ID): sustituyen a la ocurrencia original.
    $excepciones = [];
    $base = [];
    foreach ($vevents as $ev) {
        $pr = $ev['props'];
        if (!isset($pr['DTSTART'])) {
            continue;
        }
        if (isset($pr['RECURRENCE-ID'])) {
            [$rid] = ics_fecha($pr['RECURRENCE-ID'][1], $pr['RECURRENCE-ID'][0]);
            $excepciones[($pr['UID'][1] ?? '') . '|' . $rid->format('Y-m-d H:i')] = true;
        }
        $base[] = $ev;
    }

    $res = [];
    foreach ($base as $ev) {
        $pr = $ev['props'];
        if (strtoupper($pr['STATUS'][1] ?? '') === 'CANCELLED') {
            continue;
        }
        $uid = $pr['UID'][1] ?? md5(serialize($pr));
        [$inicio, $diaEntero] = ics_fecha($pr['DTSTART'][1], $pr['DTSTART'][0]);
        if (isset($pr['DTEND'])) {
            [$fin] = ics_fecha($pr['DTEND'][1], $pr['DTEND'][0]);
        } elseif (isset($pr['DURATION'])) {
            $fin = $inicio->modify(ics_duracion($pr['DURATION'][1]) . ' seconds');
        } else {
            $fin = $diaEntero ? $inicio->modify('+1 day') : $inicio;
        }
        $duracion = max(0, $fin->getTimestamp() - $inicio->getTimestamp());
        $transparente = strtoupper($pr['TRANSP'][1] ?? ($diaEntero ? 'TRANSPARENT' : 'OPAQUE')) === 'TRANSPARENT';
        $titulo = ics_texto($pr['SUMMARY'][1] ?? '(Sin título)');

        $inicios = [$inicio];
        if (isset($pr['RRULE']) && !isset($pr['RECURRENCE-ID'])) {
            $excluir = [];
            foreach ($ev['exdate'] as [$x, $xp]) {
                try {
                    [$xd] = ics_fecha($x, $xp);
                    $excluir[$xd->format('Y-m-d H:i')] = true;
                } catch (RuntimeException) {
                }
            }
            $inicios = [];
            foreach (rrule_desplegar($pr['RRULE'][1], $inicio, $hasta, $desde->modify('-' . (intdiv($duracion, 86400) + 1) . ' days')) as $d) {
                $clave = $d->format('Y-m-d H:i');
                if (!isset($excluir[$clave]) && !isset($excepciones[$uid . '|' . $clave])) {
                    $inicios[] = $d;
                }
            }
        }
        foreach ($inicios as $i) {
            $f = $diaEntero
                ? $i->modify('+' . max(1, (int) round($duracion / 86400)) . ' days')
                : $i->modify("+$duracion seconds");
            if ($f <= $desde || $i >= $hasta) {
                continue;
            }
            $res[] = ['uid' => $uid, 'titulo' => $titulo, 'inicio' => $i, 'fin' => $f, 'todo_el_dia' => $diaEntero, 'ocupa' => !$diaEntero && !$transparente];
        }
    }
    usort($res, fn ($a, $b) => $a['inicio'] <=> $b['inicio']);
    return $res;
}

/**
 * Despliega una RRULE desde $inicio hasta $hasta. Admite FREQ DAILY, WEEKLY, MONTHLY y YEARLY con
 * INTERVAL, COUNT, UNTIL, BYDAY (con posición en mensual: 1MO, -1FR), BYMONTHDAY y BYMONTH.
 */
function rrule_desplegar(string $regla, DateTimeImmutable $inicio, DateTimeImmutable $hasta, ?DateTimeImmutable $desde = null): array
{
    $r = [];
    foreach (explode(';', $regla) as $parte) {
        [$k, $v] = array_pad(explode('=', $parte, 2), 2, '');
        $r[strtoupper($k)] = strtoupper($v);
    }
    $freq = $r['FREQ'] ?? '';
    $intervalo = max(1, (int) ($r['INTERVAL'] ?? 1));
    $cuenta = isset($r['COUNT']) ? (int) $r['COUNT'] : null;
    $hastaRegla = null;
    if (isset($r['UNTIL'])) {
        [$hastaRegla, $soloFecha] = ics_fecha($r['UNTIL'], []);
        if ($soloFecha) {
            $hastaRegla = $hastaRegla->setTime(23, 59, 59);
        }
    }
    $limite = $hastaRegla && $hastaRegla < $hasta ? $hastaRegla : $hasta;
    $dias = ['MO' => 1, 'TU' => 2, 'WE' => 3, 'TH' => 4, 'FR' => 5, 'SA' => 6, 'SU' => 7];
    $byday = [];
    foreach (array_filter(explode(',', $r['BYDAY'] ?? '')) as $b) {
        if (preg_match('/^([+-]?\d+)?(MO|TU|WE|TH|FR|SA|SU)$/', $b, $m)) {
            $byday[] = [$m[1] === '' ? null : (int) $m[1], $dias[$m[2]]];
        }
    }
    $bymonthday = array_map('intval', array_filter(explode(',', $r['BYMONTHDAY'] ?? '')));
    $bymonth = array_map('intval', array_filter(explode(',', $r['BYMONTH'] ?? '')));
    $hora = [(int) $inicio->format('H'), (int) $inicio->format('i'), (int) $inicio->format('s')];

    $res = [];
    $n = 0;
    // $n cuenta todas las ocurrencias (para COUNT); solo se guardan las que llegan a la ventana.
    $anadir = function (DateTimeImmutable $d) use (&$res, &$n, $inicio, $limite, $cuenta, $desde): bool {
        if ($d < $inicio) {
            return true;
        }
        if ($d > $limite || ($cuenta !== null && $n >= $cuenta) || count($res) >= GCAL_MAX_REPETICIONES) {
            return false;
        }
        $n++;
        if ($desde === null || $d >= $desde) {
            $res[] = $d;
        }
        return true;
    };

    if (!in_array($freq, ['DAILY', 'WEEKLY', 'MONTHLY', 'YEARLY'], true)) {
        return [$inicio];
    }
    // Se avanza periodo a periodo; en cada periodo se generan las fechas en orden.
    $periodo = $inicio;
    if ($freq === 'WEEKLY') {
        $periodo = $inicio->modify('-' . ((int) $inicio->format('N') - 1) . ' days'); // lunes de esa semana
    } elseif ($freq === 'MONTHLY') {
        $periodo = $inicio->modify('first day of this month');
    } elseif ($freq === 'YEARLY') {
        $periodo = $inicio->setDate((int) $inicio->format('Y'), 1, 1);
    }
    for ($vuelta = 0; $vuelta < 200000 && $periodo <= $limite; $vuelta++) {
        $candidatas = [];
        if ($freq === 'DAILY') {
            $candidatas = [$periodo];
        } elseif ($freq === 'WEEKLY') {
            $ds = $byday ? array_column($byday, 1) : [(int) $inicio->format('N')];
            sort($ds);
            foreach ($ds as $d) {
                $candidatas[] = $periodo->modify('+' . ($d - 1) . ' days');
            }
        } elseif ($freq === 'MONTHLY' || $freq === 'YEARLY') {
            $meses = $freq === 'MONTHLY' ? [(int) $periodo->format('n')] : ($bymonth ?: [(int) $inicio->format('n')]);
            foreach ($meses as $mes) {
                $primero = $periodo->setDate((int) $periodo->format('Y'), $mes, 1);
                $ultimoDia = (int) $primero->format('t');
                $diasMes = [];
                if ($bymonthday) {
                    foreach ($bymonthday as $md) {
                        $dia = $md > 0 ? $md : $ultimoDia + $md + 1;
                        if ($dia >= 1 && $dia <= $ultimoDia) {
                            $diasMes[] = $dia;
                        }
                    }
                } elseif ($byday) {
                    foreach ($byday as [$pos, $dsem]) {
                        $coinciden = [];
                        for ($dia = 1; $dia <= $ultimoDia; $dia++) {
                            if ((int) $primero->setDate((int) $primero->format('Y'), $mes, $dia)->format('N') === $dsem) {
                                $coinciden[] = $dia;
                            }
                        }
                        if ($pos === null) {
                            array_push($diasMes, ...$coinciden);
                        } else {
                            $i = $pos > 0 ? $pos - 1 : count($coinciden) + $pos;
                            if (isset($coinciden[$i])) {
                                $diasMes[] = $coinciden[$i];
                            }
                        }
                    }
                } else {
                    $dia = (int) $inicio->format('j');
                    if ($dia <= $ultimoDia) {
                        $diasMes[] = $dia;
                    }
                }
                sort($diasMes);
                foreach (array_unique($diasMes) as $dia) {
                    $candidatas[] = $primero->setDate((int) $primero->format('Y'), $mes, $dia);
                }
            }
        }
        foreach ($candidatas as $c) {
            $c = $c->setTime(...$hora);
            if ($freq === 'DAILY' && $bymonth && !in_array((int) $c->format('n'), $bymonth, true)) {
                continue;
            }
            if ($freq === 'DAILY' && $byday && !in_array((int) $c->format('N'), array_column($byday, 1), true)) {
                continue;
            }
            if (!$anadir($c)) {
                return $res;
            }
        }
        $periodo = match ($freq) {
            'DAILY' => $periodo->modify("+$intervalo days"),
            'WEEKLY' => $periodo->modify('+' . (7 * $intervalo) . ' days'),
            'MONTHLY' => $periodo->modify("+$intervalo months"),
            'YEARLY' => $periodo->modify("+$intervalo years"),
        };
    }
    return $res;
}
