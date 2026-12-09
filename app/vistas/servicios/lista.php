<header class="cabecera">
  <div>
    <h1>Servicios</h1>
    <p class="subtitulo">Cada servicio tiene su plantilla de tareas. Cambiar una plantilla solo afecta a los proyectos nuevos.</p>
  </div>
  <a class="boton boton--principal" href="#nuevo-servicio"><?= icono('mas') ?><span>Nuevo servicio</span></a>
</header>

<?php foreach ($tipos as $tipo): $lista = $grupos[$tipo['id']] ?? []; ?>
  <section class="tarjeta" id="tipo-<?= (int) $tipo['id'] ?>">
    <h2><?= e($tipo['nombre']) ?> <small class="ayuda"><?= count($lista) ?></small></h2>
    <?php if (!$lista): ?>
      <p class="vacio"><?= $tipo['clave'] === 'propio' ? 'Las tareas de Propio (recurrentes) llegan con la fase 2.' : 'Sin servicios.' ?></p>
    <?php else: ?>
      <ul class="lista">
        <?php foreach ($lista as $i => $s): ?>
          <li class="lista__fila<?= (int) $s['activo'] ? '' : ' inactivo' ?>">
            <a class="lista__enlace" href="<?= e(url('/servicios/' . $s['id'])) ?>">
              <span class="lista__titulo"><?= e($s['nombre']) ?><?= (int) $s['activo'] ? '' : ' <span class="estado estado--apagado">Desactivado</span>' ?></span>
              <span class="lista__meta">
                <strong><?= e(formato_horas((int) $s['minutos'])) ?></strong><?= $s['con'] ? ' ' . e($s['con']) : '' ?>
                · <?= (int) $s['num_tareas'] ?> tareas · <?= (int) $s['num_subtareas'] ?> subtareas
              </span>
            </a>
            <?= botones_mover('/servicios/' . $s['id'] . '/mover', $s['nombre'], $i === 0, $i === count($lista) - 1) ?>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
<?php endforeach; ?>

<form method="post" action="<?= e(url('/servicios')) ?>" class="tarjeta formulario" id="nuevo-servicio">
  <?= campo_csrf() ?>
  <h2>Nuevo servicio</h2>
  <p class="ayuda">También puedes abrir uno parecido y pulsar «Duplicar».</p>
  <div class="rejilla">
    <div class="campo"><label for="ns-nombre">Nombre</label><input id="ns-nombre" name="nombre" required maxlength="190"></div>
    <div class="campo"><label for="ns-tipo">Tipo de proyecto</label>
      <select id="ns-tipo" name="tipo_proyecto_id" required><?= opciones(array_column($tipos, 'nombre', 'id'), '') ?></select>
    </div>
  </div>
  <div class="acciones"><button class="boton boton--borde" type="submit"><?= icono('mas') ?><span>Crear servicio</span></button></div>
</form>
