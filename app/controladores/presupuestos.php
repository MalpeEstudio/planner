<?php
declare(strict_types=1);

const FILTROS_DOC = [
    'activos' => ['Borradores y enviados', ['borrador', 'enviado']],
    'aceptado' => ['Aceptados', ['aceptado']],
    'rechazado' => ['Rechazados', ['rechazado']],
    'todos' => ['Todos', null],
];

function presupuesto(int $id): array
{
    return fila('SELECT pr.*, c.nombre_comercial AS cliente_nombre FROM presupuestos pr JOIN clientes c ON c.id = pr.cliente_id WHERE pr.id = ?', [$id])
        ?? no_encontrado('Este presupuesto no existe.');
}

function presupuestos_ver(): void
{
    $filtro = isset(FILTROS_DOC[$_GET['ver'] ?? '']) ? $_GET['ver'] : 'activos';
    $estados = FILTROS_DOC[$filtro][1];
    $donde = $estados ? 'WHERE pr.estado IN (' . implode(',', array_fill(0, count($estados), '?')) . ')' : '';
    $lista = filas("SELECT pr.*, c.nombre_comercial AS cliente_nombre, py.nombre AS proyecto_nombre
        FROM presupuestos pr JOIN clientes c ON c.id = pr.cliente_id LEFT JOIN proyectos py ON py.id = pr.proyecto_id
        $donde ORDER BY pr.anio DESC, pr.secuencia DESC LIMIT 300", $estados ?? []);
    foreach ($lista as &$p) {
        $p['calc'] = calculo_presupuesto($p, lineas_presupuesto((int) $p['id']));
    }
    unset($p);
    vista('presupuestos/lista', [
        'titulo' => 'Presupuestos',
        'seccion' => 'documentos',
        'ancho' => true,
        'lista' => $lista,
        'filtro' => $filtro,
    ]);
}

function presupuesto_nuevo_ver(): void
{
    $cliente = (int) ($_GET['cliente'] ?? 0);
    vista('presupuestos/nuevo', [
        'titulo' => 'Nuevo presupuesto',
        'seccion' => 'documentos',
        'clientes' => opciones_clientes(),
        'cliente' => $cliente ?: '',
        'plantillas' => opciones_plantillas(),
        'errores' => errores_formulario(),
    ]);
}

function presupuesto_crear(): void
{
    $cliente = entrada_int('cliente_id');
    if (!$cliente || !valor('SELECT id FROM clientes WHERE id = ?', [$cliente])) {
        recordar_formulario(['cliente_id' => 'Elige un cliente.']);
        redirigir('/presupuestos/nuevo');
    }
    $plantilla = entrada_int('plantilla_id');
    $plantilla = $plantilla && valor('SELECT id FROM plantillas_documento WHERE id = ?', [$plantilla]) ? $plantilla : null;
    $perfil = perfil_doc();
    $fecha = date('Y-m-d');
    $id = crear_con_numero($fecha, fn (array $num) => insertar('presupuestos', [
        'numero' => $num[2], 'anio' => $num[0], 'secuencia' => $num[1],
        'cliente_id' => $cliente, 'plantilla_id' => $plantilla,
        'cuenta_id' => $plantilla ? valor('SELECT cuenta_id FROM plantillas_documento WHERE id = ?', [$plantilla]) : valor('SELECT id FROM cuentas_bancarias ORDER BY orden, id LIMIT 1'),
        'fecha' => $fecha, 'estado' => 'borrador',
        'validez_dias' => (int) ($perfil['validez_dias'] ?? 30) ?: 30,
        'pago_inicial_pct' => (int) ($perfil['pago_inicial_pct'] ?? 40) ?: 40,
        'estado_cambiado' => date('Y-m-d H:i:s'), 'creado' => date('Y-m-d H:i:s'),
    ]));
    $servicio = entrada_int('servicio_id');
    if ($servicio) {
        anadir_linea($id, $servicio);
    }
    aviso('Presupuesto ' . valor('SELECT numero FROM presupuestos WHERE id = ?', [$id]) . ' creado como borrador.');
    redirigir('/presupuestos/' . $id);
}

/** Inserta con el siguiente número libre; si otro lo cogió a la vez, lo intenta con el siguiente. */
function crear_con_numero(string $fecha, callable $insertar): int
{
    for ($intento = 0; $intento < 5; $intento++) {
        try {
            return $insertar(siguiente_numero_presupuesto($fecha));
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
        }
    }
    throw new RuntimeException('No se ha podido dar número al presupuesto.');
}

function anadir_linea(int $presupuestoId, int $servicioId): bool
{
    $s = fila('SELECT id, nombre FROM servicios WHERE id = ?', [$servicioId]);
    if (!$s) {
        return false;
    }
    $perfil = perfil_doc();
    insertar('presupuesto_lineas', [
        'presupuesto_id' => $presupuestoId, 'servicio_id' => $s['id'], 'servicio_nombre' => $s['nombre'],
        'descripcion' => $s['nombre'], 'precio_hora' => $perfil['precio_hora'] ?? 50, 'personas' => 1,
        'orden' => siguiente_orden('presupuesto_lineas', 'presupuesto_id', $presupuestoId),
    ]);
    return true;
}

function presupuesto_ver(int $id): void
{
    $p = presupuesto($id);
    $lineas = lineas_presupuesto($id);
    $calc = calculo_presupuesto($p, $lineas);
    vista('presupuestos/ficha', [
        'titulo' => $p['numero'],
        'seccion' => 'documentos',
        'p' => $p,
        'lineas' => $lineas,
        'calc' => $calc,
        'editable' => $p['estado'] === 'borrador',
        'servicios' => servicios_activos_por_tipo(),
        'clientes' => opciones_clientes((int) $p['cliente_id']),
        'proyectos' => array_column(filas('SELECT id, nombre FROM proyectos WHERE cliente_id = ? ORDER BY creado DESC', [$p['cliente_id']]), 'nombre', 'id'),
        'plantillas' => opciones_plantillas($p['plantilla_id'] ? (int) $p['plantilla_id'] : null),
        'cuentas' => opciones_cuentas(),
        'documento' => $p['documento_id'] ? fila('SELECT * FROM cliente_documentos WHERE id = ?', [$p['documento_id']]) : null,
        'proyecto' => $p['proyecto_id'] ? fila('SELECT id, nombre, estado FROM proyectos WHERE id = ?', [$p['proyecto_id']]) : null,
        'avisoPlan' => error_plan_pago($p, $calc['total'], (bool) $p['mostrar_total']),
        'errores' => errores_formulario(),
    ]);
}

function exigir_borrador(array $p): void
{
    if ($p['estado'] !== 'borrador') {
        aviso('Solo se edita un presupuesto en borrador. Vuelve a ponerlo en borrador para cambiarlo.', 'error');
        redirigir('/presupuestos/' . $p['id']);
    }
}

/** Guarda la cabecera y todas las líneas. Botones: guardar, agregar (un servicio) y eliminar-<id>. */
function presupuesto_guardar(int $id): void
{
    $p = presupuesto($id);
    exigir_borrador($p);
    $errores = [];
    $num = fn (string $k) => leer_numero(entrada($k));

    $cliente = entrada_int('cliente_id');
    $datos = [
        'cliente_id' => $cliente && valor('SELECT id FROM clientes WHERE id = ?', [$cliente]) ? $cliente : (int) $p['cliente_id'],
        'info_concepto' => mb_substr(entrada('info_concepto'), 0, 190),
        'info_fecha' => mb_substr(entrada('info_fecha'), 0, 80),
        'info_lugar' => mb_substr(entrada('info_lugar'), 0, 190),
        'observaciones' => mb_substr(trim(str_replace("\r", '', (string) ($_POST['observaciones'] ?? ''))), 0, 5000),
        'mostrar_total' => entrada_bool('ocultar_total') ? 0 : 1,
        'descuento_concepto' => mb_substr(entrada('descuento_concepto'), 0, 190),
    ];
    $proyecto = entrada_int('proyecto_id');
    $datos['proyecto_id'] = $proyecto && valor('SELECT id FROM proyectos WHERE id = ? AND cliente_id = ?', [$proyecto, $datos['cliente_id']]) ? $proyecto : null;
    $plantilla = entrada_int('plantilla_id');
    $datos['plantilla_id'] = $plantilla && valor('SELECT id FROM plantillas_documento WHERE id = ?', [$plantilla]) ? $plantilla : null;
    $cuenta = entrada_int('cuenta_id');
    $datos['cuenta_id'] = $cuenta && valor('SELECT id FROM cuentas_bancarias WHERE id = ?', [$cuenta]) ? $cuenta : null;

    $fecha = leer_fecha('fecha');
    if (!$fecha) {
        $errores['fecha'] = 'Pon la fecha.';
    } elseif (substr($fecha, 2, 2) !== substr($p['fecha'], 2, 2)) {
        $errores['fecha'] = 'El número ' . $p['numero'] . ' es del 20' . substr($p['fecha'], 2, 2) . ': la fecha tiene que ser de ese año.';
    } else {
        $datos['fecha'] = $fecha;
    }
    $validez = $num('validez_dias');
    if ($validez === null || $validez < 1 || $validez > 365) {
        $errores['validez_dias'] = 'Entre 1 y 365 días.';
    } else {
        $datos['validez_dias'] = (int) $validez;
    }
    $pct = $num('descuento_pct') ?? 0;
    if ($pct < 0 || $pct > 100) {
        $errores['descuento_pct'] = 'Un porcentaje entre 0 y 100.';
    } else {
        $datos['descuento_pct'] = round($pct, 2);
    }
    $fijo = $num('descuento_importe') ?? 0;
    if ($fijo < 0) {
        $errores['descuento_importe'] = 'Escribe el importe sin signo menos: se resta solo.';
    } else {
        $datos['descuento_importe'] = round($fijo, 2);
    }

    // Plan de pago
    $plan = entrada('plan_pago');
    $datos['plan_pago'] = isset(PLANES_PAGO[$plan]) ? $plan : 'dos_pagos';
    $ini = $num('pago_inicial_pct');
    if ($ini === null || $ini < 1 || $ini > 99) {
        $errores['pago_inicial_pct'] = 'Entre 1 y 99 %.';
    } else {
        $datos['pago_inicial_pct'] = (int) $ini;
    }
    $n = max(2, min(12, entrada_int('plan_n') ?: 3));
    $modo = isset(MODOS_FRACCIONADO[entrada('plan_modo')]) ? entrada('plan_modo') : 'iguales';
    $valores = [];
    $cuando = [];
    foreach (range(0, $n - 1) as $i) {
        $valores[] = leer_numero((string) ($_POST['plan_valor'][$i] ?? '')) ?? 0.0;
        $cuando[] = mb_substr(trim((string) ($_POST['plan_cuando'][$i] ?? '')), 0, 80);
    }
    $mensual = $num('plan_mensual');
    $datos['plan_detalle'] = json_encode(['n' => $n, 'modo' => $modo, 'valores' => $valores, 'cuando' => $cuando, 'mensual' => $mensual], JSON_UNESCAPED_UNICODE);

    // Líneas
    $existentes = array_column(lineas_presupuesto($id), null, 'id');
    $lineas = [];
    foreach ((array) ($_POST['lineas'] ?? []) as $orden => $l) {
        $lid = (int) ($l['id'] ?? 0);
        if (!isset($existentes[$lid])) {
            continue;
        }
        $sid = (int) ($l['servicio_id'] ?? 0);
        $s = $sid ? fila('SELECT id, nombre FROM servicios WHERE id = ?', [$sid]) : null;
        $calcu = !empty($l['calculadora']);
        $personas = leer_numero((string) ($l['personas'] ?? ''));
        $horas = leer_numero((string) ($l['horas'] ?? ''));
        $precioHora = leer_numero((string) ($l['precio_hora'] ?? ''));
        $precio = $calcu ? precio_calculadora($personas, $horas, $precioHora) : leer_numero((string) ($l['precio'] ?? ''));
        $cantidad = leer_numero((string) ($l['cantidad'] ?? '')) ?? 1;
        if ($precio === null || $precio < 0) {
            $errores['lineas'] = 'Revisa los precios: tienen que ser números de 0 en adelante.';
            $precio = 0;
        }
        if ($cantidad <= 0) {
            $errores['lineas'] = 'La cantidad tiene que ser mayor que 0.';
            $cantidad = 1;
        }
        $lineas[$lid] = [
            'servicio_id' => $s ? (int) $s['id'] : $existentes[$lid]['servicio_id'],
            'servicio_nombre' => $s ? $s['nombre'] : $existentes[$lid]['servicio_nombre'],
            'descripcion' => mb_substr(trim((string) ($l['descripcion'] ?? '')), 0, 255),
            'notas' => mb_substr(trim(str_replace("\r", '', (string) ($l['notas'] ?? ''))), 0, 2000),
            'calculadora' => $calcu ? 1 : 0,
            'personas' => $personas, 'horas' => $horas, 'precio_hora' => $precioHora,
            'precio' => round($precio, 2), 'cantidad' => round($cantidad, 2),
            // Ya no hay líneas «opción»: para no sumar, se ocultan los totales.
            'opcion' => 0,
            'orden' => (int) $orden + 1,
        ];
    }

    transaccion(function () use ($id, $datos, $lineas) {
        actualizar('presupuestos', $id, $datos + ['actualizado' => date('Y-m-d H:i:s')]);
        foreach ($lineas as $lid => $l) {
            actualizar('presupuesto_lineas', $lid, $l);
        }
    });

    $accion = entrada('accion');
    if ($accion === 'agregar') {
        if (anadir_linea($id, (int) entrada_int('nuevo_servicio_id'))) {
            aviso('Servicio añadido.');
        } else {
            $errores['nuevo_servicio_id'] = 'Elige qué servicio añadir.';
        }
        $ancla = '#lineas';
    } elseif (str_starts_with($accion, 'eliminar-')) {
        consulta('DELETE FROM presupuesto_lineas WHERE id = ? AND presupuesto_id = ?', [(int) substr($accion, 9), $id]);
        aviso('Servicio quitado del presupuesto.');
        $ancla = '#lineas';
    } elseif (str_starts_with($accion, 'subir-') || str_starts_with($accion, 'bajar-')) {
        mover_orden('presupuesto_lineas', (int) substr($accion, 6), str_starts_with($accion, 'subir-') ? 'arriba' : 'abajo', 'presupuesto_id', $id);
        $ancla = '#lineas';
    } else {
        $ancla = '';
    }
    if ($errores) {
        recordar_formulario($errores);
        aviso('Se ha guardado lo demás. Revisa los campos marcados.', 'error');
    } elseif ($ancla === '') {
        aviso('Presupuesto guardado.');
    }
    redirigir('/presupuestos/' . $id . $ancla);
}

/** PDF para verlo en el navegador (no se guarda). */
function presupuesto_pdf(int $id): void
{
    $p = presupuesto($id);
    enviar_pdf(pdf_presupuesto($p), $p['numero'] . ' ' . $p['cliente_nombre'] . '.pdf', isset($_GET['descargar']));
}

function pdf_presupuesto(array $p): string
{
    return pdf_desde_html(html_presupuesto($p, lineas_presupuesto((int) $p['id']), plantilla_doc($p['plantilla_id'] ? (int) $p['plantilla_id'] : null)), 'a4');
}

/** Genera el PDF y lo guarda (o sustituye) en los documentos del cliente. */
function guardar_pdf_presupuesto(array $p): int
{
    $docId = guardar_pdf_en_cliente((int) $p['cliente_id'], $p['proyecto_id'] ? (int) $p['proyecto_id'] : null,
        $p['documento_id'] ? (int) $p['documento_id'] : null,
        'Presupuesto ' . $p['numero'], 'presupuesto', ESTADOS_DOC[$p['estado']], pdf_presupuesto($p));
    actualizar('presupuestos', (int) $p['id'], ['documento_id' => $docId]);
    return $docId;
}

function presupuesto_guardar_pdf(int $id): void
{
    $p = presupuesto($id);
    guardar_pdf_presupuesto($p);
    aviso('PDF guardado en los documentos de ' . $p['cliente_nombre'] . '.');
    redirigir('/presupuestos/' . $id);
}

/** Cambios de estado a mano: enviado, rechazado o vuelta a borrador. Aceptar tiene su propia pantalla. */
function presupuesto_estado(int $id): void
{
    $p = presupuesto($id);
    $nuevo = entrada('estado');
    $permitidos = [
        'borrador' => ['enviado'],
        'enviado' => ['borrador', 'rechazado'],
        'rechazado' => ['enviado', 'borrador'],
        'aceptado' => ['enviado'],
    ];
    if (!in_array($nuevo, $permitidos[$p['estado']] ?? [], true)) {
        aviso('Ese cambio de estado no se puede hacer.', 'error');
        redirigir('/presupuestos/' . $id);
    }
    if ($p['estado'] === 'aceptado' && $p['proyecto_id'] && valor('SELECT id FROM proyectos WHERE presupuesto_id = ?', [$id])) {
        aviso('Ya hay un proyecto creado desde este presupuesto. Para deshacer la aceptación, borra antes ese proyecto.', 'error');
        redirigir('/presupuestos/' . $id);
    }
    $datos = ['estado' => $nuevo, 'estado_cambiado' => date('Y-m-d H:i:s')];
    if ($p['estado'] === 'aceptado') {
        $datos['aceptado_en'] = null;
        consulta('UPDATE presupuesto_lineas SET elegida = 0 WHERE presupuesto_id = ?', [$id]);
    }
    actualizar('presupuestos', $id, $datos);
    $p = presupuesto($id);
    if ($nuevo === 'enviado') {
        // El PDF que se envía queda guardado en el cliente.
        guardar_pdf_presupuesto($p);
    } else {
        estado_documento_cliente($p['documento_id'] ? (int) $p['documento_id'] : null, ESTADOS_DOC[$nuevo]);
    }
    if ($p['proyecto_id'] && $nuevo === 'rechazado') {
        consulta("UPDATE proyectos SET estado = 'presupuesto_rechazado', estado_cambiado = NOW() WHERE id = ? AND estado = 'presupuesto_enviado'", [$p['proyecto_id']]);
    }
    aviso(match ($nuevo) {
        'enviado' => 'Marcado como enviado. El PDF está guardado en los documentos del cliente.',
        'rechazado' => 'Marcado como rechazado.',
        default => 'Vuelve a estar en borrador: ya se puede editar.',
    });
    redirigir('/presupuestos/' . $id);
}

function presupuesto_aceptar_ver(int $id): void
{
    $p = presupuesto($id);
    if (!in_array($p['estado'], ['borrador', 'enviado'], true)) {
        redirigir('/presupuestos/' . $id);
    }
    $lineas = lineas_presupuesto($id);
    vista('presupuestos/aceptar', [
        'titulo' => 'Aceptar ' . $p['numero'],
        'seccion' => 'documentos',
        'p' => $p,
        'lineas' => $lineas,
        'grupos' => grupos_de_opciones($lineas),
        'errores' => errores_formulario(),
    ]);
}

/** Opciones agrupadas por servicio: [servicio_id => [líneas]]. */
function grupos_de_opciones(array $lineas): array
{
    $grupos = [];
    foreach ($lineas as $l) {
        if ((int) $l['opcion']) {
            $grupos[(int) $l['servicio_id'] . '|' . $l['servicio_nombre']][] = $l;
        }
    }
    return $grupos;
}

function presupuesto_aceptar(int $id): void
{
    $p = presupuesto($id);
    if (!in_array($p['estado'], ['borrador', 'enviado'], true)) {
        redirigir('/presupuestos/' . $id);
    }
    $lineas = lineas_presupuesto($id);
    $elegidas = [];
    foreach (grupos_de_opciones($lineas) as $clave => $grupo) {
        $ids = array_map(fn ($l) => (int) $l['id'], $grupo);
        $marcadas = array_values(array_intersect($ids, array_map('intval', (array) ($_POST['elegida'][md5($clave)] ?? []))));
        $ninguna = in_array('ninguna', (array) ($_POST['elegida'][md5($clave)] ?? []), true);
        if (!$marcadas && !$ninguna) {
            recordar_formulario(['opciones' => 'Elige una opción de cada servicio (o «Ninguna»).']);
            redirigir('/presupuestos/' . $id . '/aceptar');
        }
        $elegidas = array_merge($elegidas, $marcadas);
    }
    transaccion(function () use ($id, $elegidas) {
        consulta('UPDATE presupuesto_lineas SET elegida = 0 WHERE presupuesto_id = ?', [$id]);
        foreach ($elegidas as $lid) {
            consulta('UPDATE presupuesto_lineas SET elegida = 1 WHERE id = ? AND presupuesto_id = ?', [$lid, $id]);
        }
        actualizar('presupuestos', $id, ['estado' => 'aceptado', 'aceptado_en' => date('Y-m-d H:i:s'), 'estado_cambiado' => date('Y-m-d H:i:s')]);
    });
    $p = presupuesto($id);
    guardar_pdf_presupuesto($p);
    if ($p['proyecto_id']) {
        consulta("UPDATE proyectos SET estado = 'por_empezar', estado_cambiado = NOW(), presupuesto_id = COALESCE(presupuesto_id, ?)
            WHERE id = ? AND estado IN ('presupuesto_enviado', 'presupuesto_rechazado')", [$id, $p['proyecto_id']]);
        aviso('Presupuesto aceptado. El proyecto «' . valor('SELECT nombre FROM proyectos WHERE id = ?', [$p['proyecto_id']]) . '» ya estaba ligado.', 'celebrar');
        redirigir('/presupuestos/' . $id);
    }
    aviso('Presupuesto aceptado. Ahora crea el proyecto: los servicios y sus importes ya vienen puestos.', 'celebrar');
    redirigir('/proyectos/nuevo?presupuesto=' . $id);
}

function presupuesto_duplicar(int $id): void
{
    $p = presupuesto($id);
    $fecha = date('Y-m-d');
    $nuevo = transaccion(function () use ($p, $id, $fecha) {
        $nid = crear_con_numero($fecha, function (array $num) use ($p, $fecha) {
            $copia = $p;
            foreach (['id', 'cliente_nombre', 'documento_id', 'aceptado_en', 'actualizado', 'proyecto_id'] as $k) {
                unset($copia[$k]);
            }
            return insertar('presupuestos', array_merge($copia, [
                'numero' => $num[2], 'anio' => $num[0], 'secuencia' => $num[1], 'fecha' => $fecha, 'estado' => 'borrador',
                'estado_cambiado' => date('Y-m-d H:i:s'), 'creado' => date('Y-m-d H:i:s'),
            ]));
        });
        foreach (lineas_presupuesto($id) as $l) {
            unset($l['id']);
            insertar('presupuesto_lineas', array_merge($l, ['presupuesto_id' => $nid, 'elegida' => 0]));
        }
        return $nid;
    });
    aviso('Copia creada como ' . valor('SELECT numero FROM presupuestos WHERE id = ?', [$nuevo]) . ' (borrador). Puedes cambiarle el cliente.');
    redirigir('/presupuestos/' . $nuevo);
}

function presupuesto_borrar(int $id): void
{
    $p = presupuesto($id);
    if ($p['estado'] !== 'borrador') {
        aviso('Solo se borran presupuestos en borrador. Los enviados se marcan como rechazados.', 'error');
        redirigir('/presupuestos/' . $id);
    }
    consulta('DELETE FROM presupuestos WHERE id = ?', [$id]);
    aviso('Presupuesto ' . $p['numero'] . ' borrado. Su número no se vuelve a usar salvo que sea el último del año.');
    redirigir('/presupuestos');
}

/** Servicios e importes para crear el proyecto desde un presupuesto aceptado: [servicio_id => importe]. */
function importes_de_presupuesto(int $id): array
{
    $p = presupuesto($id);
    $lineas = lineas_presupuesto($id);
    $calc = calculo_presupuesto($p, $lineas);
    $importes = [];
    foreach ($lineas as $l) {
        if (!$l['servicio_id'] || !isset($calc['finales'][(int) $l['id']])) {
            continue;
        }
        $sid = (int) $l['servicio_id'];
        $importes[$sid] = round(($importes[$sid] ?? 0) + $calc['finales'][(int) $l['id']], 2);
    }
    return $importes;
}
