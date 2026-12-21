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
    'persona' => 'Empresa o persona',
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
    'creado' => 'Fecha de alta',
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

/** Filas de un CSV: [[nº de fila, [celdas]], ...]. */
function filas_csv(string $contenido): array
{
    $texto = texto_a_utf8($contenido);
    $sep = separador_csv($texto);
    $f = fopen('php://temp', 'r+');
    fwrite($f, $texto);
    rewind($f);
    $filas = [];
    $n = 0;
    while (($fila = fgetcsv($f, 0, $sep, '"', '')) !== false) {
        $filas[] = [++$n, $fila];
        if ($n > MAX_FILAS_IMPORTAR + 50) {
            break;
        }
    }
    fclose($f);
    return $filas;
}

function es_xlsx(string $contenido): bool
{
    return str_starts_with($contenido, "PK\x03\x04");
}

/** Fecha de Excel (días desde 1899-12-30) a «AAAA-MM-DD HH:MM:SS». */
function fecha_excel(float $dias): string
{
    return gmdate('Y-m-d H:i:s', (int) round(($dias - 25569) * 86400));
}

/**
 * Filas de la primera hoja de un Excel (.xlsx): [[nº de fila, [celdas]], ...].
 * Los números enteros salen sin decimales (teléfonos, códigos postales) y las celdas con
 * formato de fecha, como «AAAA-MM-DD HH:MM:SS». Lanza RuntimeException si no se puede leer.
 */
function filas_xlsx(string $contenido): array
{
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('Este servidor no puede abrir archivos de Excel. Guárdalo como CSV y súbelo otra vez.');
    }
    $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
    file_put_contents($tmp, $contenido);
    $zip = new ZipArchive();
    try {
        if ($zip->open($tmp) !== true) {
            throw new RuntimeException('No se ha podido abrir el Excel.');
        }
        $leer = function (string $ruta) use ($zip): ?SimpleXMLElement {
            $xml = $zip->getFromName($ruta);
            return $xml === false ? null : (simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET) ?: null);
        };
        // Primera hoja según el libro y sus relaciones.
        $hoja = 'xl/worksheets/sheet1.xml';
        $libro = $leer('xl/workbook.xml');
        $rels = $leer('xl/_rels/workbook.xml.rels');
        if ($libro && $rels && isset($libro->sheets->sheet[0])) {
            $rid = (string) $libro->sheets->sheet[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            foreach ($rels->Relationship as $r) {
                if ((string) $r['Id'] === $rid) {
                    $destino = ltrim((string) $r['Target'], '/');
                    $hoja = str_starts_with($destino, 'xl/') ? $destino : 'xl/' . $destino;
                }
            }
        }
        $compartidos = [];
        if ($ss = $leer('xl/sharedStrings.xml')) {
            foreach ($ss->si as $si) {
                $compartidos[] = isset($si->t) ? (string) $si->t : implode('', array_map('strval', $si->xpath('.//*[local-name()="t"]') ?: []));
            }
        }
        // Estilos con formato de fecha (los de serie 14-22 y 45-47, y los propios con d, m o y).
        $esFecha = [];
        if ($st = $leer('xl/styles.xml')) {
            $propios = [];
            foreach ($st->numFmts->numFmt ?? [] as $nf) {
                $codigo = preg_replace('/"[^"]*"|\[[^\]]*\]/', '', (string) $nf['formatCode']);
                $propios[(int) $nf['numFmtId']] = (bool) preg_match('/[dmy]/i', (string) $codigo);
            }
            foreach ($st->cellXfs->xf ?? [] as $i => $xf) {
                $id = (int) $xf['numFmtId'];
                $esFecha[] = ($id >= 14 && $id <= 22) || ($id >= 45 && $id <= 47) || ($propios[$id] ?? false);
            }
        }
        $xml = $leer($hoja) ?? throw new RuntimeException('El Excel no tiene ninguna hoja.');
        $filas = [];
        foreach ($xml->sheetData->row as $row) {
            $n = (int) $row['r'];
            $celdas = [];
            foreach ($row->c as $c) {
                preg_match('/^([A-Z]+)/', (string) $c['r'], $m);
                $col = 0;
                foreach (str_split($m[1] ?? 'A') as $letra) {
                    $col = $col * 26 + ord($letra) - 64;
                }
                $tipo = (string) $c['t'];
                $v = (string) ($c->v ?? '');
                if ($tipo === 's') {
                    $v = $compartidos[(int) $v] ?? '';
                } elseif ($tipo === 'inlineStr') {
                    $v = implode('', array_map('strval', $c->xpath('.//*[local-name()="t"]') ?: []));
                } elseif ($tipo === 'b') {
                    $v = $v === '1' ? 'Sí' : 'No';
                } elseif ($tipo === '' || $tipo === 'n') {
                    if ($v !== '' && is_numeric($v)) {
                        if ($esFecha[(int) $c['s']] ?? false) {
                            $v = fecha_excel((float) $v);
                        } elseif ((float) $v == floor((float) $v) && abs((float) $v) < 1e15) {
                            $v = number_format((float) $v, 0, '', '');
                        }
                    }
                }
                $celdas[$col - 1] = $v;
            }
            if ($celdas) {
                $max = max(array_keys($celdas));
                $filas[] = [$n, array_replace(array_fill(0, $max + 1, ''), $celdas)];
            }
            if (count($filas) > MAX_FILAS_IMPORTAR + 50) {
                break;
            }
        }
        return $filas;
    } finally {
        $zip->close();
        @unlink($tmp);
    }
}

