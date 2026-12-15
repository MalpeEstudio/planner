<?php
declare(strict_types=1);

/* ---------- Diseño de las páginas de propuesta, dentro de la plantilla ---------- */

/** Tipo de página pedido (?tipo= o campo «tipo»); si no vale, la portada. */
function tipo_diseno(): string
{
    $t = (string) ($_POST['tipo'] ?? $_GET['tipo'] ?? '');
    return isset(TIPOS_PAGINA[$t]) ? $t : 'portada';
}

/** Variante pedida (?v= o campo «v»), entre 1 y MAX_VARIANTES. */
function variante_diseno(): int
{
    $v = (int) ($_POST['v'] ?? $_GET['v'] ?? 1);
    return $v >= 1 && $v <= MAX_VARIANTES ? $v : 1;
}

function ruta_diseno(int $plantillaId, string $tipo, string $ancla = '', int $variante = 1): string
{
    return '/plantillas/' . $plantillaId . '/diseno?tipo=' . $tipo . ($variante > 1 ? '&v=' . $variante : '') . $ancla;
}

/** Tipografías que se pueden elegir en un elemento: clave => nombre. */
function fuentes_diseno(): array
{
    return ['titulos' => 'La de títulos de la plantilla', 'texto' => 'La de texto de la plantilla'] + fuentes_disponibles();
}

/** Textos de ejemplo de cada hueco para dibujarlos en el lienzo. */
function muestras_huecos(string $tipo): array
{
    $d = array_merge(datos_pagina_nueva($tipo), datos_ejemplo($tipo));
    $perfil = perfil_doc();
    $empresa = ($perfil['nombre_comercial'] ?? '') ?: 'Tu empresa';
    $m = [
        'titulo' => $d['titulo'] ?? '',
        'subtitulo' => $d['subtitulo'] ?? '',
        'numero' => $d['numero'] ?? '',
        'texto' => $d['texto'] ?? '',
        'cliente' => 'Cliente de ejemplo',
        'fecha' => fecha_larga(new DateTimeImmutable()) . ' de ' . date('Y'),
        'empresa' => $empresa,
        'contacto' => $empresa . "\n" . implode('  ·  ', array_filter([$perfil['telefono'] ?? '', $perfil['correo'] ?? '', $perfil['web'] ?? ''])),
        'pie' => $empresa . ' · Propuesta para Cliente de ejemplo',
        'pagina' => '3 / 8',
    ];
    foreach (array_merge(HUECOS_COMPLEJOS, array_keys(HUECOS_IMAGEN)) as $c) {
        $m[$c] = '';
    }
    return $m;
}

