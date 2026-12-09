<?php
declare(strict_types=1);

/* Presupuestos: numeración, cálculo de importes, textos del pie y HTML del PDF (A4). */

const PLANES_PAGO = [
    'dos_pagos' => 'Dos pagos (al aceptar y al terminar)',
    'mensual' => 'Pago mensual',
    'fraccionado' => 'Dividir en varios pagos',
];
const MODOS_FRACCIONADO = [
    'iguales' => 'Partes iguales',
    'porcentajes' => 'Porcentajes',
    'importes' => 'Importe de cada pago',
];

/** Siguiente número del año de $fecha: P26-001, P26-002... (vuelve a 001 cada 1 de enero). */
function siguiente_numero_presupuesto(string $fecha): array
{
    $anio = (int) substr($fecha, 2, 2);
    $sec = (int) valor('SELECT COALESCE(MAX(secuencia), 0) + 1 FROM presupuestos WHERE anio = ?', [$anio]);
    return [$anio, $sec, numero_presupuesto($anio, $sec)];
}

function numero_presupuesto(int $anio, int $secuencia): string
{
    return sprintf('P%02d-%03d', $anio, $secuencia);
}

/** Importe de una línea: precio unitario × cantidad. */
function importe_linea(array $l): float
{
    return round((float) $l['precio'] * (float) $l['cantidad'], 2);
}

/** Precio unitario de la calculadora: personas × horas × €/hora. */
function precio_calculadora(?float $personas, ?float $horas, ?float $precioHora): float
{
    return round(($personas ?? 1) * ($horas ?? 0) * ($precioHora ?? 0), 2);
}

/**
 * Cuentas del presupuesto. Las opciones solo suman si están elegidas.
 * Devuelve subtotal, descuento parcial, descuento total, total, si quedan opciones sin elegir
 * y el importe final de cada línea que cuenta (con los descuentos repartidos en proporción).
 */
function calculo_presupuesto(array $p, array $lineas): array
{
    $cuentan = array_values(array_filter($lineas, fn ($l) => !(int) $l['opcion'] || (int) $l['elegida']));
    $subtotal = round(array_sum(array_map('importe_linea', $cuentan)), 2);
    $parcial = round($subtotal * (float) $p['descuento_pct'] / 100, 2);
    $fijo = round(min((float) $p['descuento_importe'], $subtotal - $parcial), 2);
    $total = round($subtotal - $parcial - $fijo, 2);
    $finales = [];
    foreach ($cuentan as $l) {
        $finales[(int) ($l['id'] ?? 0)] = $subtotal > 0 ? round(importe_linea($l) * $total / $subtotal, 2) : 0.0;
    }
    return [
        'subtotal' => $subtotal,
        'parcial' => $parcial,
        'fijo' => $fijo,
        'total' => $total,
        'opciones_sin_elegir' => (bool) array_filter($lineas, fn ($l) => (int) $l['opcion'] && !(int) $l['elegida']),
        'finales' => $finales,
    ];
}

/** Detalle del pago fraccionado, normalizado. */
function detalle_plan(array $p): array
{
    $d = json_decode((string) ($p['plan_detalle'] ?? ''), true);
    $d = is_array($d) ? $d : [];
    $n = max(2, min(12, (int) ($d['n'] ?? 3)));
    return [
        'n' => $n,
        'modo' => isset(MODOS_FRACCIONADO[$d['modo'] ?? '']) ? $d['modo'] : 'iguales',
        'valores' => array_slice(array_pad(array_map('floatval', (array) ($d['valores'] ?? [])), $n, 0.0), 0, $n),
        'cuando' => array_slice(array_pad(array_map('strval', (array) ($d['cuando'] ?? [])), $n, ''), 0, $n),
        'mensual' => isset($d['mensual']) && $d['mensual'] !== null ? (float) $d['mensual'] : null,
    ];
}

/** Frase de las condiciones de pago para el pie del presupuesto. */
function texto_plan_pago(array $p, float $total): string
{
    $d = detalle_plan($p);
    switch ($p['plan_pago']) {
        case 'mensual':
            $importe = $d['mensual'] ?? $total;
            return 'Pago mensual de ' . euros($importe) . ' + IVA, sin fecha de fin. Se revisa cada 6 meses.';
        case 'fraccionado':
            $partes = [];
            foreach (range(0, $d['n'] - 1) as $i) {
                $valor = match ($d['modo']) {
                    'iguales' => euros(round($total / $d['n'], 2)),
                    'porcentajes' => numero_campo($d['valores'][$i]) . ' %',
                    default => euros($d['valores'][$i]),
                };
                $partes[] = ($i + 1) . '.º ' . $valor . ($d['cuando'][$i] !== '' ? ' (' . $d['cuando'][$i] . ')' : '');
            }
            return 'Pago en ' . $d['n'] . ' plazos: ' . implode('; ', $partes) . '.';
        default:
            $ini = (int) $p['pago_inicial_pct'];
            return $ini . ' % al aceptar el presupuesto y ' . (100 - $ini) . ' % al terminar el trabajo.';
    }
}

