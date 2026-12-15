<?php
declare(strict_types=1);

/*
 * Diseño de las páginas de propuesta (16:9) dentro de la plantilla.
 *
 * Cada tipo de página tiene un diseño: un fondo y una lista de elementos colocados en un lienzo de
 * 960 × 540 pt (el tamaño del PDF). Los elementos son:
 *   - logo: el logo del perfil (versión 1 o 2).
 *   - forma: un rectángulo de color (con esquinas redondeadas sale un círculo o una píldora).
 *   - imagen: una imagen subida a la plantilla.
 *   - texto: un texto fijo, igual en todas las propuestas.
 *   - hueco: el sitio donde va el contenido de cada propuesta (título, lista de servicios, precios...).
 * El orden de la lista es el de dibujo: el primero queda debajo.
 * Los colores se guardan como «principal», «secundario», «texto», «fondo» (los de la plantilla) o #RRGGBB.
 */

const LIENZO_ANCHO = 960;
const LIENZO_ALTO = 540;
const MAX_ELEMENTOS = 40;
const TOLERANCIA_CABE = 1.5; // pt de margen antes de avisar de que algo no cabe

const CLASES_ELEMENTO = [
    'hueco' => 'Hueco de contenido',
    'texto' => 'Texto fijo',
    'forma' => 'Forma',
    'imagen' => 'Imagen',
    'logo' => 'Logo',
];

const COLORES_PLANTILLA = ['principal' => 'Principal', 'secundario' => 'Secundario', 'texto' => 'Texto', 'fondo' => 'Fondo'];

/** Huecos que puede llevar cualquier página. */
const HUECOS_COMUNES = [
    'cliente' => 'Cliente',
    'fecha' => 'Fecha de la propuesta',
    'empresa' => 'Nombre de tu empresa',
    'contacto' => 'Tus datos de contacto',
    'pie' => 'Pie (empresa · propuesta para…)',
    'pagina' => 'Número de página',
];

/** Huecos con el contenido propio de cada tipo de página. */
const HUECOS_TIPO = [
    'portada' => ['titulo' => 'Título', 'subtitulo' => 'Subtítulo'],
    'servicios' => ['servicios' => 'Lista de servicios'],
    'separador' => ['numero' => 'Número', 'titulo' => 'Título', 'subtitulo' => 'Subtítulo'],
    'texto' => ['titulo' => 'Título', 'texto' => 'Texto'],
    'columnas' => ['titulo' => 'Título', 'columnas' => 'Columnas'],
    'imagenes' => ['titulo' => 'Título', 'imagenes' => 'Imágenes'],
    'precios' => ['titulo' => 'Título', 'precios' => 'Tabla de precios'],
    'linea_tiempo' => ['titulo' => 'Título', 'fases' => 'Fases'],
    'condiciones' => ['titulo' => 'Título', 'clausulas' => 'Cláusulas'],
    'cierre' => ['titulo' => 'Título', 'texto' => 'Texto'],
];

/** Huecos de una sola imagen, que puede llevar cualquier página: la 1.ª, 2.ª... imagen subida a esa página. */
const HUECOS_IMAGEN = [
    'imagen1' => 'Imagen 1 de la página',
    'imagen2' => 'Imagen 2 de la página',
    'imagen3' => 'Imagen 3 de la página',
    'imagen4' => 'Imagen 4 de la página',
];

/** Diseños distintos que puede tener cada tipo de página (para elegir uno en cada página de la propuesta). */
const MAX_VARIANTES = 6;

/** Huecos que llevan contenido con estructura (tablas, tarjetas, imágenes), no un texto sin más. */
const HUECOS_COMPLEJOS = ['servicios', 'columnas', 'imagenes', 'precios', 'fases', 'clausulas'];

const ALINEACIONES = ['left' => 'Izquierda', 'center' => 'Centro', 'right' => 'Derecha'];
const ALINEACIONES_VERTICALES = ['top' => 'Arriba', 'middle' => 'En medio', 'bottom' => 'Abajo'];
const AJUSTES_IMAGEN = ['contener' => 'Entera (sin recortar)', 'cubrir' => 'Llenar la caja (recorta)'];

/** Huecos disponibles para un tipo de página: clave => nombre. */
function huecos_de_tipo(string $tipo): array
{
    return (HUECOS_TIPO[$tipo] ?? []) + HUECOS_IMAGEN + HUECOS_COMUNES;
}

/** Nombre de un diseño (variante) para mostrarlo. */
function nombre_variante(int $n, string $nombre = ''): string
{
    return $nombre !== '' ? $nombre : 'Diseño ' . $n;
}

/** Variantes guardadas de un tipo de página: número => nombre. La 1 está siempre (si no hay fila, es la de serie). */
function variantes_diseno(?int $plantillaId, string $tipo): array
{
    $v = [1 => nombre_variante(1)];
    if ($plantillaId) {
        foreach (filas('SELECT variante, nombre FROM plantilla_disenos WHERE plantilla_id = ? AND tipo = ? ORDER BY variante', [$plantillaId, $tipo]) as $f) {
            $v[(int) $f['variante']] = nombre_variante((int) $f['variante'], (string) $f['nombre']);
        }
    }
    ksort($v);
    return $v;
}

