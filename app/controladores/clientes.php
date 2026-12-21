<?php
declare(strict_types=1);

const TIPOS_DOCUMENTO = [
    'contrato' => 'Contrato',
    'factura' => 'Factura',
    'entrega' => 'Entrega',
    'presupuesto' => 'Presupuesto',
    'propuesta' => 'Propuesta',
    'briefing' => 'Briefing',
    'otro' => 'Otro',
];

/** Estados de documento propuestos; se puede escribir otro. */
const ESTADOS_DOCUMENTO = ['Borrador', 'Enviado', 'Recibido', 'Firmado', 'Pagado'];

/** Archivos que se pueden subir (por contenido, no por nombre). */
const MIME_DOCUMENTO = [
    'application/pdf' => 'pdf',
    'image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'image/gif' => 'gif', 'image/heic' => 'heic',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
    'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
    'application/msword' => 'doc', 'application/vnd.ms-excel' => 'xls',
    'application/vnd.oasis.opendocument.text' => 'odt', 'application/vnd.oasis.opendocument.spreadsheet' => 'ods',
    'application/zip' => 'zip', 'text/plain' => 'txt', 'text/csv' => 'csv',
    'application/postscript' => 'ai', 'image/vnd.adobe.photoshop' => 'psd',
];
const MAX_DOCUMENTO_BYTES = 50 * 1024 * 1024;

const PLATAFORMAS_REDES = ['Instagram', 'Facebook', 'LinkedIn', 'TikTok', 'X', 'YouTube', 'Pinterest', 'Behance', 'Otra'];

function cliente(int $id): array
{
    return fila('SELECT * FROM clientes WHERE id = ?', [$id]) ?? no_encontrado('Este contacto no existe.');
}

/* ---------- Lista ---------- */

