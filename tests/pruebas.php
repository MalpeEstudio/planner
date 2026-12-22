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
comprobar('migraciones', migrar(), ['001_base', '002_datos_iniciales', '003_clientes_proyectos_tareas', '004_tiempos_calendario', '005_presupuestos_propuestas', '006_diseno_paginas', '007_varios_calendarios', '008_variantes_y_presupuesto', '009_etiquetas_tarea', '010_contactos', '011_catalogo_presupuestos', '012_proyectos', '013_tareas_clickup', '014_configuracion_proyecto', '015_pausas', '016_formularios', '017_borrar_proyectos_y_tareas']);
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


echo "iCal\n";
$ics = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nBEGIN:VEVENT\r\nUID:a1\r\nDTSTART;TZID=Europe/Madrid:20261214T100000\r\nDTEND;TZID=Europe/Madrid:20261214T113000\r\nSUMMARY:Reunión\\, equipo\r\nEND:VEVENT\r\n"
    . "BEGIN:VEVENT\r\nUID:a2\r\nDTSTART:20261215T080000Z\r\nDTEND:20261215T090000Z\r\nSUMMARY:UTC\r\nBEGIN:VALARM\r\nACTION:DISPLAY\r\nEND:VALARM\r\nEND:VEVENT\r\n"
    . "BEGIN:VEVENT\r\nUID:a3\r\nDTSTART;VALUE=DATE:20261216\r\nDTEND;VALUE=DATE:20261217\r\nSUMMARY:Todo el día\r\nEND:VEVENT\r\n"
    . "BEGIN:VEVENT\r\nUID:r1\r\nDTSTART;TZID=Europe/Madrid:20261201T090000\r\nDTEND;TZID=Europe/Madrid:20261201T091500\r\nRRULE:FREQ=WEEKLY;BYDAY=TU,TH;COUNT=6\r\nEXDATE;TZID=Europe/Madrid:20261208T090000\r\nSUMMARY:Daily\r\nEND:VEVENT\r\n"
    . "BEGIN:VEVENT\r\nUID:r1\r\nRECURRENCE-ID;TZID=Europe/Madrid:20261210T090000\r\nDTSTART;TZID=Europe/Madrid:20261210T120000\r\nDTEND;TZID=Europe/Madrid:20261210T121500\r\nSUMMARY:Daily movido\r\nEND:VEVENT\r\n"
    . "BEGIN:VEVENT\r\nUID:m1\r\nDTSTART;TZID=Europe/Madrid:20260105T160000\r\nDURATION:PT1H\r\nRRULE:FREQ=MONTHLY;BYDAY=-1FR\r\nTRANSP:TRANSPARENT\r\nSUMMARY:Último viernes\r\nEND:VEVENT\r\n"
    . "BEGIN:VEVENT\r\nUID:c1\r\nDTSTART:20261214T120000Z\r\nDTEND:20261214T130000Z\r\nSTATUS:CANCELLED\r\nSUMMARY:Cancelado\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n";
$ev = ics_eventos($ics, new DateTimeImmutable('2026-12-01'), new DateTimeImmutable('2027-01-31'));
$ver = array_map(fn ($e) => $e['inicio']->format('m-d H:i') . ' ' . $e['titulo'] . ($e['ocupa'] ? '' : ' (libre)'), $ev);
comprobar('eventos iCal', $ver, [
    '12-01 09:00 Daily', '12-03 09:00 Daily', '12-10 12:00 Daily movido', '12-14 10:00 Reunión, equipo', '12-15 09:00 UTC',
    '12-15 09:00 Daily', '12-16 00:00 Todo el día (libre)', '12-17 09:00 Daily', '12-25 16:00 Último viernes (libre)', '01-29 16:00 Último viernes (libre)',
]);
comprobar('duración PT1H30M', ics_duracion('PT1H30M'), 5400);
comprobar('URL de Google válida', gcal_url_valida('https://calendar.google.com/calendar/ical/x%40y.com/private-abc/basic.ics'), true);
comprobar('URL ajena rechazada', gcal_url_valida('https://ejemplo.com/calendar/ical/a/basic.ics'), false);
comprobar('URL http rechazada', gcal_url_valida('http://calendar.google.com/calendar/ical/a/basic.ics'), false);

echo "Plan\n";
// Lunes 14/12/2026 a las 9:00. Horario de serie: L-J 9-14:30 y 16-19 (8,5 h), V 9:30-14:30.
$lunes = new DateTimeImmutable('2026-12-14 09:00');
guardar_ajuste('margen_diario', '0');
$t = fn (int $id, int $min, array $extra = []) => array_merge(['id' => $id, 'proyecto_id' => 1, 'nombre' => "T$id", 'estado' => 'por_hacer', 'prioridad' => 'normal',
    'minutos_estimados' => $min, 'restantes' => $min, 'fecha' => null, 'hora' => null, 'orden' => $id, 'no_partir' => 0, 'fecha_entrega' => null, 'fecha_inicio' => null], $extra);
consulta('DELETE FROM eventos_calendario');
$p = plan_calcular([], $lunes, [$t(1, 600)]);
comprobar('tarea larga sigue al día siguiente', [$p['tareas'][1]['primero'], $p['tareas'][1]['ultimo'], $p['tareas'][1]['fin']], ['2026-12-14', '2026-12-15', '2026-12-15 10:30']);
$p = plan_calcular([], $lunes, [$t(1, 480), $t(2, 120, ['no_partir' => 1])]);
comprobar('«no partir» espera a un día donde quepa', $p['tareas'][2]['primero'] . ' ' . $p['tareas'][2]['ultimo'], '2026-12-15 2026-12-15');
$p = plan_calcular([], $lunes, [$t(1, 60), $t(2, 60, ['fecha_entrega' => '2026-12-20']), $t(3, 30, ['prioridad' => 'urgente'])]);
comprobar('orden: urgente, entrega, resto', array_column($p['dias']['2026-12-14']['bloques'], 'tarea_id'), [3, 2, 1]);
$p = plan_calcular([], $lunes, [$t(1, 60), $t(2, 60, ['fecha' => '2026-12-16'])]);
comprobar('tarea con fecha va a su día', $p['tareas'][2]['primero'], '2026-12-16');
$p = plan_calcular([], $lunes, [$t(1, 120), $t(2, 60, ['fecha' => '2026-12-14', 'hora' => '10:00:00'])]);
comprobar('tarea a su hora y el resto alrededor', array_map(fn ($b) => $b['tarea_id'] . '@' . hora_de_minutos($b['ini']), $p['dias']['2026-12-14']['bloques']), ['1@9:00', '2@10:00', '1@11:00']);
$p = plan_calcular([], $lunes, [$t(1, 60, ['fecha' => '2026-12-10'])]);
comprobar('atrasada pasa a hoy', $p['tareas'][1]['primero'], '2026-12-14');
$p = plan_calcular([], $lunes, [$t(1, 60, ['fecha_inicio' => '2026-12-17'])]);
comprobar('no empieza antes del inicio del proyecto', $p['tareas'][1]['primero'], '2026-12-17');
$p = plan_calcular([], new DateTimeImmutable('2026-12-18 09:00'), [$t(1, 60)]);
comprobar('viernes 18 empieza a las 9:30', hora_de_minutos($p['dias']['2026-12-18']['bloques'][0]['ini']), '9:30');
$p = plan_calcular([], new DateTimeImmutable('2026-12-24 18:50'), [$t(1, 30)]);
comprobar('aprovecha los 10 min y salta Navidad y el fin de semana', [$p['tareas'][1]['primero'], $p['tareas'][1]['fin']], ['2026-12-24', '2026-12-28 9:20']);
guardar_ajuste('margen_diario', '20');
$p = plan_calcular([], $lunes, [$t(1, 510)]);
comprobar('margen del 20 % (8,5 h → 6 h 50 min de tareas)', $p['dias']['2026-12-14']['tareas'], 410);
$cal1 = insertar('calendarios', ['nombre' => 'Reuniones', 'url' => 'https://calendar.google.com/calendar/ical/a/private-b/basic.ics', 'color' => '#AA0000', 'creado' => date('Y-m-d H:i:s')]);
$cal2 = insertar('calendarios', ['nombre' => 'Cumpleaños', 'url' => 'https://calendar.google.com/calendar/ical/c/private-d/basic.ics', 'ocupa' => 0, 'creado' => date('Y-m-d H:i:s')]);
insertar('eventos_calendario', ['calendario_id' => $cal1, 'uid' => 'x', 'titulo' => 'Reunión', 'inicio' => '2026-12-14 10:00:00', 'fin' => '2026-12-14 11:00:00', 'todo_el_dia' => 0, 'ocupa' => 1]);
insertar('eventos_calendario', ['calendario_id' => $cal2, 'uid' => 'y', 'titulo' => 'Cumple', 'inicio' => '2026-12-14 12:00:00', 'fin' => '2026-12-14 13:00:00', 'todo_el_dia' => 0, 'ocupa' => 1]);
$evs = eventos_entre('2026-12-14 00:00:00', '2026-12-15 00:00:00');
comprobar('varios calendarios: con su nombre y color', array_map(fn ($e) => $e['calendario'] . ' ' . $e['color'] . ' ' . $e['ocupa'], $evs), ['Reuniones #AA0000 1', 'Cumpleaños #3B6FD8 0']);
guardar_ajuste('margen_diario', '0');
$p = plan_calcular([], $lunes, [$t(1, 120)]);
comprobar('evento de Google parte la tarea', array_map(fn ($b) => hora_de_minutos($b['ini']) . '-' . hora_de_minutos($b['fin']), $p['dias']['2026-12-14']['bloques']), ['9:00-10:00', '11:00-12:00']);
comprobar('libre hasta el martes', minutos_libres_hasta('2026-12-15', $lunes), 510 - 60 + 510);
comprobar('semáforo verde', semaforo(300, '2026-12-15', $lunes)['color'], 'verde');
comprobar('semáforo amarillo', semaforo(900, '2026-12-15', $lunes)['color'], 'amarillo');
comprobar('semáforo rojo', semaforo(1000, '2026-12-15', $lunes)['color'], 'rojo');
comprobar('semáforo con la fecha pasada', semaforo(60, '2026-12-11', $lunes)['color'], 'rojo');
actualizar('calendarios', $cal1, ['visible' => 0]);
comprobar('calendario oculto no sale', count(eventos_entre('2026-12-14 00:00:00', '2026-12-15 00:00:00')), 1);
comprobar('dirección no válida da error sin descargar', gcal_descargar_varios(['k' => 'https://ejemplo.com/a.ics'])['k'][1] !== null, true);
consulta('DELETE FROM eventos_calendario');
consulta('DELETE FROM calendarios');
guardar_ajuste('margen_diario', '15');