/** Valores de un elemento nuevo; los que falten en un elemento guardado se rellenan con estos. */
function elemento_base(string $clase): array
{
    return [
        'clase' => $clase, 'campo' => '', 'texto' => '', 'prefijo' => '',
        'x' => 64, 'y' => 64, 'w' => 300, 'h' => 60,
        'fuente' => 'texto', 'tam' => 13, 'color' => 'texto', 'negrita' => false, 'cursiva' => false, 'mayus' => false,
        'alinear' => 'left', 'vertical' => 'top', 'interlineado' => 1.35, 'espaciado' => 0,
        'relleno' => $clase === 'forma' ? 'principal' : '', 'radio' => 0, 'borde' => 0, 'borde_color' => 'principal', 'opacidad' => 100,
        'imagen' => 0, 'ajuste' => 'contener', 'version' => 0,
        // Títulos de cada columna en servicios, tabla de columnas y línea de tiempo.
        // tit_color '' = el mismo que el texto; tit_tam 0 = automático (un 15 % mayor que el texto).
        'tit_color' => '', 'tit_negrita' => true, 'tit_tam' => 0,
    ];
}

/** Atajo para escribir los diseños de serie. */
function el(string $clase, array $valores): array
{
    return array_merge(elemento_base($clase), $valores);
}

/**
 * Diseño de serie de cada tipo de página: reproduce el aspecto que tenían las propuestas antes de poder diseñarlas.
 * Usa los colores de la plantilla, así que sirve para cualquiera.
 */
function diseno_serie(string $tipo): array
{
    $blanco = ['color' => 'fondo'];
    $pie = [
        el('hueco', ['campo' => 'pie', 'x' => 64, 'y' => 504, 'w' => 700, 'h' => 14, 'tam' => 8.5, 'color' => '#888888']),
        el('hueco', ['campo' => 'pagina', 'x' => 796, 'y' => 504, 'w' => 100, 'h' => 14, 'tam' => 8.5, 'color' => '#888888', 'alinear' => 'right']),
    ];
    $titulo = el('hueco', ['campo' => 'titulo', 'x' => 64, 'y' => 56, 'w' => 832, 'h' => 62, 'fuente' => 'titulos', 'tam' => 26,
        'color' => 'principal', 'negrita' => true, 'interlineado' => 1.15]);
    $contenido = fn (string $campo, array $mas = []) => el('hueco', array_merge(['campo' => $campo, 'x' => 64, 'y' => 128, 'w' => 832, 'h' => 344], $mas));
    $pagina = fn (array $elementos) => ['fondo' => ['color' => 'fondo', 'imagen' => 'general'], 'elementos' => array_merge($elementos, $pie)];

    switch ($tipo) {
        case 'portada':
            return ['fondo' => ['color' => 'principal', 'imagen' => ''], 'elementos' => [
                el('logo', ['x' => 64, 'y' => 52, 'w' => 240, 'h' => 60]),
                el('hueco', ['campo' => 'titulo', 'x' => 64, 'y' => 190, 'w' => 696, 'h' => 104, 'fuente' => 'titulos', 'tam' => 44, 'negrita' => true, 'interlineado' => 1.08] + $blanco),
                el('hueco', ['campo' => 'subtitulo', 'x' => 64, 'y' => 304, 'w' => 696, 'h' => 50, 'tam' => 16] + $blanco),
                el('hueco', ['campo' => 'cliente', 'prefijo' => 'Para ', 'x' => 64, 'y' => 444, 'w' => 600, 'h' => 18, 'tam' => 12, 'negrita' => true] + $blanco),
                el('hueco', ['campo' => 'fecha', 'x' => 64, 'y' => 463, 'w' => 600, 'h' => 18, 'tam' => 12] + $blanco),
                el('hueco', ['campo' => 'empresa', 'x' => 64, 'y' => 482, 'w' => 600, 'h' => 18, 'tam' => 12] + $blanco),
            ]];
        case 'separador':
            return ['fondo' => ['color' => 'principal', 'imagen' => ''], 'elementos' => [
                el('hueco', ['campo' => 'numero', 'x' => 64, 'y' => 160, 'w' => 832, 'h' => 70, 'fuente' => 'titulos', 'tam' => 60, 'negrita' => true, 'interlineado' => 1] + $blanco),
                el('hueco', ['campo' => 'titulo', 'x' => 64, 'y' => 240, 'w' => 832, 'h' => 96, 'fuente' => 'titulos', 'tam' => 40, 'negrita' => true, 'interlineado' => 1.15] + $blanco),
                el('hueco', ['campo' => 'subtitulo', 'x' => 64, 'y' => 344, 'w' => 832, 'h' => 60] + $blanco),
            ]];
        case 'cierre':
            return ['fondo' => ['color' => 'principal', 'imagen' => ''], 'elementos' => [
                el('logo', ['x' => 64, 'y' => 52, 'w' => 240, 'h' => 60]),
                el('hueco', ['campo' => 'titulo', 'x' => 64, 'y' => 150, 'w' => 832, 'h' => 64, 'fuente' => 'titulos', 'tam' => 46, 'negrita' => true, 'interlineado' => 1.15] + $blanco),
                el('hueco', ['campo' => 'texto', 'x' => 64, 'y' => 226, 'w' => 832, 'h' => 100] + $blanco),
                el('hueco', ['campo' => 'contacto', 'x' => 64, 'y' => 336, 'w' => 832, 'h' => 100, 'interlineado' => 1.7] + $blanco),
            ]];
        case 'servicios':
            return $pagina([
                el('texto', ['texto' => TITULO_SERVICIOS, 'x' => 64, 'y' => 56, 'w' => 832, 'h' => 62, 'fuente' => 'titulos', 'tam' => 26,
                    'color' => 'principal', 'negrita' => true, 'interlineado' => 1.15]),
                $contenido('servicios'),
            ]);
        case 'texto':
            return $pagina([$titulo, $contenido('texto', ['w' => 640])]);
        case 'columnas':
            return $pagina([$titulo, $contenido('columnas')]);
        case 'imagenes':
            return $pagina([$titulo, $contenido('imagenes')]);
        case 'precios':
            return $pagina([$titulo, $contenido('precios')]);
        case 'linea_tiempo':
            return $pagina([$titulo, $contenido('fases', ['y' => 150, 'h' => 322])]);
        case 'condiciones':
            return $pagina([$titulo, $contenido('clausulas', ['tam' => 9.5])]);
    }
    return ['fondo' => ['color' => 'fondo', 'imagen' => ''], 'elementos' => []];
}

