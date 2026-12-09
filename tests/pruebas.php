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
comprobar('formato 4985', formato_horas(4985), '83 h 5 min');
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
comprobar('migraciones', migrar(), ['001_base', '002_datos_iniciales', '003_clientes_proyectos_tareas']);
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


echo "Recurrencias\n";
$d = fn (string $f) => new DateTimeImmutable($f);
$fmt = fn (array $fs) => array_map(fn ($f) => $f->format('Y-m-d'), $fs);
comprobar('1/1 festivo y viernes → lunes 4', $fmt(fechas_recurrencia(['regla' => 'anual', 'fechas' => '01-01', 'ajuste' => 'siguiente'], $d('2027-01-01'), $d('2027-01-10'))), ['2027-01-04']);
comprobar('29/3 domingo → viernes 27', $fmt(fechas_recurrencia(['regla' => 'anual', 'fechas' => '03-29', 'ajuste' => 'anterior'], $d('2026-03-20'), $d('2026-04-05'))), ['2026-03-27']);
comprobar('laborables con Navidad', $fmt(fechas_recurrencia(['regla' => 'laborable'], $d('2026-12-21'), $d('2026-12-27'))), ['2026-12-21', '2026-12-22', '2026-12-23', '2026-12-24']);
comprobar('semanal viernes', $fmt(fechas_recurrencia(['regla' => 'semanal', 'dia_semana' => 5], $d('2026-12-01'), $d('2026-12-14'))), ['2026-12-04', '2026-12-11']);
comprobar('recurrencias sembradas', (int) valor('SELECT COUNT(*) FROM recurrencias'), 7);
$creadas = generar_recurrencias(true);
comprobar('genera ocurrencias', $creadas > 0, true);
comprobar('no duplica', generar_recurrencias(true), 0);

echo "Proyectos desde plantilla\n";
$cliente = insertar('clientes', ['nombre_comercial' => 'Cliente de prueba', 'creado' => date('Y-m-d H:i:s')]);
$tipoCliente = (int) valor("SELECT id FROM tipos_proyecto WHERE clave <> 'propio' ORDER BY id LIMIT 1");
$proy = insertar('proyectos', ['nombre' => 'Prueba', 'cliente_id' => $cliente, 'tipo_proyecto_id' => $tipoCliente, 'creado' => date('Y-m-d H:i:s')]);
$plantillaWeb = tareas_plantilla($web);
$ps = insertar('proyecto_servicios', ['proyecto_id' => $proy, 'servicio_id' => $web, 'nombre' => 'Web', 'tipo_proyecto_id' => $tipoCliente, 'valores' => '{"paginas":3}']);
$porUnidad = array_values(array_filter($plantillaWeb, fn ($t) => (int) $t['una_por_unidad'] === 1));
$todas = array_map(fn ($t) => (int) $t['id'], $plantillaWeb);
$n = crear_tareas_de_plantilla($proy, $ps, $plantillaWeb, $todas, ['paginas' => 3], []);
comprobar('tareas creadas (una por página donde toca)', $n, count($plantillaWeb) + count($porUnidad) * 2);
comprobar('horas del proyecto = horas del servicio', (int) valor('SELECT SUM(minutos_estimados) FROM tareas WHERE proyecto_id = ?', [$proy]) >= minutos_servicio($plantillaWeb, ['paginas' => 3]), true);
$subPlantilla = array_sum(array_map(fn ($t) => count($t['subtareas']) * ((int) $t['una_por_unidad'] ? 3 : 1), $plantillaWeb));
comprobar('subtareas copiadas', (int) valor('SELECT COUNT(*) FROM subtareas s JOIN tareas t ON t.id = s.tarea_id WHERE t.proyecto_id = ?', [$proy]), $subPlantilla);
$sin = array_slice($todas, 1);
$ps2 = insertar('proyecto_servicios', ['proyecto_id' => $proy, 'servicio_id' => $web, 'nombre' => 'Web 2', 'tipo_proyecto_id' => $tipoCliente, 'valores' => '{"paginas":0}']);
$n2 = crear_tareas_de_plantilla($proy, $ps2, $plantillaWeb, $sin, ['paginas' => 0], [$plantillaWeb[0]['nombre'] => ' · X']);
comprobar('excluir una tarea', (int) valor('SELECT COUNT(*) FROM tareas WHERE proyecto_servicio_id = ? AND plantilla_tarea_id = ?', [$ps2, $todas[0]]), 0);
$b = ['s' => ['nombre' => 'Web A', 'tipo_nombre' => 'Diseño web'], 'plantilla' => [['id' => 1, 'nombre' => 'Reunión inicial'], ['id' => 2, 'nombre' => 'Maquetar']], 'incluidas' => [1, 2]];
$c = ['s' => ['nombre' => 'Logo', 'tipo_nombre' => 'Identidad'], 'plantilla' => [['id' => 3, 'nombre' => 'Reunión inicial']], 'incluidas' => [3]];
comprobar('sufijos por tipo', sufijos_tareas([10 => $b, 11 => $c]), [10 => ['Reunión inicial' => ' · Diseño web'], 11 => ['Reunión inicial' => ' · Identidad']]);
$b2 = $b; $b2['s']['nombre'] = 'Web B';
comprobar('sufijos con el mismo tipo', sufijos_tareas([10 => $b, 12 => $b2])[12]['Reunión inicial'], ' · Web B');

echo "Llamadas\n";
$tl = tarea_llamadas($proy);
comprobar('misma tarea de llamadas', tarea_llamadas($proy), $tl);
insertar('subtareas', ['tarea_id' => $tl, 'texto' => 'Ana', 'minutos' => 5, 'orden' => 1]);
insertar('subtareas', ['tarea_id' => $tl, 'texto' => 'Luis', 'minutos' => 10, 'orden' => 2]);
recalcular_llamadas($tl);
comprobar('suma de llamadas', (int) valor('SELECT minutos_estimados FROM tareas WHERE id = ?', [$tl]), 15);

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
