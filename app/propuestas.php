<?php
declare(strict_types=1);

/* Propuestas: tipos de página, lectura de sus formularios y HTML del PDF 16:9. */

const TIPOS_PAGINA = [
    'portada' => ['Portada', 'Título, cliente y fecha'],
    'servicios' => ['Servicios', '«¿En qué podemos ayudarte?» y la lista de servicios'],
    'separador' => ['Separador', 'Título de sección'],
    'texto' => ['Texto libre', 'Un título y texto'],
    'columnas' => ['Opciones en columnas', 'De 1 a 3 columnas, cada una con lista y nota'],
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
const MAX_IMAGENES_PAGINA = 4;
const FILAS_EN_BLANCO = 3;

/** Contenido inicial de una página nueva. */
function datos_pagina_nueva(string $tipo, array $propuesta = []): array
{
    return match ($tipo) {
        'portada' => ['titulo' => 'Propuesta', 'subtitulo' => ''],
        'servicios' => ['items' => []],
        'separador' => ['numero' => '', 'titulo' => '', 'subtitulo' => ''],
        'texto' => ['titulo' => '', 'texto' => ''],
        'columnas' => ['titulo' => '', 'columnas' => [['titulo' => '', 'items' => [], 'nota' => '']]],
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
    $d = json_decode((string) $pagina['datos'], true);
    return array_merge(datos_pagina_nueva($pagina['tipo']), is_array($d) ? $d : []);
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

/** Lee el formulario de una página según su tipo. $imagenesValidas: ids de imágenes de la propuesta. */
function datos_pagina_de_post(string $tipo, array $post, array $imagenesValidas, array $serviciosValidos): array
{
    $t = fn (string $k, int $max = 2000) => texto_post($post, $k, $max);
    switch ($tipo) {
        case 'portada':
            return ['titulo' => $t('titulo', 190), 'subtitulo' => $t('subtitulo', 300)];
        case 'separador':
            return ['numero' => $t('numero', 10), 'titulo' => $t('titulo', 190), 'subtitulo' => $t('subtitulo', 300)];
        case 'texto':
            return ['titulo' => $t('titulo', 190), 'texto' => $t('texto', 6000)];
        case 'condiciones':
            return ['titulo' => $t('titulo', 190) ?: 'Términos y condiciones'];
        case 'cierre':
            return ['titulo' => $t('titulo', 190), 'texto' => $t('texto', 1500)];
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
            return ['items' => array_slice($items, 0, 9)];
        case 'columnas':
            $cols = [];
            foreach (array_slice((array) ($post['columnas'] ?? []), 0, MAX_COLUMNAS) as $c) {
                $c = (array) $c;
                $col = ['titulo' => texto_post($c, 'titulo', 190), 'items' => lista_de_texto(texto_post($c, 'items', 3000)), 'nota' => texto_post($c, 'nota', 600)];
                if ($col['titulo'] !== '' || $col['items'] || $col['nota'] !== '') {
                    $cols[] = $col;
                }
            }
            return ['titulo' => $t('titulo', 190), 'columnas' => $cols ?: [['titulo' => '', 'items' => [], 'nota' => '']]];
        case 'imagenes':
            $imgs = [];
            foreach ((array) ($post['imagenes'] ?? []) as $f) {
                $id = (int) ($f['id'] ?? 0);
                if (in_array($id, $imagenesValidas, true) && empty($f['quitar'])) {
                    $imgs[] = ['id' => $id, 'pie' => texto_post((array) $f, 'pie', 300)];
                }
            }
            return ['titulo' => $t('titulo', 190), 'imagenes' => array_slice($imgs, 0, MAX_IMAGENES_PAGINA)];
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
            return ['titulo' => $t('titulo', 190), 'filas' => array_slice($filas, 0, 40), 'nota' => $t('nota', 600)];
        case 'linea_tiempo':
            $fases = [];
            foreach ((array) ($post['fases'] ?? []) as $f) {
                $f = (array) $f;
                $nombre = texto_post($f, 'nombre', 120);
                if ($nombre !== '') {
                    $fases[] = ['nombre' => $nombre, 'fecha' => texto_post($f, 'fecha', 60), 'texto' => texto_post($f, 'texto', 300)];
                }
            }
            return ['titulo' => $t('titulo', 190), 'fases' => array_slice($fases, 0, 8)];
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

/** Reparte las cláusulas en columnas de unos 1.300 caracteres (dos por página). */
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
    $cliente = $propuesta['cliente'] ?? (fila('SELECT * FROM clientes WHERE id = ?', [$propuesta['cliente_id']]) ?? []);
    $fondo = '';
    if (!empty($plantilla['imagen_fondo'])) {
        $fondo = imagen_data_uri(carpeta_archivos('plantillas') . '/' . basename($plantilla['imagen_fondo']));
    }
    $imagenes = [];
    if (!empty($propuesta['id'])) {
        foreach (filas('SELECT * FROM propuesta_imagenes WHERE propuesta_id = ?', [$propuesta['id']]) as $im) {
            $imagenes[(int) $im['id']] = ruta_imagen_propuesta((int) $propuesta['id'], $im['archivo']);
        }
    }
    $lista = [];
    foreach ($paginas as $pg) {
        if ($soloPagina !== null && (int) ($pg['id'] ?? 0) !== $soloPagina) {
            continue;
        }
        $lista[] = ['tipo' => $pg['tipo'], 'd' => is_array($pg['datos'] ?? null) ? array_merge(datos_pagina_nueva($pg['tipo']), $pg['datos']) : datos_pagina($pg)];
    }
    return capturar_vista('pdf/propuesta', [
        'propuesta' => $propuesta,
        'paginas' => $lista,
        'plantilla' => $plantilla,
        'css' => css_documento($plantilla),
        'logo' => logo_data_uri((int) $plantilla['logo']),
        'fondoImagen' => $fondo,
        'perfil' => perfil_doc(),
        'cliente' => $cliente,
        'condiciones' => array_column($condiciones, 'texto'),
        'imagenes' => $imagenes,
    ]);
}

/* ---------- Ejemplo para ver una plantilla ---------- */

function propuesta_de_ejemplo(?int $plantillaId): array
{
    return ['id' => 0, 'nombre' => 'ClienteDeEjemplo-' . date('Ymd'), 'fecha' => date('Y-m-d'), 'cliente_id' => 0,
        'cliente' => ['nombre_comercial' => 'Cliente de ejemplo', 'razon_social' => '', 'nif' => '', 'direccion' => '']];
}

function paginas_de_ejemplo(): array
{
    return [
        ['tipo' => 'portada', 'datos' => ['titulo' => 'Propuesta de identidad y web', 'subtitulo' => 'Una marca clara y una web que se entiende a la primera']],
        ['tipo' => 'servicios', 'datos' => ['items' => [
            ['nombre' => 'Identidad', 'texto' => 'Logotipo, colores y tipografías.'],
            ['nombre' => 'Web', 'texto' => 'Diseño y desarrollo de la web.'],
            ['nombre' => 'Fotografía', 'texto' => 'Sesión de producto y equipo.'],
        ]]],
        ['tipo' => 'precios', 'datos' => ['titulo' => 'Inversión', 'nota' => '', 'filas' => [
            ['grupo' => 'Diseño', 'concepto' => 'Logotipo', 'precio' => 600, 'unidad' => 'unico'],
            ['grupo' => 'Diseño', 'concepto' => 'Web corporativa', 'precio' => 1500, 'unidad' => 'unico'],
            ['grupo' => 'Mantenimiento', 'concepto' => 'Mantenimiento de la web', 'precio' => 45, 'unidad' => 'mes'],
        ]]],
        ['tipo' => 'condiciones', 'datos' => []],
        ['tipo' => 'cierre', 'datos' => ['titulo' => 'Gracias', 'texto' => 'Cualquier duda, aquí estamos.']],
    ];
}
