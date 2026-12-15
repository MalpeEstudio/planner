<?php
declare(strict_types=1);

/* ---------- Plantillas de documento ---------- */

function plantilla_fila(int $id): array
{
    return fila('SELECT * FROM plantillas_documento WHERE id = ?', [$id]) ?? no_encontrado('Esta plantilla no existe.');
}

function plantillas_ver(): void
{
    $plantillas = filas('SELECT pd.*,
            (SELECT COUNT(*) FROM plantilla_condiciones c WHERE c.plantilla_id = pd.id) AS n_condiciones,
            (SELECT COUNT(*) FROM presupuestos p WHERE p.plantilla_id = pd.id) + (SELECT COUNT(*) FROM propuestas q WHERE q.plantilla_id = pd.id) AS usos
        FROM plantillas_documento pd ORDER BY pd.archivada, pd.nombre');
    vista('plantillas/lista', [
        'titulo' => 'Plantillas de documento',
        'seccion' => 'documentos',
        'plantillas' => $plantillas,
        'fuentes' => filas('SELECT * FROM fuentes ORDER BY nombre'),
        'errores' => errores_formulario(),
    ]);
}

function plantilla_crear(): void
{
    $nombre = mb_substr(entrada('nombre'), 0, 120);
    if ($nombre === '') {
        recordar_formulario(['nombre' => 'Ponle un nombre.']);
        redirigir('/plantillas');
    }
    $cuenta = valor('SELECT id FROM cuentas_bancarias ORDER BY orden, id LIMIT 1');
    $id = insertar('plantillas_documento', ['nombre' => $nombre, 'cuenta_id' => $cuenta ?: null, 'creada' => date('Y-m-d H:i:s')]);
    aviso('Plantilla creada. Elige logo, colores y tipografía, y añade sus Términos y condiciones.');
    redirigir('/plantillas/' . $id);
}

function plantilla_ver(int $id): void
{
    $p = plantilla_fila($id);
    vista('plantillas/ficha', [
        'titulo' => $p['nombre'],
        'seccion' => 'documentos',
        'p' => $p,
        'condiciones' => filas('SELECT * FROM plantilla_condiciones WHERE plantilla_id = ? ORDER BY orden, id', [$id]),
        'fuentes' => fuentes_disponibles(),
        'cuentas' => opciones_cuentas(),
        'perfil' => perfil_doc(),
        'disenos' => array_count_values(array_column(filas('SELECT tipo FROM plantilla_disenos WHERE plantilla_id = ?', [$id]), 'tipo')),
        'errores' => errores_formulario(),
    ]);
}

function plantilla_guardar(int $id): void
{
    $p = plantilla_fila($id);
    $errores = [];
    $datos = ['nombre' => mb_substr(entrada('nombre'), 0, 120)];
    if ($datos['nombre'] === '') {
        $errores['nombre'] = 'Ponle un nombre.';
    }
    $logo = entrada_int('logo');
    $datos['logo'] = in_array($logo, [0, 1, 2], true) ? $logo : 1;
    foreach (['color_principal', 'color_secundario', 'color_texto', 'color_fondo'] as $c) {
        $v = strtoupper(entrada($c));
        if (!color_valido($v)) {
            $errores[$c] = 'Escribe el color como #RRGGBB.';
        }
        $datos[$c] = $v;
    }
    foreach (['fuente_titulos', 'fuente_texto'] as $f) {
        $datos[$f] = fuente_valida(entrada($f)) ? entrada($f) : 'helvetica';
    }
    $cuenta = entrada_int('cuenta_id');
    $datos['cuenta_id'] = $cuenta && valor('SELECT id FROM cuentas_bancarias WHERE id = ?', [$cuenta]) ? $cuenta : null;
    if ($errores) {
        recordar_formulario($errores);
        aviso('Revisa los campos marcados.', 'error');
        redirigir('/plantillas/' . $id);
    }
    $datos['actualizada'] = date('Y-m-d H:i:s');
    actualizar('plantillas_documento', $id, $datos);
    aviso('Plantilla guardada.');
    redirigir('/plantillas/' . $id);
}

function plantilla_fondo_subir(int $id): void
{
    $p = plantilla_fila($id);
    [$nombre, $error] = guardar_imagen_subida('imagen', 'plantillas');
    if ($error) {
        aviso($error, 'error');
        redirigir('/plantillas/' . $id . '#fondo');
    }
    actualizar('plantillas_documento', $id, ['imagen_fondo' => $nombre, 'actualizada' => date('Y-m-d H:i:s')]);
    if ($p['imagen_fondo']) {
        @unlink(carpeta_archivos('plantillas') . '/' . basename($p['imagen_fondo']));
    }
    aviso('Imagen de fondo guardada. Se usa en las páginas de las propuestas.');
    redirigir('/plantillas/' . $id . '#fondo');
}

function plantilla_fondo_borrar(int $id): void
{
    $p = plantilla_fila($id);
    if ($p['imagen_fondo']) {
        @unlink(carpeta_archivos('plantillas') . '/' . basename($p['imagen_fondo']));
        actualizar('plantillas_documento', $id, ['imagen_fondo' => null]);
    }
    aviso('Imagen de fondo quitada.');
    redirigir('/plantillas/' . $id . '#fondo');
}

function plantilla_fondo_ver(int $id): void
{
    $p = plantilla_fila($id);
    $ruta = $p['imagen_fondo'] ? carpeta_archivos('plantillas') . '/' . basename($p['imagen_fondo']) : '';
    if ($ruta === '' || !is_file($ruta)) {
        no_encontrado('No hay imagen de fondo.');
    }
    header('Content-Type: ' . (array_search(pathinfo($ruta, PATHINFO_EXTENSION), TIPOS_IMAGEN_DOC, true) ?: 'application/octet-stream'));
    header('Cache-Control: private, max-age=3600');
    readfile($ruta);
    exit;
}

function plantilla_duplicar(int $id): void
{
    $p = plantilla_fila($id);
    $nueva = transaccion(function () use ($p, $id) {
        $copia = $p;
        unset($copia['id']);
        $copia['nombre'] = mb_substr($p['nombre'] . ' (copia)', 0, 120);
        $copia['archivada'] = 0;
        $copia['creada'] = date('Y-m-d H:i:s');
        $copia['actualizada'] = null;
        if ($p['imagen_fondo']) {
            $origen = carpeta_archivos('plantillas') . '/' . basename($p['imagen_fondo']);
            $nombre = date('Ymd') . '-' . bin2hex(random_bytes(8)) . '.' . pathinfo($origen, PATHINFO_EXTENSION);
            $copia['imagen_fondo'] = is_file($origen) && copy($origen, carpeta_archivos('plantillas') . '/' . $nombre) ? $nombre : null;
        }
        $nid = insertar('plantillas_documento', $copia);
        foreach (filas('SELECT texto, orden FROM plantilla_condiciones WHERE plantilla_id = ? ORDER BY orden, id', [$id]) as $c) {
            insertar('plantilla_condiciones', ['plantilla_id' => $nid, 'texto' => $c['texto'], 'orden' => $c['orden']]);
        }
        // Imágenes del diseño (copia del archivo) y diseños, cambiando los ids de las imágenes por los nuevos.
        $mapa = [];
        foreach (filas('SELECT * FROM plantilla_imagenes WHERE plantilla_id = ? ORDER BY id', [$id]) as $im) {
            $origen = ruta_imagen_plantilla($im['archivo']);
            $nombre = date('Ymd') . '-' . bin2hex(random_bytes(8)) . '.' . pathinfo($origen, PATHINFO_EXTENSION);
            if (is_file($origen) && copy($origen, ruta_imagen_plantilla($nombre))) {
                $mapa[(int) $im['id']] = insertar('plantilla_imagenes', ['plantilla_id' => $nid, 'archivo' => $nombre, 'nombre' => $im['nombre'], 'subida' => date('Y-m-d H:i:s')]);
            }
        }
        foreach (filas('SELECT tipo, variante, nombre, diseno FROM plantilla_disenos WHERE plantilla_id = ?', [$id]) as $fila) {
            $d = json_decode((string) $fila['diseno'], true);
            if (!is_array($d)) {
                continue;
            }
            insertar('plantilla_disenos', ['plantilla_id' => $nid, 'tipo' => $fila['tipo'], 'variante' => (int) $fila['variante'], 'nombre' => $fila['nombre'],
                'diseno' => json_encode(cambiar_imagenes_diseno($d, $mapa), JSON_UNESCAPED_UNICODE), 'actualizado' => date('Y-m-d H:i:s')]);
        }
        return $nid;
    });
    aviso('Plantilla duplicada.');
    redirigir('/plantillas/' . $nueva);
}

/** Se borra si ningún documento la usa; si no, se archiva (deja de salir al crear documentos). */
function plantilla_borrar(int $id): void
{
    $p = plantilla_fila($id);
    $usos = (int) valor('SELECT (SELECT COUNT(*) FROM presupuestos WHERE plantilla_id = ?) + (SELECT COUNT(*) FROM propuestas WHERE plantilla_id = ?)', [$id, $id]);
    if ($usos) {
        actualizar('plantillas_documento', $id, ['archivada' => (int) !$p['archivada']]);
        aviso($p['archivada'] ? 'Plantilla recuperada.' : 'La usan ' . $usos . ' documentos: se ha archivado en lugar de borrarla. Esos documentos no cambian.');
        redirigir('/plantillas');
    }
    $archivos = array_column(filas('SELECT archivo FROM plantilla_imagenes WHERE plantilla_id = ?', [$id]), 'archivo');
    consulta('DELETE FROM plantillas_documento WHERE id = ?', [$id]);
    foreach ($archivos as $a) {
        @unlink(ruta_imagen_plantilla($a));
    }
    if ($p['imagen_fondo']) {
        @unlink(carpeta_archivos('plantillas') . '/' . basename($p['imagen_fondo']));
    }
    aviso('Plantilla borrada.');
    redirigir('/plantillas');
}

/** PDF de muestra con la plantilla: una página de presupuesto y dos de propuesta. */
function plantilla_ejemplo(int $id): void
{
    $plantilla = plantilla_fila($id);
    $formato = ($_GET['formato'] ?? 'a4') === '16:9' ? '16:9' : 'a4';
    if ($formato === 'a4') {
        $html = html_presupuesto(presupuesto_de_ejemplo($id), lineas_de_ejemplo(), $plantilla);
    } else {
        $html = html_propuesta(propuesta_de_ejemplo($id), paginas_de_ejemplo(), $plantilla,
            filas('SELECT texto FROM plantilla_condiciones WHERE plantilla_id = ? ORDER BY orden, id', [$id]));
    }
    enviar_pdf(pdf_desde_html($html, $formato), 'Ejemplo ' . $plantilla['nombre'] . '.pdf');
}

/* ---------- Términos y condiciones de la plantilla ---------- */

function condicion(int $id): array
{
    return fila('SELECT * FROM plantilla_condiciones WHERE id = ?', [$id]) ?? no_encontrado('Esta cláusula no existe.');
}

function condicion_crear(int $plantillaId): void
{
    plantilla_fila($plantillaId);
    $texto = trim(entrada('texto'));
    if ($texto === '') {
        aviso('Escribe el texto de la cláusula.', 'error');
        redirigir('/plantillas/' . $plantillaId . '#condiciones');
    }
    insertar('plantilla_condiciones', ['plantilla_id' => $plantillaId, 'texto' => mb_substr($texto, 0, 5000),
        'orden' => siguiente_orden('plantilla_condiciones', 'plantilla_id', $plantillaId)]);
    aviso('Cláusula añadida.');
    redirigir('/plantillas/' . $plantillaId . '#condiciones');
}

function condicion_guardar(int $id): void
{
    $c = condicion($id);
    $texto = trim(entrada('texto'));
    if ($texto !== '') {
        actualizar('plantilla_condiciones', $id, ['texto' => mb_substr($texto, 0, 5000)]);
        aviso('Cláusula guardada.');
    }
    redirigir('/plantillas/' . $c['plantilla_id'] . '#condiciones');
}

function condicion_borrar(int $id): void
{
    $c = condicion($id);
    consulta('DELETE FROM plantilla_condiciones WHERE id = ?', [$id]);
    aviso('Cláusula borrada.');
    redirigir('/plantillas/' . $c['plantilla_id'] . '#condiciones');
}

function condicion_mover(int $id): void
{
    $c = condicion($id);
    mover_orden('plantilla_condiciones', $id, entrada('direccion'), 'plantilla_id', (int) $c['plantilla_id']);
    redirigir('/plantillas/' . $c['plantilla_id'] . '#condiciones');
}

/* ---------- Tipografías subidas ---------- */

/** Guarda un TTF del campo $campo. Devuelve [nombre de archivo, error]; nombre null si no se subió nada. */
function guardar_fuente_subida(string $campo, bool $obligatoria): array
{
    $f = $_FILES[$campo] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, $obligatoria ? 'Elige el archivo de la tipografía normal.' : null];
    }
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > MAX_FUENTE_BYTES) {
        return [null, 'No se ha podido subir la tipografía (máximo 5 MB).'];
    }
    if (!es_ttf($f['tmp_name'])) {
        return [null, 'La tipografía tiene que ser un archivo .ttf (TrueType). Los .otf, .woff y .woff2 no sirven para el PDF.'];
    }
    $nombre = bin2hex(random_bytes(8)) . '.ttf';
    if (!move_uploaded_file($f['tmp_name'], carpeta_fuentes() . '/' . $nombre)) {
        return [null, 'No se ha podido guardar la tipografía en el servidor.'];
    }
    return [$nombre, null];
}

