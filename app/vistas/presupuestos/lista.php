<header class="cabecera">
  <div>
    <h1>Presupuestos</h1>
    <p class="subtitulo">Numerados por año (P<?= date('y') ?>-001…). Importes sin IVA. La app los crea y guarda; el envío lo haces tú.</p>
  </div>
  <div class="acciones"><a class="boton boton--principal" href="<?= e(url('/presupuestos/nuevo')) ?>"><?= icono('mas') ?><span>Nuevo presupuesto</span></a></div>
</header>

<section class="tabla-caja" data-tabla>
  <?php
  $pestanas = [];
  foreach (FILTROS_DOC as $k => [$texto]) {
      $pestanas[] = [$texto, '/presupuestos' . ($k === 'activos' ? '' : '?ver=' . $k), $filtro === $k, null];
  }
  echo barra_tabla('Buscar número, cliente, concepto…', ['estado' => ['Estado', ESTADOS_DOC]], pestanas_tabla($pestanas, 'Filtrar presupuestos'));
  ?>
  <?php if (!$lista): ?>
    <p class="vacio tabla__vacio">No hay presupuestos aquí.</p>
  <?php else: ?>
  <div class="tabla__desliza">
    <table class="tabla">
      <thead>
        <tr>
          <?= th_orden('Fecha', 'fecha') ?>
          <?= th_orden('Número') ?>
          <?= th_orden('Vencimiento', 'fecha', 'col-sec') ?>
          <?= th_orden('Cliente') ?>
          <?= th_orden('Concepto', 'texto', 'col-sec') ?>
          <?= th_orden('Proyecto', 'texto', 'col-sec') ?>
          <?= th_orden('Estado') ?>
          <?= th_orden('Total', 'numero', 'num') ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($lista as $p):
          $vence = (new DateTimeImmutable($p['fecha']))->modify('+' . (int) $p['validez_dias'] . ' days')->format('Y-m-d');
          $caducado = in_array($p['estado'], ['borrador', 'enviado'], true) && $vence < date('Y-m-d'); ?>
          <tr data-panel="<?= e(url('/presupuestos/' . $p['id'] . '/panel')) ?>" data-f-estado="<?= e($p['estado']) ?>">
            <td class="nowrap" data-valor="<?= e($p['fecha']) ?>"><?= e(fecha($p['fecha'])) ?></td>
            <td class="nowrap"><a class="tabla__principal" href="<?= e(url('/presupuestos/' . $p['id'])) ?>"><span><?= e($p['numero']) ?></span></a></td>
            <td class="col-sec nowrap<?= $caducado ? ' atrasada' : '' ?>" data-valor="<?= e($vence) ?>"<?= $caducado ? ' title="Ha pasado la validez"' : '' ?>><?= e(fecha($vence)) ?></td>
            <td><?= e($p['cliente_nombre']) ?></td>
            <td class="col-sec tabla__corta"><?= e($p['info_concepto']) ?></td>
            <td class="col-sec"><?= $p['proyecto_nombre'] ? e($p['proyecto_nombre']) : '' ?></td>
            <td><span class="estado estado--doc-<?= e($p['estado']) ?>"><?= e(ESTADOS_DOC[$p['estado']]) ?></span><?= $p['calc']['opciones_sin_elegir'] ? ' <span class="ayuda">con opciones</span>' : '' ?></td>
            <td class="num nowrap" data-valor="<?= e((string) $p['calc']['total']) ?>"><?= $p['calc']['total'] > 0 ? e(euros($p['calc']['total'])) : '<span class="ayuda">—</span>' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="vacio tabla__vacio" data-tabla-vacio hidden>Ningún presupuesto coincide.</p>
  <?= pie_tabla() ?>
  <?php endif; ?>
</section>
