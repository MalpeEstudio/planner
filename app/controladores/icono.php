<?php
declare(strict_types=1);

/*
 * Icono de la app al añadirla a la pantalla de inicio del móvil (y en la pestaña del navegador).
 * Se puede subir uno propio en Perfil de empresa; si no, se usa public/assets/icono.png.
 * Las rutas son públicas: el móvil pide el icono y el manifiesto sin la sesión.
 */

const TAMANOS_ICONO = [32, 180, 192, 512];

/** Ruta de la imagen original del icono (la subida o la de serie). */
function icono_original(): string
{
    $propio = ajuste('icono_app');
    if ($propio !== '') {
        $ruta = carpeta_archivos('icono') . '/' . basename($propio);
        if (is_file($ruta)) {
            return $ruta;
        }
    }
    return RAIZ . '/public/assets/icono.png';
}

/** Versión del icono para que el navegador no use uno viejo guardado. */
function version_icono(): string
{
    $propio = ajuste('icono_app');
    // El de serie cambia con cada versión del archivo: su huella evita servir uno viejo de la caché.
    return substr(md5($propio ?: 'serie-' . (string) @md5_file(RAIZ . '/public/assets/icono.png')), 0, 8);
}

/**
 * PNG cuadrado de $tam píxeles: recorta el centro si la imagen no es cuadrada.
 * Con $fondoBlanco, la transparencia pasa a blanco (el iPhone la pinta de negro).
 */
function icono_png(string $origen, int $tam, bool $fondoBlanco): string
{
    $img = @imagecreatefromstring((string) file_get_contents($origen));
    if (!$img) {
        throw new RuntimeException('No se puede leer la imagen del icono.');
    }
    $w = imagesx($img);
    $h = imagesy($img);
    $lado = min($w, $h);
    $salida = imagecreatetruecolor($tam, $tam);
    if ($fondoBlanco) {
        imagefill($salida, 0, 0, imagecolorallocate($salida, 255, 255, 255));
    } else {
        imagealphablending($salida, false);
        imagesavealpha($salida, true);
        imagefill($salida, 0, 0, imagecolorallocatealpha($salida, 0, 0, 0, 127));
        imagealphablending($salida, true);
    }
    imagecopyresampled($salida, $img, 0, 0, intdiv($w - $lado, 2), intdiv($h - $lado, 2), $tam, $tam, $lado, $lado);
    ob_start();
    imagepng($salida, null, 9);
    $png = (string) ob_get_clean();
    imagedestroy($img);
    imagedestroy($salida);
    return $png;
}

function icono_ver(int $tam): void
{
    if (!in_array($tam, TAMANOS_ICONO, true)) {
        no_encontrado('Ese tamaño de icono no existe.');
    }
    $cache = carpeta_archivos('icono') . '/icono-' . version_icono() . '-' . $tam . '.png';
    if (!is_file($cache)) {
        file_put_contents($cache, icono_png(icono_original(), $tam, $tam === 180));
    }
    header('Content-Type: image/png');
    header('Content-Length: ' . filesize($cache));
    header('Cache-Control: public, max-age=86400');
    readfile($cache);
    exit;
}

function manifiesto_ver(): void
{
    $v = version_icono();
    header('Content-Type: application/manifest+json; charset=utf-8');
    header('Cache-Control: no-cache');
    echo json_encode([
        'name' => 'Planner',
        'short_name' => 'Planner',
        'start_url' => url('/'),
        'display' => 'browser',
        'background_color' => '#F6F5F2',
        'theme_color' => '#F6F5F2',
        'icons' => [
            ['src' => url('/icono/192') . '?v=' . $v, 'sizes' => '192x192', 'type' => 'image/png'],
            ['src' => url('/icono/512') . '?v=' . $v, 'sizes' => '512x512', 'type' => 'image/png'],
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

/** Borra el icono subido y las copias en cada tamaño. */
function borrar_archivos_icono(): void
{
    foreach (glob(carpeta_archivos('icono') . '/*') ?: [] as $f) {
        @unlink($f);
    }
}

function icono_subir(): void
{
    [$nombre, $error] = guardar_imagen_subida('icono', 'icono-nuevo');
    if ($error) {
        aviso($error, 'error');
        redirigir('/perfil#icono');
    }
    $nuevo = carpeta_archivos('icono-nuevo') . '/' . $nombre;
    [$w, $h] = getimagesize($nuevo) ?: [0, 0];
    borrar_archivos_icono();
    rename($nuevo, carpeta_archivos('icono') . '/' . $nombre);
    guardar_ajuste('icono_app', $nombre);
    $nota = min($w, $h) < 512 ? ' Es pequeña (' . $w . ' × ' . $h . '): en el móvil puede verse borrosa; mejor 512 × 512 o más.' : '';
    $nota .= $w !== $h ? ' No es cuadrada: se usa el centro.' : '';
    aviso('Icono guardado.' . $nota . ' En el móvil, quita la app de la pantalla de inicio y vuelve a añadirla para ver el nuevo.', $nota !== '' && min($w, $h) < 512 ? 'error' : 'ok');
    redirigir('/perfil#icono');
}

function icono_borrar(): void
{
    borrar_archivos_icono();
    guardar_ajuste('icono_app', '');
    aviso('Icono quitado: se usa el de serie.');
    redirigir('/perfil#icono');
}