/** Color guardado (#RRGGBB o nombre de un color de la plantilla) a #RRGGBB, o '' si no hay. */
function color_diseno(string $valor, array $plantilla): string
{
    if (isset(COLORES_PLANTILLA[$valor])) {
        $c = (string) ($plantilla['color_' . $valor] ?? '');
        return color_valido($c) ? $c : '#000000';
    }
    return color_valido($valor) ? strtoupper($valor) : '';
}

function color_guardable(mixed $v, string $porDefecto, bool $vacioVale = false): string
{
    $v = trim((string) $v);
    if ($vacioVale && $v === '') {
        return '';
    }
    if (isset(COLORES_PLANTILLA[$v])) {
        return $v;
    }
    return color_valido($v) ? strtoupper($v) : $porDefecto;
}

function numero_entre(mixed $v, float $min, float $max, float $porDefecto): float
{
    if (!is_numeric($v)) {
        return $porDefecto;
    }
    return round(max($min, min($max, (float) $v)), 1);
}

/**
 * Limpia un diseño que llega del editor (o de la base de datos): solo deja claves y valores válidos.
 * $imagenes: ids de las imágenes de la plantilla; $fuentes: claves de tipografía válidas.
 */
function normalizar_diseno(mixed $crudo, string $tipo, array $imagenes, array $fuentes): array
{
    $crudo = is_array($crudo) ? $crudo : [];
    $fondo = is_array($crudo['fondo'] ?? null) ? $crudo['fondo'] : [];
    $img = (string) ($fondo['imagen'] ?? '');
    $diseno = ['fondo' => [
        'color' => color_guardable($fondo['color'] ?? '', 'fondo'),
        'imagen' => $img === 'general' || in_array((int) $img, $imagenes, true) ? ($img === 'general' ? 'general' : (string) (int) $img) : '',
    ], 'elementos' => []];
    $huecos = huecos_de_tipo($tipo);
    foreach (array_slice(is_array($crudo['elementos'] ?? null) ? $crudo['elementos'] : [], 0, MAX_ELEMENTOS) as $e) {
        if (!is_array($e) || !isset(CLASES_ELEMENTO[$e['clase'] ?? ''])) {
            continue;
        }
        $b = elemento_base($e['clase']);
        $n = ['clase' => $e['clase']];
        $n['campo'] = $e['clase'] === 'hueco' && isset($huecos[$e['campo'] ?? '']) ? $e['campo'] : '';
        if ($e['clase'] === 'hueco' && $n['campo'] === '') {
            continue;
        }
        $n['texto'] = mb_substr(str_replace("\r", '', (string) ($e['texto'] ?? '')), 0, 2000);
        $n['prefijo'] = mb_substr((string) ($e['prefijo'] ?? ''), 0, 60);
        $n['x'] = numero_entre($e['x'] ?? null, -LIENZO_ANCHO, LIENZO_ANCHO, $b['x']);
        $n['y'] = numero_entre($e['y'] ?? null, -LIENZO_ALTO, LIENZO_ALTO, $b['y']);
        $n['w'] = numero_entre($e['w'] ?? null, 2, LIENZO_ANCHO * 2, $b['w']);
        $n['h'] = numero_entre($e['h'] ?? null, 2, LIENZO_ALTO * 2, $b['h']);
        $f = (string) ($e['fuente'] ?? '');
        $n['fuente'] = in_array($f, ['titulos', 'texto'], true) || in_array($f, $fuentes, true) ? $f : 'texto';
        $n['tam'] = numero_entre($e['tam'] ?? null, 4, 200, $b['tam']);
        $n['color'] = color_guardable($e['color'] ?? '', 'texto');
        foreach (['negrita', 'cursiva', 'mayus'] as $k) {
            $n[$k] = !empty($e[$k]);
        }
        $n['tit_color'] = color_guardable($e['tit_color'] ?? '', '', true);
        $n['tit_negrita'] = array_key_exists('tit_negrita', $e) ? !empty($e['tit_negrita']) : true;
        $tt = (float) ($e['tit_tam'] ?? 0);
        $n['tit_tam'] = $tt > 0 ? numero_entre($tt, 4, 200, 0) : 0;
        $n['alinear'] = isset(ALINEACIONES[$e['alinear'] ?? '']) ? $e['alinear'] : 'left';
        $n['vertical'] = isset(ALINEACIONES_VERTICALES[$e['vertical'] ?? '']) ? $e['vertical'] : 'top';
        $n['interlineado'] = numero_entre($e['interlineado'] ?? null, 0.8, 3, $b['interlineado']);
        $n['espaciado'] = numero_entre($e['espaciado'] ?? null, -5, 30, 0);
        $n['relleno'] = $e['clase'] === 'forma' ? color_guardable($e['relleno'] ?? '', '', true) : ''; // solo las formas llevan fondo
        $n['radio'] = numero_entre($e['radio'] ?? null, 0, 600, 0);
        $n['borde'] = numero_entre($e['borde'] ?? null, 0, 40, 0);
        $n['borde_color'] = color_guardable($e['borde_color'] ?? '', 'principal');
        $n['opacidad'] = (int) numero_entre($e['opacidad'] ?? null, 0, 100, 100);
        $img = (int) ($e['imagen'] ?? 0);
        $n['imagen'] = in_array($img, $imagenes, true) ? $img : 0;
        $n['ajuste'] = isset(AJUSTES_IMAGEN[$e['ajuste'] ?? '']) ? $e['ajuste'] : 'contener';
        $version = (int) ($e['version'] ?? 0);
        $n['version'] = in_array($version, [0, 1, 2], true) ? $version : 0;
        if ($n['clase'] === 'imagen' && !$n['imagen']) {
            continue;
        }
        $diseno['elementos'][] = $n;
    }
    return $diseno;
}

