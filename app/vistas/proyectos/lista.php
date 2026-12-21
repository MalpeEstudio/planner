<header class="cabecera">
  <div>
    <h1><?= $tipo ? e($tipo['nombre']) : 'Proyectos' ?></h1>
    <p class="subtitulo"><?= count($proyectos) ?> en «<?= e(FILTROS_PROYECTOS[$filtro][0]) ?>»<?= $tipo ? ' · <a href="' . e(url('/proyectos?ver=' . $filtro)) . '">ver todos los tipos</a>' : '' ?></p>
  </div>
  <a class="boton boton--principal" href="<?= e(url('/proyectos/nuevo')) ?>"><?= icono('mas') ?><span>Nuevo proyecto</span></a>
</header>

<?php $enlaceVista = fn (string $v) => url('/proyectos?' . http_build_query(array_filter(['ver' => $filtro, 'tipo' => $tipo['id'] ?? null, 'vista' => $v === 'general' ? 'general' : null]))); ?>
<nav class="pestanas pestanas--suaves pestanas--vista" aria-label="Cómo ver los proyectos">
  <a class="pestana<?= $vista === 'lista' ? ' activa' : '' ?>" href="<?= e($enlaceVista('lista')) ?>"<?= $vista === 'lista' ? ' aria-current="page"' : '' ?>><?= icono('columnas') ?>Lista</a>
  <a class="pestana<?= $vista === 'general' ? ' activa' : '' ?>" href="<?= e($enlaceVista('general')) ?>"<?= $vista === 'general' ? ' aria-current="page"' : '' ?>><?= icono('capas') ?>Vista general</a>
</nav>

<?php if ($vista === 'general'): require __DIR__ . '/_general.php'; else: ?>
<section class="tabla-caja" data-tabla>
  <?php
  $pestanas = [];
  foreach (FILTROS_PROYECTOS as $clave => [$texto]) {
      $pestanas[] = [$texto, '/proyectos?ver=' . $clave . ($tipo ? '&tipo=' . $tipo['id'] : ''), $clave === $filtro, null];
  }
  echo barra_tabla('Buscar proyecto o cliente…', $tipo ? [] : ['tipo' => ['Tipo', $tipos]], pestanas_tabla($pestanas, 'Filtrar proyectos'));
  ?>
  <?php if (!$proyectos): ?>
    <p class="vacio tabla__vacio">No hay proyectos aquí.</p>
  <?php else: ?>
  <div class="tabla__desliza">
    <table class="tabla">
      <thead>
        <tr>
          <?= th_orden('Proyecto') ?>
          <?= th_orden('Cliente', 'texto', 'col-sec') ?>
          <?= th_orden('Tipo', 'texto', 'col-sec') ?>
          <?= th_orden('Estado') ?>
          <th scope="col" class="col-sec"><span class="sr">Semáforo</span></th>
          <?= th_orden('Progreso', 'numero') ?>
          <?= th_orden('Horas', 'numero', 'num col-sec') ?>
          <?= th_orden('Inicio', 'fecha', 'col-sec') ?>
          <?= th_orden('Entrega', 'fecha') ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($proyectos as $p): $r = $p['recuento']; $propio = $p['tipo_clave'] === 'propio';
          $tarde = $p['fecha_entrega'] && $p['fecha_entrega'] < date('Y-m-d') && $p['estado'] !== 'terminado'; ?>
          <tr data-panel="<?= e(url('/proyectos/' . $p['id'] . '/panel')) ?>" data-f-tipo="<?= (int) $p['tipo_proyecto_id'] ?>">
            <td><a class="tabla__principal" href="<?= e(url('/proyectos/' . $p['id'])) ?>"><?= avatar_html($p['nombre']) ?><span><?= e($p['nombre']) ?></span></a></td>
            <td class="col-sec"><?= e($p['cliente_nombre'] ?: '—') ?></td>
            <td class="col-sec"><?= e($p['tipo_nombre']) ?></td>
            <td><span class="estado estado--proyecto estado--<?= e($p['estado']) ?>"><?= e(nombre_estado_proyecto($p['estado'])) ?></span><?= !empty($p['pausa_motivo']) ? ' ' . pausa_html(pausa_proyecto($p), true) : '' ?></td>
            <td class="col-sec"><?= semaforo_html(semaforo_proyecto($p), '', false) ?></td>
            <td data-valor="<?= $r['total'] ? round($r['hechas'] / $r['total'], 4) : -1 ?>"><?= $propio ? '<span class="ayuda">Tareas propias</span>' : barra_progreso($r['hechas'], $r['total']) ?></td>
            <td class="num col-sec nowrap" data-valor="<?= (int) $p['minutos_trabajados'] ?>" title="Trabajadas de estimadas"><?= e(formato_horas((int) $p['minutos_trabajados'])) ?><?= $p['minutos_estimados'] ? ' <span class="ayuda">/ ' . e(formato_horas((int) $p['minutos_estimados'])) . '</span>' : '' ?></td>
            <td class="col-sec nowrap" data-valor="<?= e((string) $p['fecha_inicio']) ?>"><?= $p['fecha_inicio'] ? e(fecha($p['fecha_inicio'])) : '' ?></td>
            <td class="nowrap<?= $tarde ? ' atrasada' : '' ?>" data-valor="<?= e((string) ($p['fecha_entrega'] ?: '9999-12-31')) ?>"><?= $p['fecha_entrega'] ? e(fecha($p['fecha_entrega'])) : '<span class="ayuda">Sin fecha</span>' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="vacio tabla__vacio" data-tabla-vacio hidden>Ningún proyecto coincide.</p>
  <?= pie_tabla() ?>
  <?php endif; ?>
</section>
<?php endif; ?>
