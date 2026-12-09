<?php
$editable = tarea_editable($t);
$llamadas = (int) $t['es_llamadas'] === 1;
$volver = '/tareas/' . $t['id'];
$cambiar = fn (string $estado, string $texto, string $ico, string $clase) =>
    boton_accion('/tareas/' . $t['id'] . '/estado', $texto, $ico, '', $clase, ['estado' => $estado, 'volver' => $volver]);
?>
<p class="miga"><a href="<?= e(url('/proyectos/' . $t['proyecto_id'] . '#tarea-' . $t['id'])) ?>"><?= icono('izquierda') ?><?= e(($t['cliente_nombre'] ? $t['cliente_nombre'] . ' · ' : '') . $t['proyecto_nombre']) ?></a></p>

<header class="cabecera">
  <div>
    <h1><?= e($t['nombre']) ?></h1>
    <p class="subtitulo">
      <span class="estado estado--tarea estado--<?= e($t['estado']) ?>"><?= e(ESTADOS_TAREA[$t['estado']]) ?></span>
      <?= e($t['tipo_nombre']) ?> · <?= e(formato_horas((int) $t['minutos_estimados'])) ?> estimadas
      <?= $t['servicio_nombre'] ? ' · ' . e($t['servicio_nombre']) : '' ?>
      <?= $t['recurrencia_id'] ? ' · recurrente' : '' ?>
      <?= $t['hecha_en'] ? ' · hecha el ' . e(fecha($t['hecha_en'])) : '' ?>
    </p>
  </div>
  <div class="acciones">
    <?php if ($t['estado'] === 'hecha'): ?>
      <?= $cambiar('por_hacer', 'Reabrir', 'deshacer', 'boton boton--borde') ?>
    <?php elseif ($t['estado'] === 'en_curso'): ?>
      <?= $cambiar('por_hacer', 'Pausar', 'pausa', 'boton boton--borde') ?>
      <?= $cambiar('hecha', 'Finalizar', 'check', 'boton boton--principal') ?>
    <?php else: ?>
      <?= $cambiar('en_curso', 'Empezar', 'play', 'boton boton--borde') ?>
      <?= $cambiar('hecha', 'Marcar hecha', 'check', 'boton boton--principal') ?>
    <?php endif; ?>
  </div>
</header>

<?php if (!$editable): ?>
  <p class="aviso-fijo">La tarea está hecha y no se puede editar. Si necesitas cambiar algo, reábrela.</p>
<?php endif; ?>

<section class="tarjeta" id="subtareas">
  <h2><?= $llamadas ? 'Llamadas' : 'Subtareas' ?></h2>
  <?php if (!$subtareas): ?><p class="vacio"><?= $llamadas ? 'Sin llamadas.' : 'Sin subtareas.' ?></p><?php endif; ?>
  <ul class="checklist">
    <?php foreach ($subtareas as $i => $s): ?>
      <li class="checklist__fila<?= (int) $s['hecha'] ? ' hecha' : '' ?>">
        <?php if ($editable): ?>
          <form method="post" action="<?= e(url('/subtareas/' . $s['id'] . '/marcar')) ?>">
            <?= campo_csrf() ?>
            <button class="casilla<?= (int) $s['hecha'] ? ' marcada' : '' ?>" type="submit" aria-pressed="<?= (int) $s['hecha'] ? 'true' : 'false' ?>" aria-label="<?= (int) $s['hecha'] ? 'Desmarcar' : 'Marcar' ?> «<?= e($s['texto']) ?>»"><?= (int) $s['hecha'] ? icono('check') : '' ?></button>
          </form>
          <details class="editable checklist__texto">
            <summary>
              <span><?= e($s['texto']) ?><?= (int) $s['genera_documento'] ? ' <span class="marca-doc-texto" title="Genera documento, contrato, factura o cobro">✱</span>' : '' ?></span>
              <?php if ($s['minutos'] !== null): ?><span class="lista__meta"><?= (int) $s['minutos'] ?> min</span><?php endif; ?>
            </summary>
            <form method="post" action="<?= e(url('/subtareas/' . $s['id'])) ?>" class="formulario formulario--linea">
              <?= campo_csrf() ?>
              <div class="campo"><label for="s<?= $s['id'] ?>">Texto</label><input id="s<?= $s['id'] ?>" name="texto" maxlength="255" value="<?= e($s['texto']) ?>"></div>
              <?php if ($s['minutos'] !== null): ?>
                <div class="campo campo--corto"><label for="sm<?= $s['id'] ?>">Minutos</label><input id="sm<?= $s['id'] ?>" type="number" min="5" step="5" name="minutos" value="<?= (int) $s['minutos'] ?>"></div>
              <?php endif; ?>
              <div class="acciones"><button class="boton boton--principal" type="submit">Guardar</button></div>
            </form>
            <div class="acciones">
              <?= botones_mover('/subtareas/' . $s['id'] . '/mover', $s['texto'], $i === 0, $i === count($subtareas) - 1) ?>
              <?= boton_accion('/subtareas/' . $s['id'] . '/borrar', 'Borrar', 'papelera', '¿Borrar «' . $s['texto'] . '»?', 'boton boton--peligro') ?>
            </div>
          </details>
        <?php else: ?>
          <span class="casilla<?= (int) $s['hecha'] ? ' marcada' : '' ?>" aria-hidden="true"><?= (int) $s['hecha'] ? icono('check') : '' ?></span>
          <span class="checklist__texto"><?= e($s['texto']) ?><?= (int) $s['genera_documento'] ? ' ✱' : '' ?><?= $s['minutos'] !== null ? ' · ' . (int) $s['minutos'] . ' min' : '' ?></span>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
  <?php if ($editable): ?>
    <form method="post" action="<?= e(url('/tareas/' . $t['id'] . '/subtareas')) ?>" class="formulario formulario--linea">
      <?= campo_csrf() ?>
      <div class="campo"><label for="ns"><?= $llamadas ? 'Nueva llamada (con quién)' : 'Nueva subtarea' ?></label><input id="ns" name="texto" maxlength="255" required></div>
      <?php if ($llamadas): ?>
        <div class="campo campo--corto"><label for="nsm">Minutos</label><input id="nsm" type="number" min="5" step="5" name="minutos" value="5"></div>
      <?php endif; ?>
      <div class="acciones"><button class="boton boton--borde" type="submit"><?= icono('mas') ?><span>Añadir</span></button></div>
    </form>
  <?php endif; ?>