/** Ids de las imágenes subidas a una plantilla. */
function ids_imagenes_plantilla(?int $plantillaId): array
{
    if (!$plantillaId) {
        return [];
    }
    return array_map('intval', array_column(filas('SELECT id FROM plantilla_imagenes WHERE plantilla_id = ?', [$plantillaId]), 'id'));
}

/** ¿El tipo de página tiene un diseño propio guardado en la plantilla (en esa variante)? */
function diseno_guardado(?int $plantillaId, string $tipo, int $variante = 1): ?array
{
    if (!$plantillaId) {
        return null;
    }
    $json = valor('SELECT diseno FROM plantilla_disenos WHERE plantilla_id = ? AND tipo = ? AND variante = ?', [$plantillaId, $tipo, $variante]);
    if (!$json) {
        return null;
    }
    $d = json_decode((string) $json, true);
    return is_array($d) ? $d : null;
}

/**
 * Diseño de un tipo de página para una plantilla (el guardado o el de serie), ya limpio.
 * Si la variante pedida no existe (por ejemplo, se borró), se usa la 1.
 */
function diseno_pagina(array $plantilla, string $tipo, int $variante = 1): array
{
    static $cache = [];
    $id = isset($plantilla['id']) ? (int) $plantilla['id'] : 0;
    $clave = $id . '|' . $tipo . '|' . $variante . '|' . ($plantilla['actualizada'] ?? '');
    if (!isset($cache[$clave])) {
        $guardado = diseno_guardado($id ?: null, $tipo, $variante);
        if ($guardado === null && $variante !== 1) {
            return $cache[$clave] = diseno_pagina($plantilla, $tipo, 1);
        }
        $cache[$clave] = $guardado === null
            ? diseno_serie($tipo)
            : normalizar_diseno($guardado, $tipo, ids_imagenes_plantilla($id ?: null), array_keys(fuentes_disponibles()));
    }
    return $cache[$clave];
}

function ruta_imagen_plantilla(string $archivo): string
{
    return carpeta_archivos('plantillas') . '/' . basename($archivo);
}

/** Imágenes de una plantilla: id => ruta del archivo. */
function rutas_imagenes_plantilla(?int $plantillaId): array
{
    $rutas = [];
    if ($plantillaId) {
        foreach (filas('SELECT id, archivo FROM plantilla_imagenes WHERE plantilla_id = ?', [$plantillaId]) as $im) {
            $rutas[(int) $im['id']] = ruta_imagen_plantilla($im['archivo']);
        }
    }
    return $rutas;
}

/** Estilo CSS de la caja de un elemento (posición, relleno, borde, opacidad). */
function css_caja(array $el, array $plantilla): string
{
    $css = sprintf('left:%spt;top:%spt;width:%spt;height:%spt;', $el['x'], $el['y'], $el['w'], $el['h']);
    // Solo las formas llevan relleno: los textos y los recuadros de contenido van sin fondo.
    if ($el['clase'] === 'forma' && $el['relleno'] !== '' && ($c = color_diseno($el['relleno'], $plantilla)) !== '') {
        $css .= 'background-color:' . $c . ';';
    }
    if ($el['radio'] > 0) {
        $css .= 'border-radius:' . min($el['radio'], min($el['w'], $el['h']) / 2) . 'pt;';
    }
    if ($el['borde'] > 0) {
        $css .= 'border:' . $el['borde'] . 'pt solid ' . (color_diseno($el['borde_color'], $plantilla) ?: '#000000') . ';';
    }
    if ($el['opacidad'] < 100) {
        $css .= 'opacity:' . ($el['opacidad'] / 100) . ';';
    }
    return $css;
}

/** Estilo CSS de los títulos de cada columna de un hueco (servicios, columnas, fases). */
function css_titulos(array $el, array $plantilla): string
{
    $el += elemento_base('hueco');
    $css = 'font-weight:' . ($el['tit_negrita'] ? 'bold' : 'normal') . ';';
    if ($el['tit_color'] !== '' && ($c = color_diseno($el['tit_color'], $plantilla)) !== '') {
        $css .= 'color:' . $c . ';';
    }
    if ($el['tit_tam'] > 0) {
        $css .= 'font-size:' . $el['tit_tam'] . 'pt;';
    }
    return $css;
}

