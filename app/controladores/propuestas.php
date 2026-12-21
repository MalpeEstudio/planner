<?php
declare(strict_types=1);

/** Páginas con las que empieza una propuesta nueva si no se copia otra. */
const PAGINAS_HABITUALES = ['portada', 'servicios', 'precios', 'linea_tiempo', 'condiciones', 'cierre'];

function propuesta(int $id): array
{
    return fila('SELECT pp.*, c.nombre_comercial AS cliente_nombre FROM propuestas pp JOIN clientes c ON c.id = pp.cliente_id WHERE pp.id = ?', [$id])
        ?? no_encontrado('Esta propuesta no existe.');
}

function paginas_propuesta(int $id): array
{
    return filas('SELECT * FROM propuesta_paginas WHERE propuesta_id = ? ORDER BY orden, id', [$id]);
}

function condiciones_propuesta(int $id): array
{
    return filas('SELECT * FROM propuesta_condiciones WHERE propuesta_id = ? ORDER BY orden, id', [$id]);
}

/** Título de la portada (para el nombre del proyecto). */
function titulo_propuesta(int $id): string
{
    $pg = fila("SELECT * FROM propuesta_paginas WHERE propuesta_id = ? AND tipo = 'portada' ORDER BY orden, id LIMIT 1", [$id]);
    $t = $pg ? trim((string) datos_pagina($pg)['titulo']) : '';
    return in_array($t, ['', 'Propuesta'], true) ? '' : $t;
}

/**
 * Servicios de una propuesta para crear el proyecto: los enlazados en las páginas de Servicios y Precios.
 * Importe: suma de los precios de «pago único» y «1.er año» enlazados a cada servicio.
 * Devuelve [ids de servicio, [id => importe]].
 */
function servicios_de_propuesta(int $id): array
{
    $ids = [];
    $importes = [];
    foreach (paginas_propuesta($id) as $pg) {
        $d = datos_pagina($pg);
        if ($pg['tipo'] === 'servicios') {
            foreach ($d['items'] as $it) {
                if (!empty($it['servicio_id'])) {
                    $ids[(int) $it['servicio_id']] = true;
                }
            }
        } elseif ($pg['tipo'] === 'precios') {
            foreach ($d['filas'] as $f) {
                if (!empty($f['servicio_id'])) {
                    $sid = (int) $f['servicio_id'];
                    $ids[$sid] = true;
                    if ($f['precio'] !== null && in_array($f['unidad'], ['unico', 'primer_anio'], true)) {
                        $importes[$sid] = round(($importes[$sid] ?? 0) + (float) $f['precio'], 2);
                    }
                }
            }
        }
    }
    $validos = array_map('intval', array_column(filas('SELECT id FROM servicios'), 'id'));
    return [array_values(array_intersect(array_keys($ids), $validos)), $importes];
}

/** Servicios para enlazar en las páginas: id => nombre. */
function servicios_para_paginas(): array
{
    return array_column(filas('SELECT id, nombre FROM servicios ORDER BY nombre'), 'nombre', 'id');
}

