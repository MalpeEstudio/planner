<?php
// Empezar de cero con los proyectos y las tareas (borrado de los datos de prueba, pedido el 22-12-2026).
// Borra:
// - todas las tareas y subtareas, con su tiempo, pausas, checklists y comentarios (van en cascada);
// - todas las tareas que se repiten (las diarias, semanales...);
// - todos los proyectos, con su configuración, servicios, gastos, estados y formularios, menos el
//   proyecto interno «Malpe (tareas propias)», que se queda vacío para poner ahí las tareas propias.
// No toca: clientes, presupuestos, propuestas (se quedan sin proyecto enlazado), servicios y sus
// tareas (las plantillas), tipos de proyecto y de tarea, horario, ajustes, perfil y plantillas.
// En una instalación nueva (todavía sin usuaria) no hace nada: así se conservan las tareas
// repetidas de ejemplo que crea la migración 003.
return function (PDO $pdo): void {
    if ((int) $pdo->query('SELECT COUNT(*) FROM usuarias')->fetchColumn() === 0) {
        return;
    }
    $pdo->beginTransaction();
    try {
        // Las subtareas son tareas hijas (padre_id en cascada): se sueltan antes para borrar sin cadenas.
        $pdo->exec('UPDATE tareas SET padre_id = NULL WHERE padre_id IS NOT NULL');
        $pdo->exec('DELETE FROM tareas');
        $pdo->exec('DELETE FROM recurrencias');
        $pdo->exec("DELETE p FROM proyectos p LEFT JOIN tipos_proyecto tp ON tp.id = p.tipo_proyecto_id
            WHERE tp.clave IS NULL OR tp.clave <> 'propio'");
        $pdo->exec("DELETE FROM ajustes WHERE clave IN ('jornada_finalizada', 'recurrencias_revisadas')");
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
};