function clientes_ver(): void
{
    $ver = (string) ($_GET['ver'] ?? '');
    if (!in_array($ver, ['empresas', 'personas', 'archivados'], true)) {
        $ver = '';
    }
    $where = match ($ver) {
        'archivados' => 'c.archivado = 1',
        'empresas' => 'c.archivado = 0 AND c.persona = 0',
        'personas' => 'c.archivado = 0 AND c.persona = 1',
        default => 'c.archivado = 0',
    };
    $activos = "'" . implode("','", ESTADOS_ACTIVOS) . "'";
    $clientes = filas("SELECT c.*,
            (SELECT COUNT(*) FROM proyectos p WHERE p.cliente_id = c.id AND p.estado IN ($activos)) AS activos,
            (SELECT k.nombre FROM cliente_contactos k WHERE k.cliente_id = c.id ORDER BY k.orden, k.id LIMIT 1) AS contacto,
            (SELECT k.telefono FROM cliente_contactos k WHERE k.cliente_id = c.id AND k.telefono <> '' ORDER BY k.orden, k.id LIMIT 1) AS telefono_persona,
            (SELECT k.correo FROM cliente_contactos k WHERE k.cliente_id = c.id AND k.correo <> '' ORDER BY k.orden, k.id LIMIT 1) AS correo_persona
        FROM clientes c WHERE $where ORDER BY c.nombre_comercial");
    $cuentas = fila('SELECT SUM(archivado = 0) AS todos, SUM(archivado = 0 AND persona = 0) AS empresas,
        SUM(archivado = 0 AND persona = 1) AS personas, SUM(archivado = 1) AS archivados FROM clientes') ?? [];
    vista('clientes/lista', ['titulo' => 'Contactos', 'seccion' => 'clientes', 'ancho' => true, 'clientes' => $clientes, 'ver' => $ver,
        'cuentas' => array_map('intval', $cuentas), 'etiquetas' => etiquetas_en_uso()]);
}

function datos_cliente(): array
{
    $nombre = mb_substr(entrada('nombre_comercial'), 0, 190);
    $correo = mb_substr(entrada('correo'), 0, 190);
    $errores = [];
    if ($nombre === '') {
        $errores['nombre_comercial'] = 'El nombre es obligatorio.';
    }
    if ($correo !== '' && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $errores['correo'] = 'El email no parece válido.';
    }
    $tipo = entrada('tipo_contacto');
    return [[
        'nombre_comercial' => $nombre,
        'razon_social' => mb_substr(entrada('razon_social'), 0, 190),
        'nif' => mb_strtoupper(mb_substr(entrada('nif'), 0, 30)),
        'tipo_contacto' => isset(TIPOS_CONTACTO[$tipo]) ? $tipo : 'cliente',
        'persona' => entrada('persona') === '1' ? 1 : 0,
        'correo' => $correo,
        'telefono' => mb_substr(entrada('telefono'), 0, 40),
        'movil' => mb_substr(entrada('movil'), 0, 40),
        'direccion' => entrada('direccion'),
        'codigo_postal' => mb_substr(entrada('codigo_postal'), 0, 20),
        'poblacion' => mb_substr(entrada('poblacion'), 0, 120),
        'provincia' => mb_substr(entrada('provincia'), 0, 120),
        'pais' => mb_substr(entrada('pais'), 0, 120),
        'etiquetas' => etiquetas_texto(entrada('etiquetas')),
        'web' => mb_substr(entrada('web'), 0, 190),
        'notas' => entrada('notas'),
        'recurrente' => entrada('recurrente') === '1' ? 1 : 0,
    ], $errores];
}

function cliente_nuevo_ver(): void
{
    vista('clientes/nuevo', ['titulo' => 'Nuevo contacto', 'seccion' => 'clientes', 'errores' => errores_formulario(), 'etiquetas' => etiquetas_en_uso()]);
}

function cliente_crear(): void
{
    [$datos, $errores] = datos_cliente();
    if ($errores) {
        recordar_formulario($errores);
        redirigir('/clientes/nuevo');
    }
    $id = insertar('clientes', $datos + ['creado' => date('Y-m-d H:i:s')]);
    // Primer contacto opcional en el mismo formulario.
    if (entrada('contacto_nombre') !== '') {
        insertar('cliente_contactos', [
            'cliente_id' => $id, 'nombre' => mb_substr(entrada('contacto_nombre'), 0, 190), 'cargo' => mb_substr(entrada('contacto_cargo'), 0, 120),
            'telefono' => mb_substr(entrada('contacto_telefono'), 0, 40), 'correo' => mb_substr(entrada('contacto_correo'), 0, 190), 'orden' => 1,
        ]);
    }
    aviso('Contacto «' . $datos['nombre_comercial'] . '» creado.');
    redirigir('/clientes/' . $id);
}

/* ---------- Ficha ---------- */

function cliente_ver(int $id): void
{
    $c = cliente($id);
    $proyectos = filas('SELECT p.*, tp.nombre AS tipo_nombre FROM proyectos p JOIN tipos_proyecto tp ON tp.id = p.tipo_proyecto_id WHERE p.cliente_id = ? ORDER BY p.estado = \'terminado\', COALESCE(p.fecha_entrega, \'9999-12-31\'), p.id DESC', [$id]);
    $ids = array_column($proyectos, 'id');
    $presupuestos = filas('SELECT * FROM presupuestos WHERE cliente_id = ? ORDER BY fecha DESC, id DESC', [$id]);
    foreach ($presupuestos as &$pr) {
        $pr['total'] = calculo_presupuesto($pr, lineas_presupuesto((int) $pr['id']))['total'];
    }
    unset($pr);
    $minutos = $ids ? minutos_reales_por_proyecto($ids) : [];
    vista('clientes/ficha', [
        'titulo' => $c['nombre_comercial'],
        'seccion' => 'clientes',
        'c' => $c,
        'contactos' => filas('SELECT * FROM cliente_contactos WHERE cliente_id = ? ORDER BY orden, id', [$id]),
        'redes' => filas('SELECT * FROM cliente_redes WHERE cliente_id = ? ORDER BY orden, id', [$id]),
        'notas' => filas('SELECT n.*, p.nombre AS proyecto_nombre FROM cliente_notas n LEFT JOIN proyectos p ON p.id = n.proyecto_id WHERE n.cliente_id = ? ORDER BY n.creada DESC', [$id]),
        'documentos' => filas('SELECT d.*, p.nombre AS proyecto_nombre FROM cliente_documentos d LEFT JOIN proyectos p ON p.id = d.proyecto_id WHERE d.cliente_id = ? ORDER BY d.fecha DESC, d.id DESC', [$id]),
        'proyectos' => $proyectos,
        'minutosProyecto' => $minutos,
        'presupuestos' => $presupuestos,
        'propuestas' => filas('SELECT * FROM propuestas WHERE cliente_id = ? ORDER BY fecha DESC, id DESC', [$id]),
        'resumen' => resumen_contacto($proyectos, $presupuestos),
        'etiquetas' => etiquetas_en_uso(),
        'errores' => errores_formulario(),
    ]);
}

/** Minutos trabajados en cada proyecto: [proyecto_id => minutos]. */
function minutos_reales_por_proyecto(array $ids): array
{
    $ids = array_values(array_filter(array_map('intval', $ids)));
    if (!$ids) {
        return [];
    }
    $r = [];
    foreach (filas('SELECT t.proyecto_id, SUM(TIMESTAMPDIFF(SECOND, r.inicio, COALESCE(r.fin, NOW()))) AS s
        FROM registros_tiempo r JOIN tareas t ON t.id = r.tarea_id WHERE t.proyecto_id IN (' . implode(',', $ids) . ') GROUP BY t.proyecto_id') as $f) {
        $r[(int) $f['proyecto_id']] = intdiv((int) $f['s'], 60);
    }
    return $r;
}

/**
 * Cifras del contacto para el Resumen de la ficha. Importes sin IVA, de los presupuestos
 * (no hay facturas todavía). $presupuestos debe traer 'total'.
 */
function resumen_contacto(array $proyectos, array $presupuestos): array
{
    $anio = date('Y');
    $r = ['aceptado_anio' => 0.0, 'aceptado_total' => 0.0, 'pendiente' => 0.0, 'n_pendientes' => 0, 'entregas' => [],
        'minutos_anio' => 0, 'minutos_total' => 0, 'activos' => 0];
    foreach ($presupuestos as $p) {
        if ($p['estado'] === 'aceptado') {
            $r['aceptado_total'] += $p['total'];
            if (substr((string) $p['fecha'], 0, 4) === $anio) {
                $r['aceptado_anio'] += $p['total'];
            }
        } elseif ($p['estado'] === 'enviado') {
            $r['pendiente'] += $p['total'];
            $r['n_pendientes']++;
        }
    }
    foreach ($proyectos as $p) {
        if (in_array($p['estado'], ESTADOS_ACTIVOS, true)) {
            $r['activos']++;
            if ($p['fecha_entrega']) {
                $r['entregas'][] = $p;
            }
        }
    }
    usort($r['entregas'], fn ($a, $b) => strcmp($a['fecha_entrega'], $b['fecha_entrega']));
    $r['entregas'] = array_slice($r['entregas'], 0, 5);
    $ids = array_column($proyectos, 'id');
    $r['minutos_total'] = minutos_trabajados_proyectos($ids);
    $r['minutos_anio'] = minutos_trabajados_proyectos($ids, $anio . '-01-01 00:00:00');
    return $r;
}

function cliente_guardar(int $id): void
{
    cliente($id);
    [$datos, $errores] = datos_cliente();
    if ($errores) {
        recordar_formulario($errores);
        aviso('Revisa los campos marcados.', 'error');
        redirigir('/clientes/' . $id . '#datos');
    }
    actualizar('clientes', $id, $datos + ['actualizado' => date('Y-m-d H:i:s')]);
    aviso('Contacto guardado.');
    redirigir('/clientes/' . $id);
}

function cliente_archivar(int $id): void
{
    $c = cliente($id);
    $nuevo = (int) $c['archivado'] ? 0 : 1;
    actualizar('clientes', $id, ['archivado' => $nuevo]);
    aviso($nuevo ? 'Contacto archivado: ya no sale en la lista ni al crear proyectos.' : 'Contacto recuperado.');
    redirigir('/clientes/' . $id);
}

function cliente_borrar(int $id): void
{
    $c = cliente($id);
    if ((int) valor('SELECT COUNT(*) FROM proyectos WHERE cliente_id = ?', [$id]) > 0) {
        aviso('Este contacto tiene proyectos. Archívalo en lugar de borrarlo.', 'error');
        redirigir('/clientes/' . $id);
    }
    if ((int) valor('SELECT (SELECT COUNT(*) FROM presupuestos WHERE cliente_id = ?) + (SELECT COUNT(*) FROM propuestas WHERE cliente_id = ?)', [$id, $id]) > 0) {
        aviso('Este contacto tiene presupuestos o propuestas. Archívalo en lugar de borrarlo.', 'error');
        redirigir('/clientes/' . $id);
    }
    foreach (filas('SELECT archivo FROM cliente_documentos WHERE cliente_id = ?', [$id]) as $d) {
        @unlink(ruta_documento($id, $d['archivo']));
    }
    consulta('DELETE FROM clientes WHERE id = ?', [$id]);
    aviso('Contacto «' . $c['nombre_comercial'] . '» borrado.');
    redirigir('/clientes');
}

/* ---------- Contactos ---------- */

function datos_contacto(): array
{
    $correo = entrada('correo');
    $errores = [];
    if (entrada('nombre') === '') {
        $errores[] = 'El contacto necesita un nombre.';
    }
    if ($correo !== '' && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'El correo no parece válido.';
    }
    return [[
        'nombre' => mb_substr(entrada('nombre'), 0, 190), 'cargo' => mb_substr(entrada('cargo'), 0, 120),
        'telefono' => mb_substr(entrada('telefono'), 0, 40), 'correo' => mb_substr($correo, 0, 190),
    ], $errores];
}

function contacto_crear(int $clienteId): void
{
    cliente($clienteId);
    [$datos, $errores] = datos_contacto();
    if ($errores) {
        aviso(implode(' ', $errores), 'error');
        redirigir('/clientes/' . $clienteId . '#contactos');
    }
    insertar('cliente_contactos', $datos + ['cliente_id' => $clienteId, 'orden' => siguiente_orden('cliente_contactos', 'cliente_id', $clienteId)]);
    aviso('Contacto añadido.');
    redirigir('/clientes/' . $clienteId . '#contactos');
}

function contacto(int $id): array
{
    return fila('SELECT * FROM cliente_contactos WHERE id = ?', [$id]) ?? no_encontrado();
}

function contacto_guardar(int $id): void
{
    $k = contacto($id);
    [$datos, $errores] = datos_contacto();
    if ($errores) {
        aviso(implode(' ', $errores), 'error');
    } else {
        actualizar('cliente_contactos', $id, $datos);
        aviso('Contacto guardado.');
    }
    redirigir('/clientes/' . $k['cliente_id'] . '#contactos');
}

function contacto_borrar(int $id): void
{
    $k = contacto($id);
    consulta('DELETE FROM cliente_contactos WHERE id = ?', [$id]);
    aviso('Contacto borrado.');
    redirigir('/clientes/' . $k['cliente_id'] . '#contactos');
}

function contacto_mover(int $id): void
{
    $k = contacto($id);
    mover_orden('cliente_contactos', $id, entrada('direccion'), 'cliente_id', (int) $k['cliente_id']);
    redirigir('/clientes/' . $k['cliente_id'] . '#contactos');
}

/* ---------- Redes ---------- */

function normalizar_enlace(string $e): string
{
    $e = trim($e);
    if ($e !== '' && !preg_match('#^https?://#i', $e) && !str_starts_with($e, '@')) {
        $e = 'https://' . $e;
    }
    return mb_substr($e, 0, 255);
}

function red_crear(int $clienteId): void
{
    cliente($clienteId);
    $plataforma = mb_substr(entrada('plataforma'), 0, 60);
    $enlace = normalizar_enlace(entrada('enlace'));
    if ($plataforma === '' || $enlace === '') {
        aviso('Elige la plataforma y escribe el enlace o el usuario.', 'error');
        redirigir('/clientes/' . $clienteId . '#redes');
    }
    insertar('cliente_redes', ['cliente_id' => $clienteId, 'plataforma' => $plataforma, 'enlace' => $enlace, 'orden' => siguiente_orden('cliente_redes', 'cliente_id', $clienteId)]);
    aviso('Red añadida.');
    redirigir('/clientes/' . $clienteId . '#redes');
}

function red_borrar(int $id): void
{
    $r = fila('SELECT * FROM cliente_redes WHERE id = ?', [$id]) ?? no_encontrado();
    consulta('DELETE FROM cliente_redes WHERE id = ?', [$id]);
    aviso('Red borrada.');
    redirigir('/clientes/' . $r['cliente_id'] . '#redes');
}

/** Enlace seguro para pintar: solo http(s). Un @usuario se muestra como texto. */
function enlace_seguro(string $e): ?string
{
    return preg_match('#^https?://#i', $e) ? $e : null;
}

/* ---------- Notas ---------- */

function proyecto_de_cliente(int $clienteId, int $proyectoId): ?int
{
    if ($proyectoId <= 0) {
        return null;
    }
    return valor('SELECT id FROM proyectos WHERE id = ? AND cliente_id = ?', [$proyectoId, $clienteId]) ? $proyectoId : null;
}

function nota_crear(int $clienteId): void
{
    cliente($clienteId);
    $texto = entrada('texto');
    if ($texto === '') {
        aviso('La nota está vacía.', 'error');
        redirigir('/clientes/' . $clienteId . '#notas');
    }
    insertar('cliente_notas', ['cliente_id' => $clienteId, 'proyecto_id' => proyecto_de_cliente($clienteId, entrada_int('proyecto_id')), 'texto' => $texto, 'creada' => date('Y-m-d H:i:s')]);
    aviso('Nota guardada.');
    redirigir(entrada('volver') === 'proyecto' && entrada_int('proyecto_id') ? '/proyectos/' . entrada_int('proyecto_id') . '#notas' : '/clientes/' . $clienteId . '#notas');
}

function nota(int $id): array
{
    return fila('SELECT * FROM cliente_notas WHERE id = ?', [$id]) ?? no_encontrado();
}

function nota_guardar(int $id): void
{
    $n = nota($id);
    $texto = entrada('texto');
    if ($texto === '') {
        aviso('La nota no puede quedar vacía. Para quitarla, bórrala.', 'error');
    } else {
        $proyecto = $n['cliente_id'] ? proyecto_de_cliente((int) $n['cliente_id'], isset($_POST['proyecto_id']) ? entrada_int('proyecto_id') : (int) $n['proyecto_id']) : $n['proyecto_id'];
        actualizar('cliente_notas', $id, ['texto' => $texto, 'proyecto_id' => $proyecto, 'actualizada' => date('Y-m-d H:i:s')]);
        aviso('Nota guardada.');
    }
    redirigir(volver_de($n, 'nota-' . $id));
}

function nota_borrar(int $id): void
{
    $n = nota($id);
    consulta('DELETE FROM cliente_notas WHERE id = ?', [$id]);
    aviso('Nota borrada.');
    redirigir(volver_de($n, 'notas'));
}

/* ---------- Documentos ---------- */

function ruta_documento(int $clienteId, string $archivo): string
{
    return carpeta_archivos('clientes/' . $clienteId) . '/' . basename($archivo);
}

/** Ruta en disco de un documento: en la carpeta de su cliente o, si no tiene, en la de su proyecto. */
function ruta_doc(array $d): string
{
    if ($d['cliente_id']) {
        return ruta_documento((int) $d['cliente_id'], $d['archivo']);
    }
    return carpeta_archivos('proyectos/' . (int) $d['proyecto_id']) . '/' . basename($d['archivo']);
}

/** A dónde volver tras tocar un documento o una nota: al proyecto si se pidió, si no al cliente. */
function volver_de(array $fila, string $ancla): string
{
    if ((entrada('volver') === 'proyecto' || !$fila['cliente_id']) && $fila['proyecto_id']) {
        return '/proyectos/' . $fila['proyecto_id'] . '#' . ($ancla === 'documentos' ? 'archivos' : $ancla);
    }
    return $fila['cliente_id'] ? '/clientes/' . $fila['cliente_id'] . '#' . $ancla : '/proyectos';
}

/** Los archivos que llegan en el campo «archivo», sea uno solo o varios (archivo[]). */
function archivos_subidos(): array
{
    $f = $_FILES['archivo'] ?? null;
    if (!$f) {
        return [];
    }
    if (!is_array($f['name'])) {
        return [$f];
    }
    $lista = [];
    foreach (array_keys($f['name']) as $i) {
        $lista[] = ['name' => $f['name'][$i], 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
    }
    return $lista;
}

/** Nombre de carpeta limpio: sin barras ni espacios de más. Vacío = sin carpeta. */
function limpiar_carpeta(string $carpeta): string
{
    return mb_substr(trim(preg_replace('/\s+/u', ' ', str_replace(['/', '\\'], ' ', $carpeta))), 0, 120);
}

/**
 * Guarda los archivos subidos como documentos del cliente y/o del proyecto. Devuelve [guardados, errores, ids].
 * Con un solo archivo se respeta el nombre escrito; con varios, cada uno se llama como su archivo.
 */
function guardar_archivos_subidos(?int $clienteId, ?int $proyectoId, string $carpeta): array
{
    $lista = archivos_subidos();
    $guardados = [];
    $errores = [];
    $ids = [];
    if (!$lista || (count($lista) === 1 && ($lista[0]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE)) {
        return [[], ['Elige un archivo.']];
    }
    $tipo = entrada('tipo');
    if (!isset(TIPOS_DOCUMENTO[$tipo])) {
        $tipo = 'otro';
    }
    $fecha = entrada('fecha') ?: date('Y-m-d');
    if (!DateTimeImmutable::createFromFormat('!Y-m-d', $fecha)) {
        $fecha = date('Y-m-d');
    }
    $dir = $clienteId ? carpeta_archivos('clientes/' . $clienteId) : carpeta_archivos('proyectos/' . $proyectoId);
    foreach ($lista as $f) {
        $original = mb_substr(basename((string) $f['name']), 0, 255);
        if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $errores[] = match ($f['error']) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => "«$original» pasa del tamaño máximo que admite el servidor (" . ini_get('upload_max_filesize') . ').',
                UPLOAD_ERR_NO_FILE => 'Falta un archivo.',
                default => "No se ha podido subir «$original».",
            };
            continue;
        }
        if ($f['size'] > MAX_DOCUMENTO_BYTES) {
            $errores[] = "«$original» pasa de 50 MB.";
            continue;
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) ?: 'application/octet-stream';
        if (!isset(MIME_DOCUMENTO[$mime])) {
            $errores[] = "«$original»: ese tipo de archivo no se admite ($mime). Valen PDF, imágenes, documentos de Office u OpenOffice, ZIP, TXT, CSV, AI y PSD.";
            continue;
        }
        $nombre = (count($lista) === 1 ? mb_substr(entrada('nombre'), 0, 190) : '') ?: (mb_substr(pathinfo($original, PATHINFO_FILENAME), 0, 190) ?: 'Documento');
        $archivo = date('Ymd') . '-' . bin2hex(random_bytes(8)) . '.' . MIME_DOCUMENTO[$mime];
        if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $archivo)) {
            $errores[] = "No se ha podido guardar «$original» en el servidor.";
            continue;
        }
        $ids[] = insertar('cliente_documentos', [
            'cliente_id' => $clienteId,
            'proyecto_id' => $proyectoId,
            'carpeta' => $carpeta,
            'nombre' => $nombre, 'tipo' => $tipo, 'fecha' => $fecha, 'estado' => mb_substr(entrada('estado'), 0, 40),
            'archivo' => $archivo, 'nombre_original' => $original, 'mime' => $mime, 'tamano' => (int) $f['size'],
            'subido' => date('Y-m-d H:i:s'),
        ]);
        $guardados[] = $nombre;
    }
    return [$guardados, $errores, $ids];
}

/** Aviso tras subir: cuántos se guardaron y qué falló. */
function avisar_subida(array $guardados, array $errores): void
{
    if ($guardados) {
        aviso(count($guardados) === 1 ? 'Documento «' . $guardados[0] . '» guardado.' : count($guardados) . ' archivos guardados.');
    }
    if ($errores) {
        aviso(implode(' ', $errores), 'error');
    }
}

function documento_subir(int $clienteId): void
{
    cliente($clienteId);
    [$guardados, $errores] = guardar_archivos_subidos($clienteId, proyecto_de_cliente($clienteId, entrada_int('proyecto_id')), limpiar_carpeta(entrada('carpeta')));
    avisar_subida($guardados, $errores);
    redirigir('/clientes/' . $clienteId . '#documentos');
}

function documento(int $id): array
{
    return fila('SELECT * FROM cliente_documentos WHERE id = ?', [$id]) ?? no_encontrado('Este documento no existe.');
}

function documento_guardar(int $id): void
{
    $d = documento($id);
    $tipo = entrada('tipo');
    $fecha = entrada('fecha');
    actualizar('cliente_documentos', $id, [
        'nombre' => mb_substr(entrada('nombre'), 0, 190) ?: $d['nombre'],
        'tipo' => isset(TIPOS_DOCUMENTO[$tipo]) ? $tipo : $d['tipo'],
        'fecha' => DateTimeImmutable::createFromFormat('!Y-m-d', $fecha) ? $fecha : $d['fecha'],
        'estado' => mb_substr(entrada('estado'), 0, 40),
        'proyecto_id' => $d['cliente_id'] ? proyecto_de_cliente((int) $d['cliente_id'], entrada_int('proyecto_id')) : $d['proyecto_id'],
        'carpeta' => isset($_POST['carpeta']) ? limpiar_carpeta(entrada('carpeta')) : $d['carpeta'],
    ]);
    aviso('Documento guardado.');
    redirigir(volver_de($d, 'documentos'));
}

function documento_borrar(int $id): void
{
    $d = documento($id);
    consulta('DELETE FROM cliente_documentos WHERE id = ?', [$id]);
    @unlink(ruta_doc($d));
    aviso('Documento borrado.');
    redirigir(volver_de($d, 'documentos'));
}

function documento_descargar(int $id): void
{
    $d = documento($id);
    $ruta = ruta_doc($d);
    if (!is_file($ruta)) {
        no_encontrado('El archivo no está en el servidor.');
    }
    // PDF e imágenes se abren en el navegador; el resto se descarga.
    $enLinea = in_array($d['mime'], ['application/pdf', 'image/png', 'image/jpeg', 'image/webp', 'image/gif'], true);
    $nombre = $d['nombre_original'] ?: ($d['nombre'] . '.' . pathinfo($d['archivo'], PATHINFO_EXTENSION));
    $ascii = preg_replace('/[^A-Za-z0-9._-]+/', '_', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $nombre) ?: 'documento');
    header('Content-Type: ' . $d['mime']);
    header('Content-Length: ' . filesize($ruta));
    header('Content-Disposition: ' . ($enLinea ? 'inline' : 'attachment') . '; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($nombre));
    header('Cache-Control: private, no-store');
    // Sin 'sandbox': el visor de PDF de Chrome no abre con él. Solo PDF e imágenes se muestran en línea.
    header("Content-Security-Policy: default-src 'none'; img-src 'self'; object-src 'self'");
    readfile($ruta);
}

function tamano_legible(int $bytes): string
{
    if ($bytes < 1024 * 1024) {
        return max(1, (int) round($bytes / 1024)) . ' KB';
    }
    return number_format($bytes / 1024 / 1024, 1, ',', '.') . ' MB';
}
