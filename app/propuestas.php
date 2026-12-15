<?php
declare(strict_types=1);

/* Propuestas: tipos de página, lectura de sus formularios y HTML del PDF 16:9. */

const TIPOS_PAGINA = [
    'portada' => ['Portada', 'Título, cliente y fecha'],
    'servicios' => ['Servicios', '«¿En qué podemos ayudarte?» y la lista de servicios'],
    'separador' => ['Separador', 'Título de sección'],
    'texto' => ['Texto libre', 'Un título y texto'],
    'columnas' => ['Tabla de columnas', 'Hasta 3 filas de 1 a 3 columnas, cada una con título, lista y nota'],
    'imagenes' => ['Imágenes', 'De 1 a 4 imágenes con pie'],
    'precios' => ['Precios', 'Grupos y conceptos con unidad'],
    'linea_tiempo' => ['Línea de tiempo', 'Fases y fechas'],
    'condiciones' => ['Condiciones', 'Los Términos y condiciones'],
    'cierre' => ['Cierre con contacto', 'Datos de contacto del perfil'],
];

const UNIDADES_PRECIO = [
    'unico' => 'pago único',
    'mes' => '/mes',
    'anual' => '/año',
    'ud' => '/ud',
    '100ud' => '/100 ud',
    'evento' => '/evento',
    'primer_anio' => '1.er año',
];

const TITULO_SERVICIOS = '¿En qué podemos ayudarte?';
const MAX_COLUMNAS = 3;
const MAX_FILAS_TABLA = 3;
const CELDA_VACIA = ['titulo' => '', 'formato' => 'lista', 'items' => [], 'texto' => '', 'nota' => ''];
/** Cómo se escribe el contenido de una columna. */
const FORMATOS_CELDA = ['lista' => 'Lista de puntos', 'texto' => 'Texto corrido'];
const MAX_IMAGENES_PAGINA = 4;
const MAX_ITEMS_SERVICIOS = 20;
const MAX_FILAS_PRECIOS = 60;
const MAX_FASES = 15;

/**
 * Lista de filas con botón «Añadir…»: las que hay (o una vacía) y una plantilla para las nuevas.
 * $fila($indice, $datos) devuelve el <li> de una fila; las nuevas usan el índice «__N__».
 */
function filas_ampliables(callable $fila, array $filas, array $vacia, string $textoBoton, int $max): string
{
    $filas = $filas ?: [$vacia];
    $html = '<div class="filas-ampliables" data-filas data-max="' . $max . '" data-siguiente="' . count($filas) . '">'
        . '<ol class="filas-pagina" data-filas-lista>';
    foreach (array_values($filas) as $i => $f) {
        $html .= $fila($i, array_merge($vacia, $f));
    }
    $html .= '</ol><template data-fila-plantilla>' . $fila('__N__', $vacia) . '</template>'
        . '<p class="acciones"><button class="boton boton--borde" type="button" data-anadir-fila>' . icono('mas') . '<span>' . e($textoBoton) . '</span></button>'
        . ' <small class="ayuda" data-filas-limite hidden>Máximo ' . $max . '.</small></p></div>';
    return $html;
}

/** Contenido inicial de una página nueva. */
function datos_pagina_nueva(string $tipo, array $propuesta = []): array
{
    return match ($tipo) {
        'portada' => ['titulo' => 'Propuesta', 'subtitulo' => ''],
        'servicios' => ['items' => []],
        'separador' => ['numero' => '', 'titulo' => '', 'subtitulo' => ''],
        'texto' => ['titulo' => '', 'texto' => ''],
        'columnas' => ['titulo' => '', 'tabla' => [[CELDA_VACIA]]],
        'imagenes' => ['titulo' => '', 'imagenes' => []],
        'precios' => ['titulo' => 'Inversión', 'filas' => [], 'nota' => ''],
        'linea_tiempo' => ['titulo' => 'Cómo trabajaremos', 'fases' => []],
        'condiciones' => ['titulo' => 'Términos y condiciones'],
        'cierre' => ['titulo' => 'Gracias', 'texto' => ''],
        default => [],
    };
}