function propuestas_ver(): void
{
    $filtro = isset(FILTROS_DOC[$_GET['ver'] ?? '']) ? $_GET['ver'] : 'activos';
    $estados = FILTROS_DOC[$filtro][1];
    $donde = $estados ? 'WHERE pp.estado IN (' . implode(',', array_fill(0, count($estados), '?')) . ')' : '';
    vista('propuestas/lista', [
        'titulo' => 'Propuestas',
        'seccion' => 'documentos',
        'ancho' => true,
        'filtro' => $filtro,
        'lista' => filas("SELECT pp.*, c.nombre_comercial AS cliente_nombre, py.nombre AS proyecto_nombre, (SELECT COUNT(*) FROM propuesta_paginas g WHERE g.propuesta_id = pp.id) AS n_paginas
            FROM propuestas pp JOIN clientes c ON c.id = pp.cliente_id LEFT JOIN proyectos py ON py.id = pp.proyecto_id $donde ORDER BY pp.fecha DESC, pp.id DESC LIMIT 300", $estados ?? []),
    ]);
}

function propuesta_nueva_ver(): void
{
    vista('propuestas/nueva', [
        'titulo' => 'Nueva propuesta',
        'seccion' => 'documentos',
        'clientes' => opciones_clientes(),
        'cliente' => (int) ($_GET['cliente'] ?? 0) ?: '',
        'plantillas' => opciones_plantillas(),
        'anteriores' => array_column(filas('SELECT id, nombre FROM propuestas ORDER BY fecha DESC, id DESC LIMIT 100'), 'nombre', 'id'),
        'base' => (int) ($_GET['base'] ?? 0) ?: '',
        'errores' => errores_formulario(),
    ]);
}

function propuesta_crear(): void
{
    $cliente = entrada_int('cliente_id');
    $nombreCliente = $cliente ? valor('SELECT nombre_comercial FROM clientes WHERE id = ?', [$cliente]) : null;
    if (!$nombreCliente) {
        recordar_formulario(['cliente_id' => 'Elige un cliente.']);
        redirigir('/propuestas/nueva');
    }
    $base = entrada_int('base_id');
    $base = $base ? fila('SELECT * FROM propuestas WHERE id = ?', [$base]) : null;
    $plantilla = entrada_int('plantilla_id');
    $plantilla = $plantilla && valor('SELECT id FROM plantillas_documento WHERE id = ?', [$plantilla]) ? $plantilla : ($base['plantilla_id'] ?? null);
    $id = nueva_propuesta((int) $cliente, (string) $nombreCliente, $plantilla ? (int) $plantilla : null, $base ? (int) $base['id'] : null, entrada_bool('habituales'));
    aviso('Propuesta ' . valor('SELECT nombre FROM propuestas WHERE id = ?', [$id]) . ' creada.');
    redirigir('/propuestas/' . $id);
}

/** Crea la propuesta. Con $baseId copia sus páginas, imágenes y condiciones; si no, toma las condiciones de la plantilla. */
function nueva_propuesta(int $clienteId, string $nombreCliente, ?int $plantillaId, ?int $baseId, bool $habituales): int
{
    $fecha = date('Y-m-d');
    return transaccion(function () use ($clienteId, $nombreCliente, $plantillaId, $baseId, $habituales, $fecha) {
        $id = insertar('propuestas', [
            'nombre' => nombre_propuesta($nombreCliente, $fecha), 'cliente_id' => $clienteId, 'plantilla_id' => $plantillaId,
            'fecha' => $fecha, 'estado' => 'borrador', 'estado_cambiado' => date('Y-m-d H:i:s'), 'creada' => date('Y-m-d H:i:s'),
        ]);
        if ($baseId) {
            $mapa = [];
            foreach (filas('SELECT * FROM propuesta_imagenes WHERE propuesta_id = ?', [$baseId]) as $im) {
                $origen = ruta_imagen_propuesta($baseId, $im['archivo']);
                $archivo = date('Ymd') . '-' . bin2hex(random_bytes(8)) . '.' . pathinfo($im['archivo'], PATHINFO_EXTENSION);
                if (is_file($origen) && copy($origen, ruta_imagen_propuesta($id, $archivo))) {
                    $mapa[(int) $im['id']] = insertar('propuesta_imagenes', ['propuesta_id' => $id, 'archivo' => $archivo, 'subida' => date('Y-m-d H:i:s')]);
                }
            }
            foreach (paginas_propuesta($baseId) as $pg) {
                $d = datos_pagina($pg);
                if (!empty($d['imagenes'])) {
                    $d['imagenes'] = array_values(array_filter(array_map(fn ($im) => isset($mapa[(int) $im['id']]) ? ['id' => $mapa[(int) $im['id']], 'pie' => $im['pie']] : null, $d['imagenes'])));
                }
                insertar('propuesta_paginas', ['propuesta_id' => $id, 'tipo' => $pg['tipo'], 'datos' => json_encode($d, JSON_UNESCAPED_UNICODE), 'orden' => $pg['orden']]);
            }
            foreach (condiciones_propuesta($baseId) as $c) {
                insertar('propuesta_condiciones', ['propuesta_id' => $id, 'texto' => $c['texto'], 'orden' => $c['orden']]);
            }
        } else {
            if ($habituales) {
                foreach (PAGINAS_HABITUALES as $i => $tipo) {
                    insertar('propuesta_paginas', ['propuesta_id' => $id, 'tipo' => $tipo, 'datos' => json_encode(datos_pagina_nueva($tipo), JSON_UNESCAPED_UNICODE), 'orden' => $i + 1]);
                }
            }
            copiar_condiciones_plantilla($id, $plantillaId);
        }
        return $id;
    });
}

function copiar_condiciones_plantilla(int $propuestaId, ?int $plantillaId): int
{
    consulta('DELETE FROM propuesta_condiciones WHERE propuesta_id = ?', [$propuestaId]);
    if (!$plantillaId) {
        return 0;
    }
    $n = 0;
    foreach (filas('SELECT texto, orden FROM plantilla_condiciones WHERE plantilla_id = ? ORDER BY orden, id', [$plantillaId]) as $c) {
        insertar('propuesta_condiciones', ['propuesta_id' => $propuestaId, 'texto' => $c['texto'], 'orden' => $c['orden']]);
        $n++;
    }
    return $n;
}

function propuesta_ver(int $id): void
{
    $p = propuesta($id);
    vista('propuestas/ficha', [
        'titulo' => $p['nombre'],
        'seccion' => 'documentos',
        'p' => $p,
        'paginas' => paginas_propuesta($id),
        'condiciones' => condiciones_propuesta($id),
        'editable' => $p['estado'] === 'borrador',
        'clientes' => opciones_clientes((int) $p['cliente_id']),
        'proyectos' => array_column(filas('SELECT id, nombre FROM proyectos WHERE cliente_id = ? ORDER BY creado DESC', [$p['cliente_id']]), 'nombre', 'id'),
        'plantillas' => opciones_plantillas($p['plantilla_id'] ? (int) $p['plantilla_id'] : null),
        'documento' => $p['documento_id'] ? fila('SELECT * FROM cliente_documentos WHERE id = ?', [$p['documento_id']]) : null,
        'proyecto' => $p['proyecto_id'] ? fila('SELECT id, nombre FROM proyectos WHERE id = ?', [$p['proyecto_id']]) : null,
        'errores' => errores_formulario(),
    ]);
}

function exigir_propuesta_borrador(array $p): void
{
    if ($p['estado'] !== 'borrador') {
        aviso('Solo se edita una propuesta en borrador. Vuelve a ponerla en borrador para cambiarla.', 'error');
        redirigir('/propuestas/' . $p['id']);
    }
}

function propuesta_guardar(int $id): void
{
    $p = propuesta($id);
    exigir_propuesta_borrador($p);
    $cliente = entrada_int('cliente_id');
    $nombreCliente = $cliente ? valor('SELECT nombre_comercial FROM clientes WHERE id = ?', [$cliente]) : null;
    $fecha = leer_fecha('fecha') ?? $p['fecha'];
    $datos = ['fecha' => $fecha, 'actualizada' => date('Y-m-d H:i:s')];
    if ($nombreCliente) {
        $datos['cliente_id'] = $cliente;
    } else {
        $nombreCliente = $p['cliente_nombre'];
    }
    $proyecto = entrada_int('proyecto_id');
    $datos['proyecto_id'] = $proyecto && valor('SELECT id FROM proyectos WHERE id = ? AND cliente_id = ?', [$proyecto, $datos['cliente_id'] ?? $p['cliente_id']]) ? $proyecto : null;
    $plantilla = entrada_int('plantilla_id');
    $datos['plantilla_id'] = $plantilla && valor('SELECT id FROM plantillas_documento WHERE id = ?', [$plantilla]) ? $plantilla : null;
    if ((int) ($datos['cliente_id'] ?? $p['cliente_id']) !== (int) $p['cliente_id'] || $fecha !== $p['fecha']) {
        $datos['nombre'] = nombre_propuesta((string) $nombreCliente, $fecha, $id);
    }
    actualizar('propuestas', $id, $datos);
    aviso('Datos guardados.' . (isset($datos['nombre']) ? ' Ahora se llama ' . $datos['nombre'] . '.' : ''));
    if ((int) $datos['plantilla_id'] !== (int) $p['plantilla_id']) {
        // Con otra plantilla cambia el diseño: se vuelve a mirar qué cabe.
        avisar_desbordes($p, pdf_y_avisos(propuesta($id))[1]);
    }
    redirigir('/propuestas/' . $id);
}

function pdf_propuesta(array $p, ?int $soloPagina = null): string
{
    return pdf_y_avisos($p, $soloPagina)[0];
}

/**
 * Hace el PDF, mide qué huecos no caben y lo apunta en cada página (columna «desborde»).
 * Devuelve [bytes, [id de página => [nombres de huecos]]].
 */
function pdf_y_avisos(array $p, ?int $soloPagina = null): array
{
    $paginas = paginas_propuesta((int) $p['id']);
    $doc = documento_propuesta($p, $paginas, plantilla_doc($p['plantilla_id'] ? (int) $p['plantilla_id'] : null),
        condiciones_propuesta((int) $p['id']), $soloPagina);
    [$bytes, $medidas] = pdf_y_medidas($doc['html'], '16:9');
    $porPagina = [];
    foreach (huecos_que_no_caben($doc['huecos'], $medidas) as $f) {
        $porPagina[$f['id']] = array_values(array_unique(array_merge($porPagina[$f['id']] ?? [], $f['huecos'])));
    }
    foreach ($paginas as $pg) {
        if ($soloPagina !== null && (int) $pg['id'] !== $soloPagina) {
            continue;
        }
        $texto = isset($porPagina[(int) $pg['id']]) ? mb_substr(implode(', ', $porPagina[(int) $pg['id']]), 0, 500) : null;
        if ($texto !== $pg['desborde']) {
            actualizar('propuesta_paginas', (int) $pg['id'], ['desborde' => $texto]);
        }
    }
    return [$bytes, $porPagina];
}

/** Aviso con las páginas que tienen algo que no cabe. */
function avisar_desbordes(array $p, array $porPagina): void
{
    if (!$porPagina) {
        return;
    }
    $numeros = [];
    foreach (paginas_propuesta((int) $p['id']) as $i => $pg) {
        if (isset($porPagina[(int) $pg['id']])) {
            $numeros[] = 'página ' . ($i + 1) . ' (' . implode(', ', $porPagina[(int) $pg['id']]) . ')';
        }
    }
    aviso('Hay contenido que no cabe en su sitio y sale cortado en el PDF: ' . implode('; ', $numeros) . '. Recórtalo.', 'error');
}

function propuesta_pdf(int $id): void
{
    $p = propuesta($id);
    [$bytes, $fuera] = pdf_y_avisos($p);
    avisar_desbordes($p, $fuera);
    enviar_pdf($bytes, $p['nombre'] . '.pdf', isset($_GET['descargar']));
}

function guardar_pdf_propuesta(array $p): int
{
    [$bytes, $fuera] = pdf_y_avisos($p);
    $docId = guardar_pdf_en_cliente((int) $p['cliente_id'], $p['proyecto_id'] ? (int) $p['proyecto_id'] : null,
        $p['documento_id'] ? (int) $p['documento_id'] : null, 'Propuesta ' . $p['nombre'], 'propuesta',
        ESTADO_PROPUESTA[$p['estado']], $bytes);
    actualizar('propuestas', (int) $p['id'], ['documento_id' => $docId]);
    avisar_desbordes($p, $fuera);
    return $docId;
}

/** Estados en femenino para la propuesta. */
const ESTADO_PROPUESTA = ['borrador' => 'Borrador', 'enviado' => 'Enviada', 'aceptado' => 'Aceptada', 'rechazado' => 'Rechazada'];

function propuesta_guardar_pdf(int $id): void
{
    $p = propuesta($id);
    guardar_pdf_propuesta($p);
    aviso('PDF guardado en los documentos de ' . $p['cliente_nombre'] . '.');
    redirigir('/propuestas/' . $id);
}

function propuesta_estado(int $id): void
{
    $p = propuesta($id);
    $nuevo = entrada('estado');
    $permitidos = [
        'borrador' => ['enviado', 'aceptado'],
        'enviado' => ['borrador', 'rechazado', 'aceptado'],
        'rechazado' => ['enviado', 'borrador'],
        'aceptado' => ['enviado'],
    ];
    if (!in_array($nuevo, $permitidos[$p['estado']] ?? [], true)) {
        aviso('Ese cambio de estado no se puede hacer.', 'error');
        redirigir('/propuestas/' . $id);
    }
    if ($p['estado'] === 'aceptado' && valor('SELECT id FROM proyectos WHERE propuesta_id = ?', [$id])) {
        aviso('Ya hay un proyecto creado desde esta propuesta. Para deshacer la aceptación, borra antes ese proyecto.', 'error');
        redirigir('/propuestas/' . $id);
    }
    actualizar('propuestas', $id, ['estado' => $nuevo, 'estado_cambiado' => date('Y-m-d H:i:s'),
        'aceptada_en' => $nuevo === 'aceptado' ? date('Y-m-d H:i:s') : null]);
    $p = propuesta($id);
    if (in_array($nuevo, ['enviado', 'aceptado'], true)) {
        guardar_pdf_propuesta($p);
    } else {
        estado_documento_cliente($p['documento_id'] ? (int) $p['documento_id'] : null, ESTADO_PROPUESTA[$nuevo]);
    }
    if ($p['proyecto_id']) {
        if ($nuevo === 'rechazado') {
            consulta("UPDATE proyectos SET estado = 'presupuesto_rechazado', estado_cambiado = NOW() WHERE id = ? AND estado = 'presupuesto_enviado'", [$p['proyecto_id']]);
        } elseif ($nuevo === 'aceptado') {
            consulta("UPDATE proyectos SET estado = 'por_empezar', estado_cambiado = NOW(), propuesta_id = COALESCE(propuesta_id, ?)
                WHERE id = ? AND estado IN ('presupuesto_enviado', 'presupuesto_rechazado')", [$id, $p['proyecto_id']]);
        }
    }
    if ($nuevo === 'aceptado' && !$p['proyecto_id']) {
        aviso('Propuesta aceptada. Ahora crea el proyecto: los servicios enlazados ya vienen marcados.', 'celebrar');
        redirigir('/proyectos/nuevo?propuesta=' . $id);
    }
    aviso(match ($nuevo) {
        'enviado' => 'Marcada como enviada. El PDF está guardado en los documentos del cliente.',
        'aceptado' => 'Propuesta aceptada.',
        'rechazado' => 'Marcada como rechazada.',
        default => 'Vuelve a estar en borrador: ya se puede editar.',
    }, $nuevo === 'aceptado' ? 'celebrar' : 'ok');
    redirigir('/propuestas/' . $id);
}

function propuesta_duplicar(int $id): void
{
    $p = propuesta($id);
    $nuevo = nueva_propuesta((int) $p['cliente_id'], $p['cliente_nombre'], $p['plantilla_id'] ? (int) $p['plantilla_id'] : null, $id, false);
    aviso('Copia creada (borrador). Puedes cambiarle el cliente.');
    redirigir('/propuestas/' . $nuevo);
}

function propuesta_borrar(int $id): void
{
    $p = propuesta($id);
    if ($p['estado'] !== 'borrador') {
        aviso('Solo se borran propuestas en borrador. Las enviadas se marcan como rechazadas.', 'error');
        redirigir('/propuestas/' . $id);
    }
    $archivos = filas('SELECT archivo FROM propuesta_imagenes WHERE propuesta_id = ?', [$id]);
    consulta('DELETE FROM propuestas WHERE id = ?', [$id]);
    foreach ($archivos as $a) {
        @unlink(ruta_imagen_propuesta($id, $a['archivo']));
    }
    @rmdir(carpeta_archivos('propuestas/' . $id));
    aviso('Propuesta borrada.');
    redirigir('/propuestas');
}

/* ---------- Páginas ---------- */

function pagina(int $id): array
{
    return fila('SELECT * FROM propuesta_paginas WHERE id = ?', [$id]) ?? no_encontrado('Esta página no existe.');
}

function pagina_crear(int $propuestaId): void
{
    $p = propuesta($propuestaId);
    exigir_propuesta_borrador($p);
    $tipo = entrada('tipo');
    if (!isset(TIPOS_PAGINA[$tipo])) {
        aviso('Elige qué tipo de página añadir.', 'error');
        redirigir('/propuestas/' . $propuestaId . '#paginas');
    }
    $id = insertar('propuesta_paginas', ['propuesta_id' => $propuestaId, 'tipo' => $tipo,
        'datos' => json_encode(datos_pagina_nueva($tipo), JSON_UNESCAPED_UNICODE),
        'orden' => siguiente_orden('propuesta_paginas', 'propuesta_id', $propuestaId)]);
    if (in_array($tipo, ['portada', 'separador', 'condiciones'], true)) {
        aviso('Página «' . TIPOS_PAGINA[$tipo][0] . '» añadida al final.');
    }
    redirigir('/paginas/' . $id);
}

function pagina_ver(int $id): void
{
    $pg = pagina($id);
    $p = propuesta((int) $pg['propuesta_id']);
    $paginas = paginas_propuesta((int) $p['id']);
    $plantillaId = $p['plantilla_id'] ? (int) $p['plantilla_id'] : null;
    $diseno = diseno_pagina(plantilla_doc($plantillaId), $pg['tipo'], (int) (datos_pagina($pg)['diseno'] ?? 1));
    $sitiosImagen = array_values(array_filter(array_map(fn ($e) => $e['clase'] === 'hueco' && isset(HUECOS_IMAGEN[$e['campo']]) ? (int) substr($e['campo'], 6) : 0, $diseno['elementos'])));
    $pos = array_search($id, array_map(fn ($x) => (int) $x['id'], $paginas), true);
    vista('propuestas/pagina', [
        'titulo' => TIPOS_PAGINA[$pg['tipo']][0] . ' · ' . $p['nombre'],
        'seccion' => 'documentos',
        'p' => $p,
        'pg' => $pg,
        'd' => datos_pagina($pg),
        'numero' => $pos === false ? 0 : $pos + 1,
        'total' => count($paginas),
        'anterior' => $pos ? (int) $paginas[$pos - 1]['id'] : null,
        'siguiente' => $pos !== false && isset($paginas[$pos + 1]) ? (int) $paginas[$pos + 1]['id'] : null,
        'editable' => $p['estado'] === 'borrador',
        'servicios' => servicios_para_paginas(),
        'imagenes' => array_column(filas('SELECT * FROM propuesta_imagenes WHERE propuesta_id = ?', [$p['id']]), null, 'id'),
        'condiciones' => condiciones_propuesta((int) $p['id']),
        'faltan' => huecos_que_faltan($pg['tipo'], $diseno),
        'plantillaId' => $plantillaId,
        'variantes' => variantes_diseno($plantillaId, $pg['tipo']),
        'sitiosImagen' => $sitiosImagen,
    ]);
}

function pagina_guardar(int $id): void
{
    $pg = pagina($id);
    $p = propuesta((int) $pg['propuesta_id']);
    exigir_propuesta_borrador($p);
    $imagenes = array_map('intval', array_column(filas('SELECT id FROM propuesta_imagenes WHERE propuesta_id = ?', [$p['id']]), 'id'));
    $datos = datos_pagina_de_post($pg['tipo'], $_POST, $imagenes, servicios_para_paginas());
    // Diseño elegido entre los de este tipo de página en la plantilla.
    $variante = (int) entrada('diseno');
    $variantes = variantes_diseno($p['plantilla_id'] ? (int) $p['plantilla_id'] : null, $pg['tipo']);
    $datos['diseno'] = isset($variantes[$variante]) ? $variante : (int) (datos_pagina($pg)['diseno'] ?? 1);
    actualizar('propuesta_paginas', $id, ['datos' => json_encode($datos, JSON_UNESCAPED_UNICODE)]);
    actualizar('propuestas', (int) $p['id'], ['actualizada' => date('Y-m-d H:i:s')]);
    borrar_imagenes_sin_usar((int) $p['id']);
    $fuera = pdf_y_avisos($p, $id)[1];
    if ($fuera) {
        aviso('Página guardada, pero no cabe: ' . implode(', ', reset($fuera)) . '. En el PDF sale cortado; recorta el texto.', 'error');
    } else {
        aviso('Página guardada.');
    }
    $siguiente = entrada('ir');
    redirigir($siguiente === 'propuesta' ? '/propuestas/' . $p['id'] . '#paginas' : '/paginas/' . $id);
}

/** Borra los archivos de imágenes que ya no usa ninguna página de la propuesta. */
function borrar_imagenes_sin_usar(int $propuestaId): void
{
    $usadas = [];
    foreach (filas('SELECT * FROM propuesta_paginas WHERE propuesta_id = ?', [$propuestaId]) as $pg) {
        foreach (datos_pagina($pg)['imagenes'] ?? [] as $im) {
            $usadas[(int) $im['id']] = true;
        }
    }
    foreach (filas('SELECT * FROM propuesta_imagenes WHERE propuesta_id = ?', [$propuestaId]) as $im) {
        if (!isset($usadas[(int) $im['id']])) {
            consulta('DELETE FROM propuesta_imagenes WHERE id = ?', [$im['id']]);
            @unlink(ruta_imagen_propuesta($propuestaId, $im['archivo']));
        }
    }
}

function pagina_pdf(int $id): void
{
    $pg = pagina($id);
    $p = propuesta((int) $pg['propuesta_id']);
    enviar_pdf(pdf_propuesta($p, $id), $p['nombre'] . ' página.pdf');
}

function pagina_duplicar(int $id): void
{
    $pg = pagina($id);
    $p = propuesta((int) $pg['propuesta_id']);
    exigir_propuesta_borrador($p);
    transaccion(function () use ($pg) {
        consulta('UPDATE propuesta_paginas SET orden = orden + 1 WHERE propuesta_id = ? AND orden > ?', [$pg['propuesta_id'], $pg['orden']]);
        insertar('propuesta_paginas', ['propuesta_id' => $pg['propuesta_id'], 'tipo' => $pg['tipo'], 'datos' => $pg['datos'], 'orden' => (int) $pg['orden'] + 1]);
    });
    aviso('Página duplicada justo debajo.');
    redirigir('/propuestas/' . $p['id'] . '#paginas');
}

function pagina_borrar(int $id): void
{
    $pg = pagina($id);
    $p = propuesta((int) $pg['propuesta_id']);
    exigir_propuesta_borrador($p);
    consulta('DELETE FROM propuesta_paginas WHERE id = ?', [$id]);
    borrar_imagenes_sin_usar((int) $p['id']);
    aviso('Página «' . TIPOS_PAGINA[$pg['tipo']][0] . '» borrada.');
    redirigir('/propuestas/' . $p['id'] . '#paginas');
}

function pagina_mover(int $id): void
{
    $pg = pagina($id);
    $p = propuesta((int) $pg['propuesta_id']);
    exigir_propuesta_borrador($p);
    mover_orden('propuesta_paginas', $id, entrada('direccion'), 'propuesta_id', (int) $p['id']);
    redirigir('/propuestas/' . $p['id'] . '#pagina-' . $id);
}

function pagina_imagen_subir(int $id): void
{
    $pg = pagina($id);
    $p = propuesta((int) $pg['propuesta_id']);
    exigir_propuesta_borrador($p);
    $d = datos_pagina($pg);
    $d['imagenes'] = $d['imagenes'] ?? [];
    if (count($d['imagenes']) >= MAX_IMAGENES_PAGINA) {
        aviso('Esta página ya tiene ' . MAX_IMAGENES_PAGINA . ' imágenes. Quita alguna o añade otra página.', 'error');
        redirigir('/paginas/' . $id);
    }
    [$archivo, $error] = guardar_imagen_subida('imagen', 'propuestas/' . $p['id']);
    if ($error) {
        aviso($error, 'error');
        redirigir('/paginas/' . $id);
    }
    $imId = insertar('propuesta_imagenes', ['propuesta_id' => $p['id'], 'archivo' => $archivo, 'subida' => date('Y-m-d H:i:s')]);
    $d['imagenes'][] = ['id' => $imId, 'pie' => mb_substr(entrada('pie'), 0, 300)];
    actualizar('propuesta_paginas', $id, ['datos' => json_encode($d, JSON_UNESCAPED_UNICODE)]);
    aviso('Imagen añadida.');
    redirigir('/paginas/' . $id);
}

function propuesta_imagen_ver(int $id): void
{
    $im = fila('SELECT * FROM propuesta_imagenes WHERE id = ?', [$id]) ?? no_encontrado('Esta imagen no existe.');
    $ruta = ruta_imagen_propuesta((int) $im['propuesta_id'], $im['archivo']);
    if (!is_file($ruta)) {
        no_encontrado('Falta el archivo de la imagen.');
    }
    header('Content-Type: ' . (array_search(pathinfo($ruta, PATHINFO_EXTENSION), TIPOS_IMAGEN_DOC, true) ?: 'application/octet-stream'));
    header('Cache-Control: private, max-age=86400');
    readfile($ruta);
    exit;
}

/* ---------- Condiciones propias de la propuesta ---------- */

function propuesta_condicion(int $id): array
{
    return fila('SELECT * FROM propuesta_condiciones WHERE id = ?', [$id]) ?? no_encontrado('Esta cláusula no existe.');
}

function propuesta_condicion_crear(int $propuestaId): void
{
    exigir_propuesta_borrador(propuesta($propuestaId));
    $texto = trim(entrada('texto'));
    if ($texto !== '') {
        insertar('propuesta_condiciones', ['propuesta_id' => $propuestaId, 'texto' => mb_substr($texto, 0, 5000),
            'orden' => siguiente_orden('propuesta_condiciones', 'propuesta_id', $propuestaId)]);
        aviso('Cláusula añadida solo a esta propuesta.');
    }
    redirigir('/propuestas/' . $propuestaId . '#condiciones');
}

function propuesta_condicion_guardar(int $id): void
{
    $c = propuesta_condicion($id);
    exigir_propuesta_borrador(propuesta((int) $c['propuesta_id']));
    $texto = trim(entrada('texto'));
    if ($texto !== '') {
        actualizar('propuesta_condiciones', $id, ['texto' => mb_substr($texto, 0, 5000)]);
        aviso('Cláusula guardada (solo en esta propuesta).');
    }
    redirigir('/propuestas/' . $c['propuesta_id'] . '#condiciones');
}

function propuesta_condicion_borrar(int $id): void
{
    $c = propuesta_condicion($id);
    exigir_propuesta_borrador(propuesta((int) $c['propuesta_id']));
    consulta('DELETE FROM propuesta_condiciones WHERE id = ?', [$id]);
    aviso('Cláusula quitada de esta propuesta.');
    redirigir('/propuestas/' . $c['propuesta_id'] . '#condiciones');
}

function propuesta_condicion_mover(int $id): void
{
    $c = propuesta_condicion($id);
    exigir_propuesta_borrador(propuesta((int) $c['propuesta_id']));
    mover_orden('propuesta_condiciones', $id, entrada('direccion'), 'propuesta_id', (int) $c['propuesta_id']);
    redirigir('/propuestas/' . $c['propuesta_id'] . '#condiciones');
}

function propuesta_condiciones_recargar(int $propuestaId): void
{
    $p = propuesta($propuestaId);
    exigir_propuesta_borrador($p);
    $n = copiar_condiciones_plantilla($propuestaId, $p['plantilla_id'] ? (int) $p['plantilla_id'] : null);
    aviso($p['plantilla_id'] ? "Condiciones copiadas de nuevo de la plantilla ($n cláusulas)." : 'La propuesta no tiene plantilla: se han quitado las cláusulas.');
    redirigir('/propuestas/' . $propuestaId . '#condiciones');
}