echo "Cronómetro\n";
$tc = insertar('tareas', ['proyecto_id' => $proy, 'nombre' => 'Crono', 'tipo_tarea_id' => (int) valor('SELECT id FROM tipos_tarea LIMIT 1'), 'minutos_estimados' => 60, 'estado' => 'en_curso', 'creada' => date('Y-m-d H:i:s')]);
insertar('registros_tiempo', ['tarea_id' => $tc, 'inicio' => date('Y-m-d H:i:s', time() - 1500), 'fin' => date('Y-m-d H:i:s', time() - 900)]);
empezar_cronometro($tc);
comprobar('un solo registro abierto', (int) valor('SELECT COUNT(*) FROM registros_tiempo WHERE fin IS NULL'), 1);
comprobar('minutos reales', minutos_reales([$tc])[$tc], 10);
comprobar('restantes redondeados a 5', minutos_restantes(60, 12), 50);
parar_cronometro();
comprobar('cronómetro parado', (int) valor('SELECT COUNT(*) FROM registros_tiempo WHERE fin IS NULL'), 0);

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

echo "Presupuestos\n";
comprobar('leer 1.200', leer_numero('1.200'), 1200.0);
comprobar('leer 1.200,50', leer_numero('1.200,50'), 1200.5);
comprobar('leer 12.5', leer_numero('12.5'), 12.5);
comprobar('euros entero', euros(2660), '2.660 €');
comprobar('euros decimales', euros(10.5), '10,50 €');
comprobar('número P26-001', siguiente_numero_presupuesto('2026-03-01')[2], 'P26-001');
insertar('presupuestos', ['numero' => 'P26-001', 'anio' => 26, 'secuencia' => 1, 'cliente_id' => $cliente, 'fecha' => '2026-03-01', 'estado' => 'borrador', 'creado' => date('Y-m-d H:i:s')]);
comprobar('siguiente P26-002', siguiente_numero_presupuesto('2026-12-31')[2], 'P26-002');
comprobar('año nuevo P27-001', siguiente_numero_presupuesto('2027-01-01')[2], 'P27-001');
$lin = [
    ['id' => 1, 'precio' => 1000, 'cantidad' => 1, 'opcion' => 0, 'elegida' => 0],
    ['id' => 2, 'precio' => 1200, 'cantidad' => 2, 'opcion' => 0, 'elegida' => 0],
    ['id' => 3, 'precio' => 500, 'cantidad' => 1, 'opcion' => 1, 'elegida' => 0],
];
$calc = calculo_presupuesto(['descuento_pct' => 10, 'descuento_importe' => 400], $lin);
comprobar('subtotal sin opción', $calc['subtotal'], 3400.0);
comprobar('total con descuentos', $calc['total'], 2660.0);
comprobar('opciones sin elegir', (bool) $calc['opciones_sin_elegir'], true);
comprobar('importes repartidos suman el total', round(array_sum($calc['finales']), 2), 2660.0);
comprobar('plan 40/60', texto_plan_pago(['plan_pago' => 'dos_pagos', 'pago_inicial_pct' => 40, 'plan_detalle' => null], 1000), '40 % al aceptar el presupuesto y 60 % al terminar el trabajo.');
comprobar('plan 3 iguales', str_contains(texto_plan_pago(['plan_pago' => 'fraccionado', 'pago_inicial_pct' => 40, 'plan_detalle' => json_encode(['n' => 3, 'modo' => 'iguales'])], 900), '3.º 300 €'), true);

echo "Propuestas\n";
comprobar('nombre', nombre_propuesta('Bodegas Ñúñez', '2026-12-09'), 'BodegasNunez-20261209');
insertar('propuestas', ['nombre' => 'BodegasNunez-20261209', 'cliente_id' => $cliente, 'fecha' => '2026-12-09', 'estado' => 'borrador', 'creada' => date('Y-m-d H:i:s')]);
comprobar('segunda del día', nombre_propuesta('Bodegas Ñúñez', '2026-12-09'), 'BodegasNunez-20261209-2');
comprobar('condiciones cortas en una columna', count(columnas_condiciones(['a', 'b'])), 1);
comprobar('condiciones largas en varias páginas', count(columnas_condiciones(array_fill(0, 10, str_repeat('x', 600)))) > 1, true);
$pp = datos_pagina_de_post('precios', ['titulo' => 'Inversión', 'filas' => [
    ['grupo' => 'Web', 'concepto' => 'Diseño', 'precio' => '1.500', 'unidad' => 'unico'],
    ['grupo' => '', 'concepto' => 'Hosting', 'precio' => '10', 'unidad' => 'mes'],
    ['grupo' => '', 'concepto' => '', 'precio' => '5'],
]], [], []);
comprobar('precios: vacía fuera', count($pp['filas']), 2);
comprobar('precios: hereda grupo', $pp['filas'][1]['grupo'], 'Web');
comprobar('precios: 1.500', $pp['filas'][0]['precio'], 1500.0);

echo "Diseño de páginas\n";
$todosHuecos = true;
foreach (array_keys(TIPOS_PAGINA) as $t) {
    if (huecos_que_faltan($t, diseno_serie($t)) !== []) {
        $todosHuecos = false;
    }
}
comprobar('el diseño de serie tiene todos los huecos', $todosHuecos, true);
$nd = normalizar_diseno(['fondo' => ['color' => '#zzz', 'imagen' => '99'], 'elementos' => [
    ['clase' => 'hueco', 'campo' => 'titulo', 'x' => 5000, 'tam' => 'grande', 'color' => 'principal', 'alinear' => 'raro'],
    ['clase' => 'hueco', 'campo' => 'precios'],
    ['clase' => 'script', 'x' => 1],
    ['clase' => 'imagen', 'imagen' => 99],
    ['clase' => 'forma', 'relleno' => '#ff0000', 'opacidad' => 300],
]], 'portada', [], ['helvetica']);
comprobar('diseño: color raro al de fondo', $nd['fondo']['color'], 'fondo');
comprobar('diseño: imagen ajena fuera', $nd['fondo']['imagen'], '');
comprobar('diseño: quita lo no válido', array_column($nd['elementos'], 'clase'), ['hueco', 'forma']);
comprobar('diseño: posición limitada', $nd['elementos'][0]['x'], 960.0);
comprobar('diseño: tamaño por defecto', $nd['elementos'][0]['tam'], 13.0);
comprobar('diseño: alineación por defecto', $nd['elementos'][0]['alinear'], 'left');
comprobar('diseño: color propio en mayúsculas', $nd['elementos'][1]['relleno'], '#FF0000');
comprobar('diseño: opacidad máxima', $nd['elementos'][1]['opacidad'], 100);
comprobar('diseño: falta el subtítulo', huecos_que_faltan('portada', $nd), ['«Subtítulo»']);
comprobar('diseño: color de plantilla', color_diseno('principal', ['color_principal' => '#123456']), '#123456');
comprobar('diseño: cambiar ids de imagen', cambiar_imagenes_diseno(['fondo' => ['imagen' => '3'], 'elementos' => [['clase' => 'imagen', 'imagen' => 3], ['clase' => 'imagen', 'imagen' => 4]]], [3 => 7]),
    ['fondo' => ['imagen' => '7'], 'elementos' => [['clase' => 'imagen', 'imagen' => 7]]]);
$plBase = plantilla_basica() + ['actualizada' => null];
$pags = [['id' => 1, 'tipo' => 'portada', 'datos' => ['titulo' => 'Corto', 'subtitulo' => '']],
    ['id' => 2, 'tipo' => 'portada', 'datos' => ['titulo' => str_repeat('Título larguísimo que no cabe ', 8), 'subtitulo' => '']]];
$doc = documento_propuesta(propuesta_de_ejemplo(null), $pags, $plBase, []);
[$bytesPdf, $med] = pdf_y_medidas($doc['html'], '16:9');
$fuera = huecos_que_no_caben($doc['huecos'], $med);
comprobar('no cabe: PDF hecho', str_starts_with($bytesPdf, '%PDF'), true);
comprobar('no cabe: solo la página larga', array_column($fuera, 'id'), [2]);
comprobar('no cabe: el título', $fuera[1]['huecos'] ?? [], ['Título']);


echo "Texto con formato\n";
comprobar('rico: negrita y párrafo', html_texto_rico('Hola <b>mundo</b>'), '<p>Hola <strong>mundo</strong></p>');
comprobar('rico: listas y div', html_texto_rico('<div>Uno</div><ul><li><i>a</i></li><li>b</li></ul>fin'), '<p>Uno</p><ul><li><em>a</em></li><li>b</li></ul><p>fin</p>');
comprobar('rico: sin scripts ni atributos', html_texto_rico('<p style="color:red" onclick="x()">X<script>alert(1)</script></p><img src=x onerror=1><a href="javascript:1">l</a>'), '<p>X</p><p>l</p>');
comprobar('rico: escapa el texto', html_texto_rico('a &lt;b&gt; & c'), '<p>a &lt;b&gt; &amp; c</p>');
comprobar('rico: vacío', html_texto_rico('<p><br></p>'), '');
comprobar('rico: texto plano', texto_plano_de_html('<p>Uno</p><ul><li>a</li><li>b</li></ul>'), "Uno\n\n• a\n• b");
comprobar('rico: página nueva con editor', datos_pagina_de_post('texto', ['titulo' => 'T', 'texto_html' => '<b>Hola</b>'], [], [])['texto_html'], '<p><strong>Hola</strong></p>');
comprobar('rico: sin JavaScript, texto normal', datos_pagina_de_post('texto', ['titulo' => 'T', 'texto' => 'Hola'], [], [])['texto_html'], '');
comprobar('rico: HTML del hueco', html_de_texto(['texto' => "Uno\n\nDos", 'texto_html' => '']), '<p>Uno</p><p>Dos</p>');

