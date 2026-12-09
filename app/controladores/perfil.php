<?php
declare(strict_types=1);

const TIPOS_LOGO = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
const MAX_LOGO_BYTES = 5 * 1024 * 1024;

function perfil(): array
{
    return fila('SELECT * FROM perfil_empresa WHERE id = 1') ?? [];
}

function perfil_ver(): void
{
    vista('perfil/ver', [
        'titulo' => 'Perfil de empresa',
        'seccion' => 'perfil',
        'p' => perfil(),
        'cuentas' => filas('SELECT * FROM cuentas_bancarias ORDER BY orden, id'),
        'errores' => errores_formulario(),
    ]);
}

function perfil_guardar(): void
{
    $errores = [];
    $correo = entrada('correo');
    if ($correo !== '' && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $errores['correo'] = 'El correo no parece válido.';
    }
    $precio = str_replace(',', '.', entrada('precio_hora', '50'));
    if (!is_numeric($precio) || (float) $precio < 0) {
        $errores['precio_hora'] = 'Escribe un número, por ejemplo 50.';
    }
    $validez = entrada_int('validez_dias', 30);
    if ($validez < 1 || $validez > 365) {
        $errores['validez_dias'] = 'Entre 1 y 365 días.';
    }
    $inicial = entrada_int('pago_inicial_pct', 40);
    $material = entrada_int('pago_inicial_material_pct', 60);
    foreach (['pago_inicial_pct' => $inicial, 'pago_inicial_material_pct' => $material] as $k => $v) {
        if ($v < 0 || $v > 100) {
            $errores[$k] = 'Entre 0 y 100.';
        }
    }
    if ($errores) {
        recordar_formulario($errores);
        aviso('Revisa los campos marcados.', 'error');
        redirigir('/perfil');
    }
    actualizar('perfil_empresa', 1, [
        'nombre_comercial' => mb_substr(entrada('nombre_comercial'), 0, 190),
        'razon_social' => mb_substr(entrada('razon_social'), 0, 190),
        'nif' => mb_strtoupper(mb_substr(entrada('nif'), 0, 30)),
        'direccion' => entrada('direccion'),
        'telefono' => mb_substr(entrada('telefono'), 0, 40),
        'correo' => mb_substr($correo, 0, 190),
        'web' => mb_substr(entrada('web'), 0, 190),
        'precio_hora' => round((float) $precio, 2),
        'validez_dias' => $validez,
        'pago_inicial_pct' => $inicial,
        'pago_inicial_material_pct' => $material,
        'actualizado' => date('Y-m-d H:i:s'),
    ]);
    aviso('Perfil guardado.');
    redirigir('/perfil');
}

/* ---------- Logos (versión 1 y versión 2) ---------- */

function carpeta_archivos(string $sub = ''): string
{
    $dir = rtrim((string) config('almacenamiento', RAIZ . '/storage/archivos'), '/') . ($sub !== '' ? '/' . $sub : '');
    if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
        throw new RuntimeException('No se puede crear la carpeta de archivos: ' . $dir);
    }
    return $dir;
}

function comprobar_version_logo(int $n): string
{
    if ($n !== 1 && $n !== 2) {
        no_encontrado();
    }
    return 'logo' . $n;
}

function perfil_logo_subir(int $n): void
{
    $campo = comprobar_version_logo($n);
    $f = $_FILES['logo'] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $codigo = $f['error'] ?? UPLOAD_ERR_NO_FILE;
        aviso(match ($codigo) {
            UPLOAD_ERR_NO_FILE => 'Elige un archivo.',
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'El archivo es demasiado grande para el servidor.',
            default => 'No se ha podido subir el archivo.',
        }, 'error');
        redirigir('/perfil#logos');
    }
    if ($f['size'] > MAX_LOGO_BYTES) {
        aviso('El logo no puede pasar de 5 MB.', 'error');
        redirigir('/perfil#logos');
    }
    // El tipo se mira en el contenido, no en el nombre del archivo.
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset(TIPOS_LOGO[$mime]) || @getimagesize($f['tmp_name']) === false) {
        aviso('El logo tiene que ser PNG, JPG o WebP. (SVG no se admite por seguridad; exporta un PNG con fondo transparente.)', 'error');
        redirigir('/perfil#logos');
    }
    $nombre = $campo . '-' . bin2hex(random_bytes(6)) . '.' . TIPOS_LOGO[$mime];
    $destino = carpeta_archivos('perfil') . '/' . $nombre;
    if (!move_uploaded_file($f['tmp_name'], $destino)) {
        aviso('No se ha podido guardar el logo en el servidor.', 'error');
        redirigir('/perfil#logos');
    }
    $anterior = valor("SELECT $campo FROM perfil_empresa WHERE id = 1");
    actualizar('perfil_empresa', 1, [$campo => $nombre, 'actualizado' => date('Y-m-d H:i:s')]);
    if ($anterior) {
        @unlink(carpeta_archivos('perfil') . '/' . basename((string) $anterior));
    }
    aviso("Logo versión $n guardado.");
    redirigir('/perfil#logos');
}

