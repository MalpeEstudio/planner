<?php
declare(strict_types=1);

/* ---------- Lectura ---------- */

function servicio(int $id): array
{
    return fila('SELECT s.*, tp.nombre AS tipo_nombre, tp.clave AS tipo_clave
                 FROM servicios s JOIN tipos_proyecto tp ON tp.id = s.tipo_proyecto_id WHERE s.id = ?', [$id])
        ?? no_encontrado('Este servicio no existe.');
}

function parametros_servicio(int $servicioId): array
{
    return filas('SELECT * FROM servicio_parametros WHERE servicio_id = ? ORDER BY orden, id', [$servicioId]);
}

function tareas_plantilla(int $servicioId): array
{
    $tareas = filas(
        'SELECT pt.*, tt.nombre AS tipo_nombre, tt.icono AS tipo_icono, tt.paso_min,
                sp.clave AS parametro_clave, sp.etiqueta AS parametro_etiqueta, sp.unidad AS parametro_unidad
         FROM plantilla_tareas pt
         JOIN tipos_tarea tt ON tt.id = pt.tipo_tarea_id
         LEFT JOIN servicio_parametros sp ON sp.id = pt.parametro_id
         WHERE pt.servicio_id = ? ORDER BY pt.orden, pt.id',
        [$servicioId]
    );
    if (!$tareas) {
        return [];
    }
    $ids = array_column($tareas, 'id');
    $subs = filas('SELECT * FROM plantilla_subtareas WHERE plantilla_tarea_id IN (' . implode(',', array_map('intval', $ids)) . ') ORDER BY orden, id');
    $porTarea = [];
    foreach ($subs as $s) {
        $porTarea[$s['plantilla_tarea_id']][] = $s;
    }
    foreach ($tareas as &$t) {
        $t['subtareas'] = $porTarea[$t['id']] ?? [];
    }
    return $tareas;
}

/** Total de minutos de un servicio con unos valores de parámetro (o los de por defecto). */
function minutos_servicio(array $tareas, array $valores): int
{
    return array_sum(array_map(fn ($t) => minutos_tarea_plantilla($t, $valores), $tareas));
}

function valores_defecto(array $parametros): array
{
    $v = [];
    foreach ($parametros as $p) {
        $v[$p['clave']] = (float) $p['valor_defecto'];
    }
    return $v;
}

function numero_corto(float $n): string
{
    return rtrim(rtrim(number_format($n, 2, ',', '.'), '0'), ',');
}

/** "con 5 páginas interiores" */
function descripcion_valores(array $parametros, array $valores): string
{
    $partes = [];
    foreach ($parametros as $p) {
        $partes[] = numero_corto((float) ($valores[$p['clave']] ?? 0)) . ' ' . mb_strtolower($p['unidad'] ?: $p['etiqueta']);
    }
    return $partes ? 'con ' . implode(' y ', $partes) : '';
}

function marcar_servicio_cambiado(int $servicioId): void
{
    consulta('UPDATE servicios SET actualizado = NOW() WHERE id = ?', [$servicioId]);
}

/* ---------- Lista ---------- */

function servicios_ver(): void
{
    $tipos = filas('SELECT * FROM tipos_proyecto ORDER BY orden');
    $servicios = filas('SELECT * FROM servicios ORDER BY orden, id');
    $grupos = [];
    foreach ($servicios as $s) {
        $parametros = parametros_servicio((int) $s['id']);
        $tareas = tareas_plantilla((int) $s['id']);
        $valores = valores_defecto($parametros);
        $s['minutos'] = minutos_servicio($tareas, $valores);
        $s['num_tareas'] = count($tareas);
        $s['num_subtareas'] = array_sum(array_map(fn ($t) => count($t['subtareas']), $tareas));
        $s['con'] = descripcion_valores($parametros, $valores);
        $grupos[$s['tipo_proyecto_id']][] = $s;
    }
    $etiquetas = [];
    foreach ($servicios as $s) {
        foreach (etiquetas_lista($s['etiquetas']) as $t) {
            $etiquetas[mb_strtolower($t)] = $t;
        }
    }
    vista('servicios/lista', ['titulo' => 'Servicios', 'seccion' => 'servicios', 'ancho' => true, 'tipos' => $tipos, 'grupos' => $grupos, 'etiquetas' => $etiquetas]);
}

function servicio_crear(): void
{
    $nombre = mb_substr(entrada('nombre'), 0, 190);
    $tipo = entrada_int('tipo_proyecto_id');
    if ($nombre === '' || !fila('SELECT id FROM tipos_proyecto WHERE id = ?', [$tipo])) {
        aviso('Pon un nombre y elige el tipo.', 'error');
        redirigir('/servicios');
    }
    [$venta, $error] = datos_venta_servicio();
    if ($error !== '') {
        aviso($error, 'error');
        redirigir('/servicios#nuevo-servicio');
    }
    $id = insertar('servicios', ['nombre' => $nombre, 'tipo_proyecto_id' => $tipo, 'orden' => siguiente_orden('servicios'), 'actualizado' => date('Y-m-d H:i:s')] + $venta);
    aviso('Servicio creado. Añade sus tareas, o déjalo sin tareas si solo se vende (por ejemplo, un alquiler).');
    redirigir('/servicios/' . $id);
}

/* ---------- Ficha del servicio ---------- */

function servicio_ver(int $id): void
{
    $s = servicio($id);
    $parametros = parametros_servicio($id);
    $tareas = tareas_plantilla($id);
    // Calculadora: valores escritos en la URL (?p[paginas]=7) o los de por defecto.
    $valores = valores_defecto($parametros);
    foreach ((array) ($_GET['p'] ?? []) as $k => $v) {
        if (isset($valores[$k]) && is_numeric(str_replace(',', '.', (string) $v))) {
            $valores[$k] = max(0, (float) str_replace(',', '.', (string) $v));
        }
    }
    vista('servicios/ficha', [
        'titulo' => $s['nombre'],
        'seccion' => 'servicios',
        's' => $s,
        'parametros' => $parametros,
        'tareas' => $tareas,
        'valores' => $valores,
        'total' => minutos_servicio($tareas, $valores),
        'tiposProyecto' => filas('SELECT id, nombre FROM tipos_proyecto ORDER BY orden'),
        'tiposTarea' => filas('SELECT id, nombre, paso_min FROM tipos_tarea ORDER BY orden, id'),
        'abierta' => (int) ($_GET['abierta'] ?? 0),
    ]);
}

/** Datos de venta del formulario: código, descripción comercial, precio, unidad y etiquetas. */
function datos_venta_servicio(int $id = 0): array
{
    $codigo = mb_strtoupper(preg_replace('/\s+/u', '', mb_substr(entrada('codigo'), 0, 30)) ?? '');
    $precio = leer_numero(entrada('precio'));
    $error = '';
    if ($codigo !== '' && !preg_match('/^[\p{L}0-9._-]+$/u', $codigo)) {
        $error = 'El código solo puede llevar letras, números, punto, guion y guion bajo.';
    } elseif ($codigo !== '' && valor('SELECT id FROM servicios WHERE codigo = ? AND id <> ?', [$codigo, $id])) {
        $error = 'Ya hay otro servicio con el código ' . $codigo . '.';
    } elseif ($precio !== null && $precio < 0) {
        $error = 'El precio no puede ser negativo.';
    }
    return [[
        'codigo' => $codigo,
        'descripcion_comercial' => mb_substr(trim(str_replace("\r", '', (string) ($_POST['descripcion_comercial'] ?? ''))), 0, 2000),
        'precio' => $precio === null ? null : round($precio, 2),
        'unidad' => mb_substr(entrada('unidad'), 0, 30),
        'etiquetas' => etiquetas_texto(entrada('etiquetas')),
    ], $error];
}

function servicio_guardar(int $id): void
{
    servicio($id);
    $nombre = mb_substr(entrada('nombre'), 0, 190);
    $tipo = entrada_int('tipo_proyecto_id');
    if ($nombre === '' || !fila('SELECT id FROM tipos_proyecto WHERE id = ?', [$tipo])) {
        aviso('Pon un nombre y elige el tipo.', 'error');
        redirigir('/servicios/' . $id . '#datos');
    }
    [$venta, $error] = datos_venta_servicio($id);
    if ($error !== '') {
        aviso($error, 'error');
        redirigir('/servicios/' . $id . '#datos');
    }
    actualizar('servicios', $id, ['nombre' => $nombre, 'tipo_proyecto_id' => $tipo, 'descripcion' => entrada('descripcion'), 'actualizado' => date('Y-m-d H:i:s')] + $venta);
    aviso('Servicio guardado.');
    redirigir('/servicios/' . $id);
}

function servicio_activar(int $id): void
{
    $s = servicio($id);
    $activo = (int) $s['activo'] === 1 ? 0 : 1;
    actualizar('servicios', $id, ['activo' => $activo]);
    aviso($activo ? 'Servicio activado: aparecerá al crear proyectos y presupuestos.' : 'Servicio desactivado: no aparecerá al crear proyectos ni presupuestos nuevos.');
    redirigir('/servicios/' . $id);
}

function servicio_borrar(int $id): void
{
    $s = servicio($id);
    // Los proyectos guardan su propia copia de las tareas, así que borrar la plantilla no les afecta.
    // Cuando existan proyectos y presupuestos (fases 2 y 5) aquí se impedirá borrar un servicio en uso.
    consulta('DELETE FROM servicios WHERE id = ?', [$id]);
    aviso('Servicio «' . $s['nombre'] . '» borrado.');
    redirigir('/servicios');
}

function servicio_mover(int $id): void
{
    $s = servicio($id);
    // Se ordena dentro de su tipo de proyecto.
    mover_orden('servicios', $id, entrada('direccion'), 'tipo_proyecto_id', (int) $s['tipo_proyecto_id']);
    redirigir('/servicios#tipo-' . $s['tipo_proyecto_id']);
}

function servicio_duplicar(int $id): void
{
    $s = servicio($id);
    $nuevo = transaccion(function () use ($s, $id) {
        $nuevoId = insertar('servicios', [
            'nombre' => $s['nombre'] . ' (copia)',
            'tipo_proyecto_id' => $s['tipo_proyecto_id'],
            'descripcion' => $s['descripcion'],
            'descripcion_comercial' => $s['descripcion_comercial'], 'precio' => $s['precio'],
            'unidad' => $s['unidad'], 'etiquetas' => $s['etiquetas'],
            'activo' => $s['activo'],
            'orden' => siguiente_orden('servicios'),
            'actualizado' => date('Y-m-d H:i:s'),
        ]);
        $mapaParams = [];
        foreach (parametros_servicio($id) as $p) {
            $mapaParams[$p['id']] = insertar('servicio_parametros', [
                'servicio_id' => $nuevoId, 'clave' => $p['clave'], 'etiqueta' => $p['etiqueta'],
                'unidad' => $p['unidad'], 'valor_defecto' => $p['valor_defecto'], 'orden' => $p['orden'],
            ]);
        }
        foreach (tareas_plantilla($id) as $t) {
            copiar_tarea_plantilla($t, $nuevoId, $t['parametro_id'] ? $mapaParams[$t['parametro_id']] : null, $t['nombre'], (int) $t['orden']);
        }
        return $nuevoId;
    });
    aviso('Servicio duplicado. Cámbiale el nombre.');
    redirigir('/servicios/' . $nuevo);
}

function copiar_tarea_plantilla(array $t, int $servicioId, ?int $parametroId, string $nombre, int $orden): int
{
    $nuevaId = insertar('plantilla_tareas', [
        'servicio_id' => $servicioId,
        'nombre' => $nombre,
        'tipo_tarea_id' => $t['tipo_tarea_id'],
        'minutos' => $t['minutos'],
        'parametro_id' => $parametroId,
        'minutos_por_bloque' => $t['minutos_por_bloque'],
        'unidades_por_bloque' => $t['unidades_por_bloque'],
        'unidades_extra' => $t['unidades_extra'],
        'una_por_unidad' => $t['una_por_unidad'],
        'nombre_unidad' => $t['nombre_unidad'],
        'notas' => $t['notas'],
        'orden' => $orden,
    ]);
    foreach ($t['subtareas'] as $sub) {
        insertar('plantilla_subtareas', [
            'plantilla_tarea_id' => $nuevaId, 'texto' => $sub['texto'],
            'genera_documento' => $sub['genera_documento'], 'orden' => $sub['orden'],
        ]);
    }
    return $nuevaId;
}

/* ---------- Parámetros (dato del que dependen las horas) ---------- */

function datos_parametro(): array
{
    $etiqueta = mb_substr(entrada('etiqueta'), 0, 120);
    $unidad = mb_substr(entrada('unidad'), 0, 40);
    $valor = str_replace(',', '.', entrada('valor_defecto', '1'));
    $errores = [];
    if ($etiqueta === '') {
        $errores[] = 'Pon el nombre del dato, por ejemplo «Páginas interiores».';
    }
    if (!is_numeric($valor) || (float) $valor < 0) {
        $errores[] = 'El valor por defecto tiene que ser un número.';
    }
    return [['etiqueta' => $etiqueta, 'unidad' => $unidad, 'valor_defecto' => (float) $valor], $errores];
}

function parametro_crear(int $servicioId): void
{
    servicio($servicioId);
    [$datos, $errores] = datos_parametro();
    if ($errores) {
        aviso(implode(' ', $errores), 'error');
        redirigir('/servicios/' . $servicioId . '#parametros');
    }
    // Clave interna estable a partir de la etiqueta.
    $base = trim(preg_replace('/[^a-z0-9]+/', '_', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $datos['etiqueta']) ?: 'dato')), '_') ?: 'dato';
    $clave = $base;
    for ($i = 2; valor('SELECT COUNT(*) FROM servicio_parametros WHERE servicio_id = ? AND clave = ?', [$servicioId, $clave]); $i++) {
        $clave = $base . '_' . $i;
    }
    insertar('servicio_parametros', $datos + ['servicio_id' => $servicioId, 'clave' => mb_substr($clave, 0, 40), 'orden' => siguiente_orden('servicio_parametros', 'servicio_id', $servicioId)]);
    marcar_servicio_cambiado($servicioId);
    aviso('Dato añadido. Ya puedes usarlo en las horas de las tareas.');
    redirigir('/servicios/' . $servicioId . '#parametros');
}

