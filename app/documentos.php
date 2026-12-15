<?php
declare(strict_types=1);

/*
 * Común a presupuestos y propuestas: plantillas de documento, tipografías, imágenes y PDF.
 * Los PDF se hacen con Dompdf (vendor/), que entiende HTML y CSS sencillos (sin flexbox ni grid):
 * las vistas de PDF usan tablas y posiciones absolutas.
 */

/** Tipografías de serie: no hay que subir nada. Clave => [nombre visible, familia CSS para Dompdf]. */
const FUENTES_SERIE = [
    'helvetica' => ['Helvetica (sin serifa)', 'Helvetica'],
    'times' => ['Times (con serifa)', 'Times'],
    'dejavu-sans' => ['DejaVu Sans (sin serifa, ancha)', 'DejaVu Sans'],
    'dejavu-serif' => ['DejaVu Serif (con serifa)', 'DejaVu Serif'],
];
const MAX_FUENTE_BYTES = 5 * 1024 * 1024;
const MAX_IMAGEN_DOC_BYTES = 10 * 1024 * 1024;
const TIPOS_IMAGEN_DOC = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];

/** Valores de una plantilla cuando el documento no tiene ninguna. */
function plantilla_basica(): array
{
    return [
        'id' => null, 'nombre' => 'Sin plantilla', 'logo' => 1,
        'color_principal' => '#1B1B1A', 'color_secundario' => '#F3F3F3', 'color_texto' => '#1B1B1A', 'color_fondo' => '#FFFFFF',
        'imagen_fondo' => null, 'fuente_titulos' => 'helvetica', 'fuente_texto' => 'helvetica', 'cuenta_id' => null,
    ];
}

function plantilla_doc(?int $id): array
{
    $p = $id ? fila('SELECT * FROM plantillas_documento WHERE id = ?', [$id]) : null;
    return $p ?? plantilla_basica();
}

/** Plantillas para elegir en un documento: id => nombre. */
function opciones_plantillas(?int $incluir = null): array
{
    return array_column(filas('SELECT id, nombre FROM plantillas_documento WHERE archivada = 0 OR id = ? ORDER BY nombre', [$incluir ?? 0]), 'nombre', 'id');
}

function opciones_cuentas(): array
{
    return array_column(array_map(fn ($c) => ['id' => $c['id'], 't' => $c['alias'] . ' · ' . iban_oculto($c['iban'])],
        filas('SELECT * FROM cuentas_bancarias ORDER BY orden, id')), 't', 'id');
}

/** Todas las tipografías: clave => nombre. */
function fuentes_disponibles(): array
{
    $lista = array_map(fn ($f) => $f[0], FUENTES_SERIE);
    foreach (filas('SELECT id, nombre FROM fuentes ORDER BY nombre') as $f) {
        $lista['f' . $f['id']] = $f['nombre'] . ' (subida)';
    }
    return $lista;
}

function fuente_valida(string $clave): bool
{
    return isset(fuentes_disponibles()[$clave]);
}

function carpeta_fuentes(): string
{
    return carpeta_archivos('fuentes');
}

/**
 * Familia CSS y reglas @font-face de una tipografía para el PDF.
 * Devuelve [familia, css].
 */
function css_fuente(string $clave): array
{
    if (isset(FUENTES_SERIE[$clave])) {
        return ["'" . FUENTES_SERIE[$clave][1] . "'", ''];
    }
    $f = str_starts_with($clave, 'f') ? fila('SELECT * FROM fuentes WHERE id = ?', [(int) substr($clave, 1)]) : null;
    if (!$f) {
        return ["'Helvetica'", ''];
    }
    $familia = 'fuente' . (int) $f['id'];
    $normal = carpeta_fuentes() . '/' . basename($f['normal']);
    $negrita = $f['negrita'] ? carpeta_fuentes() . '/' . basename($f['negrita']) : $normal;
    $css = "@font-face{font-family:'$familia';font-weight:normal;font-style:normal;src:url('file://$normal') format('truetype');}"
        . "@font-face{font-family:'$familia';font-weight:bold;font-style:normal;src:url('file://$negrita') format('truetype');}";
    return ["'$familia'", $css];
}

