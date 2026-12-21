<?php
declare(strict_types=1);

/** Valores de partida. Lo guardado en la tabla `ajustes` tiene prioridad. */
const AJUSTES_DEFECTO = [
    // Formato
    'formato_fecha' => 'dd/mm/aaaa',
    'formato_hora' => '24',
    'semana_empieza' => 'lunes',
    // Semáforo: razón = trabajo restante ÷ tiempo libre
    'semaforo_dias_cerca' => '5',
    'semaforo_verde_cerca' => '0.6',
    'semaforo_verde_lejos' => '0.8',
    'semaforo_amarillo' => '1',
    // Festivos fijos (MM-DD) que no cuentan como laborables. Por defecto, los nacionales de fecha fija.
    'festivos' => '01-01,01-06,05-01,08-15,10-12,11-01,12-06,12-08,12-25',
    // Plan del día: parte de la jornada que se deja libre para imprevistos y llamadas (%).
    'margen_diario' => '15',
    // Facturación del proyecto (fase 6): coste de una hora de trabajo (€), para Coste = horas reales × coste por hora.
    'coste_hora' => '0',
    // Google Calendar (solo lectura) por su dirección secreta iCal.
    // Mensajes
    'mensajes_breves' => '1',
    'confeti' => '0',
    // Avisos (se usarán en la fase de Avisos y PWA)
    'aviso_tarea_min' => '5',
    'aviso_llamada_min' => '15',
    'aviso_dias_sin_avanzar' => '5',
    'aviso_dias_esperando_pago' => '7',
    'aviso_dias_revision_cliente' => '3',
];

function ajuste(string $clave): string
{
    static $cache = null;
    if ($cache === null || isset($GLOBALS['_ajustes_sucios'])) {
        unset($GLOBALS['_ajustes_sucios']);
        $cache = [];
        try {
            foreach (filas('SELECT clave, valor FROM ajustes') as $f) {
                $cache[$f['clave']] = (string) $f['valor'];
            }
        } catch (PDOException) {
            // Antes de instalar no existe la tabla: valen los de partida.
        }
    }
    return $cache[$clave] ?? (AJUSTES_DEFECTO[$clave] ?? '');
}

function guardar_ajuste(string $clave, string $valor): void
{
    consulta(
        'INSERT INTO ajustes (clave, valor) VALUES (?, ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)',
        [$clave, $valor]
    );
    $GLOBALS['_ajustes_sucios'] = true;
}

function ajuste_bool(string $clave): bool
{
    return ajuste($clave) === '1';
}

/**
 * Color del semáforo para una razón trabajo/tiempo y los días que faltan a la entrega.
 * Devuelve 'verde', 'amarillo' o 'rojo'.
 */
function color_semaforo(float $razon, int $diasHastaEntrega): string
{
    $limiteVerde = $diasHastaEntrega <= (int) ajuste('semaforo_dias_cerca')
        ? (float) ajuste('semaforo_verde_cerca')
        : (float) ajuste('semaforo_verde_lejos');
    if ($razon <= $limiteVerde) {
        return 'verde';
    }
    if ($razon <= (float) ajuste('semaforo_amarillo')) {
        return 'amarillo';
    }
    return 'rojo';
}

/** Tramos del horario laboral agrupados por día (1 = lunes ... 7 = domingo). */
function horario_laboral(): array
{
    $dias = array_fill_keys(range(1, 7), []);
    foreach (filas('SELECT * FROM horario_laboral ORDER BY dia_semana, inicio') as $t) {
        $dias[(int) $t['dia_semana']][] = $t;
    }
    return $dias;
}

/** Minutos de trabajo de un día según sus tramos. */
function minutos_tramos(array $tramos): int
{
    $total = 0;
    foreach ($tramos as $t) {
        $total += intdiv(strtotime('1970-01-01 ' . $t['fin'] . ' UTC') - strtotime('1970-01-01 ' . $t['inicio'] . ' UTC'), 60);
    }
    return $total;
}
