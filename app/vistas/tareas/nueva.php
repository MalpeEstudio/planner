<header class="cabecera"><div><h1>Nueva tarea</h1></div></header>
<?php if (!$proyectos): ?>
  <section class="tarjeta"><p>No hay proyectos abiertos. <a href="<?= e(url('/proyectos/nuevo')) ?>">Crea uno</a>.</p></section>
<?php else: ?>
<form method="post" action="<?= e(url('/tareas')) ?>" class="tarjeta formulario">
  <?= campo_csrf() ?>
  <div class="campo"><label for="t-p">Proyecto</label>
    <select id="t-p" name="proyecto_id" required><option value="">Elige el proyecto</option><?= opciones($proyectos, valor_anterior('proyecto_id', $proyecto ?: '')) ?></select>
    <?php if (!empty($errores['proyecto_id'])): ?><small class="error"><?= e($errores['proyecto_id']) ?></small><?php endif; ?>
  </div>
  <?= campo('nombre', 'Nombre', '', $errores, 'text', 'required maxlength="190" autofocus') ?>
  <div class="campo"><span>Tipo</span>
    <div class="segmentos segmentos--iconos">
      <?php foreach ($tipos as $i => $tt): ?>
        <label><input type="radio" name="tipo_tarea_id" value="<?= (int) $tt['id'] ?>"<?= (string) valor_anterior('tipo_tarea_id', $i === 0 ? (string) $tt['id'] : '') === (string) $tt['id'] ? ' checked' : '' ?>><span><?= icono($tt['icono']) ?><?= e($tt['nombre']) ?></span></label>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="rejilla">
    <?= campo('horas', 'Horas estimadas', '', $errores, 'text', 'inputmode="decimal" placeholder="1,5"', 'Se redondean al paso del tipo (15 o 5 min).') ?>
    <div class="campo"><label for="t-pr">Prioridad</label><select id="t-pr" name="prioridad"><?= opciones(PRIORIDADES, valor_anterior('prioridad', 'normal')) ?></select></div>
    <?= campo('fecha', 'Fecha (opcional)', '', $errores, 'date') ?>
    <?= campo('hora', 'Hora (opcional)', '', $errores, 'time', 'step="300"') ?>
  </div>
  <?= campo('notas', 'Notas', '', $errores, 'textarea', 'rows="2"') ?>
  <div class="acciones"><button class="boton boton--principal" type="submit">Crear tarea</button></div>
</form>
<?php endif; ?>
