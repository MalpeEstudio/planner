<?php
// Varios diseños (variantes) por tipo de página en cada plantilla, y presupuestos sin líneas «opción».
return function (PDO $pdo): void {
    $columna = $pdo->query("SHOW COLUMNS FROM plantilla_disenos LIKE 'variante'")->fetch();
    if (!$columna) {
        // El índice nuevo se crea antes de quitar el viejo: la clave ajena de plantilla_id necesita uno.
        $pdo->exec("ALTER TABLE plantilla_disenos
            ADD COLUMN variante TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER tipo,
            ADD COLUMN nombre VARCHAR(80) NOT NULL DEFAULT '' AFTER variante");
        $pdo->exec('ALTER TABLE plantilla_disenos ADD UNIQUE KEY plantilla_tipo_variante (plantilla_id, tipo, variante)');
    }
    $viejo = $pdo->query("SHOW INDEX FROM plantilla_disenos WHERE Key_name = 'plantilla_tipo'")->fetch();
    if ($viejo) {
        $pdo->exec('ALTER TABLE plantilla_disenos DROP INDEX plantilla_tipo');
    }

    // Las líneas «opción» desaparecen: en los presupuestos sin aceptar pasan a ser líneas normales.
    // En los aceptados se dejan como están, para que su total y su PDF no cambien.
    $pdo->exec("UPDATE presupuesto_lineas l JOIN presupuestos p ON p.id = l.presupuesto_id
        SET l.opcion = 0 WHERE p.estado <> 'aceptado'");
};
