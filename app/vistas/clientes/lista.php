<header class="cabecera">
  <div>
    <h1>Clientes<?= $archivados ? ' archivados' : '' ?></h1>
    <p class="subtitulo"><?= count($clientes) ?> cliente<?= count($clientes) === 1 ? '' : 's' ?><?= $buscar !== '' ? ' con «' . e($buscar) . '»' : '' ?></p>
  </div>
  <a class="boton boton--principal" href="<?= e(url('/clientes/nuevo')) ?>"><?= icono('mas') ?><span>Nuevo cliente</span></a>
</header>

<section class="tabla-caja" data-tabla>
  <?= barra_tabla('Buscar por nombre, NIF, contacto…', [
      'tipo' => ['Tipo', ['recurrente' => 'Recurrente', 'nuevo' => 'Nuevo']],
  ], pestanas_tabla([
      ['Activos', '/clientes', !$archivados, $nActivos],
      ['Archivados', '/clientes?ver=archivados', $archivados, $nArchivados],
  ], 'Clientes activos o archivados')) ?>
  <?php if (!$clientes): ?>
    <p class="vacio tabla__vacio"><?= $archivados ? 'No hay clientes archivados.' : 'Aún no hay clientes. Crea el primero con «Nuevo cliente».' ?></p>
  <?php else: ?>
  <div class="tabla__desliza">
    <table class="tabla">
      <thead>
        <tr>
          <?= th_orden('Nombre') ?>
          <?= th_orden('Razón social', 'texto', 'col-sec') ?>
          <?= th_orden('NIF', 'texto', 'col-sec') ?>
          <?= th_orden('Contacto', 'texto', 'col-sec') ?>
          <?= th_orden('Teléfono', 'texto', 'col-sec') ?>
          <?= th_orden('Email', 'texto', 'col-sec') ?>
          <?= th_orden('Proyectos activos', 'numero', 'num') ?>
          <?= th_orden('Tipo') ?>
          <?= th_orden('Alta', 'fecha', 'col-sec') ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($clientes as $c): $rec = (int) $c['recurrente']; ?>
          <tr data-panel="<?= e(url('/clientes/' . $c['id'] . '/panel')) ?>" data-f-tipo="<?= $rec ? 'recurrente' : 'nuevo' ?>">
            <td><a class="tabla__principal" href="<?= e(url('/clientes/' . $c['id'])) ?>"><?= avatar_html($c['nombre_comercial']) ?><span><?= e($c['nombre_comercial']) ?></span></a></td>
            <td class="col-sec"><?= e($c['razon_social']) ?></td>
            <td class="col-sec nowrap"><?= e($c['nif']) ?></td>
            <td class="col-sec"><?= e((string) $c['contacto']) ?></td>
            <td class="col-sec nowrap"><?php if ($c['telefono']): ?><a href="tel:<?= e(preg_replace('/[^\d+]/', '', $c['telefono'])) ?>"><?= e($c['telefono']) ?></a><?php endif; ?></td>
            <td class="col-sec"><?php if ($c['correo']): ?><a href="mailto:<?= e($c['correo']) ?>"><?= e($c['correo']) ?></a><?php endif; ?></td>
            <td class="num"><?= (int) $c['activos'] ?></td>
            <td><span class="estado <?= $rec ? 'estado--recurrente' : 'estado--nuevo' ?>"><?= $rec ? 'Recurrente' : 'Nuevo' ?></span></td>
            <td class="col-sec nowrap" data-valor="<?= e(substr((string) $c['creado'], 0, 10)) ?>"><?= e(fecha(substr((string) $c['creado'], 0, 10))) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="vacio tabla__vacio" data-tabla-vacio hidden>Ningún cliente coincide.</p>
  <?= pie_tabla() ?>
  <?php endif; ?>
</section>