function diseno_ver(int $id): void
{
    $p = plantilla_fila($id);
    $tipo = tipo_diseno();
    $variantes = variantes_diseno($id, $tipo);
    $variante = variante_diseno();
    if (!isset($variantes[$variante])) {
        redirigir(ruta_diseno($id, $tipo));
    }
    $imagenes = filas('SELECT * FROM plantilla_imagenes WHERE plantilla_id = ? ORDER BY id', [$id]);
    $guardados = array_count_values(array_column(filas('SELECT tipo FROM plantilla_disenos WHERE plantilla_id = ?', [$id]), 'tipo'));
    $perfil = perfil_doc();
    $datos = [
        'tipo' => $tipo,
        'lienzo' => [LIENZO_ANCHO, LIENZO_ALTO],
        'diseno' => diseno_pagina($p, $tipo, $variante),
        'serie' => diseno_serie($tipo),
        'huecos' => huecos_de_tipo($tipo),
        'huecosTipo' => array_keys(HUECOS_TIPO[$tipo] ?? []),
        'complejos' => HUECOS_COMPLEJOS,
        'huecosImagen' => array_keys(HUECOS_IMAGEN),
        'muestras' => muestras_huecos($tipo),
        'colores' => [
            'principal' => $p['color_principal'], 'secundario' => $p['color_secundario'],
            'texto' => $p['color_texto'], 'fondo' => $p['color_fondo'],
        ],
        'nombresColores' => COLORES_PLANTILLA,
        'fuentes' => fuentes_diseno(),
        'fuentesPlantilla' => ['titulos' => $p['fuente_titulos'], 'texto' => $p['fuente_texto']],
        'clases' => CLASES_ELEMENTO,
        'alineaciones' => ALINEACIONES,
        'verticales' => ALINEACIONES_VERTICALES,
        'ajustes' => AJUSTES_IMAGEN,
        'imagenes' => array_map(fn ($im) => ['id' => (int) $im['id'], 'nombre' => $im['nombre'] ?: 'Imagen ' . $im['id'], 'url' => url('/plantilla-imagenes/' . $im['id'])], $imagenes),
        'fondoGeneral' => $p['imagen_fondo'] ? url('/plantillas/' . $id . '/fondo') : '',
        'logos' => [
            1 => ($perfil['logo1'] ?? null) ? url('/archivos/logo/1') : '',
            2 => ($perfil['logo2'] ?? null) ? url('/archivos/logo/2') : '',
        ],
        'logoPlantilla' => (int) $p['logo'],
        'maxElementos' => MAX_ELEMENTOS,
    ];
    vista('plantillas/diseno', [
        'titulo' => 'Diseño · ' . TIPOS_PAGINA[$tipo][0] . ' · ' . $p['nombre'],
        'seccion' => 'documentos',
        'p' => $p,
        'tipo' => $tipo,
        'variante' => $variante,
        'variantes' => $variantes,
        'nombreVariante' => (string) valor('SELECT nombre FROM plantilla_disenos WHERE plantilla_id = ? AND tipo = ? AND variante = ?', [$id, $tipo, $variante]),
        'guardados' => $guardados,
        'imagenes' => $imagenes,
        'datosEditor' => $datos,
        'cssFuentes' => true,
    ]);
}

function diseno_guardar(int $id): void
{
    plantilla_fila($id);
    $tipo = tipo_diseno();
    $variante = variante_diseno();
    $diseno = diseno_del_post($id, $tipo);
    if ($diseno === null) {
        aviso('No se ha podido leer el diseño. No se ha guardado nada.', 'error');
        redirigir(ruta_diseno($id, $tipo, '', $variante));
    }
    guardar_diseno($id, $tipo, $diseno, $variante, mb_substr(entrada('nombre_variante'), 0, 80));
    $faltan = huecos_que_faltan($tipo, $diseno);
    $nombre = count(variantes_diseno($id, $tipo)) > 1 ? ' (' . nombre_variante($variante, entrada('nombre_variante')) . ')' : '';
    aviso('Diseño de «' . TIPOS_PAGINA[$tipo][0] . '»' . $nombre . ' guardado.' . ($faltan ? ' Ojo: no tiene ' . implode(', ', $faltan) . ', así que eso no saldrá en el PDF.' : ''), $faltan ? 'error' : 'ok');
    redirigir(ruta_diseno($id, $tipo, '', $variante));
}

/** Diseño que llega en el campo «diseno» (JSON del editor), ya limpio, o null si no se puede leer. */
function diseno_del_post(int $plantillaId, string $tipo): ?array
{
    $crudo = json_decode((string) ($_POST['diseno'] ?? ''), true);
    return is_array($crudo) ? normalizar_diseno($crudo, $tipo, ids_imagenes_plantilla($plantillaId), array_keys(fuentes_disponibles())) : null;
}

/** Guarda el diseño de una variante. $nombre null: deja el que tuviera. */
function guardar_diseno(int $plantillaId, string $tipo, array $diseno, int $variante = 1, ?string $nombre = null): void
{
    $ahora = date('Y-m-d H:i:s');
    consulta('INSERT INTO plantilla_disenos (plantilla_id, tipo, variante, nombre, diseno, actualizado) VALUES (?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE diseno = VALUES(diseno), actualizado = VALUES(actualizado)' . ($nombre !== null ? ', nombre = VALUES(nombre)' : ''),
        [$plantillaId, $tipo, $variante, (string) $nombre, json_encode($diseno, JSON_UNESCAPED_UNICODE), $ahora]);
    actualizar('plantillas_documento', $plantillaId, ['actualizada' => $ahora]);
}