/**
 * Cuánto más alta que su tamaño hace Dompdf cada línea con esta tipografía: (ascendente − descendente)
 * de la fuente × 1,1. Un navegador hace la línea exactamente «tamaño × interlineado»; Dompdf la hace
 * «tamaño × interlineado × este factor». Con Helvetica es 1,02, pero con fuentes como Montserrat llega
 * a 1,34, y el PDF salía con mucho más espacio entre líneas que el editor. Se usa para corregirlo.
 */
function factor_linea_fuente(string $clave): float
{
    static $memoria = [];
    if (isset($memoria[$clave])) {
        return $memoria[$clave];
    }
    $serie = ['helvetica' => 'Helvetica.afm', 'times' => 'Times-Roman.afm', 'dejavu-sans' => 'DejaVuSans.ufm', 'dejavu-serif' => 'DejaVuSerif.ufm'];
    $metricas = '';
    if (isset($serie[$clave])) {
        $metricas = (string) @file_get_contents(RAIZ . '/vendor/dompdf/dompdf/lib/fonts/' . $serie[$clave]);
    } elseif (str_starts_with($clave, 'f') && ($f = fila('SELECT normal FROM fuentes WHERE id = ?', [(int) substr($clave, 1)]))) {
        // Las mismas medidas que calcula Dompdf al registrar la fuente (php-font-lib → .ufm).
        $ruta = carpeta_fuentes() . '/' . basename((string) $f['normal']);
        try {
            require_once RAIZ . '/vendor/autoload.php';
            $fuente = \FontLib\Font::load($ruta);
            if ($fuente) {
                $fuente->parse();
                $tmp = tempnam(sys_get_temp_dir(), 'ufm');
                $fuente->saveAdobeFontMetrics($tmp);
                $fuente->close();
                $metricas = (string) file_get_contents($tmp);
                @unlink($tmp);
            }
        } catch (\Throwable) {
            $metricas = '';
        }
    }
    $factor = 1.0;
    if (preg_match('/^Ascender\s+(-?[\d.]+)/m', $metricas, $a) && preg_match('/^Descender\s+(-?[\d.]+)/m', $metricas, $d)) {
        $alto = ((float) $a[1] - (float) $d[1]) / 1000 * 1.1;
        $factor = $alto > 0.5 && $alto < 3 ? $alto : 1.0;
    }
    return $memoria[$clave] = $factor;
}

/** ¿El archivo es una tipografía TrueType (o OpenType con contornos TrueType)? */
function es_ttf(string $ruta): bool
{
    $cabecera = (string) file_get_contents($ruta, false, null, 0, 4);
    return $cabecera === "\x00\x01\x00\x00" || $cabecera === 'true';
}

function color_valido(string $c): bool
{
    return (bool) preg_match('/^#[0-9A-Fa-f]{6}$/', $c);
}

/**
 * Imagen como data URI para meterla en el PDF. Las WebP se pasan a PNG, que Dompdf siempre entiende.
 * Devuelve '' si no existe o no es una imagen admitida.
 */
function imagen_data_uri(?string $ruta): string
{
    if (!$ruta || !is_file($ruta)) {
        return '';
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($ruta);
    if ($mime === 'image/webp') {
        if (!function_exists('imagecreatefromwebp') || !($im = @imagecreatefromwebp($ruta))) {
            return '';
        }
        imagesavealpha($im, true);
        ob_start();
        imagepng($im);
        imagedestroy($im);
        return 'data:image/png;base64,' . base64_encode((string) ob_get_clean());
    }
    if (!in_array($mime, ['image/png', 'image/jpeg', 'image/gif'], true)) {
        return '';
    }
    return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($ruta));
}

/** Logo del perfil (versión 1 o 2) como data URI, o ''. */
function logo_data_uri(int $version): string
{
    if (!in_array($version, [1, 2], true)) {
        return '';
    }
    $nombre = valor('SELECT logo' . $version . ' FROM perfil_empresa WHERE id = 1');
    return $nombre ? imagen_data_uri(carpeta_archivos('perfil') . '/' . basename((string) $nombre)) : '';
}

