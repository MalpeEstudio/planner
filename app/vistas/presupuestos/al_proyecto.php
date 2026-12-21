<p class="miga"><a href="<?= e(url('/presupuestos/' . $p['id'])) ?>"><?= icono('izquierda') ?><?= e($p['numero']) ?></a></p>
<header class="cabecera">
  <div>
    <h1>Pasar al proyecto «<?= e($proyecto['nombre']) ?>»</h1>
    <p class="subtitulo">El presupuesto <?= e($p['numero']) ?> está aceptado y asignado a este proyecto. Elige qué se añade: cada servicio trae sus tareas y horas; los conceptos libres, una tarea o ninguna.</p>
  </div>
</header>

<form method="post" action="<?= e(url('/presupuestos/' . $p['id'] . '/al-proyecto')) ?>" class="formulario">
  <?= campo_csrf() ?>
  <?php if ($ya): ?>
    <p class="aviso-fijo">El proyecto ya tiene <?= e(implode(', ', $ya)) ?>: no se vuelven a añadir.</p>
  <?php endif; ?>
  <?php foreach ($bloques as $sid => $b): ?>
    <?php require __DIR__ . '/../proyectos/_bloque_servicio.php'; ?>
  <?php endforeach; ?>
  <?php require __DIR__ . '/../proyectos/_libres.php'; ?>
  <?php if (!$bloques && !$libres): ?>
    <p class="vacio">No queda nada que añadir.</p>
  <?php endif; ?>
  <div class="acciones acciones--fijas">
    <button class="boton boton--borde" type="submit" name="accion" value="nada">No añadir nada</button>
    <button class="boton boton--principal" type="submit" name="accion" value="crear">Añadir al proyecto</button>
  </div>
</form>
