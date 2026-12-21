<?php
declare(strict_types=1);

/* Presupuestos: numeración, cálculo de importes, textos del pie y HTML del PDF (A4). */

/** Unidades que se sugieren en servicios y líneas (se puede escribir cualquier otra). */
const UNIDADES_VENTA = ['ud', 'h', 'día', 'mes', 'página', 'foto', 'pieza', 'sesión', 'm²'];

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
/** Importe de una línea: precio × cantidad, menos su descuento propio (si lo tiene). */
function importe_linea(array $l): float
{
    $bruto = (float) $l['precio'] * (float) $l['cantidad'];
    return round($bruto * (1 - (float) ($l['descuento_pct'] ?? 0) / 100), 2);
}

/** Servicios activos para el @ del presupuesto: código, nombre, texto comercial, precio, unidad y si tienen tareas. */
function catalogo_servicios(): array
{
    return array_map(fn ($s) => [
        'id' => (int) $s['id'], 'codigo' => $s['codigo'], 'nombre' => $s['nombre'], 'tipo' => $s['tipo'],
        'descripcion' => (string) $s['descripcion_comercial'], 'precio' => $s['precio'] === null ? null : (float) $s['precio'],
        'unidad' => $s['unidad'], 'tareas' => (int) $s['tareas'],
    ], filas('SELECT s.id, s.codigo, s.nombre, s.descripcion_comercial, s.precio, s.unidad, tp.nombre AS tipo,
            (SELECT COUNT(*) FROM plantilla_tareas pt WHERE pt.servicio_id = s.id) AS tareas
        FROM servicios s JOIN tipos_proyecto tp ON tp.id = s.tipo_proyecto_id
        WHERE s.activo = 1 ORDER BY tp.orden, s.orden, s.id'));
}

/** Fecha en que vence: fecha del presupuesto + días de validez. */
function vencimiento_presupuesto(array $p): string
{
    return (new DateTimeImmutable($p['fecha']))->modify('+' . (int) $p['validez_dias'] . ' days')->format('Y-m-d');
}

/** Etiquetas usadas en presupuestos, para filtrar. */
function etiquetas_presupuestos(): array
{
    $todas = [];
    foreach (filas("SELECT etiquetas FROM presupuestos WHERE etiquetas <> ''") as $f) {
        foreach (etiquetas_lista($f['etiquetas']) as $t) {
            $todas[mb_strtolower($t)] = $t;
        }
    }
    uasort($todas, 'strcoll');
    return $todas;
}

/** Precio unitario de la calculadora: personas × horas × €/hora. */
function precio_calculadora(?float $personas, ?float $horas, ?float $precioHora): float
{
    return round(($personas ?? 1) * ($horas ?? 0) * ($precioHora ?? 0), 2);
}

/**
 * Cuentas del presupuesto. Las líneas «opción» (de presupuestos antiguos) solo suman si están elegidas.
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
        'texto_inicio' => 'Gracias por contar con nosotros. Te detallamos la propuesta según lo que hablamos.', 'mostrar_inicio' => 1,
        'observaciones' => 'Este es un presupuesto de ejemplo para ver cómo queda la plantilla.', 'mostrar_final' => 1,
        'descuento_pct' => 0, 'descuento_concepto' => 'Patrocinio', 'descuento_importe' => 100, 'mostrar_total' => 1,
        'validez_dias' => 30, 'plan_pago' => 'dos_pagos', 'pago_inicial_pct' => 40, 'plan_detalle' => null,
        'cuenta_id' => $plantillaId ? valor('SELECT cuenta_id FROM plantillas_documento WHERE id = ?', [$plantillaId]) : null,
    ];
}

function lineas_de_ejemplo(): array
{
    return [
        ['id' => 1, 'servicio_nombre' => 'Logotipo', 'descripcion' => 'Diseño de logotipo', 'notas' => 'Tres propuestas iniciales y dos rondas de revisiones.', 'precio' => 600, 'cantidad' => 1, 'unidad' => 'ud', 'descuento_pct' => 0, 'opcion' => 0, 'elegida' => 0, 'calculadora' => 0],
        ['id' => 2, 'servicio_nombre' => 'Web', 'descripcion' => 'Web corporativa de 5 páginas', 'notas' => '', 'precio' => 1500, 'cantidad' => 1, 'unidad' => 'ud', 'descuento_pct' => 10, 'opcion' => 0, 'elegida' => 0, 'calculadora' => 0],
        ['id' => 4, 'servicio_nombre' => 'Fotografía', 'descripcion' => 'Sesión de fotografía de producto', 'notas' => '', 'precio' => 50, 'cantidad' => 6, 'unidad' => 'foto', 'descuento_pct' => 0, 'opcion' => 0, 'elegida' => 0, 'calculadora' => 0],
    ];
}

/* ---------- Del presupuesto aceptado al proyecto ---------- */

/** Líneas libres (sin servicio) que cuentan en el total. */
function lineas_libres(array $lineas): array
{
    return array_values(array_filter($lineas, fn ($l) => !$l['servicio_id'] && (!(int) $l['opcion'] || (int) $l['elegida'])));
}

/** Horas de trabajo que sugiere una línea libre: las de la calculadora (personas × horas × cantidad) o la cantidad si va en horas. */
function minutos_sugeridos_linea(array $l): int
{
    if ((int) $l['calculadora'] && (float) $l['horas'] > 0) {
        return (int) round(((float) ($l['personas'] ?? 1) ?: 1) * (float) $l['horas'] * (float) $l['cantidad'] * 60);
    }
    if (in_array(mb_strtolower(trim((string) $l['unidad'])), ['h', 'hora', 'horas'], true)) {
        return (int) round((float) $l['cantidad'] * 60);
    }
    return 0;
}

/**
 * Qué hacer con cada línea libre: del formulario (libre[id][crear|horas|tipo]) o lo sugerido.
 * Devuelve [id => ['l' => línea, 'crear' => bool, 'minutos' => int, 'tipo' => id de tipo de tarea]].
 */
function decision_libres(array $libres, bool $conEnvio): array
{
    $tipos = array_map('intval', array_column(filas('SELECT id FROM tipos_tarea ORDER BY orden, id'), 'id'));
    $res = [];
    foreach ($libres as $l) {
        $lid = (int) $l['id'];
        $min = minutos_sugeridos_linea($l);
        $d = ['l' => $l, 'crear' => $min > 0, 'minutos' => $min, 'tipo' => $tipos[0] ?? 0];
        if ($conEnvio) {
            $post = (array) ($_POST['libre'][$lid] ?? []);
            $d['crear'] = ($post['crear'] ?? '') === '1';
            $d['minutos'] = leer_horas((string) ($post['horas'] ?? '')) ?? 0;
            $tipo = (int) ($post['tipo'] ?? 0);
            $d['tipo'] = in_array($tipo, $tipos, true) ? $tipo : ($tipos[0] ?? 0);
        }
        $res[$lid] = $d;
    }
    return $res;
}

/** Crea una tarea por cada línea libre marcada. Devuelve cuántas. */
function crear_tareas_libres(int $proyectoId, array $decisiones): int
{
    $orden = (int) valor('SELECT COALESCE(MAX(orden), 0) FROM tareas WHERE proyecto_id = ?', [$proyectoId]);
    $creadas = 0;
    foreach ($decisiones as $d) {
        if (!$d['crear'] || !$d['tipo']) {
            continue;
        }
        $l = $d['l'];
        insertar('tareas', [
            'proyecto_id' => $proyectoId,
            'nombre' => mb_substr(trim((string) $l['descripcion']) !== '' ? $l['descripcion'] : 'Tarea del presupuesto', 0, 190),
            'tipo_tarea_id' => $d['tipo'],
            'minutos_estimados' => max(0, (int) $d['minutos']),
            'notas' => (string) $l['notas'],
            'orden' => ++$orden,
            'creada' => date('Y-m-d H:i:s'),
        ]);
        $creadas++;
    }
    return $creadas;
}