function parametro_guardar(int $id): void
{
    $p = fila('SELECT * FROM servicio_parametros WHERE id = ?', [$id]) ?? no_encontrado();
    [$datos, $errores] = datos_parametro();
    if ($errores) {
        aviso(implode(' ', $errores), 'error');
        redirigir('/servicios/' . $p['servicio_id'] . '#parametros');
    }
    actualizar('servicio_parametros', $id, $datos);
    marcar_servicio_cambiado((int) $p['servicio_id']);
    aviso('Dato guardado.');
    redirigir('/servicios/' . $p['servicio_id'] . '#parametros');
}

function parametro_borrar(int $id): void
{
    $p = fila('SELECT * FROM servicio_parametros WHERE id = ?', [$id]) ?? no_encontrado();
    $usos = (int) valor('SELECT COUNT(*) FROM plantilla_tareas WHERE parametro_id = ?', [$id]);
    if ($usos > 0) {
        aviso("Hay $usos tareas que calculan sus horas con este dato. Cámbialas a horas fijas antes de borrarlo.", 'error');
        redirigir('/servicios/' . $p['servicio_id'] . '#parametros');
    }
    consulta('DELETE FROM servicio_parametros WHERE id = ?', [$id]);
    marcar_servicio_cambiado((int) $p['servicio_id']);
    aviso('Dato borrado.');
    redirigir('/servicios/' . $p['servicio_id'] . '#parametros');
}