/** Comprueba el plan fraccionado: los porcentajes suman 100 y los importes, el total. Devuelve un error o ''. */
function error_plan_pago(array $p, float $total, bool $mostrarTotal): string
{
    if ($p['plan_pago'] !== 'fraccionado') {
        return '';
    }
    $d = detalle_plan($p);
    if ($d['modo'] === 'porcentajes' && abs(array_sum($d['valores']) - 100) > 0.01) {
        return 'Los porcentajes de los pagos suman ' . numero_campo(array_sum($d['valores'])) . ' %, no 100 %.';
    }
    if ($d['modo'] === 'importes' && $mostrarTotal && abs(array_sum($d['valores']) - $total) > 0.01) {
        return 'Los pagos suman ' . euros(array_sum($d['valores'])) . ' y el total es ' . euros($total) . '.';
    }
    return '';
}

function lineas_presupuesto(int $id): array
{
    return filas('SELECT * FROM presupuesto_lineas WHERE presupuesto_id = ? ORDER BY orden, id', [$id]);
}

/** CSS común de los PDF según la plantilla. */
function css_documento(array $plantilla): string
{
    [$famTit, $cssTit] = css_fuente($plantilla['fuente_titulos']);
    [$famTxt, $cssTxt] = css_fuente($plantilla['fuente_texto']);
    $c = fn (string $k) => color_valido((string) $plantilla[$k]) ? $plantilla[$k] : '#000000';
    return $cssTit . $cssTxt
        . "body{font-family:$famTxt;color:{$c('color_texto')};}"
        . "h1,h2,h3,.tit{font-family:$famTit;color:{$c('color_principal')};}"
        . ".principal{color:{$c('color_principal')};}.fondo-principal{background:{$c('color_principal')};color:{$c('color_fondo')};}"
        . ".fondo-secundario{background:{$c('color_secundario')};}.borde-principal{border-color:{$c('color_principal')};}";
}

/** HTML del presupuesto para Dompdf. $p puede venir de la base de datos o ser un ejemplo. */
function html_presupuesto(array $p, array $lineas, array $plantilla): string
{
    $perfil = perfil_doc();
    $cliente = $p['cliente'] ?? (fila('SELECT * FROM clientes WHERE id = ?', [$p['cliente_id']]) ?? []);
    $cuenta = $p['cuenta_id'] ? fila('SELECT * FROM cuentas_bancarias WHERE id = ?', [$p['cuenta_id']]) : null;
    return capturar_vista('pdf/presupuesto', [
        'p' => $p,
        'lineas' => $lineas,
        'calc' => calculo_presupuesto($p, $lineas),
        'plantilla' => $plantilla,
        'css' => css_documento($plantilla),
        'logo' => logo_data_uri((int) $plantilla['logo']),
        'perfil' => $perfil,
        'cliente' => $cliente,
        'cuenta' => $cuenta,
    ]);
}

/* ---------- Ejemplo para ver una plantilla ---------- */

function presupuesto_de_ejemplo(?int $plantillaId): array
{
    return [
        'id' => 0, 'numero' => 'P' . date('y') . '-000', 'fecha' => date('Y-m-d'), 'estado' => 'borrador',
        'cliente_id' => 0, 'cliente' => ['nombre_comercial' => 'Cliente de ejemplo', 'razon_social' => 'Cliente de Ejemplo, S.L.', 'nif' => 'B00000000', 'direccion' => "Calle Mayor, 1\n06800 Mérida (Badajoz)"],
        'info_concepto' => 'Identidad y web', 'info_fecha' => date('m/Y'), 'info_lugar' => 'Mérida',
        'observaciones' => 'Este es un presupuesto de ejemplo para ver cómo queda la plantilla.',
        'descuento_pct' => 0, 'descuento_concepto' => 'Patrocinio', 'descuento_importe' => 100, 'mostrar_total' => 1,
        'validez_dias' => 30, 'plan_pago' => 'dos_pagos', 'pago_inicial_pct' => 40, 'plan_detalle' => null,
        'cuenta_id' => $plantillaId ? valor('SELECT cuenta_id FROM plantillas_documento WHERE id = ?', [$plantillaId]) : null,
    ];
}

function lineas_de_ejemplo(): array
{
    return [
        ['id' => 1, 'servicio_nombre' => 'Logotipo', 'descripcion' => 'Diseño de logotipo', 'notas' => 'Tres propuestas iniciales y dos rondas de revisiones.', 'precio' => 600, 'cantidad' => 1, 'opcion' => 0, 'elegida' => 0, 'calculadora' => 0],
        ['id' => 2, 'servicio_nombre' => 'Web', 'descripcion' => 'Web corporativa de 5 páginas', 'notas' => '', 'precio' => 1500, 'cantidad' => 1, 'opcion' => 1, 'elegida' => 0, 'calculadora' => 0],
        ['id' => 3, 'servicio_nombre' => 'Web', 'descripcion' => 'Web corporativa de 8 páginas', 'notas' => '', 'precio' => 2100, 'cantidad' => 1, 'opcion' => 1, 'elegida' => 0, 'calculadora' => 0],
        ['id' => 4, 'servicio_nombre' => 'Fotografía', 'descripcion' => 'Sesión de fotografía de producto', 'notas' => '', 'precio' => 50, 'cantidad' => 6, 'opcion' => 0, 'elegida' => 0, 'calculadora' => 0],
    ];
}