/** Estilo CSS del texto de un elemento. $familias: ['titulos' => familia, 'texto' => familia, 'f3' => familia...]. */
function css_texto(array $el, array $plantilla, array $familias): string
{
    $familia = $familias[$el['fuente']] ?? $familias['texto'];
    // Dompdf multiplica el interlineado por la altura propia de la fuente; se divide para que las
    // líneas queden a la misma distancia que en el editor (tamaño × interlineado).
    $factor = $familias['_factor'][$el['fuente']] ?? $familias['_factor']['texto'] ?? 1.0;
    $css = 'font-family:' . $familia . ';font-size:' . $el['tam'] . 'pt;line-height:' . round($el['interlineado'] / $factor, 4) . ';'
        . 'color:' . (color_diseno($el['color'], $plantilla) ?: '#000000') . ';text-align:' . $el['alinear'] . ';'
        . 'font-weight:' . ($el['negrita'] ? 'bold' : 'normal') . ';font-style:' . ($el['cursiva'] ? 'italic' : 'normal') . ';';
    if ($el['mayus']) {
        $css .= 'text-transform:uppercase;';
    }
    if ($el['espaciado'] != 0) {
        $css .= 'letter-spacing:' . $el['espaciado'] . 'pt;';
    }
    return $css;
}

/** Tamaño y posición de una imagen dentro de una caja: [ancho, alto, izquierda, arriba]. */
function colocar_imagen(string $ruta, float $w, float $h, string $ajuste, string $alinear = 'center', string $vertical = 'middle'): array
{
    $tam = @getimagesize($ruta);
    if (!$tam || !$tam[0] || !$tam[1]) {
        return [$w, $h, 0, 0];
    }
    $escala = $ajuste === 'cubrir' ? max($w / $tam[0], $h / $tam[1]) : min($w / $tam[0], $h / $tam[1]);
    $iw = round($tam[0] * $escala, 2);
    $ih = round($tam[1] * $escala, 2);
    $x = match ($alinear) { 'left' => 0, 'right' => $w - $iw, default => ($w - $iw) / 2 };
    $y = match ($vertical) { 'top' => 0, 'bottom' => $h - $ih, default => ($h - $ih) / 2 };
    return [$iw, $ih, round($x, 2), round($y, 2)];
}

/** HTML de una imagen colocada dentro de su caja. */
function html_imagen_caja(string $ruta, string $uri, float $w, float $h, string $ajuste, string $alinear = 'center', string $vertical = 'middle'): string
{
    if ($uri === '') {
        return '';
    }
    [$iw, $ih, $x, $y] = colocar_imagen($ruta, $w, $h, $ajuste, $alinear, $vertical);
    return '<img src="' . $uri . '" style="position:absolute;left:' . $x . 'pt;top:' . $y . 'pt;width:' . $iw . 'pt;height:' . $ih . 'pt" alt="">';
}

/**
 * Cuántos caracteres de cláusulas caben en una columna del hueco «Cláusulas» (dos columnas por página).
 * Es una estimación: si aun así no cabe, el aviso de «no cabe» lo dirá.
 */
function caracteres_por_columna(array $hueco): int
{
    $base = 1300 * ($hueco['h'] / 344) * ($hueco['w'] / 832) * (9.5 / max(4, $hueco['tam'])) ** 2 * (1.35 / max(0.5, (float) ($hueco['interlineado'] ?? 1.35)));
    return max(200, (int) $base);
}

/* ---------- Del diseño al HTML del PDF ---------- */

/**
 * Familias CSS de las tipografías que usa un conjunto de diseños, y sus @font-face.
 * Devuelve [familias (clave => familia), css].
 */
function familias_diseno(array $plantilla, array $disenos): array
{
    $claves = ['titulos' => $plantilla['fuente_titulos'] ?? 'helvetica', 'texto' => $plantilla['fuente_texto'] ?? 'helvetica'];
    foreach ($disenos as $d) {
        foreach ($d['elementos'] as $e) {
            if (!isset($claves[$e['fuente']])) {
                $claves[$e['fuente']] = $e['fuente'];
            }
        }
    }
    $familias = [];
    $css = [];
    foreach ($claves as $alias => $clave) {
        [$familia, $reglas] = css_fuente((string) $clave);
        $familias[$alias] = $familia;
        $familias['_factor'][$alias] = factor_linea_fuente((string) $clave);
        if ($reglas !== '') {
            $css[$reglas] = true;
        }
    }
    return [$familias, implode('', array_keys($css))];
}