echo "Filas e imágenes de página\n";
$precios = datos_pagina_de_post('precios', ['titulo' => 'P', 'filas' => array_map(fn ($i) => ['grupo' => '', 'concepto' => 'C' . $i, 'precio' => '10', 'unidad' => 'unico'], range(1, 12))], [], []);
comprobar('precios: más de 3 filas', count($precios['filas']), 12);
$fa = filas_ampliables(fn ($i, $f) => '<li data-i="' . $i . '">' . e($f['concepto']) . '</li>', [], ['concepto' => ''], 'Añadir', 5);
comprobar('filas: una vacía y la plantilla', substr_count($fa, '<li data-i='), 2);
comprobar('filas: índice para nuevas', str_contains($fa, 'data-i="__N__"'), true);
comprobar('imágenes: en cualquier página', datos_pagina_de_post('portada', ['titulo' => 'T', 'imagenes' => [['id' => 5], ['id' => 6, 'quitar' => '1'], ['id' => 99]]], [5, 6], [])['imagenes'], [['id' => 5, 'pie' => '']]);
comprobar('huecos: imagen en todos los tipos', isset(huecos_de_tipo('precios')['imagen2']), true);
$elImg = el('hueco', ['campo' => 'imagen1', 'w' => 100, 'h' => 50, 'ajuste' => 'cubrir']);
$rutaPng = RAIZ . '/public/assets/icono.png';
$ctxImg = ['imagenes' => [5 => $rutaPng], 'familias' => ['texto' => 'x', 'titulos' => 'x']];
comprobar('hueco imagen: sale la 1.ª', str_contains(html_elemento($elImg, 'portada', ['imagenes' => [['id' => 5, 'pie' => '']]], plantilla_basica(), $ctxImg, 'm1'), 'data:image/png'), true);
comprobar('hueco imagen: sin imagen no sale', html_elemento(array_merge($elImg, ['campo' => 'imagen2']), 'portada', ['imagenes' => [['id' => 5, 'pie' => '']]], plantilla_basica(), $ctxImg, 'm1'), '');

echo "Variantes de diseño\n";
$plId = insertar('plantillas_documento', ['nombre' => 'Prueba variantes', 'creada' => date('Y-m-d H:i:s')]);
$plV = plantilla_doc($plId);
comprobar('variantes: sin nada, solo la 1', variantes_diseno($plId, 'portada'), [1 => 'Diseño 1']);
$dV2 = ['fondo' => ['color' => 'secundario', 'imagen' => ''], 'elementos' => [el('hueco', ['campo' => 'titulo']), el('hueco', ['campo' => 'subtitulo'])]];
guardar_diseno($plId, 'portada', diseno_serie('portada'), 1, '');
guardar_diseno($plId, 'portada', $dV2, 2, 'Con foto');
$plV = plantilla_doc($plId);
comprobar('variantes: dos con nombre', variantes_diseno($plId, 'portada'), [1 => 'Diseño 1', 2 => 'Con foto']);
comprobar('variantes: la 2 es la suya', diseno_pagina($plV, 'portada', 2)['fondo']['color'], 'secundario');
comprobar('variantes: la 1 sigue', diseno_pagina($plV, 'portada', 1)['fondo']['color'], 'principal');
comprobar('variantes: la que no existe usa la 1', diseno_pagina($plV, 'portada', 5)['fondo']['color'], 'principal');
$docV = documento_propuesta(propuesta_de_ejemplo($plId), [['id' => 1, 'tipo' => 'portada', 'datos' => ['titulo' => 'Hola', 'diseno' => 2]]], $plV, []);
comprobar('variantes: el PDF usa la elegida', str_contains($docV['html'], 'background-color:' . $plV['color_secundario']), true);
consulta('DELETE FROM plantillas_documento WHERE id = ?', [$plId]);

echo "Presupuesto sin nombre de servicio\n";
$htmlPres = html_presupuesto(presupuesto_de_ejemplo(null), lineas_de_ejemplo(), plantilla_basica());
comprobar('presupuesto: sale el título', str_contains($htmlPres, 'Diseño de logotipo'), true);
comprobar('presupuesto: no sale el servicio', preg_match('~>\s*Logotipo\s*<~', $htmlPres), 0);
comprobar('presupuesto: sin «Opción»', str_contains($htmlPres, 'Opción'), false);

echo "Tabla de columnas y sin fondos\n";
$celda = fn (string $t) => ['titulo' => $t, 'items' => [], 'nota' => ''];
comprobar('tabla: página antigua es una fila', datos_pagina(['tipo' => 'columnas', 'datos' => json_encode(['titulo' => 'X', 'columnas' => [$celda('A'), $celda('B')]])])['tabla'], [[array_merge(CELDA_VACIA, $celda('A')), array_merge(CELDA_VACIA, $celda('B'))]]);
$tb = datos_pagina_de_post('columnas', ['titulo' => 'T', 'n_filas' => '2', 'tabla' => [
    [['titulo' => 'A'], ['titulo' => 'B'], ['titulo' => 'C'], ['titulo' => 'D']],
    [['titulo' => ''], ['titulo' => 'E']],
    [['titulo' => 'F']],
]], [], []);
comprobar('tabla: filas elegidas y máx. 3 columnas', array_map(fn ($f) => array_column($f, 'titulo'), $tb['tabla']), [['A', 'B', 'C'], ['E']]);
comprobar('tabla: máx. 3 filas', count(datos_pagina_de_post('columnas', ['n_filas' => '9', 'tabla' => array_fill(0, 5, [['titulo' => 'x']])], [], [])['tabla']), 3);
$htmlTabla = contenido_hueco('columnas', $tb, el('hueco', ['campo' => 'columnas']), []);
comprobar('tabla: una tabla por fila', substr_count($htmlTabla, '<table'), 2);
comprobar('tabla: sin fondo', str_contains($htmlTabla, 'fondo-'), false);
comprobar('servicios: sin fondo', str_contains(contenido_hueco('servicios', ['items' => [['nombre' => 'A', 'texto' => '']]], el('hueco', ['campo' => 'servicios']), []), 'fondo-'), false);
$nd2 = normalizar_diseno(['fondo' => ['color' => 'fondo'], 'elementos' => [['clase' => 'texto', 'texto' => 'Hola', 'relleno' => '#ff0000'], ['clase' => 'forma', 'relleno' => '#00ff00']]], 'texto', [], ['helvetica']);
comprobar('diseño: texto sin relleno, forma con relleno', array_column($nd2['elementos'], 'relleno'), ['', '#00FF00']);
comprobar('diseño: caja de texto sin fondo', str_contains(css_caja(array_merge(elemento_base('texto'), ['relleno' => '#FF0000']), plantilla_basica()), 'background'), false);

echo "Títulos de columna\n";
$elTit = normalizar_diseno(['fondo' => ['color' => 'fondo'], 'elementos' => [['clase' => 'hueco', 'campo' => 'columnas', 'color' => 'texto', 'tit_color' => 'principal', 'tit_negrita' => false, 'tit_tam' => 18]]], 'columnas', [], ['helvetica'])['elementos'][0];
comprobar('títulos: se guardan', [$elTit['tit_color'], $elTit['tit_negrita'], $elTit['tit_tam']], ['principal', false, 18.0]);
$viejo = normalizar_diseno(['fondo' => ['color' => 'fondo'], 'elementos' => [['clase' => 'hueco', 'campo' => 'columnas']]], 'columnas', [], ['helvetica'])['elementos'][0];
comprobar('títulos: diseño antiguo en negrita y color del texto', [$viejo['tit_color'], $viejo['tit_negrita'], $viejo['tit_tam']], ['', true, 0]);
$pl = plantilla_basica();
comprobar('títulos: css', css_titulos($elTit, $pl), 'font-weight:normal;color:' . color_diseno('principal', $pl) . ';font-size:18pt;');
$htmlTit = contenido_hueco('columnas', $tb, $elTit, ['estilo_tit' => css_titulos($elTit, $pl)]);
comprobar('títulos: en el PDF', str_contains($htmlTit, 'class="tit" style="font-weight:normal;'), true);

echo "Página sin título\n";
$serie = diseno_serie('columnas')['elementos'];
$iTit = array_search('titulo', array_column($serie, 'campo'));
$iCol = array_search('columnas', array_column($serie, 'campo'));
$iPie = array_search('pie', array_column($serie, 'campo'));
$re = reajustar_huecos_vacios($serie, [$iTit]);
comprobar('sin título: las columnas suben a su sitio', [$re[$iCol]['y'], $re[$iCol]['y'] + $re[$iCol]['h']], [$serie[$iTit]['y'], $serie[$iCol]['y'] + $serie[$iCol]['h']]);
comprobar('sin título: el pie no se mueve', $re[$iPie], $serie[$iPie]);
comprobar('con título: nada cambia', reajustar_huecos_vacios($serie, []), $serie);
$port = diseno_serie('portada')['elementos'];
$cp = array_column($port, 'campo');
$re = reajustar_huecos_vacios($port, [array_search('subtitulo', $cp)]);
comprobar('portada sin subtítulo: cliente se queda donde está', $re[array_search('cliente', $cp)], $port[array_search('cliente', $cp)]);
$re = reajustar_huecos_vacios($port, [array_search('titulo', $cp)]);
comprobar('portada sin título: sube el subtítulo', $re[array_search('subtitulo', $cp)]['y'], $port[array_search('titulo', $cp)]['y']);
comprobar('sin título no sale nada', texto_hueco('titulo', ['titulo' => ''], 'precios', []), '');

echo "Columna en lista o texto corrido\n";
$dc = datos_pagina_de_post('columnas', ['n_filas' => 1, 'tabla' => [[
    ['titulo' => 'A', 'formato' => 'lista', 'items' => "uno\ndos"],
    ['titulo' => 'B', 'formato' => 'texto', 'items' => "Primer párrafo\nsigue.\n\nSegundo."],
]]], [], []);
comprobar('formato: lista guarda puntos', [$dc['tabla'][0][0]['formato'], $dc['tabla'][0][0]['items'], $dc['tabla'][0][0]['texto']], ['lista', ['uno', 'dos'], '']);
comprobar('formato: texto guarda el texto', [$dc['tabla'][0][1]['formato'], $dc['tabla'][0][1]['items'], $dc['tabla'][0][1]['texto']], ['texto', [], "Primer párrafo\nsigue.\n\nSegundo."]);
$hc = contenido_hueco('columnas', $dc, elemento_base('hueco'), []);
comprobar('formato: texto corrido en párrafos', [substr_count($hc, '<p class="corrido">'), str_contains($hc, 'Primer párrafo<br />'), substr_count($hc, '<li>')], [2, true, 2]);
comprobar('formato: datos antiguos son lista', tabla_columnas(['tabla' => [[['titulo' => 'X', 'items' => ['a']]]]])[0][0]['formato'], 'lista');

echo "Interlineado igual que el editor\n";
comprobar('interlineado: factor de Helvetica', factor_linea_fuente('helvetica'), 1.0175);
$famT = ['texto' => "'Helvetica'", 'titulos' => "'Helvetica'", '_factor' => ['texto' => 1.34, 'titulos' => 1.0175]];
comprobar('interlineado: se corrige por la fuente', str_contains(css_texto(['fuente' => 'texto', 'tam' => 10, 'interlineado' => 0.8, 'color' => '', 'alinear' => 'left', 'negrita' => false, 'cursiva' => false, 'mayus' => false, 'espaciado' => 0], plantilla_basica(), $famT), 'line-height:' . round(0.8 / 1.34, 4) . ';'), true);