function perfil_logo_borrar(int $n): void
{
    $campo = comprobar_version_logo($n);
    $anterior = valor("SELECT $campo FROM perfil_empresa WHERE id = 1");
    actualizar('perfil_empresa', 1, [$campo => null]);
    if ($anterior) {
        @unlink(carpeta_archivos('perfil') . '/' . basename((string) $anterior));
    }
    aviso("Logo versión $n quitado.");
    redirigir('/perfil#logos');
}

function perfil_logo_ver(int $n): void
{
    $campo = comprobar_version_logo($n);
    $nombre = valor("SELECT $campo FROM perfil_empresa WHERE id = 1");
    $ruta = $nombre ? carpeta_archivos('perfil') . '/' . basename((string) $nombre) : '';
    if ($ruta === '' || !is_file($ruta)) {
        no_encontrado('No hay logo.');
    }
    $mime = array_search(pathinfo($ruta, PATHINFO_EXTENSION), TIPOS_LOGO, true) ?: 'application/octet-stream';
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($ruta));
    header('Cache-Control: private, max-age=86400');
    readfile($ruta);
}

/* ---------- Cuentas bancarias ---------- */

function normalizar_iban(string $iban): string
{
    return strtoupper(preg_replace('/\s+/', '', $iban));
}

/** Comprueba formato y dígitos de control (ISO 13616). */
function iban_valido(string $iban): bool
{
    $iban = normalizar_iban($iban);
    if (!preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{10,30}$/', $iban)) {
        return false;
    }
    if (str_starts_with($iban, 'ES') && strlen($iban) !== 24) {
        return false;
    }
    $reordenado = substr($iban, 4) . substr($iban, 0, 4);
    $numerico = '';
    foreach (str_split($reordenado) as $c) {
        $numerico .= ctype_alpha($c) ? (string) (ord($c) - 55) : $c;
    }
    $resto = 0;
    foreach (str_split($numerico, 7) as $trozo) {
        $resto = (int) ($resto . $trozo) % 97;
    }
    return $resto === 1;
}

function formatear_iban(string $iban): string
{
    return trim(chunk_split(normalizar_iban($iban), 4, ' '));
}

/** "ES12 •••• 3456": para listas; el número completo solo sale en los documentos. */
function iban_oculto(string $iban): string
{
    $i = normalizar_iban($iban);
    return substr($i, 0, 4) . ' •••• ' . substr($i, -4);
}

function validar_cuenta(?string $ibanActual = null): array
{
    $alias = mb_substr(entrada('alias'), 0, 80);
    $iban = normalizar_iban(entrada('iban'));
    // Al editar, el IBAN vacío significa «no cambiarlo».
    if ($iban === '' && $ibanActual !== null) {
        $iban = $ibanActual;
    }
    $errores = [];
    if ($alias === '') {
        $errores[] = 'Pon un alias para reconocer la cuenta.';
    }
    if (!iban_valido($iban)) {
        $errores[] = 'El IBAN no es válido. Revisa que esté completo.';
    }
    return [$alias, $iban, $errores];
}

function cuenta_crear(): void
{
    [$alias, $iban, $errores] = validar_cuenta();
    if ($errores) {
        aviso(implode(' ', $errores), 'error');
        recordar_formulario(['cuenta_nueva' => implode(' ', $errores)]);
        redirigir('/perfil#cuentas');
    }
    insertar('cuentas_bancarias', ['alias' => $alias, 'iban' => $iban, 'orden' => siguiente_orden('cuentas_bancarias')]);
    aviso('Cuenta añadida.');
    redirigir('/perfil#cuentas');
}

function cuenta_guardar(int $id): void
{
    $cuenta = fila('SELECT * FROM cuentas_bancarias WHERE id = ?', [$id]) ?? no_encontrado();
    [$alias, $iban, $errores] = validar_cuenta($cuenta['iban']);
    if ($errores) {
        aviso(implode(' ', $errores), 'error');
        redirigir('/perfil#cuentas');
    }
    actualizar('cuentas_bancarias', $id, ['alias' => $alias, 'iban' => $iban]);
    aviso('Cuenta guardada.');
    redirigir('/perfil#cuentas');
}

function cuenta_borrar(int $id): void
{
    consulta('DELETE FROM cuentas_bancarias WHERE id = ?', [$id]);
    aviso('Cuenta borrada.');
    redirigir('/perfil#cuentas');
}

function cuenta_mover(int $id): void
{
    mover_orden('cuentas_bancarias', $id, entrada('direccion'));
    redirigir('/perfil#cuentas');
}