/** Texto de un hueco sencillo (sin estructura), ya escapado, o '' si no hay nada que poner. */
function texto_hueco(string $campo, array $d, string $tipo, array $ctx): string
{
    switch ($campo) {
        case 'titulo':
            // Sin título no sale nada: lo de debajo sube a ocupar su sitio (reajustar_huecos_vacios).
            $t = (string) ($d['titulo'] ?? '');
            return $t === '' ? '' : e($t) . (!empty($d['_sigue']) ? ' (continuación)' : '');
        case 'subtitulo':
        case 'numero':
            return e((string) ($d[$campo] ?? ''));
        case 'texto':
            return html_de_texto($d);
        case 'cliente':
            return e($ctx['cliente']);
        case 'fecha':
            return e($ctx['fecha']);
        case 'empresa':
            return e($ctx['empresa']);
        case 'pie':
            return e($ctx['empresa'] . ($ctx['cliente'] !== '' ? ' · Propuesta para ' . $ctx['cliente'] : ''));
        case 'pagina':
            return $ctx['num'] . ' / ' . $ctx['total'];
        case 'contacto':
            $p = $ctx['perfil'];
            $lineas = array_filter([
                ($p['nombre_comercial'] ?? '') !== '' ? '<strong>' . e($p['nombre_comercial']) . '</strong>' : '',
                e(implode('  ·  ', array_filter([$p['telefono'] ?? '', $p['correo'] ?? '', $p['web'] ?? '']))),
                e(str_replace("\n", ', ', trim((string) ($p['direccion'] ?? '')))),
            ]);
            return implode('<br>', $lineas);
    }
    return '';
}

/** HTML de un hueco con estructura (servicios, columnas, imágenes, precios, fases, cláusulas), o ''. */
function contenido_hueco(string $campo, array $d, array $el, array $ctx): string
{
    $h = '';
    switch ($campo) {
        case 'servicios':
            $items = $d['items'] ?? [];
            if (!$items) {
                return '';
            }
            $porFila = count($items) > 4 ? 3 : 2;
            $h .= '<table class="rejilla">';
            foreach (array_chunk($items, $porFila) as $fila) {
                $h .= '<tr>';
                foreach ($fila as $it) {
                    $h .= '<td width="' . round(100 / $porFila) . '%"><div class="tarjeta"><div class="tit" style="' . ($ctx['estilo_tit'] ?? '') . '">' . e($it['nombre']) . '</div>'
                        . ($it['texto'] !== '' ? '<div>' . nl2br(e($it['texto'])) . '</div>' : '') . '</div></td>';
                }
                $h .= '</tr>';
            }
            return $h . '</table>';
        case 'columnas':
            // Tabla de hasta 3×3, sin fondos: solo ordena los textos. Cada fila reparte su ancho entre sus columnas.
            foreach (tabla_columnas($d) as $fila) {
                $celdas = array_values(array_filter($fila, 'celda_con_texto'));
                if (!$celdas) {
                    continue;
                }
                $h .= '<table class="rejilla"><tr>';
                foreach ($celdas as $c) {
                    $h .= '<td width="' . round(100 / count($celdas), 2) . '%"><div class="tarjeta">'
                        . ($c['titulo'] !== '' ? '<div class="tit" style="' . ($ctx['estilo_tit'] ?? '') . '">' . e($c['titulo']) . '</div>' : '');
                    if (($c['formato'] ?? 'lista') === 'texto') {
                        // Texto corrido: una línea en blanco separa párrafos; un salto de línea se respeta.
                        $parrafos = array_filter(array_map('trim', preg_split('/\n\s*\n/', (string) ($c['texto'] ?? ''))), fn ($p) => $p !== '');
                        $h .= implode('', array_map(fn ($p) => '<p class="corrido">' . nl2br(e($p)) . '</p>', $parrafos));
                    } elseif ($c['items']) {
                        $h .= '<ul>' . implode('', array_map(fn ($li) => '<li>' . e($li) . '</li>', $c['items'])) . '</ul>';
                    }
                    $h .= ($c['nota'] !== '' ? '<div class="nota">' . nl2br(e($c['nota'])) . '</div>' : '') . '</div></td>';
                }
                $h .= '</tr></table>';
            }
            return $h;
        case 'imagenes':
            $imgs = array_values(array_filter($d['imagenes'] ?? [], fn ($im) => isset($ctx['imagenes'][(int) $im['id']])));
            $cuantas = count($imgs);
            if (!$cuantas) {
                return '';
            }
            $hueco = 8;
            $porFila = match (true) { $cuantas <= 1 => 1, $cuantas === 3 => 3, default => 2 };
            $filas = (int) ceil($cuantas / $porFila);
            $w = ($el['w'] - $hueco * ($porFila - 1)) / $porFila;
            $alto = ($el['h'] - $hueco * ($filas - 1)) / $filas;
            $h .= '<table class="imgs">';
            foreach (array_chunk($imgs, $porFila) as $fila) {
                $h .= '<tr>';
                foreach ($fila as $i => $im) {
                    $ruta = $ctx['imagenes'][(int) $im['id']];
                    $conPie = $im['pie'] !== '';
                    [$iw, $ih] = encajar_imagen($ruta, $w, $alto - ($conPie ? $el['tam'] * 1.6 : 0));
                    $h .= '<td width="' . round($w, 1) . 'pt"' . ($i < count($fila) - 1 ? ' class="sep"' : '') . '><img src="' . imagen_data_uri($ruta) . '" width="' . $iw . 'pt" height="' . $ih . 'pt" alt="">'
                        . ($conPie ? '<div class="pie-img">' . e($im['pie']) . '</div>' : '') . '</td>';
                }
                $h .= '</tr>';
            }
            return $h . '</table>';
        case 'precios':
            $filas = $d['filas'] ?? [];
            if (!$filas) {
                return '';
            }
            $grupo = null;
            $h .= '<table class="precios">';
            foreach ($filas as $f) {
                if (($f['grupo'] ?? '') !== '' && $f['grupo'] !== $grupo) {
                    $grupo = $f['grupo'];
                    $h .= '<tr class="grupo"><td colspan="2" class="principal">' . e($grupo) . '</td></tr>';
                }
                $h .= '<tr><td>' . e($f['concepto']) . '</td><td class="importe">' . ($f['precio'] === null ? '' : e(euros((float) $f['precio'])))
                    . ' <span class="unidad">' . e(UNIDADES_PRECIO[$f['unidad']] ?? '') . '</span></td></tr>';
            }
            $h .= '</table>';
            if (($d['nota'] ?? '') !== '') {
                $h .= '<p class="nota">' . nl2br(e($d['nota'])) . '</p>';
            }
            return $h . '<p class="iva">I.V.A. no incluido.</p>';
        case 'fases':
            $fases = $d['fases'] ?? [];
            if (!$fases) {
                return '';
            }
            $h .= '<table class="linea"><tr>';
            foreach ($fases as $f) {
                $h .= '<td width="' . round(100 / count($fases)) . '%"><div class="raya fondo-principal"></div>'
                    . ($f['fecha'] !== '' ? '<div class="fase-fecha principal">' . e($f['fecha']) . '</div>' : '')
                    . '<div class="fase-nombre" style="' . ($ctx['estilo_tit'] ?? '') . '">' . e($f['nombre']) . '</div>'
                    . ($f['texto'] !== '' ? '<div class="fase-texto">' . nl2br(e($f['texto'])) . '</div>' : '') . '</td>';
            }
            return $h . '</tr></table>';
        case 'clausulas':
            $cols = $d['_cols'] ?? [];
            if (!$cols || !array_filter($cols)) {
                return '<p class="nota">Esta propuesta no tiene cláusulas.</p>';
            }
            // Siempre dos columnas, aunque la segunda vaya vacía (última página), para que el ancho no cambie.
            $cols = array_pad(array_values($cols), 2, []);
            $h .= '<table class="clausulas"><tr>';
            foreach ($cols as $i => $col) {
                $h .= '<td' . ($i === 0 ? ' class="izq"' : '') . '>';
                $ultima = count($col) - 1;
                foreach (array_values($col) as $k => [$num, $texto]) {
                    // La última de la columna sin margen debajo: si no, cuenta como «no cabe» sin verse nada.
                    $h .= '<div class="clausula' . ($k === $ultima ? ' clausula--ultima' : '') . '"><b class="principal">' . $num . '.</b> ' . nl2br(e($texto)) . '</div>';
                }
                $h .= '</td>';
            }
            return $h . '</tr></table>';
    }
    return '';
}