function datos_pagina(array $pagina): array
{
    $crudo = json_decode((string) $pagina['datos'], true);
    $crudo = is_array($crudo) ? $crudo : [];
    $d = array_merge(datos_pagina_nueva($pagina['tipo']), $crudo);
    if ($pagina['tipo'] === 'columnas') {
        $d['tabla'] = isset($crudo['tabla']) || isset($crudo['columnas']) ? tabla_columnas($crudo) : $d['tabla'];
        unset($d['columnas']);
    }
    return $d;
}

/**
 * Filas de la página «Tabla de columnas»: hasta 3 filas de 1 a 3 casillas (título, lista y nota).
 * Las páginas de antes (una sola fila en `columnas`) se leen como una tabla de una fila.
 */
function tabla_columnas(array $d): array
{
    $filas = isset($d['tabla']) && is_array($d['tabla']) ? $d['tabla'] : [(array) ($d['columnas'] ?? [])];
    $tabla = [];
    foreach (array_slice($filas, 0, MAX_FILAS_TABLA) as $fila) {
        $celdas = [];
        foreach (array_slice(array_values((array) $fila), 0, MAX_COLUMNAS) as $c) {
            $c = (array) $c;
            $formato = ($c['formato'] ?? '') === 'texto' ? 'texto' : 'lista';
            $celdas[] = ['titulo' => (string) ($c['titulo'] ?? ''), 'formato' => $formato,
                'items' => $formato === 'lista' ? array_values(array_map('strval', (array) ($c['items'] ?? []))) : [],
                'texto' => $formato === 'texto' ? (string) ($c['texto'] ?? '') : '', 'nota' => (string) ($c['nota'] ?? '')];
        }
        $tabla[] = $celdas ?: [CELDA_VACIA];
    }
    return $tabla ?: [[CELDA_VACIA]];
}

function celda_con_texto(array $c): bool
{
    return $c['titulo'] !== '' || $c['items'] || ($c['texto'] ?? '') !== '' || $c['nota'] !== '';
}

/** Texto de un campo del POST, recortado. */
function texto_post(array $origen, string $k, int $max = 2000): string
{
    return mb_substr(trim(str_replace("\r", '', (string) ($origen[$k] ?? ''))), 0, $max);
}

/** Líneas de un textarea como lista (sin vacías). */
function lista_de_texto(string $texto, int $max = 30): array
{
    return array_slice(array_values(array_filter(array_map('trim', explode("\n", $texto)), fn ($l) => $l !== '')), 0, $max);
}

/**
 * Texto con formato de un formulario: si llega del editor ($clave_html), se limpia y se guarda
 * también sin formato; si no (sin JavaScript), solo el texto del cuadro.
 */
function texto_rico_de_post(array $post, string $clave, int $max): array
{
    if (isset($post[$clave . '_html'])) {
        $html = html_texto_rico((string) $post[$clave . '_html'], $max * 2);
        return [$clave => mb_substr(texto_plano_de_html($html), 0, $max), $clave . '_html' => $html];
    }
    return [$clave => texto_post($post, $clave, $max), $clave . '_html' => ''];
}

/**
 * Lee el formulario de una página. $imagenesValidas: ids de imágenes de la propuesta.
 * Cualquier página puede llevar imágenes (salen donde su diseño tenga «Imagen 1», «Imagen 2»...).
 */
function datos_pagina_de_post(string $tipo, array $post, array $imagenesValidas, array $serviciosValidos): array
{
    $datos = datos_pagina_de_post_tipo($tipo, $post, $imagenesValidas, $serviciosValidos);
    if ($tipo !== 'imagenes') {
        $datos['imagenes'] = imagenes_de_post($post, $imagenesValidas);
    }
    return $datos;
}