echo "Condiciones medidas\n";
$hc = null;
foreach (diseno_serie('condiciones')['elementos'] as $e) { if (($e['campo'] ?? '') === 'clausulas') { $hc = $e; } }
$pc = partir_condiciones(['Una.', 'Dos.', 'Tres.'], $hc, plantilla_basica(), diseno_serie('condiciones'));
comprobar('condiciones: cortas, todas en la primera columna', [count($pc), count($pc[0]), count($pc[0][0])], [1, 1, 3]);
$largas = array_fill(0, 40, str_repeat('Texto de una cláusula bastante larga para llenar varias líneas. ', 4));
$pc = partir_condiciones($largas, $hc, plantilla_basica(), diseno_serie('condiciones'));
comprobar('condiciones: largas, siguen en otra página', count($pc) > 1 && count($pc[0]) === 2, true);
comprobar('condiciones: no se pierde ninguna', array_sum(array_map(fn ($pg) => array_sum(array_map('count', $pg)), $pc)), 40);

echo "Etiquetas de tarea\n";
$tp = fn (int $id, int $min, array $extra = []) => array_merge(['id' => $id, 'proyecto_id' => 1, 'nombre' => "T$id", 'estado' => 'por_hacer', 'prioridad' => 'normal',
    'minutos_estimados' => $min, 'restantes' => $min, 'fecha' => null, 'hora' => null, 'orden' => $id, 'no_partir' => 0, 'fecha_entrega' => null, 'fecha_inicio' => null], $extra);
consulta('DELETE FROM eventos_calendario');
guardar_ajuste('margen_diario', '0');
comprobar('etiquetas: sin nada', clave_prioridad([]), 'normal');
comprobar('etiquetas: urgente e importante', clave_prioridad(['urgente' => 1, 'importante' => 1]), 'urgente_importante');
comprobar('etiquetas: prioritario manda', clave_prioridad(['prioritaria' => 1, 'urgente' => 1]), 'prioritario');
comprobar('etiquetas: lista y orden', etiquetas_tarea(['importante' => 1, 'urgente' => 1, 'prioritaria' => 0, 'fecha_fija' => 1]), ['urgente' => 'Urgente', 'importante' => 'Importante', 'fecha_fija' => 'Fecha fija']);
comprobar('etiquetas: con hora es fecha fija', array_keys(etiquetas_tarea(['urgente' => 0, 'hora' => '10:00:00'])), ['fecha_fija']);
comprobar('etiquetas: deducidas de prioridad vieja', array_keys(etiquetas_tarea(['prioridad' => 'urgente_importante'])), ['urgente', 'importante']);
comprobar('etiquetas: html', etiquetas_tarea_html(['prioritaria' => 1, 'urgente' => 0]), '<span class="etq etq--prioritaria">Prioritario</span>');
$p = plan_calcular([], $lunes, [$tp(1, 60, ['prioridad' => 'importante']), $tp(2, 60, ['prioridad' => 'urgente']), $tp(3, 60, ['prioridad' => 'prioritario']), $tp(4, 60, ['prioridad' => 'urgente_importante'])]);
comprobar('orden: prioritario, urgente e importante, urgente, importante', array_column($p['dias']['2026-12-14']['bloques'], 'tarea_id'), [3, 4, 2, 1]);
$p = plan_calcular([], $lunes, [$tp(1, 60, ['fecha' => '2026-12-14', 'prioridad' => 'prioritario']), $tp(2, 60, ['fecha' => '2026-12-14', 'fecha_fija' => 1])]);
comprobar('orden: en su día, fecha fija primero', array_column($p['dias']['2026-12-14']['bloques'], 'tarea_id'), [2, 1]);
guardar_ajuste('jornada_finalizada', '2026-12-14 12:00');
comprobar('jornada: finalizada', jornada_finalizada('2026-12-14'), '12:00');
comprobar('jornada: otro día no', jornada_finalizada('2026-12-15'), null);
$p = plan_calcular([], $lunes, [$tp(1, 60)]);
comprobar('jornada finalizada: nada más hoy', [$p['dias']['2026-12-14']['bloques'] ?? [], $p['tareas'][1]['primero']], [[], '2026-12-15']);
guardar_ajuste('jornada_finalizada', '');
$p = plan_calcular([], $lunes, [$tp(1, 60)]);
comprobar('jornada reanudada', $p['tareas'][1]['primero'], '2026-12-14');

echo "Interfaz\n";
comprobar('iniciales de dos palabras', iniciales('Cliente de prueba'), 'CP');
comprobar('iniciales con paréntesis', iniciales('Malpe (tareas propias)'), 'MT');
comprobar('iniciales de una palabra', iniciales('Etera'), 'E');
comprobar('whatsapp móvil español', enlace_whatsapp('600 11 22 33'), 'https://wa.me/34600112233');
comprobar('whatsapp con 0034', enlace_whatsapp('0034 600112233'), 'https://wa.me/34600112233');
comprobar('menú: documentos de propuestas', seccion_menu('documentos', '/propuestas/3'), 'propuestas');
comprobar('menú: plantillas', seccion_menu('documentos', '/plantillas/1/diseno'), 'plantillas');
comprobar('menú: presupuestos', seccion_menu('documentos', '/presupuestos'), 'presupuestos');
$arbol = arbol_proyectos();
comprobar('árbol: un grupo por tipo de proyecto', count($arbol), (int) valor('SELECT COUNT(*) FROM tipos_proyecto'));
comprobar('árbol: solo proyectos activos', array_sum(array_map(fn ($t) => count($t['proyectos']), $arbol)), (int) valor("SELECT COUNT(*) FROM proyectos WHERE estado IN ('" . implode("','", ESTADOS_ACTIVOS) . "')"));

echo "Contactos\n";
comprobar('NIF normalizado', normalizar_nif(' b-12.345 678 '), 'B12345678');
comprobar('DNI es persona', es_nif_persona('12345678z'), true);
comprobar('NIE es persona', es_nif_persona('X1234567L'), true);
comprobar('CIF es empresa', es_nif_persona('B12345678'), false);
comprobar('etiquetas sin repetir', etiquetas_lista(' web, Web ;diseño|| '), ['web', 'diseño']);
comprobar('dirección completa', direccion_completa(['direccion' => 'C/ Sol 5', 'codigo_postal' => '06800', 'poblacion' => 'Mérida', 'provincia' => 'Badajoz', 'pais' => 'España']), "C/ Sol 5\n06800 Mérida (Badajoz)\nEspaña");
comprobar('dirección sin provincia repetida', direccion_completa(['direccion' => '', 'codigo_postal' => '10001', 'poblacion' => 'Cáceres', 'provincia' => 'Cáceres', 'pais' => '']), '10001 Cáceres');
comprobar('móvil español', es_movil('+34 600 11 22 33'), true);
comprobar('fijo no es móvil', es_movil('927 11 22 33'), false);
comprobar('WhatsApp a la persona de contacto si el fijo no vale', medios_contacto(['correo' => '', 'telefono' => '927112233', 'movil' => ''], [['correo' => 'a@b.es', 'telefono' => '635407338']]), ['correo' => 'a@b.es', 'telefono' => '927112233', 'movil' => '635407338']);
comprobar('separador punto y coma', separador_csv("a;b;c\n1;2;3"), ';');
comprobar('separador coma', separador_csv("a,b,c"), ',');
comprobar('CSV de Excel (Windows-1252)', leer_csv(mb_convert_encoding("Nombre;Población\nÑu;Cáceres\n;\nOtro;Mérida", 'Windows-1252', 'UTF-8')), ['cabeceras' => ['Nombre', 'Población'], 'filas' => [['Ñu', 'Cáceres'], ['Otro', 'Mérida']], 'numeros' => [2, 4]]);
comprobar('CSV con BOM y comillas', leer_csv("\xEF\xBB\xBFNombre,Notas\n\"Pérez, Ana\",\"dos\nlíneas\"")['filas'], [['Pérez, Ana', "dos\nlíneas"]]);
comprobar('adivinar columnas', array_map('adivinar_campo', ['Nombre', 'Nombre fiscal', 'NIF/CIF', 'E-mail', 'Teléfono móvil', 'C.P.', 'Población', 'Tags', 'Otra cosa']),
    ['nombre_comercial', 'razon_social', 'nif', 'correo', 'movil', 'codigo_postal', 'poblacion', 'etiquetas', '']);
$mapa = ['nombre_comercial', 'nif', 'tipo_contacto', 'correo', 'etiquetas', 'etiquetas'];
$d = contacto_desde_fila(['Imprenta', 'b-06999888', 'Proveedor', 'no-es-correo', 'papel', 'Papel, urgente'], $mapa);
comprobar('importar: proveedor, empresa y NIF limpio', [$d['tipo_contacto'], $d['persona'], $d['nif']], ['proveedor', 0, 'B06999888']);
comprobar('importar: etiquetas juntas', $d['etiquetas'], 'papel, urgente');
comprobar('importar: email no válido va a notas', [$d['correo'], str_contains($d['notas'], 'no-es-correo')], ['', true]);
comprobar('importar: sin nombre usa la razón social', contacto_desde_fila(['', 'Fiscal SL'], ['nombre_comercial', 'razon_social'])['nombre_comercial'], 'Fiscal SL');
$plan = plan_importacion([['Ana', '12345678Z', ''], ['Ana bis', '12345678Z', ''], ['Bodega', '', ''], ['', 'B11111111', 'x@y.es'], ['bodega', '', '']], ['nombre_comercial', 'nif', 'correo'], ['nif' => ['12345678Z' => 7], 'nombre' => []], [2, 3, 4, 5, 7]);
comprobar('importar: duplicado por NIF', [$plan[0]['duplicado'], $plan[0]['repetido']], [7, null]);
comprobar('importar: repetido en el archivo', [$plan[1]['repetido'], $plan[4]['repetido']], [2, 4]);
comprobar('importar: fila sin nombre', $plan[3]['error'], 'Sin nombre');
comprobar('importar: nº de fila real', $plan[4]['n'], 7);
$_POST = [];
$prov = insertar('clientes', ['nombre_comercial' => 'Proveedor de prueba', 'tipo_contacto' => 'proveedor', 'creado' => date('Y-m-d H:i:s')]);
comprobar('los proveedores no salen al elegir cliente', isset(opciones_clientes()[$prov]), false);
comprobar('salvo si ya estaba elegido', isset(opciones_clientes($prov)[$prov]), true);
consulta('DELETE FROM clientes WHERE id = ?', [$prov]);