/* ---------- Tareas de plantilla ---------- */

function tarea_plantilla(int $id): array
{
    return fila('SELECT * FROM plantilla_tareas WHERE id = ?', [$id]) ?? no_encontrado('Esta tarea no existe.');
}

function volver_a_tarea(int $servicioId, int $tareaId): never
{
    redirigir('/servicios/' . $servicioId . '?abierta=' . $tareaId . '#tarea-' . $tareaId);
}

/**
 * Lee el formulario de tarea. modo = fijo | dato.
 * Con «dato»: horas_bloque por cada «unidades_bloque» unidades del dato, más «unidades_extra».
 */
function datos_tarea_plantilla(int $servicioId): array
{
    $errores = [];
    $nombre = mb_substr(entrada('nombre'), 0, 190);
    if ($nombre === '') {
        $errores[] = 'Pon un nombre a la tarea.';
    }
    $tipo = entrada_int('tipo_tarea_id');
    if (!fila('SELECT id FROM tipos_tarea WHERE id = ?', [$tipo])) {
        $errores[] = 'Elige el tipo de tarea.';
    }
    $minutos = leer_horas(entrada('horas', '0')) ?? -1;
    if ($minutos < 0) {
        $errores[] = 'Escribe las horas como 1,5 o 1:30.';
        $minutos = 0;
    }
    $datos = [
        'nombre' => $nombre,
        'tipo_tarea_id' => $tipo,
        'minutos' => $minutos,
        'parametro_id' => null,
        'minutos_por_bloque' => 0,
        'unidades_por_bloque' => 1,
        'unidades_extra' => 0,
        'una_por_unidad' => 0,
        'nombre_unidad' => null,
        'notas' => entrada('notas') ?: null,
    ];
    if (entrada('modo') === 'dato') {
        $param = entrada_int('parametro_id');
        if (!fila('SELECT id FROM servicio_parametros WHERE id = ? AND servicio_id = ?', [$param, $servicioId])) {
            $errores[] = 'Elige el dato del que dependen las horas.';
        }
        $porBloque = leer_horas(entrada('horas_bloque'));
        if ($porBloque === null || $porBloque <= 0) {
            $errores[] = 'Escribe cuántas horas lleva cada bloque, por ejemplo 0,5.';
        }
        $unidades = entrada_int('unidades_bloque', 1);
        if ($unidades < 1) {
            $errores[] = 'Las unidades por bloque tienen que ser 1 o más.';
        }
        $datos['parametro_id'] = $param;
        $datos['minutos_por_bloque'] = (int) $porBloque;
        $datos['unidades_por_bloque'] = max(1, $unidades);
        $datos['unidades_extra'] = max(0, entrada_int('unidades_extra'));
        $datos['una_por_unidad'] = entrada_bool('una_por_unidad') ? 1 : 0;
        $datos['nombre_unidad'] = mb_substr(entrada('nombre_unidad'), 0, 80) ?: null;
        // Las horas fijas son opcionales en modo dato (p. ej. 1 h de base + 0,5 h por foto).
        $datos['minutos'] = max(0, leer_horas(entrada('horas', '0')) ?? 0);
    }
    return [$datos, $errores];
}