/** Imágenes de la página que siguen (las marcadas para quitar no), con su pie. */
function imagenes_de_post(array $post, array $imagenesValidas): array
{
    $imgs = [];
    foreach ((array) ($post['imagenes'] ?? []) as $f) {
        $f = (array) $f;
        $id = (int) ($f['id'] ?? 0);
        if (in_array($id, $imagenesValidas, true) && empty($f['quitar'])) {
            $imgs[] = ['id' => $id, 'pie' => texto_post($f, 'pie', 300)];
        }
    }
    return array_slice($imgs, 0, MAX_IMAGENES_PAGINA);
}

/** Contenido propio de cada tipo de página. */
function datos_pagina_de_post_tipo(string $tipo, array $post, array $imagenesValidas, array $serviciosValidos): array
{
    $t = fn (string $k, int $max = 2000) => texto_post($post, $k, $max);
    switch ($tipo) {
        case 'portada':
            return ['titulo' => $t('titulo', 190), 'subtitulo' => $t('subtitulo', 300)];
        case 'separador':
            return ['numero' => $t('numero', 10), 'titulo' => $t('titulo', 190), 'subtitulo' => $t('subtitulo', 300)];
        case 'texto':
            return ['titulo' => $t('titulo', 190)] + texto_rico_de_post($post, 'texto', 6000);
        case 'condiciones':
            return ['titulo' => $t('titulo', 190) ?: 'Términos y condiciones'];
        case 'cierre':
            return ['titulo' => $t('titulo', 190)] + texto_rico_de_post($post, 'texto', 1500);
        case 'servicios':
            $items = [];
            foreach ((array) ($post['items'] ?? []) as $f) {
                $sid = (int) ($f['servicio_id'] ?? 0);
                $nombre = texto_post((array) $f, 'nombre', 190);
                if ($nombre === '' && $sid && isset($serviciosValidos[$sid])) {
                    $nombre = $serviciosValidos[$sid];
                }
                if ($nombre === '') {
                    continue;
                }
                $items[] = ['servicio_id' => isset($serviciosValidos[$sid]) ? $sid : null, 'nombre' => $nombre, 'texto' => texto_post((array) $f, 'texto', 600)];
            }
            return ['items' => array_slice($items, 0, MAX_ITEMS_SERVICIOS)];
        case 'columnas':
            // Número de filas elegido (1 a 3); las filas de más que vengan en el formulario no se guardan.
            $nFilas = max(1, min(MAX_FILAS_TABLA, (int) ($post['n_filas'] ?? 1)));
            $tabla = [];
            foreach (array_slice(array_values((array) ($post['tabla'] ?? [])), 0, $nFilas) as $fila) {
                $celdas = [];
                foreach (array_slice(array_values((array) $fila), 0, MAX_COLUMNAS) as $c) {
                    $c = (array) $c;
                    // Un solo cuadro de texto: con «Lista de puntos» cada línea es un punto; con «Texto corrido» se guarda tal cual.
                    $formato = ($c['formato'] ?? '') === 'texto' ? 'texto' : 'lista';
                    $contenido = texto_post($c, 'items', 3000);
                    $celda = ['titulo' => texto_post($c, 'titulo', 190), 'formato' => $formato,
                        'items' => $formato === 'lista' ? lista_de_texto($contenido) : [],
                        'texto' => $formato === 'texto' ? $contenido : '', 'nota' => texto_post($c, 'nota', 600)];
                    if (celda_con_texto($celda)) {
                        $celdas[] = $celda;
                    }
                }
                $tabla[] = $celdas ?: [CELDA_VACIA];
            }
            return ['titulo' => $t('titulo', 190), 'tabla' => $tabla ?: [[CELDA_VACIA]]];
        case 'imagenes':
            return ['titulo' => $t('titulo', 190), 'imagenes' => imagenes_de_post($post, $imagenesValidas)];
        case 'precios':
            $filas = [];
            $grupo = '';
            foreach ((array) ($post['filas'] ?? []) as $f) {
                $f = (array) $f;
                $concepto = texto_post($f, 'concepto', 300);
                if ($concepto === '') {
                    continue;
                }
                // Si se deja el grupo vacío, sigue en el de la fila anterior.
                $grupo = texto_post($f, 'grupo', 120) ?: $grupo;
                $sid = (int) ($f['servicio_id'] ?? 0);
                $unidad = (string) ($f['unidad'] ?? 'unico');
                $filas[] = [
                    'grupo' => $grupo, 'concepto' => $concepto, 'precio' => leer_numero((string) ($f['precio'] ?? '')),
                    'unidad' => isset(UNIDADES_PRECIO[$unidad]) ? $unidad : 'unico',
                    'servicio_id' => isset($serviciosValidos[$sid]) ? $sid : null,
                ];
            }
            return ['titulo' => $t('titulo', 190), 'filas' => array_slice($filas, 0, MAX_FILAS_PRECIOS), 'nota' => $t('nota', 600)];
        case 'linea_tiempo':
            $fases = [];
            foreach ((array) ($post['fases'] ?? []) as $f) {
                $f = (array) $f;
                $nombre = texto_post($f, 'nombre', 120);
                if ($nombre !== '') {
                    $fases[] = ['nombre' => $nombre, 'fecha' => texto_post($f, 'fecha', 60), 'texto' => texto_post($f, 'texto', 300)];
                }
            }
            return ['titulo' => $t('titulo', 190), 'fases' => array_slice($fases, 0, MAX_FASES)];
    }
    return [];
}