echo "Importar Excel\n";
// Excel mínimo como el de Holded: título arriba, fila vacía, cabeceras en la 4, fecha, teléfono 0 y CP numérico.
$xlsx = tempnam(sys_get_temp_dir(), 'prueba');
$z = new ZipArchive();
$z->open($xlsx, ZipArchive::OVERWRITE);
$z->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>');
$z->addFromString('xl/workbook.xml', '<?xml version="1.0"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Holded" sheetId="1" r:id="rId1"/></sheets></workbook>');
$z->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Target="worksheets/hoja.xml"/></Relationships>');
$z->addFromString('xl/styles.xml', '<?xml version="1.0"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><cellXfs count="2"><xf numFmtId="0"/><xf numFmtId="22"/></cellXfs></styleSheet>');
$z->addFromString('xl/sharedStrings.xml', '<?xml version="1.0"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><si><t>Estudio</t></si><si><t>Creado</t></si><si><t>Nombre</t></si><si><t>ID</t></si><si><t>Teléfono</t></si><si><t>Código postal</t></si><si><t>País</t></si><si><t>Tipo</t></si><si><t>Tipo de contacto</t></si><si><t>Bodegas Ñúñez</t></si><si><t>B06123456</t></si><si><t>España - Península y Baleares</t></si><si><t>Acreedor</t></si><si><t>Empresa</t></si><si><r><t>Ana </t></r><r><t>Ruiz</t></r></si><si><t>Persona</t></si><si><t>Pie</t></si></sst>');
$z->addFromString('xl/worksheets/hoja.xml', '<?xml version="1.0"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
    . '<row r="1"><c r="A1" t="s"><v>0</v></c></row>'
    . '<row r="4"><c r="A4" t="s"><v>1</v></c><c r="B4" t="s"><v>2</v></c><c r="C4" t="s"><v>3</v></c><c r="D4" t="s"><v>4</v></c><c r="E4" t="s"><v>5</v></c><c r="F4" t="s"><v>6</v></c><c r="G4" t="s"><v>7</v></c><c r="H4" t="s"><v>8</v></c></row>'
    . '<row r="5"><c r="A5" s="1"><v>45658.5</v></c><c r="B5" t="s"><v>9</v></c><c r="C5" t="s"><v>10</v></c><c r="D5"><v>924123456</v></c><c r="E5"><v>6001</v></c><c r="F5" t="s"><v>11</v></c><c r="G5" t="s"><v>12</v></c><c r="H5" t="s"><v>13</v></c></row>'
    . '<row r="6"><c r="B6" t="s"><v>14</v></c><c r="D6"><v>0.0</v></c><c r="H6" t="s"><v>15</v></c></row>'
    . '<row r="8"><c r="A8" t="s"><v>16</v></c></row>'
    . '</sheetData></worksheet>');
$z->close();
$tabla = leer_csv((string) file_get_contents($xlsx));
unlink($xlsx);
comprobar('Excel: cabeceras tras los títulos', $tabla['cabeceras'], ['Creado', 'Nombre', 'ID', 'Teléfono', 'Código postal', 'País', 'Tipo', 'Tipo de contacto']);
comprobar('Excel: filas y su número', [count($tabla['filas']), $tabla['numeros']], [3, [5, 6, 8]]);
comprobar('Excel: fecha, número entero y texto con formato', [$tabla['filas'][0][0], $tabla['filas'][0][3], $tabla['filas'][1][1]], ['2025-01-01 12:00:00', '924123456', 'Ana Ruiz']);
$mapaX = array_map('adivinar_campo', $tabla['cabeceras']);
comprobar('Excel: columnas de Holded reconocidas', $mapaX, ['creado', 'nombre_comercial', 'nif', 'telefono', 'codigo_postal', 'pais', 'tipo_contacto', 'persona']);
$planX = plan_importacion($tabla['filas'], $mapaX, ['nif' => [], 'nombre' => []], $tabla['numeros']);
comprobar('Excel: el pie de una celda no cuenta', count($planX), 2);
$d1 = $planX[0]['datos'];
comprobar('Excel: acreedor, empresa, CP con cero, España y alta', [$d1['tipo_contacto'], $d1['persona'], $d1['codigo_postal'], $d1['pais'], $d1['creado']], ['proveedor', 0, '06001', 'España', '2025-01-01 12:00:00']);
comprobar('Excel: persona y teléfono 0 vacío', [$planX[1]['datos']['persona'], $planX[1]['datos']['telefono']], [1, '']);
comprobar('alta en DD/MM/AAAA', leer_fecha_alta('05/03/2024'), '2024-03-05 00:00:00');
comprobar('alta que no se entiende', leer_fecha_alta('ayer'), '');

echo "Catálogo y presupuestos\n";
comprobar('código desde el nombre', [codigo_de_nombre_011('Diseño de logotipo'), codigo_de_nombre_011('Web'), codigo_de_nombre_011('Sí')], ['DIS-LOG', 'WEB', 'SERV']);
comprobar('servicios con código tras migrar', (int) valor("SELECT COUNT(*) FROM servicios WHERE codigo = ''"), 0);
comprobar('línea con descuento', importe_linea(['precio' => 600, 'cantidad' => 1, 'descuento_pct' => 10]), 540.0);
comprobar('línea antigua sin descuento no cambia', importe_linea(['precio' => 50, 'cantidad' => 6]), 300.0);
$calc3 = calculo_presupuesto(['descuento_pct' => 0, 'descuento_importe' => 0], [
    ['id' => 1, 'precio' => 600, 'cantidad' => 1, 'descuento_pct' => 10, 'opcion' => 0, 'elegida' => 0],
    ['id' => 2, 'precio' => 80, 'cantidad' => 4, 'descuento_pct' => 0, 'opcion' => 0, 'elegida' => 0],
]);
comprobar('total con descuento por línea', [$calc3['subtotal'], $calc3['total']], [860.0, 860.0]);
$errL = [];
$libre = leer_linea(['servicio_id' => '', 'descripcion' => ' Montaje ', 'calculadora' => '1', 'personas' => '2', 'horas' => '3', 'precio_hora' => '40', 'cantidad' => '1', 'descuento_pct' => '', 'unidad' => 'h'], null, $errL);
comprobar('línea libre con calculadora', [$libre['servicio_id'], $libre['descripcion'], $libre['precio'], $libre['descuento_pct'], $errL], [null, 'Montaje', 240.0, 0.0, []]);
$sid1 = (int) valor('SELECT id FROM servicios ORDER BY id LIMIT 1');
$conS = leer_linea(['servicio_id' => (string) $sid1, 'descripcion' => 'Logo', 'precio' => '600', 'cantidad' => '1', 'descuento_pct' => '150'], null, $errL);
comprobar('línea con servicio y descuento imposible', [$conS['servicio_id'], $conS['descuento_pct'], isset($errL['lineas'])], [$sid1, 0.0, true]);
comprobar('horas sugeridas: calculadora', minutos_sugeridos_linea(['calculadora' => 1, 'personas' => 2, 'horas' => 3, 'cantidad' => 1, 'unidad' => '']), 360);
comprobar('horas sugeridas: unidad en horas', minutos_sugeridos_linea(['calculadora' => 0, 'horas' => null, 'cantidad' => 4, 'unidad' => 'h']), 240);
comprobar('horas sugeridas: ninguna', minutos_sugeridos_linea(['calculadora' => 0, 'horas' => null, 'cantidad' => 1, 'unidad' => 'ud']), 0);
$libres = lineas_libres([
    ['id' => 7, 'servicio_id' => null, 'descripcion' => 'Montaje', 'notas' => 'Dos personas', 'calculadora' => 1, 'personas' => 2, 'horas' => 3, 'cantidad' => 1, 'unidad' => '', 'opcion' => 0, 'elegida' => 0, 'precio' => 240, 'descuento_pct' => 0],
    ['id' => 8, 'servicio_id' => null, 'descripcion' => 'Envío', 'notas' => '', 'calculadora' => 0, 'personas' => 1, 'horas' => null, 'cantidad' => 1, 'unidad' => '', 'opcion' => 0, 'elegida' => 0, 'precio' => 20, 'descuento_pct' => 0],
    ['id' => 9, 'servicio_id' => $sid1, 'descripcion' => 'Logo', 'notas' => '', 'calculadora' => 0, 'personas' => 1, 'horas' => null, 'cantidad' => 1, 'unidad' => '', 'opcion' => 0, 'elegida' => 0, 'precio' => 600, 'descuento_pct' => 0],
]);
comprobar('solo las líneas sin servicio son libres', array_column($libres, 'id'), [7, 8]);
$dec = decision_libres($libres, false);
comprobar('libres: con horas crea tarea, sin horas no', [$dec[7]['crear'], $dec[7]['minutos'], $dec[8]['crear']], [true, 360, false]);
$_POST['libre'] = [7 => ['crear' => '1', 'horas' => '5'], 8 => ['crear' => '0', 'horas' => '']];
$antesT = (int) valor('SELECT COUNT(*) FROM tareas WHERE proyecto_id = ?', [$proy]);
comprobar('libres: se crea una tarea', crear_tareas_libres($proy, decision_libres($libres, true)), 1);
unset($_POST['libre']);
comprobar('libres: tarea con sus horas y notas', fila('SELECT nombre, minutos_estimados, notas, proyecto_servicio_id FROM tareas WHERE proyecto_id = ? ORDER BY id DESC LIMIT 1', [$proy]),
    ['nombre' => 'Montaje', 'minutos_estimados' => 300, 'notas' => 'Dos personas', 'proyecto_servicio_id' => null]);
comprobar('libres: solo una tarea más', (int) valor('SELECT COUNT(*) FROM tareas WHERE proyecto_id = ?', [$proy]), $antesT + 1);
comprobar('vencimiento', vencimiento_presupuesto(['fecha' => '2026-12-21', 'validez_dias' => 30]), '2027-01-20');
consulta("UPDATE servicios SET precio = 600, unidad = 'ud' WHERE id = ?", [$sid1]);
$cat = array_column(catalogo_servicios(), null, 'id');
comprobar('catálogo con precio y código', [$cat[$sid1]['precio'], $cat[$sid1]['unidad'], $cat[$sid1]['codigo'] !== ''], [600.0, 'ud', true]);
$pEj = presupuesto_de_ejemplo(null);
$htmlEj = html_presupuesto($pEj, lineas_de_ejemplo(), plantilla_basica());
comprobar('PDF: texto al inicio y columna de descuento', [str_contains($htmlEj, 'Gracias por contar'), str_contains($htmlEj, '10 %'), str_contains($htmlEj, '6 foto')], [true, true, true]);
$htmlSin = html_presupuesto(['mostrar_inicio' => 0, 'mostrar_final' => 0] + $pEj, lineas_de_ejemplo(), plantilla_basica());
comprobar('PDF: textos ocultos con su casilla', [str_contains($htmlSin, 'Gracias por contar'), str_contains($htmlSin, 'presupuesto de ejemplo para ver')], [false, false]);

