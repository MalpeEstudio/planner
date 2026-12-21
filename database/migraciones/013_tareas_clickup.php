<?php
// Plan de mejoras · fase 5: tareas como ClickUp.
// - checklists: una tarea puede tener varios, cada uno con su título. Los elementos siguen en la tabla
//   `subtareas` (casillas sin tiempo), ahora con checklist_id. Cada tarea que ya tenía subtareas recibe
//   un checklist «Checklist» con todas ellas, en el mismo orden: no se pierde nada.
// - tareas.padre_id: subtareas de verdad (tareas hijas con su estado, su tiempo y su cronómetro).
//   Un solo nivel. Al borrar la madre se borran las hijas.
// - tareas.fecha_inicio: «no antes de»; el reparto no coloca la tarea antes de ese día.
// - comentarios: con fecha y hora, en una tarea (tarea_id) o en el proyecto (tarea_id vacío).
return function (PDO $pdo): void {
    $pdo->exec('CREATE TABLE IF NOT EXISTS checklists (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        tarea_id INT UNSIGNED NOT NULL,
        titulo VARCHAR(190) NOT NULL,
        orden INT NOT NULL DEFAULT 0,
        KEY (tarea_id),
        FOREIGN KEY (tarea_id) REFERENCES tareas (id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

    if (!$pdo->query("SHOW COLUMNS FROM subtareas LIKE 'checklist_id'")->fetch()) {
        $pdo->exec('ALTER TABLE subtareas ADD COLUMN checklist_id INT UNSIGNED NULL AFTER tarea_id,
            ADD CONSTRAINT subtareas_checklist FOREIGN KEY (checklist_id) REFERENCES checklists (id) ON DELETE CASCADE');
    }
    // Las subtareas de antes pasan a un checklist por tarea. Las de «Llamadas» se llaman «Llamadas».
    $tareas = $pdo->query('SELECT DISTINCT s.tarea_id, t.es_llamadas FROM subtareas s JOIN tareas t ON t.id = s.tarea_id WHERE s.checklist_id IS NULL')->fetchAll(PDO::FETCH_ASSOC);
    $crear = $pdo->prepare('INSERT INTO checklists (tarea_id, titulo, orden) VALUES (?, ?, 1)');
    $enlazar = $pdo->prepare('UPDATE subtareas SET checklist_id = ? WHERE tarea_id = ? AND checklist_id IS NULL');
    foreach ($tareas as $t) {
        $crear->execute([$t['tarea_id'], (int) $t['es_llamadas'] === 1 ? 'Llamadas' : 'Checklist']);
        $enlazar->execute([(int) $pdo->lastInsertId(), $t['tarea_id']]);
    }

    if (!$pdo->query("SHOW COLUMNS FROM tareas LIKE 'padre_id'")->fetch()) {
        $pdo->exec('ALTER TABLE tareas ADD COLUMN padre_id INT UNSIGNED NULL AFTER proyecto_servicio_id,
            ADD CONSTRAINT tareas_padre FOREIGN KEY (padre_id) REFERENCES tareas (id) ON DELETE CASCADE');
    }
    if (!$pdo->query("SHOW COLUMNS FROM tareas LIKE 'fecha_inicio'")->fetch()) {
        $pdo->exec('ALTER TABLE tareas ADD COLUMN fecha_inicio DATE NULL AFTER minutos_estimados');
    }

    $pdo->exec('CREATE TABLE IF NOT EXISTS comentarios (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        proyecto_id INT UNSIGNED NOT NULL,
        tarea_id INT UNSIGNED NULL,
        texto TEXT NOT NULL,
        creado DATETIME NOT NULL,
        editado DATETIME NULL,
        KEY (proyecto_id, creado),
        KEY (tarea_id),
        FOREIGN KEY (proyecto_id) REFERENCES proyectos (id) ON DELETE CASCADE,
        FOREIGN KEY (tarea_id) REFERENCES tareas (id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
};
