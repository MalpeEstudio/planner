<?php $r = $recuento; ?>
<header class="panel__cabeza">
  <?= avatar_html($p['nombre']) ?>
  <div>
    <h2 class="panel__titulo"><a href="<?= e(url('/proyectos/' . $p['id'])) ?>"><?= e($p['nombre']) ?></a></h2>
    <p class="panel__sub">
      <span class="estado estado--proyecto estado--<?= e($p['estado']) ?>"><?= e(nombre_estado_proyecto($p['estado'])) ?></span><?= !empty($p['pausa_motivo']) ? ' ' . pausa_html(pausa_proyecto($p), true) : '' ?>
      <?= semaforo_html(semaforo_proyecto($p), '', false) ?>
      <?= e($p['tipo_nombre']) ?><?= $p['cliente_nombre'] ? ' · <a href="' . e(url('/clientes/' . $p['cliente_id'])) . '">' . e($p['cliente_nombre']) . '</a>' : '' ?>
    </p>
  </div>
</header>

<section class="panel__bloque">
  <h3>Tiempo</h3>
  <dl class="panel__cifras">
    <div><dt>Estimado</dt><dd><?= e(formato_horas($estimados)) ?></dd></div>
    <div><dt>Trabajado</dt><dd><?= e(formato_horas($trabajados)) ?></dd></div>
    <div><dt>Queda por hacer</dt><dd><?= e(formato_horas($r['minutos_pendientes'])) ?></dd></div>
    <div><dt>Entrega</dt><dd class="<?= $p['fecha_entrega'] && $p['fecha_entrega'] < date('Y-m-d') && $p['estado'] !== 'terminado' ? 'atrasada' : '' ?>"><?= $p['fecha_entrega'] ? e(fecha($p['fecha_entrega'])) : '—' ?></dd></div>
  </dl>
  <?= barra_progreso($r['hechas'], $r['total'], $r['hechas'] . ' de ' . $r['total'] . ' tareas hechas') ?>
</section>

<section class="panel__bloque">
  <h3>Lo siguiente</h3>
  <?php if (!$pendientes): ?><p class="vacio">No quedan tareas por hacer.</p><?php endif; ?>
  <ul class="panel__lista">
    <?php foreach ($pendientes as $t): ?>
      <li class="panel__fila"><a href="<?= e(url('/tareas/' . $t['id'])) ?>"><?= e($t['nombre']) ?></a>
        <span class="ayuda"><?= $t['estado'] === 'en_curso' ? '<span class="etq etq--en-curso">En curso</span> ' : '' ?><?= (int) $t['minutos_estimados'] ? e(formato_horas((int) $t['minutos_estimados'])) : '' ?></span></li>
    <?php endforeach; ?>
  </ul>
  <?php if ($masPendientes): ?><p class="ayuda">y <?= $masPendientes ?> más.</p><?php endif; ?>
</section>

<?php if ($servicios): ?>
<section class="panel__bloque">
  <h3>Servicios</h3>
  <ul class="panel__lista">
    <?php foreach ($servicios as $s): ?>
      <li class="panel__fila"><span><?= e($s['nombre']) ?></span><span class="ayuda"><?= $s['importe'] !== null ? e(euros((float) $s['importe'])) : '' ?></span></li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<div class="panel__pie">
  <a class="boton boton--principal" href="<?= e(url('/proyectos/' . $p['id'])) ?>"><?= icono('abrir') ?><span>Abrir proyecto</span></a>
  <a class="boton boton--borde" href="<?= e(url('/proyectos/' . $p['id'] . '#nueva-tarea')) ?>"><?= icono('mas') ?><span>Tarea</span></a>
</div>
