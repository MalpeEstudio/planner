<header class="cabecera">
  <div>
    <h1>Propuestas</h1>
    <p class="subtitulo">PDF apaisado (16:9) hecho página a página. Se llaman Cliente-AAAAMMDD.</p>
  </div>
  <div class="acciones"><a class="boton boton--principal" href="<?= e(url('/propuestas/nueva')) ?>"><?= icono('mas') ?><span>Nueva propuesta</span></a></div>
</header>

<section class="tabla-caja" data-tabla>
  <?php
  $pestanas = [];
  foreach (FILTROS_DOC as $k => [$texto]) {
      $pestanas[] = [$texto, '/propuestas' . ($k === 'activos' ? '' : '?ver=' . $k), $filtro === $k, null];
  }
  echo barra_tabla('Buscar nombre o cliente…', ['estado' => ['Estado', ESTADO_PROPUESTA]], pestanas_tabla($pestanas, 'Filtrar propuestas'));
  ?>
  <?php if (!$lista): ?>
    <p class="vacio tabla__vacio">No hay propuestas aquí.</p>
  <?php else: ?>
  <div class="tabla__desliza">
    <table class="tabla">
      <thead>
        <tr>
          <?= th_orden('Fecha', 'fecha') ?>
          <?= th_orden('Nombre') ?>
          <?= th_orden('Cliente') ?>
          <?= th_orden('Proyecto', 'texto', 'col-sec') ?>
          <?= th_orden('Páginas', 'numero', 'num col-sec') ?>
          <?= th_orden('Estado') ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($lista as $p): ?>
          <tr data-panel="<?= e(url('/propuestas/' . $p['id'] . '/panel')) ?>" data-f-estado="<?= e($p['estado']) ?>">
            <td class="nowrap" data-valor="<?= e($p['fecha']) ?>"><?= e(fecha($p['fecha'])) ?></td>
            <td><a class="tabla__principal" href="<?= e(url('/propuestas/' . $p['id'])) ?>"><span><?= e($p['nombre']) ?></span></a></td>
            <td><?= e($p['cliente_nombre']) ?></td>
            <td class="col-sec"><?= $p['proyecto_nombre'] ? e($p['proyecto_nombre']) : '' ?></td>
            <td class="num col-sec"><?= (int) $p['n_paginas'] ?></td>
            <td><span class="estado estado--doc-<?= e($p['estado']) ?>"><?= e(ESTADO_PROPUESTA[$p['estado']]) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="vacio tabla__vacio" data-tabla-vacio hidden>Ninguna propuesta coincide.</p>
  <?= pie_tabla() ?>
  <?php endif; ?>
</section>
