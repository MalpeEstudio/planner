<?php
// Pruebas de la lógica de la fase 1. Usan una base de datos aparte, que se vacía.
// Uso: PLANNER_CONFIG=/ruta/config.test.php php tests/pruebas.php
declare(strict_types=1);

if (!getenv('PLANNER_CONFIG')) {
    fwrite(STDERR, "Indica PLANNER_CONFIG con una configuración de base de datos de pruebas (se borrará).\n");
    exit(2);
}
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/rutas.php';

$fallos = 0;
function comprobar(string $nombre, mixed $obtenido, mixed $esperado): void
{
    global $fallos;
    if ($obtenido === $esperado) {
        echo "  ok  $nombre\n";
    } else {
        $fallos++;
        echo "FALLO $nombre: se esperaba " . var_export($esperado, true) . ', salió ' . var_export($obtenido, true) . "\n";
    }
}

echo "Horas\n";
comprobar('leer 1,5', leer_horas('1,5'), 90);
comprobar('leer 1:30', leer_horas('1:30'), 90);
comprobar('leer 90 min', leer_horas('90 min'), 90);
comprobar('leer ,5', leer_horas(',5'), 30);
comprobar('leer texto', leer_horas('abc'), null);
comprobar('formato 90', formato_horas(90), '1,5 h');
comprobar('formato 20', formato_horas(20), '20 min');
comprobar('formato 3375', formato_horas(3375), '56,25 h');
comprobar('redondeo 61→75', redondear_arriba(61, 15), 75);
comprobar('redondeo exacto', redondear_arriba(360.0000001, 15), 360);
comprobar('redondeo paso 5', redondear_arriba(11, 5), 15);

echo "IBAN\n";
comprobar('IBAN válido', iban_valido('ES91 2100 0418 4502 0005 1332'), true);
comprobar('IBAN dígito mal', iban_valido('ES91 2100 0418 4502 0005 1333'), false);
comprobar('IBAN corto', iban_valido('ES91 2100'), false);
comprobar('IBAN oculto', iban_oculto('ES9121000418450200051332'), 'ES91 •••• 1332');

echo "Base de datos y plantillas\n";
$nombreBd = config('db.nombre');
foreach (array_column(filas('SELECT table_name AS t FROM information_schema.tables WHERE table_schema = ?', [$nombreBd]), 't') as $t) {
    bd()->exec('SET FOREIGN_KEY_CHECKS = 0');
    bd()->exec("DROP TABLE `$t`");
    bd()->exec('SET FOREIGN_KEY_CHECKS = 1');
}
comprobar('migraciones', migrar(), ['001_base', '002_datos_iniciales']);
comprobar('sin pendientes', migrar(), []);

// Horas de referencia del brief (Rediseño: 33,5 según el Checklist; el brief dice 34,5).
$esperadas = [
    'Diseño de logotipo' => 36.0, 'Rediseño de logotipo' => 33.5, 'Diseño de identidad visual' => 45.5,
    'Diseño de identidad gráfica sin logo' => 28.5, 'Diseño de etiquetas' => 13.0, 'Web de X páginas' => 55.5,
    'One page' => 17.5, 'Landing page' => 14.5, 'Ecommerce' => 71.0, 'Fotografía de producto' => 7.5,
    'Fotografía publicitaria' => 21.5, 'Fotografía corporativa' => 6.0,
];
foreach (filas('SELECT id, nombre FROM servicios') as $s) {
    $min = minutos_servicio(tareas_plantilla((int) $s['id']), valores_defecto(parametros_servicio((int) $s['id'])));
    if (isset($esperadas[$s['nombre']])) {
        comprobar('horas ' . $s['nombre'], $min, (int) round($esperadas[$s['nombre']] * 60));
    }
}
$web = (int) valor("SELECT id FROM servicios WHERE nombre = 'Web de X páginas'");
comprobar('web con 8 páginas', minutos_servicio(tareas_plantilla($web), ['paginas' => 8]) / 60, 70.5);
$video = (int) valor("SELECT id FROM servicios WHERE nombre = 'Vídeo publicitario'");
// 45 s: grabación 1,5 h; edición, montaje y audio 2,25 h cada una → 1,5 + 6,75 + 8 h fijas
comprobar('vídeo publicitario 45 s', minutos_servicio(tareas_plantilla($video), ['segundos' => 45]) / 60, 16.25);

echo "Orden\n";
$ids = array_map('intval', array_column(filas('SELECT id FROM tipos_tarea ORDER BY orden'), 'id'));
mover_orden('tipos_tarea', $ids[1], 'arriba');
comprobar('subir segundo', array_map('intval', array_column(filas('SELECT id FROM tipos_tarea ORDER BY orden'), 'id')), [$ids[1], $ids[0], $ids[2], $ids[3]]);
mover_orden('tipos_tarea', $ids[1], 'arriba');
comprobar('subir el primero no cambia nada', (int) valor('SELECT id FROM tipos_tarea ORDER BY orden LIMIT 1'), $ids[1]);

echo "Semáforo\n";
comprobar('0,6 cerca verde', color_semaforo(0.6, 5), 'verde');
comprobar('0,7 cerca amarillo', color_semaforo(0.7, 5), 'amarillo');
comprobar('0,7 lejos verde', color_semaforo(0.7, 6), 'verde');
comprobar('1,01 rojo', color_semaforo(1.01, 20), 'rojo');

echo "Contraseña\n";
comprobar('corta', validar_clave('Abc1!') !== null, true);
comprobar('fuerte', validar_clave('Planner-Prueba-2026'), null);
comprobar('frase larga', validar_clave('una frase bastante larga de verdad'), null);

echo $fallos ? "\n$fallos fallos\n" : "\nTodo bien\n";
exit($fallos ? 1 : 0);
