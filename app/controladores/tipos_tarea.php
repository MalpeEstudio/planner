<?php
declare(strict_types=1);

function tipos_tarea(): array
{
    return filas('SELECT t.*, (SELECT COUNT(*) FROM plantilla_tareas p WHERE p.tipo_tarea_id = t.id) AS usos
                  FROM tipos_tarea t ORDER BY orden, id');
}

function tipos_tarea_ver(): void
{
    vista('tipos/ver', ['titulo' => 'Tipos de tarea', 'seccion' => 'tipos', 'tipos' => tipos_tarea()]);
}

function datos_tipo_tarea(): array
{
    $nombre = mb_substr(entrada('nombre'), 0, 80);
    $icono = entrada('icono');
    $paso = entrada_int('paso_min', 15);
    $errores = [];
    if ($nombre === '') {
        $errores[] = 'Pon un nombre.';
    }
    if (!in_array($icono, ICONOS_TAREA, true)) {
        $icono = 'tarea';
    }
    if (!in_array($paso, [5, 15], true)) {
        $errores[] = 'El paso de tiempo es de 5 o de 15 minutos.';
    }
    return [['nombre' => $nombre, 'icono' => $icono, 'paso_min' => $paso], $errores];
}

function tipo_tarea_crear(): void
{
    [$datos, $errores] = datos_tipo_tarea();
    if (!$errores && valor('SELECT COUNT(*) FROM tipos_tarea WHERE nombre = ?', [$datos['nombre']])) {
        $errores[] = 'Ya hay un tipo con ese nombre.';
    }
    if ($errores) {
        aviso(implode(' ', $errores), 'error');
        redirigir('/tipos-tarea');
    }
    insertar('tipos_tarea', $datos + ['orden' => siguiente_orden('tipos_tarea')]);
    aviso('Tipo «' . $datos['nombre'] . '» creado.');
    redirigir('/tipos-tarea');
}

function tipo_tarea_guardar(int $id): void
{
    fila('SELECT id FROM tipos_tarea WHERE id = ?', [$id]) ?? no_encontrado();
    [$datos, $errores] = datos_tipo_tarea();
    if (!$errores && valor('SELECT COUNT(*) FROM tipos_tarea WHERE nombre = ? AND id <> ?', [$datos['nombre'], $id])) {
        $errores[] = 'Ya hay un tipo con ese nombre.';
    }
    if ($errores) {
        aviso(implode(' ', $errores), 'error');
        redirigir('/tipos-tarea');
    }
    actualizar('tipos_tarea', $id, $datos);
    aviso('Tipo guardado.');
    redirigir('/tipos-tarea');
}

function tipo_tarea_borrar(int $id): void
{
    $t = fila('SELECT * FROM tipos_tarea WHERE id = ?', [$id]) ?? no_encontrado();
    if ($t['clave'] !== null) {
        aviso('Los tipos iniciales no se pueden borrar: la app los usa (por ejemplo, para las llamadas). Puedes cambiarles el nombre o el icono.', 'error');
        redirigir('/tipos-tarea');
    }
    if ((int) valor('SELECT COUNT(*) FROM plantilla_tareas WHERE tipo_tarea_id = ?', [$id]) > 0) {
        aviso('Hay tareas de plantilla con este tipo. Cámbialas antes de borrarlo.', 'error');
        redirigir('/tipos-tarea');
    }
    consulta('DELETE FROM tipos_tarea WHERE id = ?', [$id]);
    aviso('Tipo «' . $t['nombre'] . '» borrado.');
    redirigir('/tipos-tarea');
}

function tipo_tarea_mover(int $id): void
{
    mover_orden('tipos_tarea', $id, entrada('direccion'));
    redirigir('/tipos-tarea');
}
