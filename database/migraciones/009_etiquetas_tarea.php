<?php
// Etiquetas de tarea de las maquetas: Prioritario, Urgente, Importante y Fecha fija.
// Se pueden combinar. La columna `prioridad` se mantiene como orden calculado a partir de ellas
// (ver clave_prioridad()). Las prioridades viejas pasan así: Urgente → Urgente, Alta → Importante,
// Normal y Baja → sin etiqueta.
return function (PDO $pdo): void {
    if (!$pdo->query("SHOW COLUMNS FROM tareas LIKE 'urgente'")->fetch()) {
        $pdo->exec("ALTER TABLE tareas
            ADD COLUMN prioritaria TINYINT(1) NOT NULL DEFAULT 0 AFTER prioridad,
            ADD COLUMN urgente TINYINT(1) NOT NULL DEFAULT 0 AFTER prioritaria,
            ADD COLUMN importante TINYINT(1) NOT NULL DEFAULT 0 AFTER urgente,
            ADD COLUMN fecha_fija TINYINT(1) NOT NULL DEFAULT 0 AFTER importante");
        $pdo->exec("UPDATE tareas SET urgente = 1 WHERE prioridad = 'urgente'");
        $pdo->exec("UPDATE tareas SET importante = 1 WHERE prioridad = 'alta'");
    }
    $pdo->exec("UPDATE tareas SET prioridad = CASE
        WHEN prioritaria = 1 THEN 'prioritario'
        WHEN urgente = 1 AND importante = 1 THEN 'urgente_importante'
        WHEN urgente = 1 THEN 'urgente'
        WHEN importante = 1 THEN 'importante'
        ELSE 'normal' END");
};