echo "Proyectos (fase 4)\n";
$tiposV = tipos_proyecto_visual();
$porClave = array_column($tiposV, null, 'clave');
comprobar('tipos con icono y color tras migrar', [$porClave['web']['icono'], (int) $porClave['web']['color'], $porClave['propio']['icono']], ['pantalla', 1, 'casa']);
comprobar('sin «Propio» al elegir tipo', in_array('propio', array_column(tipos_proyecto_visual(false), 'clave'), true), false);
comprobar('icono del tipo con su tono', str_contains(icono_tipo_html($porClave['foto'], 'grande'), 'tono--3 tipo-cuadro--grande'), true);
$resS = servicios_con_resumen();
$s1 = null;
foreach ($resS as $lista) { foreach ($lista as $s) { if ($s['n_tareas'] && !$s1) { $s1 = $s; } } }
comprobar('resumen de servicio: tareas, checklist y horas', [$s1['n_tareas'] === count($s1['tareas']), $s1['n_sub'] === array_sum(array_map(fn ($t) => count($t['subtareas']), $s1['tareas'])), $s1['minutos'] === array_sum(array_column($s1['tareas'], 'minutos_defecto')), $s1['minutos'] > 0], [true, true, true, true]);
$blanco = insertar('proyectos', ['nombre' => 'Mochilas', 'cliente_id' => null, 'tipo_proyecto_id' => (int) $porClave['grafico']['id'], 'estado' => 'por_empezar', 'estado_cambiado' => date('Y-m-d H:i:s'), 'creado' => date('Y-m-d H:i:s')]);
$pt1 = $s1['tareas'][0];
$pt2 = $s1['tareas'][1];
comprobar('biblioteca: crea las tareas elegidas', crear_tareas_biblioteca($blanco, null, [(int) $pt1['id'] => 90, (int) $pt2['id'] => 0]), 2);
$tb = filas('SELECT * FROM tareas WHERE proyecto_id = ? ORDER BY orden', [$blanco]);
comprobar('biblioteca: nombre, horas, tipo y plantilla', [$tb[0]['nombre'], (int) $tb[0]['minutos_estimados'], (int) $tb[0]['tipo_tarea_id'], (int) $tb[0]['plantilla_tarea_id'], $tb[0]['proyecto_servicio_id'], (int) $tb[1]['minutos_estimados']],
    [$pt1['nombre'], 90, (int) $pt1['tipo_tarea_id'], (int) $pt1['id'], null, 0]);
comprobar('biblioteca: copia el checklist', (int) valor('SELECT COUNT(*) FROM subtareas WHERE tarea_id = ?', [$tb[0]['id']]), count($pt1['subtareas']));
comprobar('biblioteca: nada elegido, nada creado', crear_tareas_biblioteca($blanco, null, []), 0);
consulta('INSERT INTO registros_tiempo (tarea_id, inicio, fin) VALUES (?, ?, ?)', [$tb[0]['id'], '2026-12-01 09:00:00', '2026-12-01 11:00:00']);
$tbr = tareas_proyecto($blanco);
$realesB = minutos_reales(array_column($tbr, 'id'));
foreach ($tbr as &$t) { $t['minutos_reales'] = $realesB[(int) $t['id']] ?? 0; }
unset($t);
$hb = resumen_horas_proyecto($tbr, []);
comprobar('resumen: estimadas y reales del proyecto', [$hb['estimados'], $hb['reales']], [90, 120]);
comprobar('resumen: sin servicios va a «Otras tareas»', [array_keys($hb['por_servicio']), $hb['por_servicio'][0]['tareas']], [[0], 2]);
comprobar('resumen: por tipo de tarea', array_sum(array_column($hb['por_tipo'], 'reales')), 120);
comprobar('carpeta limpia', [limpiar_carpeta('  Bocetos / finales  '), limpiar_carpeta('')], ['Bocetos finales', '']);
$notaSin = insertar('cliente_notas', ['cliente_id' => null, 'proyecto_id' => $blanco, 'texto' => 'Tonos tierra', 'creada' => date('Y-m-d H:i:s')]);
comprobar('nota de proyecto sin cliente', (int) valor('SELECT COUNT(*) FROM cliente_notas WHERE proyecto_id = ?', [$blanco]), 1);
$_POST = [];
comprobar('volver de una nota sin cliente: al proyecto', volver_de(['cliente_id' => null, 'proyecto_id' => $blanco], 'notas'), '/proyectos/' . $blanco . '#notas');
comprobar('volver de un documento con cliente: al cliente', volver_de(['cliente_id' => 3, 'proyecto_id' => $blanco], 'documentos'), '/clientes/3#documentos');
$_POST['volver'] = 'proyecto';
comprobar('volver pedido al proyecto: pestaña Archivos', volver_de(['cliente_id' => 3, 'proyecto_id' => $blanco], 'documentos'), '/proyectos/' . $blanco . '#archivos');
$_POST = [];
comprobar('ruta de un documento sin cliente', str_ends_with(ruta_doc(['cliente_id' => null, 'proyecto_id' => $blanco, 'archivo' => '../x.pdf']), 'proyectos/' . $blanco . '/x.pdf'), true);

echo "Tareas como ClickUp (fase 5)\n";
$tipoT = (int) valor('SELECT id FROM tipos_tarea ORDER BY orden LIMIT 1');
$p5 = insertar('proyectos', ['nombre' => 'Fase 5', 'cliente_id' => null, 'tipo_proyecto_id' => (int) $porClave['web']['id'], 'estado' => 'en_curso', 'fecha_inicio' => '2026-01-05', 'estado_cambiado' => date('Y-m-d H:i:s'), 'creado' => date('Y-m-d H:i:s')]);
$ps5 = insertar('proyecto_servicios', ['proyecto_id' => $p5, 'nombre' => 'Web', 'tipo_proyecto_id' => (int) $porClave['web']['id'], 'orden' => 1]);
// Migración: una subtarea «de antes» (sin checklist) pasa a un checklist sin perder nada.
$vieja = insertar('tareas', ['proyecto_id' => $p5, 'nombre' => 'Vieja', 'tipo_tarea_id' => $tipoT, 'minutos_estimados' => 60, 'creada' => date('Y-m-d H:i:s')]);
insertar('subtareas', ['tarea_id' => $vieja, 'texto' => 'Paso 1', 'hecha' => 1, 'orden' => 1]);
insertar('subtareas', ['tarea_id' => $vieja, 'texto' => 'Paso 2', 'orden' => 2]);
(require __DIR__ . '/../database/migraciones/013_tareas_clickup.php')(bd());
$cl = checklists_de_tarea($vieja);
comprobar('migración: las subtareas pasan a un checklist', [count($cl), $cl[0]['titulo'], array_column($cl[0]['elementos'], 'texto'), $cl[0]['hechos']], [1, 'Checklist', ['Paso 1', 'Paso 2'], 1]);
comprobar('migración: nada sin checklist', (int) valor('SELECT COUNT(*) FROM subtareas WHERE checklist_id IS NULL'), 0);
comprobar('migración repetida no duplica', (function () use ($vieja) { (require __DIR__ . '/../database/migraciones/013_tareas_clickup.php')(bd()); return count(checklists_de_tarea($vieja)); })(), 1);
$otro = insertar('checklists', ['tarea_id' => $vieja, 'titulo' => 'Antes de entregar', 'orden' => 2]);
anadir_elemento_checklist($vieja, 'Revisar ortografía', 0, null, $otro);
anadir_elemento_checklist($vieja, 'Paso 3');
$cl = checklists_de_tarea($vieja);
comprobar('varios checklists con su título y progreso', array_map(fn ($c) => $c['titulo'] . ' ' . $c['hechos'] . '/' . count($c['elementos']), $cl), ['Checklist 1/3', 'Antes de entregar 0/1']);
$sinCl = insertar('tareas', ['proyecto_id' => $p5, 'nombre' => 'Sin checklist', 'tipo_tarea_id' => $tipoT, 'creada' => date('Y-m-d H:i:s')]);
anadir_elemento_checklist($sinCl, 'Primero');
comprobar('el primer elemento crea el checklist', array_column(checklists_de_tarea($sinCl), 'titulo'), ['Checklist']);
crear_tareas_biblioteca($p5, null, [(int) $pt1['id'] => 30]);
comprobar('biblioteca: el checklist copiado tiene su checklist', (int) valor('SELECT COUNT(*) FROM subtareas s JOIN tareas t ON t.id = s.tarea_id WHERE t.proyecto_id = ? AND s.checklist_id IS NULL', [$p5]), 0);
// Subtareas de verdad.
$madre = insertar('tareas', ['proyecto_id' => $p5, 'proyecto_servicio_id' => $ps5, 'nombre' => 'Diseño web', 'tipo_tarea_id' => $tipoT, 'minutos_estimados' => 240, 'creada' => date('Y-m-d H:i:s')]);
[$h1, $antes] = crear_subtarea(fila('SELECT * FROM tareas WHERE id = ?', [$madre]), 'Home', 120, $tipoT);
[$h2, $antes2] = crear_subtarea(fila('SELECT * FROM tareas WHERE id = ?', [$madre]), 'Contacto', 60, $tipoT);
comprobar('primera subtarea: la madre pasa a la suma de sus hijas', [$antes, $antes2, (int) valor('SELECT minutos_estimados FROM tareas WHERE id = ?', [$madre])], [240, 0, 0]);
comprobar('la subtarea hereda proyecto y servicio', array_map('intval', array_values(fila('SELECT proyecto_id, proyecto_servicio_id, padre_id FROM tareas WHERE id = ?', [$h1]))), [$p5, $ps5, $madre]);
$fm = fila('SELECT t.*, ' . sql_cuentas_tarea() . ' FROM tareas t WHERE t.id = ?', [$madre]);
comprobar('duración de la madre = suma de las hijas', [minutos_tarea_total($fm), (int) $fm['n_hijas']], [180, 2]);
$hija = fila('SELECT * FROM tareas WHERE id = ?', [$h1]);
$falla = false;
try { crear_subtarea($hija, 'Nieta', 10, $tipoT); } catch (InvalidArgumentException) { $falla = true; }
comprobar('una subtarea no tiene subtareas', $falla, true);
$enPlan = array_filter(tareas_para_plan(), fn ($t) => in_array((int) $t['id'], [$madre, $h1, $h2], true));
comprobar('el reparto coloca las hijas, no la madre', array_map(fn ($t) => (int) $t['id'], array_values($enPlan)), [$h1, $h2]);
consulta('INSERT INTO registros_tiempo (tarea_id, inicio, fin) VALUES (?, ?, ?)', [$madre, '2026-12-01 09:00:00', '2026-12-01 09:30:00']);
$soloP5 = array_values(array_filter(tareas_para_plan(), fn ($t) => (int) $t['proyecto_id'] === $p5 && in_array((int) $t['id'], [$madre, $h1, $h2], true)));
comprobar('sin tiempo doble: lo que queda es lo de las hijas', array_sum(array_column($soloP5, 'restantes')), 180);
$planP5 = plan_calcular([], $lunes, $soloP5);
comprobar('sin tiempo doble: el plan coloca 3 h', array_sum(array_column($planP5['tareas'], 'colocados')), 180);
$tp5 = array_filter(tareas_proyecto($p5), fn ($t) => in_array((int) $t['id'], [$madre, $h1, $h2], true));
comprobar('sin tiempo doble: suma del proyecto', array_sum(array_column($tp5, 'minutos_estimados')), 180);
mover_orden('tareas', $h2, 'arriba', 'padre_id', $madre);
comprobar('ordenar subtareas entre hermanas', array_map('intval', array_column(filas('SELECT id FROM tareas WHERE padre_id = ? ORDER BY orden', [$madre]), 'id')), [$h2, $h1]);
$tops = array_map('intval', array_column(filas('SELECT id FROM tareas WHERE proyecto_id = ? AND padre_id IS NULL ORDER BY orden, id', [$p5]), 'id'));
mover_orden('tareas', $madre, 'arriba', 'proyecto_id', $p5, 'padre_id IS NULL');
$tops2 = array_map('intval', array_column(filas('SELECT id FROM tareas WHERE proyecto_id = ? AND padre_id IS NULL ORDER BY orden, id', [$p5]), 'id'));
comprobar('ordenar tareas sin contar las subtareas', array_search($madre, $tops2, true), array_search($madre, $tops, true) - 1);
// Fecha de inicio de la tarea: el reparto no la pone antes.
$ini = insertar('tareas', ['proyecto_id' => $p5, 'nombre' => 'Con inicio', 'tipo_tarea_id' => $tipoT, 'minutos_estimados' => 60, 'fecha_inicio' => '2026-12-16', 'creada' => date('Y-m-d H:i:s')]);
$fi = array_values(array_filter(tareas_para_plan(), fn ($t) => (int) $t['id'] === $ini));
comprobar('inicio de la tarea (más tarde que el del proyecto)', $fi[0]['fecha_inicio'], '2026-12-16');
comprobar('el reparto respeta el inicio de la tarea', plan_calcular([], $lunes, $fi)['tareas'][$ini]['primero'], '2026-12-16');
// Comentarios.
insertar('comentarios', ['proyecto_id' => $p5, 'tarea_id' => $h1, 'texto' => 'Falta el logo', 'creado' => '2026-12-14 10:00:00']);
insertar('comentarios', ['proyecto_id' => $p5, 'tarea_id' => null, 'texto' => 'Cliente contento', 'creado' => '2026-12-14 11:00:00']);
comprobar('comentarios de la tarea', array_column(comentarios($h1), 'texto'), ['Falta el logo']);
comprobar('comentarios del proyecto: los suyos y los de sus tareas', array_map(fn ($c) => $c['texto'] . ' · ' . ($c['tarea_nombre'] ?? 'proyecto'), comentarios(null, $p5)), ['Cliente contento · proyecto', 'Falta el logo · Home']);
consulta('DELETE FROM tareas WHERE id = ?', [$madre]);
comprobar('al borrar la madre se van sus subtareas y comentarios', [(int) valor('SELECT COUNT(*) FROM tareas WHERE padre_id = ?', [$madre]), (int) valor('SELECT COUNT(*) FROM comentarios WHERE tarea_id = ?', [$h1])], [0, 0]);

