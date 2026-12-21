<?php
declare(strict_types=1);

// Piezas comunes de la interfaz (fase 1 del plan de mejoras): menú agrupado con el árbol
// de proyectos, tablas con orden, buscador, filtros y paginación, y panel lateral.

/**
 * Menú lateral: [grupo => [[clave, ruta, texto, icono], ...]]. El grupo '' va sin título.
 * La clave es la sección que marca la página (variable $seccion de cada vista).
 */
function menu_principal(): array
{
    return [
        '' => [
            ['hoy', '/', 'Hoy', 'casa'],
        ],
        'Planificación' => [
            ['calendario', '/calendario', 'Calendario', 'calendario'],
            ['kanban', '/kanban', 'Kanban', 'columnas'],
            ['gantt', '/gantt', 'Gantt', 'gantt'],
        ],
        'Contactos' => [
            ['clientes', '/clientes', 'Contactos', 'persona'],
        ],
        'Ventas' => [
            ['presupuestos', '/presupuestos', 'Presupuestos', 'documento'],
            ['propuestas', '/propuestas', 'Propuestas', 'pantalla'],
            ['plantillas', '/plantillas', 'Plantillas de documento', 'copiar'],
        ],
        'Proyectos' => [
            ['proyectos', '/proyectos', 'Todos los proyectos', 'carpeta'],
        ],
        'Configuración' => [
            ['servicios', '/servicios', 'Servicios', 'capas'],
            ['tipos', '/tipos-tarea', 'Tipos de tarea', 'etiqueta'],
            ['formularios', '/formularios', 'Formularios', 'formulario'],
            ['perfil', '/perfil', 'Perfil de empresa', 'edificio'],
            ['ajustes', '/ajustes', 'Ajustes', 'ajustes'],
        ],
    ];
}

/**
 * Sección del menú que corresponde a la página. Las vistas antiguas usan 'documentos' para
 * presupuestos, propuestas y plantillas: se decide por la ruta.
 */
function seccion_menu(string $seccion, string $ruta): string
{
    if ($seccion !== 'documentos') {
        return $seccion;
    }
    foreach (['/propuestas' => 'propuestas', '/paginas' => 'propuestas', '/plantillas' => 'plantillas', '/fuentes' => 'plantillas'] as $prefijo => $clave) {
        if (str_starts_with($ruta, $prefijo)) {
            return $clave;
        }
    }
    return 'presupuestos';
}

/**
 * Árbol de proyectos del menú: cada tipo de proyecto con sus proyectos activos y las tareas
 * que les quedan por hacer. [['id', 'nombre', 'clave', 'proyectos' => [['id', 'nombre', 'pendientes']]]]
 */