/** Nombre libre para la propuesta: Cliente-AAAAMMDD, y -2, -3... si ya existe. */
function nombre_propuesta(string $cliente, string $fecha, ?int $excepto = null): string
{
    $base = preg_replace('/[^\p{L}\p{N}]+/u', '', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $cliente) ?: $cliente) ?: 'Cliente';
    $base = mb_substr($base, 0, 150) . '-' . str_replace('-', '', $fecha);
    $nombre = $base;
    for ($i = 2; valor('SELECT id FROM propuestas WHERE nombre = ? AND id <> ?', [$nombre, $excepto ?? 0]); $i++) {
        $nombre = $base . '-' . $i;
    }
    return $nombre;
}

function ruta_imagen_propuesta(int $propuestaId, string $archivo): string
{
    return carpeta_archivos('propuestas/' . $propuestaId) . '/' . basename($archivo);
}

/** Tamaño para que una imagen quepa en una caja (ancho × alto, en pt) sin deformarse. */
function encajar_imagen(string $ruta, float $ancho, float $alto): array
{
    $tam = @getimagesize($ruta);
    if (!$tam || !$tam[0] || !$tam[1]) {
        return [$ancho, $alto];
    }
    $escala = min($ancho / $tam[0], $alto / $tam[1]);
    return [round($tam[0] * $escala, 1), round($tam[1] * $escala, 1)];
}

/**
 * Reparte las cláusulas midiendo de verdad con Dompdf cuánto ocupa cada una en el hueco del diseño
 * (con su tipografía, tamaño e interlineado): llena la columna de la izquierda, luego la de la derecha
 * y, si no caben, sigue en otra página. Devuelve lo mismo que columnas_condiciones().
 * Si no se puede medir, usa la estimación por caracteres.
 */
