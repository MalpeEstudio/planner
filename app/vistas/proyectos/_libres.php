<?php
/** Conceptos libres del presupuesto (sin servicio): crear una tarea con sus horas o ninguna. Variables: $libres (decision_libres), $tiposTarea. */
if (!$libres) {
    return;
}
?>
<section class="tarjeta formulario">
  <h2>Conceptos libres del presupuesto</h2>
  <p class="ayuda">No vienen de un servicio, así que no tienen tareas fijadas. Decide si cada uno crea una tarea con sus horas o ninguna. Si necesitan tareas de la biblioteca, añade el servicio que corresponda.</p>
  <ul class="libres">
    <?php foreach ($libres as $lid => $d): $l = $d['l']; ?>
      <li class="libre">
        <p class="libre__nombre"><strong><?= e($l['descripcion'] !== '' ? $l['descripcion'] : 'Concepto sin nombre') ?></strong> <span class="ayuda"><?= e(euros(importe_linea($l))) ?></span></p>
        <div class="segmentos">
          <label><input type="radio" name="libre[<?= (int) $lid ?>][crear]" value="0"<?= $d['crear'] ? '' : ' checked' ?>><span>Sin tarea</span></label>
          <label><input type="radio" name="libre[<?= (int) $lid ?>][crear]" value="1"<?= $d['crear'] ? ' checked' : '' ?>><span>Crear una tarea</span></label>
        </div>
        <div class="rejilla">
          <div class="campo"><label for="lh<?= (int) $lid ?>">Horas de la tarea</label><input id="lh<?= (int) $lid ?>" name="libre[<?= (int) $lid ?>][horas]" inputmode="decimal" value="<?= e(horas_campo($d['minutos'] ?: null)) ?>" placeholder="1,5">
            <small class="ayuda">Admite 1,5 · 1:30 · 90 min</small></div>
          <div class="campo"><label for="lt<?= (int) $lid ?>">Tipo de tarea</label><select id="lt<?= (int) $lid ?>" name="libre[<?= (int) $lid ?>][tipo]"><?= opciones($tiposTarea, $d['tipo']) ?></select></div>
        </div>
      </li>
    <?php endforeach; ?>
  </ul>
</section>