/** Crea otro diseño del mismo tipo de página, copia del que se está viendo (con sus cambios sin guardar). */
function diseno_variante_nueva(int $id): void
{
    $p = plantilla_fila($id);
    $tipo = tipo_diseno();
    $variantes = variantes_diseno($id, $tipo);
    if (count($variantes) >= MAX_VARIANTES) {
        aviso('Cada tipo de página puede tener como mucho ' . MAX_VARIANTES . ' diseños.', 'error');
        redirigir(ruta_diseno($id, $tipo, '', variante_diseno()));
    }
    $base = diseno_del_post($id, $tipo) ?? diseno_pagina($p, $tipo, variante_diseno());
    $nueva = 1;
    while (isset($variantes[$nueva])) {
        $nueva++;
    }
    if (!diseno_guardado($id, $tipo, 1) && $nueva > 1) {
        // La 1 es la de serie y no tiene fila: se guarda para que no cambie si cambia la de serie.
        guardar_diseno($id, $tipo, diseno_serie($tipo), 1, '');
    }
    guardar_diseno($id, $tipo, $base, $nueva, mb_substr(entrada('nombre_variante'), 0, 80) ?: '');
    aviso('Nuevo diseño de «' . TIPOS_PAGINA[$tipo][0] . '» creado como copia del anterior. Cámbialo y guarda. En cada página de la propuesta podrás elegir cuál usar.');
    redirigir(ruta_diseno($id, $tipo, '', $nueva));
}

/** Nombres de los huecos de contenido del tipo que el diseño no tiene. */
function huecos_que_faltan(string $tipo, array $diseno): array
{
    $hay = [];
    foreach ($diseno['elementos'] as $e) {
        if ($e['clase'] === 'hueco') {
            $hay[$e['campo']] = true;
        }
    }
    $faltan = [];
    foreach (HUECOS_TIPO[$tipo] ?? [] as $campo => $nombre) {
        // En «Servicios» el título es un texto fijo del diseño.
        if (!isset($hay[$campo])) {
            $faltan[] = '«' . $nombre . '»';
        }
    }
    return $faltan;
}

function diseno_restablecer(int $id): void
{
    plantilla_fila($id);
    $tipo = tipo_diseno();
    $variante = variante_diseno();
    $nombre = variantes_diseno($id, $tipo)[$variante] ?? nombre_variante($variante);
    consulta('DELETE FROM plantilla_disenos WHERE plantilla_id = ? AND tipo = ? AND variante = ?', [$id, $tipo, $variante]);
    actualizar('plantillas_documento', $id, ['actualizada' => date('Y-m-d H:i:s')]);
    if ($variante > 1) {
        aviso('«' . $nombre . '» de «' . TIPOS_PAGINA[$tipo][0] . '» borrado. Las páginas que lo usaban pasan al diseño 1.');
    } else {
        aviso('El diseño 1 de «' . TIPOS_PAGINA[$tipo][0] . '» vuelve al de serie.');
    }
    redirigir(ruta_diseno($id, $tipo));
}

/** Copia en este tipo el fondo y los elementos fijos (todo menos los huecos de contenido) de otro tipo. */
function diseno_copiar(int $id): void
{
    $p = plantilla_fila($id);
    $tipo = tipo_diseno();
    $variante = variante_diseno();
    $desde = (string) ($_POST['desde'] ?? '');
    if (!isset(TIPOS_PAGINA[$desde]) || $desde === $tipo) {
        aviso('Elige otra página de la que copiar.', 'error');
        redirigir(ruta_diseno($id, $tipo, '', $variante));
    }
    $origen = diseno_pagina($p, $desde);
    $actual = diseno_pagina($p, $tipo, $variante);
    $comunes = array_keys(HUECOS_COMUNES);
    $copiados = array_values(array_filter($origen['elementos'], fn ($e) => $e['clase'] !== 'hueco' || in_array($e['campo'], $comunes, true)));
    // Los huecos comunes que ya hay en esta página se sustituyen por los copiados para no repetirlos.
    $camposCopiados = array_column(array_filter($copiados, fn ($e) => $e['clase'] === 'hueco'), 'campo');
    $propios = array_values(array_filter($actual['elementos'], fn ($e) => $e['clase'] !== 'hueco' ? false : !in_array($e['campo'], $camposCopiados, true)));
    $nuevo = ['fondo' => $origen['fondo'], 'elementos' => array_slice(array_merge($copiados, $propios), 0, MAX_ELEMENTOS)];
    guardar_diseno($id, $tipo, normalizar_diseno($nuevo, $tipo, ids_imagenes_plantilla($id), array_keys(fuentes_disponibles())), $variante);
    aviso('Copiados el fondo y los elementos fijos de «' . TIPOS_PAGINA[$desde][0] . '». Los huecos de contenido de esta página se mantienen.');
    redirigir(ruta_diseno($id, $tipo, '', $variante));
}

