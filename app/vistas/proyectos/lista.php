<header class="cabecera">
  <div>
    <h1>Proyectos</h1>
    <p class="subtitulo"><?= count($proyectos) ?> en «<?= e(FILTROS_PROYECTOS[$filtro][0]) ?>»</p>
  </div>
  <a class="boton boton--principal" href="<?= e(url('/proyectos/nuevo')) ?>"><?= icono('mas') ?><span>Nuevo proyecto</span></a>
</header>

<nav class="pestanas" aria-label="Filtrar proyectos">
  <?php foreach (FILTROS_PROYECTOS as $clave => [$texto]): ?>
    <a class="pestana<?= $clave === $filtro ? ' activa' : '' ?>" href="<?= e(url('/proyectos?ver=' . $clave)) ?>"<?= $clave === $filtro ? ' aria-current="page"' : '' ?>><?= e($texto) ?></a>
  <?php endforeach; ?>
</nav>

<?php if (!$proyectos): ?>
  <section class="tarjeta"><p class="vacio">No hay proyectos aquí.</p></section>
<?php endif; ?>
<ul class="tarjetas-proyecto">
  <?php foreach ($proyectos as $p): $r = $p['recuento']; ?>
    <li class="tarjeta tarjeta-proyecto">
      <a class="tarjeta-proyecto__enlace" href="<?= e(url('/proyectos/' . $p['id'])) ?>">
        <span class="tarjeta-proyecto__cabeza">
          <span class="lista__titulo"><?= e($p['nombre']) ?></span>
          <?= semaforo_html(semaforo_proyecto($p), '', false) ?>
          <span class="estado estado--proyecto estado--<?= e($p['estado']) ?>"><?= e(nombre_estado_proyecto($p['estado'])) ?></span>
        </span>
        <span class="lista__meta"><?= e($p['cliente_nombre'] ?: 'Sin cliente') ?> · <?= e($p['tipo_nombre']) ?></span>
        <?php if ($p['tipo_clave'] !== 'propio'): ?>
        <span class="contadores">
          <span><strong><?= $r['por_hacer'] ?></strong> sin hacer</span>
          <span><strong><?= $r['en_curso'] ?></strong> en curso</span>
          <span><strong><?= $r['hechas'] ?></strong> hechas</span>
          <span><strong><?= $r['total'] ?></strong> total<?= $r['sub_total'] ? ' · ' . $r['sub_hechas'] . '/' . $r['sub_total'] . ' subtareas' : '' ?></span>
        </span>
        <span class="lista__meta">
          <?= $p['fecha_inicio'] ? 'Inicio ' . e(fecha($p['fecha_inicio'])) : 'Sin fecha de inicio' ?> ·
          <?= $p['fecha_entrega'] ? 'Entrega ' . e(fecha($p['fecha_entrega'])) : 'sin fecha de entrega' ?>
          <?= $r['minutos_pendientes'] ? ' · quedan ' . e(formato_horas($r['minutos_pendientes'])) : '' ?>
        </span>
        <?php else: ?>
        <span class="lista__meta">Tareas propias y recurrentes. Sus horas no se facturan.</span>
        <?php endif; ?>
      </a>
    </li>
  <?php endforeach; ?>
</ul>
