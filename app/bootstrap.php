<?php
declare(strict_types=1);

const RAIZ = __DIR__ . '/..';
const VERSION_APP = '0.4.0';

$archivoConfig = getenv('PLANNER_CONFIG') ?: RAIZ . '/config.php';
if (!is_file($archivoConfig)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Falta config.php. Copia config.example.php como config.php y rellena los datos de la base de datos.";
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