function partir_condiciones(array $textos, array $hueco, array $plantilla, array $diseno): array
{
    if (!$textos) {
        return [];
    }
    [$familias, $cssFuentes] = familias_diseno($plantilla, [$diseno]);
    $tam = (float) $hueco['tam'];
    $ancho = max(40, ($hueco['w'] - 2 * $hueco['borde']) / 2 - 2.7 * $tam);
    $alto = max(1, $hueco['h'] - 2 * $hueco['borde']);
    $html = '<!doctype html><html><head><meta charset="utf-8"><style>@page{margin:0}body{margin:0}' . $cssFuentes
        . '.clausula{margin:0;page-break-inside:avoid}</style></head><body><div style="' . css_texto($hueco, $plantilla, $familias) . '">';
    foreach ($textos as $i => $t) {
        $html .= '<div id="mc' . $i . '" class="clausula" style="width:' . round($ancho, 2) . 'pt"><b>' . ($i + 1) . '.</b> ' . nl2br(e($t)) . '</div>';
    }
    try {
        [, $medidas] = pdf_y_medidas($html . '</div></body></html>', '16:9');
    } catch (\Throwable) {
        return columnas_condiciones($textos, caracteres_por_columna($hueco));
    }
    $separacion = 0.85 * $tam;
    $cols = [[]];
    $usado = 0.0;
    foreach ($textos as $i => $t) {
        $h = (float) ($medidas['mc' . $i] ?? 0);
        if ($h <= 0) {
            return columnas_condiciones($textos, caracteres_por_columna($hueco));
        }
        $necesita = ($usado > 0 ? $separacion : 0) + $h;
        if ($usado > 0 && $usado + $necesita > $alto + TOLERANCIA_CABE) {
            $cols[] = [];
            $usado = 0.0;
            $necesita = $h;
        }
        $cols[count($cols) - 1][] = [$i + 1, $t];
        $usado += $necesita;
    }
    return array_chunk($cols, 2);
}

/** Reparte las cláusulas en columnas de unos 1.300 caracteres (dos por página). Estimación de reserva. */
function columnas_condiciones(array $textos, int $maxCaracteres = 1300): array
{
    $cols = [[]];
    $usados = 0;
    foreach ($textos as $i => $t) {
        $largo = mb_strlen($t) + 60;
        if ($usados > 0 && $usados + $largo > $maxCaracteres) {
            $cols[] = [];
            $usados = 0;
        }
        $cols[count($cols) - 1][] = [$i + 1, $t];
        $usados += $largo;
    }
    return array_chunk($cols, 2);
}

/**
 * HTML de la propuesta para Dompdf. $propuesta trae nombre, fecha y el cliente;
 * $paginas: filas con tipo y datos (JSON o array); $condiciones: filas con «texto».
 */
function html_propuesta(array $propuesta, array $paginas, array $plantilla, array $condiciones, ?int $soloPagina = null): string
{
    return documento_propuesta($propuesta, $paginas, $plantilla, $condiciones, $soloPagina)['html'];
}

/**
 * Como html_propuesta(), pero devuelve también los huecos que se pueden medir:
 * ['html' => ..., 'huecos' => [id => [índice de página, id de la página, nombre del hueco, alto disponible]]].
 */