function plantilla_tarea_crear(int $servicioId): void
{
    servicio($servicioId);
    [$datos, $errores] = datos_tarea_plantilla($servicioId);
    if ($errores) {
        aviso(implode(' ', $errores), 'error');
        redirigir('/servicios/' . $servicioId . '#nueva-tarea');
    }
    $id = insertar('plantilla_tareas', $datos + ['servicio_id' => $servicioId, 'orden' => siguiente_orden('plantilla_tareas', 'servicio_id', $servicioId)]);
    marcar_servicio_cambiado($servicioId);
    aviso('Tarea añadida. Añade ahora sus subtareas.');
    volver_a_tarea($servicioId, $id);
}

function plantilla_tarea_guardar(int $id): void
{
    $t = tarea_plantilla($id);
    [$datos, $errores] = datos_tarea_plantilla((int) $t['servicio_id']);
    if ($errores) {
        aviso(implode(' ', $errores), 'error');
        volver_a_tarea((int) $t['servicio_id'], $id);
    }
    actualizar('plantilla_tareas', $id, $datos);
    marcar_servicio_cambiado((int) $t['servicio_id']);
    aviso('Tarea guardada.');
    volver_a_tarea((int) $t['servicio_id'], $id);
}

function plantilla_tarea_borrar(int $id): void
{
    $t = tarea_plantilla($id);
    consulta('DELETE FROM plantilla_tareas WHERE id = ?', [$id]);
    marcar_servicio_cambiado((int) $t['servicio_id']);
    aviso('Tarea «' . $t['nombre'] . '» borrada.');
    redirigir('/servicios/' . $t['servicio_id'] . '#tareas');
}