echo "Configuración del proyecto (fase 6)\n";
$p6 = insertar('proyectos', ['nombre' => 'Fase 6', 'cliente_id' => null, 'tipo_proyecto_id' => (int) $porClave['web']['id'], 'estado' => 'en_curso', 'estado_cambiado' => date('Y-m-d H:i:s'), 'creado' => date('Y-m-d H:i:s')]);
$cols = columnas_estado(estados_proyecto($p6));
comprobar('sin estados propios: los tres de serie', array_column($cols, 'nombre'), ['Por hacer', 'En curso', 'Hecha']);
$eDis = insertar('proyecto_estados', ['proyecto_id' => $p6, 'bloque' => 'en_curso', 'nombre' => 'Diseñando', 'color' => 1, 'orden' => 1]);
$eRev = insertar('proyecto_estados', ['proyecto_id' => $p6, 'bloque' => 'en_curso', 'nombre' => 'Revisión interna', 'color' => 2, 'orden' => 2]);
$cols = columnas_estado(estados_proyecto($p6));
comprobar('estados propios dentro de su bloque', array_map(fn ($c) => $c['bloque'] . ':' . $c['nombre'], $cols), ['por_hacer:Por hacer', 'en_curso:Diseñando', 'en_curso:Revisión interna', 'hecha:Hecha']);
comprobar('tarea sin estado propio va al primero de su bloque', columna_de_tarea(['estado' => 'en_curso', 'estado_id' => null], $cols), 'e' . $eDis);
comprobar('tarea con estado propio va a su columna', columna_de_tarea(['estado' => 'en_curso', 'estado_id' => $eRev], $cols), 'e' . $eRev);
comprobar('primer estado de un bloque', [primer_estado_de_bloque($p6, 'en_curso'), primer_estado_de_bloque($p6, 'hecha')], [$eDis, null]);
$t6 = insertar('tareas', ['proyecto_id' => $p6, 'nombre' => 'Maqueta', 'tipo_tarea_id' => $tipoT, 'minutos_estimados' => 120, 'estado' => 'en_curso', 'estado_id' => $eRev, 'creada' => date('Y-m-d H:i:s')]);
empezar_cronometro($t6);
$ePor = insertar('proyecto_estados', ['proyecto_id' => $p6, 'bloque' => 'por_hacer', 'nombre' => 'Pendiente de material', 'color' => 7, 'orden' => 1]);
comprobar('parar las tareas en curso', parar_tareas_en_curso('proyecto_id = ?', [$p6]), 1);
comprobar('parada: Por hacer, primer estado de ese bloque y cronómetro cerrado', [valor('SELECT estado FROM tareas WHERE id = ?', [$t6]), (int) valor('SELECT estado_id FROM tareas WHERE id = ?', [$t6]), (int) valor('SELECT COUNT(*) FROM registros_tiempo WHERE fin IS NULL')], ['por_hacer', $ePor, 0]);
comprobar('el reparto sigue por bloque (estado propio de Por hacer entra)', in_array($t6, array_map(fn ($t) => (int) $t['id'], tareas_para_plan()), true), true);
// Facturación.
comprobar('coste por hora de serie: 0 (se pone en Ajustes)', ajuste('coste_hora'), '0');
$ps6a = insertar('proyecto_servicios', ['proyecto_id' => $p6, 'nombre' => 'Web', 'tipo_proyecto_id' => (int) $porClave['web']['id'], 'importe' => 1500, 'orden' => 1]);
$ps6b = insertar('proyecto_servicios', ['proyecto_id' => $p6, 'nombre' => 'Fotos', 'tipo_proyecto_id' => (int) $porClave['foto']['id'], 'importe' => 500, 'orden' => 2]);
consulta('UPDATE tareas SET proyecto_servicio_id = ? WHERE id = ?', [$ps6a, $t6]);
consulta('DELETE FROM registros_tiempo WHERE tarea_id = ?', [$t6]);
insertar('registros_tiempo', ['tarea_id' => $t6, 'inicio' => '2026-12-01 09:00:00', 'fin' => '2026-12-01 13:00:00']);
insertar('proyecto_gastos', ['proyecto_id' => $p6, 'proyecto_servicio_id' => $ps6b, 'concepto' => 'Alquiler de estudio', 'importe' => 200, 'fecha' => '2026-12-02', 'creado' => date('Y-m-d H:i:s')]);
guardar_ajuste('coste_hora', '30');
$pf = fila('SELECT * FROM proyectos WHERE id = ?', [$p6]);
$serv6 = filas('SELECT * FROM proyecto_servicios WHERE proyecto_id = ? ORDER BY orden', [$p6]);
$f6 = facturacion_proyecto($pf, $serv6);
comprobar('ingreso, coste (4 h × 30 €), gastos y rentabilidad', [$f6['ingreso'], $f6['coste'], $f6['gastos'], $f6['rentabilidad'], $f6['margen']], [2000.0, 120.0, 200.0, 1680.0, 84.0]);
comprobar('horas estimadas frente a reales', [$f6['minutos_estimados'], $f6['minutos_reales']], [120, 240]);
comprobar('por servicio', array_map(fn ($s) => $s['nombre'] . ' ' . $s['rentabilidad'], array_values($f6['por_servicio'])), ['Web 1380', 'Fotos 300']);
actualizar('proyectos', $p6, ['coste_hora' => 40]);
$f6 = facturacion_proyecto(fila('SELECT * FROM proyectos WHERE id = ?', [$p6]), $serv6);
comprobar('el coste por hora del proyecto manda sobre el de Ajustes', [$f6['coste_hora'], $f6['coste']], [40.0, 160.0]);
$vacio6 = insertar('proyectos', ['nombre' => 'Vacío', 'cliente_id' => null, 'tipo_proyecto_id' => (int) $porClave['web']['id'], 'estado' => 'en_curso', 'estado_cambiado' => date('Y-m-d H:i:s'), 'creado' => date('Y-m-d H:i:s')]);
comprobar('proyecto sin tareas: sin horas de otros proyectos', facturacion_proyecto(fila('SELECT * FROM proyectos WHERE id = ?', [$vacio6]), [])['minutos_reales'], 0);
guardar_ajuste('coste_hora', '0');

