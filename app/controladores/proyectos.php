<?php
declare(strict_types=1);

function proyecto(int $id): array
{
    return fila('SELECT p.*, tp.nombre AS tipo_nombre, tp.clave AS tipo_clave, c.nombre_comercial AS cliente_nombre
                 FROM proyectos p JOIN tipos_proyecto tp ON tp.id = p.tipo_proyecto_id
                 LEFT JOIN clientes c ON c.id = p.cliente_id WHERE p.id = ?', [$id])
        ?? no_encontrado('Este proyecto no existe.');
}

function opciones_clientes(?int $incluir = null): array
{
    // Los proveedores no salen: los proyectos, presupuestos y propuestas son para clientes.
    $filas = filas("SELECT id, nombre_comercial FROM clientes WHERE (archivado = 0 AND tipo_contacto = 'cliente') OR id = ? ORDER BY nombre_comercial", [$incluir ?? 0]);
    return ['' => 'Sin cliente (proyecto propio)'] + array_column($filas, 'nombre_comercial', 'id');
}

function leer_fecha(string $campo): ?string
{
    $v = entrada($campo);
    return $v !== '' && DateTimeImmutable::createFromFormat('!Y-m-d', $v) ? $v : null;
}

function leer_importe(string $v): ?float
{
    $v = str_replace([' ', '€'], '', trim($v));
    if ($v === '') {
        return null;
    }
    // Admite 1.234,56 y 1234.56
    if (str_contains($v, ',')) {
        $v = str_replace(['.', ','], ['', '.'], $v);
    }
    return is_numeric($v) && (float) $v >= 0 ? round((float) $v, 2) : null;
}

function importe(?float $v): string
{
    return $v === null ? '' : number_format($v, 2, ',', '.') . ' €';
}

/* ---------- Lista ---------- */

const FILTROS_PROYECTOS = [
    'activos' => ['Activos', ESTADOS_ACTIVOS],
    'presupuesto' => ['Presupuestos', ['presupuesto_enviado', 'presupuesto_rechazado']],
    'terminados' => ['Terminados', ['terminado']],
    'todos' => ['Todos', null],
];

function proyectos_ver(): void
{
    $filtro = (string) ($_GET['ver'] ?? 'activos');
    if (!isset(FILTROS_PROYECTOS[$filtro])) {
        $filtro = 'activos';
    }
    $estados = FILTROS_PROYECTOS[$filtro][1];
    $tipo = (int) ($_GET['tipo'] ?? 0);
    $tipoFila = $tipo ? fila('SELECT id, nombre FROM tipos_proyecto WHERE id = ?', [$tipo]) : null;
    $condiciones = [];
    if ($estados) {
        $condiciones[] = "p.estado IN ('" . implode("','", $estados) . "')";
    }
    if ($tipoFila) {
        $condiciones[] = 'p.tipo_proyecto_id = ' . (int) $tipoFila['id'];
    }
    $where = $condiciones ? 'WHERE ' . implode(' AND ', $condiciones) : '';
    $proyectos = filas("SELECT p.*, tp.nombre AS tipo_nombre, tp.clave AS tipo_clave, c.nombre_comercial AS cliente_nombre
        FROM proyectos p JOIN tipos_proyecto tp ON tp.id = p.tipo_proyecto_id LEFT JOIN clientes c ON c.id = p.cliente_id
        $where ORDER BY tp.clave = 'propio', p.fecha_entrega IS NULL, p.fecha_entrega, p.id DESC");
    $estimados = [];
    foreach (filas('SELECT proyecto_id, SUM(minutos_estimados) AS m FROM tareas WHERE recurrencia_id IS NULL GROUP BY proyecto_id') as $f) {
        $estimados[(int) $f['proyecto_id']] = (int) $f['m'];
    }
    foreach ($proyectos as &$p) {
        $p['recuento'] = recuento_proyecto((int) $p['id']);
        $p['minutos_estimados'] = $estimados[(int) $p['id']] ?? 0;
        $p['minutos_trabajados'] = minutos_trabajados_proyectos([(int) $p['id']]);
    }
    unset($p);
    vista('proyectos/lista', [
        'titulo' => $tipoFila ? 'Proyectos · ' . $tipoFila['nombre'] : 'Proyectos',
        'seccion' => 'proyectos',
        'ancho' => true,
        'proyectos' => $proyectos,
        'filtro' => $filtro,
        'tipo' => $tipoFila,
        'tipos' => array_column(filas('SELECT id, nombre FROM tipos_proyecto ORDER BY orden'), 'nombre', 'id'),
        'vista' => ($_GET['vista'] ?? '') === 'general' ? 'general' : 'lista',
        'tiposVisual' => tipos_proyecto_visual(),
    ]);
}

/* ---------- Crear: paso 1 (datos y servicios) y paso 2 (qué incluye) ---------- */

function servicios_activos_por_tipo(): array
{
    $grupos = [];
    foreach (filas("SELECT s.id, s.nombre, tp.nombre AS tipo FROM servicios s JOIN tipos_proyecto tp ON tp.id = s.tipo_proyecto_id
                    WHERE s.activo = 1 ORDER BY tp.orden, s.orden, s.id") as $s) {
        $grupos[$s['tipo']][$s['id']] = $s['nombre'];
    }
    return $grupos;
}

/**
 * Presupuesto o propuesta aceptados de los que sale el proyecto: nombre, cliente, servicios e importes.
 * $tipo: 'presupuesto' | 'propuesta'. Devuelve null si no existe o no está aceptado.
 */
function origen_proyecto(string $tipo, int $id): ?array
{
    if ($tipo === 'presupuesto') {
        $p = fila("SELECT * FROM presupuestos WHERE id = ? AND estado = 'aceptado'", [$id]);
        if (!$p) {
            return null;
        }
        $importes = importes_de_presupuesto($id);
        $cliente = valor('SELECT nombre_comercial FROM clientes WHERE id = ?', [$p['cliente_id']]);
        return ['tipo' => 'presupuesto', 'id' => $id, 'etiqueta' => 'presupuesto ' . $p['numero'],
            'nombre' => $p['info_concepto'] !== '' ? $p['info_concepto'] : $cliente . ' ' . $p['numero'],
            'cliente_id' => (int) $p['cliente_id'], 'servicios' => array_keys($importes), 'importes' => $importes,
            'libres' => lineas_libres(lineas_presupuesto($id)), 'tipo_proyecto_id' => $p['tipo_proyecto_id'] ? (int) $p['tipo_proyecto_id'] : null];
    }
    if ($tipo === 'propuesta') {
        $p = fila("SELECT * FROM propuestas WHERE id = ? AND estado = 'aceptado'", [$id]);
        if (!$p) {
            return null;
        }
        [$servicios, $importes] = servicios_de_propuesta($id);
        return ['tipo' => 'propuesta', 'id' => $id, 'etiqueta' => 'propuesta ' . $p['nombre'], 'nombre' => titulo_propuesta($id) ?: $p['nombre'],
            'cliente_id' => (int) $p['cliente_id'], 'servicios' => $servicios, 'importes' => $importes];
    }
    return null;
}

/** Origen pedido en la URL (?presupuesto= o ?propuesta=) o en el formulario (origen_tipo, origen_id). */
function origen_pedido(): ?array
{
    if (!empty($_GET['presupuesto'])) {
        return origen_proyecto('presupuesto', (int) $_GET['presupuesto']);
    }
    if (!empty($_GET['propuesta'])) {
        return origen_proyecto('propuesta', (int) $_GET['propuesta']);
    }
    return origen_proyecto(entrada('origen_tipo'), entrada_int('origen_id'));
}

/**
 * Nuevo proyecto. Sin nada en la dirección: «Empieza eligiendo…» (tipos y proyecto en blanco).
 * ?tipo=ID: paso 1 con los servicios de ese tipo delante y lo que trae cada uno.
 * ?blanco=1: proyecto vacío al que luego se añaden tareas de la biblioteca.
 * Desde un presupuesto o propuesta se va directo al paso 1.
 */
function proyecto_nuevo_ver(): void
{
    $cliente = (int) ($_GET['cliente'] ?? 0);
    $origen = origen_pedido();
    $tipos = tipos_proyecto_visual(false);
    $tipoId = (int) ($_GET['tipo'] ?? 0);
    $errores = errores_formulario();
    $servicios = servicios_con_resumen();
    if (!$origen && !isset($_GET['blanco']) && !isset($tipos[$tipoId]) && !$errores) {
        vista('proyectos/elegir', [
            'titulo' => 'Nuevo proyecto',
            'seccion' => 'proyectos',
            'tipos' => $tipos,
            'servicios' => $servicios,
            'cliente' => $cliente,
        ]);
        return;
    }
    if (isset($_GET['blanco']) && !$origen) {
        vista('proyectos/blanco', [
            'titulo' => 'Proyecto en blanco',
            'seccion' => 'proyectos',
            'clientes' => opciones_clientes(null),
            'cliente' => valor_anterior('cliente_id', $cliente ?: ''),
            'tipos' => array_map(fn ($t) => $t['nombre'], $tipos),
            'errores' => $errores,
        ]);
        return;
    }
    vista('proyectos/nuevo', [
        'titulo' => 'Nuevo proyecto',
        'seccion' => 'proyectos',
        'clientes' => opciones_clientes($origen['cliente_id'] ?? null),
        'cliente' => $origen['cliente_id'] ?? ($cliente ?: ''),
        'tipos' => $tipos,
        'tipoElegido' => isset($tipos[$tipoId]) ? $tipoId : 0,
        'servicios' => $servicios,
        'origen' => $origen,
        'errores' => $errores,
    ]);
}

/** Crea un proyecto vacío y lleva a la biblioteca para llenarlo. */
function proyecto_blanco_crear(): void
{
    $errores = [];
    $nombre = mb_substr(entrada('nombre'), 0, 190);
    if ($nombre === '') {
        $errores['nombre'] = 'Ponle un nombre al proyecto.';
    }
    $cliente = entrada_int('cliente_id') ?: null;
    if ($cliente && !valor('SELECT id FROM clientes WHERE id = ?', [$cliente])) {
        $cliente = null;
    }
    $tipos = tipos_proyecto_visual(false);
    $tipo = entrada_int('tipo_proyecto_id');
    if (!isset($tipos[$tipo])) {
        $errores['tipo_proyecto_id'] = 'Elige el tipo.';
    }
    $inicio = leer_fecha('fecha_inicio');
    $entrega = leer_fecha('fecha_entrega');
    if ($inicio && $entrega && $entrega < $inicio) {
        $errores['fecha_entrega'] = 'La entrega no puede ser antes del inicio.';
    }
    if ($errores) {
        recordar_formulario($errores);
        aviso('Revisa los campos marcados.', 'error');
        redirigir('/proyectos/nuevo?blanco=1');
    }
    $id = insertar('proyectos', [
        'nombre' => $nombre, 'cliente_id' => $cliente, 'tipo_proyecto_id' => $tipo, 'estado' => 'por_empezar',
        'fecha_inicio' => $inicio, 'fecha_entrega' => $entrega,
        'estado_cambiado' => date('Y-m-d H:i:s'), 'creado' => date('Y-m-d H:i:s'),
    ]);
    aviso('Proyecto «' . $nombre . '» creado. Añádele tareas de la biblioteca o escribe las tuyas.');
    redirigir('/proyectos/' . $id . '/biblioteca?nuevo=1');
}

/** Lee y valida el paso 1. Devuelve [datos, errores]. */
function datos_paso1(): array
{
    $errores = [];
    $nombre = mb_substr(entrada('nombre'), 0, 190);
    if ($nombre === '') {
        $errores['nombre'] = 'Ponle un nombre al proyecto.';
    }
    $cliente = entrada_int('cliente_id') ?: null;
    if ($cliente && !valor('SELECT id FROM clientes WHERE id = ?', [$cliente])) {
        $cliente = null;
    }
    $servicios = array_values(array_unique(array_map('intval', (array) ($_POST['servicios'] ?? []))));
    $servicios = array_values(array_filter($servicios, fn ($id) => (bool) valor('SELECT id FROM servicios WHERE id = ?', [$id])));
    if (!$servicios && !(origen_pedido()['libres'] ?? [])) {
        $errores['servicios'] = 'Elige al menos un servicio.';
    }
    $inicio = leer_fecha('fecha_inicio');
    $entrega = leer_fecha('fecha_entrega');
    if ($inicio && $entrega && $entrega < $inicio) {
        $errores['fecha_entrega'] = 'La entrega no puede ser antes del inicio.';
    }
    $estado = entrada('estado');
    if (!isset(ESTADOS_PROYECTO[$estado]) || $estado === 'terminado') {
        $estado = 'por_empezar';
    }
    return [[
        'nombre' => $nombre, 'cliente_id' => $cliente, 'servicios' => $servicios,
        'fecha_inicio' => $inicio, 'fecha_entrega' => $entrega, 'estado' => $estado,
    ], $errores];
}

/** Datos de cada servicio para el paso 2: parámetros, plantilla, valores y tareas marcadas. */
function preparar_paso2(array $servicios, bool $conEnvio, array $importes = []): array
{
    $bloques = [];
    foreach ($servicios as $sid) {
        $s = servicio($sid);
        $parametros = parametros_servicio($sid);
        $plantilla = tareas_plantilla($sid);
        $valores = valores_defecto($parametros);
        $incluidas = array_map(fn ($t) => (int) $t['id'], $plantilla);
        if ($conEnvio) {
            foreach ($parametros as $p) {
                $v = str_replace(',', '.', (string) ($_POST['valores'][$sid][$p['clave']] ?? ''));
                if (is_numeric($v) && (float) $v >= 0) {
                    $valores[$p['clave']] = (float) $v;
                }
            }
            $incluidas = array_map('intval', (array) ($_POST['incluye'][$sid] ?? []));
        }
        $bloques[$sid] = [
            's' => $s, 'parametros' => $parametros, 'plantilla' => $plantilla, 'valores' => $valores, 'incluidas' => $incluidas,
            'importe' => $conEnvio ? (string) ($_POST['importe'][$sid] ?? '') : (isset($importes[$sid]) ? numero_campo($importes[$sid]) : ''),
            'minutos' => array_sum(array_map(fn ($t) => in_array((int) $t['id'], $incluidas, true) ? minutos_tarea_plantilla($t, $valores) : 0, $plantilla)),
        ];
    }
    return $bloques;
}

/** POST del paso 1 (o «Recalcular» del paso 2): pinta el paso 2. */
function proyecto_nuevo_paso2(): void
{
    [$datos, $errores] = datos_paso1();
    if ($errores) {
        recordar_formulario($errores);
        redirigir('/proyectos/nuevo' . (entrada_int('tipo_elegido') ? '?tipo=' . entrada_int('tipo_elegido') : ''));
    }
    $conEnvio = entrada('paso') === '2';
    $origen = origen_pedido();
    $bloques = preparar_paso2($datos['servicios'], $conEnvio, $origen['importes'] ?? []);
    $tipos = tipos_para_proyecto($bloques, $origen);
    $tipoOrigen = $origen['tipo_proyecto_id'] ?? null;
    vista('proyectos/paso2', [
        'titulo' => 'Nuevo proyecto: qué incluye',
        'seccion' => 'proyectos',
        'datos' => $datos,
        'bloques' => $bloques,
        'tipos' => $tipos,
        'tipoPrincipal' => $conEnvio ? entrada_int('tipo_proyecto_id') : ($tipoOrigen && isset($tipos[$tipoOrigen]) ? $tipoOrigen : (int) array_key_first($tipos)),
        'origen' => $origen,
        'libres' => decision_libres($origen['libres'] ?? [], $conEnvio),
        'tiposTarea' => array_column(filas('SELECT id, nombre FROM tipos_tarea ORDER BY orden, id'), 'nombre', 'id'),
    ]);
}

/** Tipos de proyecto que se pueden elegir como principal: los de los servicios y el del presupuesto (o todos si no hay). */
function tipos_para_proyecto(array $bloques, ?array $origen): array
{
    $tipos = [];
    foreach ($bloques as $b) {
        $tipos[$b['s']['tipo_proyecto_id']] = $b['s']['tipo_nombre'];
    }
    $todos = array_column(filas('SELECT id, nombre FROM tipos_proyecto ORDER BY orden'), 'nombre', 'id');
    if (!empty($origen['tipo_proyecto_id']) && isset($todos[$origen['tipo_proyecto_id']])) {
        $tipos[$origen['tipo_proyecto_id']] = $todos[$origen['tipo_proyecto_id']];
    }
    return $tipos ?: $todos;
}

/** Sufijos para que las tareas repetidas entre servicios no se confundan: «Reunión inicial · Web». */
function sufijos_tareas(array $bloques): array
{
    $usos = [];
    foreach ($bloques as $sid => $b) {
        foreach ($b['plantilla'] as $t) {
            if (in_array((int) $t['id'], $b['incluidas'], true)) {
                $usos[$t['nombre']][$sid] = true;
            }
        }
    }
    $porTipo = array_count_values(array_map(fn ($b) => $b['s']['tipo_nombre'], $bloques));
    $sufijos = [];
    foreach ($bloques as $sid => $b) {
        $etiqueta = $porTipo[$b['s']['tipo_nombre']] > 1 ? $b['s']['nombre'] : $b['s']['tipo_nombre'];
        foreach ($usos as $nombre => $servicios) {
            if (count($servicios) > 1 && isset($servicios[$sid])) {
                $sufijos[$sid][$nombre] = ' · ' . $etiqueta;
            }
        }
    }
    return $sufijos;
}

/** Añade al proyecto los servicios del paso 2 con sus tareas. */
function guardar_servicios_en_proyecto(int $proyectoId, array $bloques): int
{
    $sufijos = sufijos_tareas($bloques);
    $creadas = 0;
    foreach ($bloques as $sid => $b) {
        $psId = insertar('proyecto_servicios', [
            'proyecto_id' => $proyectoId,
            'servicio_id' => $sid,
            'nombre' => $b['s']['nombre'],
            'tipo_proyecto_id' => $b['s']['tipo_proyecto_id'],
            'importe' => leer_importe($b['importe']),
            'valores' => json_encode($b['valores'], JSON_UNESCAPED_UNICODE),
            'orden' => siguiente_orden('proyecto_servicios', 'proyecto_id', $proyectoId),
        ]);
        $creadas += crear_tareas_de_plantilla($proyectoId, $psId, $b['plantilla'], $b['incluidas'], $b['valores'], $sufijos[$sid] ?? []);
    }
    return $creadas;
}

function proyecto_crear(): void
{
    [$datos, $errores] = datos_paso1();
    if ($errores) {
        recordar_formulario($errores);
        redirigir('/proyectos/nuevo' . (entrada_int('tipo_elegido') ? '?tipo=' . entrada_int('tipo_elegido') : ''));
    }
    $bloques = preparar_paso2($datos['servicios'], true);
    $origen = origen_pedido();
    $tipo = entrada_int('tipo_proyecto_id');
    $tiposValidos = array_map('intval', array_keys(tipos_para_proyecto($bloques, $origen)));
    if (!in_array($tipo, $tiposValidos, true)) {
        $tipo = $tiposValidos[0];
    }
    $libres = decision_libres($origen['libres'] ?? [], true);
    [$id, $creadas] = transaccion(function () use ($datos, $bloques, $tipo, $origen, $libres) {
        $id = insertar('proyectos', [
            'nombre' => $datos['nombre'], 'cliente_id' => $datos['cliente_id'], 'tipo_proyecto_id' => $tipo,
            'estado' => $datos['estado'], 'fecha_inicio' => $datos['fecha_inicio'], 'fecha_entrega' => $datos['fecha_entrega'],
            'presupuesto_id' => ($origen['tipo'] ?? '') === 'presupuesto' ? $origen['id'] : null,
            'propuesta_id' => ($origen['tipo'] ?? '') === 'propuesta' ? $origen['id'] : null,
            'estado_cambiado' => date('Y-m-d H:i:s'), 'creado' => date('Y-m-d H:i:s'),
        ]);
        if ($origen) {
            // El documento queda ligado al proyecto (y su PDF, en los documentos del proyecto).
            $tabla = $origen['tipo'] === 'presupuesto' ? 'presupuestos' : 'propuestas';
            consulta("UPDATE $tabla SET proyecto_id = ? WHERE id = ?", [$id, $origen['id']]);
            consulta("UPDATE cliente_documentos SET proyecto_id = ? WHERE id = (SELECT documento_id FROM $tabla WHERE id = ?)", [$id, $origen['id']]);
            if ($origen['tipo'] === 'presupuesto') {
                consulta('UPDATE presupuestos SET volcado = NOW() WHERE id = ?', [$origen['id']]);
            }
        }
        return [$id, guardar_servicios_en_proyecto($id, $bloques) + crear_tareas_libres($id, $libres)];
    });
    aviso("Proyecto creado con $creadas tareas.");
    redirigir('/proyectos/' . $id);
}

/* ---------- Añadir un servicio a un proyecto que ya existe ---------- */

function proyecto_servicio_nuevo(int $id): void
{
    $p = proyecto($id);
    $sid = entrada_int('servicio_id');
    if (!$sid || !valor('SELECT id FROM servicios WHERE id = ?', [$sid])) {
        aviso('Elige un servicio.', 'error');
        redirigir('/proyectos/' . $id . '#servicios');
    }
    $conEnvio = entrada('paso') === '2';
    $bloques = preparar_paso2([$sid], $conEnvio);
    if (entrada('accion') === 'crear') {
        $creadas = transaccion(fn () => guardar_servicios_en_proyecto($id, $bloques));
        aviso("Servicio añadido con $creadas tareas.");
        redirigir('/proyectos/' . $id . '#tareas');
    }
    vista('proyectos/anadir_servicio', ['titulo' => 'Añadir servicio', 'seccion' => 'proyectos', 'p' => $p, 'bloques' => $bloques]);
}

/* ---------- Ficha ---------- */

function tareas_proyecto(int $proyectoId, bool $recurrentes = false): array
{
    $tareas = filas('SELECT t.*, tt.nombre AS tipo_nombre, tt.icono AS tipo_icono, ' . sql_cuentas_tarea() . '
        FROM tareas t JOIN tipos_tarea tt ON tt.id = t.tipo_tarea_id
        WHERE t.proyecto_id = ? AND (t.recurrencia_id IS ' . ($recurrentes ? 'NOT ' : '') . 'NULL)
        ORDER BY ' . ($recurrentes ? 't.fecha, t.id' : 't.orden, t.id'), [$proyectoId]);
    return $tareas;
}

function proyecto_ver(int $id): void
{
    $p = proyecto($id);
    $servicios = filas('SELECT * FROM proyecto_servicios WHERE proyecto_id = ? ORDER BY orden, id', [$id]);
    $tareas = tareas_proyecto($id);
    $propio = $p['tipo_clave'] === 'propio';
    $reales = minutos_reales(array_column($tareas, 'id'));
    $conSemaforo = ESTADOS_PROYECTO[$p['estado']]['semaforo'] ?? false;
    $plan = plan();
    $estados = estados_proyecto($id);
    $columnas = columnas_estado($estados);
    $porClave = array_column($columnas, null, 'clave');
    foreach ($tareas as &$t) {
        // Estado propio que se enseña (sin estado guardado: el primero de su bloque).
        $col = $porClave[columna_de_tarea($t, $columnas)];
        $t['columna'] = $col['clave'];
        if ($col['estado_id']) {
            $t['estado_nombre'] = $col['nombre'];
            $t['estado_color'] = $col['color'];
        }
        $t['minutos_reales'] = $reales[(int) $t['id']] ?? 0;
        $t['restantes'] = minutos_restantes((int) $t['minutos_estimados'], $t['minutos_reales']);
        $t['plan'] = $plan['tareas'][(int) $t['id']] ?? null;
        $t['pausada'] = pausa_proyecto($p) !== null || !empty($t['servicio_pausa']);
        $t['semaforo'] = $conSemaforo && !semaforo_en_pausa($p, $t['servicio_pausa']) ? semaforo_tarea($t, $p['fecha_entrega'], $t['restantes']) : null;
    }
    unset($t);
    $documentos = filas('SELECT * FROM cliente_documentos WHERE proyecto_id = ? ORDER BY carpeta, fecha DESC, id DESC', [$id]);
    $carpetas = [];
    foreach ($documentos as $d) {
        $carpetas[$d['carpeta']][] = $d;
    }
    ksort($carpetas, SORT_NATURAL | SORT_FLAG_CASE);
    vista('proyectos/ficha', [
        'titulo' => $p['nombre'],
        'seccion' => 'proyectos',
        'p' => $p,
        'tipo' => tipos_proyecto_visual()[(int) $p['tipo_proyecto_id']] ?? null,
        'propio' => $propio,
        'servicios' => $servicios,
        'tareas' => $tareas,
        'agrupar' => ($_GET['agrupar'] ?? '') === 'estado' ? 'estado' : 'servicio',
        'recuento' => recuento_proyecto($id),
        'horas' => resumen_horas_proyecto($tareas, $servicios),
        'minutosMes' => minutos_trabajados_proyectos([$id], date('Y-m-01 00:00:00')),
        'notas' => filas('SELECT * FROM cliente_notas WHERE proyecto_id = ? ORDER BY creada DESC', [$id]),
        'comentarios' => comentarios(null, $id),
        'estados' => $estados,
        'columnas' => $columnas,
        'facturacion' => facturacion_proyecto($p, $servicios),
        'pausa' => pausa_proyecto($p),
        'pausasActivas' => pausas_activas($id),
        'formularios' => formularios_de_proyecto($id),
        'formulariosSugeridos' => formularios_sugeridos($p),
        'correoCliente' => $p['cliente_id'] ? (string) valor('SELECT correo FROM clientes WHERE id = ?', [$p['cliente_id']]) : '',
        'historialPausas' => filas('SELECT * FROM pausas WHERE proyecto_id = ? ORDER BY hasta DESC LIMIT 20', [$id]),
        'carpetas' => $carpetas,
        'nDocumentos' => count($documentos),
        'recurrencias' => $propio ? filas('SELECT r.*, tt.nombre AS tipo_nombre FROM recurrencias r JOIN tipos_tarea tt ON tt.id = r.tipo_tarea_id WHERE r.proyecto_id = ? ORDER BY r.orden, r.id', [$id]) : [],
        'recurrentesPendientes' => $propio ? filas("SELECT t.* FROM tareas t WHERE t.proyecto_id = ? AND t.recurrencia_id IS NOT NULL AND t.estado <> 'hecha' AND t.fecha <= CURDATE() ORDER BY t.fecha, t.id", [$id]) : [],
        'tiposTarea' => array_column(filas('SELECT id, nombre FROM tipos_tarea ORDER BY orden, id'), 'nombre', 'id'),
        'tiposProyecto' => array_column(filas('SELECT id, nombre FROM tipos_proyecto ORDER BY orden'), 'nombre', 'id'),
        'clientes' => opciones_clientes($p['cliente_id'] ? (int) $p['cliente_id'] : null),
        'serviciosDisponibles' => servicios_activos_por_tipo(),
        'errores' => errores_formulario(),
    ]);
}

/* ---------- Notas y archivos del proyecto (con o sin cliente) ---------- */

function proyecto_nota_crear(int $id): void
{
    $p = proyecto($id);
    $texto = entrada('texto');
    if ($texto === '') {
        aviso('La nota está vacía.', 'error');
    } else {
        insertar('cliente_notas', ['cliente_id' => $p['cliente_id'], 'proyecto_id' => $id, 'texto' => $texto, 'creada' => date('Y-m-d H:i:s')]);
        aviso('Nota guardada.');
    }
    redirigir('/proyectos/' . $id . '#notas');
}

function proyecto_archivos_subir(int $id): void
{
    $p = proyecto($id);
    [$guardados, $errores] = guardar_archivos_subidos($p['cliente_id'] ? (int) $p['cliente_id'] : null, $id, limpiar_carpeta(entrada('carpeta')));
    avisar_subida($guardados, $errores);
    redirigir('/proyectos/' . $id . '#archivos');
}

/* ---------- Biblioteca de tareas ---------- */

/** Bloque (servicio del proyecto) al que van las tareas: null = «Otras tareas». */
function bloque_del_proyecto(int $proyectoId, int $bloque): ?int
{
    return $bloque && valor('SELECT id FROM proyecto_servicios WHERE id = ? AND proyecto_id = ?', [$bloque, $proyectoId]) ? $bloque : null;
}

function proyecto_biblioteca_ver(int $id): void
{
    $p = proyecto($id);
    vista('proyectos/biblioteca', [
        'titulo' => 'Biblioteca de tareas',
        'seccion' => 'proyectos',
        'p' => $p,
        'tipos' => tipos_proyecto_visual(false),
        'servicios' => servicios_con_resumen(),
        'bloques' => ['' => 'Otras tareas'] + array_column(filas('SELECT id, nombre FROM proyecto_servicios WHERE proyecto_id = ? ORDER BY orden, id', [$id]), 'nombre', 'id'),
        'bloque' => bloque_del_proyecto($id, (int) ($_GET['bloque'] ?? 0)),
        'tiposTarea' => array_column(filas('SELECT id, nombre FROM tipos_tarea ORDER BY orden, id'), 'nombre', 'id'),
        'nuevo' => isset($_GET['nuevo']),
    ]);
}

function proyecto_biblioteca_anadir(int $id): void
{
    proyecto($id);
    $bloque = bloque_del_proyecto($id, entrada_int('bloque'));
    $elegidas = [];
    foreach ((array) ($_POST['tareas'] ?? []) as $ptid) {
        $ptid = (int) $ptid;
        $defecto = valor('SELECT minutos FROM plantilla_tareas WHERE id = ?', [$ptid]);
        if ($defecto === null) {
            continue;
        }
        $elegidas[$ptid] = leer_horas((string) ($_POST['horas'][$ptid] ?? '')) ?? (int) $defecto;
    }
    // Tareas nuevas escritas a mano en la misma pantalla.
    $nuevas = [];
    $tipoDefecto = (int) valor('SELECT id FROM tipos_tarea ORDER BY orden, id LIMIT 1');
    foreach ((array) ($_POST['nuevas'] ?? []) as $n) {
        $nombre = mb_substr(trim((string) ($n['nombre'] ?? '')), 0, 190);
        if ($nombre === '') {
            continue;
        }
        $tipo = (int) ($n['tipo'] ?? 0);
        $nuevas[] = [$nombre, leer_horas((string) ($n['horas'] ?? '')) ?? 60, valor('SELECT id FROM tipos_tarea WHERE id = ?', [$tipo]) ? $tipo : $tipoDefecto];
    }
    if (!$elegidas && !$nuevas) {
        aviso('Marca alguna tarea de la biblioteca o escribe una nueva.', 'error');
        redirigir('/proyectos/' . $id . '/biblioteca' . ($bloque ? '?bloque=' . $bloque : ''));
    }
    $creadas = transaccion(function () use ($id, $bloque, $elegidas, $nuevas) {
        $n = crear_tareas_biblioteca($id, $bloque, $elegidas);
        $orden = (int) valor('SELECT COALESCE(MAX(orden), 0) FROM tareas WHERE proyecto_id = ?', [$id]);
        foreach ($nuevas as [$nombre, $minutos, $tipo]) {
            insertar('tareas', [
                'proyecto_id' => $id, 'proyecto_servicio_id' => $bloque, 'nombre' => $nombre, 'tipo_tarea_id' => $tipo,
                'minutos_estimados' => $minutos, 'orden' => ++$orden, 'creada' => date('Y-m-d H:i:s'),
            ]);
            $n++;
        }
        return $n;
    });
    aviso($creadas === 1 ? 'Añadida 1 tarea.' : "Añadidas $creadas tareas.");
    redirigir('/proyectos/' . $id . '#lista');
}

function proyecto_guardar(int $id): void
{
    $p = proyecto($id);
    $nombre = mb_substr(entrada('nombre'), 0, 190);
    $inicio = leer_fecha('fecha_inicio');
    $entrega = leer_fecha('fecha_entrega');
    $errores = [];
    if ($nombre === '') {
        $errores['nombre'] = 'El nombre es obligatorio.';
    }
    if ($inicio && $entrega && $entrega < $inicio) {
        $errores['fecha_entrega'] = 'La entrega no puede ser antes del inicio.';
    }
    if ($errores) {
        recordar_formulario($errores);
        aviso('Revisa los campos marcados.', 'error');
        redirigir('/proyectos/' . $id . '#datos');
    }
    $tipo = entrada_int('tipo_proyecto_id');
    $cliente = entrada_int('cliente_id') ?: null;
    if ($cliente && !valor('SELECT id FROM clientes WHERE id = ?', [$cliente])) {
        $cliente = $p['cliente_id'];
    }
    $cambios = [
        'nombre' => $nombre,
        'fecha_inicio' => $inicio,
        'fecha_entrega' => $entrega,
        'notas' => entrada('notas'),
        'tipo_proyecto_id' => valor('SELECT id FROM tipos_proyecto WHERE id = ?', [$tipo]) ? $tipo : $p['tipo_proyecto_id'],
        'cliente_id' => $cliente,
        'entrega_fija' => $entrega && entrada_bool('entrega_fija') ? 1 : 0,
        'actualizado' => date('Y-m-d H:i:s'),
    ];
    actualizar('proyectos', $id, $cambios);
    // El aviso «Cambio de fechas» de la fase 4 se apoyará en este mensaje.
    $fechasCambiadas = $p['fecha_entrega'] !== $entrega || $p['fecha_inicio'] !== $inicio;
    aviso($fechasCambiadas ? 'Proyecto guardado. Has cambiado las fechas.' : 'Proyecto guardado.');
    redirigir('/proyectos/' . $id);
}

/** Cambiar el estado. Pasar a Terminado siempre pide confirmación (también sin JavaScript). */
function proyecto_estado(int $id): void
{
    $p = proyecto($id);
    $estado = entrada('estado');
    if (!isset(ESTADOS_PROYECTO[$estado])) {
        aviso('Estado no válido.', 'error');
        redirigir('/proyectos/' . $id);
    }
    $volver = ruta_volver('/proyectos/' . $id);
    if ($estado === 'terminado' && entrada('confirmado') !== '1') {
        $r = recuento_proyecto($id);
        vista('proyectos/confirmar_terminar', ['titulo' => 'Terminar proyecto', 'seccion' => 'proyectos', 'p' => $p, 'r' => $r, 'volver' => $volver]);
        return;
    }
    if (!(ESTADOS_PROYECTO[$estado]['semaforo'] ?? false) || $estado === 'revision_cliente') {
        // Fuera de producción, o esperando la revisión del cliente, no hay tarea en curso: se para su cronómetro.
        parar_tareas_en_curso('proyecto_id = ?', [$id]);
    }
    $saleDeRevision = $p['estado'] === 'revision_cliente' && $estado !== 'revision_cliente';
    actualizar('proyectos', $id, [
        'estado' => $estado,
        'estado_cambiado' => date('Y-m-d H:i:s'),
        'terminado_en' => $estado === 'terminado' ? date('Y-m-d H:i:s') : null,
        'actualizado' => date('Y-m-d H:i:s'),
    ]);
    $mensaje = 'Estado: ' . nombre_estado_proyecto($estado) . '.';
    if ($estado === 'revision_cliente') {
        $mensaje .= ' Sale del plan mientras el cliente revisa' . ((int) $p['entrega_fija'] ? '; la entrega es fija, así que el semáforo sigue contando.' : ' y su semáforo se para.');
    } elseif ($saleDeRevision && in_array($estado, ESTADOS_ACTIVOS, true)) {
        guardar_pausa_terminada($id, null, 'Proyecto entero', 'revision', 'Estado «Revisión de cliente»', $p['estado_cambiado']);
        $mensaje = $p['pausa_motivo'] ? $mensaje . ' Sigue en pausa (' . (MOTIVOS_PAUSA[$p['pausa_motivo']] ?? '') . ').' : aviso_reanudar('Proyecto', $p, recolocar_tras_pausa($id));
    }
    aviso($mensaje, $estado === 'terminado' ? 'celebrar' : 'ok');
    redirigir($volver);
}

function proyecto_borrar(int $id): void
{
    $p = proyecto($id);
    // Notas y archivos sin cliente solo existen para este proyecto: se van con él.
    foreach (filas('SELECT * FROM cliente_documentos WHERE proyecto_id = ? AND cliente_id IS NULL', [$id]) as $d) {
        @unlink(ruta_doc($d));
    }
    consulta('DELETE FROM cliente_documentos WHERE proyecto_id = ? AND cliente_id IS NULL', [$id]);
    consulta('DELETE FROM cliente_notas WHERE proyecto_id = ? AND cliente_id IS NULL', [$id]);
    consulta('DELETE FROM proyectos WHERE id = ?', [$id]);
    aviso('Proyecto «' . $p['nombre'] . '» borrado.');
    redirigir($p['cliente_id'] ? '/clientes/' . $p['cliente_id'] . '#proyectos' : '/proyectos');
}

/* ---------- Servicios del proyecto ---------- */

function proyecto_servicio(int $id): array
{
    return fila('SELECT * FROM proyecto_servicios WHERE id = ?', [$id]) ?? no_encontrado();
}

function proyecto_servicio_guardar(int $id): void
{
    $ps = proyecto_servicio($id);
    $importe = entrada('importe');
    $valor = leer_importe($importe);
    if ($importe !== '' && $valor === null) {
        aviso('Escribe el importe como 1.200,50 o 1200.', 'error');
        redirigir('/proyectos/' . $ps['proyecto_id'] . '#servicios');
    }
    actualizar('proyecto_servicios', $id, ['importe' => $valor, 'gasto_asociado' => entrada_bool('gasto_asociado') ? 1 : 0]);
    aviso('Servicio guardado.');
    redirigir('/proyectos/' . $ps['proyecto_id'] . '#servicios');
}

function proyecto_servicio_borrar(int $id): void
{
    $ps = proyecto_servicio($id);
    // Las tareas del servicio se quedan en el proyecto, sin servicio, por si ya llevan trabajo.
    consulta('DELETE FROM proyecto_servicios WHERE id = ?', [$id]);
    aviso('Servicio quitado del proyecto. Sus tareas siguen en «Otras tareas».');
    redirigir('/proyectos/' . $ps['proyecto_id'] . '#servicios');
}

/* ---------- Recurrencias (tipo Propio) ---------- */

function datos_recurrencia(): array
{
    $errores = [];
    $nombre = mb_substr(entrada('nombre'), 0, 190);
    if ($nombre === '') {
        $errores[] = 'Pon el nombre de la tarea.';
    }
    $regla = entrada('regla');
    if (!isset(REGLAS_REPETICION[$regla])) {
        $errores[] = 'Elige cómo se repite.';
    }
    $dia = entrada_int('dia_semana');
    if ($regla === 'semanal' && ($dia < 1 || $dia > 7)) {
        $errores[] = 'Elige el día de la semana.';
    }
    $fechas = [];
    if ($regla === 'anual') {
        foreach (preg_split('/[\s,;]+/', entrada('fechas')) as $f) {
            if (preg_match('#^(\d{1,2})[/-](\d{1,2})$#', $f, $m) && checkdate((int) $m[2], (int) $m[1], 2024)) {
                $fechas[] = sprintf('%02d-%02d', $m[2], $m[1]);
            } elseif ($f !== '') {
                $errores[] = "«{$f}» no es una fecha válida: escribe día/mes, por ejemplo 29/3.";
            }
        }
        if (!$fechas && !$errores) {
            $errores[] = 'Escribe al menos una fecha (día/mes).';
        }
    }
    $minutos = leer_horas(entrada('horas')) ?? 0;
    if ($minutos <= 0) {
        $errores[] = 'Escribe el tiempo, por ejemplo 0,25 o 15 min.';
    }
    $tipo = entrada_int('tipo_tarea_id');
    if (!valor('SELECT id FROM tipos_tarea WHERE id = ?', [$tipo])) {
        $tipo = (int) valor('SELECT id FROM tipos_tarea ORDER BY orden LIMIT 1');
    }
    return [[
        'nombre' => $nombre,
        'descripcion' => entrada('descripcion') ?: null,
        'tipo_tarea_id' => $tipo,
        'minutos' => $minutos,
        'regla' => $regla,
        'dia_semana' => $regla === 'semanal' ? $dia : null,
        'fechas' => $regla === 'anual' ? implode(',', $fechas) : null,
        'ajuste' => $regla === 'anual' ? (entrada('ajuste') === 'siguiente' ? 'siguiente' : 'anterior') : null,
    ], $errores];
}

/** «29/3, 29/6» a partir de «03-29,06-29». */
function fechas_legibles(?string $fechas): string
{
    return implode(', ', array_map(fn ($md) => (int) substr($md, 3) . '/' . (int) substr($md, 0, 2), array_filter(explode(',', (string) $fechas))));
}

function recurrencia_crear(int $proyectoId): void
{
    $p = proyecto($proyectoId);
    if ($p['tipo_clave'] !== 'propio') {
        no_encontrado();
    }
    [$datos, $errores] = datos_recurrencia();
    if ($errores) {
        aviso(implode(' ', $errores), 'error');
        redirigir('/proyectos/' . $proyectoId . '#recurrentes');
    }
    insertar('recurrencias', $datos + ['proyecto_id' => $proyectoId, 'desde' => date('Y-m-d'), 'orden' => siguiente_orden('recurrencias', 'proyecto_id', $proyectoId)]);
    generar_recurrencias(true);
    aviso('Tarea recurrente creada.');
    redirigir('/proyectos/' . $proyectoId . '#recurrentes');
}

function recurrencia(int $id): array
{
    return fila('SELECT * FROM recurrencias WHERE id = ?', [$id]) ?? no_encontrado();
}

function recurrencia_guardar(int $id): void
{
    $r = recurrencia($id);
    [$datos, $errores] = datos_recurrencia();
    if ($errores) {
        aviso(implode(' ', $errores), 'error');
        redirigir('/proyectos/' . $r['proyecto_id'] . '#recurrentes');
    }
    transaccion(function () use ($id, $datos) {
        actualizar('recurrencias', $id, $datos);
        // Las ocurrencias futuras sin empezar se rehacen con la regla nueva; las pasadas se quedan.
        consulta("DELETE FROM tareas WHERE recurrencia_id = ? AND estado = 'por_hacer' AND fecha > CURDATE()", [$id]);
        consulta('UPDATE recurrencias SET generada_hasta = CURDATE(), desde = GREATEST(desde, CURDATE()) WHERE id = ?', [$id]);
    });
    generar_recurrencias(true);
    aviso('Tarea recurrente guardada. Las próximas ocurrencias siguen la regla nueva.');
    redirigir('/proyectos/' . $r['proyecto_id'] . '#recurrentes');
}

function recurrencia_activar(int $id): void
{
    $r = recurrencia($id);
    $activa = (int) $r['activa'] ? 0 : 1;
    if ($activa) {
        // Al reactivar no se crean de golpe las ocurrencias del tiempo en pausa.
        consulta('UPDATE recurrencias SET activa = 1, desde = CURDATE(), generada_hasta = NULL WHERE id = ?', [$id]);
        generar_recurrencias(true);
    } else {
        consulta('UPDATE recurrencias SET activa = 0 WHERE id = ?', [$id]);
        consulta("DELETE FROM tareas WHERE recurrencia_id = ? AND estado = 'por_hacer' AND fecha > CURDATE()", [$id]);
    }
    aviso($activa ? 'Tarea recurrente reanudada.' : 'Tarea recurrente en pausa: no se crean más ocurrencias.');
    redirigir('/proyectos/' . $r['proyecto_id'] . '#recurrentes');
}

function recurrencia_borrar(int $id): void
{
    $r = recurrencia($id);
    transaccion(function () use ($id) {
        consulta("DELETE FROM tareas WHERE recurrencia_id = ? AND estado = 'por_hacer' AND fecha > CURDATE()", [$id]);
        consulta('DELETE FROM recurrencias WHERE id = ?', [$id]);
    });
    aviso('Tarea recurrente borrada. Las ocurrencias ya pasadas se conservan.');
    redirigir('/proyectos/' . $r['proyecto_id'] . '#recurrentes');
}

/* ---------- Fase 6: estados de tarea propios, coste por hora y gastos ---------- */

function estado_propio(int $id): array
{
    return fila('SELECT * FROM proyecto_estados WHERE id = ?', [$id]) ?? no_encontrado();
}

function datos_estado_propio(): array
{
    $nombre = mb_substr(trim(entrada('nombre')), 0, 60);
    $color = max(0, min(7, entrada_int('color')));
    return [$nombre, $color];
}

function estado_propio_crear(int $proyectoId): void
{
    proyecto($proyectoId);
    $bloque = entrada('bloque');
    [$nombre, $color] = datos_estado_propio();
    if (!isset(BLOQUES_TAREA[$bloque]) || $nombre === '') {
        aviso('Escribe el nombre del estado y elige su bloque.', 'error');
        redirigir('/proyectos/' . $proyectoId . '#estados');
    }
    $primero = !primer_estado_de_bloque($proyectoId, $bloque);
    $id = insertar('proyecto_estados', ['proyecto_id' => $proyectoId, 'bloque' => $bloque, 'nombre' => $nombre, 'color' => $color,
        'orden' => (int) valor('SELECT COALESCE(MAX(orden), 0) + 1 FROM proyecto_estados WHERE proyecto_id = ? AND bloque = ?', [$proyectoId, $bloque])]);
    if ($primero) {
        // El primer estado propio de un bloque recoge las tareas que ya estaban en ese bloque.
        consulta('UPDATE tareas SET estado_id = ? WHERE proyecto_id = ? AND estado = ? AND estado_id IS NULL', [$id, $proyectoId, $bloque]);
    }
    aviso('Estado «' . $nombre . '» creado en «' . BLOQUES_TAREA[$bloque] . '».');
    redirigir('/proyectos/' . $proyectoId . '#estados');
}

function estado_propio_guardar(int $id): void
{
    $e = estado_propio($id);
    [$nombre, $color] = datos_estado_propio();
    if ($nombre !== '') {
        actualizar('proyecto_estados', $id, ['nombre' => $nombre, 'color' => $color]);
        aviso('Estado guardado.');
    }
    redirigir('/proyectos/' . $e['proyecto_id'] . '#estados');
}

function estado_propio_borrar(int $id): void
{
    $e = estado_propio($id);
    transaccion(function () use ($e, $id) {
        consulta('DELETE FROM proyecto_estados WHERE id = ?', [$id]);
        // Sus tareas siguen en el mismo bloque, en el primer estado que quede.
        consulta('UPDATE tareas SET estado_id = ? WHERE proyecto_id = ? AND estado = ? AND estado_id IS NULL',
            [primer_estado_de_bloque((int) $e['proyecto_id'], $e['bloque']), $e['proyecto_id'], $e['bloque']]);
    });
    aviso('Estado «' . $e['nombre'] . '» borrado. Sus tareas siguen en «' . BLOQUES_TAREA[$e['bloque']] . '».');
    redirigir('/proyectos/' . $e['proyecto_id'] . '#estados');
}

function estado_propio_mover(int $id): void
{
    $e = estado_propio($id);
    mover_orden('proyecto_estados', $id, entrada('direccion'), 'proyecto_id', (int) $e['proyecto_id'], "bloque = '" . $e['bloque'] . "'");
    redirigir('/proyectos/' . $e['proyecto_id'] . '#estados');
}

function proyecto_coste_guardar(int $id): void
{
    proyecto($id);
    $v = trim(entrada('coste_hora'));
    $coste = $v === '' ? null : leer_importe($v);
    if ($v !== '' && $coste === null) {
        aviso('Escribe el coste por hora como 22,50 o déjalo vacío para usar el de Ajustes.', 'error');
    } else {
        actualizar('proyectos', $id, ['coste_hora' => $coste, 'actualizado' => date('Y-m-d H:i:s')]);
        aviso($coste === null ? 'El proyecto usa el coste por hora de Ajustes.' : 'Coste por hora guardado.');
    }
    redirigir('/proyectos/' . $id . '#facturacion');
}

function datos_gasto(int $proyectoId): array
{
    $concepto = mb_substr(trim(entrada('concepto')), 0, 190);
    $importe = leer_importe(entrada('importe'));
    $fecha = leer_fecha('fecha') ?? date('Y-m-d');
    $ps = entrada_int('proyecto_servicio_id');
    $errores = [];
    if ($concepto === '') {
        $errores[] = 'Escribe el concepto.';
    }
    if ($importe === null) {
        $errores[] = 'Escribe el importe como 120,50.';
    }
    return [[
        'concepto' => $concepto, 'importe' => $importe ?? 0, 'fecha' => $fecha,
        'proyecto_servicio_id' => $ps && valor('SELECT id FROM proyecto_servicios WHERE id = ? AND proyecto_id = ?', [$ps, $proyectoId]) ? $ps : null,
    ], $errores];
}

function gasto_crear(int $proyectoId): void
{
    proyecto($proyectoId);
    [$datos, $errores] = datos_gasto($proyectoId);
    if ($errores) {
        aviso(implode(' ', $errores), 'error');
    } else {
        insertar('proyecto_gastos', $datos + ['proyecto_id' => $proyectoId, 'creado' => date('Y-m-d H:i:s')]);
        aviso('Gasto apuntado.');
    }
    redirigir('/proyectos/' . $proyectoId . '#facturacion');
}

function gasto_guardar(int $id): void
{
    $g = fila('SELECT * FROM proyecto_gastos WHERE id = ?', [$id]) ?? no_encontrado();
    [$datos, $errores] = datos_gasto((int) $g['proyecto_id']);
    if ($errores) {
        aviso(implode(' ', $errores), 'error');
    } else {
        actualizar('proyecto_gastos', $id, $datos);
        aviso('Gasto guardado.');
    }
    redirigir('/proyectos/' . $g['proyecto_id'] . '#facturacion');
}

function gasto_borrar(int $id): void
{
    $g = fila('SELECT * FROM proyecto_gastos WHERE id = ?', [$id]) ?? no_encontrado();
    consulta('DELETE FROM proyecto_gastos WHERE id = ?', [$id]);
    aviso('Gasto «' . $g['concepto'] . '» borrado.');
    redirigir('/proyectos/' . $g['proyecto_id'] . '#facturacion');
}

/* ---------- Fase 7: pausas por espera del cliente ---------- */

function leer_motivo_pausa(string $volver): array
{
    $motivo = entrada('motivo');
    if (!isset(MOTIVOS_PAUSA[$motivo])) {
        aviso('Elige el motivo de la pausa.', 'error');
        redirigir($volver);
    }
    return [$motivo, mb_substr(trim(entrada('nota')), 0, 255) ?: null];
}

/** Aviso al pausar: lo que sale del plan y si se ha parado el cronómetro. */
function aviso_pausa(string $que, int $minutos, int $parados): string
{
    return $que . ' en pausa. Salen del plan ' . formato_horas($minutos) . '; el resto de tareas ocupa su hueco.'
        . ($parados ? ' Se ha parado el cronómetro de la tarea en curso.' : '');
}

function proyecto_pausar(int $id): void
{
    // Desde el formulario del proyecto se elige qué se pausa: el proyecto entero o uno de sus servicios.
    if (preg_match('/^s(\d+)$/', entrada('ambito'), $m) && valor('SELECT id FROM proyecto_servicios WHERE id = ? AND proyecto_id = ?', [(int) $m[1], $id])) {
        proyecto_servicio_pausar((int) $m[1]);
        return;
    }
    $p = proyecto($id);
    $volver = ruta_volver('/proyectos/' . $id . '#pausas');
    [$motivo, $nota] = leer_motivo_pausa($volver);
    $parados = transaccion(function () use ($id, $motivo, $nota) {
        actualizar('proyectos', $id, ['pausa_motivo' => $motivo, 'pausa_desde' => date('Y-m-d H:i:s'), 'pausa_nota' => $nota, 'actualizado' => date('Y-m-d H:i:s')]);
        return parar_tareas_en_curso('proyecto_id = ?', [$id]);
    });
    aviso(aviso_pausa('Proyecto «' . $p['nombre'] . '»', minutos_pendientes($id), $parados));
    redirigir($volver);
}

/** Guarda en el historial la pausa que termina. */
function guardar_pausa_terminada(int $proyectoId, ?int $servicioId, string $ambito, string $motivo, ?string $nota, ?string $desde): void
{
    insertar('pausas', ['proyecto_id' => $proyectoId, 'proyecto_servicio_id' => $servicioId, 'ambito' => mb_substr($ambito, 0, 120),
        'motivo' => $motivo, 'nota' => $nota, 'desde' => $desde ?: date('Y-m-d H:i:s'), 'hasta' => date('Y-m-d H:i:s')]);
}

function proyecto_reanudar(int $id): void
{
    $p = proyecto($id);
    $volver = ruta_volver('/proyectos/' . $id . '#pausas');
    if (!$p['pausa_motivo']) {
        aviso('El proyecto no estaba en pausa.', 'error');
        redirigir($volver);
    }
    transaccion(function () use ($p, $id) {
        guardar_pausa_terminada($id, null, 'Proyecto entero', $p['pausa_motivo'], $p['pausa_nota'], $p['pausa_desde']);
        actualizar('proyectos', $id, ['pausa_motivo' => null, 'pausa_desde' => null, 'pausa_nota' => null, 'actualizado' => date('Y-m-d H:i:s')]);
    });
    $extra = $p['estado'] === 'revision_cliente' ? ' Sigue en «Revisión de cliente»: cambia su estado para que vuelva al plan.' : '';
    aviso(($extra ? 'Pausa quitada.' . $extra : aviso_reanudar('Proyecto', $p, recolocar_tras_pausa($id))));
    redirigir($volver);
}

function proyecto_servicio_pausar(int $id): void
{
    $ps = proyecto_servicio($id);
    $volver = ruta_volver('/proyectos/' . $ps['proyecto_id'] . '#pausas');
    [$motivo, $nota] = leer_motivo_pausa($volver);
    $parados = transaccion(function () use ($id, $motivo, $nota) {
        actualizar('proyecto_servicios', $id, ['pausa_motivo' => $motivo, 'pausa_desde' => date('Y-m-d H:i:s'), 'pausa_nota' => $nota]);
        return parar_tareas_en_curso('proyecto_servicio_id = ?', [$id]);
    });
    aviso(aviso_pausa('«' . $ps['nombre'] . '»', minutos_pendientes((int) $ps['proyecto_id'], $id), $parados) . ' Los demás servicios siguen.');
    redirigir($volver);
}

function proyecto_servicio_reanudar(int $id): void
{
    $ps = proyecto_servicio($id);
    $volver = ruta_volver('/proyectos/' . $ps['proyecto_id'] . '#pausas');
    if (!$ps['pausa_motivo']) {
        aviso('El servicio no estaba en pausa.', 'error');
        redirigir($volver);
    }
    transaccion(function () use ($ps, $id) {
        guardar_pausa_terminada((int) $ps['proyecto_id'], $id, $ps['nombre'], $ps['pausa_motivo'], $ps['pausa_nota'], $ps['pausa_desde']);
        actualizar('proyecto_servicios', $id, ['pausa_motivo' => null, 'pausa_desde' => null, 'pausa_nota' => null]);
    });
    $p = proyecto((int) $ps['proyecto_id']);
    $sigue = pausa_proyecto($p);
    aviso($sigue ? '«' . $ps['nombre'] . '» reanudado, pero el proyecto sigue en pausa (' . $sigue['texto'] . ').'
        : aviso_reanudar('«' . $ps['nombre'] . '»', $p, recolocar_tras_pausa((int) $ps['proyecto_id'], $id)));
    redirigir($volver);
}
