<?php
/**
 * Desplegable para cambiar el estado de una tarea a uno propio del proyecto (o de serie).
 * Variables: $t (con columna o estado/estado_id), $columnasEstado (columnas_estado()), $volver, $idSelector.
 */
$actual = $t['columna'] ?? columna_de_tarea($t, $columnasEstado);
?>
<form method="post" action="<?= e(url('/tareas/' . $t['id'] . '/estado')) ?>" class="selector-estado">
  <?= campo_csrf() ?>
  <input type="hidden" name="volver" value="<?= e($volver) ?>">
  <label class="sr" for="<?= e($idSelector) ?>">Estado de «<?= e($t['nombre']) ?>»</label>
  <select id="<?= e($idSelector) ?>" name="estado" data-enviar-al-cambiar>
    <?php foreach (BLOQUES_TAREA as $bloque => $nombreBloque): ?>
      <optgroup label="<?= e($nombreBloque) ?>">
        <?php foreach ($columnasEstado as $c): if ($c['bloque'] !== $bloque) { continue; } ?>
          <option value="<?= e($c['clave']) ?>"<?= $c['clave'] === $actual ? ' selected' : '' ?>><?= e($c['nombre']) ?></option>
        <?php endforeach; ?>
      </optgroup>
    <?php endforeach; ?>
  </select>
  <noscript><button class="boton boton--borde boton--mini" type="submit">Cambiar</button></noscript>
</form>