function documento_propuesta(array $propuesta, array $paginas, array $plantilla, array $condiciones, ?int $soloPagina = null): array
{
    $cliente = $propuesta['cliente'] ?? (fila('SELECT * FROM clientes WHERE id = ?', [$propuesta['cliente_id']]) ?? []);
    $plantillaId = isset($plantilla['id']) ? (int) $plantilla['id'] : null;
    $imagenes = [];
    if (!empty($propuesta['id'])) {
        foreach (filas('SELECT * FROM propuesta_imagenes WHERE propuesta_id = ?', [$propuesta['id']]) as $im) {
            $imagenes[(int) $im['id']] = ruta_imagen_propuesta((int) $propuesta['id'], $im['archivo']);
        }
    }
    $textos = array_column($condiciones, 'texto');
    // Lista de páginas a dibujar; las condiciones pueden ocupar varias.
    $lista = [];
    foreach ($paginas as $pg) {
        if ($soloPagina !== null && (int) ($pg['id'] ?? 0) !== $soloPagina) {
            continue;
        }
        $d = is_array($pg['datos'] ?? null) ? array_merge(datos_pagina_nueva($pg['tipo']), $pg['datos']) : datos_pagina($pg);
        $diseno = diseno_pagina($plantilla, $pg['tipo'], (int) ($d['diseno'] ?? 1));
        $base = ['tipo' => $pg['tipo'], 'id' => (int) ($pg['id'] ?? 0), 'diseno' => $diseno];
        if ($pg['tipo'] === 'condiciones') {
            $hueco = null;
            foreach ($diseno['elementos'] as $e) {
                if ($e['clase'] === 'hueco' && $e['campo'] === 'clausulas') {
                    $hueco = $e;
                }
            }
            $trozos = $hueco ? (partir_condiciones($textos, $hueco, $plantilla, $diseno) ?: [[[]]]) : [[[]]];
            foreach ($trozos as $i => $cols) {
                $lista[] = $base + ['d' => $d + ['_cols' => $cols, '_sigue' => $i > 0]];
            }
        } else {
            $lista[] = $base + ['d' => $d];
        }
    }
    [$familias, $cssFuentes] = familias_diseno($plantilla, array_column($lista, 'diseno'));
    $perfil = perfil_doc();
    $logos = $rutasLogo = [];
    foreach ([1, 2] as $v) {
        $nombre = valor('SELECT logo' . $v . ' FROM perfil_empresa WHERE id = 1');
        $rutasLogo[$v] = $nombre ? carpeta_archivos('perfil') . '/' . basename((string) $nombre) : '';
        $logos[$v] = imagen_data_uri($rutasLogo[$v]);
    }
    $ctx = [
        'cliente' => ($cliente['nombre_comercial'] ?? '') ?: ($cliente['razon_social'] ?? ''),
        'empresa' => $perfil['nombre_comercial'] ?? '',
        'fecha' => fecha_larga(new DateTimeImmutable($propuesta['fecha'])) . ' de ' . substr($propuesta['fecha'], 0, 4),
        'perfil' => $perfil,
        'imagenes' => $imagenes,
        'imagenes_plantilla' => rutas_imagenes_plantilla($plantillaId),
        'logos' => $logos,
        'rutas_logo' => $rutasLogo,
        'familias' => $familias,
        'total' => count($lista),
    ];
    // Cada página: fondo y elementos ya en HTML. Los huecos llevan un id para medir si su contenido cabe.
    $huecos = [];
    $hojas = [];
    foreach ($lista as $i => $pg) {
        $ctx['num'] = $i + 1;
        [$color, $rutaFondo] = fondo_pagina($pg['diseno'], $plantilla, $ctx);
        $partes = [];
        if ($rutaFondo !== '') {
            $partes[] = '<div class="el" style="left:0;top:0;width:' . LIENZO_ANCHO . 'pt;height:' . LIENZO_ALTO . 'pt">'
                . html_imagen_caja($rutaFondo, imagen_data_uri_cache($rutaFondo), LIENZO_ANCHO, LIENZO_ALTO, 'cubrir') . '</div>';
        }
        $nombres = huecos_de_tipo($pg['tipo']);
        // Primero se mira qué huecos se quedan vacíos; lo que tienen justo debajo sube a ocupar su sitio.
        $elementos = $pg['diseno']['elementos'];
        $trozos = [];
        foreach ($elementos as $j => $el) {
            $trozos[$j] = html_elemento($el, $pg['tipo'], $pg['d'], $plantilla, $ctx, $el['clase'] === 'hueco' ? 'm' . $i . '-' . $j : '');
        }
        $vacios = array_keys(array_filter($trozos, fn ($t) => $t === ''));
        $reajustados = $vacios ? reajustar_huecos_vacios($elementos, $vacios) : $elementos;
        foreach ($reajustados as $j => $el) {
            $id = $el['clase'] === 'hueco' ? 'm' . $i . '-' . $j : '';
            $trozo = $el === $elementos[$j] ? $trozos[$j] : html_elemento($el, $pg['tipo'], $pg['d'], $plantilla, $ctx, $id);
            if ($trozo !== '' && $id !== '') {
                $huecos[$id] = [$i, $pg['id'], $nombres[$el['campo']] ?? $el['campo'], max(1, $el['h'] - 2 * $el['borde'])];
            }
            $partes[] = $trozo;
        }
        $hojas[] = ['color' => $color, 'html' => implode("\n", array_filter($partes))];
    }
    $html = capturar_vista('pdf/propuesta', [
        'propuesta' => $propuesta,
        'hojas' => $hojas,
        'css' => css_documento($plantilla) . $cssFuentes
            . '.precios .grupo td{border-bottom-color:' . (color_diseno('principal', $plantilla) ?: '#000000') . ';}',
    ]);
    return ['html' => $html, 'huecos' => $huecos];
}