/** PDF de una página de muestra con el diseño guardado. */
function diseno_pdf(int $id): void
{
    $p = plantilla_fila($id);
    $tipo = tipo_diseno();
    $condiciones = filas('SELECT texto FROM plantilla_condiciones WHERE plantilla_id = ? ORDER BY orden, id', [$id]);
    if (!$condiciones) {
        $condiciones = [['texto' => 'Ejemplo de cláusula. Aquí salen los Términos y condiciones de la propuesta.']];
    }
    $html = html_propuesta(propuesta_de_ejemplo($id), [['id' => 1, 'tipo' => $tipo, 'datos' => ['diseno' => variante_diseno()] + datos_ejemplo($tipo)]], $p, $condiciones);
    enviar_pdf(pdf_desde_html($html, '16:9'), 'Diseño ' . TIPOS_PAGINA[$tipo][0] . ' ' . $p['nombre'] . '.pdf');
}

/* ---------- Imágenes de la plantilla (para el diseño) ---------- */

function plantilla_imagen_subir(int $id): void
{
    plantilla_fila($id);
    $tipo = tipo_diseno();
    $variante = variante_diseno();
    // Si el diseño tenía cambios sin guardar, llegan con la imagen y se guardan antes.
    if (!empty($_POST['cambios']) && ($diseno = diseno_del_post($id, $tipo)) !== null) {
        guardar_diseno($id, $tipo, $diseno, $variante);
    }
    $original = (string) ($_FILES['imagen']['name'] ?? '');
    [$nombre, $error] = guardar_imagen_subida('imagen', 'plantillas');
    if ($error) {
        aviso($error, 'error');
        redirigir(ruta_diseno($id, $tipo, '#imagenes', $variante));
    }
    $titulo = mb_substr(entrada('nombre') ?: pathinfo($original, PATHINFO_FILENAME), 0, 190);
    insertar('plantilla_imagenes', ['plantilla_id' => $id, 'archivo' => $nombre, 'nombre' => $titulo, 'subida' => date('Y-m-d H:i:s')]);
    aviso('Imagen subida. Ya la puedes añadir al diseño con «Imagen fija» o usarla de fondo.');
    redirigir(ruta_diseno($id, $tipo, '', $variante));
}

function plantilla_imagen(int $id): array
{
    return fila('SELECT * FROM plantilla_imagenes WHERE id = ?', [$id]) ?? no_encontrado('Esta imagen no existe.');
}

function plantilla_imagen_ver(int $id): void
{
    $im = plantilla_imagen($id);
    $ruta = ruta_imagen_plantilla($im['archivo']);
    if (!is_file($ruta)) {
        no_encontrado('No se encuentra el archivo de la imagen.');
    }
    header('Content-Type: ' . (array_search(pathinfo($ruta, PATHINFO_EXTENSION), TIPOS_IMAGEN_DOC, true) ?: 'application/octet-stream'));
    header('Content-Length: ' . filesize($ruta));
    header('Cache-Control: private, max-age=86400');
    readfile($ruta);
    exit;
}

