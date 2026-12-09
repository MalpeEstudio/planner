<?php
$selectorIconos = function (string $actual, string $prefijo): string {
    $html = '<fieldset class="iconos"><legend>Icono</legend>';
    foreach (ICONOS_TAREA as $ico) {
        $id = $prefijo . '-' . $ico;
        $html .= '<input type="radio" name="icono" value="' . $ico . '" id="' . $id . '"' . ($ico === $actual ? ' checked' : '') . '>'
            . '<label for="' . $id . '" title="' . $ico . '">' . icono($ico) . '<span class="sr">' . $ico . '</span></label>';
    }
    return $html . '</fieldset>';
};
$selectorPaso = fn (int $actual) => '<div class="campo"><label>Paso de tiempo</label><div class="segmentos">'
    . '<label><input type="radio" name="paso_min" value="15"' . ($actual === 15 ? ' checked' : '') . '><span>15 min</span></label>'
    . '<label><input type="radio" name="paso_min" value="5"' . ($actual === 5 ? ' checked' : '') . '><span>5 min</span></label>'
    . '</div></div>';
?>
<header class="cabecera">
  <div>
    <h1>Tipos de tarea</h1>
    <p class="subtitulo">El paso de tiempo marca cómo se redondean las horas: de 15 en 15 o de 5 en 5 minutos.</p>
  </div>
</header>

<section class="tarjeta">
  <ul class="lista">
    <?php foreach ($tipos as $i => $t): ?>
      <li class="lista__fila">
        <details class="editable">
          <summary>
            <span class="tipo-icono"><?= icono($t['icono']) ?></span>
            <span class="lista__titulo"><?= e($t['nombre']) ?></span>
            <span class="lista__meta">Pasos de <?= (int) $t['paso_min'] ?> min<?= (int) $t['usos'] ? ' · ' . (int) $t['usos'] . ' tareas de plantilla' : '' ?><?= $t['clave'] !== null ? ' · inicial' : '' ?></span>
            <span class="boton boton--texto editable__abrir"><?= icono('lapiz') ?><span>Editar</span></span>
          </summary>
          <form method="post" action="<?= e(url('/tipos-tarea/' . $t['id'])) ?>" class="formulario">
            <?= campo_csrf() ?>
            <div class="rejilla">
              <div class="campo"><label for="n-<?= $t['id'] ?>">Nombre</label><input id="n-<?= $t['id'] ?>" name="nombre" required maxlength="80" value="<?= e($t['nombre']) ?>"></div>
              <?= $selectorPaso((int) $t['paso_min']) ?>
            </div>
            <?= $selectorIconos($t['icono'], 'i' . $t['id']) ?>
            <div class="acciones">
              <button class="boton boton--principal" type="submit">Guardar</button>
            </div>
          </form>
          <?php if ($t['clave'] === null): ?>
            <div class="acciones"><?= boton_accion('/tipos-tarea/' . $t['id'] . '/borrar', 'Borrar tipo', 'papelera', '¿Borrar el tipo «' . $t['nombre'] . '»?', 'boton boton--peligro') ?></div>
          <?php endif; ?>
        </details>
        <?= botones_mover('/tipos-tarea/' . $t['id'] . '/mover', $t['nombre'], $i === 0, $i === count($tipos) - 1) ?>
      </li>
    <?php endforeach; ?>
  </ul>
</section>

<form method="post" action="<?= e(url('/tipos-tarea')) ?>" class="tarjeta formulario">
  <?= campo_csrf() ?>
  <h2>Nuevo tipo</h2>
  <div class="rejilla">
    <div class="campo"><label for="nuevo-nombre">Nombre</label><input id="nuevo-nombre" name="nombre" required maxlength="80"></div>
    <?= $selectorPaso(15) ?>
  </div>
  <?= $selectorIconos('tarea', 'nuevo') ?>
  <div class="acciones"><button class="boton boton--borde" type="submit"><?= icono('mas') ?><span>Crear tipo</span></button></div>
</form>