/** Guarda una imagen subida (campo $campo de $_FILES) en $sub. Devuelve [nombre de archivo, error]. */
function guardar_imagen_subida(string $campo, string $sub): array
{
    $f = $_FILES[$campo] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, 'Elige una imagen.'];
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        return [null, 'No se ha podido subir la imagen (¿pasa del tamaño máximo del servidor, ' . ini_get('upload_max_filesize') . '?).'];
    }
    if ($f['size'] > MAX_IMAGEN_DOC_BYTES) {
        return [null, 'La imagen no puede pasar de 10 MB.'];
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset(TIPOS_IMAGEN_DOC[$mime]) || @getimagesize($f['tmp_name']) === false) {
        return [null, 'La imagen tiene que ser PNG, JPG o WebP.'];
    }
    $nombre = date('Ymd') . '-' . bin2hex(random_bytes(8)) . '.' . TIPOS_IMAGEN_DOC[$mime];
    if (!move_uploaded_file($f['tmp_name'], carpeta_archivos($sub) . '/' . $nombre)) {
        return [null, 'No se ha podido guardar la imagen en el servidor.'];
    }
    return [$nombre, null];
}

/** Importe para los documentos: «1.200 €» o «1.200,50 €». */
function euros(float $v): string
{
    $entero = abs($v - round($v)) < 0.005;
    return number_format($v, $entero ? 0 : 2, ',', '.') . ' €';
}

/** Número para un campo de formulario: «1200», «1200,5». */
function numero_campo(mixed $v): string
{
    if ($v === null || $v === '') {
        return '';
    }
    $s = rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ',');
    return $s === '-0' ? '0' : $s;
}

/** Lee un número con coma o punto; null si está vacío o no es un número. */
function leer_numero(string $v): ?float
{
    $v = str_replace([' ', '€', '%'], '', trim($v));
    if ($v === '') {
        return null;
    }
    if (str_contains($v, ',')) {
        $v = str_replace(['.', ','], ['', '.'], $v);
    } elseif (preg_match('/^-?\d{1,3}(\.\d{3})+$/', $v)) {
        $v = str_replace('.', '', $v); // «1.200» es mil doscientos
    }
    return is_numeric($v) ? (float) $v : null;
}

/** Hace el PDF. $formato: 'a4' (vertical) o '16:9' (presentación, 960 × 540 pt). */
function pdf_desde_html(string $html, string $formato = 'a4'): string
{
    return pdf_y_medidas($html, $formato, false)[0];
}

/**
 * Hace el PDF y, si $medir, apunta el alto que ocupa cada elemento con id que empiece por «m»
 * (el contenido de los huecos de las propuestas). Devuelve [bytes, [id => alto en pt]].
 */
function pdf_y_medidas(string $html, string $formato = 'a4', bool $medir = true): array
{
    require_once RAIZ . '/vendor/autoload.php';
    $cache = carpeta_archivos('cache-fuentes');
    $opciones = new \Dompdf\Options();
    $opciones->setIsRemoteEnabled(false);
    $opciones->setIsPhpEnabled(false);
    $opciones->setIsJavascriptEnabled(false);
    $opciones->setFontDir($cache);
    $opciones->setFontCache($cache);
    $opciones->setTempDir($cache);
    $opciones->setChroot([carpeta_archivos(), RAIZ . '/vendor/dompdf/dompdf']);
    $opciones->setDefaultFont('Helvetica');
    $opciones->setDpi(96);
    $pdf = new \Dompdf\Dompdf($opciones);
    $medidas = [];
    if ($medir) {
        $pdf->setCallbacks([['event' => 'end_frame', 'f' => function ($frame) use (&$medidas): void {
            $nodo = $frame->get_node();
            if ($nodo instanceof DOMElement && str_starts_with($nodo->getAttribute('id'), 'm')) {
                $id = $nodo->getAttribute('id');
                $medidas[$id] = max($medidas[$id] ?? 0, (float) $frame->get_border_box()['h']);
            }
        }]]);
    }
    $pdf->loadHtml($html, 'UTF-8');
    $pdf->setPaper($formato === '16:9' ? [0, 0, 960, 540] : 'A4', 'portrait');
    $pdf->render();
    return [(string) $pdf->output(), $medidas];
}