function plantilla_tarea_mover(int $id): void
{
    $t = tarea_plantilla($id);
    mover_orden('plantilla_tareas', $id, entrada('direccion'), 'servicio_id', (int) $t['servicio_id']);
    marcar_servicio_cambiado((int) $t['servicio_id']);
    redirigir('/servicios/' . $t['servicio_id'] . '#tarea-' . $id);
}

function plantilla_tarea_duplicar(int $id): void
{
    $t = tarea_plantilla($id);
    $t['subtareas'] = filas('SELECT * FROM plantilla_subtareas WHERE plantilla_tarea_id = ? ORDER BY orden, id', [$id]);
    $nueva = transaccion(function () use ($t) {
        // Hace hueco justo debajo de la original.
        consulta('UPDATE plantilla_tareas SET orden = orden + 1 WHERE servicio_id = ? AND orden > ?', [$t['servicio_id'], $t['orden']]);
        return copiar_tarea_plantilla($t, (int) $t['servicio_id'], $t['parametro_id'] ? (int) $t['parametro_id'] : null, $t['nombre'] . ' (copia)', (int) $t['orden'] + 1);
    });
    marcar_servicio_cambiado((int) $t['servicio_id']);
    aviso('Tarea duplicada.');
    volver_a_tarea((int) $t['servicio_id'], $nueva);
}

