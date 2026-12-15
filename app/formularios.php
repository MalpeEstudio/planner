<?php
declare(strict_types=1);

/** Campo de formulario con etiqueta, ayuda y error. $valor se sustituye por el enviado si hubo errores. */
function campo(string $nombre, string $etiqueta, mixed $valor, array $errores = [], string $tipo = 'text', string $atributos = '', string $ayuda = ''): string
{
    $v = valor_anterior($nombre, $valor);
    $id = 'c-' . preg_replace('/[^a-z0-9_-]/i', '-', $nombre) . '-' . substr(md5(uniqid('', true)), 0, 5);
    $html = '<div class="campo"><label for="' . $id . '">' . e($etiqueta) . '</label>';
    if ($tipo === 'textarea') {
        $html .= '<textarea id="' . $id . '" name="' . e($nombre) . '" ' . $atributos . '>' . e($v) . '</textarea>';
    } else {
        $html .= '<input id="' . $id . '" type="' . e($tipo) . '" name="' . e($nombre) . '" value="' . e($v) . '" ' . $atributos . '>';
    }
    if ($ayuda !== '') {
        $html .= '<small class="ayuda">' . e($ayuda) . '</small>';
    }
    if (!empty($errores[$nombre])) {
        $html .= '<small class="error">' . e($errores[$nombre]) . '</small>';
    }
    return $html . '</div>';
}

function opciones(array $opciones, mixed $seleccionada): string
{
    $html = '';
    foreach ($opciones as $valor => $texto) {
        $sel = (string) $valor === (string) $seleccionada ? ' selected' : '';
        $html .= '<option value="' . e($valor) . '"' . $sel . '>' . e($texto) . '</option>';
    }
    return $html;
}

/** Botones ‹subir› y ‹bajar› (formularios POST). */
function botones_mover(string $ruta, string $nombre, bool $primero, bool $ultimo): string
{
    $html = '<div class="mover">';
    foreach (['arriba' => [$primero, 'Subir'], 'abajo' => [$ultimo, 'Bajar']] as $dir => [$desactivado, $texto]) {
        $html .= '<form method="post" action="' . e(url($ruta)) . '">' . campo_csrf()
            . '<input type="hidden" name="direccion" value="' . $dir . '">'
            . '<button type="submit" class="boton-icono" aria-label="' . e("{$texto} «{$nombre}»") . '" title="' . $texto . '"' . ($desactivado ? ' disabled' : '') . '>'
            . icono($dir) . '</button></form>';
    }
    return $html . '</div>';
}

/** Botón de acción POST con confirmación opcional. */
function boton_accion(string $ruta, string $texto, string $icono = '', string $confirmar = '', string $clase = 'boton boton--borde', array $ocultos = []): string
{
    $html = '<form method="post" action="' . e(url($ruta)) . '"' . ($confirmar !== '' ? ' data-confirmar="' . e($confirmar) . '"' : '') . '>' . campo_csrf();
    foreach ($ocultos as $k => $v) {
        $html .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    }
    $soloIcono = str_contains($clase, 'boton-icono');
    $html .= '<button type="submit" class="' . e($clase) . '"' . ($soloIcono ? ' aria-label="' . e($texto) . '" title="' . e($texto) . '"' : '') . '>'
        . ($icono !== '' ? icono($icono) : '') . ($soloIcono ? '' : '<span>' . e($texto) . '</span>') . '</button></form>';
    return $html;
}

/**
 * Semáforo de tres luces (rojo, amarillo, verde). La activa a todo color; el detalle, al pasar
 * el ratón o al enfocarlo (y siempre para lectores de pantalla).
 */
function semaforo_html(?array $s, string $clase = '', bool $enfocable = true): string
{
    if (!$s) {
        return '';
    }
    $nombre = ['verde' => 'verde', 'amarillo' => 'amarillo', 'rojo' => 'rojo'][$s['color']];
    $luces = '';
    foreach (['rojo', 'amarillo', 'verde'] as $c) {
        $luces .= '<span class="luz luz--' . $c . ($c === $s['color'] ? ' activa' : '') . '" aria-hidden="true"></span>';
    }
    return '<span class="semaforo semaforo--' . $nombre . ($clase ? ' ' . e($clase) : '') . '"' . ($enfocable ? ' tabindex="0"' : '') . '>' . $luces
        . '<span class="semaforo__texto" role="tooltip"><span class="sr">Semáforo en ' . $nombre . '. </span>' . e($s['texto']) . '</span></span>';
}

/** Cuadradito de color. Va como SVG con «fill» porque la política de seguridad no deja estilos en línea. */
/** Punto del color de un calendario, delante de sus eventos. */
function punto_color(?string $hex): string
{
    $hex = color_valido((string) $hex) ? $hex : COLOR_CALENDARIO_DEFECTO;
    return '<svg class="punto-color" width="8" height="8" viewBox="0 0 8 8" aria-hidden="true"><circle cx="4" cy="4" r="4" fill="' . e($hex) . '"/></svg>';
}

function muestra_color(string $hex): string
{
    $hex = color_valido($hex) ? $hex : '#FFFFFF';
    return '<svg class="muestra-color" width="20" height="20" viewBox="0 0 20 20" aria-hidden="true"><rect x="0.5" y="0.5" width="19" height="19" rx="4" fill="' . e($hex) . '" stroke="#BDBAB2"/></svg>';
}

/**
 * Cuadro de texto con formato (negrita, cursiva, subrayado y listas). Sin JavaScript es un
 * cuadro de texto normal; con él, app.js pone encima la barra y el editor, y envía «<nombre>_html».
 */
function editor_texto(string $nombre, string $etiqueta, array $datos, int $filas = 8, string $ayuda = ''): string
{
    $id = 'ed-' . preg_replace('/[^a-z0-9_-]/i', '-', $nombre) . '-' . substr(md5(uniqid('', true)), 0, 5);
    return '<div class="campo editor-rico" data-editor-rico>'
        . '<label for="' . $id . '" id="' . $id . '-l">' . e($etiqueta) . '</label>'
        . '<textarea id="' . $id . '" name="' . e($nombre) . '" rows="' . $filas . '">' . e((string) ($datos[$nombre] ?? '')) . '</textarea>'
        . '<input type="hidden" data-editor-html data-nombre="' . e($nombre) . '_html" value="' . e(html_de_texto($datos, $nombre)) . '">'
        . ($ayuda !== '' ? '<small class="ayuda">' . e($ayuda) . '</small>' : '')
        . '</div>';
}
