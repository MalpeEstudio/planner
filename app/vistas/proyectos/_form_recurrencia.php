<?php
/** Formulario de tarea recurrente. $rec = recurrencia o null (nueva). $tiposRecurrencia = tipos de tarea. */
$px = $rec ? 'r' . $rec['id'] : 'rn';
$rec ??= ['nombre' => '', 'descripcion' => '', 'tipo_tarea_id' => '', 'minutos' => 15, 'regla' => 'laborable', 'dia_semana' => 5, 'fechas' => '', 'ajuste' => 'anterior'];
?>
<form method="post" action="<?= e(url(isset($rec['id']) ? '/recurrentes/' . $rec['id'] : '/proyectos/' . $p['id'] . '/recurrentes')) ?>" class="formulario" data-recurrencia>
  <?= campo_csrf() ?>
  <div class="rejilla">
    <div class="campo"><label for="<?= $px ?>-n">Nombre</label><input id="<?= $px ?>-n" name="nombre" required maxlength="190" value="<?= e($rec['nombre']) ?>"></div>
    <div class="campo"><label for="<?= $px ?>-h">Tiempo</label><input id="<?= $px ?>-h" name="horas" inputmode="decimal" required value="<?= e((int) $rec['minutos'] < 60 ? $rec['minutos'] . ' min' : horas_campo((int) $rec['minutos'])) ?>"><small class="ayuda">15 min · 0,5 · 1:30</small></div>
    <div class="campo"><label for="<?= $px ?>-t">Tipo</label><select id="<?= $px ?>-t" name="tipo_tarea_id"><?= opciones($tiposRecurrencia, $rec['tipo_tarea_id']) ?></select></div>
  </div>
  <fieldset class="campo">
    <legend>Se repite</legend>
    <div class="segmentos">
      <?php foreach (REGLAS_REPETICION as $k => $txt): ?>
        <label><input type="radio" name="regla" value="<?= $k ?>" data-regla<?= $rec['regla'] === $k ? ' checked' : '' ?>><span><?= e($txt) ?></span></label>
      <?php endforeach; ?>
    </div>
  </fieldset>
  <div class="rejilla">
    <div class="campo" data-solo-regla="semanal"><label for="<?= $px ?>-d">Día de la semana</label><select id="<?= $px ?>-d" name="dia_semana"><?= opciones(DIAS_SEMANA, $rec['dia_semana']) ?></select></div>
    <div class="campo" data-solo-regla="anual"><label for="<?= $px ?>-f">Fechas (día/mes)</label><input id="<?= $px ?>-f" name="fechas" value="<?= e(fechas_legibles($rec['fechas'])) ?>" placeholder="29/3, 29/6, 29/9, 29/12"></div>
    <div class="campo" data-solo-regla="anual"><label for="<?= $px ?>-a">Si no es laborable</label><select id="<?= $px ?>-a" name="ajuste"><?= opciones(['anterior' => 'El laborable anterior', 'siguiente' => 'El laborable siguiente'], $rec['ajuste'] ?? 'anterior') ?></select></div>
  </div>
  <div class="campo"><label for="<?= $px ?>-x">Descripción</label><textarea id="<?= $px ?>-x" name="descripcion" rows="2"><?= e((string) $rec['descripcion']) ?></textarea></div>
  <div class="acciones"><button class="boton boton--principal" type="submit"><?= isset($rec['id']) ? 'Guardar' : 'Crear tarea recurrente' ?></button></div>
</form>
