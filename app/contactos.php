<?php
declare(strict_types=1);

// Contactos (plan de mejoras · fase 2): tipos, etiquetas, dirección y lectura de CSV para importar.

const TIPOS_CONTACTO = ['cliente' => 'Cliente', 'proveedor' => 'Proveedor'];

/** Campos a los que se puede llevar cada columna del CSV al importar. */
const CAMPOS_IMPORTAR = [
    'nombre_comercial' => 'Nombre',
    'razon_social' => 'Razón social',
    'nif' => 'NIF/CIF',
    'tipo_contacto' => 'Tipo (cliente o proveedor)',
    'correo' => 'Email',
    'telefono' => 'Teléfono',
    'movil' => 'Móvil',
    'web' => 'Web',
    'direccion' => 'Calle',
    'codigo_postal' => 'Código postal',
    'poblacion' => 'Población',
    'provincia' => 'Provincia',
    'pais' => 'País',
    'etiquetas' => 'Etiquetas',
    'notas' => 'Notas',
    'contacto_nombre' => 'Persona de contacto',
];

const MAX_FILAS_IMPORTAR = 5000;
const MAX_BYTES_IMPORTAR = 5 * 1024 * 1024;

/** NIF sin espacios, guiones ni puntos, en mayúsculas. */
function normalizar_nif(string $nif): string
{
    return mb_strtoupper(preg_replace('/[\s.\-]+/u', '', $nif) ?? '');
}

/** DNI (8 cifras y letra) o NIE (X, Y o Z, 7 cifras y letra): es una persona. El resto, empresa. */
function es_nif_persona(string $nif): bool
{
    return (bool) preg_match('/^([0-9]{8}|[XYZ][0-9]{7})[A-Z]$/', normalizar_nif($nif));
}

/** «diseño, Web ,web» → ['diseño', 'Web']: sin vacías ni repetidas (sin distinguir mayúsculas). */
function etiquetas_lista(string $texto): array
{
    $lista = [];
    foreach (preg_split('/[,;|]+/u', $texto) ?: [] as $t) {
        $t = mb_substr(trim(preg_replace('/\s+/u', ' ', $t) ?? ''), 0, 40);
        if ($t !== '' && !isset($lista[mb_strtolower($t)])) {
            $lista[mb_strtolower($t)] = $t;
        }
    }
    return array_values($lista);
}

function etiquetas_texto(string $texto): string
{
    return mb_substr(implode(', ', etiquetas_lista($texto)), 0, 500);
}

/** Todas las etiquetas en uso, para sugerirlas y filtrar. */
function etiquetas_en_uso(): array
{
    $todas = [];
    foreach (filas("SELECT etiquetas FROM clientes WHERE etiquetas <> ''") as $f) {
        foreach (etiquetas_lista($f['etiquetas']) as $t) {
            $todas[mb_strtolower($t)] = $t;
        }
    }
    uasort($todas, 'strcoll');
    return array_values($todas);
}

function etiquetas_html(string $texto): string
{
    $html = '';
    foreach (etiquetas_lista($texto) as $t) {
        $html .= '<span class="etiqueta-contacto etiqueta-contacto--' . tono_avatar($t) . '">' . e($t) . '</span>';
    }
    return $html;
}

/** Dirección en varias líneas: calle / CP población (provincia) / país. */
function direccion_completa(array $c): string
{
    $lineas = [trim((string) ($c['direccion'] ?? ''))];
    $ciudad = trim(trim((string) ($c['codigo_postal'] ?? '')) . ' ' . trim((string) ($c['poblacion'] ?? '')));
    $provincia = trim((string) ($c['provincia'] ?? ''));
    if ($provincia !== '' && mb_strtolower($provincia) !== mb_strtolower(trim((string) ($c['poblacion'] ?? '')))) {
        $ciudad .= $ciudad !== '' ? ' (' . $provincia . ')' : $provincia;
    }
    $lineas[] = $ciudad;
    $lineas[] = trim((string) ($c['pais'] ?? ''));
    return implode("\n", array_filter($lineas, fn ($l) => $l !== ''));
}

/** ¿Puede tener WhatsApp? Móvil español (6 o 7 y 9 cifras) o número extranjero con prefijo. */
function es_movil(string $telefono): bool
{
    $t = preg_replace('/[^\d+]/', '', $telefono) ?? '';
    $t = preg_replace('/^(\+|00)34/', '', $t) ?? '';
    if (preg_match('/^(\+|00)/', $t)) {
        return true;
    }
    return (bool) preg_match('/^[67]\d{8}$/', $t);
}

