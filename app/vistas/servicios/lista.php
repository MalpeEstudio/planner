<header class="cabecera">
  <div>
    <h1>Servicios</h1>
    <p class="subtitulo">Son a la vez el catálogo de los presupuestos (código para escribir @, precio y unidad) y la plantilla de tareas de los proyectos. Un servicio sin tareas solo se vende. Los cambios solo afectan a los presupuestos y proyectos nuevos.</p>
  </div>
  <a class="boton boton--principal" href="#nuevo-servicio"><?= icono('mas') ?><span>Nuevo servicio</span></a>
</header>

<section class="tabla-caja" data-tabla>
  <?= barra_tabla('Buscar servicio…', ['tipo' => ['Tipo de proyecto', array_column(array_filter($tipos, fn ($t) => !empty($grupos[$t['id']])), 'nombre', 'id')], 'activo' => ['Estado', ['1' => 'Activos', '0' => 'Desactivados']]] + ($etiquetas ? ['etiqueta' => ['Etiqueta', $etiquetas]] : [])) ?>
  <div class="tabla__desliza">
    <table class="tabla">
      <thead>
        <tr>
          <?= th_orden('Código', 'texto', 'col-sec') ?>
          <?= th_orden('Servicio') ?>
          <?= th_orden('Tipo de proyecto') ?>
          <?= th_orden('Precio', 'numero', 'num') ?>
          <?= th_orden('Horas', 'numero', 'num') ?>
          <?= th_orden('Calculado con', 'texto', 'col-sec') ?>
          <?= th_orden('Tareas', 'numero', 'num col-sec') ?>
          <?= th_orden('Subtareas', 'numero', 'num col-sec') ?>
          <th scope="col" class="col-sec">Etiquetas</th>
          <th scope="col" class="col-sec">Orden</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($tipos as $tipo): $lista = $grupos[$tipo['id']] ?? []; ?>
          <?php foreach ($lista as $i => $s): ?>
            <tr data-panel="<?= e(url('/servicios/' . $s['id'] . '/panel')) ?>" data-f-tipo="<?= (int) $tipo['id'] ?>" data-f-activo="<?= (int) $s['activo'] ?>" data-f-etiqueta="<?= e(implode('|', array_map('mb_strtolower', etiquetas_lista($s['etiquetas'])))) ?>"<?= (int) $s['activo'] ? '' : ' class="inactivo"' ?>>
              <td class="col-sec nowrap"><?= $s['codigo'] !== '' ? '<code>' . e($s['codigo']) . '</code>' : '' ?></td>
              <td><a class="tabla__principal" href="<?= e(url('/servicios/' . $s['id'])) ?>"><?= avatar_html($s['nombre']) ?><span><?= e($s['nombre']) ?></span></a><?= (int) $s['activo'] ? '' : ' <span class="estado estado--apagado">Desactivado</span>' ?><?= $s['num_tareas'] ? '' : ' <span class="estado estado--contacto-proveedor">Solo venta</span>' ?></td>
              <td data-valor="<?= sprintf('%03d', (int) $tipo['orden']) ?>"><?= e($tipo['nombre']) ?></td>
              <td class="num nowrap" data-valor="<?= $s['precio'] === null ? -1 : e((string) $s['precio']) ?>"><?= $s['precio'] === null ? '<span class="ayuda">—</span>' : e(euros((float) $s['precio'])) . ($s['unidad'] !== '' ? '<span class="ayuda"> / ' . e($s['unidad']) . '</span>' : '') ?></td>
              <td class="num nowrap" data-valor="<?= (int) $s['minutos'] ?>"><?= $s['num_tareas'] ? '<strong>' . e(formato_horas((int) $s['minutos'])) . '</strong>' : '<span class="ayuda">—</span>' ?></td>
              <td class="col-sec ayuda"><?= e($s['con']) ?></td>
              <td class="num col-sec"><?= (int) $s['num_tareas'] ?></td>
              <td class="num col-sec"><?= (int) $s['num_subtareas'] ?></td>
              <td class="col-sec"><?= etiquetas_html($s['etiquetas']) ?></td>
              <td class="col-sec"><?= botones_mover('/servicios/' . $s['id'] . '/mover', $s['nombre'], $i === 0, $i === count($lista) - 1) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="vacio tabla__vacio" data-tabla-vacio hidden>Ningún servicio coincide.</p>
  <?= pie_tabla(100) ?>
</section>

<form method="post" action="<?= e(url('/servicios')) ?>" class="tarjeta formulario" id="nuevo-servicio">
  <?= campo_csrf() ?>
  <h2>Nuevo servicio</h2>
  <p class="ayuda">También puedes abrir uno parecido y pulsar «Duplicar». Si solo se vende (un alquiler, por ejemplo), no le añadas tareas.</p>
  <div class="rejilla">
    <div class="campo"><label for="ns-nombre">Nombre</label><input id="ns-nombre" name="nombre" required maxlength="190"></div>
    <div class="campo"><label for="ns-tipo">Tipo de proyecto</label>
      <select id="ns-tipo" name="tipo_proyecto_id" required><?= opciones(array_column($tipos, 'nombre', 'id'), '') ?></select>
    </div>
  </div>
  <?php $s = null; require __DIR__ . '/_venta.php'; ?>
  <div class="acciones"><button class="boton boton--borde" type="submit"><?= icono('mas') ?><span>Crear servicio</span></button></div>
</form>