echo "Pausas (fase 7)\n";
$enPlan = fn (int $id) => in_array($id, array_map(fn ($t) => (int) $t['id'], tareas_para_plan()), true);
$ahora7 = date('Y-m-d H:i:s');
$p7 = insertar('proyectos', ['nombre' => 'Fase 7', 'cliente_id' => null, 'tipo_proyecto_id' => (int) $porClave['web']['id'], 'estado' => 'en_curso', 'estado_cambiado' => $ahora7, 'creado' => $ahora7, 'fecha_entrega' => date('Y-m-d', strtotime('-1 day'))]);
$ps7a = insertar('proyecto_servicios', ['proyecto_id' => $p7, 'nombre' => 'Web', 'tipo_proyecto_id' => (int) $porClave['web']['id'], 'importe' => 0, 'orden' => 1]);
$ps7b = insertar('proyecto_servicios', ['proyecto_id' => $p7, 'nombre' => 'Fotos', 'tipo_proyecto_id' => (int) $porClave['foto']['id'], 'importe' => 0, 'orden' => 2]);
$t7a = insertar('tareas', ['proyecto_id' => $p7, 'proyecto_servicio_id' => $ps7a, 'nombre' => 'Maqueta web', 'tipo_tarea_id' => $tipoT, 'minutos_estimados' => 90, 'creada' => $ahora7]);
$t7b = insertar('tareas', ['proyecto_id' => $p7, 'proyecto_servicio_id' => $ps7b, 'nombre' => 'Sesión de fotos', 'tipo_tarea_id' => $tipoT, 'minutos_estimados' => 60, 'creada' => $ahora7]);
comprobar('sin pausa: las dos tareas en el reparto', [$enPlan($t7a), $enPlan($t7b)], [true, true]);
comprobar('minutos pendientes del proyecto y de un servicio', [minutos_pendientes($p7), minutos_pendientes($p7, $ps7b)], [150, 60]);
// Pausa de un servicio: solo salen sus tareas, y se para su cronómetro.
consulta("UPDATE tareas SET estado = 'en_curso' WHERE id = ?", [$t7b]);
empezar_cronometro($t7b);
actualizar('proyecto_servicios', $ps7b, ['pausa_motivo' => 'material', 'pausa_desde' => $ahora7, 'pausa_nota' => 'Faltan las fotos']);
comprobar('pausar un servicio para su tarea en curso', parar_tareas_en_curso('proyecto_servicio_id = ?', [$ps7b]), 1);
comprobar('servicio en pausa: sale del reparto solo lo suyo', [$enPlan($t7a), $enPlan($t7b)], [true, false]);
$pf7 = fila('SELECT * FROM proyectos WHERE id = ?', [$p7]);
comprobar('servicio en pausa: semáforo de su tarea parado', semaforo_en_pausa($pf7, 'material'), true);
comprobar('pausas activas del proyecto (servicio)', array_map(fn ($a) => $a['tipo'] . ':' . $a['pausa']['motivo'] . ':' . $a['minutos'], pausas_activas($p7)), ['servicio:material:60']);
actualizar('proyecto_servicios', $ps7b, ['pausa_motivo' => null, 'pausa_desde' => null, 'pausa_nota' => null]);
// Pausa del proyecto entero.
actualizar('proyectos', $p7, ['pausa_motivo' => 'aprobacion', 'pausa_desde' => date('Y-m-d H:i:s', strtotime('-3 days'))]);
$pf7 = fila('SELECT * FROM proyectos WHERE id = ?', [$p7]);
comprobar('proyecto en pausa: todo fuera del reparto', [$enPlan($t7a), $enPlan($t7b)], [false, false]);
comprobar('proyecto en pausa: motivo y días', [pausa_proyecto($pf7)['texto'], pausa_proyecto($pf7)['dias']], [MOTIVOS_PAUSA['aprobacion'], 3]);
comprobar('proyecto en pausa: semáforo parado', [semaforo_en_pausa($pf7), semaforo_proyecto($pf7)], [true, null]);
comprobar('aparece en las pausas de Hoy', in_array($p7, array_map(fn ($a) => (int) $a['proyecto']['id'], pausas_activas()), true), true);
actualizar('proyectos', $p7, ['entrega_fija' => 1]);
comprobar('con entrega fija el semáforo sigue contando', semaforo_en_pausa(fila('SELECT * FROM proyectos WHERE id = ?', [$p7])), false);
actualizar('proyectos', $p7, ['pausa_motivo' => null, 'pausa_desde' => null, 'entrega_fija' => 0]);
// Revisión de cliente cuenta como pausa; esperando pago no cambia el reparto.
actualizar('proyectos', $p7, ['estado' => 'revision_cliente']);
$pf7 = fila('SELECT * FROM proyectos WHERE id = ?', [$p7]);
comprobar('revisión de cliente: fuera del reparto y pausa por estado', [$enPlan($t7a), pausa_proyecto($pf7)['por_estado']], [false, true]);
actualizar('proyectos', $p7, ['estado' => 'esperando_pago']);
comprobar('esperando pago: sigue en el reparto', $enPlan($t7a), true);
actualizar('proyectos', $p7, ['estado' => 'en_curso']);
// Al reanudar: la entrega se mueve si no llega, salvo que sea fija.
actualizar('proyectos', $p7, ['entrega_fija' => 1]);
$entregaAntes = valor('SELECT fecha_entrega FROM proyectos WHERE id = ?', [$p7]);
[$m7, $nueva7, $fin7] = recolocar_tras_pausa($p7);
comprobar('reanudar con entrega fija: la fecha no se mueve', [$m7, $nueva7, valor('SELECT fecha_entrega FROM proyectos WHERE id = ?', [$p7])], [150, null, $entregaAntes]);
comprobar('el aviso advierte de la entrega fija', str_contains(aviso_reanudar('Proyecto', fila('SELECT * FROM proyectos WHERE id = ?', [$p7]), [$m7, $nueva7, $fin7]), 'la entrega es fija'), true);
actualizar('proyectos', $p7, ['entrega_fija' => 0]);
[, $nueva7, $fin7] = recolocar_tras_pausa($p7);
comprobar('reanudar sin entrega fija: pasa al día en que termina el plan', [$nueva7 === $fin7, valor('SELECT fecha_entrega FROM proyectos WHERE id = ?', [$p7]) === $fin7, $fin7 > $entregaAntes], [true, true, true]);
consulta('DELETE FROM tareas WHERE proyecto_id = ?', [$p7]);

echo "Formularios (fase 8)\n";
comprobar('enlace con https', leer_enlace_formulario('https://acrobat.adobe.com/id/urn:aaid:sc:EU:abc'), 'https://acrobat.adobe.com/id/urn:aaid:sc:EU:abc');
comprobar('enlace sin https: se lo pone', leer_enlace_formulario('acrobat.adobe.com/id/x'), 'https://acrobat.adobe.com/id/x');
comprobar('enlaces no válidos', [leer_enlace_formulario('javascript:alert(1)'), leer_enlace_formulario('ftp://x.com/a'), leer_enlace_formulario('no es un enlace')], ['', '', '']);
$p8 = insertar('proyectos', ['nombre' => 'Fase 8', 'cliente_id' => null, 'tipo_proyecto_id' => (int) $porClave['web']['id'], 'estado' => 'en_curso', 'estado_cambiado' => date('Y-m-d H:i:s'), 'creado' => date('Y-m-d H:i:s')]);
insertar('proyecto_servicios', ['proyecto_id' => $p8, 'nombre' => 'Fotos', 'tipo_proyecto_id' => (int) $porClave['foto']['id'], 'importe' => 0, 'orden' => 1]);
$fWeb = insertar('formularios', ['nombre' => 'Briefing web', 'enlace' => 'https://a.example/web', 'tipo_proyecto_id' => (int) $porClave['web']['id'], 'orden' => 1, 'creado' => date('Y-m-d H:i:s')]);
$fFoto = insertar('formularios', ['nombre' => 'Briefing fotos', 'enlace' => 'https://a.example/foto', 'tipo_proyecto_id' => (int) $porClave['foto']['id'], 'orden' => 2, 'creado' => date('Y-m-d H:i:s')]);
$fVid = insertar('formularios', ['nombre' => 'Briefing vídeo', 'enlace' => 'https://a.example/video', 'tipo_proyecto_id' => (int) $porClave['video']['id'], 'orden' => 3, 'creado' => date('Y-m-d H:i:s')]);
$fTodos = insertar('formularios', ['nombre' => 'Datos de facturación', 'enlace' => 'https://a.example/datos', 'tipo_proyecto_id' => null, 'orden' => 4, 'creado' => date('Y-m-d H:i:s')]);
$pf8 = fila('SELECT * FROM proyectos WHERE id = ?', [$p8]);
comprobar('sugeridos: los de su tipo, los de sus servicios y los generales', array_column(formularios_sugeridos($pf8), 'nombre'), ['Briefing web', 'Briefing fotos', 'Datos de facturación']);
insertar('proyecto_formularios', ['proyecto_id' => $p8, 'formulario_id' => $fWeb, 'nombre' => 'Briefing web', 'enlace' => 'https://a.example/web', 'creado' => date('Y-m-d H:i:s')]);
comprobar('los que ya tiene no se sugieren', array_column(formularios_sugeridos($pf8), 'nombre'), ['Briefing fotos', 'Datos de facturación']);
comprobar('formularios del proyecto', array_column(formularios_de_proyecto($p8), 'estado'), ['pendiente']);
$correo = enlace_correo_formulario(['nombre' => 'Briefing web', 'enlace' => 'https://a.example/web?x=1&y=2'], ['nombre' => 'Web Ñandú'], 'ana@example.com');
comprobar('correo: destinatario, asunto y enlace codificados', [str_starts_with($correo, 'mailto:ana%40example.com?subject=Briefing%20web%20%C2%B7%20Web%20%C3%91and%C3%BA&body='), str_contains($correo, rawurlencode('https://a.example/web?x=1&y=2'))], [true, true]);
consulta('DELETE FROM formularios WHERE id = ?', [$fWeb]);
comprobar('al quitarlo de la biblioteca el proyecto lo conserva', [count(formularios_de_proyecto($p8)), formularios_de_proyecto($p8)[0]['formulario_id']], [1, null]);
consulta('DELETE FROM proyectos WHERE id = ?', [$p8]);
comprobar('al borrar el proyecto se van sus formularios', (int) valor('SELECT COUNT(*) FROM proyecto_formularios WHERE proyecto_id = ?', [$p8]), 0);

echo $fallos ? "\n$fallos fallos\n" : "\nTodo bien\n";
exit($fallos ? 1 : 0);