/**
 * HTML de un elemento del diseño en una página. $id: identificador para medir si su contenido cabe
 * (solo los huecos). Devuelve '' si el elemento no tiene nada que dibujar.
 */
function html_elemento(array $el, string $tipo, array $d, array $plantilla, array $ctx, string $id): string
{
    $caja = css_caja($el, $plantilla);
    $interior = '';
    switch ($el['clase']) {
        case 'forma':
            return '<div class="el" style="' . $caja . '"></div>';
        case 'logo':
            $version = $el['version'] ?: (int) ($plantilla['logo'] ?? 1);
            $uri = $ctx['logos'][$version] ?? '';
            if ($uri === '') {
                return '';
            }
            $ruta = $ctx['rutas_logo'][$version] ?? '';
            [$w, $h] = [$el['w'] - 2 * $el['borde'], $el['h'] - 2 * $el['borde']];
            return '<div class="el" style="' . $caja . '">' . html_imagen_caja($ruta, $uri, $w, $h, 'contener', $el['alinear'], $el['vertical'] === 'top' ? 'top' : $el['vertical']) . '</div>';
        case 'imagen':
            $ruta = $ctx['imagenes_plantilla'][$el['imagen']] ?? '';
            if ($ruta === '') {
                return '';
            }
            [$w, $h] = [$el['w'] - 2 * $el['borde'], $el['h'] - 2 * $el['borde']];
            return '<div class="el" style="' . $caja . '">' . html_imagen_caja($ruta, imagen_data_uri_cache($ruta), $w, $h, $el['ajuste'], $el['alinear'], $el['vertical']) . '</div>';
        case 'texto':
            $interior = parrafos($el['texto']);
            $id = '';
            break;
        case 'hueco':
            if (isset(HUECOS_IMAGEN[$el['campo']])) {
                // La 1.ª, 2.ª... imagen subida a esta página de la propuesta.
                $im = array_values($d['imagenes'] ?? [])[(int) substr($el['campo'], 6) - 1] ?? null;
                $ruta = $im ? ($ctx['imagenes'][(int) $im['id']] ?? '') : '';
                if ($ruta === '') {
                    return '';
                }
                [$w, $h] = [$el['w'] - 2 * $el['borde'], $el['h'] - 2 * $el['borde']];
                return '<div class="el" style="' . $caja . '">' . html_imagen_caja($ruta, imagen_data_uri_cache($ruta), $w, $h, $el['ajuste'], $el['alinear'], $el['vertical']) . '</div>';
            }
            $interior = in_array($el['campo'], HUECOS_COMPLEJOS, true)
                ? contenido_hueco($el['campo'], $d, $el, $ctx + ['estilo_tit' => css_titulos($el, $plantilla)])
                : texto_hueco($el['campo'], $d, $tipo, $ctx);
            if ($interior !== '' && $el['prefijo'] !== '' && !in_array($el['campo'], HUECOS_COMPLEJOS, true)) {
                $interior = e($el['prefijo']) . $interior;
            }
            break;
    }
    if ($interior === '') {
        return '';
    }
    $dentro = '<div class="in"' . ($id !== '' ? ' id="' . $id . '"' : '') . ' style="' . css_texto($el, $plantilla, $ctx['familias']) . '">' . $interior . '</div>';
    if ($el['vertical'] !== 'top') {
        $alto = max(1, $el['h'] - 2 * $el['borde']);
        $dentro = '<table class="vt" style="height:' . $alto . 'pt"><tr><td style="vertical-align:' . $el['vertical'] . ';height:' . $alto . 'pt">' . $dentro . '</td></tr></table>';
    }
    return '<div class="el" style="' . $caja . '">' . $dentro . '</div>';
}

