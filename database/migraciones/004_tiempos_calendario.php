<?php
// Fase 3: registros del cronómetro, copia local de los eventos de Google Calendar
// (solo lectura) y la marca «no partir» de las tareas que no se reparten en varios días.
return function (PDO $pdo): void {
    $motor = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

    $pdo->exec("CREATE TABLE IF NOT EXISTS registros_tiempo (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        tarea_id INT UNSIGNED NOT NULL,
        inicio DATETIME NOT NULL,
        fin DATETIME NULL,
        manual TINYINT(1) NOT NULL DEFAULT 0,
        INDEX (inicio),
        INDEX (fin),
        FOREIGN KEY (tarea_id) REFERENCES tareas(id) ON DELETE CASCADE
    ) $motor");

    // Se vacía y se rellena en cada sincronización. Las repeticiones ya vienen desplegadas.
    $pdo->exec("CREATE TABLE IF NOT EXISTS eventos_calendario (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        uid VARCHAR(255) NOT NULL,
        titulo VARCHAR(255) NOT NULL DEFAULT '',
        inicio DATETIME NOT NULL,
        fin DATETIME NOT NULL,
        todo_el_dia TINYINT(1) NOT NULL DEFAULT 0,
        ocupa TINYINT(1) NOT NULL DEFAULT 1,
        INDEX (inicio),
        INDEX (fin)
    ) $motor");

    $columnas = $pdo->query('SHOW COLUMNS FROM tareas')->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('no_partir', $columnas, true)) {
        $pdo->exec('ALTER TABLE tareas ADD no_partir TINYINT(1) NOT NULL DEFAULT 0 AFTER es_llamadas');
        // Las tareas «una por unidad» (p. ej. una por página) no se parten en varios días.
        $pdo->exec('UPDATE tareas t JOIN plantilla_tareas p ON p.id = t.plantilla_tarea_id SET t.no_partir = 1 WHERE p.una_por_unidad = 1');
    }
    // Si quedó una tarea en curso de la fase 2, empieza su cronómetro ahora.
    $pdo->exec("INSERT INTO registros_tiempo (tarea_id, inicio) SELECT id, NOW() FROM tareas WHERE estado = 'en_curso' LIMIT 1");
};
