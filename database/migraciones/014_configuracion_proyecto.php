<?php
// Plan de mejoras · fase 6: configuración del proyecto.
// - proyecto_estados: estados de tarea propios de un proyecto, cada uno dentro de un bloque
//   (por_hacer, en_curso, hecha) y con su color (0-7). El reparto y el cronómetro siguen
//   funcionando por bloque: tareas.estado guarda el bloque y tareas.estado_id el estado propio.
// - proyectos.coste_hora: coste por hora de este proyecto (vacío = el de Ajustes).
// - proyecto_gastos: gastos del proyecto (concepto, importe, fecha), opcionalmente de un servicio.
return function (PDO $pdo): void {
    $pdo->exec('CREATE TABLE IF NOT EXISTS proyecto_estados (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        proyecto_id INT UNSIGNED NOT NULL,
        bloque VARCHAR(20) NOT NULL,
        nombre VARCHAR(60) NOT NULL,
        color TINYINT UNSIGNED NOT NULL DEFAULT 0,
        orden INT NOT NULL DEFAULT 0,
        KEY (proyecto_id),
        FOREIGN KEY (proyecto_id) REFERENCES proyectos (id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    if (!$pdo->query("SHOW COLUMNS FROM tareas LIKE 'estado_id'")->fetch()) {
        $pdo->exec('ALTER TABLE tareas ADD COLUMN estado_id INT UNSIGNED NULL AFTER estado,
            ADD CONSTRAINT tareas_estado_propio FOREIGN KEY (estado_id) REFERENCES proyecto_estados (id) ON DELETE SET NULL');
    }
    if (!$pdo->query("SHOW COLUMNS FROM proyectos LIKE 'coste_hora'")->fetch()) {
        $pdo->exec('ALTER TABLE proyectos ADD COLUMN coste_hora DECIMAL(8,2) NULL AFTER fecha_entrega');
    }
    $pdo->exec('CREATE TABLE IF NOT EXISTS proyecto_gastos (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        proyecto_id INT UNSIGNED NOT NULL,
        proyecto_servicio_id INT UNSIGNED NULL,
        concepto VARCHAR(190) NOT NULL,
        importe DECIMAL(10,2) NOT NULL DEFAULT 0,
        fecha DATE NOT NULL,
        creado DATETIME NOT NULL,
        KEY (proyecto_id),
        FOREIGN KEY (proyecto_id) REFERENCES proyectos (id) ON DELETE CASCADE,
        FOREIGN KEY (proyecto_servicio_id) REFERENCES proyecto_servicios (id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
};
