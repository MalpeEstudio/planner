<?php
/** Configuración · estados de tarea propios del proyecto, por bloque. Variables: $p, $estados. */
$coloresEstado = ['0' => 'Verde', '1' => 'Azul', '2' => 'Morado', '3' => 'Naranja', '4' => 'Rosa', '5' => 'Turquesa', '6' => 'Marrón', '7' => 'Gris'];
?>
<section class="tarjeta" id="estados">
  <h2>Estados de las tareas</h2>
  <p class="ayuda">Cada estado va dentro de un bloque. El bloque es lo que entiende el reparto: «En curso» arranca el cronómetro y «Hecha» cierra la tarea. Un bloque sin estados propios usa el de serie.</p>
  <div class="estados-bloques">
    <?php foreach (BLOQUES_TAREA as $bloque => $nombreBloque): $lista = $estados[$bloque]; ?>
      <div class="estados-bloque">
        <h3><?= e($nombreBloque) ?></h3>
        <?php if (!$lista): ?><p class="vacio">De serie: «<?= e($nombreBloque) ?>».</p><?php endif; ?>
        <ul class="lista">
          <?php foreach ($lista as $i => $e): ?>
            <li class="lista__fila">
              <details class="editable">
                <summary>
                  <span class="estado estado--propio tono--<?= (int) $e['color'] ?>"><?= e($e['nombre']) ?></span>
                  <span class="boton boton--texto editable__abrir"><?= icono('lapiz') ?><span>Editar</span></span>
                </summary>
                <form method="post" action="<?= e(url('/estados-tarea/' . $e['id'])) ?>" class="formulario formulario--linea">
                  <?= campo_csrf() ?>
                  <div class="campo"><label for="en<?= (int) $e['id'] ?>">Nombre</label><input id="en<?= (int) $e['id'] ?>" name="nombre" maxlength="60" value="<?= e($e['nombre']) ?>" required></div>
                  <div class="campo"><label for="ec<?= (int) $e['id'] ?>">Color</label><select id="ec<?= (int) $e['id'] ?>" name="color"><?= opciones($coloresEstado, (string) $e['color']) ?></select></div>
                  <div class="acciones"><button class="boton boton--principal" type="submit">Guardar</button></div>
                </form>
                <div class="acciones">
                  <?= botones_mover('/estados-tarea/' . $e['id'] . '/mover', $e['nombre'], $i === 0, $i === count($lista) - 1) ?>
                  <?= boton_accion('/estados-tarea/' . $e['id'] . '/borrar', 'Borrar', 'papelera', '¿Borrar el estado «' . $e['nombre'] . '»? Sus tareas siguen en «' . $nombreBloque . '».', 'boton boton--peligro') ?>
                </div>
              </details>
            </li>
          <?php endforeach; ?>
        </ul>
        <form method="post" action="<?= e(url('/proyectos/' . $p['id'] . '/estados')) ?>" class="formulario estados-bloque__nuevo">
          <?= campo_csrf() ?>
          <input type="hidden" name="bloque" value="<?= e($bloque) ?>">
          <div class="campo"><label for="ne-<?= e($bloque) ?>">Nuevo estado</label><input id="ne-<?= e($bloque) ?>" name="nombre" maxlength="60" required placeholder="<?= e(['por_hacer' => 'Pendiente de material', 'en_curso' => 'Revisión interna', 'hecha' => 'Entregado'][$bloque]) ?>"></div>
          <div class="campo"><label for="nc-<?= e($bloque) ?>">Color</label><select id="nc-<?= e($bloque) ?>" name="color"><?= opciones($coloresEstado, ['por_hacer' => '7', 'en_curso' => '1', 'hecha' => '0'][$bloque]) ?></select></div>
          <div class="acciones"><button class="boton boton--borde" type="submit"><?= icono('mas') ?><span>Añadir</span></button></div>
        </form>
      </div>
    <?php endforeach; ?>
  </div>
</section>
