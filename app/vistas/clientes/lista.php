<?php
$titulos = ['' => 'Contactos', 'empresas' => 'Empresas', 'personas' => 'Personas', 'archivados' => 'Contactos archivados'];
$n = count($clientes);
?>
<header class="cabecera">
  <div>
    <h1><?= e($titulos[$ver]) ?></h1>
    <p class="subtitulo"><?= $n ?> contacto<?= $n === 1 ? '' : 's' ?> · clientes y proveedores</p>
  </div>
  <div class="acciones">
    <a class="boton boton--borde" href="<?= e(url('/clientes/importar')) ?>"><?= icono('documento') ?><span>Importar CSV</span></a>
    <a class="boton boton--principal" href="<?= e(url('/clientes/nuevo')) ?>"><?= icono('mas') ?><span>Nuevo contacto</span></a>
  </div>
</header>

<section class="tabla-caja" data-tabla>
  <?= barra_tabla('Buscar por nombre, NIF, email, población…', array_filter([
      'tipo' => ['Tipo', TIPOS_CONTACTO],
      'etiqueta' => $etiquetas ? ['Etiqueta', array_combine(array_map('mb_strtolower', $etiquetas), $etiquetas)] : null,
  ]), pestanas_tabla([
      ['Todos', '/clientes', $ver === '', $cuentas['todos'] ?? 0],
      ['Empresas', '/clientes?ver=empresas', $ver === 'empresas', $cuentas['empresas'] ?? 0],
      ['Personas', '/clientes?ver=personas', $ver === 'personas', $cuentas['personas'] ?? 0],
      ['Archivados', '/clientes?ver=archivados', $ver === 'archivados', $cuentas['archivados'] ?? 0],
  ], 'Qué contactos ver')) ?>
  <?php if (!$clientes): ?>
    <p class="vacio tabla__vacio"><?= $ver === 'archivados' ? 'No hay contactos archivados.' : ($ver === '' ? 'Aún no hay contactos. Crea el primero con «Nuevo contacto» o impórtalos desde un CSV.' : 'No hay contactos en esta pestaña.') ?></p>
  <?php else: ?>
  <div class="tabla__desliza">
    <table class="tabla">
      <thead>
        <tr>
          <?= th_orden('Alta', 'fecha', 'col-sec') ?>
          <?= th_orden('Nombre', 'texto', 'col-nombre') ?>
          <?= th_orden('Tipo') ?>
          <?= th_orden('NIF', 'texto', 'col-sec') ?>
          <?= th_orden('Email', 'texto', 'col-sec') ?>
          <?= th_orden('Teléfono', 'texto', 'col-sec') ?>
          <?= th_orden('Población', 'texto', 'col-sec') ?>
          <?= th_orden('Provincia', 'texto', 'col-sec') ?>
          <th scope="col" class="col-sec">Etiquetas</th>
          <?= th_orden('Activos', 'numero', 'num col-sec') ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($clientes as $c):
            $correo = $c['correo'] ?: (string) $c['correo_persona'];
            $telefono = $c['telefono'] ?: ($c['movil'] ?: (string) $c['telefono_persona']);
            $tags = etiquetas_lista($c['etiquetas']);
        ?>
          <tr data-panel="<?= e(url('/clientes/' . $c['id'] . '/panel')) ?>" data-f-tipo="<?= e($c['tipo_contacto']) ?>" data-f-etiqueta="<?= e(implode('|', array_map('mb_strtolower', $tags))) ?>">
            <td class="col-sec nowrap" data-valor="<?= e(substr((string) $c['creado'], 0, 10)) ?>"><?= e(fecha(substr((string) $c['creado'], 0, 10))) ?></td>
            <td class="col-nombre"><a class="tabla__principal" href="<?= e(url('/clientes/' . $c['id'])) ?>"><?= avatar_html($c['nombre_comercial']) ?><span><?= e($c['nombre_comercial']) ?><?php if ($c['contacto']): ?><small class="tabla__sub"><?= e($c['contacto']) ?></small><?php endif; ?></span></a></td>
            <td><span class="estado estado--contacto-<?= e($c['tipo_contacto']) ?>"><?= e(TIPOS_CONTACTO[$c['tipo_contacto']] ?? 'Cliente') ?></span></td>
            <td class="col-sec nowrap"><?= e($c['nif']) ?></td>
            <td class="col-sec"><?php if ($correo !== ''): ?><a href="mailto:<?= e($correo) ?>"><?= e($correo) ?></a><?php endif; ?></td>
            <td class="col-sec nowrap"><?php if ($telefono !== ''): ?><a href="tel:<?= e(preg_replace('/[^\d+]/', '', $telefono)) ?>"><?= e($telefono) ?></a><?php endif; ?></td>
            <td class="col-sec"><?= e($c['poblacion']) ?></td>
            <td class="col-sec"><?= e($c['provincia']) ?></td>
            <td class="col-sec"><?= etiquetas_html($c['etiquetas']) ?></td>
            <td class="num col-sec"><?= (int) $c['activos'] ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="vacio tabla__vacio" data-tabla-vacio hidden>Ningún contacto coincide.</p>
  <?= pie_tabla() ?>
  <?php endif; ?>
</section>
