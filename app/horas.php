<?php
declare(strict_types=1);

/** 90 -> "1,5 h"; 20 -> "20 min"; 0 -> "0 h" */
function formato_horas(int $minutos): string
{
    if ($minutos > 0 && $minutos < 60) {
        return $minutos . ' min';
    }
    if ($minutos % 15 !== 0) {
        // Con llamadas de 5 o 10 min, «83 h 5 min» se lee mejor que «83,08 h».
        return intdiv($minutos, 60) . ' h ' . ($minutos % 60) . ' min';
    }
    $h = $minutos / 60;
    $texto = rtrim(rtrim(number_format($h, 2, ',', '.'), '0'), ',');
    return $texto . ' h';
}

/** Valor para un campo de edición de horas: 90 -> "1,5"; 20 -> "0,33" */
function horas_campo(?int $minutos): string
{
    if ($minutos === null) {
        return '';
    }
    return rtrim(rtrim(number_format($minutos / 60, 2, ',', ''), '0'), ',');
}

function redondear_arriba(int|float $minutos, int $paso): int
{
    $paso = max(1, $paso);
    // Se resta un margen mínimo para que 360.0000001 no suba un paso por error de coma flotante.
    return (int) (ceil(($minutos - 1e-6) / $paso) * $paso);
}

/**
 * Minutos de una tarea de plantilla para unos valores de parámetro.
 * Fórmula: fijos + minutos_por_bloque × (valor + unidades_extra) ÷ unidades_por_bloque,
 * redondeado hacia arriba al paso del tipo de tarea.
 *
 * @param array $tarea fila de plantilla_tareas (con parametro_clave y paso_min)
 * @param array $valores clave de parámetro => valor
 */
function minutos_tarea_plantilla(array $tarea, array $valores): int
{
    $minutos = (int) $tarea['minutos'];
    if (!empty($tarea['parametro_clave'])) {
        $valor = (float) ($valores[$tarea['parametro_clave']] ?? 0);
        $unidades = max(1, (int) $tarea['unidades_por_bloque']);
        $variable = (int) $tarea['minutos_por_bloque'] * ($valor + (int) $tarea['unidades_extra']) / $unidades;
        $minutos += (int) redondear_arriba(max(0, $variable), (int) ($tarea['paso_min'] ?? 15));
    }
    return $minutos;
}

/** Texto que explica cómo se calculan las horas de una tarea de plantilla. */
function explicar_horas_plantilla(array $tarea): string
{
    if (empty($tarea['parametro_clave'])) {
        return formato_horas((int) $tarea['minutos']) . ' fijas';
    }
    $unidad = $tarea['parametro_unidad'] ?: $tarea['parametro_etiqueta'];
    $porBloque = formato_horas((int) $tarea['minutos_por_bloque']);
    $u = (int) $tarea['unidades_por_bloque'];
    $txt = $u === 1
        ? "$porBloque por " . singular($unidad)
        : "$porBloque por cada $u $unidad";
    if ((int) $tarea['unidades_extra'] > 0) {
        $txt .= ' (+' . (int) $tarea['unidades_extra'] . ')';
    }
    if ((int) $tarea['minutos'] > 0) {
        $txt = formato_horas((int) $tarea['minutos']) . ' + ' . $txt;
    }
    if ((int) $tarea['una_por_unidad'] === 1) {
        $txt .= ' · una tarea por ' . singular($unidad);
    }
    return $txt;
}

function singular(string $palabra): string
{
    $mapa = ['páginas' => 'página', 'fotos' => 'foto', 'segundos' => 'segundo', 'minutos' => 'minuto', 'horas' => 'hora', 'unidades' => 'unidad'];
    return $mapa[mb_strtolower($palabra)] ?? preg_replace('/s$/u', '', $palabra);
}