/**
 * Correo, teléfono para llamar y móvil para WhatsApp: los del contacto o, si no los tiene,
 * los de su primera persona de contacto que los tenga.
 */
function medios_contacto(array $c, array $personas): array
{
    $correo = trim((string) ($c['correo'] ?? ''));
    $movil = trim((string) ($c['movil'] ?? ''));
    $telefono = trim((string) ($c['telefono'] ?? ''));
    if ($movil === '' && es_movil($telefono)) {
        $movil = $telefono;
    }
    foreach ($personas as $k) {
        $correo = $correo ?: trim((string) $k['correo']);
        $telefono = $telefono ?: trim((string) $k['telefono']);
        if ($movil === '' && es_movil((string) $k['telefono'])) {
            $movil = trim((string) $k['telefono']);
        }
    }
    return ['correo' => $correo, 'telefono' => $telefono ?: $movil, 'movil' => $movil];
}

/* ---------- CSV ---------- */

/** Texto en UTF-8: si no lo es, se entiende como Windows-1252 (lo habitual al guardar CSV desde Excel). */
function texto_a_utf8(string $s): string
{
    if (str_starts_with($s, "\xEF\xBB\xBF")) {
        $s = substr($s, 3);
    }
    if (str_starts_with($s, "\xFF\xFE") || str_starts_with($s, "\xFE\xFF")) {
        $s = mb_convert_encoding(substr($s, 2), 'UTF-8', str_starts_with($s, "\xFF\xFE") ? 'UTF-16LE' : 'UTF-16BE');
    }
    return mb_check_encoding($s, 'UTF-8') ? $s : mb_convert_encoding($s, 'UTF-8', 'Windows-1252');
}

/** Separador más probable de la primera línea: punto y coma, coma o tabulador. */
function separador_csv(string $texto): string
{
    $primera = strtok($texto, "\r\n") ?: '';
    $cuentas = [';' => substr_count($primera, ';'), ',' => substr_count($primera, ','), "\t" => substr_count($primera, "\t")];
    arsort($cuentas);
    return (string) array_key_first($cuentas);
}

/**
 * Lee un CSV: ['cabeceras' => [...], 'filas' => [[...], ...], 'numeros' => [nº de fila en el archivo, ...]].
 * Las filas vacías se saltan y todas quedan con tantas celdas como cabeceras.
 */
function leer_csv(string $contenido): array
{
    $texto = texto_a_utf8($contenido);
    $sep = separador_csv($texto);
    $f = fopen('php://temp', 'r+');
    fwrite($f, $texto);
    rewind($f);
    $cabeceras = null;
    $filas = [];
    $numeros = [];
    $n = 0;
    while (($fila = fgetcsv($f, 0, $sep, '"', '')) !== false) {
        $n++;
        $fila = array_map(fn ($v) => trim((string) $v), $fila);
        if (implode('', $fila) === '') {
            continue;
        }
        if ($cabeceras === null) {
            $cabeceras = $fila;
            continue;
        }
        $filas[] = array_slice(array_pad($fila, count($cabeceras), ''), 0, count($cabeceras));
        $numeros[] = $n;
        if (count($filas) > MAX_FILAS_IMPORTAR) {
            break;
        }
    }
    fclose($f);
    return ['cabeceras' => $cabeceras ?? [], 'filas' => $filas, 'numeros' => $numeros];
}