/** Envía un PDF al navegador para verlo (o descargarlo). */
function enviar_pdf(string $bytes, string $nombreArchivo, bool $descargar = false): void
{
    header('Content-Type: application/pdf');
    header('Content-Disposition: ' . ($descargar ? 'attachment' : 'inline') . '; filename="' . str_replace('"', '', $nombreArchivo) . '"');
    header('Content-Length: ' . strlen($bytes));
    header("Content-Security-Policy: default-src 'none'");
    header('Cache-Control: private, no-store');
    echo $bytes;
    exit;
}

/**
 * Guarda el PDF en los documentos del cliente. Si ya había un documento de este presupuesto o propuesta,
 * lo sustituye (mismo registro, archivo nuevo). Devuelve el id del documento.
 */
function guardar_pdf_en_cliente(int $clienteId, ?int $proyectoId, ?int $documentoId, string $nombre, string $tipo, string $estado, string $bytes): int
{
    $archivo = date('Ymd') . '-' . bin2hex(random_bytes(8)) . '.pdf';
    if (file_put_contents(ruta_documento($clienteId, $archivo), $bytes) === false) {
        throw new RuntimeException('No se ha podido guardar el PDF en el servidor.');
    }
    $datos = [
        'cliente_id' => $clienteId, 'proyecto_id' => $proyectoId, 'nombre' => $nombre, 'tipo' => $tipo,
        'fecha' => date('Y-m-d'), 'estado' => $estado, 'archivo' => $archivo, 'nombre_original' => $nombre . '.pdf',
        'mime' => 'application/pdf', 'tamano' => strlen($bytes), 'subido' => date('Y-m-d H:i:s'),
    ];
    $anterior = $documentoId ? fila('SELECT * FROM cliente_documentos WHERE id = ?', [$documentoId]) : null;
    if ($anterior && (int) $anterior['cliente_id'] === $clienteId) {
        actualizar('cliente_documentos', $documentoId, $datos);
        @unlink(ruta_documento($clienteId, $anterior['archivo']));
        return $documentoId;
    }
    return insertar('cliente_documentos', $datos);
}

/** Cambia el estado escrito en el documento guardado del cliente (Enviado, Aceptado...). */
function estado_documento_cliente(?int $documentoId, string $estado): void
{
    if ($documentoId) {
        consulta('UPDATE cliente_documentos SET estado = ? WHERE id = ?', [$estado, $documentoId]);
    }
}

/** Texto con párrafos para el PDF: escapa y convierte saltos de línea. */
function parrafos(?string $texto): string
{
    $texto = trim((string) $texto);
    if ($texto === '') {
        return '';
    }
    $html = '';
    foreach (preg_split("/\n\s*\n/", str_replace("\r", '', $texto)) as $p) {
        $html .= '<p>' . nl2br(e(trim($p))) . '</p>';
    }
    return $html;
}

/* ---------- Texto con formato (editor de negrita, cursiva y listas) ---------- */

/** Etiquetas que se guardan. Las demás se quitan y se queda su texto. */
const ETIQUETAS_TEXTO_RICO = ['p', 'br', 'strong', 'em', 'u', 'ul', 'ol', 'li'];

/**
 * Limpia el HTML del editor: solo deja párrafos, saltos, negrita, cursiva, subrayado y listas,
 * sin atributos. Lo que no es eso se convierte (b → strong, div → p...) o se queda solo su texto.
 */
function html_texto_rico(string $html, int $max = 20000): string
{
    $html = trim(mb_substr($html, 0, $max * 3));
    if ($html === '') {
        return '';
    }
    $doc = new DOMDocument('1.0', 'UTF-8');
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8"><body><div id="raiz">' . $html . '</div></body>', LIBXML_NONET);
    libxml_clear_errors();
    $raiz = $doc->getElementById('raiz');
    if (!$raiz) {
        return '';
    }
    $limpio = limpiar_nodos_texto_rico($raiz, false);
    $limpio = preg_replace('~(<br>\s*)+(</p>|</li>)~', '$2', $limpio);
    $limpio = preg_replace('~<(strong|em|u)></\1>~', '', (string) $limpio);
    $limpio = trim((string) $limpio);
    // Si es demasiado largo no se corta a mitad de etiqueta: se queda sin formato.
    return strlen($limpio) > $max * 2 ? parrafos(mb_substr(texto_plano_de_html($limpio), 0, $max)) : $limpio;
}