/* ---------- Subtareas de plantilla ---------- */

function plantilla_subtarea_crear(int $tareaId): void
{
    $t = tarea_plantilla($tareaId);
    // Se pueden pegar varias a la vez, una por línea.
    $lineas = array_filter(array_map('trim', preg_split('/\R/u', entrada('texto'))), fn ($l) => $l !== '');
    if (!$lineas) {
        aviso('Escribe el texto de la subtarea.', 'error');
        volver_a_tarea((int) $t['servicio_id'], $tareaId);
    }
    $doc = entrada_bool('genera_documento');
    foreach ($lineas as $l) {
        // Un ✱ en el texto también la marca como «genera documento».
        $marca = $doc || str_contains($l, '✱');
        $texto = trim(str_replace('✱', '', $l));
        if ($texto === '') {
            continue;
        }
        insertar('plantilla_subtareas', [
            'plantilla_tarea_id' => $tareaId,
            'texto' => mb_substr($texto, 0, 255),
            'genera_documento' => $marca ? 1 : 0,
            'orden' => siguiente_orden('plantilla_subtareas', 'plantilla_tarea_id', $tareaId),
        ]);
    }
    marcar_servicio_cambiado((int) $t['servicio_id']);
    aviso(count($lineas) === 1 ? 'Subtarea añadida.' : count($lineas) . ' subtareas añadidas.');
    volver_a_tarea((int) $t['servicio_id'], $tareaId);
}

function subtarea_plantilla(int $id): array
{
    return fila('SELECT s.*, t.servicio_id FROM plantilla_subtareas s JOIN plantilla_tareas t ON t.id = s.plantilla_tarea_id WHERE s.id = ?', [$id])
        ?? no_encontrado('Esta subtarea no existe.');
}

function plantilla_subtarea_guardar(int $id): void
{
    $s = subtarea_plantilla($id);
    $texto = mb_substr(entrada('texto'), 0, 255);
    if ($texto === '') {
        aviso('La subtarea no puede quedar vacía. Para quitarla, bórrala.', 'error');
        volver_a_tarea((int) $s['servicio_id'], (int) $s['plantilla_tarea_id']);
    }
    actualizar('plantilla_subtareas', $id, ['texto' => $texto, 'genera_documento' => entrada_bool('genera_documento') ? 1 : 0]);
    marcar_servicio_cambiado((int) $s['servicio_id']);
    aviso('Subtarea guardada.');
    volver_a_tarea((int) $s['servicio_id'], (int) $s['plantilla_tarea_id']);
}

function plantilla_subtarea_borrar(int $id): void
{
    $s = subtarea_plantilla($id);
    consulta('DELETE FROM plantilla_subtareas WHERE id = ?', [$id]);
    marcar_servicio_cambiado((int) $s['servicio_id']);
    aviso('Subtarea borrada.');
    volver_a_tarea((int) $s['servicio_id'], (int) $s['plantilla_tarea_id']);
}

function plantilla_subtarea_mover(int $id): void
{
    $s = subtarea_plantilla($id);
    mover_orden('plantilla_subtareas', $id, entrada('direccion'), 'plantilla_tarea_id', (int) $s['plantilla_tarea_id']);
    volver_a_tarea((int) $s['servicio_id'], (int) $s['plantilla_tarea_id']);
}