function arbol_proyectos(): array
{
    $activos = "'" . implode("','", ESTADOS_ACTIVOS) . "'";
    $tipos = [];
    foreach (filas('SELECT id, nombre, clave FROM tipos_proyecto ORDER BY orden, id') as $t) {
        $tipos[(int) $t['id']] = ['id' => (int) $t['id'], 'nombre' => $t['nombre'], 'clave' => $t['clave'], 'proyectos' => []];
    }
    $proyectos = filas("SELECT p.id, p.nombre, p.tipo_proyecto_id,
            (SELECT COUNT(*) FROM tareas t WHERE t.proyecto_id = p.id AND t.estado <> 'hecha') AS pendientes
        FROM proyectos p WHERE p.estado IN ($activos)
        ORDER BY p.fecha_entrega IS NULL, p.fecha_entrega, p.nombre");
    foreach ($proyectos as $p) {
        if (isset($tipos[(int) $p['tipo_proyecto_id']])) {
            $tipos[(int) $p['tipo_proyecto_id']]['proyectos'][] = ['id' => (int) $p['id'], 'nombre' => $p['nombre'], 'pendientes' => (int) $p['pendientes']];
        }
    }
    return array_values($tipos);
}

/** Iniciales para el avatar de una fila: «Cliente de prueba» → «CP». */
function iniciales(string $nombre): string
{
    $palabras = preg_split('/[^\p{L}\p{N}]+/u', trim($nombre), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $letras = '';
    foreach ($palabras as $p) {
        if (mb_strlen($letras) === 2) {
            break;
        }
        // Las palabras cortas en minúscula (de, la, y...) no cuentan si hay otras.
        if (count($palabras) > 2 && mb_strlen($p) <= 3 && mb_strtolower($p) === $p) {
            continue;
        }
        $letras .= mb_substr($p, 0, 1);
    }
    return mb_strtoupper($letras !== '' ? $letras : '?');
}

/** Color estable del avatar según el nombre (uno de 8 tonos de la paleta). */
function tono_avatar(string $nombre): int
{
    return crc32(mb_strtolower($nombre)) % 8;
}

function avatar_html(string $nombre): string
{
    return '<span class="avatar avatar--' . tono_avatar($nombre) . '" aria-hidden="true">' . e(iniciales($nombre)) . '</span>';
}

/**
 * Barra de búsqueda y filtros de una tabla. $filtros: [clave => [etiqueta, [valor => texto]]].
 * La tabla que filtra es la del mismo contenedor [data-tabla]. $antes: HTML al principio (pestañas).
 */
function barra_tabla(string $placeholder, array $filtros = [], string $antes = ''): string
{
    $html = '<div class="tabla__barra">' . $antes;
    foreach ($filtros as $clave => [$etiqueta, $valores]) {
        $id = 'filtro-' . e($clave);
        $html .= '<label class="sr" for="' . $id . '">' . e($etiqueta) . '</label>'
            . '<select id="' . $id . '" class="tabla__filtro" data-tabla-filtro="' . e($clave) . '"><option value="">' . e($etiqueta) . ': todos</option>';
        foreach ($valores as $v => $texto) {
            $html .= '<option value="' . e((string) $v) . '">' . e($texto) . '</option>';
        }
        $html .= '</select>';
    }
    $html .= '<span class="tabla__hueco"></span>'
        . '<label class="tabla__buscar"><span class="sr">Buscar</span>' . icono('lupa')
        . '<input type="search" data-tabla-buscar placeholder="' . e($placeholder) . '" autocomplete="off"></label>'
        . '</div>';
    return $html;
}

/** Cabecera de columna ordenable. $tipo: texto | numero | fecha. */
function th_orden(string $texto, string $tipo = 'texto', string $clase = ''): string
{
    return '<th scope="col"' . ($clase !== '' ? ' class="' . e($clase) . '"' : '') . ' data-orden="' . e($tipo) . '">'
        . '<span class="th__texto">' . e($texto) . '</span></th>';
}

/**
 * Pestañas de una tabla (enlaces que recargan la página con otro filtro).
 * $pestanas: [[texto, ruta, activa, cuenta|null], ...]
 */
function pestanas_tabla(array $pestanas, string $etiqueta): string
{
    $html = '<nav class="tabla__pestanas" aria-label="' . e($etiqueta) . '">';
    foreach ($pestanas as [$texto, $ruta, $activa, $cuenta]) {
        $html .= '<a href="' . e(url($ruta)) . '" class="tabla__pestana' . ($activa ? ' tabla__pestana--activa' : '') . '"' . ($activa ? ' aria-current="page"' : '') . '>'
            . e($texto) . ($cuenta !== null ? ' <span class="tabla__cuenta">' . (int) $cuenta . '</span>' : '') . '</a>';
    }
    return $html . '</nav>';
}

/** Pie de la tabla: lo rellena el JavaScript (paginación). Sin JavaScript se ven todas las filas. */
function pie_tabla(int $porPagina = 50): string
{
    return '<div class="tabla__pie" data-tabla-pie data-por-pagina="' . $porPagina . '" hidden></div>';
}

/** Barra de progreso fina: $hecho de $total. En SVG porque la CSP no deja estilos en línea. */
function barra_progreso(int $hecho, int $total, string $texto = ''): string
{
    $pct = $total > 0 ? round(min(1, $hecho / $total) * 100, 2) : 0;
    $texto = $texto !== '' ? $texto : "$hecho/$total";
    return '<span class="progreso"><svg class="progreso__barra" viewBox="0 0 100 6" preserveAspectRatio="none" role="img" aria-label="' . e($texto) . '">'
        . '<rect class="progreso__fondo" x="0" y="0" width="100" height="6" rx="3"/>'
        . ($pct > 0 ? '<rect class="progreso__hecho" x="0" y="0" width="' . $pct . '" height="6" rx="3"/>' : '')
        . '</svg><span class="progreso__texto" aria-hidden="true">' . e($texto) . '</span></span>';
}

/* ---------- Enlaces rápidos del panel lateral ---------- */

/** Enlace de WhatsApp con el teléfono. Los números de 9 cifras se toman como españoles. */
function enlace_whatsapp(string $telefono): string
{
    $cifras = preg_replace('/\D+/', '', $telefono) ?? '';
    if (str_starts_with(trim($telefono), '00')) {
        $cifras = substr($cifras, 2);
    }
    if (strlen($cifras) === 9) {
        $cifras = '34' . $cifras;
    }
    return $cifras === '' ? '' : 'https://wa.me/' . $cifras;
}

function enlace_mapa(string $direccion): string
{
    $direccion = trim(preg_replace('/\s+/', ' ', $direccion) ?? '');
    return $direccion === '' ? '' : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($direccion);
}

function enlace_web(string $web): string
{
    $web = trim($web);
    if ($web === '') {
        return '';
    }
    return preg_match('#^https?://#i', $web) ? $web : 'https://' . $web;
}

/**
 * Botón de acceso directo del panel. Si no hay enlace, sale apagado y explica qué falta.
 * Los enlaces externos se abren en otra pestaña.
 */
function acceso_directo(string $texto, string $ico, string $enlace, string $falta): string
{
    if ($enlace === '') {
        return '<span class="acceso acceso--apagado" title="' . e($falta) . '">' . icono($ico) . '<span>' . e($texto) . '</span></span>';
    }
    $externo = preg_match('#^https?://#', $enlace) ? ' target="_blank" rel="noopener noreferrer"' : '';
    return '<a class="acceso" href="' . e($enlace) . '"' . $externo . '>' . icono($ico) . '<span>' . e($texto) . '</span></a>';
}
