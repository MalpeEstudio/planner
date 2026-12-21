<?php
/** Bloque del paso 2 para un servicio: datos (páginas, fotos...), importe y tareas incluidas. Variables: $sid, $b. */
?>
<section class="tarjeta bloque-servicio">
  <h2><?= e($b['s']['nombre']) ?> <small class="ayuda"><?= e($b['s']['tipo_nombre']) ?> · <?= e(formato_horas($b['minutos'])) ?></small></h2>
  <div class="rejilla">
    <?php foreach ($b['parametros'] as $p): ?>
      <div class="campo"><label for="v<?= $sid ?>-<?= e($p['clave']) ?>"><?= e($p['etiqueta']) ?><?= $p['unidad'] ? ' (' . e($p['unidad']) . ')' : '' ?></label>
        <input id="v<?= $sid ?>-<?= e($p['clave']) ?>" name="valores[<?= $sid ?>][<?= e($p['clave']) ?>]" inputmode="decimal" value="<?= e(numero_corto((float) $b['valores'][$p['clave']])) ?>"></div>
    <?php endforeach; ?>
    <div class="campo"><label for="imp<?= $sid ?>">Importe sin IVA (€)</label>
      <input id="imp<?= $sid ?>" name="importe[<?= $sid ?>]" inputmode="decimal" value="<?= e($b['importe']) ?>" placeholder="Opcional">
      <small class="ayuda">Viene puesto si el proyecto sale de un presupuesto.</small></div>
  </div>
  <?php if (!$b['plantilla']): ?><p class="ayuda">Solo venta: este servicio no tiene tareas, así que no añade trabajo al planificador.</p><?php endif; ?>
  <fieldset class="incluye"<?= $b['plantilla'] ? '' : ' hidden' ?>>
    <legend>Qué incluye</legend>
    <?php foreach ($b['plantilla'] as $t): $min = minutos_tarea_plantilla($t, $b['valores']); ?>
      <label class="interruptor incluye__tarea">
        <input type="checkbox" name="incluye[<?= $sid ?>][]" value="<?= (int) $t['id'] ?>"<?= in_array((int) $t['id'], $b['incluidas'], true) ? ' checked' : '' ?>>
        <span class="incluye__nombre"><?= e($t['nombre']) ?><?= (int) $t['una_por_unidad'] ? ' <small class="ayuda">(una tarea por ' . e(singular($t['parametro_unidad'] ?: 'unidad')) . ')</small>' : '' ?></span>
        <span class="incluye__horas"><?= e(formato_horas($min)) ?></span>
      </label>
    <?php endforeach; ?>
  </fieldset>
</section>
