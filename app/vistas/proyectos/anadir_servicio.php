<p class="miga"><a href="<?= e(url('/proyectos/' . $p['id'])) ?>"><?= icono('izquierda') ?><?= e($p['nombre']) ?></a></p>
<header class="cabecera">
  <div>
    <h1>Añadir servicio</h1>
    <p class="subtitulo">Elige qué incluye. Las tareas se añaden al proyecto.</p>
  </div>
</header>
<form method="post" action="<?= e(url('/proyectos/' . $p['id'] . '/servicios')) ?>" class="formulario">
  <?= campo_csrf() ?>
  <input type="hidden" name="paso" value="2">
  <?php foreach ($bloques as $sid => $b): ?>
    <input type="hidden" name="servicio_id" value="<?= (int) $sid ?>">
    <?php require __DIR__ . '/_bloque_servicio.php'; ?>
  <?php endforeach; ?>
  <div class="acciones acciones--fijas">
    <button class="boton boton--borde" type="submit">Recalcular horas</button>
    <button class="boton boton--principal" type="submit" name="accion" value="crear">Añadir servicio y tareas</button>
  </div>
</form>