/**
 * Lee un CSV o un Excel: ['cabeceras' => [...], 'filas' => [[...], ...], 'numeros' => [nº de fila, ...]].
 * La fila de cabeceras es la primera con al menos dos celdas escritas: así se saltan los títulos
 * que pone Holded encima. Las filas vacías se saltan y todas quedan con tantas celdas como cabeceras.
 */
function leer_csv(string $contenido): array
{
    $lista = es_xlsx($contenido) ? filas_xlsx($contenido) : filas_csv($contenido);
    $cabeceras = null;
    $filas = [];
    $numeros = [];
    foreach ($lista as [$n, $fila]) {
        $fila = array_map(fn ($v) => trim((string) $v), $fila);
        $llenas = count(array_filter($fila, fn ($v) => $v !== ''));
        if ($llenas === 0 || ($cabeceras === null && $llenas < 2)) {
            continue;
        }
        if ($cabeceras === null) {
            // Quita las columnas vacías del final.
            while ($fila && end($fila) === '') {
                array_pop($fila);
            }
            $cabeceras = $fila;
            continue;
        }
        $filas[] = array_slice(array_pad($fila, count($cabeceras), ''), 0, count($cabeceras));
        $numeros[] = $n;
        if (count($filas) > MAX_FILAS_IMPORTAR) {
            break;
        }
    }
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
        // «ID» es el NIF en la exportación de Holded.
        'nif' => '/^(id|nif|cif|nif cif|cif nif|dni|nie|id fiscal|vat|vat number|identificacion fiscal|codigo fiscal)$/',
        // En Holded, «Tipo» es Cliente/Proveedor/Acreedor y «Tipo de contacto», Empresa/Persona.
        'tipo_contacto' => '/^(tipo|type|cliente o proveedor)$/',
        'persona' => '/^(tipo de contacto|tipo contacto|empresa o persona)$/',
        'creado' => '/^(creado|fecha de alta|alta|fecha alta|fecha de creacion|created)$/',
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
    // Empresa o persona: lo que diga su columna y, si no hay, lo que diga el NIF.
    $persona = mb_strtolower($d['persona']);
    $d['persona'] = match (true) {
        str_contains($persona, 'persona') || str_contains($persona, 'particular') || str_contains($persona, 'autónomo') => 1,
        str_contains($persona, 'empresa') => 0,
        default => es_nif_persona($d['nif']) ? 1 : 0,
    };
    // Teléfonos: «0» o vacíos de Excel no son un teléfono.
    foreach (['telefono', 'movil'] as $campo) {
        if (preg_match('/^[0.,\s]*$/', $d[$campo])) {
            $d[$campo] = '';
        }
    }
    // «España - Península y Baleares» (zona fiscal de Holded) → «España».
    $d['pais'] = preg_replace('/^(España)\s*[-–(].*$/u', '$1', trim($d['pais'])) ?? $d['pais'];
    // Código postal español guardado como número: 6001 → 06001.
    if (preg_match('/^\d{4}$/', $d['codigo_postal']) && in_array(mb_strtolower($d['pais']), ['', 'españa', 'spain', 'es'], true)) {
        $d['codigo_postal'] = '0' . $d['codigo_postal'];
    }
    $d['creado'] = leer_fecha_alta($d['creado']);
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

/** Fecha de alta del CSV o del Excel (AAAA-MM-DD, DD/MM/AAAA o número de Excel), o '' si no se entiende. */
function leer_fecha_alta(string $v): string
{
    $v = trim($v);
    if ($v === '') {
        return '';
    }
    if (is_numeric($v) && (float) $v > 20000 && (float) $v < 80000) {
        return fecha_excel((float) $v);
    }
    foreach (['Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d', 'd/m/Y H:i:s', 'd/m/Y H:i', 'd/m/Y', 'd-m-Y', 'd/m/y'] as $formato) {
        $f = DateTimeImmutable::createFromFormat('!' . $formato, $v);
        if ($f && $f->format($formato) === $v && (int) $f->format('Y') > 1990) {
            return $f->format('Y-m-d H:i:s');
        }
    }
    return '';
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
