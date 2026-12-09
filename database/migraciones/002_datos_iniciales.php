<?php
// Datos de partida: tipos de proyecto y de tarea, horario laboral, perfil vacío
// y los servicios con sus plantillas (database/datos/servicios.json, sacado del
// "Checklist de tareas por servicio"). Solo se cargan si las tablas están vacías.
return function (PDO $pdo): void {
    $vacia = fn (string $t) => (int) $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn() === 0;

    if ($vacia('tipos_proyecto')) {
        $st = $pdo->prepare('INSERT INTO tipos_proyecto (clave, nombre, factura, orden) VALUES (?, ?, ?, ?)');
        foreach ([['grafico', 'Gráfico', 1], ['web', 'Web', 1], ['foto', 'Foto', 1], ['video', 'Vídeo', 1], ['propio', 'Propio', 0]] as $i => $t) {
            $st->execute([$t[0], $t[1], $t[2], $i + 1]);
        }
    }

    if ($vacia('tipos_tarea')) {
        $st = $pdo->prepare('INSERT INTO tipos_tarea (clave, nombre, icono, paso_min, orden) VALUES (?, ?, ?, ?, ?)');
        // Fecha fija: el brief no deja claro si su paso es de 15 o de 5 min; se parte de 15.
        foreach ([
            ['trabajo', 'Trabajo', 'tarea', 15],
            ['llamada', 'Llamada', 'telefono', 5],
            ['fecha_fija', 'Fecha fija', 'calendario', 15],
            ['administrativa', 'Administrativa', 'documento', 5],
        ] as $i => $t) {
            $st->execute([$t[0], $t[1], $t[2], $t[3], $i + 1]);
        }
    }

    if ($vacia('horario_laboral')) {
        $st = $pdo->prepare('INSERT INTO horario_laboral (dia_semana, inicio, fin) VALUES (?, ?, ?)');
        foreach ([1, 2, 3, 4] as $d) {
            $st->execute([$d, '09:00', '14:30']);
            $st->execute([$d, '16:00', '19:00']);
        }
        $st->execute([5, '09:30', '14:30']);
    }

    if ($vacia('perfil_empresa')) {
        $pdo->exec('INSERT INTO perfil_empresa (id) VALUES (1)');
    }

    if (!$vacia('servicios')) {
        return;
    }
    $datos = json_decode((string) file_get_contents(__DIR__ . '/../datos/servicios.json'), true, 512, JSON_THROW_ON_ERROR);
    $tiposProyecto = $pdo->query('SELECT clave, id FROM tipos_proyecto')->fetchAll(PDO::FETCH_KEY_PAIR);
    $tiposTarea = $pdo->query('SELECT nombre, id FROM tipos_tarea')->fetchAll(PDO::FETCH_KEY_PAIR);

    $insServicio = $pdo->prepare('INSERT INTO servicios (nombre, tipo_proyecto_id, orden, actualizado) VALUES (?, ?, ?, NOW())');
    $insParam = $pdo->prepare('INSERT INTO servicio_parametros (servicio_id, clave, etiqueta, unidad, valor_defecto, orden) VALUES (?, ?, ?, ?, ?, ?)');
    $insTarea = $pdo->prepare('INSERT INTO plantilla_tareas
        (servicio_id, nombre, tipo_tarea_id, minutos, parametro_id, minutos_por_bloque, unidades_por_bloque, unidades_extra, una_por_unidad, nombre_unidad, notas, orden)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $insSub = $pdo->prepare('INSERT INTO plantilla_subtareas (plantilla_tarea_id, texto, genera_documento, orden) VALUES (?, ?, ?, ?)');

    foreach ($datos as $i => $s) {
        $insServicio->execute([$s['nombre'], $tiposProyecto[$s['tipo']], $i + 1]);
        $servicioId = (int) $pdo->lastInsertId();
        $params = [];
        foreach ($s['parametros'] as $j => $p) {
            $insParam->execute([$servicioId, $p['clave'], $p['etiqueta'], $p['unidad'], $p['valor'], $j + 1]);
            $params[$p['clave']] = (int) $pdo->lastInsertId();
        }
        foreach ($s['tareas'] as $k => $t) {
            $conParam = isset($t['parametro']);
            $insTarea->execute([
                $servicioId,
                $t['nombre'],
                $tiposTarea[$t['tipo_tarea']] ?? $tiposTarea['Trabajo'],
                $t['minutos'],
                $conParam ? $params[$t['parametro']] : null,
                $conParam ? $t['minutos_por_bloque'] : 0,
                $conParam ? $t['unidades_por_bloque'] : 1,
                $conParam ? $t['unidades_extra'] : 0,
                $conParam && $t['una_por_unidad'] ? 1 : 0,
                $conParam ? $t['nombre_unidad'] : null,
                $t['nota'] ?? null,
                $k + 1,
            ]);
            $tareaId = (int) $pdo->lastInsertId();
            foreach ($t['subtareas'] as $n => $sub) {
                $insSub->execute([$tareaId, $sub['texto'], $sub['genera_documento'] ? 1 : 0, $n + 1]);
            }
        }
    }
};