</section>

<?php if ($editable): ?>
<form method="post" action="<?= e(url('/tareas/' . $t['id'])) ?>" class="tarjeta formulario" id="datos">
  <?= campo_csrf() ?>
  <h2>Datos de la tarea</h2>
  <div class="rejilla">
    <?= campo('nombre', 'Nombre', $t['nombre'], $errores, 'text', 'required maxlength="190"') ?>
    <div class="campo"><label for="tt">Tipo</label><select id="tt" name="tipo_tarea_id"><?= opciones(array_column($tipos, 'nombre', 'id'), $t['tipo_tarea_id']) ?></select></div>
    <?php if (!$llamadas): ?>
      <?= campo('horas', 'Horas estimadas', horas_campo((int) $t['minutos_estimados']), $errores, 'text', 'inputmode="decimal"', 'Se redondean al paso del tipo (' . (int) $t['paso_min'] . ' min).') ?>
    <?php else: ?>
      <div class="campo"><span>Horas estimadas</span><p><?= e(formato_horas((int) $t['minutos_estimados'])) ?> <small class="ayuda">(suma de las llamadas)</small></p><input type="hidden" name="horas" value="0"></div>
    <?php endif; ?>
    <div class="campo"><label for="tp">Prioridad</label><select id="tp" name="prioridad"><?= opciones(PRIORIDADES, $t['prioridad']) ?></select></div>
    <?php if ($servicios): ?>
      <div class="campo"><label for="ts">Servicio</label><select id="ts" name="proyecto_servicio_id"><?= opciones(['' => 'Ninguno'] + $servicios, $t['proyecto_servicio_id']) ?></select></div>
    <?php endif; ?>
    <?= campo('fecha', 'Fecha', $t['fecha'], $errores, 'date') ?>
    <?= campo('hora', 'Hora', $t['hora'] ? substr($t['hora'], 0, 5) : '', $errores, 'time', 'step="300"') ?>
  </div>
  <?= campo('notas', 'Notas', $t['notas'], $errores, 'textarea', 'rows="3"') ?>
  <div class="acciones"><button class="boton boton--principal" type="submit">Guardar</button></div>
</form>
<?php else: ?>
<section class="tarjeta">
  <h2>Datos de la tarea</h2>
  <dl class="datos">
    <dt>Prioridad</dt><dd><?= e(PRIORIDADES[$t['prioridad']] ?? $t['prioridad']) ?></dd>
    <?php if ($t['fecha']): ?><dt>Fecha</dt><dd><?= e(fecha($t['fecha'])) ?><?= $t['hora'] ? ' ' . e(hora($t['hora'])) : '' ?></dd><?php endif; ?>
    <?php if ($t['notas']): ?><dt>Notas</dt><dd><?= nl2br(e($t['notas'])) ?></dd><?php endif; ?>
  </dl>
</section>
<?php endif; ?>

<section class="tarjeta tarjeta--peligro">
  <h2>Borrar la tarea</h2>
  <?= boton_accion('/tareas/' . $t['id'] . '/borrar', 'Borrar tarea', 'papelera', '¿Borrar «' . $t['nombre'] . '» y sus subtareas? No se puede deshacer.', 'boton boton--peligro') ?>
</section>