function fuente_subir(): void
{
    $nombre = mb_substr(entrada('nombre'), 0, 80);
    if ($nombre === '') {
        aviso('Ponle un nombre a la tipografía.', 'error');
        redirigir('/plantillas#tipografias');
    }
    [$normal, $error] = guardar_fuente_subida('normal', true);
    if ($error) {
        aviso($error, 'error');
        redirigir('/plantillas#tipografias');
    }
    [$negrita, $error] = guardar_fuente_subida('negrita', false);
    if ($error) {
        @unlink(carpeta_fuentes() . '/' . $normal);
        aviso($error, 'error');
        redirigir('/plantillas#tipografias');
    }
    insertar('fuentes', ['nombre' => $nombre, 'normal' => $normal, 'negrita' => $negrita, 'subida' => date('Y-m-d H:i:s')]);
    aviso('Tipografía «' . $nombre . '» subida. Ya se puede elegir en las plantillas.');
    redirigir('/plantillas#tipografias');
}

function fuente_borrar(int $id): void
{
    $f = fila('SELECT * FROM fuentes WHERE id = ?', [$id]) ?? no_encontrado('Esta tipografía no existe.');
    $clave = 'f' . $id;
    if (valor('SELECT id FROM plantillas_documento WHERE fuente_titulos = ? OR fuente_texto = ? LIMIT 1', [$clave, $clave])) {
        aviso('Hay plantillas que la usan. Cámbiales la tipografía antes de borrarla.', 'error');
        redirigir('/plantillas#tipografias');
    }
    consulta('DELETE FROM fuentes WHERE id = ?', [$id]);
    foreach ([$f['normal'], $f['negrita']] as $a) {
        if ($a) {
            @unlink(carpeta_fuentes() . '/' . basename($a));
        }
    }
    aviso('Tipografía borrada.');
    redirigir('/plantillas#tipografias');
}
