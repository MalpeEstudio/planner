<?php
declare(strict_types=1);

// Importar contactos desde un CSV o un Excel (.xlsx), por ejemplo la exportación de contactos de Holded.
// 1 subir el archivo · 2 elegir a qué campo va cada columna · 3 revisar duplicados · 4 importar.
// El archivo se guarda en storage hasta que se importa o se cancela.

function carpeta_importar(): string
{
    return carpeta_archivos('importar');
}

/** Ruta del CSV subido a partir de su clave, o null si la clave no vale o el archivo ya no está. */
function archivo_importar(string $clave): ?string
{
    if (!preg_match('/^[a-f0-9]{32}$/', $clave)) {
        return null;
    }
    $ruta = carpeta_importar() . '/' . $clave . '.dat';
    return is_file($ruta) ? $ruta : null;
}

/** Borra los CSV a medio importar de hace más de un día. */
function limpiar_importaciones(): void
{
    foreach (glob(carpeta_importar() . '/*.dat') ?: [] as $f) {
        if (filemtime($f) < time() - 86400) {
            @unlink($f);
        }
    }
}

function importar_ver(): void
{
    $clave = (string) ($_GET['archivo'] ?? '');
    if ($clave === '') {
        vista('clientes/importar', ['titulo' => 'Importar contactos', 'seccion' => 'clientes', 'paso' => 1]);
        return;
    }
    $ruta = archivo_importar($clave) ?? importar_caducado();
    $csv = leer_csv((string) file_get_contents($ruta));
    vista('clientes/importar', [
        'titulo' => 'Importar contactos',
        'seccion' => 'clientes',
        'paso' => 2,
        'clave' => $clave,
        'nombre' => (string) ($_GET['nombre'] ?? ''),
        'csv' => $csv,
        'mapa' => array_map('adivinar_campo', $csv['cabeceras']),
    ]);
}

function importar_caducado(): never
{
    aviso('El archivo ya no está: vuelve a subirlo.', 'error');
    redirigir('/clientes/importar');
}

function importar_subir(): void
{
    limpiar_importaciones();
    $f = $_FILES['archivo'] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        aviso(($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE ? 'Elige un archivo CSV o Excel.' : 'No se ha podido subir el archivo.', 'error');
        redirigir('/clientes/importar');
    }
    if ($f['size'] > MAX_BYTES_IMPORTAR) {
        aviso('El archivo no puede pasar de 5 MB.', 'error');
        redirigir('/clientes/importar');
    }
    $contenido = (string) file_get_contents($f['tmp_name']);
    if (str_starts_with($contenido, "\xD0\xCF\x11\xE0")) {
        aviso('Es un Excel antiguo (.xls). Ábrelo y guárdalo como .xlsx o como CSV; luego súbelo.', 'error');
        redirigir('/clientes/importar');
    }
    try {
        $csv = leer_csv($contenido);
    } catch (RuntimeException $e) {
        aviso($e->getMessage(), 'error');
        redirigir('/clientes/importar');
    }
    if (count($csv['cabeceras']) < 2 || !$csv['filas']) {
        aviso('No se ha podido leer: el archivo necesita una fila con los nombres de las columnas y al menos un contacto debajo.', 'error');
        redirigir('/clientes/importar');
    }
    if (count($csv['filas']) > MAX_FILAS_IMPORTAR) {
        aviso('El archivo tiene más de ' . MAX_FILAS_IMPORTAR . ' contactos. Pártelo en varios.', 'error');
        redirigir('/clientes/importar');
    }
    $clave = bin2hex(random_bytes(16));
    file_put_contents(carpeta_importar() . '/' . $clave . '.dat', $contenido);
    redirigir('/clientes/importar?archivo=' . $clave . '&nombre=' . rawurlencode(mb_substr(basename((string) $f['name']), 0, 120)));
}

/** Mapa columna → campo enviado en el formulario (solo campos conocidos). */
function mapa_enviado(int $columnas): array
{
    $mapa = [];
    $enviado = (array) ($_POST['columna'] ?? []);
    for ($i = 0; $i < $columnas; $i++) {
        $campo = (string) ($enviado[$i] ?? '');
        $mapa[$i] = isset(CAMPOS_IMPORTAR[$campo]) ? $campo : '';
    }
    return $mapa;
}

/**
 * Lo que se va a hacer con cada fila: [['n' => nº de fila del archivo, 'datos' => ..., 'duplicado' => id|null,
 * 'repetido' => fila anterior del archivo con el mismo NIF o nombre|null, 'error' => texto|null], ...]
 */