/* ---------- Ejemplo para ver una plantilla ---------- */

function propuesta_de_ejemplo(?int $plantillaId): array
{
    return ['id' => 0, 'nombre' => 'ClienteDeEjemplo-' . date('Ymd'), 'fecha' => date('Y-m-d'), 'cliente_id' => 0,
        'cliente' => ['nombre_comercial' => 'Cliente de ejemplo', 'razon_social' => '', 'nif' => '', 'direccion' => '']];
}

function paginas_de_ejemplo(): array
{
    return array_map(fn ($t) => ['tipo' => $t, 'datos' => datos_ejemplo($t)], ['portada', 'servicios', 'precios', 'condiciones', 'cierre']);
}

/** Contenido de ejemplo de cada tipo de página, para ver cómo queda un diseño. */
function datos_ejemplo(string $tipo): array
{
    return match ($tipo) {
        'portada' => ['titulo' => 'Propuesta de identidad y web', 'subtitulo' => 'Una marca clara y una web que se entiende a la primera'],
        'servicios' => ['items' => [
            ['nombre' => 'Identidad', 'texto' => 'Logotipo, colores y tipografías.'],
            ['nombre' => 'Web', 'texto' => 'Diseño y desarrollo de la web.'],
            ['nombre' => 'Fotografía', 'texto' => 'Sesión de producto y equipo.'],
        ]],
        'separador' => ['numero' => '01', 'titulo' => 'Nuestra propuesta', 'subtitulo' => 'Qué haremos y cómo'],
        'texto' => ['titulo' => 'Lo que nos habéis contado', 'texto' => "Queréis una imagen que se reconozca y una web que traiga clientes.\n\nProponemos empezar por la identidad y, con ella aprobada, diseñar la web."],
        'columnas' => ['titulo' => 'Elige la opción', 'tabla' => [[
            ['titulo' => 'Básica', 'items' => ['Logotipo', 'Paleta de colores'], 'nota' => 'Dos rondas de cambios.'],
            ['titulo' => 'Completa', 'items' => ['Logotipo', 'Paleta de colores', 'Manual de marca'], 'nota' => 'Tres rondas de cambios.'],
        ]]],
        'imagenes' => ['titulo' => 'Trabajos parecidos', 'imagenes' => []],
        'precios' => ['titulo' => 'Inversión', 'nota' => '', 'filas' => [
            ['grupo' => 'Diseño', 'concepto' => 'Logotipo', 'precio' => 600, 'unidad' => 'unico'],
            ['grupo' => 'Diseño', 'concepto' => 'Web corporativa', 'precio' => 1500, 'unidad' => 'unico'],
            ['grupo' => 'Mantenimiento', 'concepto' => 'Mantenimiento de la web', 'precio' => 45, 'unidad' => 'mes'],
        ]],
        'linea_tiempo' => ['titulo' => 'Cómo trabajaremos', 'fases' => [
            ['nombre' => 'Arranque', 'fecha' => 'Semana 1', 'texto' => 'Reunión y briefing.'],
            ['nombre' => 'Diseño', 'fecha' => 'Semanas 2-3', 'texto' => 'Propuestas y cambios.'],
            ['nombre' => 'Entrega', 'fecha' => 'Semana 4', 'texto' => 'Archivos finales.'],
        ]],
        'condiciones' => ['titulo' => 'Términos y condiciones'],
        'cierre' => ['titulo' => 'Gracias', 'texto' => 'Cualquier duda, aquí estamos.'],
        default => [],
    };
}
