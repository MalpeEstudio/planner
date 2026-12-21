<?php
// Plan de mejoras · fase 7: pausas por espera del cliente.
// - proyectos y proyecto_servicios: pausa_motivo (vacío = no está en pausa), pausa_desde y pausa_nota.
//   Pausar el proyecto para todas sus tareas; pausar un servicio, solo las suyas.
// - proyectos.entrega_fija: con ella el semáforo sigue contando en pausa y la app nunca mueve la entrega.
// - pausas: historial de pausas ya terminadas (para el resumen del proyecto).
return function (PDO $pdo): void {
    foreach (['proyectos' => 'fecha_entrega', 'proyecto_servicios' => 'gasto_asociado'] as $tabla => $despues) {
        if (!$pdo->query("SHOW COLUMNS FROM $tabla LIKE 'pausa_motivo'")->fetch()) {
            $pdo->exec("ALTER TABLE $tabla
                ADD COLUMN pausa_motivo VARCHAR(20) NULL AFTER $despues,
                ADD COLUMN pausa_desde DATETIME NULL AFTER pausa_motivo,
                ADD COLUMN pausa_nota VARCHAR(255) NULL AFTER pausa_desde");
        }
    }
    if (!$pdo->query("SHOW COLUMNS FROM proyectos LIKE 'entrega_fija'")->fetch()) {
        $pdo->exec('ALTER TABLE proyectos ADD COLUMN entrega_fija TINYINT(1) NOT NULL DEFAULT 0 AFTER fecha_entrega');
    }
    $pdo->exec('CREATE TABLE IF NOT EXISTS pausas (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        proyecto_id INT UNSIGNED NOT NULL,
        proyecto_servicio_id INT UNSIGNED NULL,
        ambito VARCHAR(120) NOT NULL,
        motivo VARCHAR(20) NOT NULL,
        nota VARCHAR(255) NULL,
        desde DATETIME NOT NULL,
        hasta DATETIME NOT NULL,
        KEY (proyecto_id),
        FOREIGN KEY (proyecto_id) REFERENCES proyectos (id) ON DELETE CASCADE,
        FOREIGN KEY (proyecto_servicio_id) REFERENCES proyecto_servicios (id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
};