function plan_importacion(array $filas, array $mapa, array $existentes, array $numeros = []): array
{
    $plan = [];
    $vistos = ['nif' => [], 'nombre' => []];
    foreach ($filas as $i => $fila) {
        // Una fila sin nombre y con una sola celda escrita es un pie o un título (Holded pone uno): se salta.
        if (count(array_filter($fila, fn ($v) => $v !== '')) <= 1 && contacto_desde_fila($fila, $mapa)['nombre_comercial'] === '') {
            continue;
        }
        $d = contacto_desde_fila($fila, $mapa);
        $n = $numeros[$i] ?? $i + 2; // nº de fila en el archivo (la 1 es la de cabeceras)
        $p = ['n' => $n, 'datos' => $d, 'duplicado' => null, 'repetido' => null, 'error' => null];
        if ($d['nombre_comercial'] === '') {
            $p['error'] = 'Sin nombre';
        } else {
            $p['duplicado'] = buscar_duplicado($d, $existentes);
            $p['repetido'] = buscar_duplicado($d, $vistos);
            if ($d['nif'] !== '') {
                $vistos['nif'][$d['nif']] ??= $n;
            } else {
                $vistos['nombre'][mb_strtolower(trim($d['nombre_comercial']))] ??= $n;
            }
        }
        $plan[] = $p;
    }
    return $plan;
}

function importar_revisar(): void
{
    $clave = entrada('archivo');
    $ruta = archivo_importar($clave) ?? importar_caducado();
    $csv = leer_csv((string) file_get_contents($ruta));
    $mapa = mapa_enviado(count($csv['cabeceras']));
    if (!in_array('nombre_comercial', $mapa, true) && !in_array('razon_social', $mapa, true)) {
        aviso('Elige qué columna es el Nombre (o la Razón social).', 'error');
        redirigir('/clientes/importar?archivo=' . $clave);
    }
    $plan = plan_importacion($csv['filas'], $mapa, contactos_existentes(), $csv['numeros']);
    $nombres = [];
    foreach ($plan as $p) {
        if ($p['duplicado']) {
            $nombres[$p['duplicado']] = true;
        }
    }
    vista('clientes/importar', [
        'titulo' => 'Importar contactos',
        'seccion' => 'clientes',
        'ancho' => true,
        'paso' => 3,
        'clave' => $clave,
        'mapa' => $mapa,
        'plan' => $plan,
        'existentes' => $nombres ? array_column(filas('SELECT id, nombre_comercial, nif FROM clientes WHERE id IN (' . implode(',', array_map('intval', array_keys($nombres))) . ')'), null, 'id') : [],
    ]);
}

function importar_confirmar(): void
{
    $clave = entrada('archivo');
    $ruta = archivo_importar($clave) ?? importar_caducado();
    $csv = leer_csv((string) file_get_contents($ruta));
    $mapa = mapa_enviado(count($csv['cabeceras']));
    $plan = plan_importacion($csv['filas'], $mapa, contactos_existentes(), $csv['numeros']);
    $acciones = (array) ($_POST['accion'] ?? []);
    $cuenta = ['creados' => 0, 'actualizados' => 0, 'omitidos' => 0];
    $ahora = date('Y-m-d H:i:s');
    transaccion(function () use ($plan, $acciones, &$cuenta, $ahora): void {
        foreach ($plan as $p) {
            $accion = (string) ($acciones[$p['n']] ?? '');
            if ($p['error'] || $accion === 'omitir' || (($p['duplicado'] || $p['repetido']) && $accion === '')) {
                $cuenta['omitidos']++;
                continue;
            }
            $d = $p['datos'];
            $persona = $d['contacto_nombre'];
            unset($d['contacto_nombre']);
            if ($p['duplicado'] && $accion === 'actualizar') {
                $id = $p['duplicado'];
                $actual = cliente($id);
                $cambios = array_filter($d, fn ($v, $k) => $v !== '' && !in_array($k, ['persona', 'tipo_contacto', 'creado'], true), ARRAY_FILTER_USE_BOTH);
                if (isset($cambios['etiquetas'])) {
                    $cambios['etiquetas'] = etiquetas_texto($actual['etiquetas'] . ',' . $cambios['etiquetas']);
                }
                if (isset($cambios['notas']) && trim((string) $actual['notas']) !== '' && !str_contains((string) $actual['notas'], $cambios['notas'])) {
                    $cambios['notas'] = trim($actual['notas'] . "\n\n" . $cambios['notas']);
                }
                actualizar('clientes', $id, $cambios + ['actualizado' => $ahora]);
                $cuenta['actualizados']++;
            } else {
                $d['creado'] = $d['creado'] ?: $ahora;
                $id = insertar('clientes', $d);
                $cuenta['creados']++;
            }
            if ($persona !== '' && !valor('SELECT id FROM cliente_contactos WHERE cliente_id = ? AND nombre = ?', [$id, $persona])) {
                insertar('cliente_contactos', ['cliente_id' => $id, 'nombre' => $persona, 'orden' => siguiente_orden('cliente_contactos', 'cliente_id', $id)]);
            }
        }
    });
    @unlink($ruta);
    aviso('Importación hecha: ' . $cuenta['creados'] . ' contactos nuevos, ' . $cuenta['actualizados'] . ' actualizados y ' . $cuenta['omitidos'] . ' sin importar.');
    redirigir('/clientes');
}

function importar_cancelar(): void
{
    $ruta = archivo_importar(entrada('archivo'));
    if ($ruta) {
        @unlink($ruta);
    }
    aviso('Importación cancelada.');
    redirigir('/clientes');
}
