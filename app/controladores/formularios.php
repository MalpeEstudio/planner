<?php
declare(strict_types=1);

// Plan de mejoras · fase 8: formularios (briefings, cuestionarios…) hechos con Adobe u otra herramienta.
// La app no los rellena ni lee sus respuestas: guarda el enlace, ayuda a enviarlo y guarda la respuesta en Archivos.

const ESTADOS_FORMULARIO = ['pendiente' => 'Por enviar', 'enviado' => 'Enviado', 'recibido' => 'Recibido'];

/** Biblioteca de formularios, con cuántos proyectos usan cada uno. */
function formularios_biblioteca(): array
{
    return filas('SELECT f.*, tp.nombre AS tipo_nombre, (SELECT COUNT(*) FROM proyecto_formularios pf WHERE pf.formulario_id = f.id) AS usos
                  FROM formularios f LEFT JOIN tipos_proyecto tp ON tp.id = f.tipo_proyecto_id ORDER BY f.orden, f.id');
}

/** Enlace válido: http o https. Devuelve '' si no lo es. */
function leer_enlace_formulario(string $enlace): string
{
    $enlace = trim($enlace);
    if ($enlace !== '' && !preg_match('#^[a-z][a-z0-9+.-]*:#i', $enlace)) {
        $enlace = 'https://' . $enlace; // Pegado sin «https://».
    }
    return $enlace !== '' && mb_strlen($enlace) <= 1000 && filter_var($enlace, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $enlace) ? $enlace : '';
}

function formularios_ver(): void
{
    vista('formularios/ver', [
        'titulo' => 'Formularios',
        'seccion' => 'formularios',
        'formularios' => formularios_biblioteca(),
        'tipos' => ['' => 'Cualquier proyecto'] + array_column(filas("SELECT id, nombre FROM tipos_proyecto WHERE clave <> 'propio' OR clave IS NULL ORDER BY orden, id"), 'nombre', 'id'),
    ]);
}

function datos_formulario(): array
{
    $datos = [
        'nombre' => mb_substr(entrada('nombre'), 0, 190),
        'descripcion' => mb_substr(entrada('descripcion'), 0, 2000) ?: null,
        'enlace' => leer_enlace_formulario(entrada('enlace')),
        'tipo_proyecto_id' => entrada_int('tipo_proyecto_id') ?: null,
    ];
    if ($datos['tipo_proyecto_id'] && !valor('SELECT id FROM tipos_proyecto WHERE id = ?', [$datos['tipo_proyecto_id']])) {
        $datos['tipo_proyecto_id'] = null;
    }
    $errores = [];
    if ($datos['nombre'] === '') {
        $errores[] = 'Pon un nombre.';
    }
    if ($datos['enlace'] === '') {
        $errores[] = 'Pega el enlace del formulario (empieza por https://).';
    }
    return [$datos, $errores];
}

function formulario_crear(): void
{
    [$datos, $errores] = datos_formulario();
    if ($errores) {
        aviso(implode(' ', $errores), 'error');
        redirigir('/formularios#nuevo');
    }
    insertar('formularios', $datos + ['orden' => siguiente_orden('formularios'), 'creado' => date('Y-m-d H:i:s')]);
    aviso('Formulario «' . $datos['nombre'] . '» añadido a la biblioteca.');
    redirigir('/formularios');
}

function formulario_guardar(int $id): void
{
    fila('SELECT id FROM formularios WHERE id = ?', [$id]) ?? no_encontrado();
    [$datos, $errores] = datos_formulario();
    if ($errores) {
        aviso(implode(' ', $errores), 'error');
        redirigir('/formularios#formulario-' . $id);
    }
    actualizar('formularios', $id, $datos);
    // Los proyectos que aún no lo han enviado usan el nombre y el enlace nuevos.
    consulta("UPDATE proyecto_formularios SET nombre = ?, enlace = ? WHERE formulario_id = ? AND estado = 'pendiente'", [$datos['nombre'], $datos['enlace'], $id]);
    aviso('Formulario guardado.');
    redirigir('/formularios');
}

function formulario_borrar(int $id): void
{
    $f = fila('SELECT * FROM formularios WHERE id = ?', [$id]) ?? no_encontrado();
    consulta('DELETE FROM formularios WHERE id = ?', [$id]);
    aviso('Formulario «' . $f['nombre'] . '» quitado de la biblioteca. Los proyectos que lo tenían lo conservan.');
    redirigir('/formularios');
}

function formulario_mover(int $id): void
{
    mover_orden('formularios', $id, entrada('direccion'));
    redirigir('/formularios');
}

/* ---------- Formularios de un proyecto ---------- */

/** Formularios del proyecto, con el archivo de la respuesta si lo hay. */
function formularios_de_proyecto(int $proyectoId): array
{
    return filas('SELECT pf.*, d.nombre AS documento_nombre, f.descripcion
                  FROM proyecto_formularios pf
                  LEFT JOIN cliente_documentos d ON d.id = pf.documento_id
                  LEFT JOIN formularios f ON f.id = pf.formulario_id
                  WHERE pf.proyecto_id = ? ORDER BY pf.orden, pf.id', [$proyectoId]);
}

/** Formularios de la biblioteca que se sugieren al proyecto: los de su tipo o de los tipos de sus servicios, sin los que ya tiene. */
function formularios_sugeridos(array $p): array
{
    $tipos = array_map('intval', array_column(filas('SELECT DISTINCT tipo_proyecto_id FROM proyecto_servicios WHERE proyecto_id = ?', [$p['id']]), 'tipo_proyecto_id'));
    $tipos[] = (int) $p['tipo_proyecto_id'];
    $ya = array_map('intval', array_column(filas('SELECT formulario_id FROM proyecto_formularios WHERE proyecto_id = ? AND formulario_id IS NOT NULL', [$p['id']]), 'formulario_id'));
    return array_values(array_filter(formularios_biblioteca(), fn ($f) => !in_array((int) $f['id'], $ya, true)
        && (!$f['tipo_proyecto_id'] || in_array((int) $f['tipo_proyecto_id'], $tipos, true))));
}

function proyecto_formulario(int $id): array
{
    return fila('SELECT * FROM proyecto_formularios WHERE id = ?', [$id]) ?? no_encontrado();
}

/** Texto del correo para enviar el formulario al cliente. */
function enlace_correo_formulario(array $pf, array $p, string $correo): string
{
    $asunto = $pf['nombre'] . ' · ' . $p['nombre'];
    $cuerpo = "Hola:\n\nPara empezar con «" . $p['nombre'] . "» necesitamos que rellenes este formulario:\n\n"
        . $pf['enlace'] . "\n\nGracias.";
    return 'mailto:' . rawurlencode($correo) . '?subject=' . rawurlencode($asunto) . '&body=' . rawurlencode($cuerpo);
}

function proyecto_formulario_anadir(int $proyectoId): void
{
    proyecto($proyectoId);
    $volver = '/proyectos/' . $proyectoId . '#formularios';
    $ids = array_filter(array_map('intval', (array) ($_POST['formularios'] ?? [])));
    $anadidos = 0;
    foreach ($ids as $fid) {
        $f = fila('SELECT * FROM formularios WHERE id = ?', [$fid]);
        if (!$f || valor('SELECT id FROM proyecto_formularios WHERE proyecto_id = ? AND formulario_id = ?', [$proyectoId, $fid])) {
            continue;
        }
        insertar('proyecto_formularios', ['proyecto_id' => $proyectoId, 'formulario_id' => $fid, 'nombre' => $f['nombre'], 'enlace' => $f['enlace'],
            'orden' => (int) valor('SELECT COALESCE(MAX(orden), 0) + 1 FROM proyecto_formularios WHERE proyecto_id = ?', [$proyectoId]), 'creado' => date('Y-m-d H:i:s')]);
        $anadidos++;
    }
    // Uno suelto, solo para este proyecto.
    $nombre = mb_substr(entrada('nombre'), 0, 190);
    $enlace = entrada('enlace');
    if ($nombre !== '' || $enlace !== '') {
        $enlace = leer_enlace_formulario($enlace);
        if ($nombre === '' || $enlace === '') {
            aviso('Para un formulario suelto escribe el nombre y pega su enlace (https://…).', 'error');
            redirigir($volver);
        }
        insertar('proyecto_formularios', ['proyecto_id' => $proyectoId, 'formulario_id' => null, 'nombre' => $nombre, 'enlace' => $enlace,
            'orden' => (int) valor('SELECT COALESCE(MAX(orden), 0) + 1 FROM proyecto_formularios WHERE proyecto_id = ?', [$proyectoId]), 'creado' => date('Y-m-d H:i:s')]);
        $anadidos++;
    }
    aviso($anadidos ? ($anadidos === 1 ? 'Formulario añadido al proyecto.' : $anadidos . ' formularios añadidos al proyecto.') : 'Marca algún formulario o escribe uno suelto.', $anadidos ? 'ok' : 'error');
    redirigir($volver);
}

function proyecto_formulario_estado(int $id): void
{
    $pf = proyecto_formulario($id);
    $estado = entrada('estado');
    $volver = ruta_volver('/proyectos/' . $pf['proyecto_id'] . '#formularios');
    if (!isset(ESTADOS_FORMULARIO[$estado])) {
        redirigir($volver);
    }
    $ahora = date('Y-m-d H:i:s');
    actualizar('proyecto_formularios', $id, [
        'estado' => $estado,
        'enviado' => $estado === 'pendiente' ? null : ($pf['enviado'] ?: $ahora),
        'recibido' => $estado === 'recibido' ? ($pf['recibido'] ?: $ahora) : null,
    ]);
    aviso('«' . $pf['nombre'] . '»: ' . mb_strtolower(ESTADOS_FORMULARIO[$estado]) . '.');
    redirigir($volver);
}

/** Sube la respuesta (PDF, documento…) a Archivos, carpeta «Formularios», y marca el formulario como recibido. */
function proyecto_formulario_respuesta(int $id): void
{
    $pf = proyecto_formulario($id);
    $p = proyecto((int) $pf['proyecto_id']);
    if (entrada('tipo') === '') {
        $_POST['tipo'] = 'briefing';
    }
    if (entrada('nombre') === '') {
        $_POST['nombre'] = 'Respuesta · ' . $pf['nombre'];
    }
    [$guardados, $errores, $docs] = guardar_archivos_subidos($p['cliente_id'] ? (int) $p['cliente_id'] : null, (int) $p['id'], 'Formularios');
    if ($docs) {
        $ahora = date('Y-m-d H:i:s');
        actualizar('proyecto_formularios', $id, ['estado' => 'recibido', 'documento_id' => end($docs), 'enviado' => $pf['enviado'] ?: $ahora, 'recibido' => $pf['recibido'] ?: $ahora]);
        aviso('Respuesta guardada en Archivos (carpeta «Formularios») y formulario marcado como recibido.' . ($errores ? ' ' . implode(' ', $errores) : ''));
    } else {
        aviso(implode(' ', $errores) ?: 'Elige el archivo de la respuesta.', 'error');
    }
    redirigir('/proyectos/' . $p['id'] . '#formularios');
}

function proyecto_formulario_guardar(int $id): void
{
    $pf = proyecto_formulario($id);
    $nombre = mb_substr(entrada('nombre'), 0, 190);
    $enlace = leer_enlace_formulario(entrada('enlace'));
    if ($nombre === '' || $enlace === '') {
        aviso('El formulario necesita nombre y enlace (https://…).', 'error');
    } else {
        actualizar('proyecto_formularios', $id, ['nombre' => $nombre, 'enlace' => $enlace, 'nota' => mb_substr(entrada('nota'), 0, 255) ?: null]);
        aviso('Formulario guardado.');
    }
    redirigir('/proyectos/' . $pf['proyecto_id'] . '#formularios');
}

function proyecto_formulario_quitar(int $id): void
{
    $pf = proyecto_formulario($id);
    consulta('DELETE FROM proyecto_formularios WHERE id = ?', [$id]);
    aviso('«' . $pf['nombre'] . '» quitado del proyecto.' . ($pf['documento_id'] ? ' La respuesta sigue en Archivos.' : ''));
    redirigir('/proyectos/' . $pf['proyecto_id'] . '#formularios');
}

function proyecto_formulario_mover(int $id): void
{
    $pf = proyecto_formulario($id);
    mover_orden('proyecto_formularios', $id, entrada('direccion'), 'proyecto_id', (int) $pf['proyecto_id']);
    redirigir('/proyectos/' . $pf['proyecto_id'] . '#formularios');
}