/**
 * Recorre los hijos de $nodo y devuelve su HTML limpio.
 * $enLinea: dentro de un párrafo o de un punto de lista. Fuera, el texto suelto se agrupa en párrafos.
 */
function limpiar_nodos_texto_rico(DOMNode $nodo, bool $enLinea): string
{
    $html = '';
    $suelto = '';
    $cerrar = function () use (&$html, &$suelto) {
        if (trim(str_replace(['<br>', '&nbsp;'], '', $suelto)) !== '') {
            $html .= '<p>' . $suelto . '</p>';
        }
        $suelto = '';
    };
    foreach ($nodo->childNodes as $hijo) {
        if ($hijo instanceof DOMText) {
            $suelto .= e($hijo->nodeValue ?? '');
            continue;
        }
        if (!$hijo instanceof DOMElement) {
            continue;
        }
        $tag = strtolower($hijo->nodeName);
        $tag = match ($tag) { 'b' => 'strong', 'i' => 'em', 'div', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote' => 'p', default => $tag };
        if (in_array($tag, ['script', 'style', 'head', 'title', 'meta'], true)) {
            continue;
        }
        if ($tag === 'br') {
            if ($enLinea) {
                $suelto .= '<br>';
            } else {
                $cerrar();
            }
            continue;
        }
        if ($tag === 'p') {
            $dentro = limpiar_nodos_texto_rico($hijo, true);
            if ($enLinea) {
                // Un párrafo dentro de otro (o de un punto de lista) se convierte en salto de línea.
                $suelto .= ($suelto !== '' ? '<br>' : '') . $dentro;
            } else {
                $cerrar();
                $suelto = $dentro;
                $cerrar();
            }
            continue;
        }
        if ($tag === 'ul' || $tag === 'ol') {
            $lista = '<' . $tag . '>' . limpiar_nodos_texto_rico($hijo, false) . '</' . $tag . '>';
            if ($enLinea) {
                $suelto .= $lista;
            } else {
                $cerrar();
                $html .= $lista;
            }
            continue;
        }
        if ($tag === 'li') {
            $cerrar();
            $html .= '<li>' . limpiar_nodos_texto_rico($hijo, true) . '</li>';
            continue;
        }
        $dentro = limpiar_nodos_texto_rico($hijo, true);
        $suelto .= in_array($tag, ETIQUETAS_TEXTO_RICO, true) ? '<' . $tag . '>' . $dentro . '</' . $tag . '>' : $dentro;
    }
    if ($enLinea) {
        return $html . $suelto;
    }
    $cerrar();
    return $html;
}

/** Texto sin formato a partir del HTML limpio (para avisos y copias). */
function texto_plano_de_html(string $html): string
{
    $t = preg_replace(['~<li>~', '~</li>~', '~</(p|ul|ol)>~', '~<br>~'], ['• ', "\n", "\n\n", "\n"], $html);
    $t = html_entity_decode(strip_tags((string) $t), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return trim((string) preg_replace("/\n{3,}/", "\n\n", $t));
}

/** HTML de un texto con formato guardado (texto_html) o, si es antiguo, de su texto sin formato. */
function html_de_texto(array $d, string $clave = 'texto'): string
{
    $rico = (string) ($d[$clave . '_html'] ?? '');
    return $rico !== '' ? $rico : parrafos((string) ($d[$clave] ?? ''));
}

/** Datos del perfil para los documentos. */
function perfil_doc(): array
{
    return fila('SELECT * FROM perfil_empresa WHERE id = 1') ?? [];
}

/** Estados de presupuestos y propuestas (mismos para los dos). */
const ESTADOS_DOC = [
    'borrador' => 'Borrador',
    'enviado' => 'Enviado',
    'aceptado' => 'Aceptado',
    'rechazado' => 'Rechazado',
];