/** Campo del planner que corresponde a una cabecera del CSV, o '' si no se reconoce. */
function adivinar_campo(string $cabecera): string
{
    $c = mb_strtolower(trim($cabecera));
    $c = strtr($c, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
    $c = trim(preg_replace('/[^a-z0-9]+/', ' ', $c) ?? '');
    $reglas = [
        'razon_social' => '/^(razon social|nombre fiscal|denominacion social|empresa fiscal)$/',
        'nombre_comercial' => '/^(nombre|nombre comercial|contacto|nombre del contacto|name|cliente|proveedor)$/',
        'nif' => '/^(nif|cif|nif cif|cif nif|dni|nie|id fiscal|vat|vat number|identificacion fiscal|codigo fiscal)$/',
        'tipo_contacto' => '/^(tipo|tipo de contacto|tipo contacto|type)$/',
        'correo' => '/^(email|e mail|correo|correo electronico|mail)$/',
        'movil' => '/^(movil|telefono movil|mobile|celular)$/',
        'telefono' => '/^(telefono|tel|telefono fijo|phone)$/',
        'web' => '/^(web|sitio web|pagina web|website|url)$/',
        'direccion' => '/^(direccion|calle|domicilio|address|direccion fiscal)$/',
        'codigo_postal' => '/^(codigo postal|cp|c p|postal code|zip)$/',
        'poblacion' => '/^(poblacion|ciudad|localidad|municipio|city)$/',
        'provincia' => '/^(provincia|region|estado|state)$/',
        'pais' => '/^(pais|country)$/',
        'etiquetas' => '/^(etiquetas|tags|etiqueta)$/',
        'notas' => '/^(notas|nota|observaciones|comentarios|notes)$/',
        'contacto_nombre' => '/^(persona de contacto|persona contacto)$/',
    ];
    foreach ($reglas as $campo => $patron) {
        if (preg_match($patron, $c)) {
            return $campo;
        }
    }
    return '';
}

/** Datos de un contacto a partir de una fila del CSV y del mapa columna → campo. */
function contacto_desde_fila(array $fila, array $mapa): array
{
    $d = array_fill_keys(array_keys(CAMPOS_IMPORTAR), '');
    foreach ($mapa as $i => $campo) {
        if (!isset($d[$campo]) || !isset($fila[$i]) || $fila[$i] === '') {
            continue;
        }
        // Varias columnas al mismo campo: etiquetas y notas se suman; en el resto vale la primera con dato.
        if ($d[$campo] === '') {
            $d[$campo] = $fila[$i];
        } elseif ($campo === 'etiquetas') {
            $d[$campo] .= ', ' . $fila[$i];
        } elseif ($campo === 'notas') {
            $d[$campo] .= "\n" . $fila[$i];
        }
    }
    if ($d['nombre_comercial'] === '') {
        $d['nombre_comercial'] = $d['razon_social'];
    }
    $tipo = mb_strtolower($d['tipo_contacto']);
    $d['tipo_contacto'] = str_contains($tipo, 'proveedor') || str_contains($tipo, 'acreedor') || str_contains($tipo, 'supplier') ? 'proveedor' : 'cliente';
    $d['nif'] = mb_substr(normalizar_nif($d['nif']), 0, 30);
    $d['persona'] = es_nif_persona($d['nif']) ? 1 : 0;
    $d['etiquetas'] = etiquetas_texto($d['etiquetas']);
    $d['web'] = mb_substr($d['web'], 0, 190);
    foreach (['nombre_comercial' => 190, 'razon_social' => 190, 'correo' => 190, 'telefono' => 40, 'movil' => 40, 'codigo_postal' => 20, 'poblacion' => 120, 'provincia' => 120, 'pais' => 120, 'contacto_nombre' => 190] as $campo => $max) {
        $d[$campo] = mb_substr($d[$campo], 0, $max);
    }
    if ($d['correo'] !== '' && !filter_var($d['correo'], FILTER_VALIDATE_EMAIL)) {
        $d['notas'] = trim($d['notas'] . "\nEmail (no válido al importar): " . $d['correo']);
        $d['correo'] = '';
    }
    return $d;
}

/**
 * Posible duplicado de un contacto: el id del que ya existe con el mismo NIF o, si no tiene NIF,
 * con el mismo nombre. $existentes: ['nif' => [NIF => id], 'nombre' => [nombre en minúsculas => id]].
 */
function buscar_duplicado(array $d, array $existentes): ?int
{
    if ($d['nif'] !== '') {
        return $existentes['nif'][$d['nif']] ?? null;
    }
    return $existentes['nombre'][mb_strtolower(trim($d['nombre_comercial']))] ?? null;
}

function contactos_existentes(): array
{
    $e = ['nif' => [], 'nombre' => []];
    foreach (filas('SELECT id, nif, nombre_comercial FROM clientes ORDER BY id') as $c) {
        $nif = normalizar_nif((string) $c['nif']);
        if ($nif !== '') {
            $e['nif'][$nif] ??= (int) $c['id'];
        }
        $e['nombre'][mb_strtolower(trim($c['nombre_comercial']))] ??= (int) $c['id'];
    }
    return $e;
}