/** Borra la imagen y la quita de todos los diseños de la plantilla que la usan. */
function plantilla_imagen_borrar(int $id): void
{
    $im = plantilla_imagen($id);
    $plantillaId = (int) $im['plantilla_id'];
    $p = plantilla_fila($plantillaId);
    $tipo = tipo_diseno();
    transaccion(function () use ($id, $plantillaId, $p): void {
        consulta('DELETE FROM plantilla_imagenes WHERE id = ?', [$id]);
        $validas = ids_imagenes_plantilla($plantillaId);
        foreach (filas('SELECT tipo, variante FROM plantilla_disenos WHERE plantilla_id = ?', [$plantillaId]) as $fila) {
            $v = (int) $fila['variante'];
            $d = diseno_guardado($plantillaId, $fila['tipo'], $v);
            guardar_diseno($plantillaId, $fila['tipo'], normalizar_diseno($d, $fila['tipo'], $validas, array_keys(fuentes_disponibles())), $v);
        }
    });
    @unlink(ruta_imagen_plantilla($im['archivo']));
    aviso('Imagen borrada. Si algún diseño la usaba, se ha quitado de él.');
    redirigir(ruta_diseno($plantillaId, $tipo, '#imagenes', variante_diseno()));
}

/* ---------- Tipografías para ver el lienzo con la letra de verdad ---------- */

const FUENTES_SERIE_ARCHIVOS = [
    'dejavu-sans' => ['DejaVuSans.ttf', 'DejaVuSans-Bold.ttf'],
    'dejavu-serif' => ['DejaVuSerif.ttf', 'DejaVuSerif-Bold.ttf'],
];

/** Hoja de estilos con @font-face de las tipografías (familia «pl-<clave>»). */
function fuentes_css(): void
{
    $css = "@font-face{font-family:'pl-helvetica';src:local('Helvetica'),local('Arial');}\n"
        . "@font-face{font-family:'pl-times';src:local('Times New Roman'),local('Times');}\n";
    foreach (FUENTES_SERIE_ARCHIVOS as $clave => [$normal, $negrita]) {
        $css .= "@font-face{font-family:'pl-$clave';font-weight:normal;src:url('" . url('/fuentes/serie?clave=' . $clave) . "') format('truetype');}\n"
            . "@font-face{font-family:'pl-$clave';font-weight:bold;src:url('" . url('/fuentes/serie?clave=' . $clave . '&negrita=1') . "') format('truetype');}\n";
    }
    foreach (filas('SELECT id, negrita FROM fuentes') as $f) {
        $css .= "@font-face{font-family:'pl-f{$f['id']}';font-weight:normal;src:url('" . url('/fuentes/' . $f['id']) . "') format('truetype');}\n";
        $css .= "@font-face{font-family:'pl-f{$f['id']}';font-weight:bold;src:url('" . url('/fuentes/' . $f['id'] . ($f['negrita'] ? '?negrita=1' : '')) . "') format('truetype');}\n";
    }
    header('Content-Type: text/css; charset=utf-8');
    header('Cache-Control: private, max-age=300');
    echo $css;
    exit;
}

function enviar_fuente(string $ruta): never
{
    if (!is_file($ruta)) {
        no_encontrado('No se encuentra la tipografía.');
    }
    header('Content-Type: font/ttf');
    header('Content-Length: ' . filesize($ruta));
    header('Cache-Control: private, max-age=86400');
    readfile($ruta);
    exit;
}

function fuente_archivo_ver(int $id): void
{
    $f = fila('SELECT * FROM fuentes WHERE id = ?', [$id]) ?? no_encontrado('Esta tipografía no existe.');
    $archivo = isset($_GET['negrita']) && $f['negrita'] ? $f['negrita'] : $f['normal'];
    enviar_fuente(carpeta_fuentes() . '/' . basename($archivo));
}

function fuente_serie_ver(): void
{
    $clave = (string) ($_GET['clave'] ?? '');
    $archivos = FUENTES_SERIE_ARCHIVOS[$clave] ?? no_encontrado('Esta tipografía no existe.');
    enviar_fuente(RAIZ . '/vendor/dompdf/dompdf/lib/fonts/' . $archivos[isset($_GET['negrita']) ? 1 : 0]);
}
