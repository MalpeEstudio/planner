<?php $pestanaDoc = 'propuestas'; require __DIR__ . '/../documentos/_pestanas.php'; ?>
<header class="cabecera">
  <div>
    <h1>Propuestas</h1>
    <p class="subtitulo">PDF apaisado (16:9) hecho página a página. Se llaman Cliente-AAAAMMDD.</p>
  </div>
  <div class="acciones"><a class="boton boton--principal" href="<?= e(url('/propuestas/nueva')) ?>"><?= icono('mas') ?><span>Propuesta</span></a></div>
</header>

<nav class="pestanas pestanas--suaves" aria-label="Filtrar propuestas">
  <?php foreach (FILTROS_DOC as $k => [$texto]): ?>
    <a class="pestana<?= $filtro === $k ? ' activa' : '' ?>" href="<?= e(url('/propuestas' . ($k === 'activos' ? '' : '?ver=' . $k))) ?>"><?= e($texto) ?></a>
  <?php endforeach; ?>
</nav>

<section class="tarjeta">
  <?php if (!$lista): ?><p class="vacio">No hay propuestas aquí.</p><?php endif; ?>
  <ul class="lista">
    <?php foreach ($lista as $p): ?>
      <li class="lista__fila">
        <a class="lista__crece" href="<?= e(url('/propuestas/' . $p['id'])) ?>">
          <span class="lista__titulo"><?= e($p['nombre']) ?></span>
          <span class="lista__meta"><?= e($p['cliente_nombre']) ?> · <?= e(fecha($p['fecha'])) ?> · <?= (int) $p['n_paginas'] ?> <?= (int) $p['n_paginas'] === 1 ? 'página' : 'páginas' ?></span>
        </a>
        <span class="estado estado--doc-<?= e($p['estado']) ?>"><?= e(ESTADO_PROPUESTA[$p['estado']]) ?></span>
      </li>
    <?php endforeach; ?>
  </ul>
</section>
