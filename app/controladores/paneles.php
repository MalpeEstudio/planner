<?php
declare(strict_types=1);

// Panel lateral (vista rápida) de cada fila de las listas. Devuelven solo el trozo de HTML:
// lo pide el JavaScript y lo pone en el panel. Abiertas a mano, enseñan lo mismo dentro de la app.

function vista_panel(string $nombre, array $datos): void
{
    if (($_SERVER['HTTP_X_PLANNER_PANEL'] ?? '') === '1') {
        vista('paneles/' . $nombre, $datos, '');
        return;
    }
    vista('paneles/pagina', $datos + ['panel' => capturar_vista('paneles/' . $nombre, $datos)]);
}

/** Minutos trabajados (cronómetro y a mano) en las tareas de unos proyectos, desde una fecha. */
function minutos_trabajados_proyectos(array $proyectoIds, ?string $desde = null): int
{
    $ids = array_values(array_filter(array_map('intval', $proyectoIds)));
    if (!$ids) {
        return 0;
    }
    $params = [];
    $donde = 't.proyecto_id IN (' . implode(',', $ids) . ')';
    if ($desde !== null) {
        $donde .= ' AND r.inicio >= ?';
        $params[] = $desde;
    }
    $s = (int) valor("SELECT COALESCE(SUM(TIMESTAMPDIFF(SECOND, r.inicio, COALESCE(r.fin, NOW()))), 0)
        FROM registros_tiempo r JOIN tareas t ON t.id = r.tarea_id WHERE $donde", $params);
    return intdiv($s, 60);
}

function cliente_panel(int $id): void
{
    $c = cliente($id);
    $proyectos = filas('SELECT p.id, p.nombre, p.estado, p.fecha_entrega FROM proyectos p WHERE p.cliente_id = ?
        ORDER BY p.estado = \'terminado\', COALESCE(p.fecha_entrega, \'9999-12-31\'), p.id DESC', [$id]);
    $activos = array_values(array_filter($proyectos, fn ($p) => in_array($p['estado'], ESTADOS_ACTIVOS, true)));
    $presupuestos = filas('SELECT * FROM presupuestos WHERE cliente_id = ? ORDER BY fecha DESC, id DESC', [$id]);
    $aceptado = 0.0;
    $pendiente = 0.0;
    foreach ($presupuestos as $pr) {
        if (!in_array($pr['estado'], ['aceptado', 'enviado'], true)) {
            continue;
        }
        $total = calculo_presupuesto($pr, lineas_presupuesto((int) $pr['id']))['total'];
        if ($pr['estado'] === 'aceptado' && substr((string) $pr['fecha'], 0, 4) === date('Y')) {
            $aceptado += $total;
        } elseif ($pr['estado'] === 'enviado') {
            $pendiente += $total;
        }
    }
    vista_panel('cliente', [
        'titulo' => $c['nombre_comercial'],
        'seccion' => 'clientes',
        'c' => $c,
        'contactos' => filas('SELECT * FROM cliente_contactos WHERE cliente_id = ? ORDER BY orden, id', [$id]),
        'redes' => filas('SELECT * FROM cliente_redes WHERE cliente_id = ? ORDER BY orden, id', [$id]),
        'activos' => $activos,
        'nProyectos' => count($proyectos),
        'presupuestos' => array_slice($presupuestos, 0, 4),
        'aceptadoAnio' => $aceptado,
        'pendiente' => $pendiente,
        'minutosAnio' => minutos_trabajados_proyectos(array_column($proyectos, 'id'), date('Y') . '-01-01 00:00:00'),
        'nNotas' => (int) valor('SELECT COUNT(*) FROM cliente_notas WHERE cliente_id = ?', [$id]),
    ]);
}

function proyecto_panel(int $id): void
{
    $p = proyecto($id);
    $tareas = tareas_proyecto($id);
    $estimados = array_sum(array_map(fn ($t) => (int) $t['minutos_estimados'], $tareas));
    $pendientes = array_values(array_filter($tareas, fn ($t) => $t['estado'] !== 'hecha'));
    vista_panel('proyecto', [
        'titulo' => $p['nombre'],
        'seccion' => 'proyectos',
        'proyectoActual' => $id,
        'p' => $p,
        'recuento' => recuento_proyecto($id),
        'estimados' => $estimados,
        'trabajados' => minutos_trabajados_proyectos([$id]),
        'pendientes' => array_slice($pendientes, 0, 6),
        'masPendientes' => max(0, count($pendientes) - 6),
        'servicios' => filas('SELECT nombre, importe FROM proyecto_servicios WHERE proyecto_id = ? ORDER BY orden, id', [$id]),
    ]);
}

function presupuesto_panel(int $id): void
{
    $p = presupuesto($id);
    $lineas = lineas_presupuesto($id);
    vista_panel('presupuesto', [
        'titulo' => $p['numero'],
        'seccion' => 'documentos',
        'p' => $p,
        'lineas' => $lineas,
        'calc' => calculo_presupuesto($p, $lineas),
        'proyecto' => $p['proyecto_id'] ? fila('SELECT id, nombre FROM proyectos WHERE id = ?', [$p['proyecto_id']]) : null,
    ]);
}

function propuesta_panel(int $id): void
{
    $p = propuesta($id);
    vista_panel('propuesta', [
        'titulo' => $p['nombre'],
        'seccion' => 'documentos',
        'p' => $p,
        'paginas' => filas('SELECT tipo FROM propuesta_paginas WHERE propuesta_id = ? ORDER BY orden, id', [$id]),
        'proyecto' => $p['proyecto_id'] ? fila('SELECT id, nombre FROM proyectos WHERE id = ?', [$p['proyecto_id']]) : null,
    ]);
}

function servicio_panel(int $id): void
{
    $s = servicio($id);
    $parametros = parametros_servicio($id);
    $tareas = tareas_plantilla($id);
    $valores = valores_defecto($parametros);
    vista_panel('servicio', [
        'titulo' => $s['nombre'],
        'seccion' => 'servicios',
        's' => $s,
        'tareas' => $tareas,
        'valores' => $valores,
        'minutos' => minutos_servicio($tareas, $valores),
        'con' => descripcion_valores($parametros, $valores),
    ]);
}