/**
 * Cuando un hueco se queda vacío (por ejemplo, una página sin título), lo que está justo debajo sube
 * a ocupar su sitio y se estira hasta donde acababa, para que no quede un hueco en blanco.
 * Solo se mueven huecos y textos que empiezan como mucho HUECO_PEGADO pt por debajo y se solapan en
 * horizontal; las formas, imágenes, logos y lo que está más lejos (pie, número de página) no se tocan.
 * $vacios: índices de los elementos que no dibujan nada. Devuelve los elementos con las nuevas medidas.
 */
const HUECO_PEGADO = 40;

function reajustar_huecos_vacios(array $elementos, array $vacios): array
{
    $vacios = array_flip($vacios);
    $orden = array_keys($elementos);
    usort($orden, fn ($a, $b) => [$elementos[$a]['y'], $a] <=> [$elementos[$b]['y'], $b]);
    foreach ($orden as $i) {
        $e = $elementos[$i];
        if (!isset($vacios[$i]) || $e['clase'] !== 'hueco') {
            continue;
        }
        $abajo = $e['y'] + $e['h'];
        $debajo = [];
        foreach ($elementos as $j => $c) {
            if ($j === $i || !in_array($c['clase'], ['hueco', 'texto'], true)) {
                continue;
            }
            $solapa = $c['x'] < $e['x'] + $e['w'] && $c['x'] + $c['w'] > $e['x'];
            if ($solapa && $c['y'] >= $abajo - 2 && $c['y'] - $abajo <= HUECO_PEGADO) {
                $debajo[$j] = $c['y'];
            }
        }
        if (!$debajo) {
            continue;
        }
        $arriba = min($debajo);
        foreach ($debajo as $j => $y) {
            if ($y - $arriba <= 2) {
                $sube = $y - $e['y'];
                $elementos[$j]['y'] = $e['y'];
                $elementos[$j]['h'] += $sube;
            }
        }
    }
    return $elementos;
}

/** imagen_data_uri con memoria: una imagen fija sale en muchas páginas. */
function imagen_data_uri_cache(string $ruta): string
{
    static $cache = [];
    return $cache[$ruta] ??= imagen_data_uri($ruta);
}

/** Fondo de una página: [color, ruta de la imagen o '']. */
function fondo_pagina(array $diseno, array $plantilla, array $ctx): array
{
    $color = color_diseno($diseno['fondo']['color'], $plantilla) ?: '#FFFFFF';
    $img = $diseno['fondo']['imagen'];
    $ruta = '';
    if ($img === 'general' && !empty($plantilla['imagen_fondo'])) {
        $ruta = ruta_imagen_plantilla($plantilla['imagen_fondo']);
    } elseif ($img !== '' && $img !== 'general') {
        $ruta = $ctx['imagenes_plantilla'][(int) $img] ?? '';
    }
    return [$color, is_file($ruta) ? $ruta : ''];
}

/**
 * Lista de huecos que no caben a partir de lo medido al hacer el PDF.
 * $huecos: id => [indice de página, id de la página, nombre del hueco, alto disponible]; $medidas: id => alto del contenido.
 * Devuelve [indice de página => ['id' => id de la página, 'huecos' => [nombres]]].
 */
function huecos_que_no_caben(array $huecos, array $medidas): array
{
    $fuera = [];
    foreach ($huecos as $id => [$indice, $paginaId, $nombre, $alto]) {
        if (isset($medidas[$id]) && $medidas[$id] > $alto + TOLERANCIA_CABE) {
            $fuera[$indice] ??= ['id' => $paginaId, 'huecos' => []];
            $fuera[$indice]['huecos'][] = $nombre;
        }
    }
    return $fuera;
}

/** Cambia los ids de imagen de un diseño según $mapa (viejo => nuevo); los que no están se quitan. */
function cambiar_imagenes_diseno(array $d, array $mapa): array
{
    $img = (string) ($d['fondo']['imagen'] ?? '');
    if ($img !== '' && $img !== 'general') {
        $d['fondo']['imagen'] = isset($mapa[(int) $img]) ? (string) $mapa[(int) $img] : '';
    }
    $elementos = [];
    foreach ($d['elementos'] ?? [] as $e) {
        if (($e['clase'] ?? '') === 'imagen') {
            if (!isset($mapa[(int) ($e['imagen'] ?? 0)])) {
                continue;
            }
            $e['imagen'] = $mapa[(int) $e['imagen']];
        }
        $elementos[] = $e;
    }
    $d['elementos'] = $elementos;
    return $d;
}
