<?php
declare(strict_types=1);

const RAIZ = __DIR__ . '/..';
const VERSION_APP = '0.4.0';

$archivoConfig = getenv('PLANNER_CONFIG') ?: RAIZ . '/config.php';
if (!is_file($archivoConfig)) {
    // Respuesta 200 a propósito: con un 500, algunos servidores (Plesk) cambian este aviso por su página de error.
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    $carpeta = htmlspecialchars(realpath(RAIZ) ?: RAIZ, ENT_QUOTES, 'UTF-8');
    echo '<!DOCTYPE html><html lang="es"><meta charset="utf-8"><title>Falta config.php</title>'
        . '<body style="font-family:system-ui,sans-serif;max-width:640px;margin:40px auto;padding:0 16px;line-height:1.5">'
        . '<h1>Falta config.php</h1><p>La app está bien subida, pero no encuentra su configuración.</p>'
        . '<p>Copia <code>config.example.php</code> como <code>config.php</code> en esta carpeta y rellena los datos de la base de datos:</p>'
        . '<p><code>' . $carpeta . '</code></p><p>No va dentro de <code>public</code>.</p></body></html>';
    exit;
}
$GLOBALS['config'] = require $archivoConfig;

date_default_timezone_set(config('zona_horaria', 'Europe/Madrid'));
mb_internal_encoding('UTF-8');

if (config('depuracion')) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}
ini_set('log_errors', '1');
ini_set('error_log', RAIZ . '/storage/logs/errores.log');

require __DIR__ . '/funciones.php';
require __DIR__ . '/bd.php';
require __DIR__ . '/sesion.php';
require __DIR__ . '/ajustes.php';
require __DIR__ . '/horas.php';
require __DIR__ . '/migraciones.php';
require __DIR__ . '/iconos.php';
require __DIR__ . '/formularios.php';
require __DIR__ . '/proyectos.php';
require __DIR__ . '/tiempo.php';
require __DIR__ . '/google_calendar.php';
require __DIR__ . '/planificador.php';
require __DIR__ . '/documentos.php';
require __DIR__ . '/presupuestos.php';
require __DIR__ . '/propuestas.php';

function config(string $clave, mixed $defecto = null): mixed
{
    $valor = $GLOBALS['config'];
    foreach (explode('.', $clave) as $parte) {
        if (!is_array($valor) || !array_key_exists($parte, $valor)) {
            return $defecto;
        }
        $valor = $valor[$parte];
    }
    return $valor;
}
