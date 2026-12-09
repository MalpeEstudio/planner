<header class="cabecera">
  <div>
    <h1>Clientes<?= $archivados ? ' archivados' : '' ?></h1>
    <p class="subtitulo"><?= count($clientes) ?> cliente<?= count($clientes) === 1 ? '' : 's' ?><?= $buscar !== '' ? ' con «' . e($buscar) . '»' : '' ?></p>
  </div>
  <a class="boton boton--principal" href="<?= e(url('/clientes/nuevo')) ?>"><?= icono('mas') ?><span>Nuevo cliente</span></a>
</header>

<form method="get" action="<?= e(url('/clientes')) ?>" class="buscador" role="search">
  <?php if ($archivados): ?><input type="hidden" name="ver" value="archivados"><?php endif; ?>
  <label class="sr" for="buscar">Buscar cliente</label>
  <input id="buscar" type="search" name="q" value="<?= e($buscar) ?>" placeholder="Nombre, razón social, NIF o contacto">
  <button class="boton boton--borde" type="submit">Buscar</button>
  <?php if ($buscar !== ''): ?><a class="boton boton--texto" href="<?= e(url('/clientes' . ($archivados ? '?ver=archivados' : ''))) ?>">Quitar</a><?php endif; ?>
</form>

<section class="tarjeta">
  <?php if (!$clientes): ?>
    <p class="vacio"><?= $buscar !== '' ? 'Ningún cliente coincide.' : ($archivados ? 'No hay clientes archivados.' : 'Aún no hay clientes.') ?></p>
  <?php endif; ?>
  <ul class="lista">
    <?php foreach ($clientes as $c): ?>
      <li class="lista__fila">
        <a class="lista__enlace" href="<?= e(url('/clientes/' . $c['id'])) ?>">
          <span class="lista__titulo"><?= e($c['nombre_comercial']) ?>
            <span class="estado <?= (int) $c['recurrente'] ? 'estado--recurrente' : 'estado--nuevo' ?>"><?= (int) $c['recurrente'] ? 'Recurrente' : 'Nuevo' ?></span></span>
          <span class="lista__meta">
            <?= $c['contacto'] ? e($c['contacto']) . ' · ' : '' ?><?= (int) $c['activos'] ?> proyecto<?= (int) $c['activos'] === 1 ? '' : 's' ?> activo<?= (int) $c['activos'] === 1 ? '' : 's' ?>
          </span>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
  <p class="ayuda"><a href="<?= e(url($archivados ? '/clientes' : '/clientes?ver=archivados')) ?>"><?= $archivados ? 'Ver clientes activos' : 'Ver clientes archivados' ?></a></p>
</section>
