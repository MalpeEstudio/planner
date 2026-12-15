<?php
// Cronómetro: cada tramo de trabajo es un registro (inicio, fin). Solo hay uno abierto a la vez,
// el de la tarea en curso. Pasar una tarea a «En curso» lo abre; pausarla o terminarla lo cierra.

/** Tarea en curso con su registro abierto (o null). */
function tarea_en_curso(): ?array
{
    return fila("SELECT t.id, t.nombre, t.minutos_estimados, t.proyecto_id, t.prioridad, t.prioritaria, t.urgente, t.importante,
            t.fecha_fija, t.hora, p.nombre AS proyecto_nombre,
            c.nombre_comercial AS cliente_nombre, r.inicio AS registro_inicio
        FROM tareas t
        JOIN proyectos p ON p.id = t.proyecto_id
        LEFT JOIN clientes c ON c.id = p.cliente_id
        LEFT JOIN registros_tiempo r ON r.tarea_id = t.id AND r.fin IS NULL
        WHERE t.estado = 'en_curso'
        ORDER BY r.inicio DESC LIMIT 1") ?: null;
}

/**
 * Hora (H:i) a la que se dio por finalizada la jornada de ese día, o null. Se guarda en el ajuste
 * `jornada_finalizada` como «Y-m-d H:i». Con la jornada finalizada el plan no coloca nada más ese día.
 */
function jornada_finalizada(string $fecha): ?string
{
    $v = ajuste('jornada_finalizada');
    return str_starts_with($v, $fecha . ' ') ? substr($v, 11, 5) : null;
}

/** Hora (H:i) del primer registro de tiempo del día, o null. */
function jornada_inicio(string $fecha): ?string
{
    $v = valor('SELECT MIN(inicio) FROM registros_tiempo WHERE inicio BETWEEN ? AND ?', [$fecha . ' 00:00:00', $fecha . ' 23:59:59']);
    return $v ? substr((string) $v, 11, 5) : null;
}

/** Cierra todos los registros abiertos (como mucho debería haber uno). */
function parar_cronometro(): void
{
    consulta('UPDATE registros_tiempo SET fin = GREATEST(inicio, NOW()) WHERE fin IS NULL');
}

/** Abre un registro para la tarea, cerrando antes cualquier otro. */
function empezar_cronometro(int $tareaId): void
{
    parar_cronometro();
    insertar('registros_tiempo', ['tarea_id' => $tareaId, 'inicio' => date('Y-m-d H:i:s')]);
}

/** Segundos trabajados en una tarea, contando el registro abierto hasta ahora. */
function segundos_reales(int $tareaId): int
{
    return (int) valor('SELECT COALESCE(SUM(TIMESTAMPDIFF(SECOND, inicio, COALESCE(fin, NOW()))), 0) FROM registros_tiempo WHERE tarea_id = ?', [$tareaId]);
}

/** Minutos reales de varias tareas a la vez: [tarea_id => minutos]. */
function minutos_reales(array $ids = []): array
{
    $donde = $ids ? 'WHERE tarea_id IN (' . implode(',', array_map('intval', $ids)) . ')' : '';
    $res = [];
    foreach (filas("SELECT tarea_id, SUM(TIMESTAMPDIFF(SECOND, inicio, COALESCE(fin, NOW()))) AS s FROM registros_tiempo $donde GROUP BY tarea_id") as $f) {
        $res[(int) $f['tarea_id']] = intdiv((int) $f['s'], 60);
    }
    return $res;
}

/** Lo que queda de una tarea: estimado menos lo trabajado, redondeado hacia arriba a 5 min. Nunca negativo. */
function minutos_restantes(int $estimados, int $reales): int
{
    $resto = $estimados - $reales;
    return $resto <= 0 ? 0 : (int) (ceil($resto / 5) * 5);
}

/** «1:05» a partir de segundos (horas:minutos). */
function reloj(int $segundos): string
{
    $m = intdiv(max(0, $segundos), 60);
    return intdiv($m, 60) . ':' . str_pad((string) ($m % 60), 2, '0', STR_PAD_LEFT);
}

/** Registros de un día, agrupados por tarea, para mostrar el tiempo real en días pasados. */
function registros_del_dia(string $fecha): array
{
    return filas("SELECT r.tarea_id, t.nombre, t.estado, t.prioridad, t.prioritaria, t.urgente, t.importante, t.fecha_fija, t.hora, t.es_llamadas, tt.clave AS tipo_clave, p.nombre AS proyecto_nombre,
            c.nombre_comercial AS cliente_nombre, MIN(r.inicio) AS inicio, MAX(COALESCE(r.fin, NOW())) AS fin,
            SUM(TIMESTAMPDIFF(SECOND, GREATEST(r.inicio, ?), LEAST(COALESCE(r.fin, NOW()), ?))) AS segundos
        FROM registros_tiempo r
        JOIN tareas t ON t.id = r.tarea_id
        JOIN tipos_tarea tt ON tt.id = t.tipo_tarea_id
        JOIN proyectos p ON p.id = t.proyecto_id
        LEFT JOIN clientes c ON c.id = p.cliente_id
        WHERE r.inicio < ? AND COALESCE(r.fin, NOW()) > ?
        GROUP BY r.tarea_id, t.nombre, t.estado, t.prioridad, t.prioritaria, t.urgente, t.importante, t.fecha_fija, t.hora, t.es_llamadas, tt.clave, p.nombre, c.nombre_comercial
        ORDER BY inicio", [$fecha . ' 00:00:00', $fecha . ' 23:59:59', $fecha . ' 23:59:59', $fecha . ' 00:00:00']);
}
