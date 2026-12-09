<?php $pestanaDoc = 'presupuestos'; require __DIR__ . '/../documentos/_pestanas.php'; ?>
<header class="cabecera">
  <div>
    <h1>Presupuestos</h1>
    <p class="subtitulo">Numerados por año (P<?= date('y') ?>-001…). La app los crea y guarda; el envío lo haces tú.</p>
  </div>
  <div class="acciones"><a class="boton boton--principal" href="<?= e(url('/presupuestos/nuevo')) ?>"><?= icono('mas') ?><span>Presupuesto</span></a></div>
</header>

<nav class="pestanas pestanas--suaves" aria-label="Filtrar presupuestos">
  <?php foreach (FILTROS_DOC as $k => [$texto]): ?>
    <a class="pestana<?= $filtro === $k ? ' activa' : '' ?>" href="<?= e(url('/presupuestos' . ($k === 'activos' ? '' : '?ver=' . $k))) ?>"><?= e($texto) ?></a>
  <?php endforeach; ?>
</nav>

<section class="tarjeta">
  <?php if (!$lista): ?><p class="vacio">No hay presupuestos aquí.</p><?php endif; ?>
  <ul class="lista">
    <?php foreach ($lista as $p): ?>
      <li class="lista__fila">
        <a class="lista__crece" href="<?= e(url('/presupuestos/' . $p['id'])) ?>">
          <span class="lista__titulo"><?= e($p['numero']) ?> · <?= e($p['cliente_nombre']) ?><?= $p['info_concepto'] !== '' ? ' · ' . e($p['info_concepto']) : '' ?></span>
          <span class="lista__meta"><?= e(fecha($p['fecha'])) ?> · <?= $p['calc']['total'] > 0 ? e(euros($p['calc']['total'])) . ' + IVA' : 'sin importe' ?><?= $p['calc']['opciones_sin_elegir'] ? ' · con opciones' : '' ?></span>
        </a>
        <span class="estado estado--doc-<?= e($p['estado']) ?>"><?= e(ESTADOS_DOC[$p['estado']]) ?></span>
      </li>
    <?php endforeach; ?>
  </ul>
</section>
